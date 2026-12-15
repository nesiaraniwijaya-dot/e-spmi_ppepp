<?php
/**
 * Admin Layout Header
 * SPMI PPEPP UNIKA Soegijapranata
 * Design: LPM Design System (Navy + Purple Theme)
 */
$currentUser = Auth::user();
$isAdminLayout = true;

// Notification items for Prodi, Fakultas, and GPM (Perlu Perbaikan & Sudah Diperbaiki / Menunggu Verifikasi LPM)
$notificationItems = [];
$notificationCount = 0;
$headerUrgentCount = null;
$headerProdiId = (int)($currentUser['prodi_id'] ?? Auth::prodiId());
$headerFakultasId = (int)($currentUser['fakultas_id'] ?? Auth::fakultasId());

if ($currentUser && Auth::isProdi() && $headerProdiId > 0) {
    try {
        $headerDb = Database::getInstance()->getConnection();
        $stmt = $headerDb->prepare("
            SELECT id, nama_dokumen, nomor_dokumen, siklus, catatan_review, gpm_catatan, status_review, reviewed_at, gpm_reviewed_at, updated_at
            FROM ppepp_documents
            WHERE prodi_id = ? AND status_review IN ('revisi_gpm', 'perlu_perbaikan') AND deleted_at IS NULL
            ORDER BY GREATEST(
                COALESCE(gpm_reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(updated_at, '1970-01-01 00:00:00')
            ) DESC, id DESC
        ");
        $stmt->execute([$headerProdiId]);
        $notificationItems = $stmt->fetchAll() ?: [];
        $notificationCount = count($notificationItems);
    } catch (\Throwable $e) {
        $notificationItems = [];
        $notificationCount = 0;
    }
} elseif ($currentUser && Auth::isFakultas() && $headerFakultasId > 0) {
    try {
        $headerDb = Database::getInstance()->getConnection();
        $stmt = $headerDb->prepare("
            SELECT id, nama_dokumen, nomor_dokumen, siklus, catatan_review, gpm_catatan, status_review, reviewed_at, gpm_reviewed_at, updated_at
            FROM ppepp_documents
            WHERE fakultas_id = ? AND level = 'fakultas' AND status_review IN ('revisi_gpm', 'perlu_perbaikan') AND deleted_at IS NULL
            ORDER BY GREATEST(
                COALESCE(gpm_reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(updated_at, '1970-01-01 00:00:00')
            ) DESC, id DESC
        ");
        $stmt->execute([$headerFakultasId]);
        $notificationItems = $stmt->fetchAll() ?: [];
        $notificationCount = count($notificationItems);
    } catch (\Throwable $e) {
        $notificationItems = [];
        $notificationCount = 0;
    }
} elseif ($currentUser && (Auth::isGpm() || ($currentUser['role'] ?? '') === 'gpm') && $headerFakultasId > 0) {
    try {
        $headerDb = Database::getInstance()->getConnection();
        $stmtCnt = $headerDb->prepare("
            SELECT COUNT(*) AS total_cnt,
                   SUM(CASE WHEN status_review IN ('revisi_lpm', 'perlu_perbaikan') THEN 1 ELSE 0 END) AS urgent_cnt
            FROM ppepp_documents
            WHERE (fakultas_id = ? OR prodi_id IN (SELECT id FROM prodis WHERE fakultas_id = ?))
              AND status_review IN ('revisi_lpm', 'menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL
        ");
        $stmtCnt->execute([$headerFakultasId, $headerFakultasId]);
        $cntRow = $stmtCnt->fetch() ?: [];
        $notificationCount = (int)($cntRow['total_cnt'] ?? 0);
        $headerUrgentCount = (int)($cntRow['urgent_cnt'] ?? 0);

        $stmt = $headerDb->prepare("
            SELECT id, nama_dokumen, nomor_dokumen, siklus, catatan_review, gpm_catatan, lpm_catatan, status_review, reviewed_at, gpm_reviewed_at, lpm_reviewed_at, updated_at
            FROM ppepp_documents
            WHERE (fakultas_id = ? OR prodi_id IN (SELECT id FROM prodis WHERE fakultas_id = ?))
              AND status_review IN ('revisi_lpm', 'menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL
            ORDER BY FIELD(status_review, 'revisi_lpm', 'sudah_diperbaiki', 'menunggu_review_gpm', 'belum_direview'), updated_at DESC
            LIMIT 20
        ");
        $stmt->execute([$headerFakultasId, $headerFakultasId]);
        $notificationItems = $stmt->fetchAll() ?: [];
    } catch (\Throwable $e) {
        $notificationItems = [];
        $notificationCount = 0;
        $headerUrgentCount = 0;
    }
} elseif ($currentUser && Auth::isLpm()) {
    try {
        $headerDb = Database::getInstance()->getConnection();
        $stmt = $headerDb->query("
            SELECT id, nama_dokumen, nomor_dokumen, siklus, catatan_review, gpm_catatan, lpm_catatan, status_review, reviewed_at, gpm_reviewed_at, lpm_reviewed_at, updated_at
            FROM ppepp_documents
            WHERE status_review = 'menunggu_review_lpm' AND deleted_at IS NULL
            ORDER BY updated_at DESC
            LIMIT 15
        ");
        $notificationItems = $stmt->fetchAll() ?: [];
        $notificationCount = count($notificationItems);
    } catch (\Throwable $e) {
        $notificationItems = [];
        $notificationCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?>Panel Admin - <?= APP_NAME ?></title>
    <meta name="description" content="Panel Administrasi SISTA 2 <?= INSTITUTION_NAME ?>">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- LPM Design System Stylesheet -->
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <!-- Sub Standar Mutu Picker Helper -->
    <script src="<?= asset('js/sub_standar_picker.js') ?>"></script>
    <!-- Batch Document Card Completeness Gatekeeper -->
    <script src="<?= asset('js/batch_doc_card_gate.js') ?>"></script>
    <script>
        window.BASE_URL = '<?= base_url() ?>';
        window.IS_USER_LOGGED_IN = <?= Auth::check() ? 'true' : 'false' ?>;
        window.LOGIN_URL = '<?= base_url("login") ?>';
        window.autoPairTahunAkademik = function(input, event) {
            if (!input) return;
            if (event && (
                event.inputType === 'deleteContentBackward' || 
                event.inputType === 'deleteContentForward' || 
                event.key === 'Backspace' || 
                event.key === 'Delete'
            )) {
                return;
            }
            let val = (input.value || '').trim();
            if (!val) return;
            let formatted = null;
            if (/^\d{4}$/.test(val)) {
                const y1 = parseInt(val, 10);
                if (y1 >= 1990 && y1 <= 2099) formatted = y1 + '/' + (y1 + 1);
            } else if (/^(\d{4})[\/-]$/.test(val)) {
                const y1 = parseInt(val.substring(0, 4), 10);
                if (y1 >= 1990 && y1 <= 2099) formatted = y1 + '/' + (y1 + 1);
            } else if (/^(\d{4})-(\d{4})$/.test(val)) {
                const m = val.match(/^(\d{4})-(\d{4})$/);
                formatted = m[1] + '/' + m[2];
            } else if (/^(\d{4})[\/-](\d{2})$/.test(val)) {
                const m = val.match(/^(\d{4})[\/-](\d{2})$/);
                const century = m[1].substring(0, 2);
                formatted = m[1] + '/' + century + m[2];
            } else if (/^(\d{4})\/(\d{4})$/.test(val)) {
                const m = val.match(/^(\d{4})\/(\d{4})$/);
                const y1 = parseInt(m[1], 10);
                const y2 = parseInt(m[2], 10);
                const selStart = (typeof input.selectionStart === 'number') ? input.selectionStart : 9;
                const isActiveEdit = !!(event && (event.type === 'input' || event.type === 'keyup' || event.type === 'paste'));
                if (y1 >= 1990 && y1 <= 2099 && y2 !== y1 + 1 && isActiveEdit && selStart <= 5) {
                    formatted = y1 + '/' + (y1 + 1);
                }
            } else if (event && (event.type === 'blur' || event.type === 'focusout' || event.type === 'change')) {
                const match4 = val.match(/^(\d{4})/);
                if (match4) {
                    const y1 = parseInt(match4[1], 10);
                    if (y1 >= 1990 && y1 <= 2099) formatted = y1 + '/' + (y1 + 1);
                }
            }
            if (formatted && formatted !== input.value) {
                const prevCaret = (typeof input.selectionStart === 'number') ? input.selectionStart : formatted.length;
                const hadFullPairBefore = /^\d{4}\/\d{4}$/.test(val);
                input.value = formatted;
                try {
                    if (typeof input.setSelectionRange === 'function') {
                        const pos = (hadFullPairBefore && prevCaret <= 4) ? prevCaret : input.value.length;
                        input.setSelectionRange(pos, pos);
                    }
                } catch (err) {}
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        window.calculateTahunAkademikFromDate = function(dateStr) {
            if (!dateStr) return '';
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const year = parseInt(parts[0], 10);
                const month = parseInt(parts[1], 10);
                if (!isNaN(year) && !isNaN(month)) {
                    return (month >= 9) ? (year + '/' + (year + 1)) : ((year - 1) + '/' + year);
                }
            }
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return '';
            const year = d.getFullYear();
            const month = d.getMonth() + 1;
            return (month >= 9) ? (year + '/' + (year + 1)) : ((year - 1) + '/' + year);
        };
        (function() {
            var isDesktop = window.innerWidth > 991.98;
            var storedCollapsed = localStorage.getItem('admin_sidebar_collapsed');
            var isCollapsed = false;
            if (storedCollapsed !== null) {
                isCollapsed = storedCollapsed === 'true';
            } else {
                isCollapsed = <?= (isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === '1') ? 'true' : 'false' ?>;
            }

            if (isDesktop && isCollapsed) {
                document.documentElement.classList.add('sidebar-collapsed');
                document.addEventListener('DOMContentLoaded', function() {
                    if (document.body) document.body.classList.add('sidebar-collapsed');
                });
            } else {
                document.documentElement.classList.remove('sidebar-collapsed');
                document.addEventListener('DOMContentLoaded', function() {
                    if (document.body) document.body.classList.remove('sidebar-collapsed');
                });
            }
        })();
    </script>
</head>
<body class="<?= (isset($_COOKIE['sidebar_collapsed']) && $_COOKIE['sidebar_collapsed'] === '1') ? 'sidebar-collapsed' : '' ?>">

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Admin Sidebar -->
<?php require_once ROOT_PATH . '/views/layouts/admin_sidebar.php'; ?>

<!-- Main Content Area -->
<div class="admin-content" id="adminContent">

    <!-- Admin Topbar -->
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <!-- Sidebar Toggle (Desktop Collapse & Mobile Drawer) -->
            <button type="button" class="sidebar-toggle-btn" onclick="toggleSidebar()" id="sidebarToggle" title="Buka/Tutup Menu Sidebar" aria-label="Buka/Tutup Menu Sidebar">
                <i class="fas fa-bars"></i>
            </button>

            <div>
                <div class="admin-topbar-title">
                    <?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard' ?>
                </div>
                <div style="font-size:0.72rem;color:var(--text-muted);">SISTA 2 &bull; Monitoring dan Implementasi Tahapan PPEPP &amp; Rencana Aksi</div>
            </div>
        </div>

        <!-- Topbar Right: User Info & Actions -->
        <div class="d-flex align-items-center gap-2">
            <!-- Tombol Cepat Menuju Web Publik -->
            <a href="<?= base_url() ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 shadow-2xs text-decoration-none" title="Buka Portal Web Publik">
                <i class="fas fa-globe me-1"></i>
                <span class="d-none d-sm-inline fw-semibold" style="font-size: 0.78rem;">Lihat Web Publik</span>
            </a>

            <!-- Tombol Beralih Peran (Multi-Penugasan) -->
            <?php if (Auth::hasMultipleAssignments()): 
                $topbarAssignments = Auth::getAssignments();
                $currentActiveId = Auth::activeAssignmentId();
            ?>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-bold" 
                            type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Beralih Peran Aktif">
                        <i class="fas fa-arrows-rotate text-warning"></i>
                        <span class="d-none d-md-inline" style="font-size: 0.78rem;">Ganti Peran</span>
                        <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.65rem;"><?= count($topbarAssignments) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 p-2 rounded-4" style="min-width: 290px;">
                        <li class="px-2 py-1 text-muted small fw-bold text-uppercase border-bottom mb-1" style="font-size: 0.68rem;">
                            <i class="fas fa-id-badge me-1"></i> Penugasan Resmi Anda
                        </li>
                        <?php foreach ($topbarAssignments as $asg): 
                            $isActiveAsg = ($currentActiveId ? $currentActiveId == $asg['id'] : ($asg['role'] === Auth::role() && $asg['prodi_id'] == Auth::prodiId() && $asg['fakultas_id'] == Auth::fakultasId()));
                            $asgTitle = match($asg['role']) {
                                'dekan' => 'Dekan ' . ($asg['nama_fakultas'] ?? ''),
                                'wadek' => 'Wakil Dekan ' . ($asg['nama_fakultas'] ?? ''),
                                'kaprodi' => 'Kaprodi ' . ($asg['nama_prodi'] ?? ''),
                                'sekprodi' => 'Sekprodi ' . ($asg['nama_prodi'] ?? ''),
                                default => Auth::getRoleLabel($asg['role'])
                            };
                            $asgSub = !empty($asg['nama_prodi']) ? ($asg['nama_fakultas'] ?? '') : 'Tingkat Dekanat';
                            $asgIcon = in_array($asg['role'], ['dekan', 'wadek']) ? 'fa-landmark text-primary' : 'fa-graduation-cap text-success';
                        ?>
                            <li>
                                <a href="<?= base_url('auth/switch-role/' . $asg['id']) ?>" 
                                   class="dropdown-item rounded-3 py-2 px-2.5 d-flex align-items-center justify-content-between mb-1 <?= $isActiveAsg ? 'bg-primary-subtle text-primary fw-bold' : 'hover-bg-light' ?>">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <i class="fas <?= $asgIcon ?> flex-shrink-0"></i>
                                        <div class="text-truncate">
                                            <div class="small text-truncate"><?= htmlspecialchars($asgTitle) ?></div>
                                            <div class="text-muted" style="font-size: 0.68rem;">
                                                <?= htmlspecialchars($asgSub) ?>
                                                <?php if (!empty($asg['nama_lengkap_gelar'])): ?>
                                                    &bull; <span class="text-primary fw-semibold"><?= htmlspecialchars($asg['nama_lengkap_gelar']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($isActiveAsg): ?>
                                        <span class="badge bg-primary text-white rounded-pill ms-2" style="font-size: 0.62rem;">Aktif</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Notification Bell Icon (Revisi & Perbaikan Dokumen) -->
            <?php if (Auth::isProdi() || Auth::isFakultas() || Auth::isGpm() || Auth::isLpm() || (isset($currentUser['role']) && $currentUser['role'] === 'gpm')): 
                $perluActionCount = $headerUrgentCount ?? count(array_filter($notificationItems, fn($i) => in_array($i['status_review'] ?? '', ['perlu_perbaikan', 'revisi_gpm', 'revisi_lpm'])));
            ?>
                <div class="dropdown">
                    <button class="btn btn-light rounded-circle position-relative d-flex align-items-center justify-content-center shadow-2xs border" 
                            type="button" data-bs-toggle="dropdown" aria-expanded="false" 
                            style="width: 38px; height: 38px; color: <?= $perluActionCount > 0 ? '#DC2626' : ($notificationCount > 0 ? '#2563EB' : '#64748B') ?>; background: <?= $perluActionCount > 0 ? '#FEF2F2' : '#FFFFFF' ?>; border-color: <?= $perluActionCount > 0 ? '#FCA5A5 !important' : '#E2E8F0' ?>;" 
                            title="<?= $perluActionCount > 0 ? $perluActionCount . ' dokumen butuh perbaikan segera (catatan admin LPM)' : ($notificationCount > 0 ? $notificationCount . ' dokumen dalam proses revisi' : 'Tidak ada pemberitahuan perbaikan') ?>">
                        <i class="fas fa-bell <?= $perluActionCount > 0 ? 'fa-shake' : '' ?>"></i>
                        <?php if ($perluActionCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white shadow-sm pulse-red-badge" style="font-size: 0.65rem; padding: 0.3em 0.55em; z-index: 10;">
                                <?= $perluActionCount ?>
                            </span>
                        <?php elseif ($notificationCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary border border-white shadow-sm" style="font-size: 0.65rem; padding: 0.3em 0.55em; z-index: 10;">
                                <?= $notificationCount ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 p-0 rounded-4 overflow-hidden" style="min-width: 340px; max-width: 390px;">
                        <li class="p-3 <?= $perluActionCount > 0 ? 'bg-danger-subtle' : 'bg-light' ?> border-bottom d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge <?= $perluActionCount > 0 ? 'bg-danger' : 'bg-primary' ?> rounded-pill p-1.5"><i class="fas <?= $perluActionCount > 0 ? 'fa-triangle-exclamation' : 'fa-bell' ?> text-white" style="font-size: 0.75rem;"></i></span>
                                <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;">Pemberitahuan Dokumen</h6>
                            </div>
                            <?php if ($perluActionCount > 0): ?>
                                <span class="badge bg-danger text-white rounded-pill px-2.5 py-1 fw-bold d-inline-flex align-items-center gap-1.5" style="font-size: 0.7rem;">
                                    <span class="sidebar-pulse-dot" style="background:#fff; width:6px; height:6px;"></span>
                                    <?= $perluActionCount ?> Perlu Perbaikan
                                </span>
                            <?php elseif ($notificationCount > 0): ?>
                                <span class="badge bg-primary text-white rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                    <?= $notificationCount ?> Dalam Antrean
                                </span>
                            <?php endif; ?>
                        </li>
                        <?php if ($perluActionCount > 0): ?>
                            <li class="px-3 py-2 bg-danger bg-opacity-10 border-bottom d-flex align-items-center gap-2 text-danger" style="font-size:0.75rem;">
                                <i class="fas fa-circle-exclamation flex-shrink-0"></i>
                                <span>Ada dokumen dengan catatan evaluasi (GPM / LPM) yang perlu diperbaiki.</span>
                            </li>
                        <?php endif; ?>
                        <div style="max-height: 320px; overflow-y: auto;">
                            <?php if (empty($notificationItems)): ?>
                                <div class="text-center py-4 px-3 text-muted">
                                    <i class="fas fa-circle-check text-success fs-3 mb-2 opacity-50"></i>
                                    <div class="small fw-semibold">Semua Dokumen Sesuai</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Tidak ada dokumen yang membutuhkan perbaikan saat ini.</div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notificationItems as $notifDoc): 
                                    $isPerlu = ($notifDoc['status_review'] ?? '') === 'perlu_perbaikan';
                                    $editUrl = match(true) {
                                        Auth::isProdi()    => base_url('prodi/dokumen/edit/' . $notifDoc['id']),
                                        Auth::isFakultas() => base_url('fakultas/dokumen/edit/' . $notifDoc['id']),
                                        Auth::isGpm() || ($currentUser['role'] ?? '') === 'gpm' => in_array($notifDoc['status_review'], ['revisi_gpm', 'revisi_lpm']) ? base_url('gpm/perbaikan') : base_url('gpm/dokumen'),
                                        Auth::isLpm()      => base_url('admin/review-hub'),
                                        default            => base_url('admin/review-hub'),
                                    };
                                    $isPerlu = in_array($notifDoc['status_review'], ['revisi_gpm', 'revisi_lpm', 'perlu_perbaikan']);
                                ?>
                                    <a href="<?= $editUrl ?>" class="dropdown-item p-3 border-bottom text-wrap d-flex align-items-start gap-2.5 hover-bg-light" style="font-size: 0.82rem;">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" 
                                             style="width: 32px; height: 32px; background: <?= $isPerlu ? '#FEE2E2; color: #DC2626;' : '#EFF6FF; color: #2563EB;' ?> font-size: 0.85rem;">
                                            <i class="fas <?= $isPerlu ? 'fa-triangle-exclamation' : 'fa-clock-rotate-left' ?>"></i>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                                <?= render_review_status_badge($notifDoc['status_review']) ?>
                                                <span class="text-muted" style="font-size: 0.68rem;">
                                                    <?php 
                                                    $notifDate = ($notifDoc['status_review'] ?? '') === 'revisi_lpm'
                                                        ? (!empty($notifDoc['lpm_reviewed_at']) ? $notifDoc['lpm_reviewed_at'] : ($notifDoc['reviewed_at'] ?? $notifDoc['updated_at']))
                                                        : (!empty($notifDoc['gpm_reviewed_at']) ? $notifDoc['gpm_reviewed_at'] : ($notifDoc['reviewed_at'] ?? $notifDoc['updated_at']));
                                                    echo !empty($notifDate) ? date('d M', strtotime($notifDate)) : '';
                                                    ?>
                                                </span>
                                            </div>
                                            <div class="fw-bold text-dark text-truncate mb-1" style="max-width: 250px;" title="<?= htmlspecialchars($notifDoc['nama_dokumen']) ?>">
                                                <?= htmlspecialchars($notifDoc['nama_dokumen']) ?>
                                            </div>
                                            <?php 
                                            $notifStatus = $notifDoc['status_review'] ?? '';
                                            if (Auth::isProdi() || Auth::isFakultas()) {
                                                $notifNote = trim($notifDoc['gpm_catatan'] ?: ($notifDoc['catatan_review'] ?? ''));
                                            } elseif ($notifStatus === 'revisi_gpm') {
                                                $notifNote = trim($notifDoc['gpm_catatan'] ?: ($notifDoc['catatan_review'] ?? ''));
                                            } elseif ($notifStatus === 'revisi_lpm') {
                                                $notifNote = trim($notifDoc['lpm_catatan'] ?: ($notifDoc['catatan_review'] ?: ($notifDoc['gpm_catatan'] ?? '')));
                                            } else {
                                                $notifNote = trim($notifDoc['lpm_catatan'] ?: ($notifDoc['gpm_catatan'] ?: ($notifDoc['catatan_review'] ?? '')));
                                            }
                                            if (!empty($notifNote)): ?>
                                                <div class="text-muted text-truncate small fst-italic" style="font-size: 0.72rem; max-width: 250px;" title="<?= htmlspecialchars($notifNote) ?>">
                                                    "<?= htmlspecialchars($notifNote) ?>"
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php 
                        $perbaikanPageUrl = match(true) {
                            Auth::isProdi()    => base_url('prodi/perbaikan'),
                            Auth::isFakultas() => base_url('fakultas/perbaikan'),
                            Auth::isGpm() || ($currentUser['role'] ?? '') === 'gpm' => ($perluActionCount > 0 ? base_url('gpm/perbaikan') : base_url('gpm/dokumen')),
                            Auth::isLpm()      => base_url('admin/review-hub'),
                            default            => base_url('admin/review-hub'),
                        };
                        ?>
                        <li class="p-2 text-center bg-light">
                            <a href="<?= $perbaikanPageUrl ?>" class="text-primary fw-bold text-decoration-none small d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                                <span><?= (Auth::isGpm() || ($currentUser['role'] ?? '') === 'gpm') ? ($perluActionCount > 0 ? 'Buka Monitoring Dokumen Revisi' : 'Buka Review Dokumen GPM') : (Auth::isLpm() ? 'Buka Ruang Review LPM' : 'Buka Menu Perbaikan Dokumen') ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- User Dropdown -->
            <?php
            $headerOfficialTitle = Auth::getOfficialTitle();
            $headerRoleIcon = match($currentUser['role'] ?? '') {
                'testing'             => 'fas fa-flask text-purple',
                'kaprodi', 'sekprodi' => 'fas fa-graduation-cap text-primary',
                'dekan', 'wadek'      => 'fas fa-landmark text-info',
                'gpm'                 => 'fas fa-shield-halved text-purple',
                default               => 'fas fa-user-tie text-warning',
            };
            ?>
            <div class="dropdown">
                <button class="d-flex align-items-center gap-2 border-0 bg-transparent"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="cursor:pointer;padding:0.35rem 0.5rem;border-radius:var(--radius-sm);transition:background 0.2s ease;"
                        onmouseover="this.style.background='rgba(10,25,47,0.06)'"
                        onmouseout="this.style.background='transparent'">
                    <?php 
                    $headerAvatarUrl = user_avatar_url($currentUser['avatar'] ?? null);
                    if ($headerAvatarUrl): 
                    ?>
                        <img src="<?= htmlspecialchars($headerAvatarUrl) ?>" loading="lazy" decoding="async" alt="Avatar" class="rounded-circle shadow-xs border" style="width:36px;height:36px;object-fit:cover;flex-shrink:0;">
                    <?php else: ?>
                        <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--purple-dark),var(--purple));border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#fff;font-weight:700;font-size:0.85rem;">
                            <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="d-none d-md-block text-start">
                        <div style="font-family:var(--font-heading);font-size:0.84rem;font-weight:700;color:var(--navy);line-height:1.2;">
                            <?= htmlspecialchars($currentUser['name']) ?>
                        </div>
                        <div style="font-size:0.68rem;color:var(--text-muted);font-weight:600;">
                            <?= htmlspecialchars($headerOfficialTitle) ?>
                        </div>
                    </div>
                    <i class="fas fa-chevron-down d-none d-md-block" style="font-size:0.65rem;color:var(--text-muted);"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" style="min-width:240px;">
                    <li class="px-3 py-2 border-bottom">
                        <div style="font-family:var(--font-heading);font-weight:700;font-size:0.9rem;color:var(--navy);">
                            <?= htmlspecialchars($currentUser['name']) ?>
                        </div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($currentUser['email']) ?></div>
                        <div class="mt-1.5">
                            <span class="badge bg-light text-dark border px-2 py-1 rounded-pill" style="font-size:0.7rem;">
                                <i class="<?= $headerRoleIcon ?> me-1"></i>
                                <?= htmlspecialchars($headerOfficialTitle) ?>
                            </span>
                        </div>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= base_url() ?>">
                            <i class="fas fa-globe text-secondary"></i> Buka Web Publik
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="<?= base_url('logout') ?>">
                            <i class="fas fa-sign-out-alt"></i> Keluar (Logout)
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <!-- /Admin Topbar -->

    <!-- Admin Main Content -->
    <div class="admin-main">

        <!-- Flash Message -->
        <?php 
        $flashNotification = $flash ?? Auth::getFlash();
        if ($flashNotification): 
            $alertType = $flashNotification['type'];
            $iconClass  = $alertType === 'success' ? 'fa-check-circle' : ($alertType === 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle');
        ?>
            <div class="alert-lpm alert-<?= $alertType ?>" role="alert">
                <i class="fas <?= $iconClass ?>"></i>
                <div><?= $flashNotification['message'] ?></div>
            </div>
        <?php endif; ?>

<?php
// Note: This file intentionally leaves admin-main and admin-content open.
// They are closed implicitly by the browser, or by the view including footer.php.
?>
