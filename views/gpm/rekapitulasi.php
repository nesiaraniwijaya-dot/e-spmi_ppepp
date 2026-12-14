<?php
/**
 * View: Rekapitulasi Gabungan Matriks 5 Siklus PPEPP & Status Review (Khusus Fakultas & Prodi Naungan GPM)
 * SPMI PPEPP UNIKA Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/admin_header.php';

$taQuery = ($currentTa !== '' && $currentTa !== 'Semua') ? ('&tahun_akademik=' . urlencode($currentTa)) : '';

// Hitung agregat KPI gabungan Dekanat + Prodi Binaan pada fakultas ini
$grandTotal        = (int)($fakultasSummary['total_dokumen_fakultas'] ?? 0);
$grandP1           = (int)($fakultasSummary['p1_count'] ?? 0);
$grandP2           = (int)($fakultasSummary['p2_count'] ?? 0);
$grandE            = (int)($fakultasSummary['e_count'] ?? 0);
$grandP3           = (int)($fakultasSummary['p3_count'] ?? 0);
$grandP4           = (int)($fakultasSummary['p4_count'] ?? 0);
$grandMenungguGpm  = (int)($fakultasSummary['menunggu_gpm_count'] ?? 0);
$grandRevisi       = (int)($fakultasSummary['revisi_count'] ?? 0);
$grandMenungguLpm  = (int)($fakultasSummary['menunggu_lpm_count'] ?? 0);
$grandSesuai       = (int)($fakultasSummary['sesuai_count'] ?? 0);

foreach ($prodiSummaries as $ps) {
    $grandTotal       += (int)($ps['total_dokumen'] ?? 0);
    $grandP1          += (int)($ps['p1_count'] ?? 0);
    $grandP2          += (int)($ps['p2_count'] ?? 0);
    $grandE           += (int)($ps['e_count'] ?? 0);
    $grandP3          += (int)($ps['p3_count'] ?? 0);
    $grandP4          += (int)($ps['p4_count'] ?? 0);
    $grandMenungguGpm += (int)($ps['menunggu_gpm_count'] ?? 0);
    $grandRevisi      += (int)($ps['revisi_count'] ?? 0);
    $grandMenungguLpm += (int)($ps['menunggu_lpm_count'] ?? 0);
    $grandSesuai      += (int)($ps['sesuai_count'] ?? 0);
}
$grandPct = $grandTotal > 0 ? round(($grandSesuai / $grandTotal) * 100) : 0;

// Filter tampilan Dekanat & Prodi sesuai filter UI
$qLower = strtolower(trim($currentSearch ?? ''));
$showFakultas = ($currentType === 'all' || $currentType === 'fakultas');
if ($showFakultas && $qLower !== '') {
    $fakText = strtolower(($fakultasSummary['nama_fakultas'] ?? '') . ' ' . ($fakultasSummary['kode_fakultas'] ?? '') . ' ' . ($fakultasSummary['nama_dekan'] ?? '') . ' dekanat');
    if (strpos($fakText, $qLower) === false) {
        $showFakultas = false;
    }
}

$filteredProdis = [];
if ($currentType === 'all' || $currentType === 'prodi') {
    foreach ($prodiSummaries as $ps) {
        if ($qLower !== '') {
            $pText = strtolower(($ps['nama_prodi'] ?? '') . ' ' . ($ps['kode_prodi'] ?? '') . ' ' . ($ps['jenjang'] ?? '') . ' ' . ($ps['nama_kaprodi'] ?? ''));
            if (strpos($pText, $qLower) === false) {
                continue;
            }
        }
        $filteredProdis[] = $ps;
    }
}

$jenjangColors = [
    'S1'      => 'background: #1E3E62; color: #FBBF24;',
    'S2'      => 'background: #4338CA; color: #FFFFFF;',
    'S3'      => 'background: #6D28D9; color: #FFFFFF;',
    'D3'      => 'background: #0F766E; color: #FFFFFF;',
    'Profesi' => 'background: #047857; color: #FFFFFF;',
];
?>

<div class="container-fluid p-0 admin-container">

    <!-- Header Banner -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
        <div class="flex-grow-1 min-w-0">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill small fw-bold mb-2" style="background: #FAF5FF; color: #7C3AED; border: 1px solid #E9D5FF;">
                <i class="fas fa-shield-halved text-purple"></i>
                <span>GPM <?= htmlspecialchars($fakultas['nama_fakultas']) ?> &bull; Rekapitulasi Khusus Naungan</span>
            </div>
            <h3 class="fw-bold text-dark-blue mb-1">Rekapitulasi Unit &amp; Distribusi Siklus PPEPP</h3>
            <p class="text-muted small mb-0">Matriks pemenuhan 5 siklus PPEPP (P1–P4) sekaligus rekap status review (GPM hingga pengesahan LPM) untuk Dekanat dan <?= count($prodiSummaries) ?> Program Studi binaan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= base_url('gpm/monitoring-kinerja?tahun_akademik=' . urlencode($currentTa)) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 py-2 fw-semibold shadow-2xs d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-chart-line"></i>
                <span>Monitoring Kinerja Unit</span>
            </a>
            <a href="<?= base_url('gpm/dokumen' . ($currentTa !== 'Semua' ? ('?tahun_akademik=' . urlencode($currentTa)) : '')) ?>" class="btn btn-primary bg-scu-blue border-0 btn-sm rounded-pill px-3 py-2 fw-semibold shadow-2xs d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-folder-open"></i>
                <span>Review Dokumen Mutu</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form action="<?= base_url('gpm/rekapitulasi') ?>" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-building-columns me-1"></i> Ruang Lingkup Fakultas</label>
                <div class="form-control form-control-sm rounded-3 bg-light text-dark fw-semibold text-truncate">
                    <?= htmlspecialchars($fakultas['nama_fakultas']) ?><?= !empty($fakultas['kode_fakultas']) ? ' (' . htmlspecialchars($fakultas['kode_fakultas']) . ')' : '' ?>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="far fa-calendar-alt me-1"></i> Tahun Akademik</label>
                <select name="tahun_akademik" class="form-select form-select-sm rounded-3">
                    <option value="Semua" <?= $currentTa === 'Semua' ? 'selected' : '' ?>>Semua Periode</option>
                    <?php foreach ($academicYears as $ay): ?>
                        <option value="<?= htmlspecialchars($ay) ?>" <?= $currentTa === $ay ? 'selected' : '' ?>>TA <?= htmlspecialchars($ay) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-layer-group me-1"></i> Satuan Kerja</label>
                <select name="target_type" class="form-select form-select-sm rounded-3">
                    <option value="all" <?= $currentType === 'all' ? 'selected' : '' ?>>Semua Unit</option>
                    <option value="fakultas" <?= $currentType === 'fakultas' ? 'selected' : '' ?>>Dekanat Fakultas</option>
                    <option value="prodi" <?= $currentType === 'prodi' ? 'selected' : '' ?>>Program Studi</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-search me-1"></i> Cari Unit / Pimpinan</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" class="form-control rounded-start-3" placeholder="Nama Prodi, Kode, atau Pimpinan..." value="<?= htmlspecialchars($currentSearch) ?>">
                    <button type="submit" class="btn btn-primary rounded-end-3 px-3">
                        <i class="fas fa-filter"></i> Terapkan
                    </button>
                    <?php if ($currentTa !== 'Semua' || $currentType !== 'all' || $currentSearch !== ''): ?>
                        <a href="<?= base_url('gpm/rekapitulasi') ?>" class="btn btn-outline-secondary ms-1 rounded-3" title="Reset Filter">
                            <i class="fas fa-rotate-left"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Top KPI Metrics Banner -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="text-muted small fw-semibold mb-1" style="font-size: 0.7rem; text-transform: uppercase;">Total Dokumen</div>
                <div class="fs-4 fw-extrabold text-primary mb-0"><?= number_format($grandTotal) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">P1: <?= $grandP1 ?> &bull; P2: <?= $grandP2 ?> &bull; E: <?= $grandE ?> &bull; P3: <?= $grandP3 ?> &bull; P4: <?= $grandP4 ?></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 border-start border-4 border-primary">
                <div class="text-primary small fw-semibold mb-1" style="font-size: 0.7rem; text-transform: uppercase;">Menunggu GPM</div>
                <div class="fs-4 fw-extrabold text-primary mb-0"><?= number_format($grandMenungguGpm) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Antrean telaah GPM</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 border-start border-4 border-danger">
                <div class="text-danger small fw-semibold mb-1" style="font-size: 0.7rem; text-transform: uppercase;">Dalam Revisi</div>
                <div class="fs-4 fw-extrabold text-danger mb-0"><?= number_format($grandRevisi) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Revisi GPM / LPM</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 border-start border-4 border-info">
                <div class="text-info-emphasis small fw-semibold mb-1" style="font-size: 0.7rem; text-transform: uppercase;">Menunggu LPM</div>
                <div class="fs-4 fw-extrabold text-info-emphasis mb-0"><?= number_format($grandMenungguLpm) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Lolos telaah GPM</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 border-start border-4 border-success">
                <div class="text-success small fw-semibold mb-1" style="font-size: 0.7rem; text-transform: uppercase;">Disahkan (Sesuai)</div>
                <div class="fs-4 fw-extrabold text-success mb-0"><?= number_format($grandSesuai) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Telah disetujui LPM</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-flex flex-column justify-content-center">
                <div class="d-flex justify-content-between align-items-center mb-1.5">
                    <span class="small fw-bold text-dark-blue" style="font-size: 0.74rem;">Kepatuhan</span>
                    <span class="small fw-extrabold text-success fs-6"><?= $grandPct ?>%</span>
                </div>
                <div class="progress" style="height: 8px; border-radius: 8px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= $grandPct ?>%" aria-valuenow="<?= $grandPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="text-muted mt-1" style="font-size: 0.68rem;">Rasio Sesuai / Total</div>
            </div>
        </div>
    </div>

    <!-- SECTION 1: DEKANAT TINGKAT FAKULTAS -->
    <?php if ($showFakultas): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold text-dark-blue mb-0.5 d-flex align-items-center gap-2">
                    <i class="fas fa-landmark text-primary"></i>
                    <span>Rekapitulasi Tingkat Fakultas (Dekanat)</span>
                </h5>
                <p class="text-muted small mb-0">Distribusi 5 siklus PPEPP &amp; status verifikasi dokumen level fakultas (TA: <?= htmlspecialchars($currentTa) ?>).</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('gpm/monitoring-kinerja/cetak/fakultas/' . (int)$fakultasSummary['id'] . '?tahun_akademik=' . urlencode($currentTa)) ?>" target="_blank" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 fw-semibold text-nowrap">
                    <i class="fas fa-print me-1"></i> Softfile Rapor
                </a>
                <a href="<?= base_url('gpm/dokumen?unit=fakultas' . $taQuery) ?>" class="btn btn-xs btn-outline-primary rounded-pill px-3 py-1 fw-semibold text-nowrap">
                    <i class="fas fa-folder-open me-1"></i> Buka Dokumen Dekanat
                </a>
            </div>
        </div>

        <div class="table-responsive rounded-3 border">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.82rem;">
                <thead class="table-light text-center align-middle">
                    <tr>
                        <th rowspan="2" style="width: 24%;" class="text-start ps-3">Fakultas &amp; Dekan</th>
                        <th colspan="6" class="bg-primary text-white py-1">Distribusi Siklus PPEPP</th>
                        <th colspan="5" class="bg-dark text-white py-1">Rekapitulasi Status Review</th>
                        <th rowspan="2" style="width: 10%;">Aksi</th>
                    </tr>
                    <tr class="small text-muted" style="font-size: 0.72rem;">
                        <th class="text-primary">P1</th>
                        <th class="text-success">P2</th>
                        <th class="text-warning-emphasis">E</th>
                        <th class="text-purple">P3</th>
                        <th class="text-info-emphasis">P4</th>
                        <th>Total</th>
                        <th class="text-primary" title="Menunggu Review GPM">GPM</th>
                        <th class="text-danger" title="Dalam Revisi Unit">Revisi</th>
                        <th class="text-info-emphasis" title="Menunggu Review LPM">LPM</th>
                        <th class="text-success" title="Disahkan Sesuai">Sesuai</th>
                        <th>%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totFak = (int)($fakultasSummary['total_dokumen_fakultas'] ?? 0);
                    $appFak = (int)($fakultasSummary['sesuai_count'] ?? 0);
                    $pctFak = $totFak > 0 ? round(($appFak / $totFak) * 100) : 0;
                    ?>
                    <tr class="text-center">
                        <td class="text-start ps-3">
                            <div class="fw-bold text-dark-blue"><?= htmlspecialchars($fakultasSummary['nama_fakultas']) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                <span class="badge bg-light text-dark border font-monospace me-1"><?= htmlspecialchars($fakultasSummary['kode_fakultas']) ?></span>
                                <span>Dekan: <?= htmlspecialchars($fakultasSummary['nama_dekan'] ?: '-') ?></span>
                            </div>
                        </td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&siklus=penetapan' . $taQuery) ?>" class="badge badge-penetapan text-decoration-none"><?= (int)($fakultasSummary['p1_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&siklus=pelaksanaan' . $taQuery) ?>" class="badge badge-pelaksanaan text-decoration-none"><?= (int)($fakultasSummary['p2_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&siklus=evaluasi' . $taQuery) ?>" class="badge badge-evaluasi text-decoration-none"><?= (int)($fakultasSummary['e_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&siklus=pengendalian' . $taQuery) ?>" class="badge badge-pengendalian text-decoration-none"><?= (int)($fakultasSummary['p3_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&siklus=peningkatan' . $taQuery) ?>" class="badge badge-peningkatan text-decoration-none"><?= (int)($fakultasSummary['p4_count'] ?? 0) ?></a></td>
                        <td class="fw-bold text-dark-blue"><?= $totFak ?></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&status_review=menunggu_review_gpm' . $taQuery) ?>" class="badge bg-primary-subtle text-primary border text-decoration-none"><?= (int)($fakultasSummary['menunggu_gpm_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&status_review=perlu_perbaikan' . $taQuery) ?>" class="badge bg-danger-subtle text-danger border text-decoration-none"><?= (int)($fakultasSummary['revisi_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&status_review=menunggu_review_lpm' . $taQuery) ?>" class="badge bg-info-subtle text-info-emphasis border text-decoration-none"><?= (int)($fakultasSummary['menunggu_lpm_count'] ?? 0) ?></a></td>
                        <td><a href="<?= base_url('gpm/dokumen?unit=fakultas&status_review=sesuai' . $taQuery) ?>" class="badge bg-success-subtle text-success border text-decoration-none"><?= $appFak ?></a></td>
                        <td class="fw-bold <?= $pctFak >= 80 ? 'text-success' : ($pctFak >= 50 ? 'text-warning-emphasis' : 'text-danger') ?>"><?= $pctFak ?>%</td>
                        <td>
                            <a href="<?= base_url('gpm/dokumen?unit=fakultas' . $taQuery) ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold text-nowrap">
                                <i class="fas fa-folder-open me-1"></i>Lihat
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- SECTION 2: PROGRAM STUDI BINAAN FAKULTAS -->
    <?php if ($currentType === 'all' || $currentType === 'prodi'): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold text-dark-blue mb-0.5 d-flex align-items-center gap-2">
                    <i class="fas fa-graduation-cap text-primary"></i>
                    <span>Rekapitulasi Program Studi Binaan (<?= htmlspecialchars($fakultas['nama_fakultas']) ?>)</span>
                </h5>
                <p class="text-muted small mb-0">Matriks pemenuhan 5 siklus PPEPP &amp; status verifikasi seluruh Program Studi di bawah naungan fakultas ini.</p>
            </div>
            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill small">
                Menampilkan <?= count($filteredProdis) ?> dari <?= count($prodiSummaries) ?> Prodi
            </span>
        </div>

        <div class="table-responsive rounded-3 border">
            <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.82rem;">
                <thead class="table-light text-center align-middle">
                    <tr>
                        <th rowspan="2" style="width: 4%;">No</th>
                        <th rowspan="2" style="width: 24%;" class="text-start">Program Studi &amp; Kaprodi</th>
                        <th colspan="6" class="bg-primary text-white py-1">Distribusi Siklus PPEPP</th>
                        <th colspan="5" class="bg-dark text-white py-1">Rekapitulasi Status Review</th>
                        <th rowspan="2" style="width: 11%;">Aksi</th>
                    </tr>
                    <tr class="small text-muted" style="font-size: 0.72rem;">
                        <th class="text-primary">P1</th>
                        <th class="text-success">P2</th>
                        <th class="text-warning-emphasis">E</th>
                        <th class="text-purple">P3</th>
                        <th class="text-info-emphasis">P4</th>
                        <th>Total</th>
                        <th class="text-primary" title="Menunggu Review GPM">GPM</th>
                        <th class="text-danger" title="Dalam Revisi Unit">Revisi</th>
                        <th class="text-info-emphasis" title="Menunggu Review LPM">LPM</th>
                        <th class="text-success" title="Disahkan Sesuai">Sesuai</th>
                        <th>%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredProdis)): ?>
                        <tr>
                            <td colspan="14" class="text-center py-4 text-muted">
                                Tidak ada program studi binaan yang sesuai dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $no = 1;
                        foreach ($filteredProdis as $psum):
                            $pid    = (int)$psum['id'];
                            $totPrd = (int)($psum['total_dokumen'] ?? 0);
                            $appPrd = (int)($psum['sesuai_count'] ?? 0);
                            $pctPrd = $totPrd > 0 ? round(($appPrd / $totPrd) * 100) : 0;
                            $jStyle = $jenjangColors[$psum['jenjang'] ?? ''] ?? 'background: #1E3E62; color: #FBBF24;';
                        ?>
                            <tr class="text-center">
                                <td class="text-muted fw-semibold"><?= $no++ ?></td>
                                <td class="text-start">
                                    <div class="d-flex align-items-center gap-1.5 mb-0.5">
                                        <span class="badge fw-bold px-2 py-0.5 shadow-2xs" style="<?= $jStyle ?> font-size: 0.68rem;"><?= htmlspecialchars($psum['jenjang']) ?></span>
                                        <span class="fw-bold text-dark-blue"><?= htmlspecialchars($psum['nama_prodi']) ?></span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.71rem;">
                                        <span class="font-monospace"><?= htmlspecialchars($psum['kode_prodi']) ?></span>
                                        &bull; Kaprodi: <?= htmlspecialchars($psum['nama_kaprodi'] ?: '-') ?>
                                    </div>
                                </td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&siklus=penetapan' . $taQuery) ?>" class="badge badge-penetapan text-decoration-none"><?= (int)($psum['p1_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&siklus=pelaksanaan' . $taQuery) ?>" class="badge badge-pelaksanaan text-decoration-none"><?= (int)($psum['p2_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&siklus=evaluasi' . $taQuery) ?>" class="badge badge-evaluasi text-decoration-none"><?= (int)($psum['e_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&siklus=pengendalian' . $taQuery) ?>" class="badge badge-pengendalian text-decoration-none"><?= (int)($psum['p3_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&siklus=peningkatan' . $taQuery) ?>" class="badge badge-peningkatan text-decoration-none"><?= (int)($psum['p4_count'] ?? 0) ?></a></td>
                                <td class="fw-bold text-dark-blue"><?= $totPrd ?></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&status_review=menunggu_review_gpm' . $taQuery) ?>" class="badge bg-primary-subtle text-primary border text-decoration-none"><?= (int)($psum['menunggu_gpm_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&status_review=perlu_perbaikan' . $taQuery) ?>" class="badge bg-danger-subtle text-danger border text-decoration-none"><?= (int)($psum['revisi_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&status_review=menunggu_review_lpm' . $taQuery) ?>" class="badge bg-info-subtle text-info-emphasis border text-decoration-none"><?= (int)($psum['menunggu_lpm_count'] ?? 0) ?></a></td>
                                <td><a href="<?= base_url('gpm/dokumen?unit=' . $pid . '&status_review=sesuai' . $taQuery) ?>" class="badge bg-success-subtle text-success border text-decoration-none"><?= $appPrd ?></a></td>
                                <td class="fw-bold <?= $pctPrd >= 80 ? 'text-success' : ($pctPrd >= 50 ? 'text-warning-emphasis' : 'text-danger') ?>"><?= $pctPrd ?>%</td>
                                <td>
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="<?= base_url('gpm/dokumen?unit=' . $pid . $taQuery) ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 fw-semibold text-nowrap" title="Lihat Dokumen Prodi">
                                            <i class="fas fa-folder-open"></i>
                                        </a>
                                        <a href="<?= base_url('gpm/monitoring-kinerja/cetak/prodi/' . $pid . '?tahun_akademik=' . urlencode($currentTa)) ?>" target="_blank" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-1 fw-semibold text-nowrap" title="Cetak Softfile Rapor Prodi">
                                            <i class="fas fa-print"></i>
                                        </a>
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

<?php require_once ROOT_PATH . '/views/layouts/admin_footer.php'; ?>
