<?php
/**
 * Halaman Terpadu Manajemen Tahun Akademik, Akses & Tenggat Waktu Unggah (LPM)
 * SPMI PPEPP (SISTA 2) Universitas Katolik Soegijapranata
 */
require_once ROOT_PATH . '/views/layouts/admin_header.php';
?>

<div class="container-fluid p-0">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>" class="text-decoration-none text-muted"><i class="fas fa-home me-1"></i>Dashboard</a></li>
                    <li class="breadcrumb-item text-muted">Data Master &amp; Kalender</li>
                    <li class="breadcrumb-item active text-dark-blue fw-semibold" aria-current="page">Tahun Akademik &amp; Akses Upload</li>
                </ol>
            </nav>
            <h3 class="fw-bold text-dark-blue mb-1 d-flex align-items-center gap-2">
                <i class="fas fa-calendar-check text-primary"></i> Manajemen Tahun Akademik &amp; Akses Upload
            </h3>
            <p class="text-muted small mb-0">Portal terpadu LPM untuk mengontrol periode tahun ajaran aktif, tanggal mulai &amp; berakhir per periode (bawaan 1 Sept s/d 31 Agt, bebas disesuaikan), batas tenggat opsional, serta verifikasi permohonan dispensasi akses unit.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (Auth::canActionLpmMenu('upload_access')): ?>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-2xs fw-semibold" onclick="openCreateYearModal()">
                <i class="fas fa-plus me-1"></i> Tambah Tahun Akademik
            </button>
            <?php else: ?>
            <span class="badge bg-light text-muted border px-3 py-2 rounded-pill"><i class="fas fa-eye me-1"></i> Mode Lihat Saja</span>
            <?php endif; ?>
            <a href="<?= base_url('admin/monitoring-lalulintas') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-2xs">
                <i class="fas fa-traffic-light me-1 text-primary"></i> Lalu Lintas &amp; SLA
            </a>
            <a href="<?= base_url('admin/monitoring-gpm') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-2xs">
                <i class="fas fa-users-viewfinder me-1 text-primary"></i> Monitoring GPM
            </a>
        </div>
    </div>

    <!-- Alert Flash Messages -->
    <?php if ($flash = Auth::getFlash()): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-<?= $flash['type'] === 'success' ? 'circle-check text-success' : 'triangle-exclamation text-danger' ?> fs-5"></i>
                <div><?= $flash['message'] ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Summary KPI Header Cards (Terpadu) -->
    <div class="row g-3 mb-4">
        <!-- 1. Periode Upload Aktif (Multi-Periode) -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 h-100 bg-white border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <span class="text-muted fw-bold" style="font-size: 0.72rem; text-transform: uppercase;">Periode Upload Aktif</span>
                    <span class="badge rounded-pill bg-success bg-opacity-10 text-success p-2"><i class="fas fa-calendar-check fa-lg"></i></span>
                </div>
                <?php $activeListDisplay = $activeDeadlines ?? (!empty($activeAy) ? [$activeAy] : []); ?>
                <div class="d-flex flex-wrap align-items-center gap-1.5 my-1" id="kpiActivePeriodsWrap">
                    <?php if (!empty($activeListDisplay)): ?>
                        <?php foreach ($activeListDisplay as $actRow): ?>
                            <span class="badge bg-success text-white rounded-pill px-2.5 py-1 font-monospace fw-bold shadow-2xs" style="font-size: 0.85rem;">
                                <?= htmlspecialchars($actRow['tahun_akademik']) ?>
                            </span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="fs-5 fw-bolder text-muted">Belum Diset</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted small mt-1" style="font-size: 0.74rem;">
                    <strong><?= count($activeListDisplay) ?> Periode</strong> sedang dibuka untuk unggah unit
                </div>
            </div>
        </div>

        <!-- 2. Total Berkas Dokumen Mutu -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 h-100 bg-white border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <span class="text-muted fw-bold" style="font-size: 0.72rem; text-transform: uppercase;">Total Dokumen Mutu</span>
                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary p-2"><i class="fas fa-file-shield fa-lg"></i></span>
                </div>
                <div class="fs-3 fw-bolder text-primary mb-0"><?= number_format($totalDocsAll ?? 0) ?></div>
                <div class="text-muted small mt-1" style="font-size: 0.74rem;">Berkas tersimpan dari seluruh tahun ajaran</div>
            </div>
        </div>

        <!-- 3. Permohonan Menunggu Verifikasi -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 h-100 bg-white border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <span class="text-muted fw-bold" style="font-size: 0.72rem; text-transform: uppercase;">Permohonan Dispensasi</span>
                    <span class="badge rounded-pill bg-warning bg-opacity-10 text-warning p-2"><i class="fas fa-hourglass-half fa-lg"></i></span>
                </div>
                <div class="fs-3 fw-bolder text-warning mb-0"><?= $pendingCount ?></div>
                <div class="text-muted small mt-1" style="font-size: 0.74rem;">Pengajuan izin buka akses tahun lampau</div>
            </div>
        </div>

        <!-- 4. Total Periode Terdaftar -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3.5 h-100 bg-white border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <span class="text-muted fw-bold" style="font-size: 0.72rem; text-transform: uppercase;">Master Periode</span>
                    <span class="badge rounded-pill bg-info bg-opacity-10 text-info p-2"><i class="fas fa-database fa-lg"></i></span>
                </div>
                <div class="fs-3 fw-bolder text-info mb-0"><?= count($deadlines) ?> TA</div>
                <div class="text-muted small mt-1" style="font-size: 0.74rem;">
                    <?= $openCount ?? 0 ?> Aktif Dibuka &bull; <?= $closedCount ?? 0 ?> Ditutup
                </div>
            </div>
        </div>
    </div>

    <!-- Nav Tabs Section -->
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4">
        <ul class="nav nav-pills gap-2 mb-4 pb-2 border-bottom" id="accessTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4 py-2 fw-semibold d-flex align-items-center gap-2" id="tab-deadlines-btn" data-bs-toggle="pill" data-bs-target="#tab-deadlines" type="button" role="tab">
                    <i class="fas fa-calendar-days"></i> Master Tahun Akademik &amp; Tenggat (Deadline)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 py-2 fw-semibold d-flex align-items-center gap-2" id="tab-requests-btn" data-bs-toggle="pill" data-bs-target="#tab-requests" type="button" role="tab">
                    <i class="fas fa-key"></i> Permohonan Akses Upload Unit
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.68rem;"><?= $pendingCount ?> Menunggu</span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="accessTabsContent">
            <!-- TAB 1: Master Tahun Akademik & Tenggat (Deadline) -->
            <div class="tab-pane fade show active" id="tab-deadlines" role="tabpanel">
                
                <!-- Callout Kalender Siklus Mutu UNIKA -->
                <div class="card border-0 rounded-4 p-3 mb-4" style="background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%); border-left: 5px solid #2563EB !important;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="p-2.5 rounded-circle bg-white text-primary shadow-2xs flex-shrink-0 mt-0.5">
                            <i class="fas fa-info-circle fa-lg"></i>
                        </div>
                        <div class="lh-sm">
                            <div class="fw-bold text-dark-blue mb-1" style="font-size: 0.92rem;">Pengaturan Multi-Periode Upload &amp; Kalender Siklus Mutu UNIKA</div>
                            <div class="text-muted small" style="font-size: 0.8rem; line-height: 1.5;">
                                Setiap Tahun Akademik memiliki <strong>Tanggal Mulai</strong> dan <strong>Tanggal Selesai</strong> masing-masing (bawaan <strong>1 September – 31 Agustus</strong>, namun dapat diatur berbeda tiap periode lewat tombol Tambah atau ikon Pensil). Pemetaan Tahun Akademik dari Tanggal Dokumen mengikuti rentang ini dan memprioritaskan periode terbaru bila beririsan.
                                Gunakan <strong>Switch Aktif</strong> untuk membuka satu atau beberapa periode sekaligus (langsung siap unggah tanpa wajib tenggat; minimal 1 periode aktif).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold text-dark-blue mb-0">Daftar Tahun Akademik, Status Upload &amp; Tenggat Opsional</h6>
                        <div class="text-muted small" style="font-size: 0.75rem;">Seluruh Tahun Akademik dengan sakelar Aktif &amp; Dibuka dapat langsung diunggah unit secara bersamaan tanpa batas tenggat.</div>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-2xs fw-semibold" onclick="openCreateYearModal()">
                        <i class="fas fa-plus me-1"></i> Tambah Tahun Akademik
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 w-100" style="min-width: 980px; font-size: 0.83rem;">
                        <thead class="table-light text-secondary fw-semibold" style="font-size: 0.74rem; text-transform: uppercase;">
                            <tr>
                                <th class="ps-3 py-2.5 text-center text-nowrap" style="width: 45px; min-width: 45px;">#</th>
                                <th class="py-2.5 text-nowrap" style="width: 135px; min-width: 125px;">Tahun Akademik</th>
                                <th class="py-2.5" style="min-width: 220px;">Kalender &amp; Dokumen</th>
                                <th class="py-2.5 text-nowrap" style="width: 245px; min-width: 235px;">Status Upload (Aktif)</th>
                                <th class="py-2.5 text-nowrap" style="min-width: 220px;">Batas Tenggat (Opsional)</th>
                                <th class="py-2.5 text-end pe-3 text-nowrap" style="width: 140px; min-width: 135px;">Aksi LPM</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $dNo = 1;
                            foreach ($deadlines as $d): 
                                $isAct = ($d['is_active'] == 1);
                                $isPastDeadline = false;
                                if (!empty($d['deadline_upload'])) {
                                    $isPastDeadline = (time() > strtotime($d['deadline_upload']));
                                }
                                $tMulai = !empty($d['tanggal_mulai']) ? date('d M Y', strtotime($d['tanggal_mulai'])) : '-';
                                $tSelesai = !empty($d['tanggal_selesai']) ? date('d M Y', strtotime($d['tanggal_selesai'])) : '-';
                                $docCount = (int)($d['total_dokumen'] ?? 0);
                            ?>
                                <tr>
                                    <td class="ps-3 text-muted fw-bold" style="white-space: nowrap;"><?= $dNo++ ?></td>
                                    <td style="white-space: nowrap;">
                                        <span class="badge px-3 py-1.5 rounded-pill font-monospace fw-bold fs-6 <?= $isAct ? 'bg-primary text-white shadow-2xs' : 'bg-light text-dark border' ?>">
                                            <?= htmlspecialchars($d['tahun_akademik']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1.5 small text-dark mb-0.5">
                                            <i class="far fa-calendar-alt text-muted"></i>
                                            <span><?= $tMulai ?></span>
                                            <span class="text-muted">s/d</span>
                                            <span><?= $tSelesai ?></span>
                                        </div>
                                        <div>
                                            <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                                <i class="fas fa-file-shield text-primary me-1"></i><?= $docCount ?> Dokumen Terkumpul
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-nowrap" style="width: 245px; min-width: 235px; white-space: nowrap;">
                                        <!-- Switch Multi-Periode Upload Aktif / Ditutup -->
                                        <div class="d-inline-flex align-items-center gap-2.5 m-0 p-0" style="vertical-align: middle;">
                                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center" style="min-height: auto;">
                                                <input class="form-check-input shadow-2xs switch-ta-period" 
                                                       type="checkbox" 
                                                       role="switch" 
                                                       id="switch_ta_<?= $d['id'] ?>" 
                                                       <?= $isAct ? 'checked' : '' ?>
                                                       style="cursor: pointer; width: 2.35em; height: 1.25em; float: none; margin: 0 !important; flex-shrink: 0;"
                                                       data-id="<?= $d['id'] ?>"
                                                       data-ta="<?= htmlspecialchars($d['tahun_akademik']) ?>"
                                                       onchange="handleToggleActiveYear(<?= $d['id'] ?>, '<?= htmlspecialchars($d['tahun_akademik']) ?>', this)">
                                            </div>
                                            <label class="form-check-label small fw-semibold cursor-pointer user-select-none mb-0 text-nowrap ms-1" for="switch_ta_<?= $d['id'] ?>" id="label_ta_<?= $d['id'] ?>">
                                                <?php if ($isAct): ?>
                                                    <span class="badge bg-success rounded-pill px-2.5 py-1 shadow-2xs d-inline-flex align-items-center gap-1.5" style="font-size: 0.74rem; letter-spacing: 0.2px;">
                                                        <i class="fas fa-circle-check"></i> Aktif &amp; Dibuka
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.74rem;">
                                                        <i class="fas fa-lock text-secondary"></i> Nonaktif (Ditutup)
                                                    </span>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="text-nowrap" style="white-space: nowrap;">
                                        <?php if (!empty($d['deadline_upload'])): ?>
                                            <div class="fw-semibold <?= $isPastDeadline ? 'text-danger' : 'text-dark' ?>" style="font-size: 0.8rem; white-space: nowrap;">
                                                <i class="far fa-clock me-1 text-primary"></i><?= date('d M Y, H:i', strtotime($d['deadline_upload'])) ?> WIB
                                            </div>
                                            <div class="small <?= $isPastDeadline ? 'text-danger' : ($isAct ? 'text-success' : 'text-muted') ?>" style="font-size: 0.72rem; white-space: nowrap;">
                                                <?php if ($isPastDeadline): ?>
                                                    <i class="fas fa-lock me-1"></i>Telah Berakhir (Terkunci)
                                                <?php elseif ($isAct): ?>
                                                    <i class="fas fa-unlock me-1"></i>Dibuka s/d Batas Tenggat
                                                <?php else: ?>
                                                    <i class="fas fa-pause-circle me-1"></i>Menunggu Periode Diaktifkan
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge rounded-pill px-2.5 py-1 fw-semibold <?= $isAct ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-light text-secondary border' ?>" style="font-size: 0.74rem;">
                                                <i class="fas fa-infinity me-1"></i> Bebas Tenggat Waktu
                                            </span>
                                            <div class="small text-muted mt-0.5" style="font-size: 0.7rem;">
                                                <?= $isAct ? 'Langsung aktif tanpa batas tanggal' : 'Tidak dibatasi tanggal bila dibuka' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3" style="white-space: nowrap;">
                                        <div class="d-inline-flex align-items-center gap-1.5 justify-content-end flex-nowrap">
                                            <!-- Tombol Atur Tenggat (Opsional) -->
                                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 shadow-2xs fw-semibold text-nowrap"
                                                    style="font-size: 0.72rem;"
                                                    onclick="openDeadlineModal(<?= htmlspecialchars(json_encode($d)) ?>)"
                                                    title="Atur Batas Tanggal &amp; Jam Tenggat Unggah (Opsional)">
                                                <i class="fas fa-stopwatch me-1"></i>Tenggat
                                            </button>

                                            <!-- Tombol Ubah Periode Kalender / Catatan -->
                                            <button type="button" class="btn btn-xs btn-light border rounded-circle p-0 text-muted shadow-2xs d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                    style="width: 26px; height: 26px; font-size: 0.72rem;"
                                                    onclick="openEditPeriodModal(<?= htmlspecialchars(json_encode($d)) ?>)"
                                                    title="Ubah Tanggal Periode Kalender">
                                                <i class="fas fa-pencil"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Permohonan Akses dari Unit -->
            <div class="tab-pane fade" id="tab-requests" role="tabpanel">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold text-dark-blue mb-0">Daftar Pengajuan Izin Upload Dokumen Tahun Lampau / Susulan</h6>
                        <div class="text-muted small" style="font-size: 0.75rem;">Program Studi atau Fakultas yang ingin mengunggah dokumen di luar tahun aktif atau lewat tenggat mengajukan permohonan dispensasi di sini.</div>
                    </div>
                </div>

                <?php if (empty($requests)): ?>
                    <div class="text-center py-5">
                        <div class="text-muted opacity-50 mb-2"><i class="fas fa-inbox fa-3x"></i></div>
                        <h6 class="fw-bold text-dark">Belum Ada Permohonan Akses</h6>
                        <p class="text-muted small mb-0">Belum ada Program Studi atau Fakultas yang mengajukan permohonan buka akses upload.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 w-100" style="min-width: 1050px; font-size: 0.83rem;">
                            <thead class="table-light text-secondary fw-semibold" style="font-size: 0.74rem; text-transform: uppercase;">
                                <tr>
                                    <th class="ps-3 py-2.5" style="width: 4%;">#</th>
                                    <th class="py-2.5" style="width: 18%;">Unit Pemohon</th>
                                    <th class="py-2.5" style="width: 10%;">Tahun Akademik</th>
                                    <th class="py-2.5" style="width: 26%;">Alasan Pengajuan</th>
                                    <th class="py-2.5" style="width: 11%;">Diajukan</th>
                                    <th class="py-2.5" style="width: 11%;">Status</th>
                                    <th class="py-2.5" style="width: 11%;">Dispensasi</th>
                                    <th class="py-2.5 text-end pe-3" style="width: 9%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rNo = 1;
                                foreach ($requests as $r): 
                                    $isPending = ($r['status'] === 'pending');
                                    $isApproved = ($r['status'] === 'approved');
                                    $isRejected = ($r['status'] === 'rejected');
                                    $isExpired = false;
                                    if ($isApproved && !empty($r['akses_berlaku_sampai'])) {
                                        $isExpired = (time() > strtotime($r['akses_berlaku_sampai']));
                                    }
                                ?>
                                    <tr>
                                        <td class="ps-3 text-muted fw-bold"><?= $rNo++ ?></td>
                                        <td>
                                            <div class="fw-bold text-dark mb-0.5">
                                                <?= !empty($r['nama_prodi']) ? htmlspecialchars($r['jenjang'] . ' ' . $r['nama_prodi']) : 'Dekanat ' . htmlspecialchars($r['nama_fakultas'] ?? 'Fakultas') ?>
                                            </div>
                                            <div class="text-muted small" style="font-size: 0.72rem;">
                                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($r['pemohon_name']) ?> (<?= htmlspecialchars($r['pemohon_role']) ?>)
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-primary border fw-bold px-2 py-1" style="font-size: 0.75rem;">
                                                TA <?= htmlspecialchars($r['tahun_akademik']) ?>
                                            </span>
                                        </td>
                                        <td style="word-break: break-word;">
                                            <div class="text-dark small" style="line-height: 1.4; font-size: 0.78rem; word-break: break-word;">
                                                <?= htmlspecialchars($r['alasan']) ?>
                                            </div>
                                            <?php if (!empty($r['catatan_lpm'])): ?>
                                                <div class="p-1 mt-1 rounded bg-light border text-muted small" style="font-size: 0.7rem; word-break: break-word;">
                                                    <strong>Catatan LPM:</strong> <?= htmlspecialchars($r['catatan_lpm']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-muted small" style="font-size: 0.72rem;">
                                                <i class="far fa-clock me-1"></i><?= date('d M Y, H:i', strtotime($r['created_at'])) ?> WIB
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($isPending): ?>
                                                <span class="badge bg-warning bg-opacity-20 text-warning-emphasis border border-warning rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                    <i class="fas fa-hourglass-half me-1"></i> Menunggu
                                                </span>
                                            <?php elseif ($isApproved): ?>
                                                <?php if ($isExpired): ?>
                                                    <span class="badge bg-secondary rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                        <i class="fas fa-lock me-1"></i> Telah Berakhir
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                        <i class="fas fa-check-circle me-1"></i> Disetujui
                                                    </span>
                                                <?php endif; ?>
                                            <?php elseif ($isRejected): ?>
                                                <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                    <i class="fas fa-times-circle me-1"></i> Ditolak
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($isApproved && !empty($r['akses_berlaku_sampai'])): ?>
                                                <div class="small fw-semibold <?= $isExpired ? 'text-muted' : 'text-success' ?>" style="font-size: 0.72rem;">
                                                    <i class="far fa-calendar-check me-1"></i>s/d <?= date('d M Y, H:i', strtotime($r['akses_berlaku_sampai'])) ?> WIB
                                                </div>
                                                <?php if (!empty($r['processor_name'])): ?>
                                                    <div class="text-muted" style="font-size: 0.68rem;">Oleh: <?= htmlspecialchars($r['processor_name']) ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <?php if ($isPending): ?>
                                                <div class="d-inline-flex gap-1 justify-content-end flex-wrap">
                                                    <button type="button" class="btn btn-xs btn-success rounded-pill px-2 py-0.5 fw-semibold shadow-2xs"
                                                            style="font-size: 0.72rem;"
                                                            onclick="openApproveModal(<?= htmlspecialchars(json_encode($r)) ?>)">
                                                        <i class="fas fa-check me-0.5"></i> Setujui
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0.5 fw-semibold shadow-2xs"
                                                            style="font-size: 0.72rem;"
                                                            onclick="openRejectModal(<?= htmlspecialchars(json_encode($r)) ?>)">
                                                        <i class="fas fa-times me-0.5"></i> Tolak
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5 shadow-2xs"
                                                        style="font-size: 0.72rem;"
                                                        onclick="openApproveModal(<?= htmlspecialchars(json_encode($r)) ?>)">
                                                    <i class="fas fa-pen-to-square me-0.5"></i> Sesuaikan
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Atur Batas Waktu Tenggat Unggah (Deadline) -->
<div class="modal fade" id="modalDeadlineSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-navy text-white px-4 py-3 border-0">
                <h6 class="modal-title text-white fw-bold mb-0" id="deadlineModalTitle" style="color: #ffffff !important;">
                    <i class="fas fa-stopwatch me-1.5 text-warning"></i> Atur Batas Waktu Tenggat Unggah (Deadline)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/upload-access/save-deadline') ?>" method="POST" id="formDeadlineSetting">
                <input type="hidden" name="id" id="deadline_ay_id" value="">
                <input type="hidden" name="tahun_akademik" id="deadline_ay_ta" value="">

                <div class="modal-body p-4">
                    <!-- Info Box Tahun Akademik -->
                    <div class="p-3 rounded-3 bg-light border mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small mb-0.5" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Tahun Akademik</div>
                            <div class="fs-5 fw-bold text-dark-blue" id="deadline_display_ta">-</div>
                        </div>
                        <div id="deadline_display_badge"></div>
                    </div>

                    <!-- Switch Hidupkan / Matikan Batas Waktu Tenggat (Deadline) -->
                    <div class="card p-3 rounded-3 border mb-3 bg-white shadow-2xs">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                            <label class="form-check-label fw-bold text-dark small mb-0 pe-2" for="deadline_has_deadline" style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-1.5 text-dark-blue">
                                    <i class="fas fa-hourglass-end text-primary"></i> Hidupkan Batas Waktu Tenggat (Deadline)
                                </div>
                                <div class="text-muted fw-normal mt-0.5" style="font-size: 0.72rem;">
                                    Aktifkan jika ingin membatasi batas akhir pengunggahan dokumen untuk tahun akademik ini.
                                </div>
                            </label>
                            <input class="form-check-input ms-2" type="checkbox" role="switch" id="deadline_has_deadline" name="has_deadline" value="1" style="cursor: pointer; width: 2.8em; height: 1.4em;" onchange="toggleDeadlineContainer(this.checked)">
                        </div>
                    </div>

                    <!-- Container Input Tanggal & Jam Tenggat (Muncul jika deadline hidup) -->
                    <div id="deadlineContainer" class="mb-2" style="display: none;">
                        <label class="form-label fw-semibold small text-secondary">
                            Batas Tanggal &amp; Jam Tenggat Unggah (WIB) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group mb-2">
                            <span class="input-group-text bg-white text-primary"><i class="far fa-calendar-check"></i></span>
                            <input type="datetime-local" class="form-control" id="deadline_datetime_input" name="deadline_upload">
                        </div>

                        <!-- Shortcut Preset Deadline -->
                        <div class="d-flex align-items-center gap-1.5 flex-wrap mt-2 pt-1">
                            <span class="text-muted small me-1" style="font-size: 0.72rem;">Preset Cepat:</span>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-0.5" style="font-size: 0.72rem;" id="presetEndAyBtn" onclick="setDeadlinePreset('end_ay')">
                                <i class="fas fa-calendar-day me-1"></i><span id="presetEndAyLabel">Akhir Periode TA</span> (23:59)
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-0.5" style="font-size: 0.72rem;" onclick="setDeadlinePreset('plus_7')">
                                +7 Hari
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-0.5" style="font-size: 0.72rem;" onclick="setDeadlinePreset('plus_30')">
                                +30 Hari
                            </button>
                        </div>
                    </div>

                    <div id="deadlineContainerOff" class="alert alert-info py-2 px-3 rounded-3 small mb-0" style="font-size: 0.75rem;">
                        <i class="fas fa-info-circle me-1"></i> Status <strong>Tidak Dibatasi</strong>: Pengunggahan dokumen pada tahun akademik ini dapat dilakukan bebas kapan saja tanpa batas tenggat waktu.
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2.5 border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold shadow-2xs">
                        <i class="fas fa-save me-1"></i> Simpan Tenggat Waktu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Tambah Tahun Akademik Baru -->
<div class="modal fade" id="modalAddAcademicYear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-navy text-white px-4 py-3 border-0">
                <h6 class="modal-title text-white fw-bold mb-0" style="color: #ffffff !important;">
                    <i class="fas fa-calendar-plus me-1.5 text-info"></i> Tambah Tahun Akademik Baru
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/upload-access/save-deadline') ?>" method="POST" onsubmit="return validatePeriodDateRange('new_ay_mulai', 'new_ay_selesai')">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Tahun Akademik <span class="text-danger">*</span></label>
                        <input type="text" class="form-control input-tahun-akademik" id="new_ay_input" name="tahun_akademik" placeholder="Contoh: 2027/2028" maxlength="9" required oninput="autoPairTahunAkademik(this, event); syncNewAyDefaultDates();" onchange="syncNewAyDefaultDates();">
                        <div class="form-text small" style="font-size: 0.72rem;">Format: <code>YYYY/YYYY</code> (Contoh: 2027/2028)</div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_mulai" id="new_ay_mulai" required oninput="markNewAyDateCustom(); updateNewAyOverlapNotice();" onchange="markNewAyDateCustom(); updateNewAyOverlapNotice();">
                            <div class="form-text small" style="font-size: 0.7rem;">Bawaan: 1 Sept (bebas diubah)</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_selesai" id="new_ay_selesai" required oninput="markNewAyDateCustom(); updateNewAyOverlapNotice();" onchange="markNewAyDateCustom(); updateNewAyOverlapNotice();">
                            <div class="form-text small" style="font-size: 0.7rem;">Bawaan: 31 Agt (bebas diubah)</div>
                        </div>
                    </div>
                    <div id="newAyOverlapWarn" class="alert alert-warning py-2 px-3 rounded-3 small mb-3 d-none" style="font-size: 0.74rem;"></div>

                    <div class="form-check form-switch p-3 rounded-3 bg-light border mb-3">
                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="new_ay_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label fw-bold text-dark small" for="new_ay_is_active" style="cursor: pointer;">
                            Langsung Aktifkan Periode Ini (Buka Unggah)
                        </label>
                        <div class="text-muted small ps-4 mt-0.5" style="font-size: 0.72rem;">Dapat diaktifkan bersamaan dengan Tahun Akademik lainnya (multi-periode).</div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-secondary">Batas Waktu Tenggat Unggah (Opsional)</label>
                        <input type="datetime-local" class="form-control" id="new_ay_deadline" name="deadline_upload">
                        <div class="form-text small" style="font-size: 0.72rem;">Kosongkan agar periode langsung aktif tanpa batas tenggat waktu.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2.5 border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold shadow-2xs">
                        <i class="fas fa-plus me-1"></i> Tambahkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: Ubah Periode Kalender & Catatan Tahun Akademik -->
<div class="modal fade" id="modalEditPeriod" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-navy text-white px-4 py-3 border-0">
                <h6 class="modal-title text-white fw-bold mb-0" id="editPeriodTitle" style="color: #ffffff !important;">
                    <i class="fas fa-pencil me-1.5 text-warning"></i> Ubah Periode Kalender &amp; Catatan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/tahun-akademik/save') ?>" method="POST" onsubmit="return validatePeriodDateRange('edit_period_mulai', 'edit_period_selesai')">
                <input type="hidden" name="id" id="edit_period_setting_id" value="">
                <input type="hidden" name="tahun_akademik" id="edit_period_ta" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Tahun Akademik</label>
                        <input type="text" class="form-control bg-light" id="edit_period_ta_display" readonly>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_mulai" id="edit_period_mulai" required oninput="updateEditPeriodOverlapNotice()" onchange="updateEditPeriodOverlapNotice()">
                            <div class="form-text small" style="font-size: 0.7rem;">Bawaan: 1 Sept (bebas diubah)</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small text-secondary">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tanggal_selesai" id="edit_period_selesai" required oninput="updateEditPeriodOverlapNotice()" onchange="updateEditPeriodOverlapNotice()">
                            <div class="form-text small" style="font-size: 0.7rem;">Bawaan: 31 Agt (bebas diubah)</div>
                        </div>
                    </div>
                    <div id="editPeriodOverlapWarn" class="alert alert-warning py-2 px-3 rounded-3 small mb-3 d-none" style="font-size: 0.74rem;"></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Keterangan / Kebijakan LPM</label>
                        <input type="text" class="form-control" name="catatan" id="edit_period_catatan" placeholder="Contoh: Periode Reguler Semester Gasal & Genap">
                    </div>

                    <div class="form-check form-switch p-3 rounded-3 bg-light border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="edit_period_is_open" name="is_open" value="1">
                        <label class="form-check-label fw-bold text-dark small" for="edit_period_is_open" style="cursor: pointer;">
                            Status Periode: Aktif &amp; Buka Pengunggahan
                        </label>
                        <div class="text-muted small ps-4 mt-0.5" style="font-size: 0.72rem;">Dapat aktif bersamaan dengan periode lain (minimal 1 periode aktif).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2.5 border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold shadow-2xs">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 4: Setujui Permohonan Akses (Approve) -->
<div class="modal fade" id="modalApproveRequest" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white px-4 py-3 border-0">
                <h6 class="modal-title text-white fw-bold mb-0" style="color: #ffffff !important;">
                    <i class="fas fa-unlock me-1"></i> Persetujuan Akses Unggah Dokumen
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/upload-access/process-request') ?>" method="POST">
                <input type="hidden" name="request_id" id="approve_req_id" value="">
                <input type="hidden" name="action" value="approve">
                <div class="modal-body p-4">
                    <div class="alert alert-success border-0 p-3 rounded-3 mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-check-circle fs-5"></i>
                        <div class="small">
                            Menyetujui permohonan akses unggah untuk <strong id="approve_unit_name"></strong> pada Tahun Akademik <strong id="approve_ta_name"></strong>.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Durasi Masa Berlaku Akses Dispensasi <span class="text-danger">*</span></label>
                        <select class="form-select" name="durasi_hari" id="approve_durasi" onchange="toggleCustomExpiry(this.value)">
                            <option value="3">3 Hari ke Depan (Standar Pengunggahan Cepat)</option>
                            <option value="7" selected>7 Hari ke Depan (1 Minggu Penuh)</option>
                            <option value="14">14 Hari ke Depan (2 Minggu)</option>
                            <option value="30">30 Hari (1 Bulan Penuh)</option>
                            <option value="custom">Pilih Tanggal &amp; Jam Kustom...</option>
                        </select>
                    </div>

                    <div class="mb-3" id="custom_expiry_wrap" style="display: none;">
                        <label class="form-label fw-semibold small text-secondary">Tanggal &amp; Waktu Berakhir Kustom <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" name="custom_expired_at" id="custom_expired_at">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Catatan Persetujuan LPM (Opsional)</label>
                        <textarea class="form-control" name="catatan_lpm" rows="2" placeholder="Contoh: Diberikan akses dispensasi untuk kelengkapan berkas akreditasi..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2.5 border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-semibold text-white">
                        <i class="fas fa-check me-1"></i> Buka Akses Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 5: Tolak Permohonan Akses (Reject) -->
<div class="modal fade" id="modalRejectRequest" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-danger text-white px-4 py-3 border-0">
                <h6 class="modal-title text-white fw-bold mb-0" style="color: #ffffff !important;">
                    <i class="fas fa-ban me-1"></i> Tolak Permohonan Akses Unggah
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/upload-access/process-request') ?>" method="POST">
                <input type="hidden" name="request_id" id="reject_req_id" value="">
                <input type="hidden" name="action" value="reject">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="catatan_lpm" rows="3" required placeholder="Tuliskan alasan mengapa permohonan ini ditolak agar unit dapat memahaminya..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-2.5 border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-4 fw-semibold">
                        <i class="fas fa-ban me-1"></i> Tolak Permohonan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// 1. Toggle Switch Multi-Periode Aktif/Ditutup Tahun Akademik (AJAX)
function handleToggleActiveYear(id, taName, switchEl) {
    const isChecked = switchEl.checked;
    const allPeriodSwitches = document.querySelectorAll('.switch-ta-period');

    // Minimal harus ada 1 Tahun Akademik yang tetap aktif dibuka
    if (!isChecked) {
        const remainingActive = Array.from(allPeriodSwitches).filter(sw => sw.checked).length;
        if (remainingActive === 0) {
            switchEl.checked = true;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Minimal 1 Periode Aktif',
                    text: 'Minimal harus ada 1 Tahun Akademik yang tetap aktif dibuka. Silakan aktifkan periode lain terlebih dahulu sebelum menutup periode ini.',
                    confirmButtonText: 'Mengerti'
                });
            } else {
                alert('Minimal harus ada 1 Tahun Akademik yang tetap aktif dibuka.');
            }
            return;
        }
    }

    switchEl.disabled = true;
    const labelEl = document.getElementById('label_ta_' + id);
    const oldLabelHtml = labelEl ? labelEl.innerHTML : '';
    if (labelEl) {
        labelEl.innerHTML = '<span class="badge bg-secondary rounded-pill px-2 py-0.5"><i class="fas fa-spinner fa-spin me-1"></i>Memproses...</span>';
    }

    fetch('<?= base_url('admin/upload-access/toggle-active') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            id: id,
            is_active: isChecked ? 1 : 0
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (labelEl) {
                if (isChecked) {
                    labelEl.innerHTML = '<span class="badge bg-success rounded-pill px-2.5 py-1 shadow-2xs d-inline-flex align-items-center gap-1.5" style="font-size: 0.74rem; letter-spacing: 0.2px;"><i class="fas fa-circle-check"></i> Aktif &amp; Dibuka</span>';
                } else {
                    labelEl.innerHTML = '<span class="badge bg-light text-muted border rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.74rem;"><i class="fas fa-lock text-secondary"></i> Nonaktif (Ditutup)</span>';
                }
            }
            switchEl.disabled = false;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.message,
                    showConfirmButton: false,
                    timer: 2200
                });
            }
            setTimeout(() => {
                window.location.hash = '#tab-deadlines';
                window.location.reload();
            }, 650);
        } else {
            throw new Error(data.message || 'Gagal mengubah status aktif.');
        }
    })
    .catch(err => {
        switchEl.checked = !isChecked;
        switchEl.disabled = false;
        if (labelEl) labelEl.innerHTML = oldLabelHtml;
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Gagal', text: err.message || 'Terjadi kesalahan sistem.' });
        } else {
            alert(err.message || 'Terjadi kesalahan sistem.');
        }
    });
}

