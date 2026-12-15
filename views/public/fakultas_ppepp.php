<?php
/**
 * Public PPEPP Dashboard for a Faculty (Tingkat Dekanat)
 * SPMI PPEPP UNIKA Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/header.php';
?>

<!-- Header Banner: Fakultas & Dekanat Profile (Refined & Modern) -->
<section class="page-banner text-white py-5 position-relative overflow-hidden">
    <div class="container position-relative z-index-2">
        <!-- Breadcrumbs -->
        <nav aria-label="breadcrumb" class="mb-3">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-white bg-opacity-10 border border-white border-opacity-15 text-white-50 small">
                <a href="<?= base_url() ?>" class="text-white text-decoration-none hover-gold d-inline-flex align-items-center gap-1">
                    <i class="fas fa-home"></i> Beranda
                </a>
                <span class="opacity-50">/</span>
                <a href="<?= base_url('fakultas/' . $fakultas['id']) ?>" class="text-white text-decoration-none hover-gold">
                    <?= htmlspecialchars($fakultas['nama_fakultas']) ?>
                </a>
                <span class="text-white-50">/</span>
                <span class="text-white fw-semibold">Dokumen PPEPP Dekanat</span>
            </div>
        </nav>

        <div class="row align-items-center g-4">
            <!-- Left Info -->
            <div class="col-lg-7 col-xl-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-20 px-3 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-users-rectangle me-1 opacity-75"></i> Tingkat Dekanat
                    </span>
                    <span class="badge bg-primary bg-opacity-30 text-white border border-primary border-opacity-40 px-3 py-1.5 rounded-pill" style="font-size: 0.78rem;">
                        <i class="fas fa-shield-check me-1 text-info"></i> <?= $cycleStats['total'] ?> Dokumen Mutu Aktif
                    </span>
                </div>

                <h1 class="fw-bold mb-2 text-white" style="font-size: clamp(1.8rem, 3.5vw, 2.6rem); line-height: 1.25; letter-spacing: -0.5px;">
                    Dokumen Mutu Dekanat <?= htmlspecialchars($fakultas['nama_fakultas']) ?>
                </h1>
                
                <p class="text-white-50 mb-0" style="max-width: 620px; font-size: 0.95rem; line-height: 1.6;">
                    Repositori dan pemantauan penjaminan mutu SPMI tingkat Dekanat Fakultas berbasis 5 tahapan <strong>Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan (PPEPP)</strong>.
                </p>
            </div>

            <!-- Right Profile: Dekanat Executive Glass Card -->
            <div class="col-lg-5 col-xl-4">
                <div class="executive-glass-card">
                    <!-- Top Ribbon / Category Indicator -->
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-white border-opacity-10">
                        <span class="badge d-inline-flex align-items-center px-2.5 py-1 rounded-pill" 
                              style="background: rgba(59, 130, 246, 0.15); color: #93C5FD; border: 1px solid rgba(59, 130, 246, 0.35); font-size: 0.68rem; font-weight: 700; letter-spacing: 0.5px;">
                            PIMPINAN DEKANAT FAKULTAS
                        </span>
                        <span class="text-white-50 small d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                            <i class="fas fa-landmark text-primary-subtle opacity-75"></i>
                            <span><?= htmlspecialchars($fakultas['kode_fakultas'] ?? $fakultas['singkatan'] ?? $fakultas['nama_fakultas']) ?></span>
                        </span>
                    </div>

                    <!-- Dekan Profile Row -->
                    <div class="mb-3">
                        <div class="text-white-50 text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">
                            <i class="fas fa-user-tie text-info me-1"></i>Dekan Fakultas
                        </div>
                        <div class="fw-bold text-white text-truncate mt-1" style="font-size: 1.05rem; letter-spacing: -0.2px; line-height: 1.35;" title="<?= htmlspecialchars($fakultas['nama_dekan'] ?: 'Belum ditentukan') ?>">
                            <?= htmlspecialchars($fakultas['nama_dekan'] ?: 'Belum ditentukan') ?>
                        </div>
                        <?php if (!empty($fakultas['nidn_dekan'])): ?>
                            <div class="d-inline-flex align-items-center gap-1 text-primary-subtle small mt-1.5 px-2.5 py-0.5 rounded-pill" 
                                 style="background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.1); font-size: 0.72rem;">
                                <span>NIDN: <?= htmlspecialchars($fakultas['nidn_dekan']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Wadek Sub-Panel if exists -->
                    <?php if (!empty($fakultas['nama_wadek'])): ?>
                        <div class="executive-meta-subpanel">
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="text-white-50 d-flex align-items-center gap-1.5" style="font-size: 0.68rem; letter-spacing: 0.5px; text-transform: uppercase; font-weight: 700;">
                                    <i class="fas fa-user-gear text-info me-1"></i>Wakil Dekan Fakultas
                                </span>
                            </div>
                            <div class="text-white fw-bold" style="font-size: 0.98rem; line-height: 1.35; word-break: break-word;">
                                <?= htmlspecialchars($fakultas['nama_wadek']) ?>
                            </div>
                            <?php if (!empty($fakultas['nidn_wadek'])): ?>
                                <div class="d-inline-flex align-items-center gap-1 text-primary-subtle small mt-1.5 px-2.5 py-0.5 rounded-pill" 
                                     style="background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.1); font-size: 0.72rem;">
                                    <span>NIDN: <?= htmlspecialchars($fakultas['nidn_wadek']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Dekanat Actions if Logged In -->
                    <?php if (Auth::check() && (Auth::isDekanat() || Auth::isGpm()) && (int)Auth::fakultasId() === (int)$fakultas['id']): ?>
                        <div class="d-flex gap-2 mt-3 pt-2.5 border-top border-white border-opacity-10">
                            <a href="<?= base_url('fakultas/dokumen/create') ?>" class="btn btn-warning btn-sm rounded-pill fw-bold px-3 py-1.5 text-dark flex-fill shadow-sm" style="font-size: 0.78rem;">
                                <i class="fas fa-plus me-1"></i> Unggah Dokumen
                            </a>
                            <a href="<?= base_url('fakultas/dashboard') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3 py-1.5 flex-fill" style="font-size: 0.78rem;">
                                <i class="fas fa-gauge me-1"></i> Dashboard Dekanat
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Sub-Menu Navigasi Unit PPEPP (Seragam: Dekanat & Prodi) -->
<?php
$activeUnit = 'fakultas';
$activeProdiId = null;
require ROOT_PATH . '/views/public/components/ppepp_unit_nav.php';
?>

<!-- Main PPEPP Document Table & Tabs Section -->
<section class="py-4 py-lg-5 bg-main">
    <div class="container">
        
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <!-- 5 Siklus Tabs Header -->
            <div class="card-header bg-white border-bottom pt-4 px-4 pb-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h4 class="fw-bold text-dark-blue mb-1">Repositori Dokumen Mutu Tingkat Fakultas</h4>
                        <p class="text-muted small mb-0">Pilih tab tahapan siklus PPEPP atau telusuri seluruh dokumen mutu tingkat Dekanat yang tersedia.</p>
                    </div>
                </div>

                <ul class="nav ppepp-nav-tabs" id="ppeppTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-all-btn" type="button" role="tab" data-siklus-tab="" onclick="changeFakultasPpeppCycleTab('', this)">
                            <i class="fas fa-layer-group"></i> Semua <span class="tab-cycle-count">(<?= $cycleStats['total'] ?>)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-penetapan" id="tab-p1-btn" type="button" role="tab" data-siklus-tab="penetapan" onclick="changeFakultasPpeppCycleTab('penetapan', this)">
                            <i class="fas fa-file-signature"></i> Penetapan <span class="tab-cycle-count">(<?= $cycleStats['penetapan'] ?>)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-pelaksanaan" id="tab-p2-btn" type="button" role="tab" data-siklus-tab="pelaksanaan" onclick="changeFakultasPpeppCycleTab('pelaksanaan', this)">
                            <i class="fas fa-person-chalkboard"></i> Pelaksanaan <span class="tab-cycle-count">(<?= $cycleStats['pelaksanaan'] ?>)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-evaluasi" id="tab-e-btn" type="button" role="tab" data-siklus-tab="evaluasi" onclick="changeFakultasPpeppCycleTab('evaluasi', this)">
                            <i class="fas fa-magnifying-glass-chart"></i> Evaluasi <span class="tab-cycle-count">(<?= $cycleStats['evaluasi'] ?>)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-pengendalian" id="tab-p3-btn" type="button" role="tab" data-siklus-tab="pengendalian" onclick="changeFakultasPpeppCycleTab('pengendalian', this)">
                            <i class="fas fa-sliders"></i> Pengendalian <span class="tab-cycle-count">(<?= $cycleStats['pengendalian'] ?>)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-peningkatan" id="tab-p4-btn" type="button" role="tab" data-siklus-tab="peningkatan" onclick="changeFakultasPpeppCycleTab('peningkatan', this)">
                            <i class="fas fa-arrow-trend-up"></i> Peningkatan <span class="tab-cycle-count">(<?= $cycleStats['peningkatan'] ?>)</span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Table Filter & Controls Toolbar -->
            <div class="card-body p-4">


                <!-- Toolbar: Pencarian (Baris 1) & Filter Dropdown (Baris 2) -->
                <div class="mb-4">
                    <!-- Baris 1: Pencarian Cepat & Pengaturan Jumlah Data -->
                    <div class="row g-2.5 mb-2.5 align-items-center">
                        <div class="col">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted px-3"><i class="fas fa-search"></i></span>
                                <input type="text" id="tableSearchInput" class="form-control bg-light border-start-0 ps-1" placeholder="Cari nama dokumen, nomor SK, kata kunci...">
                            </div>
                        </div>
                        <div class="col-auto d-flex align-items-center gap-2">
                            <label for="tablePerPageSelect" class="form-label small text-muted text-nowrap mb-0 d-none d-sm-inline">Tampilkan:</label>
                            <select id="tablePerPageSelect" class="form-select bg-light" style="min-width: 95px; width: auto;">
                                <option value="10" selected>10 data</option>
                                <option value="20">20 data</option>
                                <option value="50">50 data</option>
                                <option value="100">100 data</option>
                            </select>
                        </div>
                    </div>

                    <!-- Baris 2: Filter Bidang & Tahun Akademik -->
                    <div class="row g-2.5 align-items-center">
                        <!-- Bidang / Standar Filter -->
                        <div class="col-md-6 col-sm-6">
                            <select id="tableBidangFilter" class="form-select bg-light">
                                <?= render_bidang_filter_options($bidangList ?? [], '', '', 'Semua Bidang / Standar') ?>
                            </select>
                        </div>

                        <!-- Filter Tahun Akademik -->
                        <div class="col-md-6 col-sm-6">
                            <?php $distinctTahunList = get_distinct_tahun_akademik(); ?>
                            <select id="tableTahunFilter" class="form-select bg-light">
                                <option value="">Semua Tahun Akademik</option>
                                <?php foreach ($distinctTahunList as $ta): ?>
                                    <option value="<?= htmlspecialchars($ta) ?>">Tahun Akademik <?= htmlspecialchars($ta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Single Optimized Table Container -->
                <div id="ppeppTableContainer">
                    <?php 
                    $docs = $allDocuments; 
                    $tableId = 'ppeppDocumentTable'; 
                    $unitTypeLabel = 'Admin Fakultas'; 
                    require ROOT_PATH . '/views/public/doc_table_partial.php'; 
                    ?>
                </div>

                <!-- Footer Table Pagination Controls -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 pt-3 border-top mt-3">
                    <div id="tableInfo" class="small text-muted">
                        Menampilkan <?= min(count($allDocuments), 10) ?> dari <?= count($allDocuments) ?> dokumen
                    </div>
                    <div id="tablePagination"></div>
                </div>

            </div>
        </div>

    </div>
</section>

<script>
function changeFakultasPpeppCycleTab(cycle, btn) {
    document.querySelectorAll('#ppeppTabs .nav-link').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (typeof window.setProdiPpeppCycleFilter === 'function') {
        window.setProdiPpeppCycleFilter(cycle);
    }
}
</script>

<?php
/**
 * Helper function to render table markup
 */
