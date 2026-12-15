<?php
/**
 * Admin Prodi: Form Upload / Edit Dokumen Mutu PPEPP
 * Diselaraskan mengikuti standar visual & UX GPM (Clean, User-Friendly, Responsive)
 * Mendukung Single Edit dan Batch Multi-Upload hingga 10 Dokumen
 * SPMI PPEPP UNIKA Soegijapranata
 */
$isEdit = !empty($doc);
$defaultTahun = calculate_tahun_akademik_from_date(date('Y-m-d')) ?: (date('Y') . '/' . (date('Y') + 1));
$currentTahun = $isEdit ? ($doc['tahun_akademik'] ?? $defaultTahun) : $defaultTahun;
$currentTanggal = $isEdit ? (!empty($doc['tanggal_dokumen']) ? $doc['tanggal_dokumen'] : '') : '';
$currentSiklus = $isEdit ? ($doc['siklus'] ?? '') : '';
$docFiles = !empty($docFiles) ? $docFiles : ($doc['files'] ?? []);
$savedLinks = $isEdit ? parse_external_links($doc['external_link'] ?? '') : [];
$currentJenis = $isEdit ? ($doc['jenis_upload'] ?? 'file') : 'file';
if ($isEdit && !empty($docFiles) && !empty($savedLinks)) {
    $currentJenis = 'kombinasi';
}
$isLimited = $isEdit ? (!empty($doc['public_page_limit']) && (int)$doc['public_page_limit'] > 0) : true;
$pageLimitVal = $isLimited ? (int)($doc['public_page_limit'] ?? 1) : 1;

$bidangLegacyList = array_values(array_filter($bidangList ?? [], fn($b) => ($b['versi_skema'] ?? 'legacy') !== '2026'));
$bidang2026List   = array_values(array_filter($bidangList ?? [], fn($b) => ($b['versi_skema'] ?? 'legacy') === '2026'));
$subLegacyList    = array_values(array_filter($subBidangList ?? [], fn($s) => ($s['versi_skema'] ?? 'legacy') !== '2026'));
$sub2026List      = array_values(array_filter($subBidangList ?? [], fn($s) => ($s['versi_skema'] ?? 'legacy') === '2026'));
$butirList        = $butirList ?? array_values(get_all_butir_standar_map());

$isPeriod2026 = is_new_standar_period($currentTahun, $currentTanggal);
$docButirIds = !empty($doc['butir_ids']) ? (is_array($doc['butir_ids']) ? $doc['butir_ids'] : (json_decode((string)$doc['butir_ids'], true) ?: [])) : [];
$docButirIds = array_values(array_filter(array_map('intval', $docButirIds)));
$has2026ButirOnDoc = !empty($docButirIds);
if (!$has2026ButirOnDoc) {
    foreach ($docFiles as $df) {
        $fbts = !empty($df['butir_ids']) ? (is_array($df['butir_ids']) ? $df['butir_ids'] : (json_decode((string)$df['butir_ids'], true) ?: [])) : [];
        if (!empty($fbts)) { $has2026ButirOnDoc = true; break; }
    }
}
if (!$has2026ButirOnDoc) {
    foreach ($savedLinks as $sl) {
        if (!empty($sl['butir_ids'])) { $has2026ButirOnDoc = true; break; }
    }
}
$selectedBidangIs2026 = false;
if (!empty($doc['bidang_id'])) {
    foreach ($bidang2026List as $b26) {
        if ((int)$b26['id'] === (int)$doc['bidang_id']) { $selectedBidangIs2026 = true; break; }
    }
}
$isLegacyIn2026Fallback = $isEdit && $isPeriod2026 && !$has2026ButirOnDoc && !$selectedBidangIs2026 && !empty($doc['bidang_id']);
if (!$isEdit) {
    $singleSchemaMode = $isPeriod2026 ? '2026' : 'legacy';
} elseif ($has2026ButirOnDoc || $selectedBidangIs2026) {
    $singleSchemaMode = '2026';
} else {
    $singleSchemaMode = 'legacy';
}
$legacyFallbackBidangObj = null;
if ($isLegacyIn2026Fallback) {
    foreach ($bidangLegacyList as $bl) {
        if ((int)$bl['id'] === (int)$doc['bidang_id']) { $legacyFallbackBidangObj = $bl; break; }
    }
}

require_once ROOT_PATH . '/views/layouts/admin_header.php';

$siklusDefinitions = [
    'penetapan' => [
        'title' => 'Penetapan',
        'code' => 'P1',
        'icon' => 'fa-compass-drafting',
        'theme' => 'penetapan',
        'desc' => 'Penetapan Standar SPMI'
    ],
    'pelaksanaan' => [
        'title' => 'Pelaksanaan',
        'code' => 'P2',
        'icon' => 'fa-person-chalkboard',
        'theme' => 'pelaksanaan',
        'desc' => 'Pelaksanaan & Pemenuhan'
    ],
    'evaluasi' => [
        'title' => 'Evaluasi',
        'code' => 'E',
        'icon' => 'fa-magnifying-glass-chart',
        'theme' => 'evaluasi',
        'desc' => 'Evaluasi Pelaksanaan Standar'
    ],
    'pengendalian' => [
        'title' => 'Pengendalian',
        'code' => 'P3',
        'icon' => 'fa-sliders',
        'theme' => 'pengendalian',
        'desc' => 'Pengendalian & Koreksi'
    ],
    'peningkatan' => [
        'title' => 'Peningkatan',
        'code' => 'P4',
        'icon' => 'fa-arrow-trend-up',
        'theme' => 'peningkatan',
        'desc' => 'Peningkatan Mutu Berkelanjutan'
    ],
];
?>