// 2. Buka Modal Atur Tenggat Waktu (Deadline)
let currentDeadlinePeriodEndDate = '';
function formatIndoShortDateStr(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
    const p = ymd.split('-');
    const mIdx = parseInt(p[1], 10) - 1;
    return `${parseInt(p[2], 10)} ${months[mIdx] || p[1]} ${p[0]}`;
}

function openDeadlineModal(data) {
    document.getElementById('deadline_ay_id').value = data.id || '';
    document.getElementById('deadline_ay_ta').value = data.tahun_akademik || '';
    document.getElementById('deadline_display_ta').textContent = data.tahun_akademik || '-';
    currentDeadlinePeriodEndDate = (data.tanggal_selesai || '').substring(0, 10);

    const endLabelEl = document.getElementById('presetEndAyLabel');
    if (endLabelEl) {
        if (currentDeadlinePeriodEndDate && /^\d{4}-\d{2}-\d{2}$/.test(currentDeadlinePeriodEndDate)) {
            endLabelEl.textContent = formatIndoShortDateStr(currentDeadlinePeriodEndDate) + ' (Akhir TA)';
        } else {
            endLabelEl.textContent = '31 Agt (Akhir TA)';
        }
    }
    
    const badgeWrap = document.getElementById('deadline_display_badge');
    if (data.is_active == 1) {
        badgeWrap.innerHTML = '<span class="badge bg-success rounded-pill px-2.5 py-1 shadow-2xs"><i class="fas fa-circle-check me-1"></i> Aktif &amp; Dibuka</span>';
    } else {
        badgeWrap.innerHTML = '<span class="badge bg-light text-muted border rounded-pill px-2.5 py-1">Nonaktif (Ditutup)</span>';
    }

    const hasDeadline = !!(data.deadline_upload && data.deadline_upload.trim() !== '');
    const switchEl = document.getElementById('deadline_has_deadline');
    switchEl.checked = hasDeadline;
    toggleDeadlineContainer(hasDeadline);

    if (hasDeadline) {
        document.getElementById('deadline_datetime_input').value = data.deadline_upload.replace(' ', 'T').substring(0, 16);
    } else {
        document.getElementById('deadline_datetime_input').value = '';
    }

    const modal = new bootstrap.Modal(document.getElementById('modalDeadlineSetting'));
    modal.show();
}

