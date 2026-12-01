<?php
class LaporanController extends Controller
{
    private LaporanModel  $model;
    private InspeksiModel $inspeksiModel;

    public function __construct()
    {
        parent::__construct();
        $this->model        = new LaporanModel();
        $this->inspeksiModel= new InspeksiModel();
        AuthMiddleware::check();
    }

    /* ── GET /laporan ────────────────────────────────────── */
    public function index(): void
    {
        $filters  = $this->buildFilters();
        $rows     = $this->model->getFiltered($filters);
        $ringkasan= $this->model->getRingkasan($rows);

        // Data untuk dropdown filter
        $gedung   = (new GedungModel())->findAll('unit, nama');
        $petugas  = (new UserModel())->allActive();
        $ruangan  = (new RuanganModel())->allWithRelasi();

        $pageTitle= 'Laporan Inspeksi';
        $this->layout('laporan.index', compact(
            'rows','filters','ringkasan','gedung','petugas','ruangan','pageTitle'
        ));
    }

    /* ── GET /laporan/export-excel ───────────────────────── */
    public function exportExcel(): void
    {
        AuthMiddleware::role(['admin', 'supervisor', 'penilai']);
        $filters = $this->buildFilters();
        $rows    = $this->model->getFiltered($filters);

        // Generate CSV (kompatibel Excel tanpa library)
        $filename = 'laporan_inspeksi_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        // BOM untuk Excel agar UTF-8 terbaca
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');

        // Header kolom
        fputcsv($out, [
            'No','ID','Tanggal','Gedung','Unit','Lantai','Ruangan','Kode Ruangan',
            'Tipe Ruangan','Petugas PJ','Diinspeksi Oleh',
            'Skor','Status','Waktu Mulai','Jumlah Foto Before','Link Foto Before (Tim Inspeksi)','Jumlah Foto After','Link Foto After (Tim Pembersih)','Catatan Umum'
        ], ';');

        $no = 1;
        $tipeList = StandarModel::tipeList();
        foreach ($rows as $r) {
            $hasFotoR     = !empty($r['foto_ruangan']);
            $hasFotoAfter = !empty($r['foto_after']);
            $totalBefore  = ($hasFotoR ? 1 : 0) + (int)($r['total_foto_item'] ?? 0);
            $totalAfter   = ($hasFotoAfter ? 1 : 0) + (int)($r['total_foto_after_item'] ?? 0);
            $linkBefore   = Helper::baseUrl("laporan/dokumentasi/{$r['id']}#before");
            $linkAfter    = Helper::baseUrl("laporan/dokumentasi/{$r['id']}#after");

            fputcsv($out, [
                $no++,
                $r['id'],
                $r['tanggal'],
                $r['gedung_nama'],
                strtoupper($r['gedung_unit'] ?? ''),
                $r['lantai_nama'],
                $r['ruangan_nama'],
                $r['ruangan_kode'],
                $tipeList[$r['ruangan_tipe']] ?? $r['ruangan_tipe'],
                $r['assigned_nama']  ?? '-',
                $r['inspected_nama'] ?? '-',
                $r['skor_total'] !== null ? number_format((float)$r['skor_total'],1,',','') : '-',
                Helper::statusLabel($r['status'] ?? ''),
                $r['waktu_mulai'] ?? '-',
                $totalBefore,
                $linkBefore,
                $totalAfter,
                $linkAfter,
                $r['catatan_umum'] ?? '-',
            ], ';');
        }

        fclose($out);
        exit;
    }

    /* ── GET /laporan/export-pdf ─────────────────────────── */
    public function exportPdf(): void
    {
        AuthMiddleware::role(['admin', 'supervisor', 'penilai']);
        $filters  = $this->buildFilters();
        $rows     = $this->model->getFiltered($filters);
        $ringkasan= $this->model->getRingkasan($rows);
        $tipeList = StandarModel::tipeList();

        header('Content-Type: text/html; charset=UTF-8');
        // Render HTML print-ready — user tinggal Ctrl+P dan pilih Save as PDF
        $this->view('laporan.export_pdf', compact('rows','filters','ringkasan','tipeList'));
        exit;
    }

    /* ── GET /laporan/print?id=X ─────────────────────────── */
    public function print(): void
    {
        $id = (int)$this->get('id');
        if (!$id) { $this->redirect('laporan'); }

        $inspeksi = $this->inspeksiModel->findDetail($id);
        if (!$inspeksi) { Session::flash('error','Inspeksi tidak ditemukan.'); $this->redirect('inspeksi'); }

        $details  = $this->model->getDetailInspeksi($id);
        $tipeList = StandarModel::tipeList();

        header('Content-Type: text/html; charset=UTF-8');
        $this->view('laporan.print', compact('inspeksi','details','tipeList'));
        exit;
    }

