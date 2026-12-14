<?php
/**
 * Admin Layout Sidebar
 * SPMI PPEPP UNIKA Soegijapranata
 * Design: LPM Design System (Navy + Purple)
 */
$currentUser = Auth::user();
$role        = $currentUser['role'] ?? '';
$currentUri  = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

// Notification counter for sidebar indicators
$sidebarRevisiCount = 0;
$sidebarPerluPerbaikanCount = 0;
$sidebarPendingReviewCount = 0;
$sidebarDraftCount = 0;
try {
    $sidebarDb = Database::getInstance()->getConnection();
    $sidebarProdiId = (int)($currentUser['prodi_id'] ?? Auth::prodiId());
    $sidebarFakultasId = (int)($currentUser['fakultas_id'] ?? Auth::fakultasId());

    if (Auth::isProdi() && $sidebarProdiId > 0) {
        $stmtRevisi = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE prodi_id = ? AND status_review IN ('revisi_gpm', 'perlu_perbaikan') AND deleted_at IS NULL
        ");
        $stmtRevisi->execute([$sidebarProdiId]);
        $sidebarRevisiCount = (int)$stmtRevisi->fetchColumn();
        $sidebarPerluPerbaikanCount = $sidebarRevisiCount;

        $stmtDraft = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE prodi_id = ? AND status_review = 'draft' AND deleted_at IS NULL
        ");
        $stmtDraft->execute([$sidebarProdiId]);
        $sidebarDraftCount = (int)$stmtDraft->fetchColumn();
    } elseif (Auth::isFakultas() && $sidebarFakultasId > 0) {
        $stmtRevisi = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE fakultas_id = ? AND level = 'fakultas' AND status_review IN ('revisi_gpm', 'perlu_perbaikan') AND deleted_at IS NULL
        ");
        $stmtRevisi->execute([$sidebarFakultasId]);
        $sidebarRevisiCount = (int)$stmtRevisi->fetchColumn();
        $sidebarPerluPerbaikanCount = $sidebarRevisiCount;

        $stmtDraft = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE fakultas_id = ? AND level = 'fakultas' AND status_review = 'draft' AND deleted_at IS NULL
        ");
        $stmtDraft->execute([$sidebarFakultasId]);
        $sidebarDraftCount = (int)$stmtDraft->fetchColumn();
    } elseif (($role === 'gpm' || Auth::isGpm()) && $sidebarFakultasId > 0) {
        // Dokumen baru menunggu telaah/review GPM
        $stmtPendingGpm = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE (fakultas_id = ? OR prodi_id IN (SELECT id FROM prodis WHERE fakultas_id = ?))
              AND status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL
        ");
        $stmtPendingGpm->execute([$sidebarFakultasId, $sidebarFakultasId]);
        $sidebarPendingGpmCount = (int)$stmtPendingGpm->fetchColumn();
        $sidebarPerluPerbaikanCount = $sidebarPendingGpmCount;

        // Dokumen dalam monitoring yang butuh tindakan GPM (Hasil perbaikan dari unit + Menunggu review GPM + Catatan baru dari LPM)
        // 'revisi_gpm' (sedang dikerjakan unit) tidak dihitung dalam notifikasi sesuai permintaan
        $stmtRevisi = $sidebarDb->prepare("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE (fakultas_id = ? OR prodi_id IN (SELECT id FROM prodis WHERE fakultas_id = ?))
              AND status_review IN ('sudah_diperbaiki', 'menunggu_review_gpm', 'belum_direview', 'revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL
        ");
        $stmtRevisi->execute([$sidebarFakultasId, $sidebarFakultasId]);
        $sidebarRevisiCount = (int)$stmtRevisi->fetchColumn();
        $sidebarDraftCount = 0;
    } elseif (Auth::isLpm()) {
        $stmtPending = $sidebarDb->query("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE status_review = 'menunggu_review_lpm' AND deleted_at IS NULL
        ");
        $sidebarPendingReviewCount = (int)$stmtPending->fetchColumn();

        $stmtPendingGpm = $sidebarDb->query("
            SELECT COUNT(*) FROM ppepp_documents 
            WHERE status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') 
              AND deleted_at IS NULL AND status_review != 'draft'
        ");
        $sidebarPendingGpmCount = (int)$stmtPendingGpm->fetchColumn();

        $stmtPendingReq = $sidebarDb->query("
            SELECT COUNT(*) FROM upload_access_requests 
            WHERE status = 'pending'
        ");
        $sidebarPendingReqCount = (int)$stmtPendingReq->fetchColumn();
    }
} catch (\Throwable $e) {
    $sidebarRevisiCount = 0;
    $sidebarPerluPerbaikanCount = 0;
    $sidebarPendingReviewCount = 0;
    $sidebarPendingGpmCount = 0;
    $sidebarPendingReqCount = 0;
    $sidebarDraftCount = 0;
}

/**
 * Helper: determine if a nav link should be "active"
 */
function sidebarIsActive(string $currentUri, string|array $match): string {
    if (is_array($match)) {
        foreach ($match as $m) {
            if (str_contains($currentUri, $m)) return 'active';
        }
        return '';
    }
    return str_contains($currentUri, $match) ? 'active' : '';
}
?>

<style>
@keyframes pulseRedDot {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    70% { transform: scale(1.15); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}
.sidebar-pulse-dot {
    width: 8px;
    height: 8px;
    background-color: #EF4444;
    border-radius: 50%;
    display: inline-block;
    animation: pulseRedDot 1.8s infinite;
}
</style>

<aside class="admin-sidebar" id="adminSidebar">

    <!-- Sidebar Header / Brand -->
    <div class="admin-sidebar-header d-flex align-items-center justify-content-between">
        <a href="<?= base_url(Auth::getDashboardRoute()) ?>" style="display:flex;align-items:center;gap:12px;text-decoration:none;min-width:0;" class="flex-grow-1">
            <div class="brand-logo-wrap" style="width:40px;height:40px;flex-shrink:0;">
                <img src="<?= base_url('assets/images/logo-unika.png') ?>" loading="lazy" decoding="async" alt="Logo UNIKA Soegijapranata" style="width:100%;height:100%;object-fit:contain;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.35));">
            </div>
            <div class="text-truncate">
                <div class="brand-title" style="font-family:var(--font-heading);font-weight:800;font-size:0.95rem;color:#fff;line-height:1.2;">SISTA 2</div>
                <div class="brand-subtitle text-truncate" style="font-size:0.65rem;color:rgba(255,255,255,0.72);letter-spacing:0.2px;line-height:1.25;">Monitoring &amp; Tahapan PPEPP</div>
            </div>
        </a>
        <button type="button" class="btn btn-sm text-white-50 p-1 ms-2 d-flex align-items-center justify-content-center rounded-2 border-0 bg-transparent" onclick="toggleSidebar()" title="Tutup / Sembunyikan Menu" style="width:30px;height:30px;">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>
    <!-- /Sidebar Header -->

    <!-- Sidebar Navigation -->
    <nav class="admin-sidebar-nav">

        <?php if (Auth::isLpm()): ?>

            <!-- Super Admin: Menu Utama LPM -->
            <?php if (Auth::canViewLpmMenu('dashboard') || Auth::canViewLpmMenu('review_dokumen') || Auth::canViewLpmMenu('monitoring_berkas') || Auth::canViewLpmMenu('monitoring_gpm')): ?>
            <div class="admin-nav-group">
                <div class="admin-nav-label">Menu Utama LPM</div>
                <?php if (Auth::canViewLpmMenu('dashboard')): ?>
                <a href="<?= base_url('admin/dashboard') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/dashboard') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-gauge"></i></span>
                    <span>Dashboard Utama</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('review_dokumen')): ?>
                <a href="<?= base_url('admin/review') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, ['admin/review', 'admin/review-dokumen', 'admin/review-prodi', 'admin/review-fakultas', 'admin/monitoring-dokumen']) ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-clipboard-check"></i></span>
                    <span>Pusat Review Dokumen</span>
                    <?php if ($sidebarPendingReviewCount > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto px-2 py-0.5 fw-bold" style="font-size: 0.7rem;" title="<?= $sidebarPendingReviewCount ?> dokumen menunggu verifikasi"><?= $sidebarPendingReviewCount ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('monitoring_berkas')): ?>
                <a href="<?= base_url('admin/monitoring-berkas') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, ['admin/monitoring-berkas', 'admin/monitoring-lalulintas']) ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-file-waveform"></i></span>
                    <span>Monitoring Dokumen</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('monitoring_gpm')): ?>
                <a href="<?= base_url('admin/monitoring-gpm') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/monitoring-gpm') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-users-viewfinder"></i></span>
                    <span>Monitoring Kinerja GPM</span>
                </a>
                <?php endif; ?>
                <a href="<?= base_url('admin/monitoring-kinerja-unit') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/monitoring-kinerja-unit') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-chart-line text-success"></i></span>
                    <span>Monitoring Kinerja Unit</span>
                </a>
            </div>
            <?php endif; ?>

            <!-- Super Admin: Data Master Institusi -->
            <?php if (Auth::canViewLpmMenu('upload_access') || Auth::canViewLpmMenu('master_fakultas') || Auth::canViewLpmMenu('master_prodi') || Auth::canViewLpmMenu('master_bidang')): ?>
            <div class="admin-nav-group">
                <div class="admin-nav-label">Data Master &amp; Kalender</div>
                <?php if (Auth::canViewLpmMenu('upload_access')): ?>
                <a href="<?= base_url('admin/upload-access') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, ['admin/upload-access', 'admin/tahun-akademik']) ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-calendar-check"></i></span>
                    <span>Tahun Akademik &amp; Akses Upload</span>
                    <?php if (!empty($sidebarPendingReqCount) && $sidebarPendingReqCount > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto px-2 py-0.5 fw-bold" style="font-size: 0.7rem;" title="<?= $sidebarPendingReqCount ?> permohonan izin buka akses"><?= $sidebarPendingReqCount ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('master_fakultas')): ?>
                <a href="<?= base_url('admin/fakultas') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/fakultas') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-landmark"></i></span>
                    <span>Master Fakultas</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('master_prodi')): ?>
                <a href="<?= base_url('admin/prodi') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/prodi') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-graduation-cap"></i></span>
                    <span>Master Program Studi</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::canViewLpmMenu('master_bidang')): ?>
                <a href="<?= base_url('admin/bidang') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/bidang') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-layer-group"></i></span>
                    <span>Master Bidang Mutu</span>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Super Admin: Manajemen Sistem Khusus Admin (tu.lpm@unika.ac.id) -->
            <?php if (Auth::isRootAdmin()): ?>
            <div class="admin-nav-group">
                <div class="admin-nav-label">Manajemen Sistem &amp; Akses</div>
                <a href="<?= base_url('admin/menu-permissions') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/menu-permissions') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-shield-halved"></i></span>
                    <span>Hak Akses Menu LPM</span>
                </a>
                <a href="<?= base_url('admin/landing-settings') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/landing-settings') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-sliders"></i></span>
                    <span>Kelola Beranda &amp; Footer</span>
                </a>
                <a href="<?= base_url('admin/users') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'admin/users') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-users-gear"></i></span>
                    <span>Manajemen Pengguna</span>
                </a>
            </div>
            <?php endif; ?>

        <?php elseif (Auth::isFakultas()): ?>

            <!-- Dekanat Fakultas: Info Fakultas -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Dekanat: <?= htmlspecialchars($currentUser['fakultas_name'] ?? 'Fakultas') ?></div>
                <a href="<?= base_url('fakultas/dashboard') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/dashboard') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-gauge"></i></span>
                    <span>Dashboard Dekanat</span>
                    <?php if ($sidebarPerluPerbaikanCount > 0): ?>
                        <span class="ms-auto sidebar-pulse-dot" title="<?= $sidebarPerluPerbaikanCount ?> dokumen perlu perbaikan"></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Dekanat: Dokumen PPEPP -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Dokumen Mutu Fakultas</div>
                <a href="<?= base_url('fakultas/dokumen') ?>"
                   class="admin-nav-link <?= (str_contains($currentUri, 'fakultas/dokumen') && !str_contains($currentUri, 'create') && !str_contains($currentUri, 'arsip')) ? 'active' : '' ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-folder-open"></i></span>
                    <span>Daftar Dokumen</span>
                </a>
                <a href="<?= base_url('fakultas/perbaikan') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/perbaikan') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-wrench"></i></span>
                    <span>Perbaikan Dokumen</span>
                    <?php if ($sidebarPerluPerbaikanCount > 0): ?>
                        <span class="ms-auto d-inline-flex align-items-center gap-1.5" title="<?= $sidebarPerluPerbaikanCount ?> dokumen perlu perbaikan segera">
                            <span class="sidebar-pulse-dot"></span>
                            <span class="badge bg-danger rounded-pill px-2 py-0.5 text-white fw-bold shadow-xs" style="font-size: 0.68rem; letter-spacing: 0.2px;"><?= $sidebarPerluPerbaikanCount ?></span>
                        </span>
                    <?php elseif ($sidebarRevisiCount > 0): ?>
                        <span class="ms-auto badge bg-secondary rounded-pill px-2 py-0.5" style="font-size:0.65rem;"><?= $sidebarRevisiCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= base_url('fakultas/draft') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/draft') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-file-pen"></i></span>
                    <span>Draf Dokumen</span>
                    <?php if ($sidebarDraftCount > 0): ?>
                        <span class="ms-auto badge bg-secondary rounded-pill" style="font-size:0.62rem; padding: 0.25em 0.5em;"><?= $sidebarDraftCount ?></span>
                    <?php endif; ?>
                </a>
                <!-- Dropdown Unggah Dokumen Fakultas -->
                <div class="admin-nav-dropdown <?= (str_contains($currentUri, 'fakultas/dokumen/create') || str_contains($currentUri, 'fakultas/dokumen/cycles')) ? 'active open' : '' ?>">
                    <a href="<?= base_url('fakultas/dokumen/create') ?>"
                       class="admin-nav-link admin-nav-dropdown-toggle <?= (str_contains($currentUri, 'fakultas/dokumen/create') || str_contains($currentUri, 'fakultas/dokumen/cycles')) ? 'active' : '' ?>">
                        <span class="nav-icon-wrap"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span>Unggah Dokumen</span>
                        <i class="fas fa-chevron-down ms-auto chevron-icon"></i>
                    </a>
                    <div class="admin-nav-submenu">
                        <a href="<?= base_url('fakultas/dokumen/create') ?>"
                           class="admin-nav-sublink <?= sidebarIsActive($currentUri, 'fakultas/dokumen/create') ?>">
                            <i class="fas fa-file-circle-plus"></i>
                            <span>Unggah Dokumen Baru</span>
                        </a>
                        <a href="<?= base_url('fakultas/dokumen/cycles') ?>"
                           class="admin-nav-sublink <?= sidebarIsActive($currentUri, 'fakultas/dokumen/cycles') ?>">
                            <i class="fas fa-folder-tree"></i>
                            <span>Judul yang Sudah Ada</span>
                        </a>
                    </div>
                </div>
                <a href="<?= base_url('fakultas/dokumen/arsip') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/dokumen/arsip') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-trash-can"></i></span>
                    <span>Dokumen Terhapus</span>
                </a>
            </div>

            <!-- Dekanat: Profil Pimpinan Dekanat -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Profil Pimpinan</div>
                <a href="<?= base_url('fakultas/dekanat') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/dekanat') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-users-rectangle"></i></span>
                    <span>Profil Dekanat</span>
                </a>
            </div>

            <!-- Dekanat: Rapor Kinerja Mutu -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Kinerja Mutu</div>
                <a href="<?= base_url('fakultas/rapor-kinerja') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'fakultas/rapor-kinerja') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-award text-warning"></i></span>
                    <span>Rapor Kinerja Mutu</span>
                </a>
            </div>

        <?php elseif (Auth::isProdi()): ?>

            <!-- Pimpinan Prodi: Info Prodi -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Pimpinan: <?= htmlspecialchars($currentUser['prodi_name'] ?? 'Program Studi') ?></div>
                <a href="<?= base_url('prodi/dashboard') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/dashboard') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-gauge"></i></span>
                    <span>Dashboard Program Studi</span>
                    <?php if ($sidebarPerluPerbaikanCount > 0): ?>
                        <span class="ms-auto sidebar-pulse-dot" title="<?= $sidebarPerluPerbaikanCount ?> dokumen perlu perbaikan"></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Pimpinan Prodi: Dokumen PPEPP -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Dokumen PPEPP</div>
                <a href="<?= base_url('prodi/dokumen') ?>"
                   class="admin-nav-link <?= (str_contains($currentUri, 'prodi/dokumen') && !str_contains($currentUri, 'create') && !str_contains($currentUri, 'cycles') && !str_contains($currentUri, 'arsip')) ? 'active' : '' ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-folder-open"></i></span>
                    <span>Daftar Dokumen</span>
                </a>
                <a href="<?= base_url('prodi/perbaikan') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/perbaikan') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-wrench"></i></span>
                    <span>Perbaikan Dokumen</span>
                    <?php if ($sidebarPerluPerbaikanCount > 0): ?>
                        <span class="ms-auto d-inline-flex align-items-center gap-1.5" title="<?= $sidebarPerluPerbaikanCount ?> dokumen perlu perbaikan segera">
                            <span class="sidebar-pulse-dot"></span>
                            <span class="badge bg-danger rounded-pill px-2 py-0.5 text-white fw-bold shadow-xs" style="font-size: 0.68rem; letter-spacing: 0.2px;"><?= $sidebarPerluPerbaikanCount ?></span>
                        </span>
                    <?php elseif ($sidebarRevisiCount > 0): ?>
                        <span class="ms-auto badge bg-secondary rounded-pill px-2 py-0.5" style="font-size:0.65rem;"><?= $sidebarRevisiCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= base_url('prodi/draft') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/draft') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-file-pen"></i></span>
                    <span>Draf Dokumen</span>
                    <?php if ($sidebarDraftCount > 0): ?>
                        <span class="ms-auto badge bg-secondary rounded-pill" style="font-size:0.62rem; padding: 0.25em 0.5em;"><?= $sidebarDraftCount ?></span>
                    <?php endif; ?>
                </a>
                <!-- Dropdown Unggah Dokumen Prodi -->
                <div class="admin-nav-dropdown <?= (str_contains($currentUri, 'prodi/dokumen/create') || str_contains($currentUri, 'prodi/dokumen/cycles')) ? 'active open' : '' ?>">
                    <a href="<?= base_url('prodi/dokumen/create') ?>"
                       class="admin-nav-link admin-nav-dropdown-toggle <?= (str_contains($currentUri, 'prodi/dokumen/create') || str_contains($currentUri, 'prodi/dokumen/cycles')) ? 'active' : '' ?>">
                        <span class="nav-icon-wrap"><i class="fas fa-cloud-arrow-up"></i></span>
                        <span>Unggah Dokumen</span>
                        <i class="fas fa-chevron-down ms-auto chevron-icon"></i>
                    </a>
                    <div class="admin-nav-submenu">
                        <a href="<?= base_url('prodi/dokumen/create') ?>"
                           class="admin-nav-sublink <?= sidebarIsActive($currentUri, 'prodi/dokumen/create') ?>">
                            <i class="fas fa-file-circle-plus"></i>
                            <span>Unggah Dokumen Baru</span>
                        </a>
                        <a href="<?= base_url('prodi/dokumen/cycles') ?>"
                           class="admin-nav-sublink <?= sidebarIsActive($currentUri, 'prodi/dokumen/cycles') ?>">
                            <i class="fas fa-folder-tree"></i>
                            <span>Judul yang Sudah Ada</span>
                        </a>
                    </div>
                </div>
                <a href="<?= base_url('prodi/dokumen/arsip') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/dokumen/arsip') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-trash-can"></i></span>
                    <span>Dokumen Terhapus</span>
                </a>
            </div>

            <!-- Pimpinan Prodi: Profil Pimpinan -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Profil Pimpinan</div>
                <a href="<?= base_url('prodi/kaprodi') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/kaprodi') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-user-tie"></i></span>
                    <span>Profil Pimpinan Prodi</span>
                </a>
            </div>

            <!-- Pimpinan Prodi: Rapor Kinerja Mutu -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Kinerja Mutu</div>
                <a href="<?= base_url('prodi/rapor-kinerja') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'prodi/rapor-kinerja') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-award text-warning"></i></span>
                    <span>Rapor Kinerja Mutu</span>
                </a>
            </div>

        <?php elseif ($role === 'gpm'): ?>

            <!-- GPM: Info Fakultas & Ruang Lingkup -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">GPM: <?= htmlspecialchars($currentUser['fakultas_name'] ?? 'Fakultas') ?></div>
                <a href="<?= base_url('gpm/dashboard') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'gpm/dashboard') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-gauge"></i></span>
                    <span>Dashboard GPM</span>
                    <?php if (!empty($sidebarPendingGpmCount) && $sidebarPendingGpmCount > 0): ?>
                        <span class="ms-auto sidebar-pulse-dot" title="<?= $sidebarPendingGpmCount ?> dokumen menunggu review GPM"></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- GPM: Review Dokumen Mutu -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Review Dokumen Mutu</div>
                <a href="<?= base_url('gpm/dokumen') ?>"
                   class="admin-nav-link <?= (str_contains($currentUri, 'gpm/dokumen') || str_contains($currentUri, 'gpm/review')) ? 'active' : '' ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-clipboard-check text-warning"></i></span>
                    <span>Review Dokumen Mutu</span>
                    <?php if (!empty($sidebarPendingGpmCount) && $sidebarPendingGpmCount > 0): ?>
                        <span class="ms-auto d-inline-flex align-items-center gap-1.5" title="<?= $sidebarPendingGpmCount ?> dokumen menunggu review GPM">
                            <span class="sidebar-pulse-dot"></span>
                            <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5 fw-bold shadow-xs" style="font-size: 0.68rem; letter-spacing: 0.2px;"><?= $sidebarPendingGpmCount ?></span>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="<?= base_url('gpm/perbaikan') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'gpm/perbaikan') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-clock-rotate-left text-danger"></i></span>
                    <span>Monitoring Dokumen Revisi</span>
                    <?php if (!empty($sidebarRevisiCount) && $sidebarRevisiCount > 0): ?>
                        <span class="ms-auto badge bg-danger rounded-pill px-2 py-0.5 text-white" style="font-size:0.65rem;"><?= $sidebarRevisiCount ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- GPM: Master Mutu Fakultas -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Master Mutu Fakultas</div>
                <a href="<?= base_url('gpm/master-standar') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'gpm/master-standar') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-layer-group text-info"></i></span>
                    <span>Master Bidang &amp; Standar</span>
                </a>
            </div>

            <!-- GPM: Evaluasi & Monitoring Kinerja -->
            <div class="admin-nav-group">
                <div class="admin-nav-label">Evaluasi &amp; Pemantauan</div>
                <a href="<?= base_url('gpm/monitoring-kinerja') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'gpm/monitoring-kinerja') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-chart-line text-success"></i></span>
                    <span>Monitoring Kinerja Unit</span>
                </a>
                <a href="<?= base_url('gpm/rekapitulasi') ?>"
                   class="admin-nav-link <?= sidebarIsActive($currentUri, 'gpm/rekapitulasi') ?>">
                    <span class="nav-icon-wrap"><i class="fas fa-table-list text-primary"></i></span>
                    <span>Rekapitulasi Unit &amp; PPEPP</span>
                </a>
            </div>

        <?php endif; ?>

        <!-- Sesi Akun (All Roles) -->
        <div class="admin-nav-group mt-3">
            <div class="admin-nav-label">Sesi Akun</div>
            <a href="<?= base_url('logout') ?>" class="admin-nav-link"
               style="color:rgba(252,165,165,0.85);"
               onmouseover="this.style.background='rgba(239,68,68,0.18)';this.style.color='#fca5a5';"
               onmouseout="this.style.background='';this.style.color='rgba(252,165,165,0.85)';">
                <span class="nav-icon-wrap" style="background:rgba(239,68,68,0.15);color:#ef4444;"><i class="fas fa-arrow-right-from-bracket"></i></span>
                <span>Keluar (Logout)</span>
            </a>
        </div>

    </nav>
    <!-- /Sidebar Navigation -->

    <!-- Sidebar Footer: Role Info -->
    <?php
    $sidebarOfficialTitle = Auth::getOfficialTitle();
    ?>
    <div class="admin-sidebar-footer">
        <div style="display:flex;align-items:center;gap:10px;">
            <?php 
            $sbAvatarUrl = user_avatar_url($currentUser['avatar'] ?? null);
            if ($sbAvatarUrl): 
            ?>
                <img src="<?= htmlspecialchars($sbAvatarUrl) ?>" loading="lazy" decoding="async" alt="Avatar" class="rounded-circle" style="width:28px;height:28px;object-fit:cover;flex-shrink:0;border:1.5px solid rgba(255,255,255,0.3);">
            <?php else: ?>
                <div style="width:8px;height:8px;border-radius:50%;background:#4ade80;flex-shrink:0;box-shadow:0 0 6px rgba(74,222,128,0.6);"></div>
            <?php endif; ?>
            <div class="text-truncate">
                <div style="font-family:var(--font-heading);font-size:0.7rem;font-weight:600;color:rgba(255,255,255,0.5);">Identitas Penugasan</div>
                <div style="font-size:0.75rem;color:rgba(255,255,255,0.85);font-weight:600;" class="text-truncate" title="<?= htmlspecialchars($sidebarOfficialTitle) ?>">
                    <?= htmlspecialchars($sidebarOfficialTitle) ?>
                </div>
            </div>
        </div>
    </div>

</aside>

<!-- Sidebar JS Toggle with Desktop Collapse & Mobile Drawer -->
<script>
(function() {
    // Sync state on load
    if (window.innerWidth > 991.98) {
        var isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true' || 
                          (localStorage.getItem('admin_sidebar_collapsed') === null && document.body.classList.contains('sidebar-collapsed'));
        if (isCollapsed) {
            document.documentElement.classList.add('sidebar-collapsed');
            document.body.classList.add('sidebar-collapsed');
        } else {
            document.documentElement.classList.remove('sidebar-collapsed');
            document.body.classList.remove('sidebar-collapsed');
        }
    } else {
        // Mobile drawer defaults
        document.documentElement.classList.remove('sidebar-collapsed');
        document.body.classList.remove('sidebar-collapsed');
    }
})();

function toggleSidebar() {
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var isMobile = window.innerWidth <= 991.98;

    if (isMobile) {
        if (!sidebar) return;
        var isOpen = sidebar.classList.contains('sidebar-open');
        if (isOpen) {
            sidebar.classList.remove('sidebar-open');
            if (overlay) overlay.classList.remove('active');
            document.body.style.overflow = '';
        } else {
            sidebar.classList.add('sidebar-open');
            if (overlay) overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    } else {
        // Desktop collapse toggle: check if either html or body currently has the collapsed class
        var currentlyCollapsed = document.documentElement.classList.contains('sidebar-collapsed') || 
                                 document.body.classList.contains('sidebar-collapsed');
        
        if (currentlyCollapsed) {
            // Expand / Open sidebar
            document.documentElement.classList.remove('sidebar-collapsed');
            document.body.classList.remove('sidebar-collapsed');
            try {
                localStorage.setItem('admin_sidebar_collapsed', 'false');
                document.cookie = "sidebar_collapsed=0; path=/; max-age=2592000; SameSite=Lax";
            } catch(e) {}
        } else {
            // Collapse / Close sidebar
            document.documentElement.classList.add('sidebar-collapsed');
            document.body.classList.add('sidebar-collapsed');
            try {
                localStorage.setItem('admin_sidebar_collapsed', 'true');
                document.cookie = "sidebar_collapsed=1; path=/; max-age=2592000; SameSite=Lax";
            } catch(e) {}
        }
    }
}

// Make globally accessible
window.toggleSidebar = toggleSidebar;

// Handle resize events smoothly
window.addEventListener('resize', function() {
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('sidebarOverlay');
    
    if (window.innerWidth > 991.98) {
        if (sidebar) sidebar.classList.remove('sidebar-open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
        
        var isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true';
        if (isCollapsed) {
            document.documentElement.classList.add('sidebar-collapsed');
            document.body.classList.add('sidebar-collapsed');
        } else {
            document.documentElement.classList.remove('sidebar-collapsed');
            document.body.classList.remove('sidebar-collapsed');
        }
    } else {
        // Switching to mobile
        document.documentElement.classList.remove('sidebar-collapsed');
        document.body.classList.remove('sidebar-collapsed');
    }
});
</script>