function toggleDeadlineContainer(isEnabled) {
    const box = document.getElementById('deadlineContainer');
    const boxOff = document.getElementById('deadlineContainerOff');
    const input = document.getElementById('deadline_datetime_input');
    
    if (isEnabled) {
        box.style.display = 'block';
        boxOff.style.display = 'none';
        input.required = true;
        if (!input.value) {
            setDeadlinePreset('end_ay');
        }
    } else {
        box.style.display = 'none';
        boxOff.style.display = 'block';
        input.required = false;
    }
}

function setDeadlinePreset(type) {
    const taVal = document.getElementById('deadline_ay_ta').value || '';
    const now = new Date();
    let targetDate = new Date();

    if (type === 'end_ay') {
        if (currentDeadlinePeriodEndDate && /^\d{4}-\d{2}-\d{2}$/.test(currentDeadlinePeriodEndDate)) {
            document.getElementById('deadline_datetime_input').value = `${currentDeadlinePeriodEndDate}T23:59`;
            return;
        }
        let endYear = now.getFullYear();
        if (taVal && taVal.includes('/')) {
            const parts = taVal.split('/');
            if (parts[1] && parts[1].length === 4) {
                endYear = parseInt(parts[1], 10);
            }
        }
        targetDate = new Date(endYear, 7, 31, 23, 59, 0); // fallback 31 Agustus 23:59
    } else if (type === 'plus_7') {
        targetDate.setDate(targetDate.getDate() + 7);
        targetDate.setHours(23, 59, 0, 0);
    } else if (type === 'plus_30') {
        targetDate.setDate(targetDate.getDate() + 30);
        targetDate.setHours(23, 59, 0, 0);
    }

    const y = targetDate.getFullYear();
    const m = String(targetDate.getMonth() + 1).padStart(2, '0');
    const d = String(targetDate.getDate()).padStart(2, '0');
    const hh = String(targetDate.getHours()).padStart(2, '0');
    const mm = String(targetDate.getMinutes()).padStart(2, '0');
    document.getElementById('deadline_datetime_input').value = `${y}-${m}-${d}T${hh}:${mm}`;
}

