<?php
/**
 * Admin Prodi: Ruang Kerja Perbaikan Dokumen Mutu (Inbox Revisi dari LPM)
 * SPMI PPEPP UNIKA Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/admin_header.php';

$perluDocs = $perluDocs ?? [];
$sudahDocs = $sudahDocs ?? [];
$documents = $documents ?? [];
$perluCount = count($perluDocs);
$sudahCount = count($sudahDocs);
$totalDocs = count($documents);
?>

<div class="container-fluid p-0 admin-container">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1.5">
                <span class="badge rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; font-size: 0.76rem;">
                    <i class="fas fa-wrench"></i> Ruang Kerja Perbaikan
                </span>
                <span class="text-muted small">&bull;</span>
                <span class="text-secondary small fw-medium d-inline-flex align-items-center gap-1">
                    <i class="fas fa-building-columns text-muted"></i> <?= htmlspecialchars($prodi['nama_fakultas'] ?? '') ?>
                </span>
            </div>
            <h3 class="fw-bold text-dark-blue mb-1" style="letter-spacing: -0.3px;">Perbaikan Dokumen Mutu</h3>
            <p class="text-muted small mb-0" style="line-height: 1.5;">
                Kelola dan tindak lanjuti dokumen mutu <strong><?= htmlspecialchars($prodi['nama_prodi']) ?></strong> yang memperoleh catatan arahan evaluasi dari Gugus Penjaminan Mutu (GPM) Fakultas.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('prodi/dokumen') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3.5 py-2 shadow-2xs fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                <i class="fas fa-folder-open"></i> Seluruh Dokumen PPEPP
            </a>
            <a href="<?= base_url('prodi/draft') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3.5 py-2 shadow-2xs fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                <i class="fas fa-file-pen"></i> Draf Dokumen
            </a>
        </div>
    </div>

    <!-- Metric KPI Cards (SaaS Proportional Height & Breathing Room) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="saas-stat-card" style="border-top: 4px solid #DC2626 !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="saas-stat-label text-danger">Perlu Tindakan Segera</span>
                    <div class="saas-stat-icon-wrap" style="background: #FEE2E2; color: #DC2626;">
                        <i class="fas fa-triangle-exclamation <?= $perluCount > 0 ? 'fa-beat-fade' : '' ?>"></i>
                    </div>
                </div>
                <div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="saas-stat-number text-danger"><?= $perluCount ?></span>
                        <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-0.5" style="font-size: 0.72rem;">Wajib Revisi</span>
                    </div>
                    <div class="saas-stat-help">Wajib diperbaiki sesuai arahan review GPM Fakultas</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="saas-stat-card" style="border-top: 4px solid #2563EB !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="saas-stat-label text-primary">Menunggu Review Hasil Perbaikan (GPM)</span>
                    <div class="saas-stat-icon-wrap" style="background: #EFF6FF; color: #2563EB;">
                        <i class="fas fa-clock-rotate-left"></i>
                    </div>
                </div>
                <div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="saas-stat-number text-primary"><?= $sudahCount ?></span>
                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-0.5" style="font-size: 0.72rem;">Dalam Antrean</span>
                    </div>
                    <div class="saas-stat-help">Sudah diperbaiki & sedang dalam antrean verifikasi</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="saas-stat-card" style="border-top: 4px solid #7C3AED !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="saas-stat-label" style="color: #7C3AED;">Total Siklus Revisi</span>
                    <div class="saas-stat-icon-wrap" style="background: #FAF5FF; color: #7C3AED;">
                        <i class="fas fa-code-compare"></i>
                    </div>
                </div>
                <div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="saas-stat-number" style="color: #7C3AED;"><?= $totalDocs ?></span>
                        <span class="badge rounded-pill bg-light text-secondary border px-2.5 py-0.5" style="font-size: 0.72rem;">Total Rekam</span>
                    </div>
                    <div class="saas-stat-help">Dokumen yang pernah atau sedang dalam siklus revisi</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Navigation Bar -->
    <div class="card shadow-sm rounded-4 p-3.5 mb-4 bg-white" style="border: 1px solid #E2E8F0 !important;">
        <div class="d-flex flex-column gap-3">
            <!-- Baris 1: Status Tabs Navigation -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2.5 border-bottom" style="border-color: #F1F5F9 !important;">
                <div class="nav nav-pills d-flex flex-wrap align-items-center gap-2" id="perbaikanTabs" role="tablist">
                    <button class="nav-link rounded-pill fw-semibold d-inline-flex align-items-center gap-2 px-3.5 py-2" id="tab-all-btn" data-bs-toggle="pill" data-bs-target="#tab-all" type="button" role="tab" style="font-size: 0.84rem;">
                        <i class="fas fa-layer-group text-secondary"></i>
                        <span>Semua (<?= $totalDocs ?>)</span>
                    </button>
                    <button class="nav-link rounded-pill active fw-semibold d-inline-flex align-items-center gap-2 px-3.5 py-2" id="tab-perlu-btn" data-bs-toggle="pill" data-bs-target="#tab-perlu" type="button" role="tab" style="font-size: 0.84rem;">
                        <i class="fas fa-circle-exclamation text-danger"></i>
                        <span>Perlu Tindakan</span>
                        <span class="badge rounded-pill bg-danger text-white px-2 py-0.5" style="font-size: 0.7rem;"><?= $perluCount ?></span>
                    </button>
                    <button class="nav-link rounded-pill fw-semibold d-inline-flex align-items-center gap-2 px-3.5 py-2" id="tab-sudah-btn" data-bs-toggle="pill" data-bs-target="#tab-sudah" type="button" role="tab" style="font-size: 0.84rem;">
                        <i class="fas fa-clock-rotate-left text-primary"></i>
                        <span>Menunggu Review GPM</span>
                        <span class="badge rounded-pill bg-primary text-white px-2 py-0.5" style="font-size: 0.7rem;"><?= $sudahCount ?></span>
                    </button>
                </div>
            </div>

            <!-- Controls Toolbar: Pencarian & Pengaturan Data (Baris 1) & Filter Tahun (Baris 2) -->
            <!-- Baris 1: Pencarian & Pilihan Jumlah Tampilan -->
            <div class="row g-2.5 mb-2.5 align-items-center">
                <div class="col">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted border-end-0 px-3" style="border-color: #CBD5E1;"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control border-start-0 ps-1" id="searchPerbaikanInput" placeholder="Cari nama dokumen / nomor SK..." oninput="filterPerbaikanList()" style="border-color: #CBD5E1;">
                    </div>
                </div>
                <div class="col-auto d-flex align-items-center gap-1.5">
                    <label for="perPagePerbaikanProdi" class="small text-muted text-nowrap mb-0 d-none d-sm-inline" style="font-size: 0.78rem;">Tampilkan:</label>
                    <select id="perPagePerbaikanProdi" class="form-select form-select-sm form-select-perpage shadow-none" style="min-width: 95px; width: auto; font-size: 0.8rem; border-color: #CBD5E1;">
                        <option value="10" selected>10 data</option>
                        <option value="25">25 data</option>
                        <option value="50">50 data</option>
                        <option value="100">100 data</option>
                        <option value="all">Semua</option>
                    </select>
                </div>
            </div>

            <!-- Baris 2: Filter Tahun Akademik -->
            <div class="row g-2.5 align-items-center">
                <div class="col-md-5 col-sm-8">
                    <select id="filterTahunPerbaikanProdi" class="form-select form-select-sm shadow-none w-100" style="font-size: 0.82rem; border-color: #CBD5E1;" onchange="filterPerbaikanList()">
                        <option value="">-- Semua Tahun Akademik --</option>
                        <?php foreach (get_distinct_tahun_akademik() as $ta): ?>
                            <option value="<?= htmlspecialchars($ta) ?>">Tahun Akademik <?= htmlspecialchars($ta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Contents -->
    <div class="tab-content" id="perbaikanTabsContent">
        <!-- TAB 1: PERLU TINDAKAN SEGERA -->
        <div class="tab-pane fade show active" id="tab-perlu" role="tabpanel">
            <?php if (empty($perluDocs)): ?>
                <div class="card shadow-sm rounded-4 p-5 text-center bg-white" style="border: 1px solid #E2E8F0 !important;">
                    <div class="py-4">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
                            <i class="fas fa-circle-check"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Luar Biasa! Tidak Ada Dokumen yang Perlu Revisi</h5>
                        <p class="text-muted small mx-auto mb-4" style="max-width: 480px;">
                            Seluruh dokumen mutu program studi Anda telah sesuai dengan standar atau sedang dalam antrean verifikasi tim LPM.
                        </p>
                        <a href="<?= base_url('prodi/dokumen') ?>" class="btn btn-primary btn-sm rounded-pill px-4 py-2 bg-scu-blue border-0 shadow-xs fw-semibold">
                            <i class="fas fa-folder-open me-1.5"></i> Buka Daftar Dokumen PPEPP
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="modern-table-card mb-4">
                    <div class="p-3.5 px-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="badge rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="background: #DC2626; color: #FFFFFF; font-size: 0.8rem;">
                                <i class="fas fa-wrench"></i> <strong><?= $perluCount ?> Dokumen Wajib Direvisi</strong>
                            </span>
                            <span class="text-muted small">Terdapat catatan arahan perbaikan dari GPM Fakultas yang harus disesuaikan</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-modern-perbaikan">
                            <thead>
                                <tr>
                                    <th class="ps-4 text-center" style="width: 50px;">No</th>
                                    <th style="min-width: 280px; width: 32%;">Nama Dokumen Mutu</th>
                                    <th class="text-center" style="width: 130px;">Siklus PPEPP</th>
                                    <th style="min-width: 170px; width: 18%;">Bidang</th>
                                    <th style="min-width: 180px; width: 18%;">Pengevaluasi</th>
                                    <th class="text-center" style="width: 140px;">Catatan Evaluasi</th>
                                    <th class="text-center" style="width: 130px;">Lampiran</th>
                                    <th class="pe-4 text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($perluDocs as $idx => $pDoc): 
                                    $filesCount = count($pDoc['files'] ?? []);
                                    $hasLink = !empty($pDoc['external_link']);
                                    $hasLegacy = !empty($pDoc['file_path']);
                                    $isGpmRev = (($pDoc['status_review'] ?? '') === 'revisi_gpm') || !empty($pDoc['gpm_catatan']) || !empty($pDoc['gpm_reviewed_at']);
                                    if ($isGpmRev) {
                                        $revLabel = 'Gugus Penjaminan Mutu (GPM) Fakultas';
                                        $revDate = !empty($pDoc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($pDoc['gpm_reviewed_at'])) . ' WIB' : (!empty($pDoc['reviewed_at']) ? date('d M Y, H:i', strtotime($pDoc['reviewed_at'])) . ' WIB' : '-');
                                        $noteExcerpt = trim($pDoc['gpm_catatan'] ?: ($pDoc['catatan_review'] ?? 'Silakan sesuaikan isi dan lampiran dokumen mutu sesuai standar penjaminan mutu.'));
                                    } else {
                                        $revLabel = 'Pusat Penjaminan Mutu LPM';
                                        $revDate = !empty($pDoc['lpm_reviewed_at']) ? date('d M Y, H:i', strtotime($pDoc['lpm_reviewed_at'])) . ' WIB' : (!empty($pDoc['reviewed_at']) ? date('d M Y, H:i', strtotime($pDoc['reviewed_at'])) . ' WIB' : (!empty($pDoc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($pDoc['gpm_reviewed_at'])) . ' WIB' : '-'));
                                        $noteExcerpt = trim($pDoc['catatan_review'] ?: ($pDoc['lpm_catatan'] ?: ($pDoc['gpm_catatan'] ?? 'Silakan sesuaikan isi dan lampiran dokumen mutu sesuai standar penjaminan mutu.')));
                                    }
                                ?>
                                    <tr class="perbaikan-table-row" data-tahun="<?= htmlspecialchars($pDoc['tahun_akademik'] ?? '') ?>" data-search="<?= strtolower(htmlspecialchars($pDoc['nama_dokumen'] . ' ' . ($pDoc['nomor_dokumen'] ?? '') . ' ' . ($pDoc['nama_bidang'] ?? '') . ' ' . ($pDoc['reviewer_name'] ?? ''))) ?>">
                                        <td class="ps-4 text-center text-muted small fw-semibold" style="border-end: 1px solid #F1F5F9;"><?= $idx + 1 ?></td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="fw-bold text-dark-blue mb-1" style="font-size: 0.92rem; line-height: 1.4;">
                                                <a href="<?= base_url('prodi/dokumen/edit/' . $pDoc['id']) ?>" class="text-decoration-none text-dark-blue hover-primary">
                                                    <?= htmlspecialchars($pDoc['nama_dokumen']) ?>
                                                </a>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted" style="font-size: 0.74rem;">
                                                <?php if (!empty($pDoc['nomor_dokumen'])): ?>
                                                    <span class="d-inline-flex align-items-center gap-0.5"><i class="fas fa-hashtag text-secondary opacity-75"></i><?= htmlspecialchars($pDoc['nomor_dokumen']) ?></span>
                                                    <span>&bull;</span>
                                                <?php endif; ?>
                                                <span>TA: <?= htmlspecialchars($pDoc['tahun_akademik']) ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?= siklus_badge($pDoc['siklus']) ?>
                                        </td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="small fw-semibold text-secondary" style="line-height: 1.35;">
                                                <?= htmlspecialchars($pDoc['nama_bidang'] ?? '-') ?>
                                            </div>
                                            <?php if (!empty($pDoc['nama_sub_bidang'])): ?>
                                                <div class="text-muted small mt-0.5" style="font-size: 0.72rem;">
                                                    <?= htmlspecialchars($pDoc['nama_sub_bidang']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-3" style="border-end: 1px solid #F1F5F9;">
                                            <div class="small fw-bold text-dark-blue d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                                <i class="fas <?= $isGpmRev ? 'fa-shield-halved text-purple' : 'fa-building-columns text-primary' ?>"></i>
                                                <span><?= htmlspecialchars($revLabel) ?></span>
                                            </div>
                                            <div class="text-muted small mt-1" style="font-size: 0.71rem;">
                                                <i class="far fa-clock text-secondary me-1"></i><?= $revDate ?>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs"
                                                    style="font-size: 0.78rem;"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalCatatanEvaluator"
                                                    data-nama="<?= htmlspecialchars($pDoc['nama_dokumen']) ?>"
                                                    data-reviewer="<?= htmlspecialchars($revLabel) ?>"
                                                    data-tanggal="<?= $revDate ?>"
                                                    data-catatan="<?= htmlspecialchars($noteExcerpt) ?>"
                                                    data-siklus="<?= htmlspecialchars($pDoc['siklus'] ?? '') ?>"
                                                    data-status="<?= htmlspecialchars($pDoc['status_review']) ?>"
                                                    data-is-gpm="<?= $isGpmRev ? '1' : '0' ?>"
                                                    data-edit-url="<?= base_url('prodi/dokumen/edit/' . $pDoc['id']) ?>">
                                                <i class="fas fa-comment-dots text-danger"></i>
                                                <span>Lihat Catatan <?= $isGpmRev ? 'GPM' : 'LPM' ?></span>
                                            </button>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?php if ($filesCount > 0): 
                                                $pf0 = $pDoc['files'][0];
                                                $pf0Meta = get_portal_file_meta($pf0['file_path'] ?? '', $pf0['file_extension'] ?? '', $pf0['file_category'] ?? '');
                                            ?>
                                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 small d-inline-flex align-items-center gap-1 shadow-2xs"
                                                        data-bs-toggle="modal" data-bs-target="#pdfPreviewModal"
                                                        data-doc-title="<?= htmlspecialchars($pDoc['nama_dokumen']) ?>"
                                                        data-pdf-url="<?= base_url($pf0['file_path']) ?>"
                                                        data-file-type="<?= htmlspecialchars($pf0Meta['type']) ?>"
                                                        data-file-ext="<?= htmlspecialchars($pf0Meta['ext']) ?>"
                                                        data-download-url="<?= base_url($pf0['file_path']) ?>"
                                                        data-can-download="1" style="font-size: 0.72rem;">
                                                    <i class="<?= $pf0Meta['icon'] ?> <?= $pf0Meta['color_class'] ?>"></i>
                                                    <span><?= $filesCount > 1 ? ($filesCount . ' Berkas') : htmlspecialchars($pf0Meta['tag']) ?></span>
                                                </button>
                                            <?php elseif ($hasLink): 
                                                $pLinksParsed = parse_external_links($pDoc['external_link'] ?? '');
                                                $pLinkUrl = !empty($pLinksParsed) ? $pLinksParsed[0]['url'] : '#';
                                            ?>
                                                <a href="<?= htmlspecialchars($pLinkUrl) ?>" target="_blank" rel="noopener noreferrer" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill text-decoration-none" style="font-size: 0.72rem;">
                                                    <i class="fab fa-google-drive me-1"></i> <?= count($pLinksParsed) > 1 ? (count($pLinksParsed) . ' GDrive') : 'GDrive' ?>
                                                </a>
                                            <?php elseif ($hasLegacy): 
                                                $legMeta = get_portal_file_meta($pDoc['file_path'] ?? '');
                                            ?>
                                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 small d-inline-flex align-items-center gap-1 shadow-2xs"
                                                        data-bs-toggle="modal" data-bs-target="#pdfPreviewModal"
                                                        data-doc-title="<?= htmlspecialchars($pDoc['nama_dokumen']) ?>"
                                                        data-pdf-url="<?= base_url($pDoc['file_path']) ?>"
                                                        data-file-type="<?= htmlspecialchars($legMeta['type']) ?>"
                                                        data-file-ext="<?= htmlspecialchars($legMeta['ext']) ?>"
                                                        data-download-url="<?= base_url($pDoc['file_path']) ?>"
                                                        data-can-download="1" style="font-size: 0.72rem;">
                                                    <i class="<?= $legMeta['icon'] ?> <?= $legMeta['color_class'] ?>"></i>
                                                    <span><?= htmlspecialchars($legMeta['tag']) ?></span>
                                                </button>
                                            <?php else: ?>
                                                <span class="badge rounded-pill px-2.5 py-1" style="background: #FEF3C7 !important; color: #92400E !important; border: 1px solid #FCD34D !important; font-size: 0.7rem; font-weight: 700;">
                                                    <i class="fas fa-triangle-exclamation me-1" style="color: #D97706 !important;"></i> Belum Ada
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 py-3 text-center">
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <a href="<?= base_url('prodi/dokumen/edit/' . $pDoc['id']) ?>" class="btn btn-sm btn-danger rounded-pill px-3 py-1.5 fw-bold shadow-xs d-inline-flex align-items-center gap-1 text-nowrap" style="font-size: 0.78rem;">
                                                    <i class="fas fa-wrench"></i>
                                                    <span>Perbaiki</span>
                                                </a>
                                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-review-history d-inline-flex align-items-center gap-1 shadow-2xs" data-doc-id="<?= $pDoc['id'] ?>" title="Riwayat Review" style="font-size: 0.72rem;">
                                                    <i class="fas fa-history text-secondary"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Pagination Tab 1 -->
                    <div class="p-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2" id="pagWrapTabPerluProdi" style="border-color: #E2E8F0 !important;">
                        <div class="small text-muted" id="infoTabPerluProdi">Menghitung...</div>
                        <div class="table-pagination-control"><div class="table-perpage-wrap"><label class="table-perpage-label">Ukuran Halaman:</label><select class="form-select table-perpage-select shadow-none" onchange="changePerbaikanPageSize(this.value)"><option value="10">10 data</option><option value="20">20 data</option><option value="50" selected>50 data</option><option value="100">100 data</option></select></div><nav id="pagTabPerluProdi" aria-label="Navigasi Halaman"></nav></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 2: MENUNGGU REVIEW ULANG -->
        <div class="tab-pane fade" id="tab-sudah" role="tabpanel">
            <?php if (empty($sudahDocs)): ?>
                <div class="card shadow-sm rounded-4 p-5 text-center bg-white" style="border: 1px solid #E2E8F0 !important;">
                    <div class="py-4">
                        <div class="rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
                            <i class="fas fa-inbox text-secondary"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Tidak Ada Dokumen yang Sedang Menunggu Verifikasi Ulang</h5>
                        <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                            Dokumen yang telah Anda perbaiki akan tampil di sini hingga Tim Penjaminan Mutu (LPM) menyatakan statusnya "Sesuai".
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <div class="modern-table-card mb-4">
                    <div class="p-3.5 px-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="badge rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="background: #2563EB; color: #FFFFFF; font-size: 0.8rem;">
                                <i class="fas fa-clock-rotate-left"></i> <strong><?= $sudahCount ?> Dokumen Dalam Antrean Review</strong>
                            </span>
                            <span class="text-muted small">Perbaikan telah dikirim dan sedang dalam antrean verifikasi ulang GPM Fakultas</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-modern-perbaikan">
                            <thead>
                                <tr>
                                    <th class="ps-4 text-center" style="width: 50px;">No</th>
                                    <th style="min-width: 280px; width: 32%;">Nama Dokumen Mutu</th>
                                    <th class="text-center" style="width: 130px;">Siklus PPEPP</th>
                                    <th style="min-width: 170px; width: 18%;">Bidang</th>
                                    <th style="min-width: 180px; width: 18%;">Status & Waktu Kirim</th>
                                    <th class="text-center" style="width: 140px;">Catatan Evaluasi</th>
                                    <th class="text-center" style="width: 130px;">Lampiran</th>
                                    <th class="pe-4 text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sudahDocs as $idx => $sDoc): 
                                    $filesCount = count($sDoc['files'] ?? []);
                                    $hasLink = !empty($sDoc['external_link']);
                                    $hasLegacy = !empty($sDoc['file_path']);
                                    $sIsGpm = ($sDoc['status_review'] !== 'perlu_perbaikan') || !empty($sDoc['gpm_catatan']) || !empty($sDoc['gpm_reviewed_at']);
                                    if ($sIsGpm) {
                                        $sRevLabel = 'Gugus Penjaminan Mutu (GPM) Fakultas';
                                        $sRevDate = !empty($sDoc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($sDoc['gpm_reviewed_at'])) . ' WIB' : (!empty($sDoc['reviewed_at']) ? date('d M Y, H:i', strtotime($sDoc['reviewed_at'])) . ' WIB' : '-');
                                        $sNote = (($sDoc['status_review'] ?? '') === 'revisi_lpm')
                                            ? 'Sedang dalam proses review & evaluasi lanjutan oleh GPM Fakultas.'
                                            : trim($sDoc['gpm_catatan'] ?: ($sDoc['catatan_review'] ?? 'Menunggu review ulang.'));
                                    } else {
                                        $sRevLabel = 'Pusat Penjaminan Mutu LPM';
                                        $sRevDate = !empty($sDoc['lpm_reviewed_at']) ? date('d M Y, H:i', strtotime($sDoc['lpm_reviewed_at'])) . ' WIB' : (!empty($sDoc['reviewed_at']) ? date('d M Y, H:i', strtotime($sDoc['reviewed_at'])) . ' WIB' : (!empty($sDoc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($sDoc['gpm_reviewed_at'])) . ' WIB' : '-'));
                                        $sNote = trim($sDoc['catatan_review'] ?: ($sDoc['lpm_catatan'] ?: ($sDoc['gpm_catatan'] ?? 'Menunggu review ulang.')));
                                    }
                                ?>
                                    <tr class="perbaikan-table-row" data-tahun="<?= htmlspecialchars($sDoc['tahun_akademik'] ?? '') ?>" data-search="<?= strtolower(htmlspecialchars($sDoc['nama_dokumen'] . ' ' . ($sDoc['nomor_dokumen'] ?? '') . ' ' . ($sDoc['nama_bidang'] ?? '') . ' ' . ($sDoc['reviewer_name'] ?? ''))) ?>">
                                        <td class="ps-4 text-center text-muted small fw-semibold" style="border-end: 1px solid #F1F5F9;"><?= $idx + 1 ?></td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="fw-bold text-dark-blue mb-1" style="font-size: 0.92rem; line-height: 1.4;">
                                                <a href="<?= base_url('prodi/dokumen/edit/' . $sDoc['id']) ?>" class="text-decoration-none text-dark-blue hover-primary">
                                                    <?= htmlspecialchars($sDoc['nama_dokumen']) ?>
                                                </a>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted" style="font-size: 0.74rem;">
                                                <?php if (!empty($sDoc['nomor_dokumen'])): ?>
                                                    <span class="d-inline-flex align-items-center gap-0.5"><i class="fas fa-hashtag text-secondary opacity-75"></i><?= htmlspecialchars($sDoc['nomor_dokumen']) ?></span>
                                                    <span>&bull;</span>
                                                <?php endif; ?>
                                                <span>TA: <?= htmlspecialchars($sDoc['tahun_akademik']) ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?= siklus_badge($sDoc['siklus']) ?>
                                        </td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="small fw-semibold text-secondary" style="line-height: 1.35;">
                                                <?= htmlspecialchars($sDoc['nama_bidang'] ?? '-') ?>
                                            </div>
                                            <?php if (!empty($sDoc['nama_sub_bidang'])): ?>
                                                <div class="text-muted small mt-0.5" style="font-size: 0.72rem;">
                                                    <?= htmlspecialchars($sDoc['nama_sub_bidang']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-3" style="border-end: 1px solid #F1F5F9;">
                                            <?= render_review_status_badge($sDoc['status_review'], $sDoc['tahap_review'] ?? null) ?>
                                            <div class="text-muted small mt-1" style="font-size: 0.72rem;">
                                                <i class="far fa-clock text-secondary me-1"></i><?= date('d M Y, H:i', strtotime($sDoc['updated_at'])) ?> WIB
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs"
                                                    style="font-size: 0.78rem;"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalCatatanEvaluator"
                                                    data-nama="<?= htmlspecialchars($sDoc['nama_dokumen']) ?>"
                                                    data-reviewer="<?= htmlspecialchars($sRevLabel) ?>"
                                                    data-tanggal="<?= $sRevDate ?>"
                                                    data-catatan="<?= htmlspecialchars($sNote) ?>"
                                                    data-siklus="<?= htmlspecialchars($sDoc['siklus'] ?? '') ?>"
                                                    data-status="sudah_diperbaiki"
                                                    data-is-gpm="<?= $sIsGpm ? '1' : '0' ?>"
                                                    data-edit-url="<?= base_url('prodi/dokumen/edit/' . $sDoc['id']) ?>">
                                                <i class="fas fa-comment-dots text-primary"></i>
                                                <span>Lihat Catatan</span>
                                            </button>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?php if ($filesCount > 0): 
                                                $sf0 = $sDoc['files'][0];
                                                $sf0Meta = get_portal_file_meta($sf0['file_path'] ?? '', $sf0['file_extension'] ?? '', $sf0['file_category'] ?? '');
                                            ?>
                                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 small d-inline-flex align-items-center gap-1 shadow-2xs"
                                                        data-bs-toggle="modal" data-bs-target="#pdfPreviewModal"
                                                        data-doc-title="<?= htmlspecialchars($sDoc['nama_dokumen']) ?>"
                                                        data-pdf-url="<?= base_url($sf0['file_path']) ?>"
                                                        data-file-type="<?= htmlspecialchars($sf0Meta['type']) ?>"
                                                        data-file-ext="<?= htmlspecialchars($sf0Meta['ext']) ?>"
                                                        data-download-url="<?= base_url($sf0['file_path']) ?>"
                                                        data-can-download="1" style="font-size: 0.72rem;">
                                                    <i class="<?= $sf0Meta['icon'] ?> <?= $sf0Meta['color_class'] ?>"></i>
                                                    <span><?= $filesCount > 1 ? ($filesCount . ' Berkas') : htmlspecialchars($sf0Meta['tag']) ?></span>
                                                </button>
                                            <?php elseif ($hasLink): 
                                                $sLinksParsed = parse_external_links($sDoc['external_link'] ?? '');
                                                $sLinkUrl = !empty($sLinksParsed) ? $sLinksParsed[0]['url'] : '#';
                                            ?>
                                                <a href="<?= htmlspecialchars($sLinkUrl) ?>" target="_blank" rel="noopener noreferrer" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill text-decoration-none" style="font-size: 0.72rem;">
                                                    <i class="fab fa-google-drive me-1"></i> <?= count($sLinksParsed) > 1 ? (count($sLinksParsed) . ' GDrive') : 'GDrive' ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 0.7rem;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 py-3 text-center">
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <a href="<?= base_url('prodi/dokumen/edit/' . $sDoc['id']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-nowrap shadow-2xs" style="font-size: 0.8rem;">
                                                    <i class="fas fa-pen-to-square"></i>
                                                    <span>Ubah Berkas</span>
                                                </a>
                                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-review-history d-inline-flex align-items-center gap-1 shadow-2xs" data-doc-id="<?= $sDoc['id'] ?>" title="Riwayat Review" style="font-size: 0.72rem;">
                                                    <i class="fas fa-history text-secondary"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Pagination Tab 2 -->
                    <div class="p-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2" id="pagWrapTabSudahProdi" style="border-color: #E2E8F0 !important;">
                        <div class="small text-muted" id="infoTabSudahProdi">Menghitung...</div>
                        <div class="table-pagination-control"><div class="table-perpage-wrap"><label class="table-perpage-label">Ukuran Halaman:</label><select class="form-select table-perpage-select shadow-none" onchange="changePerbaikanPageSize(this.value)"><option value="10">10 data</option><option value="20">20 data</option><option value="50" selected>50 data</option><option value="100">100 data</option></select></div><nav id="pagTabSudahProdi" aria-label="Navigasi Halaman"></nav></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: SEMUA DOKUMEN REVISI -->
        <div class="tab-pane fade" id="tab-all" role="tabpanel">
            <?php if (empty($documents)): ?>
                <div class="card shadow-sm rounded-4 p-5 text-center bg-white" style="border: 1px solid #E2E8F0 !important;">
                    <p class="text-muted mb-0">Belum ada riwayat dokumen yang memerlukan revisi.</p>
                </div>
            <?php else: ?>
                <div class="modern-table-card mb-4">
                    <div class="p-3.5 px-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="badge rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-1.5 shadow-2xs" style="background: #002B49; color: #FFFFFF; font-size: 0.8rem;">
                                <i class="fas fa-layer-group"></i> <strong>Total: <?= $totalDocs ?> Dokumen</strong>
                            </span>
                            <span class="text-muted small">Seluruh dokumen yang pernah atau sedang dalam siklus tindak lanjut revisi</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-modern-perbaikan">
                            <thead>
                                <tr>
                                    <th class="ps-4 text-center" style="width: 50px;">No</th>
                                    <th style="min-width: 280px; width: 32%;">Nama Dokumen Mutu</th>
                                    <th class="text-center" style="width: 150px;">Status Review</th>
                                    <th class="text-center" style="width: 130px;">Siklus PPEPP</th>
                                    <th style="min-width: 170px; width: 18%;">Bidang</th>
                                    <th class="text-center" style="width: 140px;">Catatan Evaluasi</th>
                                    <th class="pe-4 text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $idx => $doc): 
                                    $isGpmRev = ($doc['status_review'] !== 'perlu_perbaikan') || !empty($doc['gpm_catatan']) || !empty($doc['gpm_reviewed_at']);
                                    $isPerlu = in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_gpm']);
                                    if ($isGpmRev) {
                                        $revLabel = 'Gugus Penjaminan Mutu (GPM) Fakultas';
                                        $revDate = !empty($doc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($doc['gpm_reviewed_at'])) . ' WIB' : (!empty($doc['reviewed_at']) ? date('d M Y, H:i', strtotime($doc['reviewed_at'])) . ' WIB' : '-');
                                        $noteExcerpt = (($doc['status_review'] ?? '') === 'revisi_lpm')
                                            ? 'Sedang dalam proses review & evaluasi lanjutan oleh GPM Fakultas.'
                                            : trim($doc['gpm_catatan'] ?: ($doc['catatan_review'] ?? ($isPerlu ? 'Silakan sesuaikan isi dokumen sesuai arahan.' : 'Menunggu review ulang.')));
                                    } else {
                                        $revLabel = 'Pusat Penjaminan Mutu LPM';
                                        $revDate = !empty($doc['lpm_reviewed_at']) ? date('d M Y, H:i', strtotime($doc['lpm_reviewed_at'])) . ' WIB' : (!empty($doc['reviewed_at']) ? date('d M Y, H:i', strtotime($doc['reviewed_at'])) . ' WIB' : (!empty($doc['gpm_reviewed_at']) ? date('d M Y, H:i', strtotime($doc['gpm_reviewed_at'])) . ' WIB' : '-'));
                                        $noteExcerpt = trim($doc['catatan_review'] ?: ($doc['lpm_catatan'] ?: ($doc['gpm_catatan'] ?? ($isPerlu ? 'Silakan sesuaikan isi dokumen sesuai arahan.' : 'Menunggu review ulang.'))));
                                    }
                                ?>
                                    <tr class="perbaikan-table-row" data-tahun="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>" data-search="<?= strtolower(htmlspecialchars($doc['nama_dokumen'] . ' ' . ($doc['nomor_dokumen'] ?? '') . ' ' . ($doc['nama_bidang'] ?? '') . ' ' . ($doc['nama_sub_bidang'] ?? '') . ' ' . ($doc['reviewer_name'] ?? ''))) ?>">
                                        <td class="ps-4 text-center text-muted small fw-semibold" style="border-end: 1px solid #F1F5F9;"><?= $idx + 1 ?></td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="fw-bold text-dark-blue mb-1" style="font-size: 0.92rem; line-height: 1.4;">
                                                <a href="<?= base_url('prodi/dokumen/edit/' . $doc['id']) ?>" class="text-decoration-none text-dark-blue hover-primary">
                                                    <?= htmlspecialchars($doc['nama_dokumen']) ?>
                                                </a>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted" style="font-size: 0.74rem;">
                                                <?php if (!empty($doc['nomor_dokumen'])): ?>
                                                    <span class="d-inline-flex align-items-center gap-0.5"><i class="fas fa-hashtag text-secondary opacity-75"></i><?= htmlspecialchars($doc['nomor_dokumen']) ?></span>
                                                    <span>&bull;</span>
                                                <?php endif; ?>
                                                <span>TA: <?= htmlspecialchars($doc['tahun_akademik']) ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?= render_review_status_badge($doc['status_review'], $doc['tahap_review'] ?? null) ?>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <?= siklus_badge($doc['siklus']) ?>
                                        </td>
                                        <td class="py-3 px-3.5" style="border-end: 1px solid #F1F5F9;">
                                            <div class="small fw-semibold text-secondary" style="line-height: 1.35;">
                                                <?= htmlspecialchars($doc['nama_bidang'] ?? '-') ?>
                                            </div>
                                            <?php if (!empty($doc['nama_sub_bidang'])): ?>
                                                <div class="text-muted small mt-0.5" style="font-size: 0.72rem;">
                                                    <?= htmlspecialchars($doc['nama_sub_bidang']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-3 text-center" style="border-end: 1px solid #F1F5F9;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs"
                                                    style="font-size: 0.78rem;"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalCatatanEvaluator"
                                                    data-nama="<?= htmlspecialchars($doc['nama_dokumen']) ?>"
                                                    data-reviewer="<?= htmlspecialchars($revLabel) ?>"
                                                    data-tanggal="<?= $revDate ?>"
                                                    data-catatan="<?= htmlspecialchars($noteExcerpt) ?>"
                                                    data-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-status="<?= $isPerlu ? htmlspecialchars($doc['status_review']) : 'sudah_diperbaiki' ?>"
                                                    data-is-gpm="<?= $isGpmRev ? '1' : '0' ?>"
                                                    data-edit-url="<?= base_url('prodi/dokumen/edit/' . $doc['id']) ?>">
                                                <i class="fas fa-comment-dots <?= $isPerlu ? 'text-danger' : 'text-primary' ?>"></i>
                                                <span>Lihat Catatan</span>
                                            </button>
                                        </td>
                                        <td class="pe-4 py-3 text-center">
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <?php if ($isPerlu): ?>
                                                    <a href="<?= base_url('prodi/dokumen/edit/' . $doc['id']) ?>" class="btn btn-sm btn-danger rounded-pill px-3 py-1.5 fw-bold shadow-xs d-inline-flex align-items-center gap-1 text-nowrap" style="font-size: 0.78rem;">
                                                        <i class="fas fa-wrench"></i>
                                                        <span>Perbaiki</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= base_url('prodi/dokumen/edit/' . $doc['id']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1 text-nowrap shadow-2xs" style="font-size: 0.78rem;">
                                                        <i class="fas fa-pen-to-square"></i>
                                                        <span>Ubah Berkas</span>
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-review-history d-inline-flex align-items-center gap-1 shadow-2xs" data-doc-id="<?= $doc['id'] ?>" title="Riwayat Review" style="font-size: 0.72rem;">
                                                    <i class="fas fa-history text-secondary"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Pagination Tab 3 -->
                    <div class="p-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2" id="pagWrapTabAllProdi" style="border-color: #E2E8F0 !important;">
                        <div class="small text-muted" id="infoTabAllProdi">Menghitung...</div>
                        <div class="table-pagination-control"><div class="table-perpage-wrap"><label class="table-perpage-label">Ukuran Halaman:</label><select class="form-select table-perpage-select shadow-none" onchange="changePerbaikanPageSize(this.value)"><option value="10">10 data</option><option value="20">20 data</option><option value="50" selected>50 data</option><option value="100">100 data</option></select></div><nav id="pagTabAllProdi" aria-label="Navigasi Halaman"></nav></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Detail Catatan Evaluator LPM -->
    <div class="modal fade" id="modalCatatanEvaluator" tabindex="-1" aria-labelledby="modalCatatanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 py-3.5 px-4 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0A192F 0%, #1E3E62 100%) !important;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" id="evalModalIcon" style="width: 38px; height: 38px; font-size: 1rem; background: #DC2626;">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-0.5" id="modalCatatanLabel" style="font-size: 1.1rem; letter-spacing: -0.2px;">
                                Catatan Evaluasi / Arahan Reviewer
                            </h5>
                            <p class="text-white text-opacity-75 small mb-0" id="modalCatatanSubLabel" style="font-size: 0.78rem;">Penjaminan Mutu UNIKA Soegijapranata</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <!-- Info Dokumen -->
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="small text-muted mb-1" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">
                            Nama Dokumen
                        </div>
                        <h6 class="fw-bold text-dark-blue mb-0" id="evalModalDocTitle" style="font-size: 0.98rem; line-height: 1.45;">-</h6>
                        <div class="d-flex flex-wrap align-items-center gap-3 mt-2 pt-2 border-top text-muted small" style="font-size: 0.76rem;">
                            <div class="d-flex align-items-center gap-1.5">
                                <i class="fas fa-building-columns text-primary" id="evalModalReviewerIcon"></i>
                                <span class="text-dark fw-bold" id="evalModalReviewer">Gugus Penjaminan Mutu (GPM) Fakultas</span>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <i class="far fa-calendar-check text-secondary"></i>
                                <span>Waktu Review: <strong class="text-dark" id="evalModalTanggal">-</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Isi Catatan Evaluator -->
                    <div>
                        <label class="form-label fw-bold text-dark-blue d-flex align-items-center gap-1.5 mb-2" style="font-size: 0.86rem;">
                            <i class="fas fa-file-lines text-warning"></i>
                            <span>Uraian Catatan Evaluasi &amp; Poin Perbaikan:</span>
                        </label>
                        <div class="p-3.5 rounded-3 bg-white border border-danger-subtle shadow-2xs" 
                             id="evalModalCatatan"
                             style="background-color: #FFFDFD !important; font-size: 0.88rem; line-height: 1.6; color: #1E293B; max-height: 260px; overflow-y: auto; white-space: pre-wrap;">
                            -
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light bg-opacity-50 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3.5 py-1.5 fw-semibold" data-bs-dismiss="modal">Tutup</button>
                    <a href="#" id="evalModalEditBtn" class="btn btn-danger btn-sm rounded-pill px-4 py-2 fw-bold shadow-xs d-inline-flex align-items-center gap-2">
                        <i class="fas fa-wrench me-1"></i>
                        <span>Perbaiki Dokumen Sekarang</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentPerbaikanProdiPages = {
    'tab-perlu': 1,
    'tab-sudah': 1,
    'tab-all': 1
};

function paginateProdiTab(tabId, page) {
    const tabEl = document.getElementById(tabId);
    if (!tabEl) return;

    if (page !== undefined) {
        currentPerbaikanProdiPages[tabId] = page;
    }
    const curPage = currentPerbaikanProdiPages[tabId] || 1;

    const perPageSelect = document.getElementById('perPagePerbaikanProdi');
    const perPageVal = perPageSelect ? perPageSelect.value : '10';
    const perPage = (perPageVal === 'all') ? 999999 : parseInt(perPageVal, 10);

    const searchInput = document.getElementById('searchPerbaikanInput');
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const filterTahun = document.getElementById('filterTahunPerbaikanProdi');
    const selectedTahun = filterTahun ? filterTahun.value.trim() : '';

    const allRows = Array.from(tabEl.querySelectorAll('tbody tr.perbaikan-table-row'));
    if (allRows.length === 0) return;

    const filteredRows = allRows.filter(row => {
        const text = (row.getAttribute('data-search') || '').toLowerCase();
        const rowTahun = row.getAttribute('data-tahun') || '';
        const matchQuery = !query || text.includes(query);
        const matchTahun = !selectedTahun || rowTahun === selectedTahun;
        return matchQuery && matchTahun;
    });

    const totalVisible = filteredRows.length;
    const totalPages = Math.ceil(totalVisible / perPage) || 1;
    if (currentPerbaikanProdiPages[tabId] > totalPages) {
        currentPerbaikanProdiPages[tabId] = totalPages;
    }
    const finalPage = currentPerbaikanProdiPages[tabId] || 1;

    const startIdx = (finalPage - 1) * perPage;
    const endIdx = Math.min(startIdx + perPage, totalVisible);

    allRows.forEach(r => r.style.display = 'none');

    filteredRows.forEach((row, idx) => {
        if (idx >= startIdx && idx < endIdx) {
            row.style.display = '';
            const noCol = row.querySelector('td:first-child');
            if (noCol) noCol.textContent = idx + 1;
        } else {
            row.style.display = 'none';
        }
    });

    let infoId = 'infoTabPerluProdi';
    let pagId = 'pagTabPerluProdi';
    if (tabId === 'tab-sudah') {
        infoId = 'infoTabSudahProdi';
        pagId = 'pagTabSudahProdi';
    } else if (tabId === 'tab-all') {
        infoId = 'infoTabAllProdi';
        pagId = 'pagTabAllProdi';
    }

    const infoEl = document.getElementById(infoId);
    const pagEl = document.getElementById(pagId);

    if (infoEl) {
        if (totalVisible === 0) {
            infoEl.textContent = 'Menampilkan 0 dari 0 dokumen';
        } else {
            const startNum = startIdx + 1;
            const endNum = endIdx;
            infoEl.innerHTML = `Menampilkan <strong>${startNum} - ${endNum}</strong> dari total <strong>${totalVisible}</strong> dokumen`;
        }
    }

    if (!pagEl) return;
    if (totalPages <= 1) {
        pagEl.innerHTML = '';
        return;
    }

    let html = '<ul class="pagination-segmented mb-0">';
    html += '<li class="page-item ' + (finalPage <= 1 ? 'disabled' : '') + '">';
    html += '<button type="button" class="page-link" ' + (finalPage > 1 ? 'onclick="paginateProdiTab(\'' + tabId + '\', ' + (finalPage - 1) + ')\"' : 'disabled') + ' aria-label="Sebelumnya"><i class="fas fa-chevron-left" style="font-size: 0.72rem;"></i></button>';
    html += '</li>';

    let startPage = Math.max(1, finalPage - 2);
    let endPage = Math.min(totalPages, finalPage + 2);

    if (startPage > 1) {
        html += '<li class="page-item"><button type="button" class="page-link" onclick="paginateProdiTab(\'' + tabId + '\', 1)">1</button></li>';
        if (startPage > 2) {
            html += '<li class="page-item ellipsis disabled"><span class="page-link dots">&hellip;</span></li>';
        }
    }

    for (let p = startPage; p <= endPage; p++) {
        html += '<li class="page-item ' + (p === finalPage ? 'active' : '') + '">';
        html += '<button type="button" class="page-link" onclick="paginateProdiTab(\'' + tabId + '\', ' + p + ')">' + p + '</button>';
        html += '</li>';
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += '<li class="page-item ellipsis disabled"><span class="page-link dots">&hellip;</span></li>';
        }
        html += '<li class="page-item"><button type="button" class="page-link" onclick="paginateProdiTab(\'' + tabId + '\', ' + totalPages + ')">' + totalPages + '</button></li>';
    }

    html += '<li class="page-item ' + (finalPage >= totalPages ? 'disabled' : '') + '">';
    html += '<button type="button" class="page-link" ' + (finalPage < totalPages ? 'onclick="paginateProdiTab(\'' + tabId + '\', ' + (finalPage + 1) + ')\"' : 'disabled') + ' aria-label="Selanjutnya"><i class="fas fa-chevron-right" style="font-size: 0.72rem;"></i></button>';
    html += '</li>';
    html += '</ul>';

    pagEl.innerHTML = html;
}

function filterPerbaikanList() {
    currentPerbaikanProdiPages = { 'tab-perlu': 1, 'tab-sudah': 1, 'tab-all': 1 };
    ['tab-perlu', 'tab-sudah', 'tab-all'].forEach(tabId => {
        paginateProdiTab(tabId);
    });
}

function changePerbaikanPageSize(val) {
    document.querySelectorAll('[id^="perPagePerbaikan"]').forEach(s => s.value = val);
    document.querySelectorAll('.table-perpage-select').forEach(s => s.value = val);
    if (typeof paginateProdiTab !== 'undefined') { paginateProdiTab('tab-perlu', 1); paginateProdiTab('tab-sudah', 1); paginateProdiTab('tab-all', 1); }
    if (typeof paginateFakultasTab !== 'undefined') { paginateFakultasTab('tab-perlu', 1); paginateFakultasTab('tab-sudah', 1); paginateFakultasTab('tab-all', 1); }
    if (typeof paginateGpmTab !== 'undefined') { paginateGpmTab('tab-perlu', 1); paginateGpmTab('tab-sudah', 1); paginateGpmTab('tab-all', 1); }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initial pagination setup
    filterPerbaikanList();

    // Per Page Select Handler
    const perPageSelect = document.getElementById('perPagePerbaikanProdi');
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function() {
            filterPerbaikanList();
        });
    }

    // Tab Change Handler
    const tabButtons = document.querySelectorAll('#perbaikanTabs button[data-bs-toggle="pill"]');
    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function(e) {
            const targetTab = (e.target.getAttribute('data-bs-target') || '').replace('#', '');
            if (targetTab) {
                paginateProdiTab(targetTab);
            }
        });
    });

    const modalEl = document.getElementById('modalCatatanEvaluator');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function(event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            const nama = btn.getAttribute('data-nama') || '-';
            const reviewer = btn.getAttribute('data-reviewer') || '-';
            const tanggal = btn.getAttribute('data-tanggal') || '-';
            const catatan = btn.getAttribute('data-catatan') || 'Tidak ada catatan khusus.';
            const editUrl = btn.getAttribute('data-edit-url') || '#';
            const status = btn.getAttribute('data-status') || 'perlu_perbaikan';

            const titleEl = document.getElementById('evalModalDocTitle');
            const revEl = document.getElementById('evalModalReviewer');
            const tglEl = document.getElementById('evalModalTanggal');
            const catEl = document.getElementById('evalModalCatatan');
            const editBtn = document.getElementById('evalModalEditBtn');
            const iconEl = document.getElementById('evalModalIcon');
            const quoteHeading = document.getElementById('evalModalQuoteHeading');
            const shieldIcon = document.getElementById('evalModalRevShield');
            const modalLabel = document.getElementById('modalCatatanLabel');
            const modalSubLabel = document.getElementById('modalCatatanSubLabel');
            const revIconEl = document.getElementById('evalModalReviewerIcon');
            const isGpm = btn.getAttribute('data-is-gpm') === '1';

            if (titleEl) titleEl.textContent = nama;
            if (revEl) revEl.textContent = reviewer;
            if (tglEl) tglEl.textContent = tanggal;
            if (catEl) catEl.textContent = catatan;

            if (modalLabel) {
                modalLabel.textContent = 'Catatan Evaluasi / Arahan GPM Fakultas';
            }
            if (modalSubLabel) {
                modalSubLabel.textContent = 'Gugus Penjaminan Mutu (GPM) Fakultas';
            }
            if (revIconEl) {
                revIconEl.className = 'fas fa-shield-halved text-purple';
            }
            
            if (editBtn) {
                editBtn.href = editUrl;
                if (status === 'sudah_diperbaiki') {
                    editBtn.className = 'btn btn-outline-primary btn-sm rounded-pill px-4 py-2 fw-bold shadow-xs d-inline-flex align-items-center gap-2';
                    editBtn.innerHTML = '<i class="fas fa-pen-to-square me-1"></i> <span>Ubah / Lengkapi Berkas</span>';
                    if (iconEl) iconEl.style.background = '#2563EB';
                    if (catEl) {
                        catEl.style.background = '#EFF6FF';
                        catEl.style.borderColor = '#BFDBFE';
                        catEl.style.borderLeftColor = '#2563EB';
                    }
                    if (quoteHeading) {
                        quoteHeading.className = 'text-primary fw-bold small text-uppercase mb-1.5 d-flex align-items-center gap-1.5';
                    }
                    if (shieldIcon) {
                        shieldIcon.className = 'fas fa-user-shield text-primary';
                    }
                } else {
                    editBtn.className = 'btn btn-danger btn-sm rounded-pill px-4 py-2 fw-bold shadow-xs d-inline-flex align-items-center gap-2';
                    editBtn.innerHTML = '<i class="fas fa-wrench me-1"></i> <span>Perbaiki Dokumen Sekarang</span>';
                    if (iconEl) iconEl.style.background = '#DC2626';
                    if (catEl) {
                        catEl.style.background = '#FFF1F2';
                        catEl.style.borderColor = '#FECDD3';
                        catEl.style.borderLeftColor = '#DC2626';
                    }
                    if (quoteHeading) {
                        quoteHeading.className = 'text-danger fw-bold small text-uppercase mb-1.5 d-flex align-items-center gap-1.5';
                    }
                    if (shieldIcon) {
                        shieldIcon.className = 'fas fa-user-shield text-danger';
                    }
                }
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
