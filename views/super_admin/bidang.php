<?php
/**
 * Super Admin & Kepala LPM: Master Standar (2026/2027+) & Bidang Mutu (< 2026/2027)
 * SPMI PPEPP UNIKA Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/admin_header.php';

$activeTab = ($activeTab ?? ($_GET['tab'] ?? '2026')) === 'legacy' ? 'legacy' : '2026';
$bidang2026List   = array_values(array_filter($bidangList ?? [], fn($b) => ($b['versi_skema'] ?? 'legacy') === '2026'));
$bidangLegacyList = array_values(array_filter($bidangList ?? [], fn($b) => ($b['versi_skema'] ?? 'legacy') !== '2026'));
$totalGroups2026  = array_sum(array_map(fn($b) => (int)($b['total_sub'] ?? 0), $bidang2026List));
$totalButir2026   = array_sum(array_map(fn($b) => (int)($b['total_butir'] ?? 0), $bidang2026List));
$canAction        = Auth::canActionLpmMenu('master_bidang');
?>

<div class="container-fluid p-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill bg-warning bg-opacity-10 text-warning small fw-bold mb-2">
                <i class="fas fa-sliders"></i> Kustomisasi Standar LPM
            </div>
            <h3 class="fw-bold text-dark-blue mb-1">Master Standar &amp; Bidang Mutu</h3>
            <p class="text-muted small mb-0">
                Kelola hierarki standar mutu untuk Skema Baru <strong>2026/2027+</strong> (Standar &rarr; Kelompok &rarr; Nomor &amp; Pernyataan) dan arsip Skema Lama <strong>&lt; 2026/2027</strong> (Bidang &rarr; Sub-Standar).
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($canAction): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-2xs fw-semibold" onclick="openAddButirModal(0, '', '')">
                    <i class="fas fa-list-check me-1"></i> Tambah Butir Standar 2026+
                </button>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm bg-scu-blue border-0 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBidang" onclick="resetBidangForm('<?= $activeTab ?>')">
                    <i class="fas fa-plus me-1"></i> <?= $activeTab === '2026' ? 'Tambah Standar Utama' : 'Tambah Bidang' ?>
                </button>
            <?php else: ?>
                <span class="badge bg-light text-muted border px-3 py-2 rounded-pill"><i class="fas fa-eye me-1"></i> Mode Lihat Saja</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Version Schema Tabs -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <ul class="nav nav-pills bg-white p-1.5 rounded-pill border shadow-2xs gap-1" id="masterStandarTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="<?= base_url('admin/bidang?tab=2026') ?>" class="nav-link rounded-pill px-3.5 py-2 fw-semibold small <?= $activeTab === '2026' ? 'active bg-scu-blue text-white shadow-2xs' : 'text-secondary' ?>">
                    <i class="fas fa-sparkles me-1.5"></i> Skema 2026/2027+ (Master Standar)
                    <span class="badge rounded-pill ms-1 <?= $activeTab === '2026' ? 'bg-white text-primary' : 'bg-light text-dark border' ?>"><?= count($bidang2026List) ?> Standar &bull; <?= $totalButir2026 ?> Butir</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="<?= base_url('admin/bidang?tab=legacy') ?>" class="nav-link rounded-pill px-3.5 py-2 fw-semibold small <?= $activeTab === 'legacy' ? 'active bg-scu-blue text-white shadow-2xs' : 'text-secondary' ?>">
                    <i class="fas fa-clock-rotate-left me-1.5"></i> Skema &lt; 2026/2027 (Master Bidang Lama)
                    <span class="badge rounded-pill ms-1 <?= $activeTab === 'legacy' ? 'bg-white text-primary' : 'bg-light text-dark border' ?>"><?= count($bidangLegacyList) ?> Bidang</span>
                </a>
            </li>
        </ul>
        <div class="text-muted small">
            <?php if ($activeTab === '2026'): ?>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1.5 rounded-pill">
                    <i class="fas fa-book-bookmark me-1"></i> <?= count($bidang2026List) ?> Standar Utama &bull; <?= $totalGroups2026 ?> Kelompok &bull; <?= $totalButir2026 ?> Butir Pernyataan
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($activeTab === '2026'): ?>
    <!-- ====================================================== -->
    <!-- TAB 1: MASTER STANDAR 2026/2027+                       -->
    <!-- ====================================================== -->
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
        <div class="alert alert-light border border-primary-subtle rounded-3 p-3 mb-3 small text-secondary d-flex align-items-start gap-2.5">
            <i class="fas fa-circle-info text-primary fa-lg mt-0.5"></i>
            <div>
                <strong class="text-dark-blue">Susunan Standar Skema 2026/2027 ke Atas:</strong>
                Dokumen mulai Tahun Akademik <strong>2026/2027</strong> mengacu pada 4 Standar Utama (<em>Standar Pendidikan, Standar Penelitian, Standar Pengabdian kepada Masyarakat, Standar Tambahan</em>), Kelompok (<em>Standar Luaran, Proses, Masukan</em> / 18 Standar Tambahan), serta <strong>Nomor &amp; Pernyataan Standar</strong>.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th style="width: 150px;">Kode Standar</th>
                        <th>Nama Standar Utama</th>
                        <th style="width: 240px;">Kelompok &amp; Butir Pernyataan</th>
                        <th>Keterangan</th>
                        <th class="text-center" style="width: 90px;">Status</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bidang2026List)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada Standar Utama Skema 2026/2027+ terdaftar.</td></tr>
                    <?php else: ?>
                        <?php $no26 = 1; foreach ($bidang2026List as $b): ?>
                            <tr id="bidang-row-<?= $b['id'] ?>" class="bidang-main-row">
                                <td class="text-center text-muted fw-semibold"><?= $no26++ ?></td>
                                <td>
                                    <span class="badge bg-indigo-subtle text-primary border border-primary-subtle font-monospace fw-bold" style="background:#EEF2FF !important;">
                                        <?= htmlspecialchars($b['kode_bidang'] ?: 'STD-'.$b['id']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark-blue"><?= htmlspecialchars($b['nama_bidang']) ?></div>
                                </td>
                                <td>
                                    <button type="button"
                                            class="btn btn-sm btn-sub-toggle rounded-pill px-3 py-1 text-primary border bg-light d-inline-flex align-items-center gap-2 fw-semibold"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#subCollapse_<?= $b['id'] ?>"
                                            aria-expanded="false"
                                            aria-controls="subCollapse_<?= $b['id'] ?>"
                                            id="toggleBtn_<?= $b['id'] ?>">
                                        <i class="fas fa-sitemap text-info"></i>
                                        <span><?= (int)$b['total_sub'] ?> Kelompok &bull; <?= (int)$b['total_butir'] ?> Butir</span>
                                        <i class="fas fa-chevron-down sub-chevron small text-secondary"></i>
                                    </button>
                                </td>
                                <td class="small text-muted" style="max-width: 280px;"><?= htmlspecialchars($b['deskripsi'] ?: '-') ?></td>
                                <td class="text-center">
                                    <?php if ($b['is_active']): ?>
                                        <span class="badge bg-success-subtle text-success border">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Non-Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($canAction): ?>
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2.5"
                                                data-bs-toggle="modal" data-bs-target="#modalBidang" title="Ubah Standar Utama"
                                                onclick="editBidang(<?= htmlspecialchars(json_encode($b)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="<?= base_url('admin/bidang/delete/' . $b['id']) ?>" method="POST" class="d-inline">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 btn-delete-confirm"
                                                    data-name="<?= htmlspecialchars($b['nama_bidang']) ?>" title="Hapus Standar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Collapsible Hierarchy (Kelompok -> Nomor Standar & Pernyataan) -->
                            <tr class="sub-collapse-row">
                                <td colspan="7" class="p-0 border-0">
                                    <div class="collapse p-3 p-md-4 bg-light-subtle border-start border-4 border-primary rounded-3 m-2 shadow-sm" id="subCollapse_<?= $b['id'] ?>">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0">
                                                    Rincian Kelompok &amp; Butir Standar: <span class="text-primary"><?= htmlspecialchars($b['nama_bidang']) ?></span>
                                                </h6>
                                                <small class="text-muted"><?= (int)$b['total_sub'] ?> Kelompok Standar &bull; <?= (int)$b['total_butir'] ?> Nomor &amp; Pernyataan Standar</small>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                <div class="input-group input-group-sm" style="width: 240px;">
                                                    <span class="input-group-text bg-white text-muted"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" placeholder="Cari nomor / pernyataan..." oninput="filterMasterButirTable(<?= $b['id'] ?>, this.value)">
                                                </div>
                                                <?php if ($canAction): ?>
                                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                                                        onclick="openAddSubBidang(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['nama_bidang'])) ?>', '2026')">
                                                    <i class="fas fa-folder-plus me-1"></i> Tambah Kelompok
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if (empty($b['sub_bidang'])): ?>
                                            <div class="text-center py-4 bg-white rounded-3 border text-muted small">Belum ada Kelompok Standar pada standar utama ini.</div>
                                        <?php else: ?>
                                            <div class="d-flex flex-column gap-3" id="butirAccordionWrap_<?= $b['id'] ?>">
                                                <?php foreach ($b['sub_bidang'] as $sub):
                                                    $butirs = $sub['butir_items'] ?? [];
                                                ?>
                                                    <div class="card border rounded-3 overflow-hidden shadow-2xs butir-group-card" data-bidang-id="<?= $b['id'] ?>">
                                                        <div class="card-header bg-white px-3 py-2.5 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill fw-bold" style="font-size:0.74rem;">
                                                                    <i class="fas fa-folder-open me-1"></i> <?= htmlspecialchars($sub['nama_sub_bidang']) ?>
                                                                </span>
                                                                <span class="badge bg-light text-muted border rounded-pill" style="font-size:0.7rem;"><?= count($butirs) ?> Butir</span>
                                                            </div>
                                                            <?php if ($canAction): ?>
                                                            <div class="d-flex align-items-center gap-1.5">
                                                                <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5 fw-semibold"
                                                                        onclick="openAddButirModal(<?= $sub['id'] ?>, '<?= htmlspecialchars(addslashes($b['nama_bidang'] . ' › ' . $sub['nama_sub_bidang'])) ?>', '')">
                                                                    <i class="fas fa-plus me-1"></i> Tambah Butir
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-outline-warning rounded-pill px-2" title="Ubah Kelompok"
                                                                        onclick='openEditSubBidang(<?= htmlspecialchars(json_encode($sub), ENT_QUOTES, "UTF-8") ?>, "<?= htmlspecialchars(addslashes($b['nama_bidang'])) ?>")'>
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                            </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover align-middle mb-0">
                                                                <thead class="table-light text-muted" style="font-size:0.74rem;">
                                                                    <tr>
                                                                        <th style="width: 90px;" class="ps-3">No. Standar</th>
                                                                        <th style="width: 210px;">Topik / Referensi Pasal</th>
                                                                        <th>Pernyataan Standar &amp; Indikator</th>
                                                                        <th class="text-center" style="width: 85px;">Status</th>
                                                                        <th class="text-center" style="width: 80px;">Dokumen</th>
                                                                        <?php if ($canAction): ?>
                                                                        <th class="text-center" style="width: 95px;">Aksi</th>
                                                                        <?php endif; ?>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php if (empty($butirs)): ?>
                                                                        <tr><td colspan="<?= $canAction ? 6 : 5 ?>" class="text-center py-3 text-muted small fst-italic">Belum ada butir pernyataan standar pada kelompok ini.</td></tr>
                                                                    <?php else: ?>
                                                                        <?php foreach ($butirs as $bt):
                                                                            $btSearch = strtolower(($bt['nomor_standar'] ?? '') . ' ' . ($bt['nama_topik'] ?? '') . ' ' . ($bt['pernyataan_standar'] ?? '') . ' ' . ($bt['indikator'] ?? '') . ' ' . ($bt['referensi_pasal'] ?? ''));
                                                                        ?>
                                                                            <tr class="butir-item-row" data-search-text="<?= htmlspecialchars($btSearch) ?>">
                                                                                <td class="ps-3">
                                                                                    <span class="badge text-white fw-bold px-2 py-1" style="background:#4F46E5; font-size:0.75rem;">
                                                                                        <?= htmlspecialchars($bt['nomor_standar']) ?>
                                                                                    </span>
                                                                                </td>
                                                                                <td style="font-size:0.76rem;">
                                                                                    <?php if (!empty($bt['nama_topik']) && strcasecmp($bt['nama_topik'], $sub['nama_sub_bidang']) !== 0): ?>
                                                                                        <div class="fw-semibold text-primary mb-0.5"><?= htmlspecialchars($bt['nama_topik']) ?></div>
                                                                                    <?php endif; ?>
                                                                                    <?php if (!empty($bt['referensi_pasal'])): ?>
                                                                                        <div class="text-muted"><i class="fas fa-scale-balanced me-1 opacity-75"></i><?= htmlspecialchars($bt['referensi_pasal']) ?></div>
                                                                                    <?php endif; ?>
                                                                                </td>
                                                                                <td style="font-size:0.79rem;">
                                                                                    <div class="text-dark fw-medium lh-sm"><?= nl2br(htmlspecialchars($bt['pernyataan_standar'])) ?></div>
                                                                                    <?php if (!empty($bt['indikator'])): ?>
                                                                                        <div class="text-muted mt-1 lh-sm" style="font-size:0.73rem;">
                                                                                            <strong>Indikator:</strong> <?= htmlspecialchars($bt['indikator']) ?>
                                                                                        </div>
                                                                                    <?php endif; ?>
                                                                                </td>
                                                                                <td class="text-center">
                                                                                    <?php if (!empty($bt['is_active'])): ?>
                                                                                        <span class="badge bg-success-subtle text-success border small">Aktif</span>
                                                                                    <?php else: ?>
                                                                                        <span class="badge bg-secondary-subtle text-secondary border small">Non-Aktif</span>
                                                                                    <?php endif; ?>
                                                                                </td>
                                                                                <td class="text-center">
                                                                                    <span class="badge bg-light text-dark border small"><?= (int)($bt['total_dokumen'] ?? 0) ?></span>
                                                                                </td>
                                                                                <?php if ($canAction): ?>
                                                                                <td class="text-center">
                                                                                    <div class="d-flex justify-content-center gap-1">
                                                                                        <button type="button" class="btn btn-xs btn-outline-warning rounded-pill px-2" title="Ubah Butir Standar"
                                                                                                onclick='openEditButirModal(<?= htmlspecialchars(json_encode($bt), ENT_QUOTES, "UTF-8") ?>, "<?= htmlspecialchars(addslashes($b['nama_bidang'] . ' › ' . $sub['nama_sub_bidang'])) ?>")'>
                                                                                            <i class="fas fa-edit"></i>
                                                                                        </button>
                                                                                        <form action="<?= base_url('admin/standar-butir/delete/' . $bt['id']) ?>" method="POST" class="d-inline">
                                                                                            <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 btn-delete-confirm"
                                                                                                    data-name="No. <?= htmlspecialchars($bt['nomor_standar']) ?>" title="Hapus Butir Standar">
                                                                                                <i class="fas fa-trash"></i>
                                                                                            </button>
                                                                                        </form>
                                                                                    </div>
                                                                                </td>
                                                                                <?php endif; ?>
                                                                            </tr>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php else: ?>
    <!-- ====================================================== -->
    <!-- TAB 2: MASTER BIDANG LAMA (< 2026/2027)               -->
    <!-- ====================================================== -->
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th style="width: 140px;">Kode Bidang</th>
                        <th>Nama Bidang</th>
                        <th style="width: 170px;">Standar</th>
                        <th>Deskripsi Standar</th>
                        <th class="text-center" style="width: 100px;">Status</th>
                        <th class="text-center" style="width: 90px;">Dokumen</th>
                        <th class="text-center" style="width: 130px;">Aksi Bidang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bidangLegacyList)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada bidang mutu terdaftar.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($bidangLegacyList as $b): ?>
                            <tr id="bidang-row-<?= $b['id'] ?>" class="bidang-main-row">
                                <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace fw-bold">
                                        <?= htmlspecialchars($b['kode_bidang'] ?: 'BIDANG-'.$b['id']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark-blue">
                                        <?= htmlspecialchars($b['nama_bidang']) ?>
                                        <?php if (($b['scope'] ?? 'universitas') === 'fakultas'): ?>
                                            <span class="badge bg-purple-subtle text-purple border border-purple-subtle ms-1" style="font-size: 0.65rem;">
                                                <i class="fas fa-sparkles me-1"></i>Khusus Fakultas <?= htmlspecialchars($b['kode_fakultas'] ?? '') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <button type="button"
                                            class="btn btn-sm btn-sub-toggle rounded-pill px-2.5 py-1 text-primary border bg-light d-inline-flex align-items-center gap-2 fw-semibold"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#subCollapse_<?= $b['id'] ?>"
                                            aria-expanded="false"
                                            aria-controls="subCollapse_<?= $b['id'] ?>"
                                            id="toggleBtn_<?= $b['id'] ?>">
                                        <i class="fas fa-sitemap text-info me-1"></i>
                                        <span><?= $b['total_sub'] ?> Standar</span>
                                        <i class="fas fa-chevron-down sub-chevron small ms-1 text-secondary"></i>
                                    </button>
                                </td>
                                <td class="small text-muted" style="max-width: 280px;"><?= htmlspecialchars($b['deskripsi'] ?: '-') ?></td>
                                <td class="text-center">
                                    <?php if ($b['is_active']): ?>
                                        <span class="badge bg-success-subtle text-success border">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Non-Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= $b['total_dokumen'] ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($canAction): ?>
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2.5"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalBidang"
                                                title="Ubah Bidang"
                                                onclick="editBidang(<?= htmlspecialchars(json_encode($b)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="<?= base_url('admin/bidang/delete/' . $b['id']) ?>" method="POST" class="d-inline">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 btn-delete-confirm"
                                                    data-name="<?= htmlspecialchars($b['nama_bidang']) ?>"
                                                    title="Hapus Bidang">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Collapsible Standar Row -->
                            <tr class="sub-collapse-row">
                                <td colspan="8" class="p-0 border-0">
                                    <div class="collapse p-3 p-md-4 bg-light-subtle border-start border-4 border-primary rounded-3 m-2 shadow-sm" id="subCollapse_<?= $b['id'] ?>">
                                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-circle">
                                                    <i class="fas fa-list-check"></i>
                                                </span>
                                                <div>
                                                    <h6 class="fw-bold text-dark mb-0">
                                                        Standar Mutu: <span class="text-primary"><?= htmlspecialchars($b['nama_bidang']) ?></span>
                                                    </h6>
                                                    <small class="text-muted">Total terdaftar: <?= $b['total_sub'] ?> standar mutu</small>
                                                </div>
                                            </div>
                                            <?php if ($canAction): ?>
                                            <button type="button"
                                                    class="btn btn-primary btn-sm rounded-pill px-3 bg-scu-blue border-0 shadow-xs"
                                                    onclick="openAddSubBidang(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['nama_bidang'])) ?>', 'legacy')">
                                                <i class="fas fa-plus me-1"></i> Tambah Standar
                                            </button>
                                            <?php endif; ?>
                                        </div>

                                        <div class="table-responsive bg-white rounded-3 border">
                                            <table class="table table-sm table-hover align-middle mb-0">
                                                <thead class="table-light text-muted small">
                                                    <tr>
                                                        <th style="width: 40px;" class="text-center">#</th>
                                                        <th style="width: 120px;">Kode</th>
                                                        <th>Nama Standar Mutu</th>
                                                        <th>Deskripsi / Ruang Lingkup</th>
                                                        <th class="text-center" style="width: 100px;">Status</th>
                                                        <th class="text-center" style="width: 90px;">Dokumen</th>
                                                        <th class="text-center" style="width: 110px;">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($b['sub_bidang'])): ?>
                                                        <tr>
                                                            <td colspan="7" class="text-center py-4 text-muted small">
                                                                <i class="fas fa-folder-open fa-2x text-secondary opacity-50 mb-2 d-block"></i>
                                                                Belum ada standar mutu untuk bidang ini.<br>
                                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3 mt-2"
                                                                        onclick="openAddSubBidang(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['nama_bidang'])) ?>', 'legacy')">
                                                                    <i class="fas fa-plus me-1"></i> Tambah Standar Sekarang
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php $sNo = 1; foreach ($b['sub_bidang'] as $sub): ?>
                                                            <tr>
                                                                <td class="text-center text-muted small"><?= $sNo++ ?></td>
                                                                <td>
                                                                    <span class="badge bg-light text-dark border font-monospace fw-bold small">
                                                                        <?= htmlspecialchars($sub['kode_sub_bidang'] ?: '-') ?>
                                                                    </span>
                                                                </td>
                                                                <td class="fw-semibold text-dark small">
                                                                    <?= htmlspecialchars($sub['nama_sub_bidang']) ?>
                                                                    <?php if (($sub['scope'] ?? 'universitas') === 'fakultas'): ?>
                                                                        <span class="badge bg-purple-subtle text-purple border border-purple-subtle ms-1" style="font-size: 0.65rem;">
                                                                            Fakultas <?= htmlspecialchars($sub['kode_fakultas'] ?? '') ?>
                                                                        </span>
                                                                    <?php elseif (($sub['scope'] ?? 'universitas') === 'prodi'): ?>
                                                                        <span class="badge bg-info-subtle text-info border border-info-subtle ms-1" style="font-size: 0.65rem;">
                                                                            Prodi <?= htmlspecialchars($sub['nama_prodi'] ?? '') ?>
                                                                        </span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="small text-muted" style="max-width: 320px;">
                                                                    <?= htmlspecialchars($sub['deskripsi'] ?: '-') ?>
                                                                </td>
                                                                <td class="text-center">
                                                                    <?php if ($sub['is_active']): ?>
                                                                        <span class="badge bg-success-subtle text-success border small">Aktif</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary-subtle text-secondary border small">Non-Aktif</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="badge bg-light text-secondary border small"><?= $sub['total_dokumen'] ?></span>
                                                                </td>
                                                                <td class="text-center">
                                                                    <?php if ($canAction): ?>
                                                                    <div class="d-flex justify-content-center gap-1">
                                                                        <button type="button" class="btn btn-xs btn-outline-warning rounded-pill px-2"
                                                                                title="Ubah Standar"
                                                                                onclick='openEditSubBidang(<?= htmlspecialchars(json_encode($sub), ENT_QUOTES, 'UTF-8') ?>, "<?= htmlspecialchars(addslashes($b['nama_bidang'])) ?>")'>
                                                                            <i class="fas fa-edit"></i>
                                                                        </button>
                                                                        <form action="<?= base_url('admin/sub-bidang/delete/' . $sub['id']) ?>" method="POST" class="d-inline">
                                                                            <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 btn-delete-sub-confirm"
                                                                                    data-name="<?= htmlspecialchars($sub['nama_sub_bidang']) ?>"
                                                                                    data-docs="<?= $sub['total_dokumen'] ?>"
                                                                                    title="Hapus Standar">
                                                                                <i class="fas fa-trash"></i>
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                    <?php else: ?>
                                                                    <span class="text-muted small">-</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal: Tambah/Edit Bidang / Standar Utama -->
<div class="modal fade" id="modalBidang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('admin/bidang/save') ?>" method="POST">
                <input type="hidden" name="id" id="bidang_id" value="">
                <input type="hidden" name="versi_skema" id="bidang_versi_skema" value="<?= $activeTab ?>">

                <div class="modal-header bg-dark-blue text-white">
                    <h5 class="modal-title fs-6 fw-bold mb-0 text-white" id="modalBidangTitle">Tambah Standar / Bidang</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="kode_bidang" class="form-label fw-semibold small text-secondary">Kode Singkat (Opsional)</label>
                        <input type="text" class="form-control" id="kode_bidang" name="kode_bidang" placeholder="Contoh: STD_PENDIDIKAN atau PENDIDIKAN">
                    </div>
                    <div class="mb-3">
                        <label for="nama_bidang" class="form-label fw-semibold small text-secondary">Nama Standar Utama / Bidang Mutu *</label>
                        <input type="text" class="form-control" id="nama_bidang" name="nama_bidang" placeholder="Contoh: Standar Pendidikan" required>
                    </div>
                    <div class="mb-3">
                        <label for="bidang_deskripsi" class="form-label fw-semibold small text-secondary">Deskripsi &amp; Ruang Lingkup</label>
                        <textarea class="form-control" id="bidang_deskripsi" name="deskripsi" rows="3" placeholder="Penjelasan standar / bidang..."></textarea>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="bidang_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="bidang_is_active">Aktifkan dalam pilihan formulir dokumen</label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 rounded-pill bg-scu-blue border-0 fw-bold">
                        <i class="fas fa-save me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Tambah/Edit Kelompok Standar (2026+) / Sub-Standar (Legacy) -->
<div class="modal fade" id="modalSubBidang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('admin/sub-bidang/save') ?>" method="POST">
                <input type="hidden" name="id" id="sub_id" value="">

                <div class="modal-header bg-dark-blue text-white">
                    <div>
                        <h5 class="modal-title fs-6 fw-bold mb-0 text-white" id="modalSubBidangTitle">Tambah Kelompok / Standar Mutu</h5>
                        <small class="text-white text-opacity-75" id="modalSubBidangSubtitle">Induk: -</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="sub_bidang_id" class="form-label fw-semibold small text-secondary">Standar Utama / Bidang Induk *</label>
                        <select class="form-select" id="sub_bidang_id" name="bidang_id" required>
                            <?php foreach ($bidangList as $bOpt): ?>
                                <option value="<?= $bOpt['id'] ?>">[<?= ($bOpt['versi_skema'] ?? 'legacy') === '2026' ? '2026+' : 'Lama' ?>] <?= htmlspecialchars($bOpt['nama_bidang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="kode_sub_bidang" class="form-label fw-semibold small text-secondary">Kode Singkat (Opsional)</label>
                        <input type="text" class="form-control" id="kode_sub_bidang" name="kode_sub_bidang" placeholder="Contoh: KLP_PENDIDIKAN_LUARAN">
                    </div>
                    <div class="mb-3">
                        <label for="nama_sub_bidang" class="form-label fw-semibold small text-secondary">Nama Kelompok / Sub-Standar *</label>
                        <input type="text" class="form-control" id="nama_sub_bidang" name="nama_sub_bidang" placeholder="Contoh: Standar Luaran atau Standar Keuangan" required>
                    </div>
                    <div class="mb-3">
                        <label for="sub_deskripsi" class="form-label fw-semibold small text-secondary">Deskripsi &amp; Ruang Lingkup</label>
                        <textarea class="form-control" id="sub_deskripsi" name="deskripsi" rows="3" placeholder="Penjelasan kelompok / standar..."></textarea>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="sub_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="sub_is_active">Aktifkan pada pilihan formulir dokumen</label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 rounded-pill bg-scu-blue border-0 fw-bold">
                        <i class="fas fa-save me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Tambah/Edit Butir Pernyataan Standar 2026/2027+ -->
<div class="modal fade" id="modalButirStandar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="<?= base_url('admin/standar-butir/save') ?>" method="POST">
                <input type="hidden" name="id" id="butir_id" value="">

                <div class="modal-header bg-dark-blue text-white">
                    <div>
                        <h5 class="modal-title fs-6 fw-bold mb-0 text-white" id="modalButirTitle">Tambah Butir Standar 2026/2027+</h5>
                        <small class="text-white text-opacity-75" id="modalButirSubtitle">Standar › Kelompok Standar</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="butir_sub_bidang_id" class="form-label fw-semibold small text-secondary">Standar &amp; Kelompok Standar *</label>
                            <select class="form-select" id="butir_sub_bidang_id" name="sub_bidang_id" required>
                                <option value="">-- Pilih Kelompok Standar --</option>
                                <?php foreach ($bidang2026List as $b26): ?>
                                    <optgroup label="<?= htmlspecialchars($b26['nama_bidang']) ?>">
                                        <?php foreach ($b26['sub_bidang'] ?? [] as $sb26): ?>
                                            <option value="<?= $sb26['id'] ?>"><?= htmlspecialchars($b26['nama_bidang'] . ' › ' . $sb26['nama_sub_bidang']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="butir_nomor_standar" class="form-label fw-semibold small text-secondary">Nomor Standar *</label>
                            <input type="text" class="form-control" id="butir_nomor_standar" name="nomor_standar" placeholder="Contoh: 1.1 atau 1*" required>
                        </div>
                        <div class="col-md-6">
                            <label for="butir_nama_topik" class="form-label fw-semibold small text-secondary">Topik / Kategori Tabel (Opsional)</label>
                            <input type="text" class="form-control" id="butir_nama_topik" name="nama_topik" placeholder="Contoh: Standar Kompetensi Lulusan">
                        </div>
                        <div class="col-md-6">
                            <label for="butir_referensi_pasal" class="form-label fw-semibold small text-secondary">Referensi Pasal / Acuan (Opsional)</label>
                            <input type="text" class="form-control" id="butir_referensi_pasal" name="referensi_pasal" placeholder="Contoh: Pasal 8 ayat 2 dan ayat 5">
                        </div>
                        <div class="col-12">
                            <label for="butir_pernyataan" class="form-label fw-semibold small text-secondary">Pernyataan Standar *</label>
                            <textarea class="form-control" id="butir_pernyataan" name="pernyataan_standar" rows="3" placeholder="Tuliskan pernyataan standar lengkap..." required></textarea>
                        </div>
                        <div class="col-12">
                            <label for="butir_indikator" class="form-label fw-semibold small text-secondary">Indikator Ketercapaian (Opsional)</label>
                            <textarea class="form-control" id="butir_indikator" name="indikator" rows="2" placeholder="Tuliskan indikator pengukuran standar..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="butir_strategi" class="form-label fw-semibold small text-secondary">Strategi Pemenuhan (Opsional)</label>
                            <textarea class="form-control" id="butir_strategi" name="strategi_pemenuhan" rows="2" placeholder="Strategi pemenuhan..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="butir_pj" class="form-label fw-semibold small text-secondary">Penanggung Jawab (Opsional)</label>
                            <input type="text" class="form-control" id="butir_pj" name="penanggung_jawab" placeholder="Contoh: Wakil Rektor Bidang Akademik / Dekan / Kaprodi">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="butir_is_active" name="is_active" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="butir_is_active">Aktifkan butir standar ini pada formulir unggah 2026/2027+</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 rounded-pill bg-scu-blue border-0 fw-bold">
                        <i class="fas fa-save me-1"></i> Simpan Butir Standar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.btn-sub-toggle {
    transition: all 0.2s ease-in-out;
}
.btn-sub-toggle:hover {
    background-color: #EBF3FF !important;
    border-color: #002B66 !important;
}
.btn-sub-toggle[aria-expanded="true"] {
    background-color: #002B66 !important;
    color: #fff !important;
    border-color: #002B66 !important;
}
.btn-sub-toggle[aria-expanded="true"] .text-info,
.btn-sub-toggle[aria-expanded="true"] .sub-chevron {
    color: #fff !important;
}
.btn-sub-toggle[aria-expanded="true"] .sub-chevron {
    transform: rotate(180deg);
}
.sub-chevron {
    transition: transform 0.25s ease-in-out;
}
</style>

<script>
function resetBidangForm(versi = '2026') {
    const is2026 = (versi === '2026');
    document.getElementById('modalBidangTitle').textContent = is2026 ? 'Tambah Standar Utama (2026/2027+)' : 'Tambah Bidang Mutu (< 2026/2027)';
    document.getElementById('bidang_id').value = '';
    document.getElementById('bidang_versi_skema').value = is2026 ? '2026' : 'legacy';
    document.getElementById('kode_bidang').value = '';
    document.getElementById('nama_bidang').value = '';
    document.getElementById('bidang_deskripsi').value = '';
    document.getElementById('bidang_is_active').checked = true;
}

function editBidang(data) {
    document.getElementById('modalBidangTitle').textContent = 'Ubah ' + ((data.versi_skema === '2026') ? 'Standar Utama' : 'Bidang Mutu');
    document.getElementById('bidang_id').value = data.id;
    document.getElementById('bidang_versi_skema').value = data.versi_skema || 'legacy';
    document.getElementById('kode_bidang').value = data.kode_bidang || '';
    document.getElementById('nama_bidang').value = data.nama_bidang;
    document.getElementById('bidang_deskripsi').value = data.deskripsi || '';
    document.getElementById('bidang_is_active').checked = data.is_active == 1;
}

function openAddSubBidang(bidangId, bidangNama, versi = 'legacy') {
    document.getElementById('modalSubBidangTitle').textContent = (versi === '2026') ? 'Tambah Kelompok Standar' : 'Tambah Standar Mutu';
    document.getElementById('modalSubBidangSubtitle').textContent = 'Induk: ' + bidangNama;
    document.getElementById('sub_id').value = '';
    document.getElementById('sub_bidang_id').value = bidangId;
    document.getElementById('kode_sub_bidang').value = '';
    document.getElementById('nama_sub_bidang').value = '';
    document.getElementById('sub_deskripsi').value = '';
    document.getElementById('sub_is_active').checked = true;
    new bootstrap.Modal(document.getElementById('modalSubBidang')).show();
}

function openEditSubBidang(subData, bidangNama) {
    document.getElementById('modalSubBidangTitle').textContent = (subData.versi_skema === '2026') ? 'Ubah Kelompok Standar' : 'Ubah Standar Mutu';
    document.getElementById('modalSubBidangSubtitle').textContent = 'Induk: ' + bidangNama;
    document.getElementById('sub_id').value = subData.id;
    document.getElementById('sub_bidang_id').value = subData.bidang_id;
    document.getElementById('kode_sub_bidang').value = subData.kode_sub_bidang || '';
    document.getElementById('nama_sub_bidang').value = subData.nama_sub_bidang;
    document.getElementById('sub_deskripsi').value = subData.deskripsi || '';
    document.getElementById('sub_is_active').checked = subData.is_active == 1;
    new bootstrap.Modal(document.getElementById('modalSubBidang')).show();
}

function openAddButirModal(subId, subtitleText) {
    document.getElementById('modalButirTitle').textContent = 'Tambah Butir Pernyataan Standar 2026+';
    document.getElementById('modalButirSubtitle').textContent = subtitleText || 'Pilih kelompok standar induk';
    document.getElementById('butir_id').value = '';
    document.getElementById('butir_sub_bidang_id').value = subId > 0 ? String(subId) : '';
    document.getElementById('butir_nomor_standar').value = '';
    document.getElementById('butir_nama_topik').value = '';
    document.getElementById('butir_referensi_pasal').value = '';
    document.getElementById('butir_pernyataan').value = '';
    document.getElementById('butir_indikator').value = '';
    document.getElementById('butir_strategi').value = '';
    document.getElementById('butir_pj').value = '';
    document.getElementById('butir_is_active').checked = true;
    new bootstrap.Modal(document.getElementById('modalButirStandar')).show();
}

function openEditButirModal(bt, subtitleText) {
    document.getElementById('modalButirTitle').textContent = 'Ubah Butir Standar No. ' + (bt.nomor_standar || '');
    document.getElementById('modalButirSubtitle').textContent = subtitleText || '';
    document.getElementById('butir_id').value = bt.id || '';
    document.getElementById('butir_sub_bidang_id').value = bt.sub_bidang_id ? String(bt.sub_bidang_id) : '';
    document.getElementById('butir_nomor_standar').value = bt.nomor_standar || '';
    document.getElementById('butir_nama_topik').value = bt.nama_topik || '';
    document.getElementById('butir_referensi_pasal').value = bt.referensi_pasal || '';
    document.getElementById('butir_pernyataan').value = bt.pernyataan_standar || '';
    document.getElementById('butir_indikator').value = bt.indikator || '';
    document.getElementById('butir_strategi').value = bt.strategi_pemenuhan || '';
    document.getElementById('butir_pj').value = bt.penanggung_jawab || '';
    document.getElementById('butir_is_active').checked = (parseInt(bt.is_active ?? 1) === 1);
    new bootstrap.Modal(document.getElementById('modalButirStandar')).show();
}

function filterMasterButirTable(bidangId, query) {
    query = (query || '').toLowerCase().trim();
    const wrap = document.getElementById('butirAccordionWrap_' + bidangId);
    if (!wrap) return;
    wrap.querySelectorAll('.butir-group-card').forEach(card => {
        let visibleCount = 0;
        card.querySelectorAll('.butir-item-row').forEach(row => {
            const hay = row.getAttribute('data-search-text') || '';
            const match = query === '' || hay.includes(query);
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });
        card.style.display = (query === '' || visibleCount > 0) ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const hash = window.location.hash;
    if (hash && hash.startsWith('#bidang-')) {
        const bId = hash.replace('#bidang-', '');
        const collapseEl = document.getElementById('subCollapse_' + bId);
        if (collapseEl) {
            new bootstrap.Collapse(collapseEl, { toggle: true });
            const mainRow = document.getElementById('bidang-row-' + bId);
            if (mainRow) {
                setTimeout(() => mainRow.scrollIntoView({ behavior: 'smooth', block: 'center' }), 200);
            }
        }
    }

    document.querySelectorAll('.btn-delete-sub-confirm').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            const itemName = this.getAttribute('data-name') || 'standar ini';
            const docsCount = parseInt(this.getAttribute('data-docs') || '0', 10);

            if (docsCount > 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Tidak Dapat Menghapus',
                        text: `Standar "${itemName}" masih digunakan oleh ${docsCount} dokumen aktif. Anda dapat mengubah statusnya menjadi 'Non-Aktif' jika tidak ingin digunakan lagi.`,
                        icon: 'warning',
                        confirmButtonColor: '#002B66',
                        confirmButtonText: '<i class="fas fa-check me-1"></i> Mengerti'
                    });
                } else {
                    alert(`Tidak dapat menghapus: Standar "${itemName}" masih digunakan oleh ${docsCount} dokumen aktif.`);
                }
                return;
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Konfirmasi Penghapusan',
                    text: `Apakah Anda yakin ingin menghapus standar "${itemName}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#64748B',
                    confirmButtonText: '<i class="fas fa-trash me-1"></i> Ya, Hapus',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                });
            } else if (confirm(`Apakah Anda yakin ingin menghapus "${itemName}"?`)) {
                form.submit();
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