function defaultPeriodDatesForTa(taVal) {
    const m = String(taVal || '').trim().match(/^(\d{4})\/(\d{4})$/);
    if (m) {
        return { mulai: `${m[1]}-09-01`, selesai: `${m[2]}-08-31` };
    }
    return { mulai: '', selesai: '' };
}

function renderOverlapNotice(warnElId, targetTa, startVal, endVal) {
    const warnEl = document.getElementById(warnElId);
    if (!warnEl) return;
    if (!startVal || !endVal || endVal < startVal) {
        warnEl.classList.add('d-none');
        warnEl.innerHTML = '';
        return;
    }
    const ranges = Array.isArray(window.ACADEMIC_YEAR_RANGES) ? window.ACADEMIC_YEAR_RANGES : [];
    const normTa = String(targetTa || '').trim();
    const overlaps = ranges.filter(r =>
        r && r.tahun_akademik && r.tahun_akademik !== normTa &&
        r.tanggal_mulai && r.tanggal_selesai &&
        r.tanggal_mulai <= endVal && r.tanggal_selesai >= startVal
    );
    if (overlaps.length === 0) {
        warnEl.classList.add('d-none');
        warnEl.innerHTML = '';
        return;
    }
    const listText = overlaps
        .map(o => `<strong>${o.tahun_akademik}</strong> (${formatIndoShortDateStr(o.tanggal_mulai)} – ${formatIndoShortDateStr(o.tanggal_selesai)})`)
        .join(', ');
    warnEl.innerHTML = `<i class="fas fa-circle-info me-1 text-warning"></i> Rentang tanggal beririsan dengan ${listText}. Tetap dapat disimpan; pemetaan otomatis memprioritaskan periode Tahun Akademik terbaru.`;
    warnEl.classList.remove('d-none');
}

