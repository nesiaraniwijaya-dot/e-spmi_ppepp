<?php
/**
 * GPM (Gugus Penjaminan Mutu): Form Upload / Edit Dokumen Mutu PPEPP
 * Mengelola dokumen tingkat Fakultas maupun Program Studi di bawahnya
 * Dilengkapi Selector Target Unit Cerdas agar pengguna tidak bingung
 * SPMI PPEPP UNIKA Soegijapranata
 */
$isEdit = !empty($doc);
$defaultTahun = date('Y') . '/' . (date('Y') + 1);
$currentTahun = $isEdit ? ($doc['tahun_akademik'] ?? $defaultTahun) : $defaultTahun;
$currentTanggal = !empty($doc['tanggal_dokumen']) 
    ? $doc['tanggal_dokumen'] 
    : (!empty($doc['created_at']) ? date('Y-m-d', strtotime($doc['created_at'])) : date('Y-m-d'));
$currentSiklus = $isEdit ? ($doc['siklus'] ?? '') : '';
$docFiles = $doc['files'] ?? [];
$savedLinks = $isEdit ? parse_external_links($doc['external_link'] ?? '') : [];
$currentJenis = $isEdit ? ($doc['jenis_upload'] ?? 'file') : 'file';
if ($isEdit && !empty($docFiles) && !empty($savedLinks)) {
    $currentJenis = 'kombinasi';
}
$currentScope = $isEdit ? ($doc['level'] ?? 'fakultas') : 'fakultas';
$currentProdiId = $isEdit ? ($doc['prodi_id'] ?? '') : '';
$isLimited = $isEdit ? (!empty($doc['public_page_limit']) && (int)$doc['public_page_limit'] > 0) : true;
$pageLimitVal = $isLimited ? (int)($doc['public_page_limit'] ?? 1) : 1;

$bidangList = $bidangStandar ?? [];
$subBidangList = $subBidangStandar ?? [];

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

