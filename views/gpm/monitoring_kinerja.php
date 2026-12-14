<?php
/**
 * View: GPM Monitoring Kinerja Unit (Dekanat & Prodi Binaan - Setara LPM)
 * SPMI PPEPP UNIKA Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/admin_header.php';

function getGpmCycleBadgeHtml(string $cycle, int $count): string {
    $map = [
        'penetapan'   => ['code' => 'P1', 'name' => 'Penetapan'],
        'pelaksanaan' => ['code' => 'P2', 'name' => 'Pelaksanaan'],
        'evaluasi'    => ['code' => 'E',  'name' => 'Evaluasi'],
        'pengendalian'=> ['code' => 'P3', 'name' => 'Pengendalian'],
        'peningkatan' => ['code' => 'P4', 'name' => 'Peningkatan'],
    ];
    $info = $map[$cycle] ?? ['code' => strtoupper(substr($cycle, 0, 2)), 'name' => ucfirst($cycle)];
    if ($count > 0) {
        return '<span class="badge rounded-pill px-2 py-1 shadow-2xs text-white d-inline-flex align-items-center gap-1" style="background:#059669; font-size:0.68rem;" title="' . htmlspecialchars($info['name']) . ': ' . $count . ' Dokumen">' .
               '<i class="fas fa-check-circle"></i> ' . $info['code'] . ' (' . $count . ')</span>';
    } else {
        return '<span class="badge rounded-pill px-2 py-1 shadow-2xs d-inline-flex align-items-center gap-1" style="background:#FEE2E2; color:#DC2626; border:1px dashed #F87171; font-size:0.68rem;" title="' . htmlspecialchars($info['name']) . ': Belum ada dokumen!">' .
               '<i class="fas fa-circle-exclamation"></i> ' . $info['code'] . ' (0)</span>';
    }
}
?>

<div class="container-fluid p-0">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
        <div class="flex-grow-1 min-w-0" style="max-width: 780px;">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill small fw-bold mb-2" style="background: #FAF5FF; color: #7C3AED; border: 1px solid #E9D5FF;">
                <i class="fas fa-award text-purple"></i>
                <span>Gugus Penjaminan Mutu &bull; <?= htmlspecialchars($fakultas['nama_fakultas']) ?></span>
            </div>
            <h3 class="fw-bold text-dark-blue mb-1">Monitoring Kinerja Unit (Dekanat &amp; Program Studi Binaan)</h3>
            <p class="text-muted small mb-0">Evaluasi kepatuhan dan implementasi siklus mutu SPMI PPEPP khusus untuk Dekanat dan Program Studi di bawah naungan Fakultas <?= htmlspecialchars($fakultas['nama_fakultas']) ?>. Skor dihitung 100% otomatis berbasis data dokumen riil.</p>
        </div>

        <div class="d-flex gap-2 flex-shrink-0">
            <a href="<?= base_url('gpm/rekapitulasi?tahun_akademik=' . urlencode($currentTa)) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-semibold shadow-2xs d-inline-flex align-items-center gap-1.5">
                <i class="fas fa-table-list"></i>
                <span>Rekapitulasi Unit &amp; PPEPP</span>
            </a>
        </div>
    </div>

    <!-- Filter & Kontrol Pencarian (Setara LPM, Terkunci Scope Fakultas GPM) -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form action="<?= base_url('gpm/monitoring-kinerja') ?>" method="GET" class="row g-2 align-items-end">
            <!-- Scope Fakultas (Locked Info) -->
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-building-columns me-1"></i> Ruang Lingkup Fakultas</label>
                <div class="form-control form-control-sm rounded-3 bg-light text-dark fw-semibold text-truncate" title="<?= htmlspecialchars($fakultas['nama_fakultas']) ?>">
                    <?= htmlspecialchars($fakultas['nama_fakultas']) ?><?= !empty($fakultas['kode_fakultas']) ? ' (' . htmlspecialchars($fakultas['kode_fakultas']) . ')' : '' ?>
                </div>
            </div>

            <!-- Filter Tahun Akademik -->
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="far fa-calendar-alt me-1"></i> Tahun Akademik</label>
                <select name="tahun_akademik" class="form-select form-select-sm rounded-3">
                    <option value="Semua" <?= $currentTa === 'Semua' ? 'selected' : '' ?>>Semua Periode</option>
                    <?php foreach ($academicYears as $ay): ?>
                        <option value="<?= htmlspecialchars($ay) ?>" <?= $currentTa === $ay ? 'selected' : '' ?>>TA <?= htmlspecialchars($ay) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter Tipe Unit -->
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-layer-group me-1"></i> Satuan Kerja</label>
                <select name="target_type" class="form-select form-select-sm rounded-3">
                    <option value="all" <?= $currentType === 'all' ? 'selected' : '' ?>>Semua Unit</option>
                    <option value="fakultas" <?= $currentType === 'fakultas' ? 'selected' : '' ?>>Dekanat Fakultas</option>
                    <option value="prodi" <?= $currentType === 'prodi' ? 'selected' : '' ?>>Program Studi</option>
                </select>
            </div>

            <!-- Filter Predikat -->
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-award me-1"></i> Predikat</label>
                <select name="predikat" class="form-select form-select-sm rounded-3">
                    <option value="all" <?= $currentPredikat === 'all' ? 'selected' : '' ?>>Semua Predikat</option>
                    <option value="Sangat Baik" <?= $currentPredikat === 'Sangat Baik' ? 'selected' : '' ?>>Sangat Baik</option>
                    <option value="Baik" <?= $currentPredikat === 'Baik' ? 'selected' : '' ?>>Baik</option>
                    <option value="Cukup" <?= $currentPredikat === 'Cukup' ? 'selected' : '' ?>>Cukup</option>
                    <option value="Perlu Pembinaan" <?= $currentPredikat === 'Perlu Pembinaan' ? 'selected' : '' ?>>Perlu Pembinaan</option>
                    <option value="Belum Ada Dokumen" <?= $currentPredikat === 'Belum Ada Dokumen' ? 'selected' : '' ?>>Belum Ada Dokumen</option>
                </select>
            </div>

            <!-- Input Pencarian -->
            <div class="col-12 col-sm-12 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-search me-1"></i> Cari Nama Unit</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" class="form-control rounded-start-3" placeholder="Nama Prodi / Dekanat / Pimpinan..." value="<?= htmlspecialchars($currentSearch) ?>">
                    <button type="submit" class="btn btn-primary rounded-end-3 px-3">
                        <i class="fas fa-filter"></i>
                    </button>
                    <?php if ($currentTa !== 'Semua' || $currentType !== 'all' || $currentPredikat !== 'all' || $currentSearch !== ''): ?>
                        <a href="<?= base_url('gpm/monitoring-kinerja') ?>" class="btn btn-outline-secondary ms-1 rounded-3" title="Reset Filter">
                            <i class="fas fa-rotate-left"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background: #3B82F6;">
                        <i class="fas fa-building-columns fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Total Unit Dipantau</div>
                        <div class="fs-4 fw-bold text-dark-blue"><?= $totalUnits ?> Unit</div>
                        <div class="text-muted small" style="font-size: 0.7rem;">1 Dekanat &bull; <?= count($prodiPerfs) ?> Prodi</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background: #10B981;">
                        <i class="fas fa-gauge-high fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Rata-Rata Skor Mutu</div>
                        <div class="fs-4 fw-bold text-success"><?= $avgScore ?> <span class="fs-6 text-muted">/ 100</span></div>
                        <div class="text-muted small" style="font-size: 0.7rem;"><?= $predikatCounts['Sangat Baik'] ?> Sangat Baik &bull; <?= $predikatCounts['Baik'] ?> Baik</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background: #EF4444;">
                        <i class="fas fa-triangle-exclamation fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Siklus Belum Lengkap</div>
                        <div class="fs-4 fw-bold text-danger"><?= $unitsWithEmptyCycles ?> Unit</div>
                        <div class="text-muted small" style="font-size: 0.7rem;">Ada siklus 0 dokumen</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 44px; height: 44px; background: #8B5CF6;">
                        <i class="fas fa-paper-plane fa-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Rapor Diteruskan</div>
                        <div class="fs-4 fw-bold text-purple"><?= $totalForwarded ?> / <?= $totalUnits ?></div>
                        <div class="text-muted small" style="font-size: 0.7rem;">Siap diunduh oleh unit</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Leaderboard & Rapor Kinerja Unit -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="fw-bold mb-0 text-dark-blue">
                <i class="fas fa-ranking-star text-warning me-2"></i> Peringkat &amp; Rapor Kinerja Mutu Unit Binaan
            </h5>
            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill small">
                Menampilkan <?= count($results) ?> Satuan Kerja
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light text-muted" style="font-size: 0.78rem; text-transform: uppercase;">
                    <tr>
                        <th class="ps-4" style="width: 55px;">Rank</th>
                        <th style="min-width: 220px;">Unit Kerja &amp; Pimpinan</th>
                        <th style="min-width: 190px;">5 Siklus PPEPP</th>
                        <th class="text-center" style="width: 115px;">Skor Mutu</th>
                        <th class="text-center" style="width: 130px;">Predikat</th>
                        <th class="text-center" style="width: 125px;">Status Rapor</th>
                        <th style="min-width: 190px;">Catatan LPM / GPM</th>
                        <th class="text-end pe-4" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>
                                <p class="mb-0 fw-semibold">Tidak ada unit di bawah naungan fakultas ini yang sesuai dengan filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $idx => $p):
                            $rank = $idx + 1;
                            $rankBadge = ($rank === 1) ? 'bg-warning text-dark' : (($rank === 2) ? 'bg-secondary text-white' : (($rank === 3) ? 'bg-danger text-white' : 'bg-light text-dark border'));
                            $isFakultas = ($p['target_type'] === 'fakultas');
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold">
                                <span class="badge rounded-circle p-2 d-inline-flex align-items-center justify-content-center <?= $rankBadge ?>" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                    <?= $rank ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-3 p-1.5 flex-shrink-0 <?= $isFakultas ? 'bg-primary bg-opacity-10 text-primary' : 'bg-light text-secondary' ?>" style="font-size: 1rem;">
                                        <i class="fas <?= $isFakultas ? 'fa-building-columns' : 'fa-graduation-cap' ?>"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark-blue">
                                            <?= htmlspecialchars($p['unit_name']) ?>
                                            <span class="badge <?= $isFakultas ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary' ?> ms-1" style="font-size: 0.65rem;">
                                                <?= $isFakultas ? 'Dekanat' : 'Prodi' ?>
                                            </span>
                                        </div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">
                                            <i class="fas fa-user-tie me-1"></i> <?= htmlspecialchars($p['pimpinan_name']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?= getGpmCycleBadgeHtml('penetapan', $p['cycle_counts']['penetapan'] ?? 0) ?>
                                    <?= getGpmCycleBadgeHtml('pelaksanaan', $p['cycle_counts']['pelaksanaan'] ?? 0) ?>
                                    <?= getGpmCycleBadgeHtml('evaluasi', $p['cycle_counts']['evaluasi'] ?? 0) ?>
                                    <?= getGpmCycleBadgeHtml('pengendalian', $p['cycle_counts']['pengendalian'] ?? 0) ?>
                                    <?= getGpmCycleBadgeHtml('peningkatan', $p['cycle_counts']['peningkatan'] ?? 0) ?>
                                </div>
                                <?php if (!empty($p['siklus_kosong'])): ?>
                                    <div class="text-danger small mt-1" style="font-size: 0.68rem;">
                                        <i class="fas fa-triangle-exclamation"></i> Kosong: <?= implode(', ', array_map('ucfirst', $p['siklus_kosong'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="fs-6 fw-bold text-dark-blue"><?= number_format($p['skor_total'], 1) ?></span>
                                <div class="text-muted small" style="font-size: 0.65rem;">Total <?= $p['total_docs'] ?> Dok.</div>
                            </td>
                            <td class="text-center">
                                <?= $p['predikat_badge'] ?>
                            </td>
                            <td class="text-center">
                                <?php if ($p['is_forwarded']): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" title="Telah diteruskan ke unit">
                                        <i class="fas fa-check-double me-1"></i> Diteruskan
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border px-2 py-1" title="Belum diteruskan ke unit">
                                        <i class="fas fa-clock me-1"></i> Draft GPM
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($p['catatan_lpm'])): ?>
                                    <div class="small text-truncate text-primary" style="max-width: 195px;" title="Catatan LPM: <?= htmlspecialchars($p['catatan_lpm']) ?>">
                                        <i class="fas fa-building-columns me-1"></i> <strong>LPM:</strong> <?= htmlspecialchars($p['catatan_lpm']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($p['catatan_gpm'])): ?>
                                    <div class="small text-truncate text-secondary" style="max-width: 195px;" title="Catatan GPM: <?= htmlspecialchars($p['catatan_gpm']) ?>">
                                        <i class="fas fa-comment me-1"></i> <strong>GPM:</strong> <?= htmlspecialchars($p['catatan_gpm']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (empty($p['catatan_lpm']) && empty($p['catatan_gpm'])): ?>
                                    <span class="text-muted small fst-italic">- Belum ada catatan -</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1.5">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                            style="font-size: 0.74rem;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEvaluasiGpm"
                                            data-target-type="<?= htmlspecialchars($p['target_type']) ?>"
                                            data-target-id="<?= (int)$p['target_id'] ?>"
                                            data-unit-name="<?= htmlspecialchars($p['unit_name'], ENT_QUOTES) ?>"
                                            data-pimpinan-name="<?= htmlspecialchars($p['pimpinan_name'], ENT_QUOTES) ?>"
                                            data-skor="<?= $p['skor_total'] ?>"
                                            data-predikat="<?= htmlspecialchars($p['predikat'], ENT_QUOTES) ?>"
                                            data-ta="<?= htmlspecialchars($p['tahun_akademik'], ENT_QUOTES) ?>"
                                            data-catatan-gpm="<?= htmlspecialchars($p['catatan_gpm'] ?? '', ENT_QUOTES) ?>"
                                            data-catatan-lpm="<?= htmlspecialchars($p['catatan_lpm'] ?? '', ENT_QUOTES) ?>"
                                            data-siklus-kosong="<?= htmlspecialchars(implode(', ', array_map('ucfirst', $p['siklus_kosong'] ?? [])), ENT_QUOTES) ?>"
                                            title="Beri Arahan Pembinaan &amp; Teruskan Rapor">
                                        <i class="fas fa-pen-to-square"></i>
                                        <span>Arahan</span>
                                    </button>
                                    <a href="<?= base_url('gpm/monitoring-kinerja/cetak/' . $p['target_type'] . '/' . $p['target_id'] . '?tahun_akademik=' . urlencode($p['tahun_akademik'])) ?>"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 fw-semibold"
                                       style="font-size: 0.74rem;"
                                       title="Cetak / Pratinjau Softfile Rapor PDF">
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
</div>

<!-- ======================================================== -->
<!-- MODAL: INPUT CATATAN PEMBINAAN & TERUSKAN RAPOR OLEH GPM -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEvaluasiGpm" tabindex="-1" aria-labelledby="modalEvaluasiGpmLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form action="<?= base_url('gpm/monitoring-kinerja/save') ?>" method="POST" id="formEvaluasiGpm">
                <input type="hidden" name="target_type" id="modalTargetType" value="">
                <input type="hidden" name="target_id" id="modalTargetId" value="">
                <input type="hidden" name="tahun_akademik" id="modalTahunAkademik" value="">
                <input type="hidden" name="action_type" id="modalActionType" value="save">
                <input type="hidden" name="filter_type" value="<?= htmlspecialchars($currentType) ?>">
                <input type="hidden" name="filter_predikat" value="<?= htmlspecialchars($currentPredikat) ?>">
                <input type="hidden" name="filter_q" value="<?= htmlspecialchars($currentSearch) ?>">

                <div class="modal-header border-0 py-3.5 px-4 text-white d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);">
                    <div class="d-flex align-items-center gap-3">
                        <div class="p-2 rounded-3 bg-white bg-opacity-20 text-white flex-shrink-0">
                            <i class="fas fa-award fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-0.5" id="modalEvaluasiGpmLabel">Evaluasi &amp; Arahan Kinerja Unit</h5>
                            <p class="text-white text-opacity-75 small mb-0">Gugus Penjaminan Mutu (GPM) Fakultas <?= htmlspecialchars($fakultas['nama_fakultas']) ?></p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body px-4 py-3.5 bg-light">
                    <!-- Unit Meta Summary -->
                    <div class="card border rounded-3 p-3 bg-white shadow-2xs mb-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="text-muted small" style="font-size:0.72rem; text-transform:uppercase; font-weight:700;">Unit Kerja Sasaran</div>
                                <h6 class="fw-bold text-dark-blue mb-0.5" id="modalUnitName">-</h6>
                                <div class="text-muted small" id="modalPimpinanText" style="font-size:0.76rem;">-</div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary text-white rounded-pill px-3 py-1 fw-bold fs-6" id="modalSkorBadge">-</span>
                                <div class="text-muted small mt-0.5" id="modalPredikatText">-</div>
                            </div>
                        </div>
                    </div>

                    <!-- Peringatan Siklus Kosong -->
                    <div id="modalGpmEmptyAlert" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-3">
                        <i class="fas fa-triangle-exclamation me-1"></i> <strong>Siklus Belum Lengkap:</strong>
                        <span id="modalGpmEmptyCyclesText"></span>. Disarankan memberi arahan pemenuhan dokumen pada siklus tersebut.
                    </div>

                    <!-- Pesan LPM jika sudah ada -->
                    <div id="modalLpmBoxWrap" class="mb-3" style="display:none;">
                        <div class="p-3 rounded-3 border border-warning-subtle" style="background:#FFFDF0;">
                            <div class="fw-bold text-warning-emphasis small mb-1 d-flex align-items-center gap-1.5">
                                <i class="fas fa-building-columns"></i>
                                <span>Catatan / Masukan Resmi dari Tim LPM Universitas:</span>
                            </div>
                            <div class="text-dark small" id="modalLpmText" style="white-space: pre-wrap; line-height:1.5;">-</div>
                        </div>
                    </div>

                    <!-- Form Catatan Pembinaan GPM -->
                    <div class="mb-2">
                        <label for="modalCatatanGpm" class="form-label fw-bold text-dark-blue d-flex align-items-center gap-1.5 mb-1.5" style="font-size:0.86rem;">
                            <i class="fas fa-pen-to-square text-primary"></i>
                            <span>Catatan &amp; Arahan Pembinaan GPM untuk Unit:</span>
                        </label>
                        <textarea name="catatan_gpm" id="modalCatatanGpm" rows="4" class="form-control rounded-3"
                                  placeholder="Contoh: Unit diharapkan segera melengkapi dokumen siklus Evaluasi (hasil AMI) dan Pengendalian (RTM) sebelum batas akhir periode..."></textarea>
                        <div class="form-text text-muted small" style="font-size:0.72rem;">
                            <i class="fas fa-info-circle me-1"></i> Catatan ini tersimpan pada evaluasi mutu dan tercantum resmi di softfile Rapor Kinerja unit.
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-2.5 px-4 bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 fw-semibold" data-bs-dismiss="modal">Tutup</button>

                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" onclick="document.getElementById('modalActionType').value='save'" class="btn btn-light border btn-sm rounded-pill px-3.5 py-2 fw-semibold shadow-2xs">
                            <i class="fas fa-floppy-disk me-1 text-primary"></i> Simpan Catatan Saja
                        </button>
                        <button type="submit" onclick="document.getElementById('modalActionType').value='forward'" class="btn btn-primary bg-scu-blue border-0 btn-sm rounded-pill px-4 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5">
                            <i class="fas fa-paper-plane"></i>
                            <span>Simpan &amp; Teruskan Rapor ke Unit</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const evalModal = document.getElementById('modalEvaluasiGpm');
    if (evalModal) {
        evalModal.addEventListener('show.bs.modal', function(e) {
            const btn = e.relatedTarget;
            if (!btn) return;
            const targetType   = btn.getAttribute('data-target-type') || 'prodi';
            const targetId     = btn.getAttribute('data-target-id') || '0';
            const unitName     = btn.getAttribute('data-unit-name') || '-';
            const pimpinanName = btn.getAttribute('data-pimpinan-name') || '-';
            const skor         = btn.getAttribute('data-skor') || '0';
            const predikat     = btn.getAttribute('data-predikat') || '-';
            const ta           = btn.getAttribute('data-ta') || 'Semua';
            const catatanGpm   = btn.getAttribute('data-catatan-gpm') || '';
            const catatanLpm   = btn.getAttribute('data-catatan-lpm') || '';
            const siklusKosong = btn.getAttribute('data-siklus-kosong') || '';

            document.getElementById('modalTargetType').value = targetType;
            document.getElementById('modalTargetId').value = targetId;
            document.getElementById('modalTahunAkademik').value = ta;
            document.getElementById('modalUnitName').textContent = unitName;
            document.getElementById('modalPimpinanText').innerHTML = '<i class="fas fa-user-tie me-1"></i> ' + pimpinanName.replace(/&/g,'&amp;').replace(/</g,'&lt;') + ' &bull; <?= htmlspecialchars($fakultas['nama_fakultas'], ENT_QUOTES) ?>';
            document.getElementById('modalSkorBadge').textContent = parseFloat(skor).toFixed(1) + ' Poin';
            document.getElementById('modalPredikatText').textContent = 'Predikat: ' + predikat + ' (TA ' + ta + ')';
            document.getElementById('modalCatatanGpm').value = catatanGpm;

            const emptyAlert = document.getElementById('modalGpmEmptyAlert');
            const emptyText  = document.getElementById('modalGpmEmptyCyclesText');
            if (siklusKosong.trim()) {
                emptyText.textContent = siklusKosong;
                emptyAlert.classList.remove('d-none');
            } else {
                emptyAlert.classList.add('d-none');
            }

            const lpmBox = document.getElementById('modalLpmBoxWrap');
            const lpmText = document.getElementById('modalLpmText');
            if (catatanLpm.trim()) {
                lpmText.textContent = catatanLpm;
                lpmBox.style.display = 'block';
            } else {
                lpmBox.style.display = 'none';
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/views/layouts/admin_footer.php'; ?>