function validatePeriodDateRange(startId, endId) {
    const sEl = document.getElementById(startId);
    const eEl = document.getElementById(endId);
    if (sEl && eEl && sEl.value && eEl.value && eEl.value < sEl.value) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: 'Rentang Tanggal Tidak Valid', text: 'Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.' });
        } else {
            alert('Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.');
        }
        return false;
    }
    return true;
}

function markNewAyDateCustom() {
    const mEl = document.getElementById('new_ay_mulai');
    const sEl = document.getElementById('new_ay_selesai');
    if (mEl) mEl.dataset.manual = '1';
    if (sEl) sEl.dataset.manual = '1';
}

function syncNewAyDefaultDates() {
    const taVal = document.getElementById('new_ay_input')?.value || '';
    const defs = defaultPeriodDatesForTa(taVal);
    const mEl = document.getElementById('new_ay_mulai');
    const sEl = document.getElementById('new_ay_selesai');
    if (defs.mulai && mEl && mEl.dataset.manual !== '1') mEl.value = defs.mulai;
    if (defs.selesai && sEl && sEl.dataset.manual !== '1') sEl.value = defs.selesai;
    updateNewAyOverlapNotice();
}

function updateNewAyOverlapNotice() {
    renderOverlapNotice(
        'newAyOverlapWarn',
        document.getElementById('new_ay_input')?.value || '',
        document.getElementById('new_ay_mulai')?.value || '',
        document.getElementById('new_ay_selesai')?.value || ''
    );
}

