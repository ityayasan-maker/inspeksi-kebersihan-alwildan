<?php
/**
 * MediaController
 * Menyajikan foto dari tabel PostgreSQL foto_storage (atau fallback file lokal / Supabase Storage)
 */
class MediaController extends Controller
{
    public function serve2(string $a, string $b): void
    {
        $this->servePath("{$a}/{$b}");
    }

    public function serve3(string $a, string $b, string $c): void
    {
        $this->servePath("{$a}/{$b}/{$c}");
    }

    private function servePath(string $relativePath): void
    {
        $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');

        // 1. Cek di tabel foto_storage (PostgreSQL / Supabase)
        $storage = new SupabaseStorage();
        $row = $storage->getFromDb($cleanPath);
        if ($row && !empty($row['data_base64'])) {
            $binary = base64_decode($row['data_base64']);
            if ($binary !== false) {
                header('Content-Type: ' . ($row['mime_type'] ?: 'image/jpeg'));
                header('Content-Length: ' . strlen($binary));
                header('Cache-Control: public, max-age=31536000, immutable');
                echo $binary;
                exit;
            }
        }

        // 2. Fallback file lokal (XAMPP / dev)
        $localFile = PUBLIC_PATH . '/uploads/' . $cleanPath;
        if (is_file($localFile)) {
            $mime = function_exists('mime_content_type') ? mime_content_type($localFile) : 'image/jpeg';
            header('Content-Type: ' . ($mime ?: 'image/jpeg'));
            header('Content-Length: ' . filesize($localFile));
            header('Cache-Control: public, max-age=31536000, immutable');
            readfile($localFile);
            exit;
        }

        // 3. Fallback redirect ke Supabase Storage public URL jika ada
        if ($storage->isConfigured()) {
            header('Location: ' . $storage->getPublicUrl($cleanPath), true, 302);
            exit;
        }

        http_response_code(404);
        echo 'Foto tidak ditemukan.';
        exit;
    }
}