<div class="container-fluid p-0">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge text-white px-2.5 py-1 rounded-pill" style="background:#8b5cf6; font-size:0.75rem;">
                    <i class="fas fa-shield-halved me-1"></i> GPM <?= htmlspecialchars($fakultas['nama_fakultas']) ?>
                </span>
                <span class="badge bg-light text-secondary border">Fakultas &amp; Program Studi</span>
            </div>
            <h3 class="fw-bold text-dark-blue mb-1">
                <?= $isEdit ? 'Ubah Dokumen Mutu' : 'Unggah Dokumen Mutu Baru' ?>
            </h3>
            <p class="text-muted small mb-0">
                Pilih target unit mutu (Fakultas atau Program Studi) pada formulir sebelum menyimpan.
                <?php if (!$isEdit): ?>
                    &bull; <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold" style="font-size:0.75rem;">Mendukung Batch Upload hingga 10 Dokumen</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= base_url('gpm/dokumen') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Dokumen
        </a>
    </div>

    <?php if ($isEdit): ?>
        <!-- ========================================== -->
        <!-- MODE EDIT DOKUMEN TUNGGAL                  -->
        <!-- ========================================== -->
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
            <form action="<?= base_url('gpm/dokumen/save') ?>" method="POST" enctype="multipart/form-data" id="documentUploadForm" novalidate>
                <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                
                <?php if (($doc['status_review'] ?? '') === 'perlu_perbaikan'): ?>
                    <!-- Executive Review Notice Callout -->
                    <div class="rounded-4 mb-4 p-3.5 p-md-4 shadow-sm" style="background: #FFFDFD; border: 1px solid #FECACA; border-left: 6px solid #DC2626;">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3 pb-2.5 border-bottom" style="border-color: #FEE2E2 !important;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-danger text-white rounded-pill px-3 py-1.5 fw-bold shadow-2xs" style="font-size: 0.78rem;">
                                    <i class="fas fa-triangle-exclamation me-1.5"></i> Perlu Revisi Dokumen
                                </span>
                                <span class="fw-bold text-dark-blue small">
                                    Catatan Evaluasi Penjaminan Mutu (LPM)
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2 small" style="font-size: 0.76rem;">
                                <span class="d-inline-flex align-items-center gap-1.5 bg-white border border-danger-subtle rounded-pill px-3 py-1 text-dark shadow-2xs">
                                    <i class="fas fa-building-columns text-primary"></i>
                                    <strong class="text-dark">Pusat Penjaminan Mutu LPM</strong>
                                </span>
                                <?php if (!empty($doc['reviewed_at'])): ?>
                                    <span class="d-inline-flex align-items-center gap-1 bg-white border border-danger-subtle rounded-pill px-2.5 py-1 text-muted shadow-2xs">
                                        <i class="far fa-clock text-secondary"></i>
                                        <?= date('d M Y, H:i', strtotime($doc['reviewed_at'])) ?> WIB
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
                                <?= htmlspecialchars($doc['catatan_review'] ?? 'Silakan lakukan revisi sesuai standar penjaminan mutu SPMI.') ?>
                            </div>
                        </div>

                        <!-- Directive Sub-banner -->
                        <div class="d-flex align-items-center gap-2 text-danger small pt-1">
                            <i class="fas fa-circle-info flex-shrink-0"></i>
                            <span>Silakan perbarui data atau lampiran di bawah ini, lalu klik tombol <strong>"Simpan &amp; Ajukan Ulang ke LPM"</strong> untuk verifikasi lanjutan.</span>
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

                        <!-- TARGET UNIT SCOPE SELECTOR -->
                        <div class="p-3 rounded-4 mb-3.5 border" style="background:#F8FAFC;">
                            <label class="form-label fw-bold text-dark-blue small mb-2 d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-bullseye text-primary me-1.5"></i> Target Unit Mutu <span class="text-danger">*</span></span>
                                <?php 
                                $initialBadgeText = ($currentScope === 'prodi') ? 'Program Studi' : 'Tingkat Fakultas';
                                if ($currentScope === 'prodi' && !empty($currentProdiId)) {
                                    foreach ($prodisList as $pr) {
                                        if ($currentProdiId == $pr['id']) {
                                            $initialBadgeText = ($pr['jenjang'] ?? '') . ' ' . ($pr['nama_prodi'] ?? '');
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <span class="badge bg-light text-muted border" id="singleUnitBadge"><?= htmlspecialchars($initialBadgeText) ?></span>
                            </label>
                            
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="target_scope" id="scope_fakultas" value="fakultas" <?= $currentScope === 'fakultas' ? 'checked' : '' ?> onchange="handleSingleScopeChange('fakultas')">
                                    <label class="btn btn-outline-primary btn-sm w-100 py-2 rounded-2 text-start d-flex align-items-center gap-2" for="scope_fakultas">
                                        <i class="fas fa-landmark"></i>
                                        <span class="fw-semibold">Tingkat Fakultas</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="target_scope" id="scope_prodi" value="prodi" <?= $currentScope === 'prodi' ? 'checked' : '' ?> onchange="handleSingleScopeChange('prodi')">
                                    <label class="btn btn-outline-success btn-sm w-100 py-2 rounded-2 text-start d-flex align-items-center gap-2" for="scope_prodi">
                                        <i class="fas fa-graduation-cap"></i>
                                        <span class="fw-semibold">Program Studi</span>
                                    </label>
                                </div>
                            </div>

                            <div id="singleProdiSelectContainer" style="<?= $currentScope === 'prodi' ? '' : 'display: none;' ?>">
                                <select class="form-select form-select-sm" id="single_prodi_id" name="prodi_id" onchange="updateSingleProdiBadge(this)">
                                    <option value="">-- Pilih Program Studi --</option>
                                    <?php foreach ($prodisList as $pr): ?>
                                        <option value="<?= $pr['id'] ?>" data-jenjang="<?= htmlspecialchars($pr['jenjang']) ?>" data-nama="<?= htmlspecialchars($pr['nama_prodi']) ?>" <?= $currentProdiId == $pr['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($pr['nama_prodi']) ?> (<?= htmlspecialchars($pr['jenjang']) ?> - <?= htmlspecialchars($pr['kode_prodi']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Nama Dokumen -->
                        <div class="mb-3">
                            <label for="nama_dokumen" class="form-label fw-semibold small text-secondary">Nama Dokumen Mutu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_dokumen" name="nama_dokumen" 
                                   value="<?= htmlspecialchars($doc['nama_dokumen'] ?? '') ?>" 
                                   placeholder="Contoh: Standar Operasional Prosedur Bimbingan Skripsi" required>
                        </div>

                        <!-- Tanggal Dokumen, Tahun Akademik & Nomor Dokumen -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="tanggal_dokumen" class="form-label fw-semibold small text-secondary">
                                    Tanggal Dokumen / SK <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="tanggal_dokumen" name="tanggal_dokumen" 
                                       value="<?= htmlspecialchars($currentTanggal) ?>" required
                                       onchange="handleSingleDateChange(this.value)">
                                <div class="form-text small text-muted" style="font-size: 0.72rem;">Tanggal pengesahan / terbit</div>
                            </div>
                            <div class="col-md-4">
                                <label for="tahun_akademik" class="form-label fw-semibold small text-secondary">
                                    Tahun Akademik <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control input-tahun-akademik bg-light" id="tahun_akademik" name="tahun_akademik" 
                                           value="<?= htmlspecialchars($currentTahun) ?>" 
                                           placeholder="Contoh: 2026/2027" maxlength="9" required readonly>
                                    <span class="input-group-text bg-white border-start-0 text-muted" title="Otomatis mengikuti kalender periode LPM berdasarkan Tanggal Dokumen">
                                        <i class="fas fa-magic text-primary" style="font-size: 0.85rem;"></i>
                                    </span>
                                </div>
                                <div class="form-text small text-muted" style="font-size: 0.72rem;">
                                    Otomatis sesuai rentang kalender periode LPM
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="nomor_dokumen" class="form-label fw-semibold small text-secondary">Nomor Dokumen / SK (Opsional)</label>
                                <input type="text" class="form-control" id="nomor_dokumen" name="nomor_dokumen" 
                                       value="<?= htmlspecialchars($doc['nomor_dokumen'] ?? '') ?>" 
                                       placeholder="Contoh: SK-LPM/SCU/2024/005">
                            </div>
                        </div>

                        <!-- Banner Status Akses Upload & Tenggat Waktu (Single Edit) -->
                        <div id="singleAccessAlert" class="mb-3 d-none"></div>

                        <!-- Siklus PPEPP -->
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

                        <!-- Bidang & Standar Dropdown (WAJIB DIISI) -->
                        <div class="mb-2">
                            <label for="bidang_id" class="form-label fw-semibold small text-secondary">
                                Bidang <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="bidang_id" name="bidang_id" required onchange="handleSingleBidangChange(this.value)">
                                <option value="">-- Pilih Bidang --</option>
                                <?php foreach ($bidangList as $b): ?>
                                    <option value="<?= $b['id'] ?>" <?= (($doc['bidang_id'] ?? '') == $b['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['nama_bidang']) ?> <?= $b['kode_bidang'] ? '('.htmlspecialchars($b['kode_bidang']).')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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

                        <!-- Interactive Method Cards (3 Pilihan) -->
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-dark mb-2.5 d-flex align-items-center gap-1.5">
                                <i class="fas fa-layer-group text-primary"></i> Pilih Metode Penyediaan Berkas <span class="text-danger">*</span>
                            </label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= $currentJenis === 'file' ? 'active' : '' ?>" 
                                         id="card_method_file" onclick="toggleUploadMethod('file')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_file" value="file" <?= $currentJenis === 'file' ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #FEE2E2; color: #DC2626; font-size: 0.9rem;">
                                                <i class="fas fa-file-arrow-up"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Berkas Dokumen</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">PDF, DOCX, XLSX</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= $currentJenis === 'file' ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= $currentJenis === 'link' ? 'active' : '' ?>" 
                                         id="card_method_link" onclick="toggleUploadMethod('link')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_link" value="link" <?= $currentJenis === 'link' ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #E0F2FE; color: #0284C7; font-size: 0.9rem;">
                                                <i class="fab fa-google-drive"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Google Drive</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Tautan Berbagi Link</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= $currentJenis === 'link' ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative <?= $currentJenis === 'kombinasi' ? 'active' : '' ?>" 
                                         id="card_method_kombinasi" onclick="toggleUploadMethod('kombinasi')">
                                        <input type="radio" class="d-none radio-jenis-upload" name="jenis_upload" id="jenis_kombinasi" value="kombinasi" <?= $currentJenis === 'kombinasi' ? 'checked' : '' ?>>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #F3E8FF; color: #7E22CE; font-size: 0.9rem;">
                                                <i class="fas fa-layer-group"></i>
                                            </span>
                                            <div class="lh-sm">
                                                <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Kombinasi</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Berkas &amp; Link GDrive</div>
                                            </div>
                                        </div>
                                        <div class="method-check-badge position-absolute top-0 end-0 p-2" style="<?= $currentJenis === 'kombinasi' ? '' : 'display:none;' ?>">
                                            <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                            <!-- Section Upload Berkas PDF (Multi-file) -->
                            <div id="section_file" style="<?= ($currentJenis === 'file' || $currentJenis === 'kombinasi') ? '' : 'display:none;' ?>">
                                <!-- List Existing Files -->
                                <?php if (!empty($doc['files'])): ?>
                                    <div class="mb-3.5">
                                        <label class="form-label fw-semibold small text-secondary d-flex justify-content-between mb-2">
                                            <span>Berkas Terlampir Saat Ini</span>
                                            <span class="badge bg-light text-secondary border"><?= count($doc['files']) ?> Berkas</span>
                                        </label>
                                        <div class="d-flex flex-column gap-3" id="existingFilesContainer">
                                            <?php foreach ($doc['files'] as $f): 
                                                $fLimited = isset($f['is_page_limited']) ? (int)$f['is_page_limited'] === 1 : true;
                                                $fLimitVal = isset($f['public_page_limit']) && (int)$f['public_page_limit'] > 0 ? (int)$f['public_page_limit'] : 1;
                                                $fCanDownload = !empty($f['can_download_public']) && (int)$f['can_download_public'] === 1;
                                                $fSubIds = !empty($f['sub_bidang_ids']) 
                                                    ? (is_array($f['sub_bidang_ids']) ? $f['sub_bidang_ids'] : json_decode($f['sub_bidang_ids'], true)) 
                                                    : (!empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : []);
                                                if (!is_array($fSubIds)) $fSubIds = [];
                                                $fSize = !empty($f['file_size']) ? (is_numeric($f['file_size']) ? number_format($f['file_size']/1024, 1).' KB' : $f['file_size']) : 'Berkas';
                                                $fExt = strtolower($f['file_extension'] ?? pathinfo($f['file_name'] ?? '', PATHINFO_EXTENSION));
                                                $fMeta = get_portal_file_meta($f['file_path'] ?? '', $fExt, $f['file_category'] ?? '');
                                            ?>
                                                <div class="card p-3.5 bg-white border rounded-4 shadow-2xs existing-file-item transition-all" id="existingFileRow_<?= $f['id'] ?>">
                                                    <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom gap-2 transition-all" id="existingFileHeader_<?= $f['id'] ?>">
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
                                                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                                            <a href="<?= base_url($f['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill fw-semibold" id="viewBtn_<?= $f['id'] ?>" title="Unduh / Lihat" style="font-size: 0.78rem;">
                                                                <i class="fas fa-eye me-1"></i> Lihat
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold transition-all" id="delBtn_<?= $f['id'] ?>" title="Hapus Berkas Ini" onclick="markFileForDeletion(<?= $f['id'] ?>)" style="font-size: 0.78rem;">
                                                                <i class="fas fa-trash-can text-danger me-1"></i> <span>Hapus</span>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    
                                                    <div id="existingFileBody_<?= $f['id'] ?>" class="existing-file-body transition-all">
                                                        <div class="mt-2.5 mb-2">
                                                            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                                <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas: <span class="text-danger">*</span>
                                                            </label>
                                                            <textarea class="form-control py-2" name="existing_file_narasi[<?= $f['id'] ?>]" rows="1" placeholder="Narasi berkas ini..."><?= htmlspecialchars($f['narasi'] ?? '') ?></textarea>
                                                        </div>

                                                        <!-- Standar Mutu Picker Per-File -->
                                                        <?= render_sub_standar_picker_html("existing_file_sub_bidang[{$f['id']}][]", $fSubIds, "ex_file_{$f['id']}", $bidangList, $subBidangList, $doc['bidang_id'] ?? null) ?>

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
                                            <span><?= !empty($doc['files']) ? 'Tambah Berkas Baru' : 'Berkas Dokumen *' ?></span>
                                        </label>
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 File</span>
                                    </div>
                                    <div class="upload-dropzone-box text-center cursor-pointer shadow-2xs mb-2" id="fileDropZone" onclick="triggerAddMoreSingleFiles()">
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

                            <!-- Section Link Google Drive (Multi-link) -->
                            <div id="section_link" style="<?= ($currentJenis === 'link' || $currentJenis === 'kombinasi') ? '' : 'display:none;' ?>">
                                <div class="alert alert-info border-0 p-3 rounded-3 mb-3 d-flex align-items-start gap-2.5 shadow-2xs" style="background: #EFF6FF; border-left: 3.5px solid #3B82F6 !important;">
                                    <i class="fas fa-circle-info text-primary mt-1 flex-shrink-0" style="font-size: 0.9rem;"></i>
                                    <div class="small" style="font-size: 0.75rem; line-height: 1.45; color: #1E40AF;">
                                        Pastikan setelan berbagi Google Drive: <strong>"Siapa saja yang memiliki tautan"</strong> (Akses Pelihat/Viewer) agar berkas dapat ditinjau oleh pihak LPM & Auditor.
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2.5">
                                    <label class="form-label fw-bold small text-dark mb-0 d-flex align-items-center gap-1.5">
                                        <i class="fab fa-google-drive text-primary"></i> Tautan Google Drive Dokumen <span class="text-danger">*</span>
                                    </label>
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Tautan</span>
                                </div>
                                <div id="gdriveLinksContainer" class="d-flex flex-column gap-3 mb-3">
                                    <?php 
                                    $existingLinks = parse_external_links($doc['external_link'] ?? '');
                                    if (empty($existingLinks)): 
                                        $initSubIds = !empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : [];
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
                                                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan: <span class="text-danger">*</span>
                                                </label>
                                                <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini..."></textarea>
                                            </div>
                                            <!-- Standar Mutu Picker Per-Link -->
                                            <?= render_sub_standar_picker_html("external_link_sub_bidang[0][]", $initSubIds, "init_link_0", $bidangList, $subBidangList, $doc['bidang_id'] ?? null) ?>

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
                                    <?php else: foreach ($existingLinks as $lIdx => $lItem): 
                                        $lSubIds = !empty($lItem['sub_bidang_ids']) 
                                             ? (is_array($lItem['sub_bidang_ids']) ? $lItem['sub_bidang_ids'] : json_decode($lItem['sub_bidang_ids'], true)) 
                                             : (!empty($doc['sub_bidang_id']) ? [(int)$doc['sub_bidang_id']] : []);
                                         if (!is_array($lSubIds)) $lSubIds = [];
                                         $linkIsLimited = isset($lItem['is_page_limited']) ? (int)$lItem['is_page_limited'] === 1 : true;
                                         $linkPageLimit = isset($lItem['page_limit']) && (int)$lItem['page_limit'] > 0 ? (int)$lItem['page_limit'] : 1;
                                         $linkCanDownload = !empty($lItem['can_download_public']) && (int)$lItem['can_download_public'] === 1;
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
                                                     <input type="url" class="form-control py-2 gdrive-doc-input" name="external_links[]" value="<?= htmlspecialchars($lItem['url']) ?>" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
                                                 </div>
                                                 <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
                                                 <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                                                     <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code> atau Google Docs/Sheets). <strong>Tautan folder tidak diperbolehkan.</strong>
                                                 </div>
                                             </div>
                                             <div class="mb-2">
                                                 <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                                     <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan: <span class="text-danger">*</span>
                                                 </label>
                                                 <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Narasi / Keterangan tautan dokumen ini..."><?= htmlspecialchars($lItem['narasi'] ?? '') ?></textarea>
                                             </div>
                                             <!-- Standar Mutu Picker Per-Link -->
                                             <?= render_sub_standar_picker_html("external_link_sub_bidang[{$lIdx}][]", $lSubIds, "ex_link_{$lIdx}", $bidangList, $subBidangList, $doc['bidang_id'] ?? null) ?>

                                             <!-- Per-Link Access Settings -->
                                             <div class="row g-2.5 mt-2.5">
                                                 <div class="col-md-7">
                                                     <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                         <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                             <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_link_limit_sw_<?= $lIdx ?>" name="external_link_is_limited[<?= $lIdx ?>]" value="1" <?= $linkIsLimited ? 'checked' : '' ?> onchange="document.getElementById('ex_link_limit_wrap_<?= $lIdx ?>').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                                                             <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="ex_link_limit_sw_<?= $lIdx ?>" style="font-size: 0.82rem;">
                                                                 Batasi Pratinjau
                                                             </label>
                                                         </div>
                                                         <div class="input-group input-group-sm" id="ex_link_limit_wrap_<?= $lIdx ?>" style="width: 100px; <?= $linkIsLimited ? 'display:inline-flex;' : 'display:none;' ?>">
                                                             <input type="number" class="form-control text-center py-1 fw-bold" name="external_link_page_limit[<?= $lIdx ?>]" min="1" max="50" value="<?= $linkPageLimit ?>" style="font-size: 0.78rem;">
                                                             <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                                                         </div>
                                                     </div>
                                                 </div>
                                                 <div class="col-md-5">
                                                     <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                                         <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                             <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="ex_link_dl_sw_<?= $lIdx ?>" name="external_link_can_download[<?= $lIdx ?>]" value="1" <?= $linkCanDownload ? 'checked' : '' ?> style="width: 2.2em; height: 1.2em;">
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

                             <!-- Tombol Submit Form Edit -->
                             <div class="pt-4 mt-3 border-top">
                                 <div class="d-flex flex-column flex-sm-row justify-content-end align-items-center gap-2.5">
                                     <button type="submit" name="action_submit" value="draft" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold rounded-pill w-100 w-sm-auto order-2 order-sm-1">
                                         <i class="fas fa-floppy-disk me-1.5"></i> Simpan Sebagai Draf
                                     </button>
                                     <button type="submit" name="action_submit" value="publish" class="btn btn-warning px-4 py-2.5 fw-bold rounded-pill text-dark shadow-sm w-100 w-sm-auto order-1 order-sm-2" id="btnSubmitPublishSingle">
                                         <i class="fas fa-paper-plane me-1.5"></i> <?= ($doc['status_review'] === 'perlu_perbaikan') ? 'Simpan &amp; Ajukan Ulang ke LPM' : 'Simpan &amp; Ajukan ke LPM' ?>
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
        <!-- MODE BATCH CREATE MULTI-UPLOAD (1-10 DOK)  -->
        <!-- ========================================== -->
        <form action="<?= base_url('gpm/dokumen/save') ?>" method="POST" enctype="multipart/form-data" id="batchDocForm" novalidate>
            
            <!-- Quick Helper & Batch Scope Bar -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3.5 rounded-4 bg-white border shadow-2xs mb-4 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width:42px; height:42px; background: #8b5cf6;">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark-blue small">Bantuan Alokasi Target Unit Cepat</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Atur unit mutu pada kartu #1 lalu terapkan ke semua kartu dengan 1 klik agar pengisian cepat dan seragam.</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3.5 fw-semibold d-flex align-items-center gap-1.5" onclick="applyScopeToAllCards()">
                        <i class="fas fa-copy"></i>
                        <span>Terapkan Unit Kartu #1 ke Semua</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-primary bg-scu-blue border-0 rounded-pill px-3.5 fw-semibold d-flex align-items-center gap-1.5" onclick="addNewDocCard()">
                        <i class="fas fa-plus"></i>
                        <span>Tambah Kartu Dokumen</span>
                    </button>
                </div>
            </div>

            <!-- Container Kartu-Kartu Dokumen -->
            <div id="batchCardsContainer" class="d-flex flex-column gap-4 mb-4">
                <!-- Kartu pertama akan di-render di sini oleh JavaScript atau HTML bawaan -->
            </div>

            <!-- Bottom Floating Action Bar -->
            <div class="card bg-white border-0 shadow-lg rounded-4 p-3.5 sticky-bottom" style="z-index: 1020; margin-bottom: 2rem;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border px-3 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                            Total Kartu: <strong id="totalCardCounter" class="text-dark">1</strong> / 10 Dokumen
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 w-100 w-sm-auto justify-content-end">
                        <button type="submit" name="action_submit" value="draft" class="btn btn-outline-secondary rounded-pill px-3.5 py-2.5 fw-semibold d-flex align-items-center gap-2" id="btnSubmitDraftBatch">
                            <i class="fas fa-floppy-disk"></i>
                            <span>Simpan Sebagai Draf</span>
                        </button>
                        <button type="submit" name="action_submit" value="publish" class="btn btn-warning rounded-pill px-4 py-2.5 fw-bold text-dark shadow-sm d-flex align-items-center gap-2" id="btnSubmitPublishBatch">
                            <i class="fas fa-paper-plane"></i>
                            <span>Terbitkan &amp; Ajukan ke LPM</span>
                        </button>
                    </div>
                </div>
            </div>

        </form>
    <?php endif; ?>
</div>

<!-- ========================================== -->
<!-- JAVASCRIPT LOGIC FORM GPM                  -->
<!-- ========================================== -->
<script>
const SIKLUS_DEFS = <?= json_encode($siklusDefinitions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || {};
const PRODIS_DATA = <?= json_encode($prodisList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const BIDANGS_DATA = <?= json_encode($bidangList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const SUB_BIDANGS_DATA = <?= json_encode($subBidangStandar ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || [];
const FAKULTAS_NAME = <?= json_encode($fakultas['nama_fakultas'] ?? 'Fakultas') ?>;
const IS_EDIT_MODE = <?= $isEdit ? 'true' : 'false' ?>;

// Sub-bidang filtering helper
function getFilteredSubBidang(bidangId) {
    if (!bidangId || !Array.isArray(SUB_BIDANGS_DATA)) return [];
    return SUB_BIDANGS_DATA.filter(sb => sb.bidang_id == bidangId);
}

// Single Edit Mode Helpers
function handleSingleScopeChange(scope) {
    const prodiWrap = document.getElementById('singleProdiSelectContainer');
    const prodiSelect = document.getElementById('single_prodi_id');
    const badge = document.getElementById('singleUnitBadge');

    if (scope === 'prodi') {
        if (prodiWrap) prodiWrap.style.display = 'block';
        if (prodiSelect) prodiSelect.required = true;
        if (badge) badge.textContent = 'Program Studi';
        updateSingleProdiBadge(prodiSelect);
    } else {
        if (prodiWrap) prodiWrap.style.display = 'none';
        if (prodiSelect) {
            prodiSelect.required = false;
            prodiSelect.value = '';
        }
        if (badge) badge.textContent = 'Tingkat Fakultas';
    }
}

function updateSingleProdiBadge(selectElem) {
    const badge = document.getElementById('singleUnitBadge');
    if (!badge || !selectElem) return;
    const opt = selectElem.options[selectElem.selectedIndex];
    if (opt && opt.value) {
        badge.textContent = `${opt.getAttribute('data-jenjang') || 'Prodi'} ${opt.getAttribute('data-nama') || ''}`;
    } else {
        badge.textContent = 'Program Studi';
    }
}

// Single Edit Mode Helpers
function handleSingleBidangChange(bidangId) {
    const rightCol = document.getElementById('rightUploadCol');
    if (!rightCol) return;
    updateSubStandarPickersInContainer(rightCol, bidangId);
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
            btn.title = 'Hapus Berkas';
        }
    }
}

// ==========================================
// SINGLE EDIT STAGING LOGIC
// ==========================================
let singleStagedFiles = [];

function saveSingleStagedState() {
    const state = [];
    singleStagedFiles.forEach((_, idx) => {
        const narasiEl = document.querySelector(`textarea[name="new_file_narasi[${idx}]"]`);
        const limitSw = document.getElementById(`new_limit_sw_${idx}`);
        const limitVal = document.querySelector(`input[name="new_file_page_limit[${idx}]"]`);
        const dlSw = document.getElementById(`new_dl_sw_${idx}`);
        
        const checkedSub = [];
        document.querySelectorAll(`input[name="new_file_sub_bidang[${idx}][]"]:checked`).forEach(cb => {
            checkedSub.push(parseInt(cb.value));
        });

        state[idx] = {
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
            const savedState = saveSingleStagedState();
            Array.from(tempInput.files).forEach(f => {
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
    const savedState = saveSingleStagedState();
    Array.from(input.files).forEach(f => {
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
        const pickerHtml = renderSubStandarPicker(`new_file_sub_bidang[${idx}][]`, selectedSubs, `new_file_${idx}`, curBidangId);
        const isLimited = (st.is_limited !== undefined) ? st.is_limited : true;
        const pageLimit = st.page_limit || 1;
        const canDownload = (st.can_download !== undefined) ? st.can_download : false;
        const narasiVal = (st.narasi !== undefined) ? st.narasi : '';

        const div = document.createElement('div');
        div.id = `new_file_item_${idx}`;
        div.className = 'card p-3.5 bg-white border rounded-4 shadow-2xs new-file-item mb-3';
        div.innerHTML = `
            <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom gap-2">
                <div class="d-flex align-items-center gap-2.5 text-truncate" style="min-width: 0;">
                    <div class="p-2 rounded-3 ${bgClass} flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fas ${iconClass} fa-lg"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="text-truncate fw-bold text-dark" style="font-size:0.88rem;">${file.name}</div>
                        <div class="d-flex align-items-center gap-1.5 mt-0.5">
                            <span class="badge ${bgClass} border px-1.5 py-0.5 fw-bold" style="font-size: 0.68rem;">${vMeta.tag}</span>
                            <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">${(file.size / (1024*1024)).toFixed(2)} MB</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold flex-shrink-0" style="font-size: 0.78rem;" onclick="removeSingleStagedFile(${idx})" title="Batalkan unggah berkas ini">
                    <i class="fas fa-trash-can me-1"></i> Batal
                </button>
            </div>
            
            <div class="mt-2.5 mb-2">
                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas: <span class="text-danger">*</span>
                </label>
                <textarea class="form-control py-2" name="new_file_narasi[${idx}]" rows="1" placeholder="Narasi / Keterangan berkas '${file.name}'..." required>${narasiVal ? String(narasiVal).replace(/</g, '&lt;').replace(/>/g, '&gt;') : ''}</textarea>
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
    const pickerHtml = renderSubStandarPicker(`external_link_sub_bidang[${count - 1}][]`, [], `new_link_${count}_${Math.random().toString(36).substring(2,6)}`, curBidangId);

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
                <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan: <span class="text-danger">*</span>
            </label>
            <textarea class="form-control py-2" name="external_link_narasi[]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini..."></textarea>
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
                                   name="${inputName}" value="${sb.id}" 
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
        if (checkbox) checkbox.checked = false;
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

function createDocCardTemplate(idx) {
    let prodiOptions = '';
    if (Array.isArray(PRODIS_DATA)) {
        PRODIS_DATA.forEach(pr => {
            prodiOptions += `<option value="${pr.id}" data-jenjang="${pr.jenjang}" data-nama="${pr.nama_prodi}">${pr.nama_prodi} (${pr.jenjang} - ${pr.kode_prodi})</option>`;
        });
    }

    let bidangOptions = '<option value="">-- Pilih Bidang --</option>';
    if (Array.isArray(BIDANGS_DATA)) {
        BIDANGS_DATA.forEach(b => {
            bidangOptions += `<option value="${b.id}">${b.nama_bidang}</option>`;
        });
    }

    let cycleCardsHtml = '';
    for (const [key, val] of Object.entries(SIKLUS_DEFS)) {
        cycleCardsHtml += `
            <label class="ppepp-cycle-card ${val.theme}" onclick="selectBatchCycle(${idx}, '${key}', this)">
                <input type="radio" name="docs[${idx}][siklus]" value="${key}" class="ppepp-cycle-radio">
                <div class="ppepp-cycle-badge">${val.code}</div>
                <div class="ppepp-cycle-icon-wrap"><i class="fas ${val.icon}"></i></div>
                <div class="ppepp-cycle-title">${val.title}</div>
                <div class="ppepp-cycle-sub">${val.code}</div>
                <div class="ppepp-cycle-check"><i class="fas fa-check"></i></div>
            </label>
        `;
    }

    const initCardLinkPicker = (typeof renderSubStandarPicker === 'function')
        ? renderSubStandarPicker(`docs[${idx}][external_link_sub_bidang][0][]`, [], `card_${idx}_link_0`, null)
        : '';

    const todayStr = '<?= date('Y-m-d') ?>';
    const docDateVal = todayStr;
    const defaultTahunVal = <?= json_encode($defaultTahun) ?>;
    let tahunAkadVal = (typeof window.calculateTahunAkademikFromDate === 'function') ? window.calculateTahunAkademikFromDate(docDateVal) : '';
    if (!tahunAkadVal) {
        tahunAkadVal = defaultTahunVal;
    }

    return `
    <div class="card border-0 shadow-sm rounded-4 doc-batch-card" id="docCard_${idx}" data-card-idx="${idx}">
        <!-- Card Header -->
        <div class="card-header bg-white border-bottom p-3.5 d-flex align-items-center justify-content-between rounded-top-4" style="cursor: pointer;" onclick="toggleCardCollapse(${idx}, event)">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-primary text-white rounded-pill px-3 py-1.5 fw-bold" style="font-size:0.8rem;">
                    Dokumen Mutu #${idx + 1}
                </span>
                <span class="badge" id="cardUnitBadge_${idx}" style="background:#1e3a8a; color:#fff; font-size:0.75rem;">
                    <i class="fas fa-landmark me-1"></i> Fakultas
                </span>
                <span class="fw-semibold text-dark-blue small ms-1" id="doc_title_preview_${idx}">
                    (Belum ada judul)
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
                <!-- Bagian 1: Identitas & Unit -->
                <div class="p-3.5 p-md-4 rounded-4 border bg-white shadow-2xs">
                    <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3.5 border-bottom">
                        <h6 class="fw-bold text-dark-blue mb-0 d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary p-2" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                <i class="fas fa-file-lines"></i>
                            </span>
                            <span>Bagian 1: Identitas &amp; Klasifikasi Dokumen Mutu</span>
                        </h6>
                    </div>

                    <!-- TARGET UNIT SCOPE SELECTOR -->
                    <div class="p-3 rounded-4 mb-3.5 border" style="background:#F8FAFC;">
                        <label class="form-label fw-bold text-dark-blue small mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-bullseye text-primary me-1.5"></i> Target Unit Mutu *</span>
                            <span class="badge bg-light text-muted border" id="cardScopeBadge_${idx}">Tingkat Fakultas</span>
                        </label>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="docs[${idx}][target_scope]" id="target_fakultas_${idx}" value="fakultas" checked onchange="updateCardScope(${idx}, 'fakultas')">
                                <label class="btn btn-outline-primary btn-sm w-100 py-2 rounded-2 text-start d-flex align-items-center gap-2" for="target_fakultas_${idx}">
                                    <i class="fas fa-landmark"></i>
                                    <span class="fw-semibold">Tingkat Fakultas</span>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="docs[${idx}][target_scope]" id="target_prodi_${idx}" value="prodi" onchange="updateCardScope(${idx}, 'prodi')">
                                <label class="btn btn-outline-success btn-sm w-100 py-2 rounded-2 text-start d-flex align-items-center gap-2" for="target_prodi_${idx}">
                                    <i class="fas fa-graduation-cap"></i>
                                    <span class="fw-semibold">Program Studi</span>
                                </label>
                            </div>
                        </div>
                        <div id="cardProdiSelectWrap_${idx}" style="display: none;">
                            <select class="form-select form-select-sm" id="card_prodi_id_${idx}" name="docs[${idx}][prodi_id]" onchange="updateCardProdiBadge(${idx}, this)">
                                <option value="">-- Pilih Program Studi --</option>
                                ${prodiOptions}
                            </select>
                        </div>
                    </div>

                    <!-- Nama Dokumen -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Nama Dokumen Mutu *</label>
                        <input type="text" class="form-control" name="docs[${idx}][nama_dokumen]" placeholder="Contoh: Standar Penilaian Pembelajaran" required oninput="updateCardTitlePreview(${idx}, this.value)">
                    </div>

                    <!-- Tanggal Dokumen, Tahun Akademik & Nomor Dokumen -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Dokumen / SK <span class="text-danger">*</span></label>
                            <input type="date" class="form-control input-tanggal-dokumen" name="docs[${idx}][tanggal_dokumen]" id="doc_tanggal_${idx}" value="${docDateVal}" required onchange="handleCardDateChange(${idx}, this.value)">
                            <div class="form-text small" style="font-size: 0.68rem;">Tanggal pengesahan / terbit</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Tahun Akademik <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control input-tahun-akademik bg-light" name="docs[${idx}][tahun_akademik]" id="doc_ta_${idx}" value="${tahunAkadVal}" placeholder="Contoh: 2026/2027" maxlength="9" required readonly>
                                <span class="input-group-text bg-white border-start-0 text-muted" title="Otomatis mengikuti kalender periode LPM berdasarkan Tanggal Dokumen">
                                    <i class="fas fa-magic text-primary" style="font-size: 0.8rem;"></i>
                                </span>
                            </div>
                            <div class="form-text small text-muted" style="font-size: 0.68rem;">Otomatis sesuai kalender periode LPM</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">Nomor Dokumen / SK (Opsional)</label>
                            <input type="text" class="form-control" name="docs[${idx}][nomor_dokumen]" placeholder="Contoh: SK-FIK/2026/01">
                        </div>
                    </div>

                    <!-- Alert Status Akses / Terkunci per Card -->
                    <div id="card_access_alert_${idx}" class="d-none mb-3"></div>

                    <!-- Siklus PPEPP -->
                    <div class="mb-3.5">
                        <label class="form-label fw-semibold small text-secondary mb-2">Kategori Siklus PPEPP *</label>
                        <div class="ppepp-cycle-grid">
                            ${cycleCardsHtml}
                        </div>
                    </div>

                    <!-- Bidang Dropdown (WAJIB) -->
                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-secondary">Bidang <span class="text-danger">*</span></label>
                        <select class="form-select" name="docs[${idx}][bidang_id]" required onchange="handleBatchCardBidangChange(${idx}, this.value)">
                            ${bidangOptions}
                        </select>
                    </div>
                </div>

                <!-- Bagian 2: Berkas & Kontrol Akses -->
                <div class="p-3.5 p-md-4 rounded-4 border shadow-2xs" style="background: #F8FAFC !important; border-color: #E2E8F0 !important;">
                    <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3.5 border-bottom">
                        <h6 class="fw-bold text-dark-blue mb-0">
                            Bagian 2: Berkas Lampiran &amp; Hak Akses Publik
                        </h6>
                    </div>

                    <!-- Interactive Method Cards for Batch Card (3 Pilihan) -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-dark mb-2.5 d-flex align-items-center gap-1.5">
                            <i class="fas fa-layer-group text-primary"></i> Pilih Metode Penyediaan Berkas <span class="text-danger">*</span>
                        </label>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative active" 
                                     id="method_card_file_${idx}" onclick="toggleCardMethod(${idx}, 'file')">
                                    <input type="radio" class="d-none" name="docs[${idx}][jenis_upload]" id="card_jenis_file_${idx}" value="file" checked>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #FEE2E2; color: #DC2626; font-size: 0.9rem;">
                                            <i class="fas fa-file-arrow-up"></i>
                                        </span>
                                        <div class="lh-sm">
                                            <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Berkas Dokumen</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">PDF, DOCX, XLSX</div>
                                        </div>
                                    </div>
                                    <div class="method-check-badge position-absolute top-0 end-0 p-2" id="badge_check_file_${idx}">
                                        <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative" 
                                     id="method_card_link_${idx}" onclick="toggleCardMethod(${idx}, 'link')">
                                    <input type="radio" class="d-none" name="docs[${idx}][jenis_upload]" id="card_jenis_link_${idx}" value="link">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #E0F2FE; color: #0284C7; font-size: 0.9rem;">
                                            <i class="fab fa-google-drive"></i>
                                        </span>
                                        <div class="lh-sm">
                                            <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Google Drive</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Tautan Berbagi Link</div>
                                        </div>
                                    </div>
                                    <div class="method-check-badge position-absolute top-0 end-0 p-2" id="badge_check_link_${idx}" style="display: none;">
                                        <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="method-card p-3 rounded-3 border bg-white cursor-pointer h-100 transition-all shadow-2xs position-relative" 
                                     id="method_card_kombinasi_${idx}" onclick="toggleCardMethod(${idx}, 'kombinasi')">
                                    <input type="radio" class="d-none" name="docs[${idx}][jenis_upload]" id="card_jenis_kombinasi_${idx}" value="kombinasi">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="method-card-icon rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: #F3E8FF; color: #7E22CE; font-size: 0.9rem;">
                                            <i class="fas fa-layer-group"></i>
                                        </span>
                                        <div class="lh-sm">
                                            <div class="fw-bold text-dark-blue" style="font-size: 0.85rem;">Kombinasi</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">Berkas &amp; Link GDrive</div>
                                        </div>
                                    </div>
                                    <div class="method-check-badge position-absolute top-0 end-0 p-2" id="badge_check_kombinasi_${idx}" style="display: none;">
                                        <i class="fas fa-circle-check text-primary" style="font-size: 0.85rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dropzone File Card -->
                    <div id="card_section_file_${idx}">
                        <div class="d-flex justify-content-between align-items-center mb-2.5">
                            <label class="form-label fw-bold small text-dark mb-0 d-flex align-items-center gap-1.5">
                                <i class="fas fa-file-arrow-up text-secondary"></i> Berkas Dokumen <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 File</span>
                        </div>
                        <div class="upload-dropzone-box text-center cursor-pointer shadow-2xs mb-2" onclick="triggerAddMoreCardFiles(${idx})">
                            <div class="mb-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary shadow-2xs" style="width: 50px; height: 50px;">
                                    <i class="fas fa-cloud-arrow-up fa-lg"></i>
                                </span>
                            </div>
                            <div class="fw-bold small text-dark mb-2">Pilih Berkas Dokumen &amp; Lampiran</div>
                            <div class="d-flex justify-content-center gap-1.5 flex-wrap my-2.5">
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;">PDF</span>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;">DOCX</span>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;">XLSX</span>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-0.5" style="font-size: 0.7rem;">Maks 25MB</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 py-2 cursor-pointer fw-semibold shadow-xs my-1" style="font-size: 0.8rem;" onclick="event.stopPropagation(); triggerAddMoreCardFiles(${idx})">
                                <i class="fas fa-plus me-1"></i> Telusuri Berkas
                            </button>
                            <div class="text-muted mt-2.5 d-flex align-items-center justify-content-center gap-1.5" style="font-size: 0.73rem;">
                                <i class="fas fa-lightbulb text-warning"></i> <span>Klik tombol di atas untuk menambah berkas</span>
                            </div>
                        </div>
                        <input type="file" id="card_files_input_${idx}" name="files_${idx}[]" multiple class="d-none" onchange="handleCardFileInput(${idx}, this)">
                        <div id="card_files_preview_${idx}" class="d-flex flex-column gap-2 mt-2"></div>
                        <button type="button" id="card_add_more_btn_${idx}" class="btn btn-sm btn-outline-primary rounded-pill w-100 py-2 fw-semibold mt-2" style="display:none;" onclick="triggerAddMoreCardFiles(${idx})">
                            <i class="fas fa-plus me-1.5"></i> Tambah Berkas Lainnya
                        </button>
                    </div>

                    <!-- GDrive Link Card -->
                    <div id="card_section_link_${idx}" style="display: none;">
                        <div class="alert alert-info border-0 p-3 rounded-3 mb-3 d-flex align-items-start gap-2.5 shadow-2xs" style="background: #EFF6FF; border-left: 3.5px solid #3B82F6 !important;">
                            <i class="fas fa-circle-info text-primary mt-1 flex-shrink-0" style="font-size: 0.9rem;"></i>
                            <div style="font-size: 0.75rem; line-height: 1.45; color: #1E40AF;">
                                Pastikan setelan berbagi Google Drive: <strong>"Siapa saja yang memiliki tautan"</strong> (Akses Pelihat/Viewer) agar berkas dapat ditinjau oleh pihak LPM & Auditor.
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2.5">
                            <label class="form-label fw-bold small text-dark mb-0 d-flex align-items-center gap-1.5">
                                <i class="fab fa-google-drive text-primary"></i> Tautan Google Drive <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Tautan</span>
                        </div>
                        <div id="card_gdrive_links_${idx}" class="d-flex flex-column gap-3 mb-3">
                            <div class="card-gdrive-row card p-3.5 bg-white border rounded-4 shadow-2xs">
                                <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
                                    <span class="fw-bold text-dark-blue d-flex align-items-center gap-2 card-gdrive-title" style="font-size: 0.88rem;">
                                        <div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0">
                                            <i class="fab fa-google-drive"></i>
                                        </div>
                                        <span>Tautan Berkas #1</span>
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold" style="font-size: 0.78rem;" onclick="removeCardGdriveLink(this, ${idx})" title="Batalkan / Hapus tautan ini">
                                        <i class="fas fa-trash-can me-1"></i> Hapus
                                    </button>
                                </div>
                                <div class="mt-2.5 mb-2">
                                    <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                        <i class="fas fa-file-lines text-primary"></i> URL Tautan Dokumen (Google Drive): <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-primary px-3"><i class="fas fa-link"></i></span>
                                        <input type="url" class="form-control py-2 gdrive-doc-input" name="docs[${idx}][external_links][]" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
                                    </div>
                                    <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
                                    <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                                        <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code> atau Google Docs/Sheets). <strong>Tautan folder tidak diperbolehkan.</strong>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                        <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan: <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control py-2" name="docs[${idx}][external_link_narasi][]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini..."></textarea>
                                </div>
                                ${initCardLinkPicker}

                                <!-- Per-Link Access Settings -->
                                <div class="row g-2.5 mt-2.5">
                                    <div class="col-md-7">
                                        <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                            <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_link_limit_sw_${idx}_0" name="docs[${idx}][external_link_is_limited][0]" value="1" checked onchange="document.getElementById('card_link_limit_wrap_${idx}_0').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                                                <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_link_limit_sw_${idx}_0" style="font-size: 0.82rem;">
                                                    Batasi Pratinjau
                                                </label>
                                            </div>
                                            <div class="input-group input-group-sm" id="card_link_limit_wrap_${idx}_0" style="width: 100px;">
                                                <input type="number" class="form-control text-center py-1 fw-bold" name="docs[${idx}][external_link_page_limit][0]" min="1" max="50" value="1" style="font-size: 0.78rem;">
                                                <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                                            <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                                <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_link_dl_sw_${idx}_0" name="docs[${idx}][external_link_can_download][0]" value="1" style="width: 2.2em; height: 1.2em;">
                                                <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_link_dl_sw_${idx}_0" style="font-size: 0.82rem;">
                                                    Unduh Publik
                                                </label>
                                            </div>
                                            <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill w-100 py-2.5 fw-semibold mb-2" onclick="addCardGdriveLink(${idx})">
                            <i class="fas fa-plus me-1.5"></i> Tambah Tautan Lain
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    `;
}

function updateCardScope(idx, scope) {
    const prodiWrap = document.getElementById(`cardProdiSelectWrap_${idx}`);
    const prodiSelect = document.getElementById(`card_prodi_id_${idx}`);
    const cardBadge = document.getElementById(`cardUnitBadge_${idx}`);
    const scopeBadge = document.getElementById(`cardScopeBadge_${idx}`);

    if (scope === 'prodi') {
        if (prodiWrap) prodiWrap.style.display = 'block';
        if (prodiSelect) prodiSelect.required = true;
        if (scopeBadge) scopeBadge.textContent = 'Program Studi';
        updateCardProdiBadge(idx, prodiSelect);
    } else {
        if (prodiWrap) prodiWrap.style.display = 'none';
        if (prodiSelect) {
            prodiSelect.required = false;
            prodiSelect.value = '';
        }
        if (scopeBadge) scopeBadge.textContent = 'Tingkat Fakultas';
        if (cardBadge) {
            cardBadge.style.background = '#1e3a8a';
            cardBadge.innerHTML = '<i class="fas fa-landmark me-1"></i> Fakultas';
        }
    }
}

function updateCardProdiBadge(idx, selectElem) {
    const cardBadge = document.getElementById(`cardUnitBadge_${idx}`);
    if (!cardBadge || !selectElem) return;
    const opt = selectElem.options[selectElem.selectedIndex];
    if (opt && opt.value) {
        cardBadge.style.background = '#059669';
        cardBadge.innerHTML = `<i class="fas fa-graduation-cap me-1"></i> ${opt.getAttribute('data-jenjang') || ''} ${opt.getAttribute('data-nama') || ''}`;
    } else {
        cardBadge.style.background = '#059669';
        cardBadge.innerHTML = '<i class="fas fa-graduation-cap me-1"></i> Prodi (Pilih)';
    }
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
}

function handleBatchCardBidangChange(idx, bidangId) {
    const card = document.getElementById(`docCard_${idx}`);
    if (!card) return;
    updateSubStandarPickersInContainer(card, bidangId);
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
    const wrap = document.getElementById(`limit_wrap_${idx}`) || document.getElementById(`cardPageLimitWrap_${idx}`);
    if (wrap) wrap.style.display = checked ? 'flex' : 'none';
}

function toggleCardPageLimit(idx, checked) {
    toggleCardLimit(idx, checked);
}

function toggleCardCollapse(idx, evt) {
    if (evt.target.closest('button[onclick*="removeDocCard"]')) return;
    const body = document.getElementById(`cardBody_${idx}`);
    const btn = document.getElementById(`collapseBtn_${idx}`);
    if (!body || !btn) return;
    const isHidden = body.style.display === 'none';
    body.style.display = isHidden ? 'block' : 'none';
    btn.innerHTML = isHidden ? '<i class="fas fa-chevron-up"></i>' : '<i class="fas fa-chevron-down"></i>';
}

// ==========================================
// BATCH STAGING LOGIC
// ==========================================
let batchStagedFiles = {};

function saveCardStagedState(idx) {
    const files = batchStagedFiles[idx] || [];
    const state = [];
    files.forEach((_, fIdx) => {
        const narasiEl = document.querySelector(`textarea[name="docs[${idx}][file_narasi][${fIdx}]"]`);
        const limitSw = document.getElementById(`card_limit_sw_${idx}_${fIdx}`);
        const limitVal = document.querySelector(`input[name="docs[${idx}][file_page_limit][${fIdx}]"]`);
        const dlSw = document.getElementById(`card_dl_sw_${idx}_${fIdx}`);
        
        const checkedSub = [];
        document.querySelectorAll(`input[name="docs[${idx}][file_sub_bidang][${fIdx}][]"]:checked`).forEach(cb => {
            checkedSub.push(parseInt(cb.value));
        });

        state[fIdx] = {
            narasi: narasiEl ? narasiEl.value : '',
            is_limited: limitSw ? limitSw.checked : true,
            page_limit: limitVal ? limitVal.value : '1',
            can_download: dlSw ? dlSw.checked : false,
            sub_bidang_ids: checkedSub
        };
    });
    return state;
}

function syncCardInputFiles(idx) {
    const input = document.getElementById(`card_files_input_${idx}`);
    if (!input) return;
    const dt = new DataTransfer();
    const files = batchStagedFiles[idx] || [];
    files.forEach(f => dt.items.add(f));
    input.files = dt.files;
}

function triggerAddMoreCardFiles(idx) {
    const tempInput = document.createElement('input');
    tempInput.type = 'file';
    tempInput.multiple = true;
    tempInput.onchange = function() {
        if (tempInput.files && tempInput.files.length > 0) {
            if (!batchStagedFiles[idx]) batchStagedFiles[idx] = [];
            const savedState = saveCardStagedState(idx);
            Array.from(tempInput.files).forEach(f => {
                batchStagedFiles[idx].push(f);
            });
            syncCardInputFiles(idx);
            renderCardStagedFiles(idx, savedState);
        }
    };
    tempInput.click();
}

function handleCardFileInput(idx, input) {
    if (!input.files || input.files.length === 0) return;
    if (!batchStagedFiles[idx]) batchStagedFiles[idx] = [];
    const savedState = saveCardStagedState(idx);
    Array.from(input.files).forEach(f => {
        batchStagedFiles[idx].push(f);
    });
    syncCardInputFiles(idx);
    renderCardStagedFiles(idx, savedState);
}

function removeCardStagedFile(cardIdx, fileIndex) {
    if (!batchStagedFiles[cardIdx]) return;
    const savedState = saveCardStagedState(cardIdx);
    batchStagedFiles[cardIdx].splice(fileIndex, 1);
    savedState.splice(fileIndex, 1);
    syncCardInputFiles(cardIdx);
    renderCardStagedFiles(cardIdx, savedState);
}

function renderCardStagedFiles(idx, savedState = []) {
    const preview = document.getElementById(`card_files_preview_${idx}`);
    const addMoreBtn = document.getElementById(`card_add_more_btn_${idx}`);
    if (!preview) return;
    preview.innerHTML = '';
    const files = batchStagedFiles[idx] || [];
    if (files.length > 0) {
        if (addMoreBtn) addMoreBtn.style.display = 'block';
    } else {
        if (addMoreBtn) addMoreBtn.style.display = 'none';
    }
    const card = document.getElementById(`docCard_${idx}`);
    const cardBidangId = card ? card.querySelector(`select[name="docs[${idx}][bidang_id]"]`)?.value : null;

    files.forEach((file, fIdx) => {
        const st = savedState[fIdx] || {};
        const vMeta = getUploadFileVisualMeta(file.name, file._category);
        const iconClass = vMeta.icon;
        const bgClass = vMeta.bg;

        const selectedSubs = st.sub_bidang_ids || [];
        const pickerHtml = renderSubStandarPicker(`docs[${idx}][file_sub_bidang][${file._file_id || fIdx}][]`, selectedSubs, `card_${idx}_file_${fIdx}`, cardBidangId);
        const isLimited = (st.is_limited !== undefined) ? st.is_limited : true;
        const pageLimit = st.page_limit || 1;
        const canDownload = (st.can_download !== undefined) ? st.can_download : false;
        const narasiVal = (st.narasi !== undefined) ? st.narasi : '';

        const div = document.createElement('div');
        div.className = 'card p-3.5 bg-white border rounded-4 shadow-2xs mb-3';
        div.innerHTML = `
            <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom gap-2">
                <div class="d-flex align-items-center gap-2.5 text-truncate" style="min-width: 0;">
                    <div class="p-2 rounded-3 ${bgClass} flex-shrink-0">
                        <i class="fas ${iconClass} fa-lg"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="text-truncate fw-bold text-dark" style="font-size:0.88rem;">${file.name}</div>
                        <div class="d-flex align-items-center gap-1.5 mt-0.5">
                            <span class="badge ${bgClass} border px-1.5 py-0.5 fw-bold" style="font-size: 0.68rem;">${vMeta.tag}</span>
                            <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">${(file.size / (1024*1024)).toFixed(2)} MB</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold flex-shrink-0" style="font-size: 0.78rem;" onclick="removeCardStagedFile(${idx}, ${fIdx})" title="Batalkan berkas ini">
                    <i class="fas fa-trash-can me-1"></i> Batal
                </button>
            </div>
            
            <div class="mt-2.5 mb-2">
                <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                    <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Berkas: <span class="text-danger">*</span>
                </label>
                <textarea class="form-control py-2" name="docs[${idx}][file_narasi][${fIdx}]" rows="1" placeholder="Keterangan / narasi berkas ini..." required>${narasiVal ? String(narasiVal).replace(/</g, '&lt;').replace(/>/g, '&gt;') : ''}</textarea>
            </div>

            ${pickerHtml}

            <!-- Per-File Access Settings (2-Card Pill System) -->
            <div class="row g-2.5 mt-2.5">
                <div class="col-md-7">
                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_limit_sw_${idx}_${fIdx}" name="docs[${idx}][file_is_limited][${fIdx}]" value="1" ${isLimited ? 'checked' : ''} onchange="document.getElementById('card_limit_wrap_${idx}_${fIdx}').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_limit_sw_${idx}_${fIdx}" style="font-size: 0.82rem;">
                                Batasi Pratinjau
                            </label>
                        </div>
                        <div class="input-group input-group-sm" id="card_limit_wrap_${idx}_${fIdx}" style="width: 100px; ${isLimited ? 'display:inline-flex;' : 'display:none;'}">
                            <input type="number" class="form-control text-center py-1 fw-bold" name="docs[${idx}][file_page_limit][${fIdx}]" min="1" max="50" value="${pageLimit}" style="font-size: 0.78rem;">
                            <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_dl_sw_${idx}_${fIdx}" name="docs[${idx}][file_can_download][${fIdx}]" value="1" ${canDownload ? 'checked' : ''} style="width: 2.2em; height: 1.2em;">
                            <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_dl_sw_${idx}_${fIdx}" style="font-size: 0.82rem;">
                                Unduh Publik
                            </label>
                        </div>
                        <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                    </div>
                </div>
            </div>
        `;
        preview.appendChild(div);
    });
}

function addCardGdriveLink(idx) {
    const container = document.getElementById(`card_gdrive_links_${idx}`);
    if (!container) return;
    const count = container.querySelectorAll('.card-gdrive-row').length + 1;
    const card = document.getElementById(`docCard_${idx}`);
    const cardBidangId = card ? card.querySelector(`select[name="docs[${idx}][bidang_id]"]`)?.value : null;
    const pickerHtml = renderSubStandarPicker(`docs[${idx}][external_link_sub_bidang][${count - 1}][]`, [], `card_${idx}_link_${count}_${Math.random().toString(36).substring(2,6)}`, cardBidangId);

    const div = document.createElement('div');
    div.className = 'card-gdrive-row card p-3.5 bg-white border rounded-4 shadow-2xs mb-3';
    div.innerHTML = `
        <div class="d-flex align-items-center justify-content-between pb-2.5 border-bottom">
            <span class="fw-bold text-dark-blue d-flex align-items-center gap-2 card-gdrive-title" style="font-size: 0.88rem;">
                <div class="p-1.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0">
                    <i class="fab fa-google-drive"></i>
                </div>
                <span>Tautan Berkas #${count}</span>
            </span>
            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-3 rounded-pill fw-semibold" style="font-size: 0.78rem;" onclick="removeCardGdriveLink(this, ${idx})" title="Batalkan / Hapus tautan ini">
                <i class="fas fa-trash-can me-1"></i> Hapus
            </button>
        </div>
        <div class="mt-2.5 mb-2">
            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                <i class="fas fa-file-lines text-primary"></i> URL Tautan Dokumen (Google Drive): <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <span class="input-group-text bg-light text-primary px-3"><i class="fas fa-link"></i></span>
                <input type="url" class="form-control py-2 gdrive-doc-input" name="docs[${idx}][external_links][]" placeholder="https://drive.google.com/file/d/... (Khusus dokumen, bukan folder)" oninput="validateGdriveDocInput(this)" onblur="validateGdriveDocInput(this)">
            </div>
            <div class="gdrive-validation-feedback text-danger small mt-1 fw-semibold" style="display: none; font-size: 0.76rem;"></div>
            <div class="form-text text-muted small mt-1" style="font-size: 0.74rem;">
                <i class="fas fa-circle-info text-primary me-1"></i> Khusus tautan <strong>dokumen / file langsung</strong> (contoh: <code>drive.google.com/file/d/...</code>). <strong>Tautan folder tidak diperbolehkan.</strong>
            </div>
        </div>
        <div class="mb-2">
            <label class="form-label fw-bold text-dark mb-1 d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                <i class="fas fa-align-left text-primary"></i> Narasi / Keterangan Tautan: <span class="text-danger">*</span>
            </label>
            <textarea class="form-control py-2" name="docs[${idx}][external_link_narasi][]" rows="1" placeholder="Keterangan / Narasi tautan dokumen ini..."></textarea>
        </div>
        ${pickerHtml}

        <!-- Per-Link Access Settings -->
        <div class="row g-2.5 mt-2.5">
            <div class="col-md-7">
                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_link_limit_sw_${idx}_${count}" name="docs[${idx}][external_link_is_limited][${count - 1}]" value="1" checked onchange="document.getElementById('card_link_limit_wrap_${idx}_${count}').style.display = this.checked ? 'inline-flex' : 'none'" style="width: 2.2em; height: 1.2em;">
                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_link_limit_sw_${idx}_${count}" style="font-size: 0.82rem;">
                            Batasi Pratinjau
                        </label>
                    </div>
                    <div class="input-group input-group-sm" id="card_link_limit_wrap_${idx}_${count}" style="width: 100px;">
                        <input type="number" class="form-control text-center py-1 fw-bold" name="docs[${idx}][external_link_page_limit][${count - 1}]" min="1" max="50" value="1" style="font-size: 0.78rem;">
                        <span class="input-group-text px-1.5 text-muted small">Hlm</span>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="access-setting-pill d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light-subtle h-100">
                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="card_link_dl_sw_${idx}_${count}" name="docs[${idx}][external_link_can_download][${count - 1}]" value="1" style="width: 2.2em; height: 1.2em;">
                        <label class="form-check-label text-dark fw-bold small mb-0 cursor-pointer" for="card_link_dl_sw_${idx}_${count}" style="font-size: 0.82rem;">
                            Unduh Publik
                        </label>
                    </div>
                    <span class="badge bg-light text-muted border small d-none d-sm-inline">Publik</span>
                </div>
            </div>
        </div>
    `;
    container.appendChild(div);
}

function removeCardGdriveLink(btn, idx) {
    const container = document.getElementById(`card_gdrive_links_${idx}`);
    if (!container) return;
    const row = btn.closest('.card-gdrive-row');
    if (row) {
        if (container.querySelectorAll('.card-gdrive-row').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input, textarea').forEach(inp => inp.value = '');
        }
    }
}
const addCardGdriveRow = addCardGdriveLink;

function addNewDocCard() {
    try {
        const cards = document.querySelectorAll('.doc-batch-card');
        if (cards.length >= 10) {
            alert('Maksimal 10 dokumen sekaligus.');
            return;
        }
        const container = document.getElementById('batchCardsContainer');
        if (!container) return;
        const currentIdx = cardCounter;
        const template = createDocCardTemplate(currentIdx);
        container.insertAdjacentHTML('beforeend', template);

        // Periksa status akses unggah untuk kartu ini
        const initDateInput = document.getElementById(`doc_tanggal_${currentIdx}`);
        const initTaInput = document.getElementById(`doc_ta_${currentIdx}`);
        if (initTaInput && initTaInput.value) {
            checkCardUploadAccess(currentIdx, initTaInput.value, initDateInput ? initDateInput.value : '');
        }

        cardCounter++;
        updateTotalCardCounter();
    } catch (err) {
        console.error('Error saat merender kartu formulir dokumen GPM:', err);
    }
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
}

// Bantuan Terapkan Scope Kartu #1 ke Semua Kartu
function applyScopeToAllCards() {
    const firstCard = document.querySelector('.doc-batch-card');
    if (!firstCard) return;
    const firstIdx = firstCard.getAttribute('data-card-idx');
    const scopeRadio = firstCard.querySelector(`input[name="docs[${firstIdx}][target_scope]"]:checked`);
    if (!scopeRadio) return;
    const scopeVal = scopeRadio.value;
    const prodiVal = firstCard.querySelector(`select[name="docs[${firstIdx}][prodi_id]"]`)?.value || '';

    const allCards = document.querySelectorAll('.doc-batch-card');
    allCards.forEach(c => {
        const cIdx = c.getAttribute('data-card-idx');
        if (cIdx === firstIdx) return;
        const targetRadio = c.querySelector(`input[name="docs[${cIdx}][target_scope]"][value="${scopeVal}"]`);
        if (targetRadio) {
            targetRadio.checked = true;
            updateCardScope(cIdx, scopeVal);
            if (scopeVal === 'prodi' && prodiVal) {
                const prodiSelect = c.querySelector(`select[name="docs[${cIdx}][prodi_id]"]`);
                if (prodiSelect) {
                    prodiSelect.value = prodiVal;
                    updateCardProdiBadge(cIdx, prodiSelect);
                }
            }
        }
    });

    alert(`Unit mutu berhasil diterapkan ke ${allCards.length - 1} kartu lainnya.`);
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    if (!IS_EDIT_MODE) {
        addNewDocCard(); // Initialize card #1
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
                    const savedState = saveSingleStagedState();
                    Array.from(e.dataTransfer.files).forEach(f => {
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

            // 2. Validasi Tanggal / Tahun Akademik (jika terbitkan)
            const tanggalInp = card.querySelector(`input[name="docs[${idx}][tanggal_dokumen]"]`) || card.querySelector('#doc_tanggal_' + idx);
            const taInp = card.querySelector(`input[name="docs[${idx}][tahun_akademik]"]`) || card.querySelector('#doc_ta_' + idx);
            if (isPublish && (!tanggalInp || !tanggalInp.value) && (!taInp || !taInp.value.trim())) {
                openCardIfCollapsed(card);
                showFormValidationError(`Tanggal dokumen atau tahun akademik pada Dokumen #${docNum} wajib diisi.`, tanggalInp || taInp);
                return false;
            }

            // 3. Validasi Siklus PPEPP (jika terbitkan)
            if (isPublish) {
                const siklusChecked = card.querySelector(`input[name="docs[${idx}][siklus]"]:checked`);
                if (!siklusChecked) {
                    openCardIfCollapsed(card);
                    const cycleBox = card.querySelector('.ppepp-cycle-selector-grid') || card;
                    showFormValidationError(`Kategori Siklus PPEPP pada Dokumen #${docNum} (${docTitle}) wajib dipilih.`, cycleBox);
                    return false;
                }
            }

            // 4. Validasi Bidang Standar Mutu (jika terbitkan)
            if (isPublish) {
                const bidangSel = card.querySelector(`select[name="docs[${idx}][bidang_id]"]`);
                if (!bidangSel || !bidangSel.value) {
                    openCardIfCollapsed(card);
                    showFormValidationError(`Bidang Standar Mutu pada Dokumen #${docNum} (${docTitle}) wajib dipilih.`, bidangSel);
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

            // 6. Validasi Nama Berkas & Narasi Berkas File
            for (let f = 0; f < stagedFiles.length; f++) {
                const file = stagedFiles[f];
                const fileRow = document.getElementById(`file_row_${idx}_${file._file_id}`);
                const nameEl = fileRow ? fileRow.querySelector('input.file-custom-name-inp') : null;
                const narasiEl = fileRow ? fileRow.querySelector('textarea.file-narasi-inp') : null;

                const fileName = nameEl ? nameEl.value.trim() : (file._custom_name || file.name);
                if (!fileName) {
                    openCardIfCollapsed(card);
                    showFormValidationError(`Nama berkas untuk file '${file.name}' pada Dokumen #${docNum} wajib diisi.`, nameEl);
                    return false;
                }

                const fileNarasi = narasiEl ? narasiEl.value.trim() : (file._narasi ? file._narasi.trim() : '');
                if (isPublish && !fileNarasi) {
                    openCardIfCollapsed(card);
                    showFormValidationError(`Narasi untuk berkas '${fileName}' pada Dokumen #${docNum} wajib diisi sebelum diajukan ke GPM.`, narasiEl);
                    return false;
                }
            }

            // 7. Validasi Tautan Google Drive & Narasinya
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
                    const linkNarasi = narasiEl ? narasiEl.value.trim() : '';
                    if (isPublish && !linkNarasi) {
                        openCardIfCollapsed(card);
                        showFormValidationError(`Narasi untuk tautan Google Drive pada Dokumen #${docNum} wajib diisi sebelum diajukan ke GPM.`, narasiEl);
                        return false;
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

        // 2. Siklus PPEPP
        if (isPublish) {
            const siklusChecked = singleForm.querySelector('input[name="siklus"]:checked');
            if (!siklusChecked) {
                const cycleGrid = singleForm.querySelector('.ppepp-cycle-selector-grid') || singleForm;
                showFormValidationError('Silakan pilih Kategori Siklus PPEPP (Penetapan, Pelaksanaan, Evaluasi, Pengendalian, atau Peningkatan).', cycleGrid);
                return false;
            }
        }

        // 3. Bidang Standar Mutu
        if (isPublish) {
            const bidangSel = singleForm.querySelector('#bidang_id') || singleForm.querySelector('select[name="bidang_id"]');
            if (!bidangSel || !bidangSel.value) {
                showFormValidationError('Bidang standar mutu wajib dipilih.', bidangSel);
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

        // 5. Narasi Berkas Baru
        if (isPublish) {
            const newFileRows = singleForm.querySelectorAll('[id^="new_file_item_"]');
            for (let i = 0; i < newFileRows.length; i++) {
                const row = newFileRows[i];
                const nameEl = row.querySelector('input[name*="new_file_custom_name"]') || row.querySelector('.fw-bold');
                const narasiEl = row.querySelector('textarea[name*="new_file_narasi"]');
                const fileName = nameEl ? (nameEl.value || nameEl.textContent).trim() : 'Berkas';

                if (narasiEl && !narasiEl.value.trim()) {
                    showFormValidationError(`Narasi untuk berkas '${fileName}' wajib diisi sebelum diajukan ke GPM.`, narasiEl);
                    return false;
                }
            }

            const existingNarasiInputs = singleForm.querySelectorAll('textarea[name^="existing_file_narasi["]');
            for (let i = 0; i < existingNarasiInputs.length; i++) {
                const narasiEl = existingNarasiInputs[i];
                if (!narasiEl.value.trim()) {
                    showFormValidationError('Narasi untuk berkas yang telah dilampirkan wajib diisi sebelum diajukan ke GPM.', narasiEl);
                    return false;
                }
            }
        }

        // 6. Validasi Tautan GDrive dan Narasinya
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
                if (isPublish && narasiInp && !narasiInp.value.trim()) {
                    showFormValidationError('Narasi untuk tautan Google Drive wajib diisi sebelum diajukan ke GPM.', narasiInp);
                    return false;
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

            const submitBtn = e.submitter || document.activeElement || document.getElementById('btnSubmitPublishBatch');
            const actionSubmit = (submitBtn && submitBtn.value) ? submitBtn.value : 'publish';

            // VALIDASI CLIENT-SIDE: Mencegah refresh halaman jika ada kolom wajib belum lengkap
            if (!validateBatchDocumentForm(batchForm, actionSubmit)) {
                e.preventDefault();
                return false;
            }

            batchForm.querySelectorAll('.input-tahun-akademik, input[name*="tahun_akademik"]').forEach(inp => {
                if (typeof window.autoPairTahunAkademik === 'function') {
                    window.autoPairTahunAkademik(inp, { type: 'blur' });
                }
            });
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
                // HANYA LINK: gunakan application/x-www-form-urlencoded untuk mencegah blokir 403 OpenResty
                batchForm.removeAttribute('enctype');
                batchForm.enctype = 'application/x-www-form-urlencoded';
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
                for (const [idx, files] of Object.entries(batchStagedFiles)) {
                    if (!Array.isArray(files)) continue;
                    for (let fIdx = 0; fIdx < files.length; fIdx++) {
                        const file = files[fIdx];
                        const base64Data = await readFileAsBase64(file);

                        const inpName = document.createElement('input');
                        inpName.type = 'hidden';
                        inpName.className = 'input-file-base64';
                        inpName.name = `docs[${idx}][files_base64][${fIdx}][name]`;
                        inpName.value = file.name;
                        batchForm.appendChild(inpName);

                        const inpData = document.createElement('input');
                        inpData.type = 'hidden';
                        inpData.className = 'input-file-base64';
                        inpData.name = `docs[${idx}][files_base64][${fIdx}][data]`;
                        inpData.value = base64Data;
                        batchForm.appendChild(inpData);
                    }
                }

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

    const singleEditForm = document.getElementById('documentUploadForm') || document.getElementById('editDocForm') || document.querySelector('form[action*="/update/"]');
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
                for (let idx = 0; idx < singleFiles.length; idx++) {
                    const file = singleFiles[idx];
                    const base64Data = await readFileAsBase64(file);

                    const inpName = document.createElement('input');
                    inpName.type = 'hidden';
                    inpName.className = 'input-single-file-base64';
                    inpName.name = `new_files_base64[${idx}][name]`;
                    inpName.value = file.name;
                    singleEditForm.appendChild(inpName);

                    const inpData = document.createElement('input');
                    inpData.type = 'hidden';
                    inpData.className = 'input-single-file-base64';
                    inpData.name = `new_files_base64[${idx}][data]`;
                    inpData.value = base64Data;
                    singleEditForm.appendChild(inpData);
                }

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
 * Handle perubahan tanggal pada Single Edit Form (GPM)
 */
function handleSingleDateChange(dateVal) {
    if (!dateVal) return;
    const computedTa = (typeof window.calculateTahunAkademikFromDate === 'function') 
        ? window.calculateTahunAkademikFromDate(dateVal) 
        : '';
    const taInput = document.getElementById('tahun_akademik');
    if (taInput && computedTa) {
        taInput.value = computedTa;
        checkSingleUploadAccess(computedTa, dateVal);
    }
}

/**
 * Handle perubahan tanggal pada Kartu Batch Form (GPM)
 */
function handleCardDateChange(cardIdx, dateVal) {
    if (!dateVal) return;
    const computedTa = (typeof window.calculateTahunAkademikFromDate === 'function') 
        ? window.calculateTahunAkademikFromDate(dateVal) 
        : '';
    const taInput = document.getElementById(`doc_ta_${cardIdx}`);
    if (taInput && computedTa) {
        taInput.value = computedTa;
        checkCardUploadAccess(cardIdx, computedTa, dateVal);
    }
}

/**
 * Cek status akses upload single form ke API (GPM)
 */
function checkSingleUploadAccess(ta, dateVal) {
    const alertBox = document.getElementById('singleAccessAlert');
    const submitBtn = document.getElementById('btnSubmitPublishSingle');
    if (!alertBox) return;

    const scopeProdi = document.getElementById('scope_prodi');
    const isProdi = scopeProdi && scopeProdi.checked;
    const prodiSelect = document.getElementById('single_prodi_id');
    const level = isProdi ? 'prodi' : 'fakultas';
    const prodiId = (isProdi && prodiSelect) ? (prodiSelect.value || 0) : 0;
    const fakultasId = <?= (int)($fakultas['id'] ?? 0) ?>;

    let url = `<?= base_url('api/check-upload-access') ?>?tahun_akademik=${encodeURIComponent(ta)}&date=${encodeURIComponent(dateVal || '')}&level=${encodeURIComponent(level)}`;
    if (level === 'prodi') {
        url += `&prodi_id=${encodeURIComponent(prodiId)}`;
    } else {
        url += `&fakultas_id=${encodeURIComponent(fakultasId)}`;
    }

    fetch(url)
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
                                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="font-size:0.78rem;" onclick="openRequestAccessModal('${escapeHtml(ta)}', '${escapeHtml(level)}', '${escapeHtml(prodiId)}')">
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
 * Cek status akses upload per-kartu batch form ke API (GPM)
 */
function checkCardUploadAccess(cardIdx, ta, dateVal) {
    const alertBox = document.getElementById(`card_access_alert_${cardIdx}`);
    if (!alertBox) return;

    const card = document.getElementById(`docCard_${cardIdx}`);
    let level = 'fakultas';
    let prodiId = 0;
    if (card) {
        const prodiRadio = card.querySelector(`input[name="docs[${cardIdx}][target_scope]"][value="prodi"]`);
        if (prodiRadio && prodiRadio.checked) {
            level = 'prodi';
            const sel = card.querySelector(`select[name="docs[${cardIdx}][prodi_id]"]`);
            if (sel) prodiId = sel.value || 0;
        }
    }
    const fakultasId = <?= (int)($fakultas['id'] ?? 0) ?>;

    let url = `<?= base_url('api/check-upload-access') ?>?tahun_akademik=${encodeURIComponent(ta)}&date=${encodeURIComponent(dateVal || '')}&level=${encodeURIComponent(level)}`;
    if (level === 'prodi') {
        url += `&prodi_id=${encodeURIComponent(prodiId)}`;
    } else {
        url += `&fakultas_id=${encodeURIComponent(fakultasId)}`;
    }

    fetch(url)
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
                                        <button type="button" class="btn btn-xs btn-danger rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size:0.74rem;" onclick="openRequestAccessModal('${escapeHtml(ta)}', '${escapeHtml(level)}', '${escapeHtml(prodiId)}')">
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
 * Buka Modal Permohonan Akses ke LPM (GPM)
 */
function openRequestAccessModal(ta, level = 'fakultas', prodiId = '') {
    const modalEl = document.getElementById('modalRequestUploadAccess');
    if (!modalEl) return;
    const inpTa = document.getElementById('req_tahun_akademik');
    const inpLevel = document.getElementById('req_level');
    const inpProdi = document.getElementById('req_prodi_id');
    const inpAlasan = document.getElementById('req_alasan');
    const feedback = document.getElementById('reqAccessFeedback');
    if (inpTa) inpTa.value = ta || '';
    if (inpLevel) inpLevel.value = level || 'fakultas';
    if (inpProdi) inpProdi.value = prodiId || '';
    if (inpAlasan) inpAlasan.value = '';
    if (feedback) {
        feedback.className = 'd-none';
        feedback.innerHTML = '';
    }
    const bsModal = new bootstrap.Modal(modalEl);
    bsModal.show();
}

/**
 * Submit Form Permohonan Akses ke LPM via AJAX (GPM)
 */
function submitRequestUploadAccess(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitReqAccess');
    const inpTa = document.getElementById('req_tahun_akademik');
    const inpLevel = document.getElementById('req_level');
    const inpProdi = document.getElementById('req_prodi_id');
    const inpAlasan = document.getElementById('req_alasan');
    const feedback = document.getElementById('reqAccessFeedback');

    const ta = inpTa ? inpTa.value.trim() : '';
    const level = inpLevel ? inpLevel.value.trim() : 'fakultas';
    const prodiId = inpProdi ? inpProdi.value.trim() : '';
    const alasan = inpAlasan ? inpAlasan.value.trim() : '';

    if (!ta || !alasan) {
        alert('Tahun akademik dan alasan permohonan wajib diisi.');
        return;
    }

    const origBtnHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1.5"></i> Mengirim...';

    fetch('<?= base_url('gpm/request-upload-access') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            tahun_akademik: ta,
            level: level,
            prodi_id: prodiId,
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

<!-- Modal Pengajuan Izin Buka Akses ke LPM (GPM) -->
<div class="modal fade" id="modalRequestUploadAccess" tabindex="-1" aria-labelledby="modalRequestUploadAccessLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-primary bg-opacity-10 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary text-white rounded-circle p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-key"></i>
                    </span>
                    <h5 class="modal-title fw-bold text-dark-blue mb-0" id="modalRequestUploadAccessLabel" style="font-size: 1.05rem;">
                        Permohonan Izin Buka Akses Unggah (GPM)
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formRequestUploadAccess" onsubmit="submitRequestUploadAccess(event)">
                <input type="hidden" id="req_level" name="level" value="fakultas">
                <input type="hidden" id="req_prodi_id" name="prodi_id" value="">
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
                                  placeholder="Contoh: Pemenuhan dokumen mutu AMI susulan atau kelengkapan akreditasi..." required></textarea>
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