function updateEditPeriodOverlapNotice() {
    renderOverlapNotice(
        'editPeriodOverlapWarn',
        document.getElementById('edit_period_ta')?.value || '',
        document.getElementById('edit_period_mulai')?.value || '',
        document.getElementById('edit_period_selesai')?.value || ''
    );
}

// 3. Tambah Tahun Akademik Baru (default langsung aktif tanpa wajib tenggat)
function openCreateYearModal() {
    document.getElementById('new_ay_input').value = '';
    const mEl = document.getElementById('new_ay_mulai');
    const sEl = document.getElementById('new_ay_selesai');
    if (mEl) { mEl.value = ''; mEl.dataset.manual = ''; }
    if (sEl) { sEl.value = ''; sEl.dataset.manual = ''; }
    document.getElementById('new_ay_is_active').checked = true;
    document.getElementById('new_ay_deadline').value = '';
    updateNewAyOverlapNotice();
    const modal = new bootstrap.Modal(document.getElementById('modalAddAcademicYear'));
    modal.show();
}

// 4. Ubah Periode Kalender & Catatan
function openEditPeriodModal(data) {
    const ta = data.tahun_akademik || '';
    const defs = defaultPeriodDatesForTa(ta);
    document.getElementById('edit_period_setting_id').value = data.setting_id || '';
    document.getElementById('edit_period_ta').value = ta;
    document.getElementById('edit_period_ta_display').value = ta;
    document.getElementById('edit_period_mulai').value = (data.tanggal_mulai || defs.mulai || '').substring(0, 10);
    document.getElementById('edit_period_selesai').value = (data.tanggal_selesai || defs.selesai || '').substring(0, 10);
    document.getElementById('edit_period_catatan').value = data.setting_catatan || data.keterangan || '';
    document.getElementById('edit_period_is_open').checked = (data.is_open == 1);
    
    document.getElementById('editPeriodTitle').innerHTML = '<i class="fas fa-pencil me-1.5 text-warning"></i> Ubah Periode Kalender TA: ' + ta;
    updateEditPeriodOverlapNotice();
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditPeriod'));
    modal.show();
}

