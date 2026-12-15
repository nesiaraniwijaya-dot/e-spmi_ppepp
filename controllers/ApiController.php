<?php
/**
 * API Controller untuk endpoint AJAX terintegrasi
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';

class ApiController extends Controller {

    public function __construct() {
        parent::__construct();
        // Memerlukan sesi login sah dari pengguna terautentikasi (semua role)
        Auth::requireLogin();
    }

    /**
     * API JSON: Mengambil Riwayat Catatan Revisi Dokumen dari tabel ppepp_document_reviews
     */
    public function reviewHistoryJson(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $docId = (int)$id;
            $stmtDoc = $this->db->prepare("
                SELECT d.id, d.nama_dokumen, d.nomor_dokumen, d.status_review, d.tahap_review, d.level, d.prodi_id, d.fakultas_id,
                       d.gpm_catatan, d.gpm_reviewed_at, d.lpm_catatan, d.lpm_reviewed_at,
                       COALESCE(d.fakultas_id, p.fakultas_id) AS resolved_fakultas_id
                FROM ppepp_documents d
                LEFT JOIN prodis p ON d.prodi_id = p.id
                WHERE d.id = ? AND d.deleted_at IS NULL
            ");
            $stmtDoc->execute([$docId]);
            $doc = $stmtDoc->fetch();

            if (!$doc) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);
                exit;
            }

            $isAuthorized = false;
            if (Auth::isLpm() || Auth::role() === 'testing') {
                $isAuthorized = true;
            } elseif (Auth::isGpm()) {
                $userFakId = (int)(Auth::fakultasId() ?? 0);
                $docFakId = (int)($doc['resolved_fakultas_id'] ?? 0);
                $isAuthorized = ($userFakId > 0 && $docFakId === $userFakId);
            } elseif (Auth::isFakultas()) {
                $userFakId = (int)(Auth::fakultasId() ?? 0);
                $isAuthorized = ($doc['level'] === 'fakultas' && $userFakId > 0 && (int)$doc['fakultas_id'] === $userFakId);
            } elseif (Auth::isProdi()) {
                $userProdiId = (int)(Auth::prodiId() ?? 0);
                $isAuthorized = ($doc['level'] === 'prodi' && $userProdiId > 0 && (int)$doc['prodi_id'] === $userProdiId);
            }

            if (!$isAuthorized) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Anda tidak berwenang melihat riwayat review dokumen ini.']);
                exit;
            }

            $stmtHist = $this->db->prepare("
                SELECT r.*,
                       DATE_FORMAT(r.created_at, '%d %b %Y, %H:%i') as created_at_formatted,
                       u.name as reviewer_user_name, u.role as reviewer_user_role
                FROM ppepp_document_reviews r
                LEFT JOIN users u ON r.reviewer_id = u.id
                WHERE r.document_id = ?
                ORDER BY r.created_at ASC, r.id ASC
            ");
            $stmtHist->execute([$docId]);
            $history = $stmtHist->fetchAll();

            // Ambil dari ppepp_document_revisions untuk melengkapi catatan perbaikan uploader
            $stmtRevs = $this->db->prepare("
                SELECT r.*,
                       DATE_FORMAT(r.reviewed_at, '%d %b %Y, %H:%i') as reviewed_at_formatted,
                       DATE_FORMAT(r.revised_at, '%d %b %Y, %H:%i') as revised_at_formatted
                FROM ppepp_document_revisions r
                WHERE r.document_id = ?
                ORDER BY r.revisi_ke ASC, r.id ASC
            ");
            $stmtRevs->execute([$docId]);
            $revisions = $stmtRevs->fetchAll();

            // Integrasikan data tanggapan uploader / revisi jika ada
            if (!empty($history) && !empty($revisions)) {
                foreach ($history as &$hItem) {
                    foreach ($revisions as $rev) {
                        if (!empty($rev['catatan_perbaikan']) && (
                            $hItem['catatan'] === $rev['catatan_review'] ||
                            (!empty($hItem['created_at']) && !empty($rev['reviewed_at']) && substr($hItem['created_at'], 0, 16) === substr($rev['reviewed_at'], 0, 16))
                        )) {
                            $hItem['catatan_perbaikan'] = $rev['catatan_perbaikan'];
                            $hItem['uploader_name'] = $rev['uploader_name'];
                            $hItem['revised_at'] = $rev['revised_at_formatted'] ?? $rev['revised_at'];
                            break;
                        }
                    }
                }
                unset($hItem);

                // Tambahkan entri revisi yang belum terdaftar di ppepp_document_reviews
                foreach ($revisions as $rev) {
                    $matched = false;
                    foreach ($history as $h) {
                        if ($h['catatan'] === $rev['catatan_review'] || 
                            (!empty($h['created_at']) && !empty($rev['reviewed_at']) && substr($h['created_at'], 0, 16) === substr($rev['reviewed_at'], 0, 16))) {
                            $matched = true;
                            break;
                        }
                    }
                    if (!$matched) {
                        $history[] = [
                            'id' => 0,
                            'document_id' => $doc['id'],
                            'reviewer_id' => $rev['reviewer_id'],
                            'reviewer_role' => $rev['reviewer_role'] ?? 'lpm',
                            'reviewer_name' => $rev['reviewer_name'] ?? 'LPM Reviewer',
                            'tahap' => 'lpm',
                            'status_sebelumnya' => null,
                            'status_hasil' => $rev['status_review'],
                            'catatan' => $rev['catatan_review'],
                            'catatan_perbaikan' => $rev['catatan_perbaikan'],
                            'uploader_name' => $rev['uploader_name'],
                            'revised_at' => $rev['revised_at_formatted'] ?? $rev['revised_at'],
                            'created_at' => $rev['reviewed_at'],
                            'reviewer_user_name' => $rev['reviewer_name'] ?? 'LPM Reviewer',
                            'reviewer_user_role' => $rev['reviewer_role'] ?? 'admin_lpm'
                        ];
                    }
                }
                usort($history, function($a, $b) {
                    return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
                });
            } elseif (empty($history) && !empty($revisions)) {
                foreach ($revisions as $rev) {
                    $history[] = [
                        'id' => 0,
                        'document_id' => $doc['id'],
                        'reviewer_id' => $rev['reviewer_id'],
                        'reviewer_role' => $rev['reviewer_role'] ?? 'lpm',
                        'reviewer_name' => $rev['reviewer_name'] ?? 'LPM Reviewer',
                        'tahap' => 'lpm',
                        'status_sebelumnya' => null,
                        'status_hasil' => $rev['status_review'],
                        'catatan' => $rev['catatan_review'],
                        'catatan_perbaikan' => $rev['catatan_perbaikan'],
                        'uploader_name' => $rev['uploader_name'],
                        'revised_at' => $rev['revised_at_formatted'] ?? $rev['revised_at'],
                        'created_at' => $rev['reviewed_at'],
                        'reviewer_user_name' => $rev['reviewer_name'] ?? 'LPM Reviewer',
                        'reviewer_user_role' => $rev['reviewer_role'] ?? 'admin_lpm'
                    ];
                }
            }

            // Jika belum ada record di kedua tabel tapi ada catatan lama di ppepp_documents
            if (empty($history)) {
                $syntheticHistory = [];
                if (!empty($doc['gpm_catatan'])) {
                    $gpmDate = $doc['gpm_reviewed_at'] ?? date('Y-m-d H:i:s');
                    $syntheticHistory[] = [
                        'id' => 0,
                        'document_id' => $doc['id'],
                        'reviewer_id' => null,
                        'reviewer_role' => 'gpm',
                        'reviewer_name' => 'Gugus Penjaminan Mutu (GPM)',
                        'tahap' => 'gpm',
                        'status_hasil' => ($doc['status_review'] === 'revisi_gpm') ? 'revisi_gpm' : 'menunggu_review_lpm',
                        'catatan' => $doc['gpm_catatan'],
                        'reviewer_user_name' => 'Gugus Penjaminan Mutu (GPM)',
                        'reviewer_user_role' => 'gpm',
                        'created_at' => $gpmDate,
                        'created_at_formatted' => date('d M Y, H:i', strtotime($gpmDate)) . ' WIB'
                    ];
                }
                if (!empty($doc['lpm_catatan']) || (!empty($doc['catatan_review']) && in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_lpm', 'sesuai']))) {
                    $lpmDate = $doc['lpm_reviewed_at'] ?? date('Y-m-d H:i:s');
                    $syntheticHistory[] = [
                        'id' => 0,
                        'document_id' => $doc['id'],
                        'reviewer_id' => null,
                        'reviewer_role' => 'lpm',
                        'reviewer_name' => 'Pusat Penjaminan Mutu LPM',
                        'tahap' => 'lpm',
                        'status_hasil' => $doc['status_review'],
                        'catatan' => $doc['lpm_catatan'] ?? $doc['catatan_review'] ?? '',
                        'reviewer_user_name' => 'Pusat Penjaminan Mutu LPM',
                        'reviewer_user_role' => 'admin_lpm',
                        'created_at' => $lpmDate,
                        'created_at_formatted' => date('d M Y, H:i', strtotime($lpmDate)) . ' WIB'
                    ];
                }
                if (!empty($syntheticHistory)) {
                    $history = $syntheticHistory;
                }
            }

            // Standardize created_at_formatted for all items
            foreach ($history as &$hItem) {
                if (empty($hItem['created_at_formatted']) && !empty($hItem['created_at'])) {
                    $hItem['created_at_formatted'] = date('d M Y, H:i', strtotime($hItem['created_at'])) . ' WIB';
                } elseif (!empty($hItem['created_at_formatted']) && !str_ends_with($hItem['created_at_formatted'], 'WIB')) {
                    $hItem['created_at_formatted'] .= ' WIB';
                }
            }
            unset($hItem);

            $userRole = Auth::role();
            $isUnitUser = Auth::isFakultas() || Auth::isProdi() || in_array($userRole, ['admin_prodi', 'admin_fakultas'], true);

            // Masking privasi alur berjenjang:
            // Bagi role Prodi/Dekanat, jangan perlihatkan catatan internal dan nama reviewer dari LPM
            if ($isUnitUser) {
                $doc['lpm_catatan'] = null;
                $doc['lpm_reviewed_at'] = null;
                if ($doc['status_review'] === 'revisi_lpm') {
                    $doc['status_review'] = 'menunggu_review_gpm';
                }

                $lpmCheckRoles = array_merge(['lpm'], Auth::LPM_ROLES);
                $history = array_values(array_filter($history, function($item) use ($lpmCheckRoles) {
                    $tahap = strtolower($item['tahap'] ?? '');
                    $role = strtolower($item['reviewer_role'] ?? ($item['reviewer_user_role'] ?? ''));
                    $isLpmItem = ($tahap === 'lpm' || in_array($role, $lpmCheckRoles, true));
                    if ($isLpmItem) {
                        // Hanya izinkan pengesahan akhir ('sesuai') LPM; seluruh catatan revisi/tolakan LPM wajib dirahasiakan
                        return ($item['status_hasil'] ?? '') === 'sesuai';
                    }
                    return true;
                }));
            }

            echo json_encode([
                'success' => true,
                'document' => [
                    'id' => $doc['id'],
                    'nama_dokumen' => $doc['nama_dokumen'],
                    'nomor_dokumen' => $doc['nomor_dokumen'],
                    'status_review' => $doc['status_review'],
                    'tahap_review' => $doc['tahap_review'] ?? null,
                    'status_badge' => render_review_status_badge($doc['status_review'], '', $userRole),
                    'status_label' => get_review_status_label($doc['status_review'], $userRole)
                ],
                'history' => $history
            ]);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * API JSON: Ambil dokumen satu siklus PPEPP (cycle_id) sebagai acuan saat Mode Review GPM & LPM
     * (Termasuk dokumen pendahulu mis. P1 yang sudah disetujui / berstatus 'sesuai' oleh LPM)
     */
    public function reviewRelatedCycleJson(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $docId = (int)$id;
            $userRole = Auth::role();
            if (!Auth::isLpm() && !Auth::isGpm() && $userRole !== 'testing') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: Hanya verifikator GPM/LPM yang dapat mengakses acuan siklus review.']);
                exit;
            }

            $stmtDoc = $this->db->prepare("
                SELECT d.id, d.cycle_id, d.nama_dokumen, d.siklus, d.status_review, d.level, d.prodi_id, d.fakultas_id,
                       COALESCE(d.fakultas_id, p.fakultas_id) AS resolved_fakultas_id
                FROM ppepp_documents d
                LEFT JOIN prodis p ON d.prodi_id = p.id
                WHERE d.id = ? AND d.deleted_at IS NULL
                LIMIT 1
            ");
            $stmtDoc->execute([$docId]);
            $doc = $stmtDoc->fetch();

            if (!$doc) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);
                exit;
            }

            if (Auth::isGpm() && !Auth::isLpm()) {
                $userFakId = (int)(Auth::fakultasId() ?? 0);
                $docFakId  = (int)($doc['resolved_fakultas_id'] ?? 0);
                if ($userFakId <= 0 || $docFakId !== $userFakId) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Akses ditolak: Dokumen berada di luar cakupan fakultas Anda.']);
                    exit;
                }
            }

            $cycleId = !empty($doc['cycle_id']) ? (int)$doc['cycle_id'] : 0;
            if ($cycleId <= 0) {
                echo json_encode([
                    'success' => true,
                    'document_id' => $docId,
                    'cycle_id' => 0,
                    'current_siklus' => strtolower(trim($doc['siklus'] ?? '')),
                    'cycle_title' => $doc['nama_dokumen'],
                    'documents' => []
                ]);
                exit;
            }

            $stmtC = $this->db->prepare("SELECT id, judul_siklus FROM ppepp_cycles WHERE id = ? AND deleted_at IS NULL LIMIT 1");
            $stmtC->execute([$cycleId]);
            $cycleRow = $stmtC->fetch();
            $cycleTitle = $cycleRow['judul_siklus'] ?? $doc['nama_dokumen'];

            $stmtRel = $this->db->prepare("
                SELECT d.*
                FROM ppepp_documents d
                WHERE d.cycle_id = ? AND d.deleted_at IS NULL AND d.status_review != 'draft'
                ORDER BY FIELD(LOWER(TRIM(d.siklus)), 'penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'), d.id ASC
            ");
            $stmtRel->execute([$cycleId]);
            $relatedDocs = $stmtRel->fetchAll() ?: [];

            if (count($relatedDocs) <= 1) {
                echo json_encode([
                    'success' => true,
                    'document_id' => $docId,
                    'cycle_id' => $cycleId,
                    'current_siklus' => strtolower(trim($doc['siklus'] ?? '')),
                    'cycle_title' => $cycleTitle,
                    'documents' => []
                ]);
                exit;
            }

            // Batch fetch files for all docs in cycle
            $relIds = array_map(fn($r) => (int)$r['id'], $relatedDocs);
            $placeholders = implode(',', array_fill(0, count($relIds), '?'));
            $stmtF = $this->db->prepare("
                SELECT * FROM ppepp_document_files
                WHERE document_id IN ({$placeholders})
                ORDER BY sort_order ASC, id ASC
            ");
            $stmtF->execute($relIds);
            $filesByDoc = [];
            foreach ($stmtF->fetchAll() as $fRow) {
                $filesByDoc[(int)$fRow['document_id']][] = $fRow;
            }

            $stageMeta = [
                'penetapan'    => ['code' => 'P1', 'label' => 'Penetapan'],
                'pelaksanaan'  => ['code' => 'P2', 'label' => 'Pelaksanaan'],
                'evaluasi'     => ['code' => 'E',  'label' => 'Evaluasi'],
                'pengendalian' => ['code' => 'P3', 'label' => 'Pengendalian'],
                'peningkatan'  => ['code' => 'P4', 'label' => 'Peningkatan'],
            ];

            $docsOut = [];
            foreach ($relatedDocs as $rd) {
                $rdId = (int)$rd['id'];
                $stKey = strtolower(trim($rd['siklus'] ?? ''));
                $sInfo = $stageMeta[$stKey] ?? ['code' => strtoupper($stKey ?: 'DOC'), 'label' => ucfirst($stKey ?: 'Dokumen')];

                $rdFiles = $filesByDoc[$rdId] ?? [];
                if (empty($rdFiles) && !empty($rd['file_path']) && ($rd['jenis_upload'] ?? '') !== 'link') {
                    $leg = build_legacy_file_entry($rd, true);
                    if ($leg) {
                        $rdFiles = [$leg];
                    }
                }

                $itemsOut = [];
                foreach ($rdFiles as $fIdx => $f) {
                    $fMeta = get_portal_file_meta($f['file_path'] ?? '', $f['file_extension'] ?? '', $f['file_category'] ?? '');
                    $itemsOut[] = [
                        'type' => 'file',
                        'file_type' => $fMeta['type'],
                        'file_ext' => $fMeta['ext'],
                        'file_tag' => $fMeta['tag'],
                        'icon' => $fMeta['icon'],
                        'color_class' => $fMeta['color_class'],
                        'name' => $f['file_name'] ?? ('Berkas ' . ($fIdx + 1)),
                        'url' => base_url($f['file_path']),
                        'narasi' => $f['narasi'] ?? '',
                        'standar' => render_sub_standar_badges($f['sub_bidang_ids'] ?? null),
                        'size' => $f['file_size'] ?? '',
                        'can_access' => 1,
                        'can_download' => 1,
                        'public_limit' => 0
                    ];
                }

                $rdLinks = parse_external_links($rd['external_link'] ?? '');
                foreach ($rdLinks as $lIdx => $l) {
                    $itemsOut[] = [
                        'type' => 'link',
                        'file_type' => 'link',
                        'file_ext' => 'link',
                        'file_tag' => 'GDrive',
                        'icon' => 'fab fa-google-drive',
                        'color_class' => 'text-primary',
                        'name' => !empty($l['label']) ? $l['label'] : (!empty($l['narasi']) ? $l['narasi'] : ('Tautan GDrive ' . ($lIdx + 1))),
                        'url' => $l['url'],
                        'narasi' => $l['narasi'] ?? '',
                        'standar' => render_sub_standar_badges($l['sub_bidang_ids'] ?? null),
                        'size' => '',
                        'can_access' => 1,
                        'can_download' => 1,
                        'public_limit' => 0
                    ];
                }

                $statusKey = $rd['status_review'] ?? 'menunggu_review_gpm';
                $docsOut[] = [
                    'id' => $rdId,
                    'is_current' => ($rdId === $docId),
                    'nama_dokumen' => $rd['nama_dokumen'],
                    'nomor_dokumen' => $rd['nomor_dokumen'] ?? '',
                    'tahun_akademik' => $rd['tahun_akademik'] ?? '',
                    'siklus' => $stKey,
                    'siklus_code' => $sInfo['code'],
                    'siklus_label' => $sInfo['label'],
                    'status_review' => $statusKey,
                    'status_label' => get_review_status_label($statusKey, $userRole),
                    'items' => $itemsOut
                ];
            }

            echo json_encode([
                'success' => true,
                'document_id' => $docId,
                'cycle_id' => $cycleId,
                'current_siklus' => strtolower(trim($doc['siklus'] ?? '')),
                'cycle_title' => $cycleTitle,
                'documents' => $docsOut
            ]);
            exit;
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * API JSON: Periksa Status Keterbukaan / Kunci Unggah Tahun Akademik Berdasarkan Tanggal Dokumen
     */
    public function checkUploadAccess(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (!Auth::isLpm() && !Auth::isGpm() && !Auth::isFakultas() && !Auth::isProdi() && Auth::role() !== 'testing') {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'is_locked' => false,
                    'message' => 'Akses ditolak: Peran Anda tidak memiliki wewenang akses unggah.'
                ]);
                exit;
            }

            $user = Auth::user();
            if (Auth::isProdi()) {
                $level = 'prodi';
                $prodiId = (int)(Auth::prodiId() ?? 0);
                $fakultasId = (int)(Auth::fakultasId() ?? 0);
            } elseif (Auth::isFakultas()) {
                $level = 'fakultas';
                $prodiId = null;
                $fakultasId = (int)(Auth::fakultasId() ?? 0);
            } elseif (Auth::isGpm()) {
                $reqLevel = trim($_GET['level'] ?? ($_POST['level'] ?? 'fakultas'));
                $level = in_array($reqLevel, ['prodi', 'fakultas'], true) ? $reqLevel : 'fakultas';
                $fakultasId = (int)(Auth::fakultasId() ?? 0);
                $prodiId = !empty($_GET['prodi_id']) ? (int)$_GET['prodi_id'] : (!empty($_POST['prodi_id']) ? (int)$_POST['prodi_id'] : null);
                if ($level === 'prodi' && $prodiId) {
                    $stmtCheckP = $this->db->prepare("SELECT fakultas_id FROM prodis WHERE id = ? LIMIT 1");
                    $stmtCheckP->execute([$prodiId]);
                    $pRow = $stmtCheckP->fetch();
                    if (!$pRow || (int)$pRow['fakultas_id'] !== $fakultasId) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'is_locked' => false, 'message' => 'Akses ditolak: Prodi berada di luar cakupan fakultas Anda.']);
                        exit;
                    }
                } else {
                    $prodiId = null;
                }
            } else {
                $reqLevel = trim($_GET['level'] ?? ($_POST['level'] ?? 'prodi'));
                $level = in_array($reqLevel, ['prodi', 'fakultas', 'universitas'], true) ? $reqLevel : 'prodi';
                $prodiId = !empty($_GET['prodi_id']) ? (int)$_GET['prodi_id'] : (!empty($_POST['prodi_id']) ? (int)$_POST['prodi_id'] : ($user['prodi_id'] ?? null));
                $fakultasId = !empty($_GET['fakultas_id']) ? (int)$_GET['fakultas_id'] : (!empty($_POST['fakultas_id']) ? (int)$_POST['fakultas_id'] : ($user['fakultas_id'] ?? null));
            }

            $date = trim($_GET['date'] ?? ($_POST['date'] ?? ''));
            $taInput = trim($_GET['tahun_akademik'] ?? ($_POST['tahun_akademik'] ?? ''));

            if (!empty($taInput)) {
                $tahunAkademik = normalize_tahun_akademik($taInput);
            } elseif (!empty($date)) {
                $tahunAkademik = calculate_tahun_akademik_from_date($date);
            } else {
                $activeAy = get_active_tahun_akademik($this->db);
                $tahunAkademik = $activeAy['tahun_akademik'] ?? date('Y') . '/' . (date('Y') + 1);
            }

            $activeAy = get_active_tahun_akademik($this->db);
            $activeTaStr = $activeAy['tahun_akademik'] ?? '';
            $activeList = get_active_tahun_akademik_list($this->db);
            $activeTaList = array_values(array_filter(array_map(
                fn($r) => normalize_tahun_akademik($r['tahun_akademik'] ?? ''),
                $activeList
            )));

            $accessResult = check_academic_year_upload_access($tahunAkademik, $level, $prodiId, $fakultasId, $this->db);

            // Cek apakah unit sudah memiliki permohonan pending untuk TA ini
            $hasPendingRequest = false;
            try {
                $sqlPend = "SELECT id, created_at FROM upload_access_requests WHERE status = 'pending' AND tahun_akademik = ? AND level = ?";
                $pendParams = [$tahunAkademik, $level];
                if ($level === 'prodi') {
                    $sqlPend .= " AND prodi_id = ?";
                    $pendParams[] = (int)$prodiId;
                } else {
                    $sqlPend .= " AND fakultas_id = ?";
                    $pendParams[] = (int)$fakultasId;
                }
                $sqlPend .= " ORDER BY id DESC LIMIT 1";
                $stmtPend = $this->db->prepare($sqlPend);
                $stmtPend->execute($pendParams);
                $pendingReq = $stmtPend->fetch();
                if ($pendingReq) {
                    $hasPendingRequest = true;
                }
            } catch (\Throwable $e) {}

            echo json_encode([
                'success' => true,
                'tanggal_dokumen' => $date,
                'tahun_akademik' => $tahunAkademik,
                'active_tahun_akademik' => $activeTaStr,
                'active_tahun_akademik_list' => $activeTaList,
                'is_active_year' => in_array($tahunAkademik, $activeTaList, true),
                'is_locked' => $accessResult['is_locked'],
                'reason' => $accessResult['reason'],
                'has_waiver' => $accessResult['has_waiver'],
                'waiver' => $accessResult['waiver'],
                'is_past_year' => $accessResult['is_past_year'],
                'is_past_deadline' => $accessResult['is_past_deadline'],
                'has_pending_request' => $hasPendingRequest
            ]);
            exit;
        } catch (\Throwable $e) {
            echo json_encode([
                'success' => false,
                'is_locked' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
}
