<?php
/**
 * View: laporan/dokumentasi.php
 * Halaman Khusus Dokumentasi Foto Inspeksi: BEFORE (Tim Inspeksi) vs AFTER (Tim Pembersih)
 */
$iid       = (int)$inspeksi['id'];
$shareUrl  = Helper::baseUrl("laporan/dokumentasi/{$iid}");
$hasBefore = !empty($inspeksi['foto_ruangan']);
$hasAfter  = !empty($inspeksi['foto_after']);
?>

<div class="container-fluid px-0 px-md-2 pb-4">
  <!-- ── Header & Action Bar ── -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Helper::baseUrl('laporan') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Laporan
      </a>
      <a href="<?= Helper::baseUrl("inspeksi/detail/{$iid}") ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
        <i class="bi bi-eye me-1"></i>Detail Inspeksi
      </a>
    </div>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="copyDokLink('<?= Helper::e($shareUrl) ?>')">
        <i class="bi bi-link-45deg me-1"></i>Salin Link
      </button>
      <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="window.print()">
        <i class="bi bi-printer me-1"></i>Cetak Foto
      </button>
    </div>
  </div>

  <!-- ── Info Ringkas Inspeksi ── -->
  <div class="card border-0 shadow-sm rounded-4 mb-3 bg-white">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div>
          <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1">
            DOKUMENTASI FOTO BEFORE &amp; AFTER &bull; #<?= $iid ?>
          </span>
          <h4 class="fw-bold mb-1 text-dark"><?= Helper::e($inspeksi['ruangan_nama'] ?? 'Ruangan') ?></h4>
          <div class="text-muted small">
            <i class="bi bi-building me-1"></i><?= Helper::e($inspeksi['gedung_nama'] ?? '-') ?>
            &bull; <?= Helper::e($inspeksi['lantai_nama'] ?? '-') ?>
            &bull; <i class="bi bi-calendar-event ms-1 me-1"></i><?= Helper::dateId($inspeksi['tanggal'] ?? '') ?>
            <?php if (!empty($inspeksi['waktu_mulai'])): ?>
              (<?= substr($inspeksi['waktu_mulai'], 0, 5) ?> WIB)
            <?php endif; ?>
          </div>
        </div>
        <div class="text-md-end">
          <?= Helper::statusBadge($inspeksi['status'] ?? '') ?>
          <?php if ($inspeksi['skor_total'] !== null): ?>
            <div class="fw-bold fs-4 text-dark mt-1">Skor: <?= number_format((float)$inspeksi['skor_total'], 1) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-2 mt-2 pt-2 border-top small">
        <div class="col-6 col-md-4">
          <span class="text-muted d-block">Tim Inspeksi (Before):</span>
          <strong class="text-dark"><i class="bi bi-person-check text-primary me-1"></i><?= Helper::e($inspeksi['inspected_nama'] ?? '—') ?></strong>
        </div>
        <div class="col-6 col-md-4">
          <span class="text-muted d-block">Tim Pembersih / PJ (After):</span>
          <strong class="text-dark"><i class="bi bi-person-badge text-success me-1"></i><?= Helper::e($inspeksi['assigned_nama'] ?? ($afterUser['name'] ?? '—')) ?></strong>
        </div>
        <div class="col-12 col-md-4">
          <span class="text-muted d-block">Link Halaman Ini:</span>
          <a href="<?= Helper::e($shareUrl) ?>" class="text-primary text-truncate d-block small"><?= Helper::e($shareUrl) ?></a>
        </div>
      </div>
    </div>
  </div>

  <!-- ── BAGIAN 1: FOTO RUANGAN UTAMA (BEFORE vs AFTER) ── -->
  <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
    <div class="card-header bg-white border-bottom py-3 px-3 px-md-4">
      <h5 class="fw-bold mb-0 text-dark">
        <i class="bi bi-camera-fill text-primary me-2"></i>1. Kondisi Umum Ruangan (Before &amp; After)
      </h5>
    </div>
    <div class="card-body p-3 p-md-4">
      <div class="row g-3">
        <!-- BEFORE: Tim Inspeksi -->
        <div class="col-12 col-md-6" id="before">
          <div class="border rounded-4 p-3 h-100 bg-light">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="badge bg-danger px-2 py-1"><i class="bi bi-search me-1"></i>BEFORE &mdash; Tim Inspeksi</span>
              <small class="text-muted"><?= Helper::e($inspeksi['inspected_nama'] ?? '-') ?></small>
            </div>
            <?php if ($hasBefore): ?>
              <?php $urlBefore = Helper::uploadUrl("inspeksi/{$iid}/{$inspeksi['foto_ruangan']}"); ?>
              <div class="rounded-3 overflow-hidden border bg-white text-center mb-2" style="aspect-ratio: 4/3;">
                <img src="<?= $urlBefore ?>" alt="Foto Before Ruangan"
                     class="w-100 h-100" style="object-fit:cover; cursor:pointer"
                     onclick="openGallery('<?= $urlBefore ?>', 'BEFORE (Tim Inspeksi) — Kondisi Ruangan')">
              </div>
              <div class="small text-muted">
                <i class="bi bi-chat-left-text me-1"></i><?= Helper::e($inspeksi['catatan_umum'] ?: 'Dokumentasi awal saat inspeksi.') ?>
              </div>
            <?php else: ?>
              <div class="rounded-3 border border-dashed bg-white d-flex flex-column align-items-center justify-content-center text-muted p-4" style="aspect-ratio: 4/3;">
                <i class="bi bi-image fs-1 opacity-50 mb-2"></i>
                <div class="small fw-semibold">Belum ada foto ruangan dari Tim Inspeksi</div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- AFTER: Tim Pembersih -->
        <div class="col-12 col-md-6" id="after">
          <div class="border rounded-4 p-3 h-100 bg-light">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="badge bg-success px-2 py-1"><i class="bi bi-stars me-1"></i>AFTER &mdash; Tim Pembersih</span>
              <small class="text-muted"><?= $afterUser ? Helper::e($afterUser['name']) : Helper::e($inspeksi['assigned_nama'] ?? '-') ?></small>
            </div>
            <?php if ($hasAfter): ?>
              <?php $urlAfter = Helper::uploadUrl("inspeksi/{$iid}/{$inspeksi['foto_after']}"); ?>
              <div class="rounded-3 overflow-hidden border bg-white text-center mb-2" style="aspect-ratio: 4/3;">
                <img src="<?= $urlAfter ?>" alt="Foto After Ruangan"
                     class="w-100 h-100" style="object-fit:cover; cursor:pointer"
                     onclick="openGallery('<?= $urlAfter ?>', 'AFTER (Tim Pembersih) — Kondisi Ruangan')">
              </div>
              <div class="small text-dark mb-2">
                <i class="bi bi-check-circle-fill text-success me-1"></i>
                <?= Helper::e($inspeksi['catatan_after'] ?: 'Sudah dibersihkan dan dirapikan oleh tim pembersih.') ?>
                <?php if (!empty($inspeksi['after_at'])): ?>
                  <span class="text-muted d-block mt-1" style="font-size:11px">Diunggah: <?= Helper::formatDatetime($inspeksi['after_at']) ?></span>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <div class="rounded-3 border border-dashed bg-white d-flex flex-column align-items-center justify-content-center text-muted p-4 mb-2" style="aspect-ratio: 4/3;">
                <i class="bi bi-camera fs-1 text-success opacity-75 mb-2"></i>
                <div class="small fw-semibold text-dark">Belum ada foto After dari Tim Pembersih</div>
                <div class="text-muted" style="font-size:11px">Silakan unggah foto hasil pembersihan di bawah ini</div>
              </div>
            <?php endif; ?>

            <!-- Form Upload Foto After Ruangan -->
            <form method="POST" action="<?= Helper::baseUrl("laporan/dokumentasi/{$iid}/after") ?>" enctype="multipart/form-data" class="mt-2 pt-2 border-top no-print" onsubmit="return compressBeforeSubmit(event, this)">
              <?= Helper::csrfField() ?>
              <div class="row g-2 align-items-center">
                <div class="col-12">
                  <input type="file" name="foto_after" accept="image/*" capture="environment" class="form-control form-control-sm" required>
                </div>
                <div class="col-8">
                  <input type="text" name="catatan_after" class="form-control form-control-sm" placeholder="Catatan tim pembersih (opsional)..." value="<?= Helper::e($inspeksi['catatan_after'] ?? '') ?>">
                </div>
                <div class="col-4">
                  <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                    <i class="bi bi-upload me-1"></i><?= $hasAfter ? 'Ganti' : 'Simpan' ?>
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── BAGIAN 2: FOTO ITEM CHECKLIST (BEFORE vs AFTER) ── -->
  <div class="card border-0 shadow-sm rounded-4 bg-white">
    <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <h5 class="fw-bold mb-0 text-dark">
        <i class="bi bi-list-check text-primary me-2"></i>2. Dokumentasi Per Item Checklist (<?= count($details) ?> Item)
      </h5>
    </div>
    <div class="card-body p-3 p-md-4">
      <?php if (empty($details)): ?>
        <div class="text-center text-muted py-4">Belum ada item checklist pada inspeksi ini.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($details as $idx => $d):
            $stBadge = match($d['kondisi'] ?? '') {
              'bersih' => '<span class="badge bg-success">Bersih</span>',
              'kurang_bersih' => '<span class="badge bg-warning text-dark">Kurang Bersih</span>',
              default => '<span class="badge bg-danger">Kotor</span>',
            };
            $itemBefore = !empty($d['foto']);
            $itemAfter  = !empty($d['foto_after']);
          ?>
          <div class="border rounded-4 p-3 bg-white shadow-xs">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
              <div>
                <span class="fw-bold text-dark"><?= ($idx + 1) ?>. <?= Helper::e($d['aspek']) ?></span>
                <?php if (!empty($d['catatan'])): ?>
                  <div class="text-muted small mt-1"><i class="bi bi-chat-text me-1"></i>Temuan Inspeksi: <?= Helper::e($d['catatan']) ?></div>
                <?php endif; ?>
              </div>
              <div><?= $stBadge ?></div>
            </div>

            <div class="row g-3">
              <!-- Item BEFORE -->
              <div class="col-12 col-md-6">
                <div class="p-2 rounded-3 bg-light border h-100">
                  <div class="small fw-bold text-danger mb-2"><i class="bi bi-search me-1"></i>BEFORE (Tim Inspeksi)</div>
                  <?php if ($itemBefore): ?>
                    <?php $uItemB = Helper::uploadUrl("inspeksi/{$iid}/{$d['foto']}"); ?>
                    <div class="rounded-3 overflow-hidden border bg-white" style="height:200px">
                      <img src="<?= $uItemB ?>" alt="Before <?= Helper::e($d['aspek']) ?>"
                           class="w-100 h-100" style="object-fit:cover; cursor:pointer"
                           onclick="openGallery('<?= $uItemB ?>', 'BEFORE — <?= Helper::e($d['aspek']) ?>')">
                    </div>
                  <?php else: ?>
                    <div class="rounded-3 border bg-white d-flex align-items-center justify-content-center text-muted small" style="height:120px">
                      Tidak ada foto Before
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Item AFTER -->
              <div class="col-12 col-md-6">
                <div class="p-2 rounded-3 bg-light border h-100">
                  <div class="small fw-bold text-success mb-2"><i class="bi bi-stars me-1"></i>AFTER (Tim Pembersih)</div>
                  <?php if ($itemAfter): ?>
                    <?php $uItemA = Helper::uploadUrl("inspeksi/{$iid}/{$d['foto_after']}"); ?>
                    <div class="rounded-3 overflow-hidden border bg-white mb-2" style="height:200px">
                      <img src="<?= $uItemA ?>" alt="After <?= Helper::e($d['aspek']) ?>"
                           class="w-100 h-100" style="object-fit:cover; cursor:pointer"
                           onclick="openGallery('<?= $uItemA ?>', 'AFTER — <?= Helper::e($d['aspek']) ?>')">
                    </div>
                    <?php if (!empty($d['catatan_after'])): ?>
                      <div class="small text-dark mb-2"><i class="bi bi-check2 me-1 text-success"></i><?= Helper::e($d['catatan_after']) ?></div>
                    <?php endif; ?>
                  <?php else: ?>
                    <div class="rounded-3 border bg-white d-flex align-items-center justify-content-center text-muted small mb-2" style="height:120px">
                      Belum ada foto After
                    </div>
                  <?php endif; ?>

                  <form method="POST" action="<?= Helper::baseUrl("laporan/dokumentasi/{$iid}/after") ?>" enctype="multipart/form-data" class="no-print" onsubmit="return compressBeforeSubmit(event, this)">
                    <?= Helper::csrfField() ?>
                    <input type="hidden" name="detail_id" value="<?= (int)($d['id'] ?? 0) ?>">
                    <div class="input-group input-group-sm">
                      <input type="file" name="foto_after" accept="image/*" capture="environment" class="form-control" required>
                      <button type="submit" class="btn btn-success fw-semibold">
                        <i class="bi bi-camera me-1"></i><?= $itemAfter ? 'Ganti' : 'Upload' ?>
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once APP_PATH . '/views/partials/gallery_modal.php'; ?>

