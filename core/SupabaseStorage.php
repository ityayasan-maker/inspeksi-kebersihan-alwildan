<?php
/**
 * SupabaseStorage
 * Helper untuk upload, delete, dan generate public URL Supabase Storage
 */
class SupabaseStorage
{
    private string $url;
    private string $key;
    private string $bucket;

    public function __construct()
    {
        $cfg = require ROOT_PATH . '/config/app.php';
        $sb  = $cfg['supabase'] ?? [];

        $rawUrl       = rtrim($sb['url'] ?? '', '/');
        // Bersihkan jika user menyertakan /rest/v1 di belakang URL
        $this->url    = preg_replace('#/rest/v1/?$#', '', $rawUrl);
        // Prioritaskan secret_key untuk operasi server-side storage, fallback ke publishable_key
        $this->key    = $sb['secret_key'] ?: ($sb['publishable_key'] ?: '');
        $this->bucket = $sb['bucket'] ?? 'inspeksi';
    }

    public function isConfigured(): bool
    {
        return !empty($this->url) && !empty($this->key);
    }

    /**
     * Pastikan bucket ada dan bersifat public
     */
    public function ensureBucket(): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $endpoint = "{$this->url}/storage/v1/bucket";
        $payload  = json_encode([
            'id'                  => $this->bucket,
            'name'                => $this->bucket,
            'public'              => true,
            'file_size_limit'     => 10485760, // 10MB
            'allowed_mime_types'  => ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
        ]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "apikey: {$this->key}",
                "Authorization: Bearer {$this->key}",
                "Content-Type: application/json"
            ],
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode >= 200 && $httpCode < 300) || $httpCode === 409 || $httpCode === 400;
    }

    /**
     * Upload file ke Supabase Storage via REST API
     * @param string $storagePath Path di dalam bucket (cth: "inspeksi/12/foto_123.jpg")
     * @param string $localFilePath Path fisik file sementara di server
     * @param string $mimeType MIME type file
     * @return array ['success' => bool, 'url' => string, 'error' => string]
     */
    public function upload(string $storagePath, string $localFilePath, string $mimeType = 'image/jpeg'): array
    {
        $cleanPath = ltrim(str_replace('\\', '/', $storagePath), '/');
        $fileData  = @file_get_contents($localFilePath);

        if ($fileData === false) {
            return ['success' => false, 'error' => 'Gagal membaca file lokal untuk upload.'];
        }

        // Jika key adalah JWT legacy (eyJ...), coba upload ke Supabase Storage REST API dahulu
        if ($this->isConfigured() && str_starts_with($this->key, 'eyJ')) {
            $endpoint = "{$this->url}/storage/v1/object/{$this->bucket}/{$cleanPath}";
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $fileData,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    "apikey: {$this->key}",
                    "Authorization: Bearer {$this->key}",
                    "Content-Type: {$mimeType}",
                    "x-upsert: true"
                ],
                CURLOPT_TIMEOUT        => 20,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if (!$curlErr && $httpCode >= 200 && $httpCode < 300) {
                return [
                    'success' => true,
                    'url'     => Helper::uploadUrl($cleanPath),
                    'path'    => $cleanPath,
                ];
            }
        }

        // Simpan ke tabel PostgreSQL foto_storage (100% andal & tahan serverless Vercel)
        try {
            $db = Database::getInstance();
            $b64 = base64_encode($fileData);
            $isPg = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql');
            if ($isPg) {
                $stmt = $db->prepare("
                    INSERT INTO foto_storage (path, mime_type, data_base64)
                    VALUES (?, ?, ?)
                    ON CONFLICT (path) DO UPDATE
                    SET mime_type = EXCLUDED.mime_type, data_base64 = EXCLUDED.data_base64
                ");
            } else {
                $stmt = $db->prepare("
                    REPLACE INTO foto_storage (path, mime_type, data_base64)
                    VALUES (?, ?, ?)
                ");
            }
            $stmt->execute([$cleanPath, $mimeType, $b64]);

            return [
                'success' => true,
                'url'     => Helper::uploadUrl($cleanPath),
                'path'    => $cleanPath,
            ];
        } catch (Throwable $e) {
            error_log("[SupabaseStorage] DB foto_storage error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Gagal menyimpan foto ke database: ' . $e->getMessage()];
        }
    }

    /**
     * Ambil data foto dari tabel foto_storage
     */
    public function getFromDb(string $storagePath): ?array
    {
        $cleanPath = ltrim(str_replace('\\', '/', $storagePath), '/');
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT mime_type, data_base64 FROM foto_storage WHERE path = ? LIMIT 1");
            $stmt->execute([$cleanPath]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Dapatkan Public URL dari object di bucket publik
     */
    public function getPublicUrl(string $storagePath): string
    {
        return "{$this->url}/storage/v1/object/public/{$this->bucket}/" . ltrim($storagePath, '/');
    }

    /**
     * Hapus file dari Supabase Storage & foto_storage DB
     */
    public function delete(string $storagePath): bool
    {
        $cleanPath = ltrim(str_replace('\\', '/', $storagePath), '/');
        $deleted = false;

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("DELETE FROM foto_storage WHERE path = ?");
            $stmt->execute([$cleanPath]);
            $deleted = $stmt->rowCount() > 0;
        } catch (Throwable) {}

        if ($this->isConfigured() && str_starts_with($this->key, 'eyJ')) {
            $endpoint = "{$this->url}/storage/v1/object/{$this->bucket}";
            $payload  = json_encode(['prefixes' => [$cleanPath]]);

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST  => 'DELETE',
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    "apikey: {$this->key}",
                    "Authorization: Bearer {$this->key}",
                    "Content-Type: application/json",
                ],
                CURLOPT_TIMEOUT        => 15,
            ]);

            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                $deleted = true;
            }
        }

        return $deleted;
    }
}