// 5. Modal Persetujuan & Penolakan Akses
function openApproveModal(req) {
    document.getElementById('approve_req_id').value = req.id;
    const unitName = req.nama_prodi ? (req.jenjang + ' ' + req.nama_prodi) : ('Dekanat ' + (req.nama_fakultas || 'Fakultas'));
    document.getElementById('approve_unit_name').textContent = unitName;
    document.getElementById('approve_ta_name').textContent = req.tahun_akademik;
    
    const modal = new bootstrap.Modal(document.getElementById('modalApproveRequest'));
    modal.show();
}

function openRejectModal(req) {
    document.getElementById('reject_req_id').value = req.id;
    const modal = new bootstrap.Modal(document.getElementById('modalRejectRequest'));
    modal.show();
}

function toggleCustomExpiry(val) {
    document.getElementById('custom_expiry_wrap').style.display = (val === 'custom') ? 'block' : 'none';
}

// Menjaga tab tetap di tab yang dipilih jika URL hash ada
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#tab-requests') {
        const triggerEl = document.querySelector('#tab-requests-btn');
        if (triggerEl) {
            bootstrap.Tab.getOrCreateInstance(triggerEl).show();
        }
    } else if (window.location.hash === '#tab-deadlines') {
        const triggerEl = document.querySelector('#tab-deadlines-btn');
        if (triggerEl) {
            bootstrap.Tab.getOrCreateInstance(triggerEl).show();
        }
    }
});
</script>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