<script>
function copyDokLink(url) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).then(() => {
      Swal.fire({toast:true, position:'top-end', icon:'success', title:'Link dokumentasi disalin!', showConfirmButton:false, timer:2000});
    });
  } else {
    prompt('Salin link dokumentasi foto berikut:', url);
  }
}

function compressBeforeSubmit(e, form) {
  const fileInput = form.querySelector('input[type="file"]');
  const btn = form.querySelector('button[type="submit"]');
  if (!fileInput || !fileInput.files || !fileInput.files[0]) return true;
  if (form.dataset.compressed === '1') {
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
    return true;
  }

  const file = fileInput.files[0];
  if (!file.type.startsWith('image/')) return true;

  if (e && typeof e.preventDefault === 'function') e.preventDefault();
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }

  const reader = new FileReader();
  reader.onload = function(e) {
    const img = new Image();
    img.onload = function() {
      let w = img.width, h = img.height, maxDim = 1024;
      if (w > maxDim || h > maxDim) {
        if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
        else { w = Math.round((w * maxDim) / h); h = maxDim; }
      }
      const canvas = document.createElement('canvas');
      canvas.width = w; canvas.height = h;
      canvas.getContext('2d').drawImage(img, 0, 0, w, h);
      canvas.toBlob(function(blob) {
        if (blob && window.DataTransfer) {
          try {
            const compFile = new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg', lastModified: Date.now() });
            const dt = new DataTransfer();
            dt.items.add(compFile);
            fileInput.files = dt.files;
          } catch(err) {}
        }
        form.dataset.compressed = '1';
        form.submit();
      }, 'image/jpeg', 0.78);
    };
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
  return false;
}
</script>