if (!function_exists('renderFakultasDocTable')) {
function renderFakultasDocTable(array $docs, string $tableId = ''): void {
    ?>
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0" <?= $tableId ? 'id="'.$tableId.'"' : '' ?>>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama &amp; Nomor Dokumen</th>
                    <th class="col-siklus-ppepp" style="width: 135px;">Siklus PPEPP</th>
                    <th>Bidang</th>
                    <th>Jenis</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($docs)): ?>
                    <tr class="no-matching-docs">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open fa-3x mb-3 text-secondary d-block"></i>
                            <h6 class="fw-bold">Belum ada dokumen dalam kategori ini</h6>
                            <p class="small mb-0">Dokumen mutu tingkat fakultas akan ditampilkan setelah diunggah oleh Admin Fakultas.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($docs as $doc): 
                        $adaptive = get_doc_adaptive_standards_and_bidang($doc);
                    ?>
                        <tr class="doc-row" 
                            data-title="<?= htmlspecialchars($doc['nama_dokumen'] . ' ' . $adaptive['standards_text']) ?>" 
                            data-nomor="<?= htmlspecialchars($doc['nomor_dokumen'] ?? '') ?>" 
                            data-bidang-id="<?= htmlspecialchars(implode(',', $adaptive['bidang_ids'])) ?>"
                            data-tahun-akademik="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                            data-siklus="<?= strtolower($doc['siklus'] ?? '') ?>">
                            <td class="text-center fw-semibold text-muted"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold text-dark-blue mb-0.5"><?= htmlspecialchars($doc['nama_dokumen']) ?></div>
                                <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                    <?php if ($doc['nomor_dokumen']): ?>
                                        <span class="small text-muted" style="font-size: 0.72rem;"><i class="fas fa-hashtag me-0.5"></i> <?= htmlspecialchars($doc['nomor_dokumen']) ?></span>
                                        <span class="text-muted small">•</span>
                                    <?php endif; ?>
                                    <?php if ($doc['tahun_akademik']): ?>
                                        <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size: 0.7rem;">
                                            <i class="far fa-calendar-alt text-primary me-1"></i>TA <?= htmlspecialchars($doc['tahun_akademik']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($adaptive['standards_html'])): ?>
                                    <div class="mt-1">
                                        <?= $adaptive['standards_html'] ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="col-siklus-ppepp">
                                <?= siklus_badge($doc['siklus'] ?? '') ?>
                            </td>
                            <td>
                                <?= $adaptive['bidang_html'] ?>
                            </td>
                            <td>
                                <?php 
                                $files = $doc['files'] ?? [];
                                $filesCount = count($files);
                                $gdriveLinks = parse_external_links($doc['external_link'] ?? '');
                                $linkCount = count($gdriveLinks);
                                $hasFiles = ($filesCount > 0 || (!empty($doc['file_path']) && $doc['jenis_upload'] !== 'link'));
                                $hasLinks = ($linkCount > 0);
                                $isKombinasi = ($doc['jenis_upload'] === 'kombinasi') || ($hasFiles && $hasLinks);

                                if ($isKombinasi): 
                                ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge" style="background: #EDE9FE; color: #7C3AED; border: 1px solid #DDD6FE; font-size: 0.72rem;">
                                            <i class="fas fa-folder-open me-1"></i><?= $filesCount ?: 1 ?> File
                                        </span>
                                        <span class="badge badge-link" style="font-size: 0.72rem;">
                                            <i class="fab fa-google-drive me-1"></i><?= $linkCount ?> Drive
                                        </span>
                                    </div>
                                <?php elseif ($hasFiles): ?>
                                    <?php if ($filesCount > 1): ?>
                                        <span class="badge badge-file"><i class="fas fa-folder-open me-1"></i> <?= $filesCount ?> Berkas</span>
                                    <?php else: 
                                        $firstFile = !empty($files) ? $files[0] : ['file_path' => $doc['file_path'], 'file_extension' => $doc['file_extension'] ?? '', 'file_category' => ''];
                                        $fMeta = get_portal_file_meta($firstFile['file_path'] ?? '', $firstFile['file_extension'] ?? '', $firstFile['file_category'] ?? '');
                                    ?>
                                        <?php if (!empty($fMeta['badge_style'])): ?>
                                            <span class="badge" style="<?= $fMeta['badge_style'] ?> font-size: 0.72rem;">
                                                <i class="<?= $fMeta['icon'] ?> me-1"></i> <?= $fMeta['label'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-file" style="font-size: 0.72rem;">
                                                <i class="<?= $fMeta['icon'] ?> me-1"></i> <?= $fMeta['label'] ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php elseif ($hasLinks): ?>
                                    <?php if ($linkCount > 1): ?>
                                        <span class="badge badge-link"><i class="fab fa-google-drive me-1"></i> <?= $linkCount ?> Link GDrive</span>
                                    <?php else: ?>
                                        <span class="badge badge-link"><i class="fab fa-google-drive me-1"></i> Link GDrive</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1.5 flex-wrap">
                                    <?php if ($hasFiles): ?>
                                        <?php if ($filesCount > 1): ?>
                                            <div class="dropdown d-inline-block">
                                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-eye me-1"></i> <?= $isKombinasi ? 'File (' . $filesCount . ')' : 'Lihat (' . $filesCount . ')' ?>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 rounded-3" style="min-width: 300px; max-width: min(92vw, 440px); width: max-content; font-size: 0.78rem;">
                                                    <li class="dropdown-header text-muted fw-bold px-2 py-1" style="font-size: 0.68rem;">PILIH BERKAS DOKUMEN:</li>
                                                    <?php foreach ($files as $fItem): 
                                                        $fLimit = isset($fItem['is_page_limited']) && (int)$fItem['is_page_limited'] === 0 ? 0 : (int)($fItem['public_page_limit'] ?? 1);
                                                        $fCanDl = (int)($fItem['can_download_public'] ?? 0);
                                                    ?>
                                                        <li class="mb-1.5">
                                                            <?php
                                                            $fMeta = get_portal_file_meta($fItem['file_path'] ?? '', $fItem['file_extension'] ?? '', $fItem['file_category'] ?? '');
                                                            $fType = $fMeta['type'];
                                                            $fIcon = $fMeta['icon'] . ' ' . $fMeta['color_class'];
                                                            $fTag = $fMeta['tag'];
                                                            ?>
                                                            <button type="button" class="dropdown-item p-2 rounded-2 text-wrap text-start border-bottom border-light"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#pdfPreviewModal" 
                                                                    data-doc-id="<?= $doc['id'] ?>"
                                                                    data-file-id="<?= $fItem['id'] ?? '' ?>"
                                                                    data-pdf-url="<?= base_url($fItem['file_path']) ?>" 
                                                                    data-doc-title="<?= htmlspecialchars($fItem['file_name']) ?>"
                                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                                    data-doc-narasi="<?= htmlspecialchars($fItem['narasi'] ?? '') ?>"
                                                                    data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($fItem, $doc, true)) ?>"
                                                                    data-public-limit="<?= $fLimit ?>"
                                                                    data-can-download="<?= $fCanDl ?>"
                                                                    data-file-type="<?= htmlspecialchars($fType) ?>"
                                                                    data-file-ext="<?= htmlspecialchars($fMeta['ext']) ?>">
                                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                                    <span class="d-flex align-items-center gap-1.5 fw-semibold text-dark text-truncate" title="<?= htmlspecialchars($fItem['file_name']) ?>">
                                                                        <i class="<?= $fIcon ?> flex-shrink-0"></i>
                                                                        <span class="text-truncate" style="max-width: 220px;"><?= htmlspecialchars($fItem['file_name']) ?></span>
                                                                    </span>
                                                                    <span class="badge bg-light text-muted border flex-shrink-0" style="font-size: 0.65rem;"><?= htmlspecialchars($fItem['file_size'] ?: $fTag) ?></span>
                                                                </div>
                                                                <?= render_item_standar_badges($fItem, $doc, false) ?>
                                                                <?php if (!empty($fItem['narasi'])): ?>
                                                                    <div class="small text-muted bg-light p-1.5 rounded border border-light-subtle" style="font-size: 0.72rem; line-height: 1.45; white-space: pre-line; word-break: break-word;">
                                                                        <i class="fas fa-quote-left text-primary opacity-50 me-1"></i><?= htmlspecialchars($fItem['narasi']) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </button>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php else: ?>
                                            <?php 
                                            $singleFile = !empty($files) ? $files[0] : ['file_path' => $doc['file_path'], 'file_name' => $doc['nama_dokumen'], 'file_extension' => $doc['file_extension'] ?? '', 'file_category' => '', 'narasi' => '']; 
                                            $sLimit = is_unika_user_logged_in() ? 0 : ((isset($singleFile['is_page_limited']) && (int)$singleFile['is_page_limited'] === 0) ? 0 : (int)($singleFile['public_page_limit'] ?? $doc['public_page_limit'] ?? 1));
                                            $sCanDl = is_unika_user_logged_in() ? 1 : (int)($singleFile['can_download_public'] ?? $doc['can_download_public'] ?? 0);
                                            ?>
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <?php
                                                $sMeta = get_portal_file_meta($singleFile['file_path'] ?? '', $singleFile['file_extension'] ?? '', $singleFile['file_category'] ?? '');
                                                $sType = $sMeta['type'];
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary rounded-pill shadow-sm px-3" 
                                                        style="height: 32px; font-size: 0.8rem; font-weight: 600;"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#pdfPreviewModal" 
                                                        data-doc-id="<?= $doc['id'] ?>"
                                                        data-file-id="<?= $singleFile['id'] ?? '' ?>"
                                                        data-pdf-url="<?= base_url($singleFile['file_path']) ?>" 
                                                        data-doc-title="<?= htmlspecialchars($singleFile['file_name']) ?>"
                                                        data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                        data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                        data-doc-narasi="<?= htmlspecialchars($singleFile['narasi'] ?? '') ?>"
                                                        data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($singleFile, $doc, true)) ?>"
                                                        data-public-limit="<?= $sLimit ?>"
                                                        data-can-download="<?= $sCanDl ?>"
                                                        data-file-type="<?= htmlspecialchars($sType) ?>"
                                                        data-file-ext="<?= htmlspecialchars($sMeta['ext']) ?>"
                                                        title="Lihat Pratinjau Dokumen">
                                                    <i class="fas fa-eye me-1"></i> View
                                                </button>
                                                <?php if ($sCanDl === 1): ?>
                                                    <a href="<?= base_url($singleFile['file_path']) ?>" download 
                                                       class="btn btn-sm btn-outline-primary rounded-pill shadow-sm d-inline-flex align-items-center justify-content-center" 
                                                       style="width: 34px; height: 32px; padding: 0;" 
                                                       title="Unduh Berkas Asli">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= base_url('login?return_url=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')) ?>" 
                                                       class="btn btn-sm btn-outline-secondary rounded-pill shadow-sm d-inline-flex align-items-center justify-content-center" 
                                                       style="width: 34px; height: 32px; padding: 0;" 
                                                       title="Masuk dengan akun institusi untuk mengunduh">
                                                        <i class="fas fa-lock"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if ($hasLinks): ?>
                                        <?php 
                                        $isLoggedIn = is_user_logged_in();
                                        ?>
                                        <?php if ($linkCount > 1): ?>
                                            <div class="dropdown d-inline-block">
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 dropdown-toggle shadow-sm" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fab fa-google-drive me-1"></i> <?= $isKombinasi ? 'Drive (' . $linkCount . ')' : 'Tautan (' . $linkCount . ')' ?>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 rounded-3" style="min-width: 300px; max-width: min(92vw, 440px); width: max-content; font-size: 0.78rem;">
                                                    <li class="dropdown-header text-muted fw-bold px-2 py-1" style="font-size: 0.68rem;">PILIH TAUTAN DOKUMEN:</li>
                                                    <?php foreach ($gdriveLinks as $lIdx => $linkObj): 
                                                        $gUrl = $linkObj['url'];
                                                        $gNarasi = $linkObj['narasi'];
                                                        $gCanDl = $isLoggedIn ? 1 : (int)($linkObj['can_download_public'] ?? $doc['can_download_public'] ?? 0);
                                                        $canAccessLink = $isLoggedIn || $gCanDl === 1;
                                                    ?>
                                                        <li class="mb-1.5">
                                                            <button type="button" class="dropdown-item p-2 rounded-2 text-wrap text-start border-bottom border-light"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#pdfPreviewModal" 
                                                                    data-doc-id="<?= $doc['id'] ?>"
                                                                    data-is-link="1"
                                                                    data-link-url="<?= htmlspecialchars($gUrl) ?>" 
                                                                    data-doc-title="<?= htmlspecialchars($doc['nama_dokumen']) . ' (Tautan #' . ($lIdx + 1) . ')' ?>"
                                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                                    data-doc-narasi="<?= htmlspecialchars($gNarasi) ?>"
                                                                    data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($linkObj, $doc, true)) ?>"
                                                                    data-can-access="<?= $canAccessLink ? 1 : 0 ?>"
                                                                    data-can-download="<?= $gCanDl ?>">
                                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                                    <span class="d-flex align-items-center gap-1.5 fw-semibold text-primary text-truncate">
                                                                        <i class="fab fa-google-drive flex-shrink-0"></i>
                                                                        <span>Tautan GDrive #<?= $lIdx + 1 ?></span>
                                                                    </span>
                                                                    <?php if ($canAccessLink): ?>
                                                                        <span class="badge bg-light text-primary border flex-shrink-0" style="font-size: 0.65rem;">Lihat</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary flex-shrink-0" style="font-size: 0.65rem;"><i class="fas fa-lock me-0.5"></i> Terbatas</span>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <?= render_item_standar_badges($linkObj, $doc, false) ?>
                                                                <?php if (!empty($gNarasi)): ?>
                                                                    <div class="small text-muted bg-light p-1.5 rounded border border-light-subtle" style="font-size: 0.72rem; line-height: 1.45; white-space: pre-line; word-break: break-word;">
                                                                        <i class="fas fa-quote-left text-primary opacity-50 me-1"></i><?= htmlspecialchars($gNarasi) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </button>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php else: 
                                            $singleLink = $gdriveLinks[0];
                                            $sLinkCanDl = $isLoggedIn ? 1 : (int)($singleLink['can_download_public'] ?? $doc['can_download_public'] ?? 0);
                                            $canAccessSingle = $isLoggedIn || $sLinkCanDl === 1;
                                        ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#pdfPreviewModal" 
                                                    data-doc-id="<?= $doc['id'] ?>"
                                                    data-is-link="1"
                                                    data-link-url="<?= htmlspecialchars($singleLink['url']) ?>" 
                                                    data-doc-title="<?= htmlspecialchars($doc['nama_dokumen']) ?>"
                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                    data-doc-narasi="<?= htmlspecialchars($singleLink['narasi'] ?? '') ?>"
                                                    data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($singleLink, $doc, true)) ?>"
                                                    data-can-access="<?= $canAccessSingle ? 1 : 0 ?>"
                                                    data-can-download="<?= $sLinkCanDl ?>"
                                                    title="<?= htmlspecialchars($singleLink['narasi'] ?? '') ?>">
                                                <i class="fab fa-google-drive me-1"></i> <?= $isKombinasi ? 'GDrive' : 'Lihat' ?>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (!$hasFiles && !$hasLinks): ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
}
?>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