    /* ── GET /laporan/dokumentasi/:id ────────────────────── */
    public function dokumentasi(string $id): void
    {
        $iid = (int)$id;
        if (!$iid) { $this->redirect('laporan'); }

        $inspeksi = $this->inspeksiModel->findDetail($iid);
        if (!$inspeksi) {
            Session::flash('error', 'Data inspeksi tidak ditemukan.');
            $this->redirect('laporan');
        }

        $details  = $this->model->getDetailInspeksi($iid);
        $afterUser = null;
        if (!empty($inspeksi['after_by_id'])) {
            $afterUser = (new UserModel())->find((int)$inspeksi['after_by_id']);
        }

        $pageTitle = 'Dokumentasi Foto Before & After #' . $iid;
        $this->layout('laporan.dokumentasi', compact('inspeksi', 'details', 'afterUser', 'pageTitle'));
    }

    /* ── POST /laporan/dokumentasi/:id/after ─────────────── */
    public function uploadAfter(string $id): void
    {
        $this->verifyCsrf();
        $iid = (int)$id;
        $inspeksi = $this->inspeksiModel->find($iid);
        if (!$inspeksi) {
            Session::flash('error', 'Inspeksi tidak ditemukan.');
            $this->redirect('laporan');
        }

        $uploader = new Uploader();
        $detailId = (int)$this->post('detail_id', 0);
        $catatan  = trim($this->post('catatan_after', ''));

        if ($detailId > 0) {
            // Upload foto After untuk item checklist tertentu
            $detailModel = new InspeksiDetailModel();
            $existingDetail = $detailModel->queryOne(
                "SELECT id, foto_after FROM inspeksi_detail WHERE id = ? AND inspeksi_id = ?",
                [$detailId, $iid]
            );
            if (!$existingDetail) {
                Session::flash('error', 'Item checklist tidak ditemukan.');
                $this->redirect("laporan/dokumentasi/{$iid}");
            }
            if (empty($_FILES['foto_after']['name']) || ($_FILES['foto_after']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Session::flash('error', 'Pilih atau ambil foto After terlebih dahulu.');
                $this->redirect("laporan/dokumentasi/{$iid}");
            }
            $res = $uploader->uploadInspeksiFoto($_FILES['foto_after'], $iid, 'after_item_' . $detailId);
            if ($res['success']) {
                if (!empty($existingDetail['foto_after'])) {
                    $uploader->delete("inspeksi/{$iid}/{$existingDetail['foto_after']}");
                }
                $detailModel->update($detailId, [
                    'foto_after'    => $res['filename'],
                    'catatan_after' => $catatan ?: null,
                ]);
                $this->logActivity('upload_after', 'inspeksi_detail', $detailId, "foto_after: {$res['filename']}");
                Session::flash('success', 'Foto After (Tim Pembersih) untuk item checklist berhasil disimpan.');
            } else {
                Session::flash('error', $res['error'] ?? 'Gagal mengupload foto After.');
            }
        } else {
            // Upload foto After ruangan utama
            if (empty($_FILES['foto_after']['name']) || ($_FILES['foto_after']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Session::flash('error', 'Pilih atau ambil foto After ruangan terlebih dahulu.');
                $this->redirect("laporan/dokumentasi/{$iid}");
            }
            $res = $uploader->uploadInspeksiFoto($_FILES['foto_after'], $iid, 'after_ruangan');
            if ($res['success']) {
                if (!empty($inspeksi['foto_after'])) {
                    $uploader->delete("inspeksi/{$iid}/{$inspeksi['foto_after']}");
                }
                $this->inspeksiModel->update($iid, [
                    'foto_after'    => $res['filename'],
                    'catatan_after' => $catatan ?: null,
                    'after_by_id'   => Session::get('user_id'),
                    'after_at'      => date('Y-m-d H:i:s'),
                ]);
                $this->logActivity('upload_after', 'inspeksi', $iid, "foto_after: {$res['filename']}");
                Session::flash('success', 'Foto After Ruangan (Tim Pembersih) berhasil disimpan.');
            } else {
                Session::flash('error', $res['error'] ?? 'Gagal mengupload foto After.');
            }
        }

        $this->redirect("laporan/dokumentasi/{$iid}");
    }

    /* ── Helper ──────────────────────────────────────────── */
    private function buildFilters(): array
    {
        return [
            'tanggal_dari'   => $this->get('tanggal_dari', date('Y-m-01')),
            'tanggal_sampai' => $this->get('tanggal_sampai', date('Y-m-d')),
            'status'         => $this->get('status', ''),
            'gedung_id'      => $this->get('gedung_id', ''),
            'ruangan_id'     => $this->get('ruangan_id', ''),
            'petugas_id'     => $this->get('petugas_id', ''),
            'unit'           => $this->get('unit', ''),
            'skor_min'       => $this->get('skor_min', ''),
            'skor_max'       => $this->get('skor_max', ''),
        ];
    }
}