<div class="container-fluid p-0 admin-container">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.76rem;">
                    <i class="fas fa-graduation-cap"></i> Program Studi <?= htmlspecialchars($prodi['nama_prodi']) ?>
                </span>
                <span class="badge bg-light text-secondary border"><?= htmlspecialchars($prodi['jenjang']) ?> &bull; <?= htmlspecialchars($prodi['nama_fakultas'] ?? '') ?></span>
            </div>
            <h3 class="fw-bold text-dark-blue mb-1" style="letter-spacing: -0.3px;">
                <?= $isEdit ? 'Ubah Dokumen Mutu' : 'Unggah Dokumen Mutu Baru' ?>
            </h3>
            <p class="text-muted small mb-0">
                Dokumen mutu resmi Program Studi <strong><?= htmlspecialchars($prodi['nama_prodi']) ?></strong>.
                <?php if (!$isEdit): ?>
                    &bull; <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold" style="font-size:0.75rem;">Mendukung Batch Upload hingga 10 Dokumen</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= base_url('prodi/dokumen') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3.5 py-2 shadow-2xs fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Dokumen
        </a>
    </div>

    <?php if ($isEdit): ?>
        <!-- ========================================== -->
        <!-- MODE EDIT DOKUMEN TUNGGAL (ADMIN PRODI)    -->
        <!-- ========================================== -->
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white" style="border: 1px solid #E2E8F0 !important;">
            <form action="<?= base_url('prodi/dokumen/save') ?>" method="POST" id="documentUploadForm" data-schema-mode="<?= $singleSchemaMode ?>" novalidate>
                <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                
                <?php if (in_array($doc['status_review'] ?? '', ['perlu_perbaikan', 'revisi_gpm', 'revisi_lpm', 'sudah_diperbaiki'])):
                    $isGpmFormRev = (($doc['status_review'] ?? '') === 'revisi_gpm') || !empty($doc['gpm_catatan']) || !empty($doc['gpm_reviewed_at']);
                    $formRevLabel = $isGpmFormRev ? 'Gugus Penjaminan Mutu (GPM) Fakultas' : 'Pusat Penjaminan Mutu LPM';
                    $formRevDate = $isGpmFormRev ? ($doc['gpm_reviewed_at'] ?? $doc['reviewed_at']) : ($doc['lpm_reviewed_at'] ?? $doc['reviewed_at'] ?? $doc['gpm_reviewed_at']);
                    $formRevNote = $isGpmFormRev 
                        ? trim($doc['gpm_catatan'] ?: ($doc['catatan_review'] ?? 'Silakan lakukan revisi sesuai standar penjaminan mutu SPMI.'))
                        : trim($doc['catatan_review'] ?: ($doc['lpm_catatan'] ?: ($doc['gpm_catatan'] ?? 'Silakan lakukan revisi sesuai standar penjaminan mutu SPMI.')));
                ?>
                    <!-- Executive Review Notice Callout -->
                    <div class="rounded-4 mb-4 p-3.5 p-md-4 shadow-sm" style="background: #FFFDFD; border: 1px solid #FECACA; border-left: 6px solid #DC2626;">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3 pb-2.5 border-bottom" style="border-color: #FEE2E2 !important;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-danger text-white rounded-pill px-3 py-1.5 fw-bold shadow-2xs" style="font-size: 0.78rem;">
                                    <i class="fas fa-triangle-exclamation me-1.5"></i> Perlu Revisi Dokumen
                                </span>
                                <span class="fw-bold text-dark-blue small">
                                    Catatan Evaluasi <?= $isGpmFormRev ? 'GPM Fakultas' : 'Penjaminan Mutu (LPM)' ?>
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2 small" style="font-size: 0.76rem;">
                                <span class="d-inline-flex align-items-center gap-1.5 bg-white border border-danger-subtle rounded-pill px-3 py-1 text-dark shadow-2xs">
                                    <i class="fas <?= $isGpmFormRev ? 'fa-shield-halved text-purple' : 'fa-building-columns text-primary' ?>"></i>
                                    <strong class="text-dark"><?= htmlspecialchars($formRevLabel) ?></strong>
                                </span>
                                <?php if (!empty($formRevDate)): ?>
                                    <span class="d-inline-flex align-items-center gap-1 bg-white border border-danger-subtle rounded-pill px-2.5 py-1 text-muted shadow-2xs">
                                        <i class="far fa-clock text-secondary"></i>
                                        <?= date('d M Y, H:i', strtotime($formRevDate)) ?> WIB
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Feedback Content Area -->
                        <div class="p-3 rounded-3 bg-white border border-danger-subtle mb-3">
                            <div class="text-muted fw-semibold mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.76rem;">
                                <i class="fas fa-comment-dots text-danger"></i> Poin-Poin Perbaikan yang Harus Dipenuhi:
                            </div>
                            <div class="text-dark fw-medium lh-base text-break" style="font-size: 0.88rem; white-space: pre-line;">
                                <?= htmlspecialchars($formRevNote) ?>
                            </div>
                        </div>

                        <!-- Form Catatan Tindak Lanjut Perbaikan oleh Unit -->
                        <div class="p-3 rounded-3 bg-white border border-danger-subtle mb-3">
                            <label class="form-label fw-bold text-dark small mb-1.5 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <span class="d-flex align-items-center gap-1.5 text-primary">
                                    <i class="fas fa-pen-to-square"></i>
                                    <span>Catatan Tindak Lanjut Revisi oleh Unit:</span>
                                </span>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size: 0.7rem;">Sangat Dianjurkan</span>
                            </label>
                            <textarea name="catatan_perbaikan_unit" rows="3" class="form-control rounded-3" 
                                      placeholder="Contoh: Berkas telah disesuaikan pada Bab 2 dan bukti foto/dokumentasi rapat telah ditambahkan sesuai arahan..." 
                                      style="font-size: 0.84rem; line-height: 1.5;"><?= htmlspecialchars($doc['catatan_perbaikan_unit'] ?? '') ?></textarea>
                            <div class="form-text small text-muted mt-1" style="font-size: 0.72rem;">
                                <i class="fas fa-circle-info text-primary me-1"></i> Tuliskan ringkasan bagian apa saja yang telah Anda perbaiki agar reviewer GPM &amp; LPM dapat langsung memeriksa poin-poin tersebut.
                            </div>
                        </div>

                        <!-- Directive Sub-banner -->
                        <div class="d-flex align-items-center gap-2 text-danger small pt-1">
                            <i class="fas fa-circle-info flex-shrink-0"></i>
                            <span>Silakan perbarui isian atau berkas di bawah ini, lalu klik tombol <strong>"Simpan &amp; Ajukan Ulang ke GPM"</strong> untuk verifikasi lanjutan.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-4">
                    <!-- Bagian 1: Identitas & Klasifikasi Dokumen Mutu -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-4.5 bg-white">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
                            <h5 class="fw-bold text-dark-blue mb-0">
                                Bagian 1: Identitas &amp; Klasifikasi Dokumen Mutu
                            </h5>
                            <span class="badge bg-light text-muted border px-3 py-1.5 rounded-pill small">Langkah 1 dari 2</span>
                        </div>

                        <!-- Fixed Unit Info Card -->
                        <div class="p-3.5 rounded-4 mb-4 border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="small text-muted fw-semibold text-uppercase d-block" style="font-size: 0.72rem; letter-spacing: 0.5px;">Unit Pengunggah Dokumen:</span>
                                    <div class="fw-bold text-dark-blue fs-6 mt-0.5">
                                        <i class="fas fa-graduation-cap text-success me-1.5"></i> <?= htmlspecialchars($prodi['nama_prodi']) ?>
                                    </div>
                                    <div class="text-muted small" style="font-size: 0.75rem;">
                                        Jenjang: <?= htmlspecialchars($prodi['jenjang']) ?> &bull; Kode: <?= htmlspecialchars($prodi['kode_prodi']) ?> &bull; <?= htmlspecialchars($prodi['nama_fakultas'] ?? '') ?>
                                    </div>
                                </div>
                                <span class="badge rounded-pill px-3 py-1.5 fw-semibold shadow-2xs" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.78rem;">
                                    Program Studi
                                </span>
                            </div>
                        </div>

                        <!-- Nama Dokumen -->
                        <div class="mb-3">
                            <label for="nama_dokumen" class="form-label fw-semibold small text-secondary">Nama Dokumen Mutu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_dokumen" name="nama_dokumen" 
                                   value="<?= htmlspecialchars($doc['nama_dokumen'] ?? '') ?>" 
                                   placeholder="Contoh: Standar Penilaian Pembelajaran Mahasiswa" required>
                        </div>

                        <!-- Tanggal Dokumen, Tahun Akademik & Nomor Dokumen -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="tanggal_dokumen" class="form-label fw-semibold small text-secondary">
                                    Tanggal Dokumen / SK (Opsional)
                                </label>
                                <input type="date" class="form-control" id="tanggal_dokumen" name="tanggal_dokumen" 
                                       value="<?= htmlspecialchars($currentTanggal) ?>"
                                       onchange="handleSingleDateChange(this.value)">
                                <div class="form-text small text-muted" style="font-size: 0.72rem;">Tanggal pengesahan / terbit (opsional)</div>
                            </div>
                            <div class="col-md-4">
                                <label for="tahun_akademik" class="form-label fw-semibold small text-secondary">
                                    Tahun Akademik <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control input-tahun-akademik" id="tahun_akademik" name="tahun_akademik" 
                                           value="<?= htmlspecialchars($currentTahun) ?>" 
                                           placeholder="Contoh: 2026/2027" maxlength="9" required
                                           onchange="handleSingleTahunChange(this.value)"
                                           oninput="if(/^\d{4}\/\d{4}$/.test(this.value.trim())) handleSingleTahunChange(this.value)">
                                    <button type="button" class="btn btn-outline-secondary bg-white border-start-0 text-primary px-2.5"
                                            onclick="const el=document.getElementById('tahun_akademik'); if(el){el.focus();el.select();}"
                                            title="Edit Tahun Akademik (ketik tahun awal, misal 2026 otomatis menjadi 2026/2027)">
                                        <i class="fas fa-pen" style="font-size: 0.82rem;"></i>
                                    </button>
                                </div>
                                <div class="form-text small text-muted" style="font-size: 0.72rem;">
                                    Bisa diedit (ketik awal misal 2026 &rarr; 2026/2027) atau ikut tanggal
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="nomor_dokumen" class="form-label fw-semibold small text-secondary">Nomor Dokumen / SK (Opsional)</label>
                                <input type="text" class="form-control" id="nomor_dokumen" name="nomor_dokumen" 
                                       value="<?= htmlspecialchars($doc['nomor_dokumen'] ?? '') ?>" 
                                       placeholder="Contoh: SK-PRODI/2026/01">
                            </div>
                        </div>

                        <!-- Banner Status Akses Upload & Tenggat Waktu (Single Edit) -->
                        <div id="singleAccessAlert" class="mb-3 d-none"></div>

                        <!-- Siklus PPEPP (5 Interactive Cards) -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold small text-secondary mb-0">
                                    Kategori Siklus PPEPP <span class="text-danger">*</span>
                                </label>
                                <span class="text-muted small" style="font-size: 0.72rem;">Wajib pilih salah satu tahapan</span>
                            </div>
                            
                            <div class="ppepp-cycle-grid" id="cycleGrid">
                                <?php foreach ($siklusDefinitions as $val => $opt): 
                                    $isSelected = ($currentSiklus === $val);
                                ?>
                                    <label class="ppepp-cycle-card <?= $opt['theme'] ?> <?= $isSelected ? 'selected' : '' ?>">
                                        <input type="radio" name="siklus" value="<?= $val ?>" class="ppepp-cycle-radio" <?= $isSelected ? 'checked' : '' ?> onchange="updateSiklusSelection(this)">
                                        <div class="ppepp-cycle-badge"><?= $opt['code'] ?></div>
                                        <div class="ppepp-cycle-icon-wrap">
                                            <i class="fas <?= $opt['icon'] ?>"></i>
                                        </div>
                                        <div class="ppepp-cycle-title"><?= $opt['title'] ?></div>
                                        <div class="ppepp-cycle-sub"><?= $opt['code'] ?></div>
                                        <div class="ppepp-cycle-check"><i class="fas fa-check"></i></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Bidang / Standar Utama Dropdown (WAJIB DIISI, Adaptif Sesuai Tahun Akademik) -->
                        <div class="mb-2">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                                <label for="bidang_id" id="singleBidangLabel" class="form-label fw-semibold small text-secondary mb-0">
                                    <?= ($singleSchemaMode === '2026') ? 'Standar Utama' : 'Bidang' ?> <span class="text-danger">*</span>
                                </label>
                                <span id="singleSchemaBadge" class="badge rounded-pill px-2.5 py-1 fw-semibold" style="<?= ($singleSchemaMode === '2026') ? 'background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE;' : 'background:#F1F5F9; color:#334155; border:1px solid #CBD5E1;' ?> font-size:0.71rem;">
                                    <?= ($singleSchemaMode === '2026') ? '<i class="fas fa-sparkles me-1"></i> Skema 2026/2027+: Standar &rarr; Kelompok &rarr; Pernyataan' : '<i class="fas fa-layer-group me-1"></i> Skema &lt; 2026/2027: Berbasis Bidang' ?>
                                </span>
                            </div>
                            <?php if ($isLegacyIn2026Fallback): ?>
                                <div class="alert alert-info border border-info-subtle rounded-3 p-2.5 mb-2 small d-flex align-items-start gap-2" style="font-size:0.78rem;">
                                    <i class="fas fa-circle-info text-primary mt-0.5"></i>
                                    <div>Dokumen uji TA 2026/2027 ini masih memakai Bidang skema lama (<strong><?= htmlspecialchars($legacyFallbackBidangObj['nama_bidang'] ?? 'Bidang Lama') ?></strong>). Anda dapat langsung memilih <strong>Standar Utama 2026/2027+</strong> di bawah ini untuk memigrasikannya, atau biarkan apa adanya bila belum diubah.</div>
                                </div>
                            <?php endif; ?>
                            <select class="form-select" id="bidang_id" name="bidang_id" required onchange="handleSingleBidangChange(this.value)">
                                <?php if ($singleSchemaMode === '2026' || $isLegacyIn2026Fallback): ?>
                                    <option value="">-- Pilih Standar Utama --</option>
                                    <?php foreach ($bidang2026List as $b): ?>
                                        <option value="<?= $b['id'] ?>" data-versi="2026" <?= (($doc['bidang_id'] ?? '') == $b['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($b['nama_bidang']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($isLegacyIn2026Fallback && $legacyFallbackBidangObj): ?>
                                        <optgroup label="Bidang Skema Lama (Terpasang Saat Ini)">
                                            <option value="<?= $legacyFallbackBidangObj['id'] ?>" data-versi="legacy" selected>
                                                <?= htmlspecialchars($legacyFallbackBidangObj['nama_bidang']) ?> (Skema Lama)
                                            </option>
                                        </optgroup>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <option value="">-- Pilih Bidang --</option>
                                    <?php foreach ($bidangLegacyList as $b): ?>
                                        <option value="<?= $b['id'] ?>" data-versi="legacy" <?= (($doc['bidang_id'] ?? '') == $b['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($b['nama_bidang']) ?> <?= !empty($b['kode_bidang']) ? '('.htmlspecialchars($b['kode_bidang']).')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <div class="form-text small" id="singleBidangHint" style="font-size: 0.72rem;">
                                <?= ($singleSchemaMode === '2026')
                                    ? 'Kelompok &amp; Nomor/Pernyataan Standar pada setiap berkas atau tautan di bawah akan otomatis mengikuti Standar Utama yang dipilih.'
                                    : 'Standar mutu berkas &amp; tautan di bawah akan otomatis disesuaikan dengan Bidang yang dipilih.' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Berkas Lampiran & Kontrol Akses -->
                    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-4.5 bg-white" id="rightUploadCol">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
                            <h5 class="fw-bold text-dark-blue mb-0">
                                Bagian 2: Berkas Lampiran &amp; Hak Akses Publik
                            </h5>
                            <span class="badge bg-light text-muted border px-3 py-1.5 rounded-pill small">Langkah 2 dari 2</span>
                        </div>

                        <!-- Interactive Method Cards -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-dark mb-2.5 d-flex align-items-center gap-1.5">
                                <i class="fas fa-layer-group text-primary"></i> Pilih Metode Penyediaan Berkas <span class="text-danger">*</span>
                            </label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= ($currentJenis === 'file') ? 'active' : '' ?>" 
                                         id="card_method_file" onclick="toggleUploadMethod('file')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_file" value="file" <?= ($currentJenis === 'file') ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #FEE2E2; color: #DC2626; font-size: 0.9rem;">
                                                <i class="fas fa-file-arrow-up"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Berkas Dokumen</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">PDF, DOCX, XLSX</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= ($currentJenis === 'file') ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= ($currentJenis === 'link') ? 'active' : '' ?>" 
                                         id="card_method_link" onclick="toggleUploadMethod('link')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_link" value="link" <?= ($currentJenis === 'link') ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #E0F2FE; color: #0284C7; font-size: 0.9rem;">
                                                <i class="fab fa-google-drive"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Google Drive</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Tautan Berbagi Link</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= ($currentJenis === 'link') ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= ($currentJenis === 'kombinasi') ? 'active' : '' ?>" 
                                         id="card_method_kombinasi" onclick="toggleUploadMethod('kombinasi')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_kombinasi" value="kombinasi" <?= ($currentJenis === 'kombinasi') ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #F3E8FF; color: #7E22CE; font-size: 0.9rem;">
                                                <i class="fas fa-layer-group"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Kombinasi</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Berkas &amp; Link GDrive</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= ($currentJenis === 'kombinasi') ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                            <!-- Section Unggah Berkas Fisik -->
                            <div id="section_file" style="<?= ($currentJenis === 'file' || $currentJenis === 'kombinasi') ? '' : 'display:none;' ?>">
                                <!-- Existing Files -->
                                <?php if (!empty($docFiles)): ?>
                                    <div class="mb-3.5">
                                        <label class="form-label fw-semibold small text-secondary d-flex justify-content-between mb-2">
                                            <span>Berkas Tersimpan Saat Ini:</span>
                                            <span class="badge bg-light text-secondary border"><?= count($docFiles) ?> Berkas</span>
                                        </label>
                                        <div class="d-flex flex-column gap-3" id="existingFilesContainer">
                                            <?php foreach ($docFiles as $f): 
                                                $fLimited = isset($f['is_page_limited']) ? (int)$f['is_page_limited'] === 1 : true;
                                                $fLimitVal = isset($f['public_page_limit']) && (int)$f['public_page_limit'] > 0 ? (int)$f['public_page_limit'] : 1;
                                                $fCanDownload = !empty($f['can_download_public']) && (int)$f['can_download_public'] === 1;
                                                $fSubIds = !empty($f['sub_bidang_ids']) 
                                                    ? (is_array($f['sub_bidang_ids']) ? $f['sub_bidang_ids'] : json_decode($f['sub_bidang_ids'], true)) 
                                                    : (!empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : []);
                                                if (!is_array($fSubIds)) $fSubIds = [];
                                                $fButirIds = !empty($f['butir_ids'])
                                                    ? (is_array($f['butir_ids']) ? $f['butir_ids'] : json_decode($f['butir_ids'], true))
                                                    : $docButirIds;
                                                if (!is_array($fButirIds)) $fButirIds = [];
                                                $fPickerSelected = ($singleSchemaMode === '2026') ? $fButirIds : $fSubIds;
                                                $fSize = !empty($f['file_size']) ? (is_numeric($f['file_size']) ? number_format($f['file_size']/1024, 1).' KB' : $f['file_size']) : 'Berkas';
                                                $fExt = strtolower($f['file_extension'] ?? pathinfo($f['file_name'] ?? '', PATHINFO_EXTENSION));
                                                $fMeta = get_portal_file_meta($f['file_path'] ?? '', $fExt, $f['file_category'] ?? '');
                                            ?>
                                                <div class="card p-3.5 bg-white border rounded-4 shadow-2xs existing-file-item transition-all" id="existingFileRow_<?= $f['id'] ?>">
                                                    <div class="d-flex align-items-center justify-content-between gap-2 pb-2.5 border-bottom transition-all" id="existingFileHeader_<?= $f['id'] ?>">
                                                        <div class="d-flex align-items-center gap-2.5 text-truncate" style="min-width: 0;">
                                                            <div class="p-2 rounded-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="<?= $fMeta['badge_style'] ?> width: 38px; height: 38px;">
                                                                <i class="<?= $fMeta['icon'] ?> <?= $fMeta['color_class'] ?> fa-lg"></i>
                                                            </div>
                                                            <div class="text-truncate">
                                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                                    <span class="fw-bold text-dark text-truncate" id="existingFileNameText_<?= $f['id'] ?>" style="font-size: 0.88rem; transition: all 0.2s ease;"><?= htmlspecialchars($f['file_name']) ?></span>
                                                                    <span class="badge bg-danger rounded-pill px-2.5 py-0.5 d-none shadow-2xs" id="delBadge_<?= $f['id'] ?>" style="font-size: 0.7rem; font-weight: 600;">
                                                                        <i class="fas fa-trash-can me-1"></i>Akan Dihapus
                                                                    </span>
                                                                </div>
                                                                <span class="badge rounded-pill mt-0.5 me-1 fw-bold" style="<?= $fMeta['badge_style'] ?> font-size: 0.68rem;">
                                                                    <?= htmlspecialchars($fMeta['tag']) ?>
                                                                </span>
                                                                <span class="badge bg-light text-muted border mt-0.5" style="font-size: 0.72rem;">
                                                                    <?= $fSize ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                            <a href="<?= base_url($f['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1.5 fw-semibold" id="viewBtn_<?= $f['id'] ?>" title="Unduh / Lihat" style="font-size: 0.78rem;">
                                                                <i class="fas fa-eye"></i> <span>Lihat</span>
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1.5 fw-semibold transition-all" id="delBtn_<?= $f['id'] ?>" title="Hapus Berkas Ini" onclick="markFileForDeletion(<?= $f['id'] ?>)" style="font-size: 0.78rem;">
                                                                <i class="fas fa-trash-can text-danger me-1"></i> <span>Hapus</span>
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div id="existingFileBody_<?= $f['id'] ?>" class="existing-file-body transition-all">
                                                        <div class="mt-2.5 mb-2">
                                                            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                                <i class="fas fa-pen-to-square text-primary"></i> Nama Berkas (Bisa diubah / rename):
                                                            </label>
                                                            <input type="text" class="form-control py-1.5" name="existing_file_name[<?= $f['id'] ?>]" value="<?= htmlspecialchars($f['file_name']) ?>" placeholder="Nama berkas...">
                                                        </div>

                                                        <div class="mt-2.5">
                                                            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                                <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas Ini:
                                                            </label>
                                                            <textarea class="form-control py-2" name="existing_file_narasi[<?= $f['id'] ?>]" rows="1" placeholder="Tuliskan keterangan isi berkas ini..."><?= htmlspecialchars($f['narasi'] ?? '') ?></textarea>
                                                        </div>

                                                        <!-- Standar Mutu Picker Per-File -->
                                                        <?= render_sub_standar_picker_html("existing_file_sub_bidang[{$f['id']}][]", $fPickerSelected, "ex_file_{$f['id']}", $bidangList, $subBidangList, $doc['bidang_id'] ?? null, $singleSchemaMode, $butirList) ?>

                                                        <!-- Per-File Access Settings (2-Card Pill System) -->
                                                        <div class="row g-2.5 mt-2.5">
                                                            <div class="col-md-7">
                                                                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_limit_sw_<?= $f['id'] ?>" name="existing_file_is_limited[<?= $f['id'] ?>]" value="1" <?= $fLimited ? 'checked' : '' ?> onchange="document.getElementById('ex_limit_wrap_<?= $f['id'] ?>').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                                                                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="ex_limit_sw_<?= $f['id'] ?>" style="font-size: 0.82rem;">
                                                                            Batasi Pratinjau
                                                                        </label>
                                                                    </div>
                                                                    <div class="input-group input-group-sm" id="ex_limit_wrap_<?= $f['id'] ?>" style="width: 100px; <?= $fLimited ? 'display:inline-flex;' : 'display:none;' ?>">
                                                                        <input type="number" class="form-control text-center py-1 fw-bold" name="existing_file_page_limit[<?= $f['id'] ?>]" min="1" max="50" value="<?= $fLimitVal ?>" style="font-size: 0.78rem;">
                                                                        <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-5">
                                                                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_dl_sw_<?= $f['id'] ?>" name="existing_file_can_download[<?= $f['id'] ?>]" value="1" <?= $fCanDownload ? 'checked' : '' ?> style="width: 2.2em; height: 1.2em;">
                                                                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="ex_dl_sw_<?= $f['id'] ?>" style="font-size: 0.82rem;">
                                                                            Unduh Publik
                                                                        </label>
                                                                    </div>
                                                                    <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="delete-indicator text-danger small fw-semibold d-none mt-2 p-2 rounded-2 bg-danger bg-opacity-10 border border-danger-subtle d-flex align-items-center gap-1.5" id="delInd_<?= $f['id'] ?>" style="font-size: 0.74rem;">
                                                        <i class="fas fa-triangle-exclamation flex-shrink-0 text-danger"></i>
                                                        <span>Berkas akan dihapus saat disimpan. Klik <strong>Batal Hapus</strong> untuk mengembalikan rincian berkas.</span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Dropzone Berkas Baru -->
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2.5">
                                        <label class="form-label fw-bold small text-dark mb-0 d-flex align-items-center gap-1.5">
                                            <i class="fas fa-file-arrow-up text-secondary"></i>
                                            <span><?= !empty($docFiles) ? 'Tambah Berkas Baru' : 'Berkas Dokumen *' ?></span>
                                        </label>
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 File</span>
                                    </div>
                                    <div class="upload-dropzone-box text-center cursor-pointer shadow-2xs mb-2" id="fileDropZone" onclick="document.getElementById('single_files').click()">
                                        <div class="mb-2">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary shadow-2xs" style="width: 50px; height: 50px;">
                                                <i class="fas fa-cloud-arrow-up fa-lg"></i>
                                            </span>
                                        </div>
                                        <div class="fw-bold text-dark mb-2 small">Pilih Berkas Dokumen &amp; Lampiran</div>
                                        <div class="d-flex justify-content-center gap-1.5 flex-wrap my-2.5">
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;"><i class="fas fa-file-pdf me-0.5"></i> PDF</span>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;"><i class="fas fa-file-word me-0.5"></i> DOCX / ODT</span>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;"><i class="fas fa-file-excel me-0.5"></i> XLSX</span>
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;"><i class="fas fa-file-powerpoint me-0.5"></i> PPTX</span>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-0.5" style="font-size: 0.7rem;">Semua Format Aman &bull; Maks 25 MB</span>
                                        </div>
                                        <input type="file" id="single_files" name="files[]" multiple class="d-none" onchange="handleSingleFileInput(this)">
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 py-2 fw-semibold shadow-xs my-1" style="font-size: 0.8rem;" onclick="event.stopPropagation(); triggerAddMoreSingleFiles()">
                                            <i class="fas fa-plus me-1"></i> Telusuri &amp; Tambah Berkas
                                        </button>
                                        <div class="text-muted mt-2.5 d-flex align-items-center justify-content-center gap-1.5" style="font-size: 0.73rem;">
                                            <i class="fas fa-lightbulb text-warning"></i> <span>Tarik &amp; lepas berkas ke area ini atau klik tombol di atas</span>
                                        </div>
                                    </div>
                                    <div id="newFilesPreviewContainer" class="d-flex flex-column gap-2 mt-2"></div>
                                    <button type="button" id="btnAddMoreSingleFilesBtn" class="btn btn-sm btn-outline-primary rounded-pill w-100 py-2 fw-semibold mt-2" style="display:none;" onclick="triggerAddMoreSingleFiles()">
                                        <i class="fas fa-plus me-1.5"></i> Tambah Berkas Lainnya
                                    </button>
                                </div>
                            </div>

                            <!-- Section Tautan Google Drive -->
                            <div id="section_link" style="<?= ($currentJenis === 'link' || $currentJenis === 'kombinasi') ? '' : 'display:none;' ?>">
                                <div class="alert alert-info border-0 p-3 rounded-3 mb-3 d-flex align-items-start gap-2.5 shadow-2xs" style="background: #EFF6FF; border-left: 3.5px solid #3B82F6 !important;">
                                    <i class="fas fa-circle-info text-primary mt-1 flex-shrink-0" style="font-size: 0.9rem;"></i>
                                    <div class="small" style="font-size: 0.75rem; line-height: 1.45; color: #1E40AF;">
                                        <strong>Panduan Hak Akses:</strong> Pastikan tautan Google Drive disetel ke <em>"Siapa saja yang memiliki tautan"</em> (Pelihat/Viewer) agar berkas dapat diakses dan ditinjau oleh tim penjaminan mutu.
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-2.5">
                                    <label class="form-label fw-bold small text-dark mb-0 d-flex align-items-center gap-1.5">
                                        <i class="fab fa-google-drive text-primary"></i> Daftar Tautan Dokumen <span class="text-danger">*</span>
                                    </label>
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Link</span>
                                </div>
                                
                                <div id="gdriveLinksContainer" class="d-flex flex-column gap-3 mb-3">
                                    <?php 
                                    $savedLinks = parse_external_links($doc['external_link'] ?? '');
                                    if (empty($savedLinks)):
                                        $initSubIds = !empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : [];
                                        $initPickerSelected = ($singleSchemaMode === '2026') ? $docButirIds : $initSubIds;
                                    ?>
                                        <div class="gdrive-link-row card p-3.5 bg-white border rounded-4 shadow-2xs">
                                            <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
                                                <span class="fw-bold text-dark-blue d-flex align-items-center gap-2 gdrive-row-title" style="font-size: 0.88rem;">
                                                    <div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0">
                                                        <i class="fab fa-google-drive"></i>
                                                    </div>
                                                    <span>Tautan Berkas #1</span>
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold" style="font-size: 0.78rem;" onclick="removeSingleGdriveLinkRow(this)" title="Batalkan / Hapus tautan ini">
                                                    <i class="fas fa-trash-can me-1"></i> Hapus
                                                </button>
                                            </div>
                                            <div class="mt-2.5 mb-2">
                                                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                    <i class="fas fa-file-lines text-primary"></i> URL Tautan Dokumen (Google Drive): <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light text-primary px-3"><i class="fas fa-link"></i></span>
                                                    <input type="url" class="form-control py-2 gdrive-doc-input" name="external_links[]" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
                                                </div>
                                                <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
                                                <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                                                    <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code> atau Google Docs/Sheets). <strong>Tautan folder tidak diperbolehkan.</strong>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan (Opsional):
                                                </label>
                                                <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini (opsional)..."></textarea>
                                            </div>
                                            <!-- Standar Mutu Picker Per-Link -->
                                            <?= render_sub_standar_picker_html("external_link_sub_bidang[0][]", $initPickerSelected, "init_link_0", $bidangList, $subBidangList, $doc['bidang_id'] ?? null, $singleSchemaMode, $butirList) ?>
                                            
                                            <!-- Per-Link Access Settings -->
                                            <div class="row g-2.5 mt-2.5">
                                                <div class="col-md-7">
                                                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="init_link_limit_sw_0" name="external_link_is_limited[0]" value="1" checked onchange="document.getElementById('init_link_limit_wrap_0').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                                                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="init_link_limit_sw_0" style="font-size: 0.82rem;">
                                                                Batasi Pratinjau
                                                            </label>
                                                        </div>
                                                        <div class="input-group input-group-sm" id="init_link_limit_wrap_0" style="width: 100px;">
                                                            <input type="number" class="form-control text-center py-1 fw-bold" name="external_link_page_limit[0]" min="1" max="50" value="1" style="font-size: 0.78rem;">
                                                            <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="init_link_dl_sw_0" name="external_link_can_download[0]" value="1" style="width: 2.2em; height: 1.2em;">
                                                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="init_link_dl_sw_0" style="font-size: 0.82rem;">
                                                                Unduh Publik
                                                            </label>
                                                        </div>
                                                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: foreach ($savedLinks as $lIdx => $l): 
                                        $lSubIds = !empty($l['sub_bidang_ids']) 
                                            ? (is_array($l['sub_bidang_ids']) ? $l['sub_bidang_ids'] : json_decode($l['sub_bidang_ids'], true)) 
                                            : (!empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : []);
                                        if (!is_array($lSubIds)) $lSubIds = [];
                                        $lButirIds = !empty($l['butir_ids']) ? (is_array($l['butir_ids']) ? $l['butir_ids'] : (json_decode((string)$l['butir_ids'], true) ?: [])) : $docButirIds;
                                        $lPickerSelected = ($singleSchemaMode === '2026') ? $lButirIds : $lSubIds;
                                        $lLimited = isset($l['is_page_limited']) ? (int)$l['is_page_limited'] === 1 : true;
                                        $lLimitVal = isset($l['public_page_limit']) && (int)$l['public_page_limit'] > 0 ? (int)$l['public_page_limit'] : 1;
                                        $lCanDownload = !empty($l['can_download_public']) && (int)$l['can_download_public'] === 1;
                                    ?>
                                        <div class="gdrive-link-row card p-3.5 bg-white border rounded-4 shadow-2xs">
                                            <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
                                                <span class="fw-bold text-dark-blue d-flex align-items-center gap-2 gdrive-row-title" style="font-size: 0.88rem;">
                                                    <div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0">
                                                        <i class="fab fa-google-drive"></i>
                                                    </div>
                                                    <span>Tautan Berkas #<?= $lIdx + 1 ?></span>
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold" style="font-size: 0.78rem;" onclick="removeSingleGdriveLinkRow(this)" title="Batalkan / Hapus tautan ini">
                                                    <i class="fas fa-trash-can me-1"></i> Hapus
                                                </button>
                                            </div>
                                            <div class="mt-2.5 mb-2">
                                                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                    <i class="fas fa-file-lines text-primary"></i> URL Tautan Dokumen (Google Drive): <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light text-primary px-3"><i class="fas fa-link"></i></span>
                                                    <input type="url" class="form-control py-2 gdrive-doc-input" name="external_links[]" value="<?= htmlspecialchars($l['url']) ?>" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
                                                </div>
                                                <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
                                                <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                                                    <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code> atau Google Docs/Sheets). <strong>Tautan folder tidak diperbolehkan.</strong>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan (Opsional):
                                                </label>
                                                <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini (opsional)..."><?= htmlspecialchars($l['narasi'] ?? '') ?></textarea>
                                            </div>
                                            <!-- Standar Mutu Picker Per-Link -->
                                            <?= render_sub_standar_picker_html("external_link_sub_bidang[{$lIdx}][]", $lPickerSelected, "ex_link_{$lIdx}", $bidangList, $subBidangList, $doc['bidang_id'] ?? null, $singleSchemaMode, $butirList) ?>

                                            <!-- Per-Link Access Settings -->
                                            <div class="row g-2.5 mt-2.5">
                                                <div class="col-md-7">
                                                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_link_limit_sw_<?= $lIdx ?>" name="external_link_is_limited[<?= $lIdx ?>]" value="1" <?= $lLimited ? 'checked' : '' ?> onchange="document.getElementById('ex_link_limit_wrap_<?= $lIdx ?>').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                                                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="ex_link_limit_sw_<?= $lIdx ?>" style="font-size: 0.82rem;">
                                                                Batasi Pratinjau
                                                            </label>
                                                        </div>
                                                        <div class="input-group input-group-sm" id="ex_link_limit_wrap_<?= $lIdx ?>" style="width: 100px; <?= $lLimited ? 'display:inline-flex;' : 'display:none;' ?>">
                                                            <input type="number" class="form-control text-center py-1 fw-bold" name="external_link_page_limit[<?= $lIdx ?>]" min="1" max="50" value="<?= $lLimitVal ?>" style="font-size: 0.78rem;">
                                                            <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_link_dl_sw_<?= $lIdx ?>" name="external_link_can_download[<?= $lIdx ?>]" value="1" <?= $lCanDownload ? 'checked' : '' ?> style="width: 2.2em; height: 1.2em;">
                                                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="ex_link_dl_sw_<?= $lIdx ?>" style="font-size: 0.82rem;">
                                                                Unduh Publik
                                                            </label>
                                                        </div>
                                                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill w-100 py-2.5 fw-semibold mb-2" onclick="addSingleGdriveLinkRow()">
                                    <i class="fas fa-plus me-1.5"></i> Tambah Tautan Lain
                                </button>
                            </div>

                            <!-- Action Submit Buttons -->
                            <div class="mt-4 pt-3.5 border-top">
                                <div class="d-flex flex-column flex-sm-row justify-content-end align-items-center gap-2.5">
                                    <button type="submit" name="action_submit" value="draft" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold rounded-pill w-100 w-sm-auto order-2 order-sm-1" id="btnSubmitDraftSingle">
                                        <i class="fas fa-floppy-disk me-1.5"></i> Simpan Sebagai Draf
                                    </button>
                                    <button type="submit" name="action_submit" value="publish" class="btn btn-warning px-4 py-2.5 fw-bold rounded-pill text-dark shadow-sm w-100 w-sm-auto order-1 order-sm-2" id="btnSubmitPublishSingle">
                                        <i class="fas fa-paper-plane me-1.5"></i> <?= in_array($doc['status_review'] ?? '', ['perlu_perbaikan', 'revisi_gpm', 'revisi_lpm', 'sudah_diperbaiki']) ? 'Simpan &amp; Ajukan Ulang ke GPM' : 'Simpan &amp; Ajukan ke GPM' ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    <?php else: ?>
        <!-- ========================================== -->
        <!-- INFO TAUTAN KE JUDUL SIKLUS PPEPP          -->
        <!-- ========================================== -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white" style="border: 1px solid #E2E8F0 !important; background: linear-gradient(135deg, #F8FAFC 0%, #EFF6FF 100%);">
            <div class="card-body p-3.5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 44px; height: 44px;">
                        <i class="fas fa-folder-tree fa-lg"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark-blue small mb-0.5">Ingin Melanjutkan Dokumen dari Judul yang Sudah Ada?</div>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            Setiap judul siklus PPEPP dapat dilengkapi bertahap (Penetapan &rarr; Pelaksanaan &rarr; Evaluasi &rarr; Pengendalian &rarr; Peningkatan). Anda dapat melihat progres kelengkapan judul siklus dan menambahkan dokumen lanjutan di menu terpisah.
                        </div>
                    </div>
                </div>
                <a href="<?= base_url('prodi/dokumen/cycles') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 flex-shrink-0 text-nowrap shadow-2xs">
                    <i class="fas fa-list-check"></i>
                    <span>Lihat Judul yang Sudah Ada</span>
                    <i class="fas fa-arrow-right ms-1 small"></i>
                </a>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODE CREATE: BATCH MULTI-UPLOAD (1-10 DOK)  -->
        <!-- ========================================== -->
        <form action="<?= base_url('prodi/dokumen/save') ?>" method="POST" id="batchDocForm" novalidate>
            
            <!-- Banner Mode Kelanjutan Judul PPEPP -->
            <div id="activeContinuationBanner" class="card border-0 shadow-sm rounded-4 p-3.5 mb-4 text-white" style="background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%); display: none;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-white text-primary flex-shrink-0 shadow-sm" style="width: 40px; height: 40px; font-size: 1.1rem;">
                            <i class="fas fa-link"></i>
                        </div>
                        <div>
                            <div class="badge rounded-pill px-2.5 py-0.5 bg-white bg-opacity-25 text-white fw-semibold mb-1" style="font-size: 0.72rem;">
                                Mode Dokumen Lanjutan PPEPP Aktif
                            </div>
                            <div class="fw-bold" style="font-size: 0.95rem;">
                                Melanjutkan Judul: <span id="continuationJudulText" class="text-warning fw-bold">-</span>
                            </div>
                            <div class="small text-white-50" style="font-size: 0.76rem;">
                                Tahap: <strong id="continuationStageText" class="text-white">-</strong> &bull; Standar: <span id="continuationBidangText" class="text-white">-</span>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light text-dark fw-bold rounded-pill px-3 py-1.5 shadow-2xs d-inline-flex align-items-center gap-1.5" onclick="resetFormToNewCycle()">
                        <i class="fas fa-xmark"></i> Batal / Buat Judul Baru
                    </button>
                </div>
            </div>

            <!-- Quick Helper & Action Bar -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3.5 rounded-4 bg-white border shadow-2xs mb-4 gap-3" style="border: 1px solid #E2E8F0 !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width:42px; height:42px; background: #059669;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark-blue small" id="formHeaderTitle">Formulir Multi-Unggah Dokumen Mutu Program Studi</div>
                        <div class="text-muted" style="font-size: 0.72rem;" id="formHeaderSubtitle">Anda dapat mengunggah hingga 10 dokumen mutu sekaligus dalam satu kali proses simpan.</div>
                    </div>
                </div>
                <div class="d-flex flex-column align-items-stretch align-items-md-end gap-1.5">
                    <button type="button" id="btnAddDocCard"
                            class="btn btn-sm btn-primary bg-scu-blue border-0 rounded-pill px-3.5 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-1.5 shadow-xs"
                            onclick="addNewDocCard()"
                            title="Tambah Kartu Dokumen">
                        <i class="fas fa-plus"></i>
                        <span>Tambah Kartu Dokumen</span>
                    </button>
                    <div id="addCardRequirementHint" class="text-warning-emphasis bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-pill px-2.5 py-1 fw-medium text-md-end d-none" style="font-size: 0.72rem; line-height: 1.3;">
                        <i class="fas fa-circle-info me-1"></i>Batas maksimal 10 kartu dokumen telah tercapai.
                    </div>
                </div>
            </div>

            <!-- Container Kartu-Kartu Dokumen -->
            <div id="batchCardsContainer" class="d-flex flex-column gap-4 mb-4">
                <!-- Kartu pertama akan di-render di sini oleh JavaScript -->
            </div>

            <!-- Bottom Floating Action Bar -->
            <div class="card bg-white border shadow-lg rounded-4 p-3.5 sticky-bottom" style="z-index: 1020; margin-bottom: 2rem; border-color: #E2E8F0 !important;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border px-3 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                            Total Kartu: <strong id="totalCardCounter" class="text-dark">1</strong> / 10 Dokumen
                        </span>
                        <span class="text-muted small d-none d-md-inline" style="font-size: 0.75rem;">
                            Pastikan kolom bertanda bintang (*) termasuk Standar Mutu telah terisi.
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 w-100 w-sm-auto justify-content-end">
                        <button type="submit" name="action_submit" value="draft" class="btn btn-outline-secondary rounded-pill px-3.5 py-2.5 fw-semibold d-flex align-items-center gap-2" id="btnSubmitDraftBatch">
                            <i class="fas fa-floppy-disk"></i>
                            <span>Simpan Sebagai Draf</span>
                        </button>
                        <button type="submit" name="action_submit" value="publish" class="btn btn-warning rounded-pill px-4 py-2.5 fw-bold text-dark shadow-sm d-flex align-items-center gap-2" id="btnSubmitPublishBatch">
                            <i class="fas fa-paper-plane"></i>
                            <span>Terbitkan &amp; Ajukan ke GPM</span>
                        </button>
                    </div>
                </div>
            </div>

        </form>
    <?php endif; ?>
</div>

<!-- ========================================== -->
<!-- JAVASCRIPT LOGIC FORM ADMIN PRODI          -->
<!-- ========================================== -->
<script>
const SIKLUS_DEFS = <?= json_encode($siklusDefinitions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || {};
const ALL_BIDANGS_DATA = <?= json_encode($bidangList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const BIDANGS_DATA = <?= json_encode($bidangLegacyList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const STANDAR_2026_DATA = <?= json_encode($bidang2026List ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const SUB_BIDANGS_DATA = <?= json_encode($subLegacyList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const SUB_STANDAR_2026_DATA = <?= json_encode($sub2026List ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const BUTIR_2026_DATA = <?= json_encode($butirList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const LEGACY_FALLBACK_BIDANG = <?= json_encode($legacyFallbackBidangObj ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const PRODI_NAME = <?= json_encode($prodi['nama_prodi'] ?? 'Program Studi') ?>;
const PRODI_JENJANG = <?= json_encode($prodi['jenjang'] ?? 'S1') ?>;
const IS_EDIT_MODE = <?= $isEdit ? 'true' : 'false' ?>;
const PRESET_CYCLE = <?= json_encode($presetCycle ?? null) ?>;
const PRESET_SIKLUS = <?= json_encode($presetSiklus ?? null) ?>;
const EXISTING_CYCLES_DATA = <?= json_encode($existingCycles ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];

// Sub-bidang filtering helper
function getFilteredSubBidang(bidangId) {
    if (!bidangId || !Array.isArray(SUB_BIDANGS_DATA)) return [];
    return SUB_BIDANGS_DATA.filter(sb => sb.bidang_id == bidangId);
}

// Single Edit Mode Helpers
function updateSingleSchemaLabels(mode) {
    const form = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
    if (form) form.setAttribute('data-schema-mode', mode);
    const lbl = document.getElementById('singleBidangLabel');
    if (lbl) lbl.innerHTML = (mode === '2026' ? 'Standar Utama' : 'Bidang') + ' <span class="text-danger">*</span>';
    const badge = document.getElementById('singleSchemaBadge');
    if (badge) {
        if (mode === '2026') {
            badge.style.cssText = 'background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE; font-size:0.71rem;';
            badge.innerHTML = '<i class="fas fa-sparkles me-1"></i> Skema 2026/2027+: Standar &rarr; Kelompok &rarr; Pernyataan';
        } else {
            badge.style.cssText = 'background:#F1F5F9; color:#334155; border:1px solid #CBD5E1; font-size:0.71rem;';
            badge.innerHTML = '<i class="fas fa-layer-group me-1"></i> Skema &lt; 2026/2027: Berbasis Bidang';
        }
    }
    const hint = document.getElementById('singleBidangHint');
    if (hint) {
        hint.textContent = mode === '2026'
            ? 'Kelompok & Nomor/Pernyataan Standar pada setiap berkas atau tautan di bawah akan otomatis mengikuti Standar Utama yang dipilih.'
            : 'Standar mutu berkas & tautan di bawah akan otomatis disesuaikan dengan Bidang yang dipilih.';
    }
}

function handleSingleBidangChange(bidangId) {
    const sel = document.getElementById('bidang_id');
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    const optVersi = opt ? opt.getAttribute('data-versi') : null;
    const form = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
    const taVal = document.getElementById('tahun_akademik')?.value || '';
    let mode = optVersi || (form ? form.getAttribute('data-schema-mode') : null) || (isNewStandarPeriodJS(taVal) ? '2026' : 'legacy');
    if (!bidangId) mode = isNewStandarPeriodJS(taVal) ? '2026' : 'legacy';
    updateSingleSchemaLabels(mode);
    const rightCol = document.getElementById('rightUploadCol');
    if (rightCol) {
        updateSubStandarPickersInContainer(rightCol, bidangId, mode);
    }
}

function updateSiklusSelection(radio) {
    document.querySelectorAll('.ppepp-cycle-card').forEach(c => c.classList.remove('selected'));
    const parentCard = radio.closest('.ppepp-cycle-card');
    if (parentCard) parentCard.classList.add('selected');
}

function toggleUploadMethod(method) {
    const fileSec = document.getElementById('section_file');
    const linkSec = document.getElementById('section_link');
    if (fileSec) fileSec.style.display = (method === 'file' || method === 'kombinasi') ? 'block' : 'none';
    if (linkSec) linkSec.style.display = (method === 'link' || method === 'kombinasi') ? 'block' : 'none';

    const rFile = document.getElementById('jenis_file');
    const rLink = document.getElementById('jenis_link');
    const rKomb = document.getElementById('jenis_kombinasi');
    if (rFile) rFile.checked = (method === 'file');
    if (rLink) rLink.checked = (method === 'link');
    if (rKomb) rKomb.checked = (method === 'kombinasi');

    ['file', 'link', 'kombinasi'].forEach(m => {
        const card = document.getElementById(`card_method_${m}`);
        if (card) {
            const badge = card.querySelector('.method-check-badge');
            if (m === method) {
                card.classList.add('active');
                if (badge) badge.style.display = 'block';
            } else {
                card.classList.remove('active');
                if (badge) badge.style.display = 'none';
            }
        }
    });
}

function toggleSinglePageLimit(checked) {
    const wrap = document.getElementById('singlePageLimitWrap');
    if (wrap) wrap.style.display = checked ? 'block' : 'none';
}

function markFileForDeletion(fileId) {
    const row = document.getElementById(`existingFileRow_${fileId}`);
    if (!row) return;
    let input = document.getElementById(`delFileInput_${fileId}`);
    const body = document.getElementById(`existingFileBody_${fileId}`);
    const header = document.getElementById(`existingFileHeader_${fileId}`);
    const nameText = document.getElementById(`existingFileNameText_${fileId}`);
    const delBadge = document.getElementById(`delBadge_${fileId}`);
    const indicator = document.getElementById(`delInd_${fileId}`);
    const btn = document.getElementById(`delBtn_${fileId}`);

    if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_file_ids[]';
        input.value = fileId;
        input.id = `delFileInput_${fileId}`;
        row.appendChild(input);

        // Ringkaskan tampilan
        row.style.background = '#FFF5F5';
        row.style.borderColor = '#FECACA';

        if (body) body.classList.add('d-none');
        if (header) {
            header.classList.remove('border-bottom', 'pb-2.5');
            header.classList.add('py-0.5');
        }
        if (nameText) {
            nameText.style.textDecoration = 'line-through';
            nameText.style.color = '#DC2626';
        }
        if (delBadge) delBadge.classList.remove('d-none');
        if (indicator) indicator.classList.remove('d-none');

        if (btn) {
            btn.className = 'btn btn-sm btn-danger text-white py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1.5 shadow-xs fw-semibold';
            btn.style.backgroundColor = '#DC2626';
            btn.style.borderColor = '#DC2626';
            btn.style.color = '#FFFFFF';
            btn.innerHTML = '<i class="fas fa-rotate-left me-1"></i> <span>Batal Hapus</span>';
            btn.title = 'Batalkan Penghapusan Berkas';
        }
    } else {
        input.remove();

        // Kembalikan ke tampilan penuh semula
        row.style.background = '';
        row.style.borderColor = '';

        if (body) body.classList.remove('d-none');
        if (header) {
            header.classList.add('border-bottom', 'pb-2.5');
            header.classList.remove('py-0.5');
        }
        if (nameText) {
            nameText.style.textDecoration = 'none';
            nameText.style.color = '';
        }
        if (delBadge) delBadge.classList.add('d-none');
        if (indicator) indicator.classList.add('d-none');

        if (btn) {
            btn.className = 'btn btn-sm btn-outline-danger py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1.5 fw-semibold transition-all';
            btn.style.backgroundColor = '';
            btn.style.borderColor = '';
            btn.style.color = '';
            btn.innerHTML = '<i class="fas fa-trash-can text-danger me-1"></i> <span>Hapus</span>';
            btn.title = 'Hapus Berkas Ini';
        }
    }
}

// ==========================================
// SINGLE EDIT STAGING LOGIC
// ==========================================
let singleStagedFiles = [];

function saveSingleStagedState() {
    const state = [];
    singleStagedFiles.forEach((f, idx) => {
        const nameEl = document.querySelector(`input[name="new_file_custom_name[${idx}]"]`);
        const narasiEl = document.querySelector(`textarea[name="new_file_narasi[${idx}]"]`);
        const limitSw = document.getElementById(`new_limit_sw_${idx}`);
        const limitVal = document.querySelector(`input[name="new_file_page_limit[${idx}]"]`);
        const dlSw = document.getElementById(`new_dl_sw_${idx}`);
        
        const checkedSub = [];
        const fileItemWrap = document.getElementById(`new_file_item_${idx}`);
        if (fileItemWrap) {
            fileItemWrap.querySelectorAll('input.sub-check-input:checked').forEach(cb => {
                checkedSub.push(parseInt(cb.value));
            });
        }

        if (nameEl) {
            f._custom_name = nameEl.value.trim();
        }

        state[idx] = {
            custom_name: nameEl ? nameEl.value.trim() : (f._custom_name || f.name),
            narasi: narasiEl ? narasiEl.value : '',
            is_limited: limitSw ? limitSw.checked : true,
            page_limit: limitVal ? limitVal.value : '1',
            can_download: dlSw ? dlSw.checked : false,
            sub_bidang_ids: checkedSub
        };
    });
    return state;
}

function syncSingleInputFiles() {
    const input = document.getElementById('single_files');
    if (!input) return;
    const dt = new DataTransfer();
    singleStagedFiles.forEach(file => dt.items.add(file));
    input.files = dt.files;
}

function getUploadFileVisualMeta(fileName, category) {
    const ext = ((fileName || '').split('.').pop() || '').toLowerCase().replace(/[^a-z0-9]/g, '');
    const isPhoto = category === 'photo' || ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg'].includes(ext);
    if (isPhoto) return { ext: ext || 'img', tag: (ext === 'jpeg' ? 'JPG' : ext).toUpperCase() || 'FOTO', icon: 'fa-file-image text-warning', bg: 'bg-warning bg-opacity-10 text-warning', label: 'Foto / Gambar' };
    if (['doc', 'docx', 'odt', 'rtf'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-word text-primary', bg: 'bg-primary bg-opacity-10 text-primary', label: 'Dokumen ' + ext.toUpperCase() };
    if (['xls', 'xlsx', 'ods', 'csv'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-excel text-success', bg: 'bg-success bg-opacity-10 text-success', label: 'Spreadsheet ' + ext.toUpperCase() };
    if (['ppt', 'pptx', 'odp'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-powerpoint text-warning', bg: 'bg-warning bg-opacity-10 text-warning', label: 'Presentasi ' + ext.toUpperCase() };
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-zipper text-secondary', bg: 'bg-secondary bg-opacity-10 text-secondary', label: 'Arsip ' + ext.toUpperCase() };
    if (['mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a', 'mp3', 'wav'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-video text-info', bg: 'bg-info bg-opacity-10 text-info', label: 'Media ' + ext.toUpperCase() };
    if (['txt', 'md', 'json', 'conf', 'sql', 'xml', 'log'].includes(ext)) return { ext, tag: ext.toUpperCase(), icon: 'fa-file-code text-dark', bg: 'bg-secondary bg-opacity-10 text-dark', label: 'Teks ' + ext.toUpperCase() };
    if (ext === 'pdf') return { ext: 'pdf', tag: 'PDF', icon: 'fa-file-pdf text-danger', bg: 'bg-danger bg-opacity-10 text-danger', label: 'Dokumen PDF' };
    const safeTag = ext ? ext.toUpperCase() : 'FILE';
    return { ext: ext || 'file', tag: safeTag, icon: 'fa-file-lines text-secondary', bg: 'bg-secondary bg-opacity-10 text-secondary', label: 'Berkas ' + safeTag };
}

function triggerAddMoreSingleFiles() {
    const tempInput = document.createElement('input');
    tempInput.type = 'file';
    tempInput.multiple = true;
    tempInput.onchange = function() {
        if (tempInput.files && tempInput.files.length > 0) {
            const validFiles = window.filterAllowedUploadFiles ? window.filterAllowedUploadFiles(tempInput.files) : Array.from(tempInput.files);
            if (validFiles.length === 0) return;
            const savedState = saveSingleStagedState();
            validFiles.forEach(f => {
                singleStagedFiles.push(f);
            });
            syncSingleInputFiles();
            renderSingleStagedFiles(savedState);
        }
    };
    tempInput.click();
}

function handleSingleFileInput(input) {
    if (!input.files || input.files.length === 0) return;
    const validFiles = window.filterAllowedUploadFiles ? window.filterAllowedUploadFiles(input.files) : Array.from(input.files);
    if (validFiles.length === 0) {
        try { input.value = ''; } catch (e) {}
        return;
    }
    const savedState = saveSingleStagedState();
    validFiles.forEach(f => {
        singleStagedFiles.push(f);
    });
    syncSingleInputFiles();
    renderSingleStagedFiles(savedState);
}

function removeSingleStagedFile(fileIndex) {
    const savedState = saveSingleStagedState();
    singleStagedFiles.splice(fileIndex, 1);
    savedState.splice(fileIndex, 1);
    syncSingleInputFiles();
    renderSingleStagedFiles(savedState);
}

function renderSingleStagedFiles(savedState = []) {
    const container = document.getElementById('newFilesPreviewContainer');
    const addMoreBtn = document.getElementById('btnAddMoreSingleFilesBtn');
    if (!container) return;
    container.innerHTML = '';
    const curBidangId = document.getElementById('bidang_id')?.value || null;

    if (singleStagedFiles.length > 0) {
        if (addMoreBtn) addMoreBtn.style.display = 'block';
    } else {
        if (addMoreBtn) addMoreBtn.style.display = 'none';
    }

    singleStagedFiles.forEach((file, idx) => {
        const st = savedState[idx] || {};
        const vMeta = getUploadFileVisualMeta(file.name, file._category);
        const iconClass = vMeta.icon;
        const bgClass = vMeta.bg;

        const selectedSubs = st.sub_bidang_ids || [];
        const singleFormEl = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
        const singleMode = singleFormEl ? (singleFormEl.getAttribute('data-schema-mode') || 'legacy') : 'legacy';
        const pickerHtml = renderSubStandarPicker(`new_file_sub_bidang[${idx}][]`, selectedSubs, `new_file_${idx}`, curBidangId, singleMode);
        const isLimited = (st.is_limited !== undefined) ? st.is_limited : true;
        const pageLimit = st.page_limit || 1;
        const canDownload = (st.can_download !== undefined) ? st.can_download : false;
        const narasiVal = (st.narasi !== undefined) ? st.narasi : '';

        const div = document.createElement('div');
        div.id = `new_file_item_${idx}`;
        div.className = 'card p-3.5 bg-white border rounded-4 shadow-2xs new-file-item';
        div.innerHTML = `
            <div class="d-flex align-items-center justify-content-between gap-2 pb-2.5 border-bottom">
                <div class="d-flex align-items-center gap-2.5 text-truncate" style="min-width: 0;">
                    <div class="p-2 rounded-3 ${bgClass} flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fas ${iconClass} fa-lg"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">${file.name}</div>
                        <div class="d-flex align-items-center gap-1.5 mt-0.5">
                            <span class="badge ${bgClass} border px-1.5 py-0.5 fw-bold" style="font-size: 0.68rem;">${vMeta.tag}</span>
                            <span class="text-muted" style="font-size: 0.74rem;">${(file.size / (1024*1024)).toFixed(2)} MB</span>
                        </div>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1.5 fw-semibold transition-all" style="font-size: 0.78rem;" onclick="removeSingleStagedFile(${idx})" title="Batalkan unggah berkas ini">
                        <i class="fas fa-times"></i> <span>Batal</span>
                    </button>
                </div>
            </div>

            <div class="mt-2.5 mb-2">
                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                    <i class="fas fa-pen-to-square text-primary"></i> Nama Berkas (Bisa diubah / rename): <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control py-1.5 single-custom-name-inp" name="new_file_custom_name[${idx}]" value="${escapeHtml(st.custom_name !== undefined ? st.custom_name : (file._custom_name || file.name))}" placeholder="Nama berkas..." required oninput="if(singleStagedFiles[${idx}]) singleStagedFiles[${idx}]._custom_name = this.value">
            </div>

            <div class="mt-2.5">
                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas (Opsional):
                </label>
                <textarea class="form-control py-2" name="new_file_narasi[${idx}]" rows="1" placeholder="Tuliskan keterangan isi berkas '${file.name}' (opsional)...">${narasiVal ? String(narasiVal).replace(/</g, '&lt;').replace(/>/g, '&gt;') : ''}</textarea>
            </div>

            ${pickerHtml}

            <!-- Per-File Access Settings (2-Card Pill System) -->
            <div class="row g-2.5 mt-2.5">
                <div class="col-md-7">
                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="new_limit_sw_${idx}" name="new_file_is_limited[${idx}]" value="1" ${isLimited ? 'checked' : ''} onchange="document.getElementById('new_limit_wrap_${idx}').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="new_limit_sw_${idx}" style="font-size: 0.82rem;">
                                Batasi Pratinjau
                            </label>
                        </div>
                        <div class="input-group input-group-sm" id="new_limit_wrap_${idx}" style="width: 100px; ${isLimited ? 'display:inline-flex;' : 'display:none;'}">
                            <input type="number" class="form-control text-center py-1 fw-bold" name="new_file_page_limit[${idx}]" min="1" max="50" value="${pageLimit}" style="font-size: 0.78rem;">
                            <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="new_dl_sw_${idx}" name="new_file_can_download[${idx}]" value="1" ${canDownload ? 'checked' : ''} style="width: 2.2em; height: 1.2em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="new_dl_sw_${idx}" style="font-size: 0.82rem;">
                                Unduh Publik
                            </label>
                        </div>
                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}

function removeSingleGdriveLinkRow(btn) {
    const container = document.getElementById('gdriveLinksContainer');
    if (!container) return;
    const row = btn.closest('.gdrive-link-row');
    if (row) {
        if (container.querySelectorAll('.gdrive-link-row').length > 1) {
            row.remove();
            renumberSingleGdriveLinks();
        } else {
            row.querySelectorAll('input, textarea').forEach(inp => inp.value = '');
        }
    }
}

function renumberSingleGdriveLinks() {
    const rows = document.querySelectorAll('#gdriveLinksContainer .gdrive-link-row');
    rows.forEach((row, i) => {
        const title = row.querySelector('.gdrive-row-title');
        if (title) title.innerHTML = `<div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0"><i class="fab fa-google-drive"></i></div> <span>Tautan Berkas #${i + 1}</span>`;
    });
}

function addSingleGdriveLinkRow() {
    const container = document.getElementById('gdriveLinksContainer');
    if (!container) return;
    const count = container.querySelectorAll('.gdrive-link-row').length + 1;
    const row = document.createElement('div');
    row.className = 'gdrive-link-row card p-3.5 bg-white border rounded-4 shadow-2xs';
    const curBidangId = document.getElementById('bidang_id')?.value || null;
    const singleFormEl = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
    const singleMode = singleFormEl ? (singleFormEl.getAttribute('data-schema-mode') || 'legacy') : 'legacy';
    const pickerHtml = renderSubStandarPicker(`external_link_sub_bidang[${count - 1}][]`, [], `new_link_${count}_${Math.random().toString(36).substring(2,6)}`, curBidangId, singleMode);

    row.innerHTML = `
        <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
            <span class="fw-bold text-dark-blue d-flex align-items-center gap-2 gdrive-row-title" style="font-size: 0.88rem;">
                <div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0">
                    <i class="fab fa-google-drive"></i>
                </div>
                <span>Tautan Berkas #${count}</span>
            </span>
            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold" style="font-size: 0.78rem;" onclick="removeSingleGdriveLinkRow(this)" title="Batalkan / Hapus tautan ini">
                <i class="fas fa-trash-can me-1"></i> Hapus
            </button>
        </div>
        <div class="mt-2.5 mb-2">
            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                <i class="fas fa-file-lines text-primary"></i> URL Tautan Dokumen (Google Drive): <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <span class="input-group-text bg-light text-primary px-3"><i class="fas fa-link"></i></span>
                <input type="url" class="form-control py-2 gdrive-doc-input" name="external_links[]" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
            </div>
            <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
            <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code>). <strong>Tautan folder tidak diperbolehkan.</strong>
            </div>
        </div>
        <div class="mb-2">
            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan (Opsional):
            </label>
            <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini (opsional)..."></textarea>
        </div>
        ${pickerHtml}

        <!-- Per-Link Access Settings -->
        <div class="row g-2.5 mt-2.5">
            <div class="col-md-7">
                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="new_link_limit_sw_${count}" name="external_link_is_limited[${count - 1}]" value="1" checked onchange="document.getElementById('new_link_limit_wrap_${count}').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="new_link_limit_sw_${count}" style="font-size: 0.82rem;">
                            Batasi Pratinjau
                        </label>
                    </div>
                    <div class="input-group input-group-sm" id="new_link_limit_wrap_${count}" style="width: 100px;">
                        <input type="number" class="form-control text-center py-1 fw-bold" name="external_link_page_limit[${count - 1}]" min="1" max="50" value="1" style="font-size: 0.78rem;">
                        <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="new_link_dl_sw_${count}" name="external_link_can_download[${count - 1}]" value="1" style="width: 2.2em; height: 1.2em;">
                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="new_link_dl_sw_${count}" style="font-size: 0.82rem;">
                            Unduh Publik
                        </label>
                    </div>
                    <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                </div>
            </div>
        </div>
    `;
    container.appendChild(row);
}

// ==========================================
// FALLBACK SUB STANDAR MUTU PICKER
// Mencegah kegagalan render kartu jika file assets/js/sub_standar_picker.js belum terunggah ke hosting
// ==========================================
window.escapeHtml = function(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};
var escapeHtml = window.escapeHtml;

if (typeof window.handleSubStandarToggleClick !== 'function') {
    window.handleSubStandarToggleClick = function(uniqueKey, e) {
        const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
        if (!wrap) return;

        const curBidang = wrap.getAttribute('data-current-bidang');
        if (!curBidang || parseInt(curBidang) <= 0) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
            }

            let bidangSelect = null;
            const card = wrap.closest('.doc-batch-card');
            if (card) {
                bidangSelect = card.querySelector('select[name*="[bidang_id]"]') || card.querySelector('.input-bidang-select');
                if (typeof window.openCardIfCollapsed === 'function') {
                    window.openCardIfCollapsed(card);
                }
            } else {
                const form = wrap.closest('form') || document;
                bidangSelect = form.querySelector('#bidang_id') || form.querySelector('select[name="bidang_id"]');
            }

            const alertText = 'Silakan pilih Bidang Standar Mutu pada formulir dokumen terlebih dahulu sebelum memilih standar mutu berkas ini.';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Bidang Terlebih Dahulu',
                    text: alertText,
                    confirmButtonText: '<i class="fas fa-check me-1.5"></i> Mengerti, Pilih Bidang',
                    confirmButtonColor: '#2563EB',
                    customClass: {
                        popup: 'rounded-4 shadow-lg border-0',
                        confirmButton: 'btn btn-primary px-4 py-2 rounded-3 fw-bold'
                    }
                }).then(() => {
                    if (bidangSelect) {
                        bidangSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        bidangSelect.focus();
                        if (typeof window.highlightBidangField === 'function') {
                            window.highlightBidangField(bidangSelect);
                        }
                    }
                });
            } else {
                alert(alertText);
                if (bidangSelect) {
                    bidangSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    bidangSelect.focus();
                    if (typeof window.highlightBidangField === 'function') {
                        window.highlightBidangField(bidangSelect);
                    }
                }
            }

            return false;
        }

        const toggleBtn = document.getElementById(`btn_toggle_${uniqueKey}`);
        if (toggleBtn && !toggleBtn.hasAttribute('data-bs-toggle')) {
            toggleBtn.setAttribute('data-bs-toggle', 'dropdown');
            toggleBtn.setAttribute('data-bs-auto-close', 'outside');
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const dropdownInstance = bootstrap.Dropdown.getOrCreateInstance(toggleBtn);
                dropdownInstance.toggle();
            }
        }
    };
}

if (typeof window.highlightBidangField !== 'function') {
    window.highlightBidangField = function(el) {
        if (!el) return;
        const origBorder = el.style.border;
        const origBoxShadow = el.style.boxShadow;
        const origTransition = el.style.transition;

        el.style.transition = 'all 0.3s ease';
        el.style.border = '2px solid #EF4444';
        el.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.25)';

        setTimeout(() => {
            el.style.transition = origTransition;
            el.style.border = origBorder;
            el.style.boxShadow = origBoxShadow;
        }, 2800);
    };
}

if (typeof renderSubStandarPicker !== 'function') {
    window.renderSubStandarPicker = function(inputName, selectedSubIds = [], uniqueKey = '', currentBidangId = null) {
        if (!uniqueKey) uniqueKey = 'picker_' + Math.random().toString(36).substring(2, 9);
        selectedSubIds = (selectedSubIds || []).map(id => parseInt(id)).filter(id => !isNaN(id) && id > 0);

        const bData = (typeof BIDANGS_DATA !== 'undefined' && Array.isArray(BIDANGS_DATA)) ? BIDANGS_DATA : [];
        let sbData = (typeof SUB_BIDANGS_DATA !== 'undefined' && Array.isArray(SUB_BIDANGS_DATA)) ? SUB_BIDANGS_DATA : [];
        const parsedBidangId = (currentBidangId && parseInt(currentBidangId) > 0) ? parseInt(currentBidangId) : null;

        if (parsedBidangId) {
            sbData = sbData.filter(s => parseInt(s.bidang_id) === parsedBidangId);
            const validIds = sbData.map(s => parseInt(s.id));
            selectedSubIds = selectedSubIds.filter(id => validIds.includes(id));
        } else {
            selectedSubIds = [];
        }

        let badgesHtml = '';
        selectedSubIds.forEach(sId => {
            const sb = sbData.find(s => parseInt(s.id) === sId);
            if (sb) {
                const name = escapeHtml(sb.nama_sub_bidang);
                badgesHtml += `
                    <span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm" 
                          style="background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;" 
                          id="badge_${uniqueKey}_${sb.id}" title="${name}">
                        <i class="fas fa-bookmark text-primary opacity-75 flex-shrink-0" style="font-size: 0.7rem;"></i>
                        <span>${name}</span>
                        <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" 
                           onclick="removeSubStandarTag('${uniqueKey}', ${sb.id})" title="Hapus standar ini"></i>
                    </span>
                `;
            }
        });

        let optionsHtml = '';
        if (!parsedBidangId) {
            optionsHtml = `
                <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                    <i class="fas fa-arrow-left text-primary me-1"></i> Silakan pilih Bidang pada dokumen terlebih dahulu
                </div>
            `;
        } else {
            const curBidang = bData.find(b => parseInt(b.id) === parsedBidangId);
            const bName = curBidang ? curBidang.nama_bidang : 'Bidang Terpilih';
            if (sbData.length > 0) {
                optionsHtml += `
                    <div class="px-2.5 py-1.5 mt-1 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-layer-group text-primary me-1"></i> ${escapeHtml(bName)}</span>
                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill" style="font-size: 0.68rem;">${sbData.length} Standar</span>
                    </div>
                `;
                sbData.forEach(sb => {
                    const isChecked = selectedSubIds.includes(parseInt(sb.id));
                    const searchStr = `${sb.nama_sub_bidang || ''} ${bName}`.toLowerCase();
                    optionsHtml += `
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item" 
                               style="font-size: 0.8rem; white-space: normal;" 
                               data-search-text="${escapeHtml(searchStr)}">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0.5 sub-check-input" 
                                   name="${inputName}" value="${sb.id}" ${isChecked ? 'checked' : ''} 
                                   onchange="handleSubStandarCheckChange('${uniqueKey}', this, ${sb.id}, '', '${escapeHtml(sb.nama_sub_bidang)}')">
                            <span class="lh-sm text-dark">${escapeHtml(sb.nama_sub_bidang)}</span>
                        </label>
                    `;
                });
            } else {
                optionsHtml = `
                    <div class="px-3 py-3 text-center text-muted small fst-italic">
                        Belum ada standar mutu yang terdaftar untuk bidang ini.
                    </div>
                `;
            }
        }

        const noSubPlaceholder = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
        const buttonLabel = parsedBidangId
            ? '<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah Standar...'
            : '<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih Bidang pada dokumen terlebih dahulu';

        const toggleAttrs = parsedBidangId
            ? 'data-bs-toggle="dropdown" data-bs-auto-close="outside" style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: pointer; background-color: #ffffff;"'
            : 'style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: not-allowed; background-color: #f8fafc; opacity: 0.85;"';

        return `
            <div class="sub-standar-picker-wrap p-3 rounded-3 bg-white border shadow-2xs mt-2" 
                 id="picker_wrap_${uniqueKey}" 
                 data-picker-key="${uniqueKey}" 
                 data-input-name="${inputName}" 
                 data-current-bidang="${parsedBidangId || ''}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                        <i class="fas fa-tags text-primary"></i>
                        <span>Standar Mutu Berkas Ini: <span class="text-danger">*</span></span>
                    </label>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Standar</span>
                </div>
                <div class="selected-sub-badges d-flex flex-wrap gap-1 mb-2" id="badges_container_${uniqueKey}">
                    ${badgesHtml || noSubPlaceholder}
                </div>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center py-2 px-3 rounded-3 dropdown-toggle-custom" 
                            id="btn_toggle_${uniqueKey}"
                            onclick="handleSubStandarToggleClick('${uniqueKey}', event)"
                            ${toggleAttrs} aria-expanded="false">
                        <span class="text-truncate ${parsedBidangId ? 'text-secondary' : 'text-muted'} dropdown-label-text">
                            ${buttonLabel}
                        </span>
                        <i class="fas fa-chevron-down text-muted ms-1" style="font-size: 0.75rem;"></i>
                    </button>
                    <div class="dropdown-menu p-2.5 shadow-lg border rounded-3 w-100" style="max-height: 300px; overflow-y: auto; font-size: 0.8rem; z-index: 1060;">
                        <div class="px-1 pb-2 mb-1.5 border-bottom">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted px-2.5"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control py-1 px-2.5" placeholder="Cari nama standar..." onkeyup="filterSubStandarList('${uniqueKey}', this.value)">
                            </div>
                        </div>
                        <div class="sub-standar-options-list" id="options_list_${uniqueKey}">
                            ${optionsHtml}
                        </div>
                    </div>
                </div>
            </div>
        `;
    };

    window.updateSubStandarPickerOptions = function(uniqueKey, newBidangId, inputName) {
        const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
        if (!wrap) return;
        if (!inputName) inputName = wrap.getAttribute('data-input-name') || '';

        const bData = (typeof BIDANGS_DATA !== 'undefined' && Array.isArray(BIDANGS_DATA)) ? BIDANGS_DATA : [];
        const sbData = (typeof SUB_BIDANGS_DATA !== 'undefined' && Array.isArray(SUB_BIDANGS_DATA)) ? SUB_BIDANGS_DATA : [];
        const parsedBidangId = (newBidangId && parseInt(newBidangId) > 0) ? parseInt(newBidangId) : null;
        wrap.setAttribute('data-current-bidang', parsedBidangId || '');

        const container = document.getElementById(`badges_container_${uniqueKey}`);
        const optionsContainer = document.getElementById(`options_list_${uniqueKey}`);
        const toggleBtn = document.getElementById(`btn_toggle_${uniqueKey}`);
        const labelSpan = toggleBtn ? toggleBtn.querySelector('.dropdown-label-text') : null;

        if (container) {
            const validSubs = parsedBidangId ? sbData.filter(s => parseInt(s.bidang_id) === parsedBidangId) : [];
            const validIds = validSubs.map(s => parseInt(s.id));
            container.querySelectorAll('.badge').forEach(b => {
                const m = b.id.match(new RegExp(`badge_${uniqueKey}_(\\d+)`));
                if (m && !validIds.includes(parseInt(m[1]))) b.remove();
            });
            if (container.querySelectorAll('.badge').length === 0) {
                container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
            }
        }

        let newOptionsHtml = '';
        if (!parsedBidangId) {
            newOptionsHtml = '<div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice"><i class="fas fa-lock text-secondary me-1"></i> Silakan pilih Bidang pada dokumen terlebih dahulu</div>';
            if (labelSpan) {
                labelSpan.innerHTML = '<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih Bidang pada dokumen terlebih dahulu';
                labelSpan.className = 'text-truncate text-muted dropdown-label-text';
            }
            if (toggleBtn) {
                toggleBtn.removeAttribute('data-bs-toggle');
                toggleBtn.style.cursor = 'not-allowed';
                toggleBtn.style.backgroundColor = '#f8fafc';
                toggleBtn.style.opacity = '0.85';
                if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                    const bsDrop = bootstrap.Dropdown.getInstance(toggleBtn);
                    if (bsDrop) bsDrop.hide();
                }
            }
        } else {
            const curBidang = bData.find(b => parseInt(b.id) === parsedBidangId);
            const bName = curBidang ? curBidang.nama_bidang : 'Bidang Terpilih';
            const filteredSubs = sbData.filter(s => parseInt(s.bidang_id) === parsedBidangId);

            if (filteredSubs.length > 0) {
                newOptionsHtml += `
                    <div class="px-2.5 py-1.5 mt-1 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-layer-group text-primary me-1"></i> ${escapeHtml(bName)}</span>
                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill" style="font-size: 0.68rem;">${filteredSubs.length} Standar</span>
                    </div>
                `;
                filteredSubs.forEach(sb => {
                    const searchStr = `${sb.nama_sub_bidang || ''} ${bName}`.toLowerCase();
                    newOptionsHtml += `
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item" 
                                style="font-size: 0.8rem; white-space: normal;" 
                                data-search-text="${escapeHtml(searchStr)}">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0.5 sub-check-input" 
                                   name="${inputName}" value="${sb.id}" 
                                   onchange="handleSubStandarCheckChange('${uniqueKey}', this, ${sb.id}, '', '${escapeHtml(sb.nama_sub_bidang)}')">
                            <span class="lh-sm text-dark">${escapeHtml(sb.nama_sub_bidang)}</span>
                        </label>
                    `;
                });
            } else {
                newOptionsHtml = '<div class="px-3 py-3 text-center text-muted small fst-italic">Belum ada standar mutu yang terdaftar untuk bidang ini.</div>';
            }
            if (labelSpan) {
                labelSpan.innerHTML = '<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah Standar...';
                labelSpan.className = 'text-truncate text-secondary dropdown-label-text';
            }
            if (toggleBtn) {
                toggleBtn.setAttribute('data-bs-toggle', 'dropdown');
                toggleBtn.setAttribute('data-bs-auto-close', 'outside');
                toggleBtn.style.cursor = 'pointer';
                toggleBtn.style.backgroundColor = '#ffffff';
                toggleBtn.style.opacity = '1';
            }
        }
        if (optionsContainer) optionsContainer.innerHTML = newOptionsHtml;
    };

    window.updateSubStandarPickersInContainer = function(containerOrSelector, newBidangId) {
        let container = typeof containerOrSelector === 'string' ? document.querySelector(containerOrSelector) : containerOrSelector;
        if (!container) return;
        container.querySelectorAll('.sub-standar-picker-wrap').forEach(picker => {
            const key = picker.getAttribute('data-picker-key') || picker.id.replace('picker_wrap_', '');
            const inputName = picker.getAttribute('data-input-name') || '';
            updateSubStandarPickerOptions(key, newBidangId, inputName);
        });
    };

    window.handleSubStandarCheckChange = function(uniqueKey, checkbox, subId, subCode, subName) {
        const container = document.getElementById(`badges_container_${uniqueKey}`);
        if (!container) return;
        const placeholder = container.querySelector('.no-sub-placeholder');
        if (placeholder) placeholder.remove();

        const existingBadge = document.getElementById(`badge_${uniqueKey}_${subId}`);
        if (checkbox.checked) {
            if (!existingBadge) {
                const badge = document.createElement('span');
                badge.className = 'badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm';
                badge.style.cssText = 'background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;';
                badge.id = `badge_${uniqueKey}_${subId}`;
                badge.title = subName;
                badge.innerHTML = `
                    <i class="fas fa-bookmark text-primary opacity-75 flex-shrink-0" style="font-size: 0.7rem;"></i>
                    <span>${escapeHtml(subName)}</span>
                    <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" 
                       onclick="removeSubStandarTag('${uniqueKey}', ${subId})" title="Hapus standar ini"></i>
                `;
                container.appendChild(badge);
            }
        } else {
            if (existingBadge) existingBadge.remove();
            if (container.querySelectorAll('.badge').length === 0) {
                container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
            }
        }
    };

    window.removeSubStandarTag = function(uniqueKey, subId) {
        const badge = document.getElementById(`badge_${uniqueKey}_${subId}`);
        if (badge) badge.remove();
        const checkbox = document.querySelector(`#options_list_${uniqueKey} input[value="${subId}"]`);
        if (checkbox) {
            checkbox.checked = false;
            checkbox.dispatchEvent(new Event('change', { bubbles: true }));
        }
        const container = document.getElementById(`badges_container_${uniqueKey}`);
        if (container && container.querySelectorAll('.badge').length === 0) {
            container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
        }
    };

    window.filterSubStandarList = function(uniqueKey, query) {
        query = (query || '').toLowerCase().trim();
        document.querySelectorAll(`#options_list_${uniqueKey} .sub-option-item`).forEach(item => {
            const text = item.getAttribute('data-search-text') || '';
            item.style.display = text.includes(query) ? 'flex' : 'none';
        });
    };
}

// ==========================================
// BATCH MULTI-UPLOAD SYSTEM (UP TO 10 CARDS)
// ==========================================
let cardCounter = 0;

function createDocCardTemplate(idx, presetData = null) {
    const defaultTahunVal = <?= json_encode($defaultTahun) ?>;
    const docTitleVal = presetData && presetData.judul_siklus ? presetData.judul_siklus : '';
    const cycleIdVal = presetData && presetData.cycle_id ? presetData.cycle_id : '';
    const docDateVal = (presetData && presetData.tanggal_dokumen) ? presetData.tanggal_dokumen : '';
    let tahunAkadVal = presetData && presetData.tahun_akademik ? presetData.tahun_akademik : '';
    if (!tahunAkadVal && docDateVal) {
        tahunAkadVal = (typeof window.calculateTahunAkademikFromDate === 'function') ? window.calculateTahunAkademikFromDate(docDateVal) : '';
    }
    if (!tahunAkadVal) {
        tahunAkadVal = defaultTahunVal;
    }

    let cardSchemaMode = isNewStandarPeriodJS(tahunAkadVal || docDateVal) ? '2026' : 'legacy';
    let cardLegacyFallback = null;
    if (presetData && presetData.bidang_id) {
        const isPreset2026 = STANDAR_2026_DATA.some(b => String(b.id) === String(presetData.bidang_id));
        const legacyMatch = BIDANGS_DATA.find(b => String(b.id) === String(presetData.bidang_id));
        if (isPreset2026) {
            cardSchemaMode = '2026';
        } else if (legacyMatch && cardSchemaMode === '2026') {
            cardLegacyFallback = legacyMatch;
            cardSchemaMode = 'legacy';
        } else if (legacyMatch) {
            cardSchemaMode = 'legacy';
        }
    }

    const initCardLinkPicker = (typeof renderSubStandarPicker === 'function')
        ? renderSubStandarPicker(`docs[${idx}][external_link_sub_bidang][0][]`, [], `card_${idx}_link_0`, presetData ? presetData.bidang_id : null, cardSchemaMode)
        : '';

    const bidangOptions = buildBidangOrStandarOptionsHtml(cardSchemaMode, presetData ? presetData.bidang_id : '', cardLegacyFallback);

    let cycleCardsHtml = '';
    for (const [key, val] of Object.entries(SIKLUS_DEFS)) {
        const isSelCyc = (presetData && presetData.siklus === key);
        cycleCardsHtml += `
            <label class="ppepp-cycle-card ${val.theme} ${isSelCyc ? 'selected' : ''}" onclick="selectBatchCycle(${idx}, '${key}', this)">
                <input type="radio" name="docs[${idx}][siklus]" value="${key}" class="ppepp-cycle-radio" ${isSelCyc ? 'checked' : ''}>
                <div class="ppepp-cycle-badge">${val.code}</div>
                <div class="ppepp-cycle-icon-wrap"><i class="fas ${val.icon}"></i></div>
                <div class="ppepp-cycle-title">${val.title}</div>
                <div class="ppepp-cycle-sub">${val.code}</div>
                <div class="ppepp-cycle-check"><i class="fas fa-check"></i></div>
            </label>
        `;
    }

    const titlePreview = docTitleVal ? docTitleVal : '(Belum ada judul)';

    return `
    <div class="card border-0 shadow-sm rounded-4 doc-batch-card" id="docCard_${idx}" data-card-idx="${idx}" data-schema-mode="${cardSchemaMode}" style="border: 1px solid #E2E8F0 !important;">
        <input type="hidden" name="docs[${idx}][cycle_id]" id="doc_cycle_id_${idx}" value="${cycleIdVal}">
        <!-- Card Header -->
        <div class="card-header bg-white border-bottom p-3.5 d-flex align-items-center justify-content-between rounded-top-4" style="cursor: pointer;" onclick="toggleCardCollapse(${idx}, event)">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-primary text-white rounded-pill px-3 py-1.5 fw-bold" style="font-size:0.8rem;">
                    Dokumen Mutu #${idx + 1}
                </span>
                <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background:#ECFDF5; color:#065F46; border:1px solid #A7F3D0; font-size:0.75rem;">
                    <i class="fas fa-graduation-cap me-1"></i> ${PRODI_JENJANG} ${PRODI_NAME}
                </span>
                <span class="fw-semibold text-dark-blue small ms-1" id="doc_title_preview_${idx}">
                    ${titlePreview}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                ${idx > 0 ? `
                <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-1.5" style="width:30px;height:30px;" title="Hapus Kartu Ini" onclick="removeDocCard(${idx}, event)">
                    <i class="fas fa-trash-can"></i>
                </button>
                ` : ''}
                <button type="button" class="btn btn-sm btn-light border rounded-circle p-1.5" style="width:30px;height:30px;" id="collapseBtn_${idx}">
                    <i class="fas fa-chevron-up"></i>
                </button>
            </div>
        </div>

        <!-- Card Body -->
        <div class="card-body p-4 p-md-4.5" id="cardBody_${idx}">
            <div class="d-flex flex-column gap-4">
                <!-- Bagian 1: Identitas & Klasifikasi Dokumen Mutu -->
                <div class="p-3.5 p-md-4 rounded-4 border bg-white shadow-2xs">
                    <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3.5 border-bottom">
                        <h6 class="fw-bold text-dark-blue mb-0 d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary p-2" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                <i class="fas fa-file-lines"></i>
                            </span>
                            <span>Bagian 1: Identitas &amp; Klasifikasi Dokumen Mutu</span>
                        </h6>
                    </div>

                    <!-- Fixed Unit Scope Display -->
                    <div class="p-3 rounded-4 mb-3.5 border" style="background:#F8FAFC; border-color: #E2E8F0 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="small text-muted fw-semibold text-uppercase d-block" style="font-size: 0.7rem; letter-spacing: 0.5px;">Unit Mutu Pengunggah:</span>
                                <div class="fw-bold text-dark-blue small mt-0.5">
                                    <i class="fas fa-graduation-cap text-success me-1"></i> ${PRODI_JENJANG} ${PRODI_NAME}
                                </div>
                            </div>
                            <span class="badge rounded-pill px-3 py-1.5 fw-semibold shadow-2xs" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.78rem;">
                                Tingkat Program Studi
                            </span>
                        </div>
                    </div>

                    <!-- Pemilih Keterhubungan File / Siklus PPEPP (Sebelum Input) -->
                    <div class="p-3.5 rounded-4 mb-3.5 border" id="doc_cycle_link_panel_${idx}" style="background: linear-gradient(135deg, #F8FAFC 0%, #EFF6FF 100%); border-color: #BFDBFE !important;">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-2.5">
                            <div>
                                <div class="fw-bold text-dark-blue small d-flex align-items-center gap-1.5">
                                    <i class="fas fa-diagram-project text-primary"></i>
                                    <span>Keterhubungan dengan File / Siklus PPEPP</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Pilih apakah dokumen ini merupakan siklus PPEPP baru atau terhubung dengan file PPEPP yang sudah ada.
                                </div>
                            </div>
                            <div class="btn-group btn-group-sm flex-shrink-0" role="group">
                                <input type="radio" class="btn-check" name="cycle_link_mode_${idx}" id="cycleModeNew_${idx}" value="new" ${!cycleIdVal ? 'checked' : ''} onchange="toggleCardCycleLinkMode(${idx}, 'new')">
                                <label class="btn btn-outline-primary fw-semibold px-3" for="cycleModeNew_${idx}" style="font-size: 0.74rem;">
                                    <i class="fas fa-file-circle-plus me-1"></i>Siklus Baru
                                </label>
                                <input type="radio" class="btn-check" name="cycle_link_mode_${idx}" id="cycleModeExisting_${idx}" value="existing" ${cycleIdVal ? 'checked' : ''} onchange="toggleCardCycleLinkMode(${idx}, 'existing')">
                                <label class="btn btn-outline-primary fw-semibold px-3" for="cycleModeExisting_${idx}" style="font-size: 0.74rem;">
                                    <i class="fas fa-link me-1"></i>Hubungkan File PPEPP (${EXISTING_CYCLES_DATA.length})
                                </label>
                            </div>
                        </div>

                        <div id="cycleExistingPickerWrap_${idx}" style="display: ${cycleIdVal ? 'block' : 'none'};">
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control border-start-0" id="cycleSearchInput_${idx}" placeholder="Cari judul dokumen atau siklus PPEPP yang sudah ada..." oninput="renderCyclePickerOptions(${idx}, this.value)">
                            </div>
                            <div id="cyclePickerList_${idx}" class="bg-white border rounded-3 p-2" style="max-height: 210px; overflow-y: auto; border-color: #CBD5E1 !important;">
                                <!-- Diisi dinamis oleh JS -->
                            </div>
                            <div id="cycleSelectedSummary_${idx}" class="mt-2" style="display: none;"></div>
                        </div>
                    </div>

                    <!-- Nama Dokumen -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Nama Dokumen Mutu <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="docs[${idx}][nama_dokumen]" id="doc_nama_${idx}" value="${docTitleVal.replace(/"/g, '&quot;')}" placeholder="Masukkan nama dokumen mutu" required oninput="updateCardTitlePreview(${idx}, this.value)">
                        <div id="doc_cycle_linked_badge_${idx}" class="form-text text-primary small align-items-center gap-1.5 mt-1" style="display: ${cycleIdVal ? 'flex' : 'none'};">
                            <i class="fas fa-link"></i> <span>Terhubung ke Siklus PPEPP: <strong id="doc_cycle_linked_title_${idx}">${docTitleVal}</strong></span>
                        </div>
                    </div>

                    <!-- Tanggal Dokumen, Tahun Akademik & Nomor Dokumen -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Dokumen / SK (Opsional)</label>
                            <input type="date" class="form-control input-tanggal-dokumen" name="docs[${idx}][tanggal_dokumen]" id="doc_tanggal_${idx}" value="${docDateVal}" onchange="handleCardDateChange(${idx}, this.value)">
                            <div class="form-text small" style="font-size: 0.68rem;">Tanggal pengesahan / terbit (opsional)</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Tahun Akademik <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control input-tahun-akademik" name="docs[${idx}][tahun_akademik]" id="doc_ta_${idx}" value="${tahunAkadVal}" placeholder="Contoh: 2026/2027" maxlength="9" required onchange="handleCardTahunChange(${idx}, this.value)" oninput="if(/^\d{4}\/\d{4}$/.test(this.value.trim())) handleCardTahunChange(${idx}, this.value)">
                                <button type="button" class="btn btn-outline-secondary bg-white border-start-0 text-primary px-2.5" onclick="const el=document.getElementById('doc_ta_${idx}'); if(el){el.focus();el.select();}" title="Edit Tahun Akademik (ketik tahun awal, misal 2026 otomatis menjadi 2026/2027)">
                                    <i class="fas fa-pen" style="font-size: 0.8rem;"></i>
                                </button>
                            </div>
                            <div class="form-text small text-muted" style="font-size: 0.68rem;">Bisa diedit (misal 2026 &rarr; 2026/2027) atau ikut tanggal</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Nomor Dokumen / SK (Opsional)</label>
                            <input type="text" class="form-control" name="docs[${idx}][nomor_dokumen]" placeholder="Contoh: SK-PRODI/2026/01">
                        </div>
                    </div>

                    <!-- Alert Status Akses / Terkunci per Card -->
                    <div id="card_access_alert_${idx}" class="d-none mb-3"></div>

                    <!-- Siklus PPEPP -->
                    <div class="mb-3.5">
                        <label class="form-label fw-semibold small text-secondary mb-2">Kategori Siklus PPEPP <span class="text-danger">*</span></label>
                        <div class="ppepp-cycle-grid">
                            ${cycleCardsHtml}
                        </div>
                    </div>

                    <!-- Bidang / Standar Utama Dropdown (WAJIB, Adaptif Sesuai Tanggal / Tahun Akademik) -->
                    <div class="mb-2">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                            <label class="form-label fw-semibold small text-secondary mb-0" id="card_bidang_label_${idx}">
                                ${cardSchemaMode === '2026' ? 'Standar Utama' : 'Bidang'} <span class="text-danger">*</span>
                            </label>
                            <span id="card_schema_badge_${idx}" class="badge rounded-pill px-2.5 py-0.5 fw-semibold" style="${cardSchemaMode === '2026' ? 'background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE;' : 'background:#F1F5F9; color:#334155; border:1px solid #CBD5E1;'} font-size:0.7rem;">
                                ${cardSchemaMode === '2026' ? '<i class="fas fa-sparkles me-1"></i> Skema 2026/2027+: Standar &rarr; Kelompok &rarr; Pernyataan' : '<i class="fas fa-layer-group me-1"></i> Skema &lt; 2026/2027: Berbasis Bidang'}
                            </span>
                        </div>
                        <select class="form-select input-bidang-select" name="docs[${idx}][bidang_id]" id="card_bidang_select_${idx}" required onchange="handleBatchCardBidangChange(${idx}, this.value)">
                            ${bidangOptions}
                        </select>
                        <div class="form-text small" id="card_bidang_hint_${idx}" style="font-size: 0.72rem;">
                            ${cardSchemaMode === '2026'
                                ? 'Kelompok &amp; Nomor/Pernyataan Standar pada berkas/tautan akan otomatis mengikuti Standar Utama.'
                                : 'Standar mutu berkas &amp; tautan akan otomatis disesuaikan dengan Bidang yang dipilih.'}
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Berkas & Lampiran Dokumen Mutu -->
                <div class="p-3.5 p-md-4 rounded-4 border shadow-2xs" style="background: #F8FAFC !important; border-color: #E2E8F0 !important;">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 pb-2.5 mb-3.5 border-bottom">
                        <div>
                            <h6 class="fw-bold text-dark-blue mb-0 d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary p-2" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                    <i class="fas fa-paperclip"></i>
                                </span>
                                <span>Bagian 2: Berkas &amp; Lampiran Dokumen Mutu</span>
                            </h6>
                            <div class="text-muted small mt-1" style="font-size: 0.74rem;">
                                Unggah berkas dokumen (PDF, Word, Excel, Foto) atau cantumkan tautan Google Drive untuk dokumen mutu ini.
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0" id="card_folder_header_btns_${idx}">
                            <!-- Tombol Kelola Folder dirender dinamis oleh renderCardFolders(${idx}) -->
                        </div>
                    </div>

                    <!-- Container Folder / Berkas pada Kartu Ini -->
                    <div id="card_folders_container_${idx}" class="d-flex flex-column gap-3 mb-1">
                        <!-- Konten berkas / folder akan dirender oleh renderCardFolders(${idx}) -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    `;
}

function updateCardTitlePreview(idx, text) {
    const preview = document.getElementById(`doc_title_preview_${idx}`);
    if (preview) {
        preview.textContent = text.trim() ? text.trim() : '(Belum ada judul)';
    }
}

function selectBatchCycle(idx, cycleKey, elem) {
    const card = document.getElementById(`docCard_${idx}`);
    if (!card) return;
    card.querySelectorAll('.ppepp-cycle-card').forEach(c => c.classList.remove('selected'));
    elem.classList.add('selected');
    const radio = elem.querySelector('input[type="radio"]');
    if (radio) radio.checked = true;
    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

function updateCardSchemaLabels(idx, mode) {
    const card = document.getElementById(`docCard_${idx}`);
    if (card) card.setAttribute('data-schema-mode', mode);
    const lbl = document.getElementById(`card_bidang_label_${idx}`);
    if (lbl) lbl.innerHTML = (mode === '2026' ? 'Standar Utama' : 'Bidang') + ' <span class="text-danger">*</span>';
    const badge = document.getElementById(`card_schema_badge_${idx}`);
    if (badge) {
        if (mode === '2026') {
            badge.style.cssText = 'background:#EEF2FF; color:#3730A3; border:1px solid #C7D2FE; font-size:0.7rem;';
            badge.innerHTML = '<i class="fas fa-sparkles me-1"></i> Skema 2026/2027+: Standar &rarr; Kelompok &rarr; Pernyataan';
        } else {
            badge.style.cssText = 'background:#F1F5F9; color:#334155; border:1px solid #CBD5E1; font-size:0.7rem;';
            badge.innerHTML = '<i class="fas fa-layer-group me-1"></i> Skema &lt; 2026/2027: Berbasis Bidang';
        }
    }
    const hint = document.getElementById(`card_bidang_hint_${idx}`);
    if (hint) {
        hint.textContent = mode === '2026'
            ? 'Kelompok & Nomor/Pernyataan Standar pada berkas/tautan akan otomatis mengikuti Standar Utama.'
            : 'Standar mutu berkas & tautan akan otomatis disesuaikan dengan Bidang yang dipilih.';
    }
}

function handleBatchCardBidangChange(idx, bidangId) {
    const card = document.getElementById(`docCard_${idx}`);
    if (!card) return;
    const sel = card.querySelector(`select[name="docs[${idx}][bidang_id]"]`);
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    const optVersi = opt ? opt.getAttribute('data-versi') : null;
    const taVal = card.querySelector(`input[name="docs[${idx}][tahun_akademik]"]`)?.value || '';
    let mode = optVersi || card.getAttribute('data-schema-mode') || (isNewStandarPeriodJS(taVal) ? '2026' : 'legacy');
    if (!bidangId) mode = isNewStandarPeriodJS(taVal) ? '2026' : 'legacy';
    updateCardSchemaLabels(idx, mode);
    updateSubStandarPickersInContainer(card, bidangId, mode);
    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

function toggleCardMethod(idx, method) {
    const fSec = document.getElementById(`card_section_file_${idx}`);
    const lSec = document.getElementById(`card_section_link_${idx}`);
    if (fSec) fSec.style.display = (method === 'file' || method === 'kombinasi') ? 'block' : 'none';
    if (lSec) lSec.style.display = (method === 'link' || method === 'kombinasi') ? 'block' : 'none';

    const rFile = document.getElementById(`card_jenis_file_${idx}`);
    const rLink = document.getElementById(`card_jenis_link_${idx}`);
    const rKomb = document.getElementById(`card_jenis_kombinasi_${idx}`);
    if (rFile) rFile.checked = (method === 'file');
    if (rLink) rLink.checked = (method === 'link');
    if (rKomb) rKomb.checked = (method === 'kombinasi');

    ['file', 'link', 'kombinasi'].forEach(m => {
        const card = document.getElementById(`method_card_${m}_${idx}`);
        const badge = document.getElementById(`badge_check_${m}_${idx}`);
        if (card) {
            if (m === method) {
                card.classList.add('active');
                if (badge) badge.style.display = 'block';
            } else {
                card.classList.remove('active');
                if (badge) badge.style.display = 'none';
            }
        }
    });
}

function toggleCardLimit(idx, checked) {
    const wrap = document.getElementById(`limit_wrap_${idx}`);
    if (wrap) wrap.style.display = checked ? 'flex' : 'none';
}

function toggleCardCollapse(idx, evt) {
    if (evt.target.closest('button')) return;
    const body = document.getElementById(`cardBody_${idx}`);
    const btn = document.getElementById(`collapseBtn_${idx}`);
    if (!body || !btn) return;
    if (body.style.display === 'none') {
        body.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-chevron-up"></i>';
    } else {
        body.style.display = 'none';
        btn.innerHTML = '<i class="fas fa-chevron-down"></i>';
    }
}

// ==========================================
// BATCH FOLDERS & MULTI-FILE/PHOTO/GDRIVE STAGING
// ==========================================
let batchCardFolders = {}; // cardIdx => [ { id: 'f_...', name: 'Folder Utama' }, ... ]
let batchStagedFiles = {}; // cardIdx => [ File with _folder_id, _folder_name, _category, _narasi, etc. ]
let batchCardLinks = {};   // cardIdx => [ { id, folder_id, folder_name, url, narasi, ... } ]
let batchCardFolderMode = {}; // cardIdx => boolean (true jika user mengaktifkan struktur folder)

function initCardFolders(idx) {
    if (!batchCardFolders[idx] || batchCardFolders[idx].length === 0) {
        batchCardFolders[idx] = [
            { id: 'f_' + idx + '_default', name: 'Utama' }
        ];
    }
    if (!batchStagedFiles[idx]) batchStagedFiles[idx] = [];
    if (!batchCardLinks[idx]) batchCardLinks[idx] = [];
    if (batchCardFolderMode[idx] === undefined) {
        batchCardFolderMode[idx] = false;
    }
}

function toggleCardFolderMode(idx) {
    initCardFolders(idx);
    const isCurrentlyFolder = Boolean(batchCardFolderMode[idx] || (batchCardFolders[idx] && batchCardFolders[idx].length > 1));
    if (!isCurrentlyFolder) {
        batchCardFolderMode[idx] = true;
        if (batchCardFolders[idx].length === 1 && (batchCardFolders[idx][0].name === 'Utama' || batchCardFolders[idx][0].name === 'Folder Utama')) {
            batchCardFolders[idx][0].name = 'Folder 1';
        }
        renderCardFolders(idx);
    } else {
        if (batchCardFolders[idx] && batchCardFolders[idx].length > 1) {
            if (!confirm('Mengembalikan ke mode sederhana akan menggabungkan semua berkas ke dalam satu daftar tanpa pembagian folder. Lanjutkan?')) {
                return;
            }
        }
        const defaultId = batchCardFolders[idx][0].id;
        (batchStagedFiles[idx] || []).forEach(f => {
            f._folder_id = defaultId;
            f._folder_name = 'Utama';
        });
        (batchCardLinks[idx] || []).forEach(l => {
            l.folder_id = defaultId;
            l.folder_name = 'Utama';
        });
        batchCardFolders[idx] = [{ id: defaultId, name: 'Utama' }];
        batchCardFolderMode[idx] = false;
        renderCardFolders(idx);
    }
}

function addFolderToCard(idx) {
    initCardFolders(idx);
    batchCardFolderMode[idx] = true;
    const count = batchCardFolders[idx].length + 1;
    const newFolderId = 'f_' + idx + '_' + Date.now() + '_' + Math.random().toString(36).substring(2, 6);
    batchCardFolders[idx].push({
        id: newFolderId,
        name: 'Folder ' + count
    });
    renderCardFolders(idx);
}

function removeFolderFromCard(idx, folderId) {
    if (!batchCardFolders[idx] || batchCardFolders[idx].length <= 1) {
        alert('Minimal harus ada 1 folder dalam dokumen ini.');
        return;
    }
    const targetFolder = batchCardFolders[idx].find(f => f.id === folderId);
    const folderName = targetFolder ? targetFolder.name : 'Folder ini';
    if (!confirm('Apakah Anda yakin ingin menghapus ' + folderName + ' beserta semua berkas & tautan di dalamnya?')) {
        return;
    }
    batchCardFolders[idx] = batchCardFolders[idx].filter(f => f.id !== folderId);
    if (batchStagedFiles[idx]) {
        batchStagedFiles[idx] = batchStagedFiles[idx].filter(f => f._folder_id !== folderId);
    }
    if (batchCardLinks[idx]) {
        batchCardLinks[idx] = batchCardLinks[idx].filter(l => l.folder_id !== folderId);
    }
    renderCardFolders(idx);
}

function updateCardFolderTitle(idx, folderId, newName) {
    const folder = (batchCardFolders[idx] || []).find(f => f.id === folderId);
    if (folder) {
        folder.name = newName.trim() || 'Folder';
        (batchStagedFiles[idx] || []).forEach(f => {
            if (f._folder_id === folderId) f._folder_name = folder.name;
        });
        (batchCardLinks[idx] || []).forEach(l => {
            if (l.folder_id === folderId) l.folder_name = folder.name;
        });
        const box = document.getElementById(`folder_box_${idx}_${folderId}`);
        if (box) {
            box.querySelectorAll(`input[name="docs[${idx}][file_folder][]"]`).forEach(i => i.value = folder.name);
            box.querySelectorAll(`input[name="docs[${idx}][external_link_folder][]"]`).forEach(i => i.value = folder.name);
        }
    }
}

function triggerAddFolderFiles(idx, folderId, category) {
    initCardFolders(idx);
    const folder = (batchCardFolders[idx] || []).find(f => f.id === folderId);
    const folderName = folder ? folder.name : 'Utama';

    const tempInput = document.createElement('input');
    tempInput.type = 'file';
    tempInput.multiple = true;
    if (category === 'photo') {
        tempInput.accept = 'image/*,.jpg,.jpeg,.png,.webp,.gif,.bmp,.svg';
    }
    tempInput.onchange = function() {
        if (tempInput.files && tempInput.files.length > 0) {
            const validFiles = window.filterAllowedUploadFiles ? window.filterAllowedUploadFiles(tempInput.files) : Array.from(tempInput.files);
            if (validFiles.length === 0) return;
            validFiles.forEach(f => {
                f._file_id = 'fl_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7);
                f._folder_id = folderId;
                f._folder_name = folderName;
                f._category = category; // 'file' or 'photo'
                f._custom_name = f.name;
                f._narasi = '';
                f._is_limited = true;
                f._page_limit = 1;
                f._can_download = false;
                f._sub_bidang_ids = [];
                batchStagedFiles[idx].push(f);
            });
            renderCardFolders(idx);
        }
    };
    tempInput.click();
}

function addDriveLinkToFolder(idx, folderId) {
    initCardFolders(idx);
    const folder = (batchCardFolders[idx] || []).find(f => f.id === folderId);
    const folderName = folder ? folder.name : 'Utama';
    batchCardLinks[idx].push({
        id: 'link_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7),
        folder_id: folderId,
        folder_name: folderName,
        url: '',
        narasi: '',
        sub_bidang_ids: [],
        is_limited: true,
        page_limit: 1,
        can_download: false
    });
    renderCardFolders(idx);
}

function removeFileFromFolder(idx, fileId) {
    if (!batchStagedFiles[idx]) return;
    saveCardFolderInputStates(idx);
    batchStagedFiles[idx] = batchStagedFiles[idx].filter(f => f._file_id !== fileId);
    renderCardFolders(idx);
}

function removeLinkFromFolder(idx, linkId) {
    if (!batchCardLinks[idx]) return;
    saveCardFolderInputStates(idx);
    batchCardLinks[idx] = batchCardLinks[idx].filter(l => l.id !== linkId);
    renderCardFolders(idx);
}

function saveCardFolderInputStates(idx) {
    (batchStagedFiles[idx] || []).forEach(f => {
        const wrap = document.getElementById(`file_row_${idx}_${f._file_id}`);
        if (wrap) {
            const nameEl = wrap.querySelector('input.file-custom-name-inp');
            if (nameEl) f._custom_name = nameEl.value.trim();
            const narasiEl = wrap.querySelector('textarea.file-narasi-inp');
            if (narasiEl) f._narasi = narasiEl.value;
            const limSw = wrap.querySelector('input.file-limit-sw');
            if (limSw) f._is_limited = limSw.checked;
            const limVal = wrap.querySelector('input.file-limit-val');
            if (limVal) f._page_limit = limVal.value;
            const dlSw = wrap.querySelector('input.file-dl-sw');
            if (dlSw) f._can_download = dlSw.checked;
            const subs = [];
            wrap.querySelectorAll('input.sub-check-input:checked').forEach(c => {
                subs.push(parseInt(c.value));
            });
            f._sub_bidang_ids = subs;
        }
    });

    (batchCardLinks[idx] || []).forEach(l => {
        const wrap = document.getElementById(`link_row_${idx}_${l.id}`);
        if (wrap) {
            const urlEl = wrap.querySelector('input.gdrive-doc-input');
            if (urlEl) l.url = urlEl.value;
            const narasiEl = wrap.querySelector('textarea.link-narasi-inp');
            if (narasiEl) l.narasi = narasiEl.value;
            const limSw = wrap.querySelector('input.link-limit-sw');
            if (limSw) l.is_limited = limSw.checked;
            const limVal = wrap.querySelector('input.link-limit-val');
            if (limVal) l.page_limit = limVal.value;
            const dlSw = wrap.querySelector('input.link-dl-sw');
            if (dlSw) l.can_download = dlSw.checked;
            const subs = [];
            wrap.querySelectorAll('input.sub-check-input:checked').forEach(c => {
                subs.push(parseInt(c.value));
            });
            l.sub_bidang_ids = subs;
        }
    });
}

window.updateFileCustomName = function(cardIdx, fileId, newName) {
    if (!batchStagedFiles[cardIdx]) return;
    const f = batchStagedFiles[cardIdx].find(item => item._file_id === fileId);
    if (f) {
        f._custom_name = newName;
    }
};

function handleSimpleFilesDrop(idx, evt) {
    initCardFolders(idx);
    const defaultFolderId = (batchCardFolders[idx] && batchCardFolders[idx][0]) ? batchCardFolders[idx][0].id : ('f_' + idx + '_default');
    const files = evt.dataTransfer ? evt.dataTransfer.files : null;
    if (files && files.length > 0) {
        const validFiles = window.filterAllowedUploadFiles ? window.filterAllowedUploadFiles(files) : Array.from(files);
        if (validFiles.length === 0) return;
        validFiles.forEach(f => {
            f._file_id = 'fl_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7);
            f._folder_id = defaultFolderId;
            f._folder_name = 'Utama';
            f._category = 'file';
            f._custom_name = f.name;
            f._narasi = '';
            f._is_limited = true;
            f._page_limit = 1;
            f._can_download = false;
            f._sub_bidang_ids = [];
            batchStagedFiles[idx].push(f);
        });
        renderCardFolders(idx);
    }
}

function renderSingleFileItemHtml(idx, file, folderName, cardBidangId) {
    const vMeta = getUploadFileVisualMeta(file.name, file._category);
    const badgeType = `<span class="badge ${vMeta.bg} border px-2 py-0.5 fw-bold" style="font-size:0.68rem;"><i class="fas ${vMeta.icon} me-1"></i> ${vMeta.tag}</span>`;
    const iconClass = vMeta.icon;
    const bgClass = vMeta.bg;
    const cardEl = document.getElementById(`docCard_${idx}`);
    const cardMode = cardEl ? (cardEl.getAttribute('data-schema-mode') || 'legacy') : 'legacy';
    const pickerHtml = renderSubStandarPicker(`docs[${idx}][file_sub_bidang][${file._file_id}][]`, file._sub_bidang_ids || [], `card_${idx}_file_${file._file_id}`, cardBidangId, cardMode);

    return `
        <div class="card p-3 bg-white border rounded-3 shadow-2xs mb-2.5" id="file_row_${idx}_${file._file_id}">
            <div class="d-flex align-items-center justify-content-between pb-2 border-bottom gap-2">
                <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                    <div class="p-2 rounded-2 ${bgClass} flex-shrink-0">
                        <i class="fas ${iconClass}"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="text-truncate fw-bold text-dark" style="font-size:0.84rem;">${escapeHtml(file.name)}</div>
                        <div class="d-flex align-items-center gap-1.5 mt-0.5">
                            ${badgeType}
                            <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">${(file.size / (1024*1024)).toFixed(2)} MB</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2.5 rounded-pill fw-semibold flex-shrink-0" style="font-size: 0.74rem;" onclick="removeFileFromFolder(${idx}, '${file._file_id}')">
                    <i class="fas fa-trash-can me-1"></i> Hapus
                </button>
            </div>
            <input type="hidden" name="docs[${idx}][file_key][]" value="${escapeHtml(file._file_id)}">
            <input type="hidden" name="docs[${idx}][file_folder][]" value="${escapeHtml(file._folder_name || folderName || 'Utama')}">
            <input type="hidden" name="docs[${idx}][file_category][]" value="${escapeHtml(file._category || 'file')}">
            <div class="mt-2.5 mb-2">
                <label class="form-label fw-bold text-dark mb-1 small d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="fas fa-pen-to-square text-primary"></i> Nama Berkas (Bisa diubah / rename): <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control form-control-sm py-1.5 file-custom-name-inp" name="docs[${idx}][file_custom_name][]" value="${escapeHtml(file._custom_name !== undefined ? file._custom_name : file.name)}" placeholder="Nama berkas..." required oninput="updateFileCustomName(${idx}, '${file._file_id}', this.value)">
            </div>
            <div class="mt-2 mb-2">
                <label class="form-label fw-bold text-dark mb-1 small d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas (Opsional):
                </label>
                <textarea class="form-control form-control-sm py-1.5 file-narasi-inp" name="docs[${idx}][file_narasi][]" rows="1" placeholder="Keterangan / narasi berkas ini (opsional)...">${escapeHtml(file._narasi || '')}</textarea>
            </div>
            ${pickerHtml}
            <div class="row g-2 mt-1">
                <div class="col-md-7">
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input file-limit-sw cursor-pointer" type="checkbox" role="switch" name="docs[${idx}][file_is_limited][]" value="1" ${file._is_limited ? 'checked' : ''} onchange="this.closest('.row').querySelector('.file-limit-wrap').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2em; height: 1.1em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" style="font-size: 0.78rem;">Batasi Pratinjau</label>
                        </div>
                        <div class="input-group input-group-sm file-limit-wrap" style="width: 90px; ${file._is_limited ? 'display:inline-flex;' : 'display:none;'}">
                            <input type="number" class="form-control form-control-sm text-center py-1 fw-bold file-limit-val" name="docs[${idx}][file_page_limit][]" min="1" max="50" value="${file._page_limit || 1}" style="font-size: 0.75rem;">
                            <span class="input-group-text px-1 text-muted small">Hlm</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input file-dl-sw cursor-pointer" type="checkbox" role="switch" name="docs[${idx}][file_can_download][]" value="1" ${file._can_download ? 'checked' : ''} style="width: 2em; height: 1.1em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" style="font-size: 0.78rem;">Unduh Publik</label>
                        </div>
                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function renderSingleLinkItemHtml(idx, link, folderName, cardBidangId) {
    const cardEl = document.getElementById(`docCard_${idx}`);
    const cardMode = cardEl ? (cardEl.getAttribute('data-schema-mode') || 'legacy') : 'legacy';
    const pickerHtml = renderSubStandarPicker(`docs[${idx}][external_link_sub_bidang][${link.id}][]`, link.sub_bidang_ids || [], `card_${idx}_link_${link.id}`, cardBidangId, cardMode);

    return `
        <div class="card p-3 bg-white border rounded-3 shadow-2xs mb-2.5" id="link_row_${idx}_${link.id}">
            <div class="d-flex align-items-center justify-content-between pb-2 border-bottom gap-2">
                <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                    <div class="p-2 rounded-2 bg-success bg-opacity-10 text-success flex-shrink-0">
                        <i class="fab fa-google-drive"></i>
                    </div>
                    <div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5" style="font-size:0.68rem;">
                            <i class="fab fa-google-drive me-1"></i> Tautan Google Drive
                        </span>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2.5 rounded-pill fw-semibold flex-shrink-0" style="font-size: 0.74rem;" onclick="removeLinkFromFolder(${idx}, '${link.id}')">
                    <i class="fas fa-trash-can me-1"></i> Hapus
                </button>
            </div>
            <input type="hidden" name="docs[${idx}][external_link_key][]" value="${escapeHtml(link.id)}">
            <input type="hidden" name="docs[${idx}][external_link_folder][]" value="${escapeHtml(link.folder_name || folderName || 'Utama')}">
            <div class="mt-2 mb-2">
                <label class="form-label fw-bold text-dark mb-1 small d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="fas fa-link text-primary"></i> URL Tautan Berkas Langsung (Google Drive): <span class="text-danger">*</span>
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-primary px-2.5"><i class="fas fa-link"></i></span>
                    <input type="url" class="form-control form-control-sm py-1.5 gdrive-doc-input" name="docs[${idx}][external_links][]" value="${escapeHtml(link.url || '')}" placeholder="https://drive.google.com/file/d/... (Khusus berkas/foto, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
                </div>
                <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.74rem;"></div>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold text-dark mb-1 small d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan (Opsional):
                </label>
                <textarea class="form-control form-control-sm py-1.5 link-narasi-inp" name="docs[${idx}][external_link_narasi][]" rows="1" placeholder="Narasi / Keterangan tautan dokumen ini (opsional)...">${escapeHtml(link.narasi || '')}</textarea>
            </div>
            ${pickerHtml}
            <div class="row g-2 mt-1">
                <div class="col-md-7">
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input link-limit-sw cursor-pointer" type="checkbox" role="switch" name="docs[${idx}][external_link_is_limited][]" value="1" ${link.is_limited ? 'checked' : ''} onchange="this.closest('.row').querySelector('.link-limit-wrap').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2em; height: 1.1em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" style="font-size: 0.78rem;">Batasi Pratinjau</label>
                        </div>
                        <div class="input-group input-group-sm link-limit-wrap" style="width: 90px; ${link.is_limited ? 'display:inline-flex;' : 'display:none;'}">
                            <input type="number" class="form-control form-control-sm text-center py-1 fw-bold link-limit-val" name="docs[${idx}][external_link_page_limit][]" min="1" max="50" value="${link.page_limit || 1}" style="font-size: 0.75rem;">
                            <span class="input-group-text px-1 text-muted small">Hlm</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input link-dl-sw cursor-pointer" type="checkbox" role="switch" name="docs[${idx}][external_link_can_download][]" value="1" ${link.can_download ? 'checked' : ''} style="width: 2em; height: 1.1em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" style="font-size: 0.78rem;">Unduh Publik</label>
                        </div>
                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function renderCardFolders(idx) {
    initCardFolders(idx);
    const container = document.getElementById(`card_folders_container_${idx}`);
    if (!container) return;

    saveCardFolderInputStates(idx);

    const card = document.getElementById(`docCard_${idx}`);
    const cardBidangId = card ? card.querySelector(`select[name="docs[${idx}][bidang_id]"]`)?.value : null;

    const folders = batchCardFolders[idx] || [];
    const defaultFolder = folders[0] || { id: 'f_' + idx + '_default', name: 'Utama' };
    const isFolderMode = Boolean(batchCardFolderMode[idx] || (folders.length > 1));

    // Update Header Action Buttons
    const headerBtns = document.getElementById(`card_folder_header_btns_${idx}`);
    if (headerBtns) {
        if (!isFolderMode) {
            headerBtns.innerHTML = `
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" 
                        onclick="toggleCardFolderMode(${idx})" title="Gunakan folder jika dokumen memiliki banyak berkas yang ingin dikelompokkan">
                    <i class="fas fa-folder-plus text-warning"></i>
                    <span style="font-size: 0.78rem;">+ Kelompokkan dengan Folder</span>
                </button>
            `;
        } else {
            headerBtns.innerHTML = `
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" 
                        onclick="addFolderToCard(${idx})" title="Tambah folder baru">
                    <i class="fas fa-folder-plus"></i>
                    <span style="font-size: 0.78rem;">+ Folder Baru</span>
                </button>
                <button type="button" class="btn btn-sm btn-light border text-muted rounded-pill px-2.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" 
                        onclick="toggleCardFolderMode(${idx})" title="Kembali ke mode tanpa folder">
                    <i class="fas fa-times"></i>
                    <span style="font-size: 0.75rem;">Tanpa Folder</span>
                </button>
            `;
        }
    }

    if (!isFolderMode) {
        // ==========================================
        // MODE SEDERHANA (DEFAULT / 1 FILE USER-FRIENDLY)
        // ==========================================
        const allFiles = batchStagedFiles[idx] || [];
        const allLinks = batchCardLinks[idx] || [];
        const totalItems = allFiles.length + allLinks.length;

        if (totalItems === 0) {
            container.innerHTML = `
                <div class="card border border-2 border-dashed rounded-4 p-4 text-center bg-white shadow-2xs transition-all" 
                     id="simple_dropzone_${idx}"
                     ondragover="event.preventDefault(); this.classList.add('border-primary', 'bg-light-subtle');"
                     ondragleave="this.classList.remove('border-primary', 'bg-light-subtle');"
                     ondrop="event.preventDefault(); this.classList.remove('border-primary', 'bg-light-subtle'); handleSimpleFilesDrop(${idx}, event)">
                    <div class="py-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-3" style="width: 56px; height: 56px;">
                            <i class="fas fa-cloud-arrow-up fa-2x"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Pilih atau Seret Berkas Dokumen ke Sini</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.8rem; max-width: 500px; margin: 0 auto;">
                            Format yang didukung: PDF, Word (DOC/DOCX), Excel (XLS/XLSX), Foto, atau Tautan Google Drive.
                        </p>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-primary rounded-pill px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm" onclick="triggerAddFolderFiles(${idx}, '${defaultFolder.id}', 'file')">
                                <i class="fas fa-file-circle-plus"></i>
                                <span style="font-size: 0.82rem;">Pilih Berkas Dokumen</span>
                            </button>
                            <button type="button" class="btn btn-outline-success rounded-pill px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-2xs" onclick="addDriveLinkToFolder(${idx}, '${defaultFolder.id}')">
                                <i class="fab fa-google-drive"></i>
                                <span style="font-size: 0.82rem;">Tautan Google Drive</span>
                            </button>
                        </div>
                        <div class="text-muted small mt-2" style="font-size: 0.72rem;">
                            <i class="fas fa-info-circle text-primary me-1"></i> Jika hanya 1 file, langsung unggah tanpa perlu membuat folder. Nama file bisa di-rename langsung.
                        </div>
                    </div>
                </div>
            `;
        } else {
            let itemsHtml = '';
            allFiles.forEach(file => {
                itemsHtml += renderSingleFileItemHtml(idx, file, 'Utama', cardBidangId);
            });
            allLinks.forEach(link => {
                itemsHtml += renderSingleLinkItemHtml(idx, link, 'Utama', cardBidangId);
            });

            container.innerHTML = `
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 p-2.5 px-3 rounded-3 bg-white border mb-2 shadow-2xs">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.78rem;">
                            <i class="fas fa-paperclip me-1"></i> ${totalItems} Berkas / Tautan
                        </span>
                        <span class="text-muted small d-none d-md-inline" style="font-size: 0.76rem;">Nama berkas dapat diubah langsung di bawah.</span>
                    </div>
                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" 
                                onclick="triggerAddFolderFiles(${idx}, '${defaultFolder.id}', 'file')" title="Unggah berkas tambahan">
                            <i class="fas fa-file-circle-plus text-primary"></i>
                            <span style="font-size: 0.75rem;">+ Tambah Berkas</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" 
                                onclick="addDriveLinkToFolder(${idx}, '${defaultFolder.id}')" title="Tambahkan tautan Google Drive">
                            <i class="fab fa-google-drive text-success"></i>
                            <span style="font-size: 0.75rem;">+ Link GDrive</span>
                        </button>
                    </div>
                </div>
                <div class="d-flex flex-column gap-1">
                    ${itemsHtml}
                </div>
            `;
        }

    } else {
        // ==========================================
        // MODE FOLDER (KATEGORI TERKELOMPOK)
        // ==========================================
        let foldersHtml = '';
        folders.forEach(folder => {
            const folderFiles = (batchStagedFiles[idx] || []).filter(f => f._folder_id === folder.id);
            const folderLinks = (batchCardLinks[idx] || []).filter(l => l.folder_id === folder.id);
            const totalItems = folderFiles.length + folderLinks.length;

            let itemsHtml = '';
            if (totalItems === 0) {
                itemsHtml = `
                    <div class="p-3 text-center rounded-3 border border-dashed bg-light-subtle text-muted small">
                        <i class="fas fa-folder-open text-secondary mb-1 fa-lg d-block opacity-50"></i>
                        <span>Folder ini masih kosong. Klik tombol <strong>+ Dokumen</strong> atau <strong>+ Link GDrive</strong> di atas untuk menambahkan berkas.</span>
                    </div>
                `;
            } else {
                folderFiles.forEach(file => {
                    itemsHtml += renderSingleFileItemHtml(idx, file, folder.name, cardBidangId);
                });
                folderLinks.forEach(link => {
                    itemsHtml += renderSingleLinkItemHtml(idx, link, folder.name, cardBidangId);
                });
            }

            foldersHtml += `
                <div class="card border rounded-4 bg-white shadow-2xs overflow-hidden mb-2" id="folder_box_${idx}_${folder.id}">
                    <div class="p-3 bg-light border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-grow-1">
                            <span class="p-2 rounded-3 bg-warning bg-opacity-15 text-warning flex-shrink-0" style="font-size: 1rem;">
                                <i class="fas fa-folder-open text-amber-600"></i>
                            </span>
                            <div class="flex-grow-1" style="max-width: 320px;">
                                <input type="text" class="form-control form-control-sm fw-bold border-secondary border-opacity-25 bg-white folder-name-input" 
                                       value="${escapeHtml(folder.name)}" placeholder="Nama Folder (Contoh: SK & Pedoman)" 
                                       oninput="updateCardFolderTitle(${idx}, '${folder.id}', this.value)" title="Klik untuk mengubah nama folder">
                            </div>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2.5 py-1 small" id="folder_count_badge_${idx}_${folder.id}">
                                ${totalItems} Item
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" 
                                    onclick="triggerAddFolderFiles(${idx}, '${folder.id}', 'file')" title="Unggah berkas dokumen ke folder ini">
                                <i class="fas fa-file-circle-plus text-primary"></i>
                                <span style="font-size: 0.75rem;">+ Dokumen</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" 
                                    onclick="addDriveLinkToFolder(${idx}, '${folder.id}')" title="Tambahkan tautan Google Drive ke folder ini">
                                <i class="fab fa-google-drive text-success"></i>
                                <span style="font-size: 0.75rem;">+ Link GDrive</span>
                            </button>
                            ${folders.length > 1 ? `
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-1 ms-1" style="width: 28px; height: 28px;" 
                                    onclick="removeFolderFromCard(${idx}, '${folder.id}')" title="Hapus folder ini beserta isinya">
                                <i class="fas fa-trash-can" style="font-size: 0.75rem;"></i>
                            </button>
                            ` : ''}
                        </div>
                    </div>
                    <div class="p-3" id="folder_items_${idx}_${folder.id}">
                        ${itemsHtml}
                    </div>
                </div>
            `;
        });

        container.innerHTML = foldersHtml;
    }

    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

// ============================================================
// PEMILIH KETERHUBUNGAN FILE / SIKLUS PPEPP PER KARTU
// ============================================================
function escapeHtmlCycle(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function toggleCardCycleLinkMode(idx, mode) {
    const pickerWrap = document.getElementById(`cycleExistingPickerWrap_${idx}`);
    if (mode === 'existing') {
        if (pickerWrap) pickerWrap.style.display = 'block';
        renderCyclePickerOptions(idx, document.getElementById(`cycleSearchInput_${idx}`)?.value || '');
    } else {
        if (pickerWrap) pickerWrap.style.display = 'none';
        clearCardExistingCycle(idx, false);
    }
}

function renderCyclePickerOptions(idx, query = '') {
    const listEl = document.getElementById(`cyclePickerList_${idx}`);
    if (!listEl) return;

    if (!Array.isArray(EXISTING_CYCLES_DATA) || EXISTING_CYCLES_DATA.length === 0) {
        listEl.innerHTML = '<div class="text-muted small text-center py-3"><i class="fas fa-folder-open me-1"></i> Belum ada file/siklus PPEPP yang tersimpan pada unit ini.</div>';
        return;
    }

    const q = (query || '').toLowerCase().trim();
    const selectedId = document.getElementById(`doc_cycle_id_${idx}`)?.value || '';
    const stageMeta = [
        { key: 'penetapan',    code: 'P1', color: '#2563EB', bg: '#EFF6FF' },
        { key: 'pelaksanaan',  code: 'P2', color: '#059669', bg: '#ECFDF5' },
        { key: 'evaluasi',     code: 'E',  color: '#D97706', bg: '#FFFBEB' },
        { key: 'pengendalian', code: 'P3', color: '#7C3AED', bg: '#F5F3FF' },
        { key: 'peningkatan',  code: 'P4', color: '#0891B2', bg: '#ECFEFF' }
    ];

    const filtered = EXISTING_CYCLES_DATA.filter(c => {
        if (!q) return true;
        const hayParts = [c.judul_siklus, c.nama_bidang, c.nama_sub_bidang, c.tahun_akademik];
        if (c.stages) {
            Object.values(c.stages).forEach(st => {
                if (st && Array.isArray(st.docs)) {
                    st.docs.forEach(d => hayParts.push(d.nama_dokumen));
                }
            });
        }
        return hayParts.join(' ').toLowerCase().includes(q);
    });

    if (filtered.length === 0) {
        listEl.innerHTML = '<div class="text-muted small text-center py-3">Tidak ada file PPEPP yang cocok dengan kata kunci pencarian.</div>';
        return;
    }

    let html = '<div class="d-flex flex-column gap-1.5">';
    filtered.slice(0, 60).forEach(c => {
        const isSel = String(c.id) === String(selectedId);
        let stageBadges = '';
        let docNames = [];
        stageMeta.forEach(sm => {
            const st = c.stages ? c.stages[sm.key] : null;
            if (st && st.has_doc) {
                stageBadges += `<span class="badge rounded-pill px-1.5 py-0.5 fw-bold" style="font-size:0.62rem; background:${sm.bg}; color:${sm.color}; border:1px solid ${sm.color}44;">${sm.code}</span> `;
                if (Array.isArray(st.docs)) {
                    st.docs.forEach(d => {
                        if (d.nama_dokumen && !docNames.includes(d.nama_dokumen)) docNames.push(d.nama_dokumen);
                    });
                }
            }
        });
        const extraDocsPreview = docNames.length > 0 ? docNames.slice(0, 3).join(' • ') + (docNames.length > 3 ? ` (+${docNames.length - 3})` : '') : '';

        html += `
            <button type="button"
                    class="btn btn-sm text-start p-2.5 rounded-3 border w-100 d-flex flex-column gap-1 ${isSel ? 'border-primary bg-primary bg-opacity-10' : 'bg-white'}"
                    onclick="selectCardExistingCycle(${idx}, ${c.id})">
                <div class="d-flex align-items-center justify-content-between gap-2 w-100">
                    <span class="fw-bold text-dark small text-truncate">${escapeHtmlCycle(c.judul_siklus)}</span>
                    <span class="badge ${isSel ? 'bg-primary text-white' : 'bg-light text-secondary border'} rounded-pill flex-shrink-0" style="font-size:0.65rem;">
                        ${isSel ? '<i class="fas fa-check me-1"></i>Terpilih' : (c.completed_count || 0) + '/5 Tahap'}
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1">
                    ${stageBadges}
                    <span class="text-muted" style="font-size:0.7rem;">${escapeHtmlCycle(c.nama_bidang || '')}${c.tahun_akademik ? ' &bull; TA ' + escapeHtmlCycle(c.tahun_akademik) : ''}</span>
                </div>
                ${extraDocsPreview ? `<div class="text-muted text-truncate w-100" style="font-size:0.68rem;"><i class="fas fa-file-lines me-1 opacity-75"></i>${escapeHtmlCycle(extraDocsPreview)}</div>` : ''}
            </button>
        `;
    });
    html += '</div>';
    listEl.innerHTML = html;
}

function selectCardExistingCycle(idx, cycleId) {
    const cycle = EXISTING_CYCLES_DATA.find(c => String(c.id) === String(cycleId));
    if (!cycle) return;

    const cycleInp = document.getElementById(`doc_cycle_id_${idx}`);
    if (cycleInp) cycleInp.value = cycle.id;

    // Pastikan radio mode existing aktif
    const radioExisting = document.getElementById(`cycleModeExisting_${idx}`);
    if (radioExisting) radioExisting.checked = true;

    // Isi nama dokumen otomatis bila masih kosong
    const namaInp = document.getElementById(`doc_nama_${idx}`);
    if (namaInp && !namaInp.value.trim()) {
        namaInp.value = cycle.judul_siklus || '';
        updateCardTitlePreview(idx, namaInp.value);
    }

    // Sinkronkan Bidang jika tersedia pada siklus
    const bidangSel = document.getElementById(`doc_bidang_${idx}`);
    if (bidangSel && cycle.bidang_id) {
        bidangSel.value = cycle.bidang_id;
        if (typeof handleBatchCardBidangChange === 'function') {
            handleBatchCardBidangChange(idx, cycle.bidang_id);
        }
    }

    // Update badge keterhubungan di bawah nama dokumen
    const badgeWrap = document.getElementById(`doc_cycle_linked_badge_${idx}`);
    const badgeTitle = document.getElementById(`doc_cycle_linked_title_${idx}`);
    if (badgeWrap) badgeWrap.style.display = 'flex';
    if (badgeTitle) badgeTitle.textContent = cycle.judul_siklus || '';

    renderCyclePickerOptions(idx, document.getElementById(`cycleSearchInput_${idx}`)?.value || '');
    renderSelectedCycleSummary(idx, cycle.id);

    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

function renderSelectedCycleSummary(idx, cycleId) {
    const sumEl = document.getElementById(`cycleSelectedSummary_${idx}`);
    if (!sumEl) return;
    const cycle = EXISTING_CYCLES_DATA.find(c => String(c.id) === String(cycleId));
    if (!cycle) {
        sumEl.style.display = 'none';
        sumEl.innerHTML = '';
        return;
    }

    const stageMeta = [
        { key: 'penetapan',    code: 'P1', label: 'Penetapan',    color: '#2563EB', bg: '#EFF6FF' },
        { key: 'pelaksanaan',  code: 'P2', label: 'Pelaksanaan',  color: '#059669', bg: '#ECFDF5' },
        { key: 'evaluasi',     code: 'E',  label: 'Evaluasi',     color: '#D97706', bg: '#FFFBEB' },
        { key: 'pengendalian', code: 'P3', label: 'Pengendalian', color: '#7C3AED', bg: '#F5F3FF' },
        { key: 'peningkatan',  code: 'P4', label: 'Peningkatan',  color: '#0891B2', bg: '#ECFEFF' }
    ];

    let chipsHtml = '';
    stageMeta.forEach(sm => {
        const st = cycle.stages ? cycle.stages[sm.key] : null;
        const has = !!(st && st.has_doc);
        chipsHtml += `<span class="badge rounded-pill px-2 py-1" style="font-size:0.68rem; background:${has ? sm.bg : '#F1F5F9'}; color:${has ? sm.color : '#94A3B8'}; border:1px solid ${has ? sm.color + '44' : '#CBD5E1'};">
            ${has ? '<i class="fas fa-check-circle me-1"></i>' : '<i class="far fa-circle me-1"></i>'}${sm.label} (${sm.code})
        </span> `;
    });

    sumEl.style.display = 'block';
    sumEl.innerHTML = `
        <div class="p-2.5 rounded-3 bg-white border border-primary border-opacity-50 shadow-2xs">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                <div class="small fw-bold text-primary d-flex align-items-center gap-1.5">
                    <i class="fas fa-link"></i>
                    <span>Terhubung ke: ${escapeHtmlCycle(cycle.judul_siklus)}</span>
                </div>
                <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0.5" style="font-size:0.68rem;" onclick="clearCardExistingCycle(${idx}, true)">
                    <i class="fas fa-unlink me-1"></i>Lepas
                </button>
            </div>
            <div class="d-flex flex-wrap gap-1">${chipsHtml}</div>
        </div>
    `;
}

function clearCardExistingCycle(idx, switchToNewRadio = true) {
    const cycleInp = document.getElementById(`doc_cycle_id_${idx}`);
    if (cycleInp) cycleInp.value = '';

    const badgeWrap = document.getElementById(`doc_cycle_linked_badge_${idx}`);
    if (badgeWrap) badgeWrap.style.display = 'none';

    const sumEl = document.getElementById(`cycleSelectedSummary_${idx}`);
    if (sumEl) {
        sumEl.style.display = 'none';
        sumEl.innerHTML = '';
    }

    if (switchToNewRadio) {
        const radioNew = document.getElementById(`cycleModeNew_${idx}`);
        if (radioNew) radioNew.checked = true;
        const pickerWrap = document.getElementById(`cycleExistingPickerWrap_${idx}`);
        if (pickerWrap) pickerWrap.style.display = 'none';
    } else {
        renderCyclePickerOptions(idx, document.getElementById(`cycleSearchInput_${idx}`)?.value || '');
    }
}

function addNewDocCard(presetData = null) {
    try {
        const currentCards = document.querySelectorAll('.doc-batch-card');
        if (currentCards.length > 0 && !presetData && typeof window.canProceedAddDocCard === 'function') {
            if (!window.canProceedAddDocCard()) {
                return;
            }
        }
        if (currentCards.length >= 10) {
            alert('Maksimal pengunggahan sekaligus adalah 10 dokumen.');
            return;
        }
        const container = document.getElementById('batchCardsContainer');
        if (!container) return;
        const currentIdx = cardCounter;
        const template = createDocCardTemplate(currentIdx, presetData);
        container.insertAdjacentHTML('beforeend', template);
        
        // Render folder awal untuk kartu ini
        initCardFolders(currentIdx);
        renderCardFolders(currentIdx);

        // Inisialisasi pemilih keterhubungan file PPEPP pada kartu ini
        renderCyclePickerOptions(currentIdx, '');
        if (presetData && presetData.cycle_id) {
            renderSelectedCycleSummary(currentIdx, presetData.cycle_id);
        }

        // Jika ada preset bidang, sinkronkan sub-bidang picker di kartu ini
        if (presetData && presetData.bidang_id) {
            handleBatchCardBidangChange(currentIdx, presetData.bidang_id);
        }

        // Periksa status akses unggah untuk kartu ini
        const initDateInput = document.getElementById(`doc_tanggal_${currentIdx}`);
        const initTaInput = document.getElementById(`doc_ta_${currentIdx}`);
        if (initTaInput && initTaInput.value) {
            checkCardUploadAccess(currentIdx, initTaInput.value, initDateInput ? initDateInput.value : '');
        }

        cardCounter++;
        updateTotalCardCounter();

        // Buka kartu baru & scroll ke kartu
        const newCardBody = document.getElementById(`cardBody_${currentIdx}`);
        if (newCardBody) newCardBody.style.display = 'block';
        const newCardEl = document.getElementById(`docCard_${currentIdx}`);
        if (newCardEl && currentIdx > 0) {
            newCardEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        if (typeof window.refreshBatchAddCardState === 'function') {
            window.refreshBatchAddCardState();
        }
    } catch (err) {
        console.error('Error saat merender kartu formulir dokumen prodi:', err);
    }
}

function continueCycleUpload(cycleData, stageKey) {
    if (!cycleData) return;
    
    // 1. Tampilkan dan perbarui banner continuation
    const banner = document.getElementById('activeContinuationBanner');
    if (banner) {
        banner.style.display = 'block';
        const jEl = document.getElementById('continuationJudulText');
        const sEl = document.getElementById('continuationStageText');
        const bEl = document.getElementById('continuationBidangText');
        if (jEl) jEl.textContent = cycleData.judul_siklus;
        
        const stageDef = SIKLUS_DEFS[stageKey] || { title: stageKey, code: stageKey.toUpperCase() };
        if (sEl) sEl.textContent = stageDef.title + ' (' + stageDef.code + ')';
        if (bEl) bEl.textContent = cycleData.nama_bidang + (cycleData.nama_sub_bidang ? ' - ' + cycleData.nama_sub_bidang : '');
    }

    // 2. Beri highlight visual pada kartu siklus di daftar
    document.querySelectorAll('.cycle-item-card').forEach(c => c.classList.remove('active-continuation'));
    const targetCard = document.getElementById('cycle_card_' + cycleData.id);
    if (targetCard) targetCard.classList.add('active-continuation');

    // 3. Reset kontainer kartu formulir
    const container = document.getElementById('batchCardsContainer');
    if (container) container.innerHTML = '';
    batchStagedFiles = {};
    cardCounter = 0;

    // 4. Buat kartu baru terisi preset judul dan tahap yang dipilih
    addNewDocCard({
        cycle_id: cycleData.id,
        judul_siklus: cycleData.judul_siklus,
        bidang_id: cycleData.bidang_id,
        sub_bidang_id: cycleData.sub_bidang_id,
        tahun_akademik: cycleData.tahun_akademik,
        siklus: stageKey,
        is_continuation: true
    });

    // 5. Scroll mulus ke banner aktif
    if (banner) {
        banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function resetFormToNewCycle() {
    const banner = document.getElementById('activeContinuationBanner');
    if (banner) banner.style.display = 'none';
    
    document.querySelectorAll('.cycle-item-card').forEach(c => c.classList.remove('active-continuation'));
    
    const container = document.getElementById('batchCardsContainer');
    if (container) container.innerHTML = '';
    batchStagedFiles = {};
    cardCounter = 0;

    addNewDocCard(); // buat kartu kosong baru

    const form = document.getElementById('batchDocForm');
    if (form) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function filterCycleList(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('.cycle-item-card').forEach(card => {
        const title = card.getAttribute('data-cycle-title') || '';
        card.style.display = (!q || title.includes(q)) ? 'block' : 'none';
    });
}

function removeDocCard(idx, evt) {
    evt.stopPropagation();
    const card = document.getElementById(`docCard_${idx}`);
    if (card) {
        card.remove();
        delete batchStagedFiles[idx];
        updateTotalCardCounter();
    }
}

function updateTotalCardCounter() {
    const cards = document.querySelectorAll('.doc-batch-card');
    const counter = document.getElementById('totalCardCounter');
    if (counter) counter.textContent = cards.length;
    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    if (!IS_EDIT_MODE) {
        if (PRESET_CYCLE && PRESET_SIKLUS) {
            continueCycleUpload(PRESET_CYCLE, PRESET_SIKLUS);
        } else {
            addNewDocCard(); // Initialize card #1
        }
    } else {
        const initialBidangId = document.getElementById('bidang_id')?.value;
        if (initialBidangId) handleSingleBidangChange(initialBidangId);

        // Drag and Drop for single upload dropzone
        const dropZone = document.getElementById('fileDropZone');
        const singleInput = document.getElementById('single_files');
        if (dropZone && singleInput) {
            ['dragenter', 'dragover'].forEach(name => {
                dropZone.addEventListener(name, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropZone.classList.add('bg-light', 'border-primary');
                }, false);
            });
            ['dragleave', 'drop'].forEach(name => {
                dropZone.addEventListener(name, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropZone.classList.remove('bg-light', 'border-primary');
                }, false);
            });
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('bg-light', 'border-primary');
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    const validFiles = window.filterAllowedUploadFiles ? window.filterAllowedUploadFiles(e.dataTransfer.files) : Array.from(e.dataTransfer.files);
                    if (validFiles.length === 0) return;
                    const savedState = saveSingleStagedState();
                    validFiles.forEach(f => {
                        singleStagedFiles.push(f);
                    });
                    syncSingleInputFiles();
                    renderSingleStagedFiles(savedState);
                }
            }, false);
        }
    }

    // ==========================================
    // CLIENT-SIDE VALIDATION & FOCUS HELPERS
    // Mencegah form me-refresh saat kolom wajib belum diisi
    // ==========================================
    function openCardIfCollapsed(cardElement) {
        if (!cardElement) return;
        const idx = cardElement.getAttribute('data-card-idx');
        if (idx !== null) {
            const body = document.getElementById(`cardBody_${idx}`);
            const btn = document.getElementById(`collapseBtn_${idx}`);
            if (body && body.style.display === 'none') {
                body.style.display = 'block';
                if (btn) btn.innerHTML = '<i class="fas fa-chevron-up"></i>';
            }
        }
    }

    function focusAndHighlightElement(el) {
        if (!el) return;
        try {
            const cardParent = el.closest('.doc-batch-card');
            if (cardParent) openCardIfCollapsed(cardParent);

            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (typeof el.focus === 'function') {
                el.focus();
            }

            el.classList.add('is-invalid');
            const origBorder = el.style.borderColor;
            const origBoxShadow = el.style.boxShadow;
            el.style.borderColor = '#EF4444';
            el.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.25)';

            setTimeout(() => {
                el.style.borderColor = origBorder;
                el.style.boxShadow = origBoxShadow;
                el.classList.remove('is-invalid');
            }, 3500);
        } catch (err) {
            console.warn('focusAndHighlightElement error:', err);
        }
    }

    function showFormValidationError(message, targetElement) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Kolom Wajib Belum Lengkap',
                text: message,
                confirmButtonText: '<i class="fas fa-pen-to-square me-1.5"></i> Lengkapi Sekarang',
                confirmButtonColor: '#2563EB',
                customClass: {
                    popup: 'rounded-4 shadow-lg border-0',
                    confirmButton: 'rounded-pill px-4 py-2 fw-semibold'
                }
            }).then(() => {
                if (targetElement) {
                    focusAndHighlightElement(targetElement);
                }
            });
        } else {
            alert('PERHATIAN:\n\n' + message);
            if (targetElement) {
                focusAndHighlightElement(targetElement);
            }
        }
    }

    function validateBatchDocumentForm(batchForm, actionSubmit) {
        const isPublish = (actionSubmit === 'publish');
        const cards = Array.from(batchForm.querySelectorAll('.doc-batch-card'));
        if (cards.length === 0) {
            showFormValidationError('Minimal harus ada 1 kartu dokumen untuk diunggah.', null);
            return false;
        }

        for (let c = 0; c < cards.length; c++) {
            const card = cards[c];
            const idx = parseInt(card.getAttribute('data-card-idx') || c);
            const docNum = c + 1;

            // 1. Validasi Nama Dokumen
            const namaInp = card.querySelector(`input[name="docs[${idx}][nama_dokumen]"]`) || card.querySelector('#doc_nama_' + idx);
            const docTitle = namaInp ? namaInp.value.trim() : '';
            if (!docTitle) {
                openCardIfCollapsed(card);
                showFormValidationError(`Nama Dokumen pada Dokumen #${docNum} wajib diisi.`, namaInp);
                return false;
            }

            // 2. Validasi Tahun Akademik (Tanggal Dokumen bersifat opsional)
            const taInp = card.querySelector(`input[name="docs[${idx}][tahun_akademik]"]`) || card.querySelector('#doc_ta_' + idx);
            if (taInp && typeof window.autoPairTahunAkademik === 'function') {
                window.autoPairTahunAkademik(taInp, { type: 'blur' });
            }
            if (!taInp || !/^\d{4}\/\d{4}$/.test(taInp.value.trim())) {
                openCardIfCollapsed(card);
                showFormValidationError(`Tahun Akademik pada Dokumen #${docNum} wajib diisi dengan format YYYY/YYYY (misal: 2026/2027).`, taInp);
                return false;
            }

            // 3. Validasi Siklus PPEPP (jika terbitkan)
            if (isPublish) {
                const siklusChecked = card.querySelector(`input[name="docs[${idx}][siklus]"]:checked`);
                if (!siklusChecked) {
                    openCardIfCollapsed(card);
                    const cycleBox = card.querySelector('.ppepp-cycle-grid') || card.querySelector('.ppepp-cycle-selector-grid') || card;
                    showFormValidationError(`Kategori Siklus PPEPP pada Dokumen #${docNum} (${docTitle}) wajib dipilih. Silakan klik salah satu tombol tahapan PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, atau Peningkatan).`, cycleBox);
                    return false;
                }
            }

            // 4. Validasi Bidang / Standar Utama & Butir Standar 2026 (jika terbitkan)
            const cardSchemaMode = card.getAttribute('data-schema-mode') || 'legacy';
            if (isPublish) {
                const bidangSel = card.querySelector(`select[name="docs[${idx}][bidang_id]"]`);
                if (!bidangSel || !bidangSel.value) {
                    openCardIfCollapsed(card);
                    const lblNoun = (cardSchemaMode === '2026') ? 'Standar Utama' : 'Bidang Standar Mutu';
                    showFormValidationError(`${lblNoun} pada Dokumen #${docNum} (${docTitle}) wajib dipilih.`, bidangSel);
                    return false;
                }
            }

            // 5. Validasi Minimal 1 Berkas File atau Tautan Google Drive (Wajib jika terbitkan)
            const stagedFiles = (batchStagedFiles && batchStagedFiles[idx]) ? batchStagedFiles[idx] : [];
            const cardLinks = (batchCardLinks && batchCardLinks[idx]) ? batchCardLinks[idx].filter(l => l.url && l.url.trim()) : [];
            const activeLinkInputs = Array.from(card.querySelectorAll('input.gdrive-doc-input')).filter(inp => inp.value.trim());

            if (isPublish && stagedFiles.length === 0 && cardLinks.length === 0 && activeLinkInputs.length === 0) {
                openCardIfCollapsed(card);
                const dropzone = card.querySelector('.batch-dropzone') || card;
                showFormValidationError(`Dokumen #${docNum} (${docTitle}) wajib memiliki minimal 1 berkas dokumen (PDF/Word/Excel/Gambar) atau tautan Google Drive sebelum diajukan ke GPM.`, dropzone);
                return false;
            }

            // 6. Validasi & Auto-Fallback Nama Berkas & Narasi Berkas File
            for (let f = 0; f < stagedFiles.length; f++) {
                const file = stagedFiles[f];
                const fileRow = document.getElementById(`file_row_${idx}_${file._file_id}`);
                const nameEl = fileRow ? fileRow.querySelector('input.file-custom-name-inp') : null;
                const narasiEl = fileRow ? fileRow.querySelector('textarea.file-narasi-inp') : null;

                let fileName = nameEl ? nameEl.value.trim() : (file._custom_name || file.name);
                if (!fileName) {
                    fileName = file.name;
                    if (nameEl) nameEl.value = fileName;
                }

                // Auto-fill narasi jika kosong agar tidak memblokir pengguna
                let fileNarasi = narasiEl ? narasiEl.value.trim() : (file._narasi ? file._narasi.trim() : '');
                if (!fileNarasi) {
                    fileNarasi = `Berkas lampiran resmi untuk dokumen ${docTitle || fileName}`;
                    if (narasiEl) narasiEl.value = fileNarasi;
                    if (file) file._narasi = fileNarasi;
                }
            }

            // 7. Validasi Tautan Google Drive & Auto-Fallback Narasinya
            const linkRows = card.querySelectorAll(`div[id^="link_row_${idx}_"]`);
            for (let l = 0; l < linkRows.length; l++) {
                const row = linkRows[l];
                const urlEl = row.querySelector('input.gdrive-doc-input');
                const narasiEl = row.querySelector('textarea.link-narasi-inp');

                const urlVal = urlEl ? urlEl.value.trim() : '';
                if (urlVal) {
                    if (typeof validateGdriveDocInput === 'function') {
                        if (!validateGdriveDocInput(urlEl)) {
                            openCardIfCollapsed(card);
                            showFormValidationError(`Tautan Google Drive pada Dokumen #${docNum} tidak valid. Pastikan tautan langsung mengarah ke berkas dokumen Google Drive (bukan folder).`, urlEl);
                            return false;
                        }
                    }
                    // Auto-fill narasi tautan jika kosong agar tidak memblokir pengguna
                    let linkNarasi = narasiEl ? narasiEl.value.trim() : '';
                    if (!linkNarasi) {
                        linkNarasi = `Tautan dokumen resmi untuk ${docTitle || 'dokumen mutu'}`;
                        if (narasiEl) narasiEl.value = linkNarasi;
                    }
                }
            }
        }

        return true;
    }

    function validateSingleDocumentForm(singleForm, actionSubmit) {
        const isPublish = (actionSubmit === 'publish');

        // 1. Nama Dokumen
        const namaInp = singleForm.querySelector('#nama_dokumen') || singleForm.querySelector('input[name="nama_dokumen"]');
        if (!namaInp || !namaInp.value.trim()) {
            showFormValidationError('Nama dokumen mutu wajib diisi.', namaInp);
            return false;
        }

        const docTitle = namaInp.value.trim();

        // 1b. Tahun Akademik wajib diisi (Tanggal Dokumen opsional)
        const taSingleInp = singleForm.querySelector('#tahun_akademik') || singleForm.querySelector('input[name="tahun_akademik"]');
        if (taSingleInp && typeof window.autoPairTahunAkademik === 'function') {
            window.autoPairTahunAkademik(taSingleInp, { type: 'blur' });
        }
        if (!taSingleInp || !/^\d{4}\/\d{4}$/.test(taSingleInp.value.trim())) {
            showFormValidationError('Tahun Akademik wajib diisi dengan format YYYY/YYYY (misal: 2026/2027).', taSingleInp);
            return false;
        }

        // 2. Siklus PPEPP
        if (isPublish) {
            const siklusChecked = singleForm.querySelector('input[name="siklus"]:checked');
            if (!siklusChecked) {
                const cycleGrid = singleForm.querySelector('.ppepp-cycle-grid') || singleForm.querySelector('.ppepp-cycle-selector-grid') || singleForm;
                showFormValidationError('Silakan pilih Kategori Siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, atau Peningkatan).', cycleGrid);
                return false;
            }
        }

        // 3. Bidang / Standar Utama
        const formSchemaMode = singleForm.getAttribute('data-schema-mode') || 'legacy';
        if (isPublish) {
            const bidangSel = singleForm.querySelector('#bidang_id') || singleForm.querySelector('select[name="bidang_id"]');
            if (!bidangSel || !bidangSel.value) {
                const lblNoun = (formSchemaMode === '2026') ? 'Standar Utama' : 'Bidang standar mutu';
                showFormValidationError(`${lblNoun} wajib dipilih.`, bidangSel);
                return false;
            }
        }

        // 4. Minimal 1 Berkas File atau Tautan Google Drive
        if (isPublish) {
            const existingFileCards = Array.from(singleForm.querySelectorAll('.existing-file-item, [id^="existingFileRow_"]'))
                .filter(row => !row.querySelector('input[name="delete_file_ids[]"]'));
            const hasExistingFiles = existingFileCards.length > 0;
            const singleFiles = (typeof singleStagedFiles !== 'undefined' && Array.isArray(singleStagedFiles)) ? singleStagedFiles : [];
            const hasNewFiles = singleFiles.length > 0 
                || (typeof selectedFiles !== 'undefined' && Array.isArray(selectedFiles) && selectedFiles.length > 0)
                || singleForm.querySelectorAll('.new-file-item, [id^="new_file_item_"]').length > 0;
            const hasLinks = Array.from(singleForm.querySelectorAll('.gdrive-doc-input')).some(inp => inp.value.trim());

            if (!hasExistingFiles && !hasNewFiles && !hasLinks) {
                const dropzone = singleForm.querySelector('#fileDropZone') || singleForm.querySelector('.file-upload-dropzone') || singleForm;
                showFormValidationError('Dokumen wajib memiliki minimal 1 berkas file dokumen atau tautan Google Drive sebelum diajukan ke GPM.', dropzone);
                return false;
            }
        }

        // 5. Narasi Berkas Baru & Existing (Auto-Fallback)
        const newFileRows = singleForm.querySelectorAll('[id^="new_file_item_"]');
        for (let i = 0; i < newFileRows.length; i++) {
            const row = newFileRows[i];
            const nameEl = row.querySelector('input[name*="new_file_custom_name"]') || row.querySelector('.fw-bold');
            const narasiEl = row.querySelector('textarea[name*="new_file_narasi"]');
            const fileName = nameEl ? (nameEl.value || nameEl.textContent).trim() : 'Berkas';

            if (narasiEl && !narasiEl.value.trim()) {
                narasiEl.value = `Berkas lampiran resmi untuk dokumen ${docTitle || fileName}`;
            }
        }

        const existingNarasiInputs = singleForm.querySelectorAll('textarea[name^="existing_file_narasi["]');
        for (let i = 0; i < existingNarasiInputs.length; i++) {
            const narasiEl = existingNarasiInputs[i];
            if (!narasiEl.value.trim()) {
                narasiEl.value = `Berkas lampiran resmi untuk dokumen ${docTitle}`;
            }
        }

        // 6. Validasi Tautan GDrive dan Auto-Fallback Narasinya
        const linkItems = singleForm.querySelectorAll('.external-link-item, .link-input-group');
        for (let i = 0; i < linkItems.length; i++) {
            const item = linkItems[i];
            const urlInp = item.querySelector('.gdrive-doc-input');
            const narasiInp = item.querySelector('textarea[name*="external_link_narasi"]');

            if (urlInp && urlInp.value.trim()) {
                if (typeof validateGdriveDocInput === 'function' && !validateGdriveDocInput(urlInp)) {
                    showFormValidationError('Tautan Google Drive tidak valid. Pastikan tautan langsung mengarah ke berkas dokumen, bukan folder.', urlInp);
                    return false;
                }
                if (narasiInp && !narasiInp.value.trim()) {
                    narasiInp.value = `Tautan dokumen resmi untuk ${docTitle}`;
                }
            }
        }

        return true;
    }

    // Attach form submit validation, base64 conversion & auto-formatting
    const batchForm = document.getElementById('batchDocForm');
    if (batchForm) {
        let isBatchSubmitting = false;
        batchForm.addEventListener('submit', async function(e) {
            if (isBatchSubmitting) return;

            // Simpan seluruh input form folder sebelum validasi/submit
            document.querySelectorAll('.doc-batch-card').forEach(card => {
                const cIdx = card.getAttribute('data-card-idx');
                if (cIdx !== null) saveCardFolderInputStates(parseInt(cIdx));
            });

            batchForm.querySelectorAll('.input-tahun-akademik, input[name*="tahun_akademik"]').forEach(inp => {
                if (typeof window.autoPairTahunAkademik === 'function') {
                    window.autoPairTahunAkademik(inp, { type: 'blur' });
                }
            });

            const submitBtn = e.submitter || document.activeElement || document.getElementById('btnSubmitPublishBatch');
            const actionSubmit = (submitBtn && submitBtn.value) ? submitBtn.value : 'publish';

            // VALIDASI CLIENT-SIDE: Mencegah refresh halaman jika ada kolom wajib belum lengkap
            if (!validateBatchDocumentForm(batchForm, actionSubmit)) {
                e.preventDefault();
                return false;
            }

            if (!validateAllGdriveInputs(batchForm)) {
                e.preventDefault();
                return false;
            }

            // Hitung total berkas yang dilampirkan
            let totalFiles = 0;
            Object.values(batchStagedFiles || {}).forEach(arr => {
                if (Array.isArray(arr)) totalFiles += arr.length;
            });

            if (totalFiles === 0) {
                // HANYA LINK: nonaktifkan file input agar form dikirim murni urlencoded tanpa multipart
                batchForm.removeAttribute('enctype');
                batchForm.enctype = 'application/x-www-form-urlencoded';
                batchForm.querySelectorAll('input[type="file"]').forEach(inp => {
                    inp.disabled = true;
                });
                if (submitBtn && submitBtn.name && submitBtn.value) {
                    let actionInp = document.getElementById('batch_temp_action_submit');
                    if (!actionInp) {
                        actionInp = document.createElement('input');
                        actionInp.type = 'hidden';
                        actionInp.id = 'batch_temp_action_submit';
                        actionInp.name = submitBtn.name;
                        batchForm.appendChild(actionInp);
                    }
                    actionInp.value = submitBtn.value;
                }
                isBatchSubmitting = true;
                return true;
            }

            // ADA BERKAS: konversi berkas ke Base64 agar dapat dikirim dengan form-urlencoded
            // Ini untuk mengatasi emergency rule OpenResty yang memblokir multipart/form-data
            e.preventDefault();
            const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Menyiapkan Berkas...';
            }

            // Bersihkan input base64 sebelumnya
            batchForm.querySelectorAll('.input-file-base64').forEach(el => el.remove());

            try {
                // Periksa total ukuran berkas agar tidak melebihi kapasitas server (maks 8MB)
                let totalBytes = 0;
                for (const files of Object.values(batchStagedFiles)) {
                    if (Array.isArray(files)) {
                        for (const f of files) totalBytes += f.size;
                    }
                }
                if (totalBytes > 8 * 1024 * 1024) {
                    alert('Total ukuran berkas (' + (totalBytes / (1024 * 1024)).toFixed(1) + ' MB) melebihi batas 8 MB pada hosting.\n\nSilakan gunakan tautan Google Drive untuk berkas berukuran besar.');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                    return false;
                }

                for (const [idx, files] of Object.entries(batchStagedFiles)) {
                    if (!Array.isArray(files)) continue;
                    for (let fIdx = 0; fIdx < files.length; fIdx++) {
                        const file = files[fIdx];
                        const base64Data = await readFileAsBase64(file);

                        const inpName = document.createElement('input');
                        inpName.type = 'hidden';
                        inpName.className = 'input-file-base64';
                        inpName.name = `docs[${idx}][files_base64][${fIdx}][name]`;
                        let chosenName = (file._custom_name && file._custom_name.trim()) ? file._custom_name.trim() : file.name;
                        const ext = file.name.split('.').pop().toLowerCase();
                        if (ext && !chosenName.toLowerCase().endsWith('.' + ext)) {
                            chosenName += '.' + ext;
                        }
                        inpName.value = chosenName;
                        batchForm.appendChild(inpName);

                        const inpData = document.createElement('input');
                        inpData.type = 'hidden';
                        inpData.className = 'input-file-base64';
                        inpData.name = `docs[${idx}][files_base64][${fIdx}][data]`;
                        inpData.value = base64Data;
                        batchForm.appendChild(inpData);

                        const inpFolder = document.createElement('input');
                        inpFolder.type = 'hidden';
                        inpFolder.className = 'input-file-base64';
                        inpFolder.name = `docs[${idx}][files_base64][${fIdx}][folder_name]`;
                        inpFolder.value = file._folder_name || 'Utama';
                        batchForm.appendChild(inpFolder);

                        const inpCat = document.createElement('input');
                        inpCat.type = 'hidden';
                        inpCat.className = 'input-file-base64';
                        inpCat.name = `docs[${idx}][files_base64][${fIdx}][file_category]`;
                        inpCat.value = file._category || 'file';
                        batchForm.appendChild(inpCat);

                        const inpFKey = document.createElement('input');
                        inpFKey.type = 'hidden';
                        inpFKey.className = 'input-file-base64';
                        inpFKey.name = `docs[${idx}][files_base64][${fIdx}][file_key]`;
                        inpFKey.value = file._file_id || String(fIdx);
                        batchForm.appendChild(inpFKey);
                    }
                }

                // Nonaktifkan file input fisik agar browser tidak mengirim request multipart
                batchForm.querySelectorAll('input[type="file"]').forEach(inp => {
                    inp.disabled = true;
                });

                // Ubah enctype menjadi application/x-www-form-urlencoded
                batchForm.removeAttribute('enctype');
                batchForm.enctype = 'application/x-www-form-urlencoded';

                // Sertakan action_submit button yang ditekan
                if (submitBtn && submitBtn.name && submitBtn.value) {
                    let actionInp = document.getElementById('batch_temp_action_submit');
                    if (!actionInp) {
                        actionInp = document.createElement('input');
                        actionInp.type = 'hidden';
                        actionInp.id = 'batch_temp_action_submit';
                        actionInp.name = submitBtn.name;
                        batchForm.appendChild(actionInp);
                    }
                    actionInp.value = submitBtn.value;
                }

                isBatchSubmitting = true;
                batchForm.submit();
            } catch (err) {
                console.error('Error membaca berkas:', err);
                alert('Gagal memproses berkas: ' + err.message);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;
                }
            }
        });
    }

    const singleEditForm = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
    if (singleEditForm) {
        let isSingleSubmitting = false;
        singleEditForm.addEventListener('submit', async function(e) {
            if (isSingleSubmitting) return;

            singleEditForm.querySelectorAll('.input-tahun-akademik, input[name*="tahun_akademik"]').forEach(inp => {
                if (typeof window.autoPairTahunAkademik === 'function') {
                    window.autoPairTahunAkademik(inp, { type: 'blur' });
                }
            });

            const submitBtn = e.submitter || document.activeElement || document.getElementById('btnSubmitPublishSingle');
            const actionSubmit = (submitBtn && submitBtn.value) ? submitBtn.value : 'publish';

            // VALIDASI CLIENT-SIDE: Mencegah refresh halaman jika ada kolom wajib belum lengkap
            if (!validateSingleDocumentForm(singleEditForm, actionSubmit)) {
                e.preventDefault();
                return false;
            }

            if (!validateAllGdriveInputs(singleEditForm)) {
                e.preventDefault();
                return false;
            }

            const singleFiles = (typeof singleStagedFiles !== 'undefined' && Array.isArray(singleStagedFiles)) ? singleStagedFiles : [];
            if (singleFiles.length === 0) {
                singleEditForm.removeAttribute('enctype');
                singleEditForm.enctype = 'application/x-www-form-urlencoded';
                singleEditForm.querySelectorAll('input[type="file"]').forEach(inp => {
                    inp.disabled = true;
                });
                if (submitBtn && submitBtn.name && submitBtn.value) {
                    let actionInp = document.getElementById('single_temp_action_submit');
                    if (!actionInp) {
                        actionInp = document.createElement('input');
                        actionInp.type = 'hidden';
                        actionInp.id = 'single_temp_action_submit';
                        actionInp.name = submitBtn.name;
                        singleEditForm.appendChild(actionInp);
                    }
                    actionInp.value = submitBtn.value;
                }
                isSingleSubmitting = true;
                return true;
            }

            e.preventDefault();
            const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Menyiapkan Berkas...';
            }

            singleEditForm.querySelectorAll('.input-single-file-base64').forEach(el => el.remove());
            try {
                // Periksa total ukuran berkas agar tidak melebihi kapasitas server
                let totalBytes = 0;
                for (const f of singleFiles) totalBytes += f.size;
                if (totalBytes > 8 * 1024 * 1024) {
                    alert('Total ukuran berkas (' + (totalBytes / (1024 * 1024)).toFixed(1) + ' MB) melebihi batas 8 MB pada hosting.\n\nSilakan gunakan tautan Google Drive untuk berkas berukuran besar.');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                    return false;
                }

                for (let idx = 0; idx < singleFiles.length; idx++) {
                    const file = singleFiles[idx];
                    const base64Data = await readFileAsBase64(file);

                    const inpName = document.createElement('input');
                    inpName.type = 'hidden';
                    inpName.className = 'input-single-file-base64';
                    inpName.name = `new_files_base64[${idx}][name]`;
                    const nameInp = singleEditForm.querySelector(`input[name="new_file_custom_name[${idx}]"]`);
                    let chosenName = (nameInp && nameInp.value.trim()) ? nameInp.value.trim() : (file._custom_name || file.name);
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (ext && !chosenName.toLowerCase().endsWith('.' + ext)) {
                        chosenName += '.' + ext;
                    }
                    inpName.value = chosenName;
                    singleEditForm.appendChild(inpName);

                    const inpData = document.createElement('input');
                    inpData.type = 'hidden';
                    inpData.className = 'input-single-file-base64';
                    inpData.name = `new_files_base64[${idx}][data]`;
                    inpData.value = base64Data;
                    singleEditForm.appendChild(inpData);
                }

                singleEditForm.querySelectorAll('input[type="file"]').forEach(inp => {
                    inp.disabled = true;
                });

                singleEditForm.removeAttribute('enctype');
                singleEditForm.enctype = 'application/x-www-form-urlencoded';

                if (submitBtn && submitBtn.name && submitBtn.value) {
                    let actionInp = document.getElementById('single_temp_action_submit');
                    if (!actionInp) {
                        actionInp = document.createElement('input');
                        actionInp.type = 'hidden';
                        actionInp.id = 'single_temp_action_submit';
                        actionInp.name = submitBtn.name;
                        singleEditForm.appendChild(actionInp);
                    }
                    actionInp.value = submitBtn.value;
                }

                isSingleSubmitting = true;
                singleEditForm.submit();
            } catch (err) {
                console.error('Error membaca berkas single:', err);
                alert('Gagal memproses berkas: ' + err.message);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;
                }
            }
        });
    }

function readFileAsBase64(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = error => reject(error);
        reader.readAsDataURL(file);
    });
}
});

/**
 * Validasi tautan Google Drive / Eksternal (khusus dokumen, menolak tautan folder)
 */
function validateGdriveDocInput(input) {
    if (!input) return true;
    const val = (input.value || '').trim();
    const parent = input.closest('.mb-2') || input.parentElement.parentElement;
    let feedback = parent.querySelector('.gdrive-validation-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'gdrive-validation-feedback text-danger small mt-1 fw-semibold';
        feedback.style.fontSize = '0.76rem';
        const group = input.closest('.input-group');
        if (group) group.after(feedback);
        else input.after(feedback);
    }

    if (!val) {
        input.classList.remove('is-invalid', 'is-valid');
        feedback.style.display = 'none';
        feedback.textContent = '';
        return true;
    }

    // Cek apakah tautan berupa folder Google Drive
    const isFolder = /\/folders\//i.test(val) || /drive\/.*folders/i.test(val);
    if (isFolder) {
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        feedback.innerHTML = '<i class="fas fa-triangle-exclamation me-1"></i> <strong>Tautan Folder Tidak Diperbolehkan!</strong> Harap buka file dokumen di Google Drive, lalu salin tautan file/dokumen spesifik tersebut (contoh: <code>drive.google.com/file/d/...</code>).';
        feedback.style.display = 'block';
        return false;
    }

    // Jika tautan Google Drive / Docs, cek apakah pola link dokumen terpenuhi
    if (/(drive|docs|drive\.usercontent)\.google\.com/i.test(val)) {
        const isDocPattern = /(?:\/u\/\d+)?\/(?:file|document|spreadsheets|presentation|forms|drawings)(?:\/u\/\d+)?\/d\/(?:e\/)?[a-zA-Z0-9_-]+/i.test(val)
                          || /\/forms\/d\/(?:e\/)?[a-zA-Z0-9_-]+/i.test(val)
                          || /drive\.google\.com\/(?:open|uc)\?(?:[^#]*&)?id=[a-zA-Z0-9_-]+/i.test(val)
                          || /drive\.usercontent\.google\.com\/download\?(?:[^#]*&)?id=[a-zA-Z0-9_-]+/i.test(val);
        if (!isDocPattern) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            feedback.innerHTML = '<i class="fas fa-triangle-exclamation me-1"></i> Tautan harus berupa link dokumen spesifik (contoh: <code>https://drive.google.com/file/d/...</code> atau Google Docs), bukan folder atau halaman beranda Google Drive.';
            feedback.style.display = 'block';
            return false;
        }
    }

    // Valid
    input.classList.remove('is-invalid');
    input.classList.add('is-valid');
    feedback.style.display = 'none';
    feedback.textContent = '';
    return true;
}

function validateAllGdriveInputs(container) {
    const inputs = (container || document).querySelectorAll('input[name*="external_links"], .gdrive-doc-input');
    let hasError = false;
    let firstErrorInput = null;

    inputs.forEach(inp => {
        if (!validateGdriveDocInput(inp)) {
            hasError = true;
            if (!firstErrorInput) firstErrorInput = inp;
        }
    });

    if (hasError && firstErrorInput) {
        firstErrorInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstErrorInput.focus();
        alert('Terdapat tautan Google Drive yang berupa FOLDER atau tidak valid.\n\nSistem hanya menerima tautan dokumen/file langsung (bukan folder). Harap periksa dan ganti tautan tersebut.');
        return false;
    }
    return true;
}

/**
 * Terapkan perubahan Tahun Akademik pada Single Edit Form (adaptif skema + cek akses)
 */
function handleSingleTahunChange(taVal) {
    const cleanTa = (taVal || '').trim();
    if (!/^\d{4}\/\d{4}$/.test(cleanTa)) return;
    const form = document.getElementById('documentUploadForm') || document.getElementById('editDocForm');
    const prevMode = form ? (form.getAttribute('data-schema-mode') || 'legacy') : 'legacy';
    const nextMode = isNewStandarPeriodJS(cleanTa) ? '2026' : 'legacy';
    if (prevMode !== nextMode) {
        const sel = document.getElementById('bidang_id');
        if (sel) {
            sel.innerHTML = buildBidangOrStandarOptionsHtml(nextMode, '', nextMode === '2026' ? LEGACY_FALLBACK_BIDANG : null);
        }
        updateSingleSchemaLabels(nextMode);
        const rightCol = document.getElementById('rightUploadCol');
        if (rightCol) updateSubStandarPickersInContainer(rightCol, '', nextMode);
    }
    const dateVal = document.getElementById('tanggal_dokumen')?.value || '';
    checkSingleUploadAccess(cleanTa, dateVal);
}

/**
 * Handle perubahan tanggal pada Single Edit Form
 */
function handleSingleDateChange(dateVal) {
    if (!dateVal) return;
    const computedTa = (typeof window.calculateTahunAkademikFromDate === 'function') 
        ? window.calculateTahunAkademikFromDate(dateVal) 
        : '';
    const taInput = document.getElementById('tahun_akademik');
    if (taInput && computedTa) {
        taInput.value = computedTa;
        handleSingleTahunChange(computedTa);
    }
}

/**
 * Terapkan perubahan Tahun Akademik pada Kartu Batch Form (adaptif skema + cek akses)
 */
function handleCardTahunChange(cardIdx, taVal) {
    const cleanTa = (taVal || '').trim();
    if (!/^\d{4}\/\d{4}$/.test(cleanTa)) return;
    const card = document.getElementById(`docCard_${cardIdx}`);
    if (card) {
        const prevMode = card.getAttribute('data-schema-mode') || 'legacy';
        const nextMode = isNewStandarPeriodJS(cleanTa) ? '2026' : 'legacy';
        if (prevMode !== nextMode) {
            const sel = card.querySelector(`select[name="docs[${cardIdx}][bidang_id]"]`);
            if (sel) {
                sel.innerHTML = buildBidangOrStandarOptionsHtml(nextMode, '');
            }
            if (typeof batchStagedFiles !== 'undefined' && Array.isArray(batchStagedFiles[cardIdx])) {
                batchStagedFiles[cardIdx].forEach(f => { f._sub_bidang_ids = []; f._butir_ids = []; });
            }
            if (typeof batchCardLinks !== 'undefined' && Array.isArray(batchCardLinks[cardIdx])) {
                batchCardLinks[cardIdx].forEach(l => { l.sub_bidang_ids = []; l.butir_ids = []; });
            }
            updateCardSchemaLabels(cardIdx, nextMode);
            updateSubStandarPickersInContainer(card, '', nextMode);
        }
    }
    const dateVal = document.getElementById(`doc_tanggal_${cardIdx}`)?.value || '';
    checkCardUploadAccess(cardIdx, cleanTa, dateVal);
}

/**
 * Handle perubahan tanggal pada Kartu Batch Form
 */
function handleCardDateChange(cardIdx, dateVal) {
    if (!dateVal) return;
    const computedTa = (typeof window.calculateTahunAkademikFromDate === 'function') 
        ? window.calculateTahunAkademikFromDate(dateVal) 
        : '';
    const taInput = document.getElementById(`doc_ta_${cardIdx}`);
    if (taInput && computedTa) {
        taInput.value = computedTa;
        handleCardTahunChange(cardIdx, computedTa);
    }
}

/**
 * Cek status akses upload single form ke API
 */
function checkSingleUploadAccess(ta, dateVal) {
    const alertBox = document.getElementById('singleAccessAlert');
    const submitBtn = document.getElementById('btnSubmitPublishSingle');
    if (!alertBox) return;

    fetch(`<?= base_url('api/check-upload-access') ?>?tahun_akademik=${encodeURIComponent(ta)}&date=${encodeURIComponent(dateVal || '')}&level=prodi&prodi_id=<?= (int)($prodi['id'] ?? 0) ?>`)
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                if (res.is_locked) {
                    alertBox.className = 'alert alert-warning border border-warning rounded-3 p-3 mb-3';
                    alertBox.innerHTML = `
                        <div class="d-flex align-items-start gap-2.5">
                            <i class="fas fa-lock text-danger fa-lg mt-0.5"></i>
                            <div class="flex-grow-1">
                                <div class="fw-bold text-dark mb-0.5" style="font-size:0.88rem;">Akses Unggah Terkunci (${escapeHtml(ta)})</div>
                                <div class="small text-muted mb-2" style="font-size:0.8rem; line-height:1.4;">${escapeHtml(res.reason || 'Tahun akademik ini tidak aktif atau melewati batas tenggat upload.')}</div>
                                ${res.has_pending_request ? `
                                    <span class="badge bg-warning text-dark border border-warning px-2.5 py-1 rounded-pill fw-semibold" style="font-size:0.75rem;">
                                        <i class="fas fa-hourglass-half me-1"></i> Permohonan Izin Menunggu Tinjauan LPM
                                    </span>
                                ` : `
                                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="font-size:0.78rem;" onclick="openRequestAccessModal('${escapeHtml(ta)}')">
                                        <i class="fas fa-key"></i>
                                        <span>Ajukan Izin Buka Akses ke LPM</span>
                                    </button>
                                `}
                            </div>
                        </div>
                    `;
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.title = 'Akses upload terkunci. Ajukan izin buka akses ke LPM terlebih dahulu.';
                    }
                } else {
                    if (res.has_waiver) {
                        alertBox.className = 'alert alert-success border border-success rounded-3 p-2.5 mb-3';
                        alertBox.innerHTML = `
                            <div class="d-flex align-items-center gap-2 small text-success fw-bold" style="font-size:0.8rem;">
                                <i class="fas fa-circle-check"></i>
                                <span>Akses Terbuka Berdasarkan Izin Dispensasi LPM (Berlaku s/d ${escapeHtml(res.waiver ? res.waiver.akses_berlaku_sampai : 'selesai')}).</span>
                            </div>
                        `;
                    } else {
                        alertBox.className = 'd-none';
                        alertBox.innerHTML = '';
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.title = '';
                    }
                }
            }
        })
        .catch(err => {
            console.error('Error checking upload access:', err);
        });
}

/**
 * Cek status akses upload per-kartu batch form ke API
 */
function checkCardUploadAccess(cardIdx, ta, dateVal) {
    const alertBox = document.getElementById(`card_access_alert_${cardIdx}`);
    if (!alertBox) return;

    fetch(`<?= base_url('api/check-upload-access') ?>?tahun_akademik=${encodeURIComponent(ta)}&date=${encodeURIComponent(dateVal || '')}&level=prodi&prodi_id=<?= (int)($prodi['id'] ?? 0) ?>`)
        .then(res => res.json())
        .then(res => {
            if (res && res.success) {
                if (res.is_locked) {
                    alertBox.className = 'alert alert-warning border border-warning rounded-3 p-2.5 mb-3';
                    alertBox.innerHTML = `
                        <div class="d-flex align-items-start gap-2">
                            <i class="fas fa-lock text-danger mt-0.5"></i>
                            <div class="flex-grow-1 small">
                                <strong class="text-dark">Akses Terkunci:</strong>
                                <span class="text-muted ms-1">${escapeHtml(res.reason || 'Tahun akademik ini terkunci.')}</span>
                                <div class="mt-1.5">
                                    ${res.has_pending_request ? `
                                        <span class="badge bg-warning text-dark border border-warning px-2 py-0.5 rounded-pill" style="font-size:0.72rem;">
                                            <i class="fas fa-hourglass-half me-1"></i> Permohonan izin menunggu LPM
                                        </span>
                                    ` : `
                                        <button type="button" class="btn btn-xs btn-danger rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size:0.74rem;" onclick="openRequestAccessModal('${escapeHtml(ta)}')">
                                            <i class="fas fa-key"></i>
                                            <span>Minta Izin Buka Akses LPM</span>
                                        </button>
                                    `}
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    if (res.has_waiver) {
                        alertBox.className = 'alert alert-success border border-success rounded-3 p-2 mb-3';
                        alertBox.innerHTML = `
                            <div class="d-flex align-items-center gap-1.5 small text-success fw-bold" style="font-size:0.75rem;">
                                <i class="fas fa-circle-check"></i>
                                <span>Akses terbuka berdasarkan izin dispensasi LPM.</span>
                            </div>
                        `;
                    } else {
                        alertBox.className = 'd-none';
                        alertBox.innerHTML = '';
                    }
                }
            }
        })
        .catch(err => {
            console.error('Error checking card upload access:', err);
        });
}

/**
 * Buka Modal Permohonan Akses ke LPM
 */
function openRequestAccessModal(ta) {
    const modalEl = document.getElementById('modalRequestUploadAccess');
    if (!modalEl) return;
    const inpTa = document.getElementById('req_tahun_akademik');
    const inpAlasan = document.getElementById('req_alasan');
    const feedback = document.getElementById('reqAccessFeedback');
    if (inpTa) inpTa.value = ta || '';
    if (inpAlasan) inpAlasan.value = '';
    if (feedback) {
        feedback.className = 'd-none';
        feedback.innerHTML = '';
    }
    const bsModal = new bootstrap.Modal(modalEl);
    bsModal.show();
}

/**
 * Submit Form Permohonan Akses ke LPM via AJAX
 */
function submitRequestUploadAccess(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitReqAccess');
    const inpTa = document.getElementById('req_tahun_akademik');
    const inpAlasan = document.getElementById('req_alasan');
    const feedback = document.getElementById('reqAccessFeedback');

    const ta = inpTa ? inpTa.value.trim() : '';
    const alasan = inpAlasan ? inpAlasan.value.trim() : '';

    if (!ta || !alasan) {
        alert('Tahun akademik dan alasan permohonan wajib diisi.');
        return;
    }

    const origBtnHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1.5"></i> Mengirim...';

    fetch('<?= base_url('prodi/request-upload-access') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            tahun_akademik: ta,
            alasan: alasan
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        if (data && data.success) {
            feedback.className = 'alert alert-success border border-success rounded-3 p-2.5 small mt-3';
            feedback.innerHTML = `<i class="fas fa-circle-check me-1.5"></i> ${escapeHtml(data.message)}`;
            setTimeout(() => {
                const modalEl = document.getElementById('modalRequestUploadAccess');
                const bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();

                // Refresh status pada single atau kartu batch
                const singleTa = document.getElementById('tahun_akademik');
                const singleDate = document.getElementById('tanggal_dokumen');
                if (singleTa && singleTa.value === ta) {
                    checkSingleUploadAccess(ta, singleDate ? singleDate.value : '');
                }
                document.querySelectorAll('.input-tahun-akademik').forEach(inp => {
                    if (inp.value === ta) {
                        const card = inp.closest('.doc-batch-card');
                        if (card) {
                            const cIdx = card.getAttribute('data-card-idx');
                            const cDate = card.querySelector('.input-tanggal-dokumen');
                            if (cIdx !== null) checkCardUploadAccess(parseInt(cIdx), ta, cDate ? cDate.value : '');
                        }
                    }
                });
            }, 1400);
        } else {
            feedback.className = 'alert alert-danger border border-danger rounded-3 p-2.5 small mt-3';
            feedback.innerHTML = `<i class="fas fa-triangle-exclamation me-1.5"></i> ${escapeHtml(data.message || 'Gagal mengirim permohonan.')}`;
        }
    })
    .catch(err => {
        console.error('Error submitting access request:', err);
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        feedback.className = 'alert alert-danger border border-danger rounded-3 p-2.5 small mt-3';
        feedback.innerHTML = '<i class="fas fa-triangle-exclamation me-1.5"></i> Terjadi kesalahan jaringan saat mengirim permohonan.';
    });
}

// Inisialisasi pengecekan awal pada Single Edit saat halaman selesai dimuat
document.addEventListener('DOMContentLoaded', function() {
    const singleTa = document.getElementById('tahun_akademik');
    const singleDate = document.getElementById('tanggal_dokumen');
    if (singleTa && singleTa.value) {
        checkSingleUploadAccess(singleTa.value, singleDate ? singleDate.value : '');
    }
});
</script>

<!-- Modal Pengajuan Izin Buka Akses ke LPM -->
<div class="modal fade" id="modalRequestUploadAccess" tabindex="-1" aria-labelledby="modalRequestUploadAccessLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-primary bg-opacity-10 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary text-white rounded-circle p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-key"></i>
                    </span>
                    <h5 class="modal-title fw-bold text-dark-blue mb-0" id="modalRequestUploadAccessLabel" style="font-size: 1.05rem;">
                        Permohonan Izin Buka Akses Unggah
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formRequestUploadAccess" onsubmit="submitRequestUploadAccess(event)">
                <div class="modal-body p-4">
                    <div class="alert alert-light border rounded-3 p-3 mb-3 small text-muted">
                        <i class="fas fa-circle-info text-primary me-1"></i>
                        Akses unggah untuk Tahun Akademik ini terkunci (tahun lampau atau telah melewati batas tenggat). Anda dapat mengajukan permohonan pembukaan dispensasi akses ke <strong>Pusat Penjaminan Mutu (LPM)</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Tahun Akademik yang Diajukan</label>
                        <input type="text" class="form-control fw-bold bg-light" id="req_tahun_akademik" name="tahun_akademik" readonly required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">
                            Alasan Kebutuhan Pembukaan Akses <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="req_alasan" name="alasan" rows="3" 
                                  placeholder="Contoh: Pemenuhan kelengkapan dokumen Audit Mutu Internal (AMI) susulan atau persiapan akreditasi LAM-INFOKOM..." required></textarea>
                    </div>

                    <div id="reqAccessFeedback" class="d-none"></div>
                </div>
                <div class="modal-footer border-top bg-light px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" id="btnSubmitReqAccess">
                        <i class="fas fa-paper-plane"></i>
                        <span>Kirim Permohonan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
