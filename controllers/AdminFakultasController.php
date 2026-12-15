<?php
/**
 * Admin Fakultas Controller
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/AuditLogger.php';
require_once __DIR__ . '/../core/UnitPerformanceCalculator.php';

class AdminFakultasController extends Controller {

    private int $fakultasId;
    private array $fakultas;

    public function __construct() {
        parent::__construct();
        Auth::requireRole(['dekan', 'wadek']);

        $this->fakultasId = (int)(Auth::fakultasId() ?? 0);
        if (!$this->fakultasId) {
            Auth::setFlash('danger', 'Akun Anda belum dipetakan ke Fakultas mana pun. Silakan hubungi Admin LPM.');
            redirect('logout');
        }

        $stmt = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmt->execute([$this->fakultasId]);
        $this->fakultas = $stmt->fetch() ?: [];

        if (empty($this->fakultas)) {
            Auth::setFlash('danger', 'Data Fakultas tidak valid atau tidak ditemukan.');
            redirect('logout');
        }
    }

    /**
     * Dashboard Admin Fakultas
     */
    public function dashboard(): void {
        // Statistik Dokumen PPEPP Tingkat Fakultas
        $cycleStats = [
            'penetapan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND siklus='penetapan' AND deleted_at IS NULL")->fetchColumn(),
            'pelaksanaan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND siklus='pelaksanaan' AND deleted_at IS NULL")->fetchColumn(),
            'evaluasi' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND siklus='evaluasi' AND deleted_at IS NULL")->fetchColumn(),
            'pengendalian' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND siklus='pengendalian' AND deleted_at IS NULL")->fetchColumn(),
            'peningkatan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND siklus='peningkatan' AND deleted_at IS NULL")->fetchColumn(),
            'total' => 0,
            'arsip' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id={$this->fakultasId} AND level='fakultas' AND deleted_at IS NOT NULL")->fetchColumn()
        ];
        $cycleStats['total'] = $cycleStats['penetapan'] + $cycleStats['pelaksanaan'] + $cycleStats['evaluasi'] + $cycleStats['pengendalian'] + $cycleStats['peningkatan'];

        // Dokumen dalam proses review/revisi dengan GPM (Masking: revisi_lpm tersembunyi sampai diteruskan resmi oleh GPM)
        $stmtRevisi = $this->db->prepare("
            SELECT d.*, b.nama_bidang, u.name as reviewer_name 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN users u ON d.reviewed_by = u.id
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.status_review IN ('revisi_gpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL 
            ORDER BY 
                GREATEST(
                    COALESCE(d.lpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.updated_at, '1970-01-01 00:00:00')
                ) DESC, d.id DESC
        ");
        $stmtRevisi->execute([$this->fakultasId]);
        $revisiDocs = $stmtRevisi->fetchAll();

        // Dokumen mutu tingkat fakultas yang diunggah HARI INI
        $stmtRecent = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.deleted_at IS NULL AND DATE(d.created_at) = CURDATE()
            ORDER BY d.created_at DESC
        ");
        $stmtRecent->execute([$this->fakultasId]);
        $recentDocs = $stmtRecent->fetchAll();
        $this->attachFilesToDocs($recentDocs);

        // Ringkasan program studi di bawah fakultas ini
        $stmtProdis = $this->db->prepare("
            SELECT p.*, COUNT(DISTINCT d.id) as total_doc 
            FROM prodis p 
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review != 'draft' 
            WHERE p.fakultas_id = ? 
            GROUP BY p.id 
            ORDER BY p.nama_prodi ASC
        ");
        $stmtProdis->execute([$this->fakultasId]);
        $prodiSummary = $stmtProdis->fetchAll();

        // Cek apakah ada Rapor Kinerja Mutu yang telah diteruskan oleh GPM
        $stmtRapor = $this->db->prepare("
            SELECT * FROM unit_kinerja_evaluations 
            WHERE target_type = 'fakultas' AND fakultas_id = ? AND is_forwarded = 1 
            ORDER BY forwarded_at DESC LIMIT 1
        ");
        $stmtRapor->execute([$this->fakultasId]);
        $latestRapor = $stmtRapor->fetch() ?: null;

        $this->render('admin_fakultas/dashboard', [
            'pageTitle'    => 'Dashboard ' . $this->fakultas['nama_fakultas'],
            'fakultas'     => $this->fakultas,
            'cycleStats'   => $cycleStats,
            'recentDocs'   => $recentDocs,
            'revisiDocs'   => $revisiDocs,
            'prodiSummary' => $prodiSummary,
            'latestRapor'  => $latestRapor
        ]);
    }

    /**
     * Daftar Dokumen PPEPP Tingkat Fakultas
     */
    public function documents(): void {
        $siklus       = trim($_GET['siklus'] ?? '');
        $bidangId     = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : null;
        $subBidangId  = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirId      = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $tahunFilter  = trim($_GET['tahun_akademik'] ?? '');
        $statusFilter = trim($_GET['status_review'] ?? '');
        $search       = trim($_GET['q'] ?? $_GET['search'] ?? '');
        $perPage      = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Fetch all bidang for filter
        $bidangList = $this->getScopedBidangList();

        // Ambil daftar prodi di bawah fakultas ini untuk opsi filter unit
        $prodiUnderFakultas = $this->db->query("SELECT id, nama_prodi, jenjang FROM prodis WHERE fakultas_id = {$this->fakultasId} ORDER BY nama_prodi ASC, jenjang ASC")->fetchAll();
        $unitFilter = trim($_GET['unit_scope'] ?? $_GET['prodi_id'] ?? '');

        // Hitung total banner revisi, antrean & draf tingkat fakultas (Masking: revisi_lpm tersembunyi di GPM)
        $perluPerbaikanCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = {$this->fakultasId} AND level = 'fakultas' AND status_review IN ('revisi_gpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $sudahDiperbaikiCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = {$this->fakultasId} AND level = 'fakultas' AND status_review IN ('sudah_diperbaiki', 'menunggu_review_lpm', 'menunggu_review_gpm', 'revisi_lpm') AND deleted_at IS NULL")->fetchColumn();
        $draftCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = {$this->fakultasId} AND level = 'fakultas' AND status_review = 'draft' AND deleted_at IS NULL")->fetchColumn();

        // Base WHERE dasar (tanpa filter siklus untuk tab counter real-time)
        $baseWhere = ["d.fakultas_id = ?", "d.level = 'fakultas'", "d.deleted_at IS NULL", "d.status_review != 'draft'"];
        $baseParams = [$this->fakultasId];

        if (!empty($bidangId) || $subBidangId > 0 || $butirId > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', (int)$bidangId, $subBidangId, $butirId);
            foreach ($stdFlt['clauses'] as $cl) {
                $baseWhere[] = $cl;
            }
            $baseParams = array_merge($baseParams, $stdFlt['params']);
        }

        if (!empty($tahunFilter)) {
            $baseWhere[] = "d.tahun_akademik = ?";
            $baseParams[] = $tahunFilter;
        }

        if (!empty($statusFilter)) {
            if ($statusFilter === 'revisi') {
                $baseWhere[] = "d.status_review IN ('revisi_gpm', 'perlu_perbaikan')";
            } elseif ($statusFilter === 'antrean') {
                $baseWhere[] = "d.status_review IN ('sudah_diperbaiki', 'menunggu_review_lpm', 'menunggu_review_gpm', 'revisi_lpm')";
            } elseif ($statusFilter === 'menunggu_review_gpm') {
                $baseWhere[] = "d.status_review IN ('menunggu_review_gpm', 'revisi_lpm', 'belum_direview')";
            } else {
                $baseWhere[] = "d.status_review = ?";
                $baseParams[] = $statusFilter;
            }
        }

        if (!empty($search)) {
            $baseWhere[] = "(d.nama_dokumen LIKE ? OR d.nomor_dokumen LIKE ? OR d.deskripsi LIKE ? OR b.nama_bidang LIKE ? OR u.name LIKE ?)";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
        }

        $baseWhereClause = implode(" AND ", $baseWhere);
        $rawCycleCounts = $this->getSiklusCountsByWhere(
            "FROM ppepp_documents d LEFT JOIN bidang_standar b ON d.bidang_id = b.id LEFT JOIN users u ON d.user_id = u.id",
            $baseWhereClause,
            $baseParams
        );
        $totalAllCycles = array_sum($rawCycleCounts);
        $cycleCounts = array_merge(['semua' => $totalAllCycles], $rawCycleCounts);

        $where = $baseWhere;
        $params = $baseParams;
        if (!empty($siklus) && in_array(strtolower($siklus), ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = ?";
            $params[] = strtolower($siklus);
        }

        $whereClause = implode(" AND ", $where);

        // Count total
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*) 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE {$whereClause}
        ");
        $stmtCount->execute($params);
        $totalFiltered = (int)$stmtCount->fetchColumn();

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Fetch paginated
        $sql = "
            SELECT d.*, b.nama_bidang, b.kode_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang,
                   u.name as creator_name, rev.name as reviewer_name
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id 
            LEFT JOIN users rev ON d.reviewed_by = rev.id
            WHERE {$whereClause}
            ORDER BY CASE WHEN d.status_review IN ('revisi_gpm', 'perlu_perbaikan') THEN 0 ELSE 1 END ASC,
                     COALESCE(d.gpm_reviewed_at, d.created_at) DESC,
                     d.created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $no = $startNum;
            require ROOT_PATH . '/views/admin_fakultas/documents_rows.php';
            $rowsHtml = ob_get_clean();

            echo json_encode([
                'success'          => true,
                'html'             => $rowsHtml,
                'page'             => $page,
                'per_page'         => $perPage,
                'total'            => $totalFiltered,
                'total_pages'      => $totalPages,
                'start_num'        => $startNum,
                'end_num'          => $endNum,
                'cycle_counts'     => $rawCycleCounts,
                'total_all_cycles' => $totalAllCycles
            ]);
            exit;
        }

        $this->render('admin_fakultas/documents', [
            'pageTitle'           => 'Dokumen PPEPP ' . $this->fakultas['nama_fakultas'],
            'fakultas'            => $this->fakultas,
            'documents'           => $documents,
            'prodiUnderFakultas'  => $prodiUnderFakultas,
            'unitFilter'          => $unitFilter,
            'bidangList'          => $bidangList,
            'cycleCounts'         => $cycleCounts,
            'perluPerbaikanDocs'  => [],
            'perluPerbaikanCount' => $perluPerbaikanCount,
            'sudahDiperbaikiCount'=> $sudahDiperbaikiCount,
            'draftCount'          => $draftCount,
            'activeSiklus'        => $siklus,
            'activeBidang'        => $bidangId,
            'search'              => $search,
            'page'                => $page,
            'perPage'             => $perPage,
            'totalFiltered'       => $totalFiltered,
            'totalPages'          => $totalPages,
            'startNum'            => $startNum,
            'endNum'              => $endNum
        ]);
    }

    /**
     * Halaman Khusus Perbaikan Dokumen Mutu Fakultas (Inbox Revisi dari LPM)
     */
    public function perbaikan(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang,
                   rev.name as reviewer_name, rev.role as reviewer_role
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users rev ON d.reviewed_by = rev.id
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.status_review IN ('revisi_gpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL
            ORDER BY 
                GREATEST(
                    COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.updated_at, '1970-01-01 00:00:00')
                ) DESC, d.id DESC
        ");
        $stmt->execute([$this->fakultasId]);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);

        // Masking privasi alur berjenjang:
        // Seluruh catatan evaluasi dan identitas reviewer untuk Dekanat Fakultas diposisikan murni atas nama GPM Fakultas
        foreach ($documents as &$d) {
            $d['reviewer_name'] = 'Gugus Penjaminan Mutu (GPM) ' . ($this->fakultas['nama_fakultas'] ?? 'Fakultas');
            $d['reviewer_role'] = 'gpm';
            if (!empty($d['gpm_catatan'])) {
                $d['catatan_review'] = $d['gpm_catatan'];
            }
        }
        unset($d);

        $perluDocs = array_values(array_filter($documents, fn($d) => in_array($d['status_review'] ?? '', ['revisi_gpm', 'perlu_perbaikan'])));
        $sudahDocs = array_values(array_filter($documents, fn($d) => in_array($d['status_review'] ?? '', ['sudah_diperbaiki', 'menunggu_review_lpm', 'menunggu_review_gpm'])));

        $this->render('admin_fakultas/perbaikan', [
            'pageTitle' => 'Perbaikan Dokumen Mutu - ' . $this->fakultas['nama_fakultas'],
            'fakultas' => $this->fakultas,
            'documents' => $documents,
            'perluDocs' => $perluDocs,
            'sudahDocs' => $sudahDocs,
            'perluCount' => count($perluDocs),
            'sudahCount' => count($sudahDocs)
        ]);
    }

    /**
     * Halaman Draf Dokumen Mutu Fakultas (Belum Diajukan ke LPM)
     */
    public function draft(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as creator_name
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.status_review = 'draft' AND d.deleted_at IS NULL
            ORDER BY d.updated_at DESC
        ");
        $stmt->execute([$this->fakultasId]);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);

        $this->render('admin_fakultas/draft', [
            'pageTitle' => 'Draf Dokumen Mutu - ' . $this->fakultas['nama_fakultas'],
            'fakultas' => $this->fakultas,
            'documents' => $documents,
            'totalDraft' => count($documents)
        ]);
    }

    /**
     * Ajukan Dokumen Draf Fakultas ke LPM untuk Diverifikasi
     */
    public function ajukanDraft(string $id): void {
        $docId = (int)$id;
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND fakultas_id = ? AND level = 'fakultas' AND status_review = 'draft' AND deleted_at IS NULL");
        $stmt->execute([$docId, $this->fakultasId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Draf dokumen tidak ditemukan atau sudah diajukan.');
            redirect('fakultas/draft');
            return;
        }

        $filesCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_document_files WHERE document_id = {$docId}")->fetchColumn();
        $hasLink = !empty($doc['external_link']);
        $hasLegacyFile = !empty($doc['file_path']);

        if ($filesCount === 0 && !$hasLink && !$hasLegacyFile) {
            Auth::setFlash('warning', "Dokumen '{$doc['nama_dokumen']}' belum memiliki berkas terlampir atau tautan Google Drive. Harap lengkapi berkas terlebih dahulu sebelum mengajukan ke GPM Fakultas.");
            redirect("fakultas/dokumen/edit/{$docId}");
            return;
        }

        $stmtUpd = $this->db->prepare("UPDATE ppepp_documents SET status_review = 'menunggu_review_gpm', tahap_review = 'gpm', updated_at = NOW() WHERE id = ?");
        $stmtUpd->execute([$docId]);

        AuditLogger::log('UPDATE', 'Dokumen PPEPP Fakultas', (string)$docId, $doc['nama_dokumen'], [
            'status_review' => 'draft'
        ], [
            'status_review' => 'menunggu_review_gpm',
            'tahap_review' => 'gpm',
            'action' => 'publish_draft'
        ]);

        Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' berhasil diajukan ke Gugus Penjaminan Mutu (GPM) Fakultas untuk direview.");
        redirect('fakultas/dokumen');
    }

    /**
     * Helper: Ambil daftar siklus PPEPP beserta dokumen per tahap untuk fakultas ini
     */
    private function getExistingCyclesWithStages(): array {
        $stmtCycles = $this->db->prepare("
            SELECT c.*, b.nama_bidang, sb.nama_sub_bidang
            FROM ppepp_cycles c
            LEFT JOIN bidang_standar b ON c.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON c.sub_bidang_id = sb.id
            WHERE c.fakultas_id = ? AND c.level = 'fakultas' AND c.deleted_at IS NULL
            ORDER BY c.updated_at DESC, c.id DESC
        ");
        $stmtCycles->execute([$this->fakultasId]);
        $cycles = $stmtCycles->fetchAll() ?: [];

        $stmtDocs = $this->db->prepare("
            SELECT d.id, d.cycle_id, d.nama_dokumen, d.nomor_dokumen, d.siklus, d.status_review, d.tahap_review, d.file_path, d.external_link, d.updated_at
            FROM ppepp_documents d
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.cycle_id IS NOT NULL AND d.deleted_at IS NULL
            ORDER BY d.id ASC
        ");
        $stmtDocs->execute([$this->fakultasId]);
        $cycleDocs = $stmtDocs->fetchAll() ?: [];

        $docsByCycle = [];
        foreach ($cycleDocs as $cd) {
            $cid = (int)$cd['cycle_id'];
            $docsByCycle[$cid][$cd['siklus']][] = $cd;
        }

        $stagesList = ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'];
        $existingCyclesWithStages = [];

        foreach ($cycles as $c) {
            $cId = (int)$c['id'];
            $stages = [];
            $completedCount = 0;

            foreach ($stagesList as $stageKey) {
                $hasDoc = !empty($docsByCycle[$cId][$stageKey]);
                $docsInStage = $hasDoc ? $docsByCycle[$cId][$stageKey] : [];
                if ($hasDoc) $completedCount++;

                $stages[$stageKey] = [
                    'has_doc' => $hasDoc,
                    'docs' => $docsInStage,
                    'primary_doc' => $hasDoc ? $docsInStage[0] : null
                ];
            }

            $existingCyclesWithStages[] = [
                'id' => $cId,
                'judul_siklus' => $c['judul_siklus'],
                'bidang_id' => $c['bidang_id'],
                'nama_bidang' => $c['nama_bidang'] ?? 'Umum',
                'sub_bidang_id' => $c['sub_bidang_id'],
                'nama_sub_bidang' => $c['nama_sub_bidang'] ?? '',
                'tahun_akademik' => $c['tahun_akademik'],
                'deskripsi' => $c['deskripsi'] ?? '',
                'stages' => $stages,
                'completed_count' => $completedCount,
                'progress_percent' => round(($completedCount / 5) * 100),
                'updated_at' => $c['updated_at'] ?? $c['created_at']
            ];
        }

        return $existingCyclesWithStages;
    }

    /**
     * Halaman Khusus: Judul yang Sudah Ada & Kelengkapan Tahapan PPEPP Fakultas
     */
    public function cycles(): void {
        $existingCyclesWithStages = $this->getExistingCyclesWithStages();
        $bidangList = $this->getScopedBidangList();

        $this->render('admin_fakultas/cycles', [
            'pageTitle' => 'Judul yang Sudah Ada - Tahapan Siklus PPEPP Fakultas',
            'fakultas' => $this->fakultas,
            'existingCycles' => $existingCyclesWithStages,
            'bidangList' => $bidangList
        ]);
    }

    /**
     * Dapatkan daftar bidang standar yang relevan untuk fakultas ini (universitas atau khusus fakultas ini)
     */
    private function getScopedBidangList(): array {
        return $this->db->query("
            SELECT * FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$this->fakultasId}))
            ORDER BY id ASC
        ")->fetchAll();
    }

    /**
     * Dapatkan daftar sub-bidang standar yang relevan untuk fakultas ini
     */
    private function getScopedSubBidangList(): array {
        return $this->db->query("
            SELECT * FROM sub_bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$this->fakultasId}))
            ORDER BY bidang_id ASC, id ASC
        ")->fetchAll();
    }

    /**
     * Dapatkan daftar butir standar skema 2026/2027+ yang relevan untuk fakultas ini
     */
    private function getScopedButirList(): array {
        return array_values(array_filter(get_all_butir_standar_map(), function ($bt) {
            $sc = $bt['scope'] ?? 'universitas';
            if ($sc === 'universitas') return true;
            if ($sc === 'fakultas' && (int)($bt['fakultas_id'] ?? 0) === $this->fakultasId) return true;
            return false;
        }));
    }

    /**
     * Form Unggah Dokumen Mutu Baru (Batch Mode up to 10)
     */
    public function createDocument(): void {
        $bidangList = $this->getScopedBidangList();
        $subBidangList = $this->getScopedSubBidangList();
        $butirList = $this->getScopedButirList();

        $existingCyclesWithStages = $this->getExistingCyclesWithStages();

        // Cek parameter pre-fill jika datang dari link lanjutan
        $targetCycleId = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : null;
        $targetSiklus = isset($_GET['siklus']) ? trim($_GET['siklus']) : null;
        $presetCycle = null;
        if ($targetCycleId && !empty($existingCyclesWithStages)) {
            foreach ($existingCyclesWithStages as $ecs) {
                if ($ecs['id'] === $targetCycleId) {
                    $presetCycle = $ecs;
                    break;
                }
            }
        }

        $this->render('admin_fakultas/document_form', [
            'pageTitle' => 'Unggah Dokumen Mutu Fakultas',
            'fakultas' => $this->fakultas,
            'bidangList' => $bidangList,
            'subBidangList' => $subBidangList,
            'butirList' => $butirList,
            'doc' => null,
            'docFiles' => [],
            'isEdit' => false,
            'existingCycles' => $existingCyclesWithStages,
            'presetCycle' => $presetCycle,
            'presetSiklus' => $targetSiklus
        ]);
    }

    /**
     * Detail Dokumen Mutu Tingkat Fakultas
     */
    public function detailDocument(string $id): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang,
                   p.nama_prodi,
                   u.name as uploader_name,
                   rev.name as reviewer_name, rev.role as reviewer_role
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users rev ON d.reviewed_by = rev.id
            WHERE d.id = ? AND d.fakultas_id = ? AND d.deleted_at IS NULL
        ");
        $stmt->execute([(int)$id, $this->fakultasId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik Fakultas Anda.');
            redirect('fakultas/dokumen');
            return;
        }

        // Ambil berkas lampiran
        $stmtFiles = $this->db->prepare("
            SELECT * FROM ppepp_document_files 
            WHERE document_id = ?
            ORDER BY sort_order ASC, id ASC
        ");
        $stmtFiles->execute([(int)$id]);
        $files = $stmtFiles->fetchAll() ?: [];
        if (empty($files) && !empty($doc['file_path'])) {
            $files = [array_merge(build_legacy_file_entry($doc, true), [
                'folder_name' => $doc['folder_name'] ?? 'Utama',
                'file_category' => $doc['file_category'] ?? 'file',
                'narasi' => $doc['deskripsi'] ?? '',
                'created_at' => $doc['created_at']
            ])];
        }
        $parsedLinks = parse_external_links($doc['external_link'] ?? '');
        foreach ($parsedLinks as $lIdx => $lItem) {
            $files[] = [
                'id' => 0,
                'file_name' => !empty($lItem['label']) ? $lItem['label'] : ('Tautan Google Drive #' . ($lIdx + 1)),
                'file_path' => '',
                'file_extension' => 'link',
                'file_size' => 'Tautan Cloud',
                'narasi' => $lItem['narasi'] ?? '',
                'folder_name' => $lItem['folder_name'] ?? 'Utama',
                'file_category' => 'link',
                'external_link' => $lItem['url'],
                'sub_bidang_ids' => $lItem['sub_bidang_ids'] ?? [],
                'butir_ids' => $lItem['butir_ids'] ?? [],
                'created_at' => $doc['created_at']
            ];
        }
        $doc['files'] = $files;

        // Ambil riwayat review dokumen
        $stmtReviews = $this->db->prepare("
            SELECT r.*, u.name as reviewer_user_name, u.role as reviewer_user_role
            FROM ppepp_document_reviews r
            LEFT JOIN users u ON r.reviewer_id = u.id
            WHERE r.document_id = ?
            ORDER BY r.created_at DESC, r.id DESC
        ");
        $stmtReviews->execute([(int)$id]);
        $reviews = $stmtReviews->fetchAll() ?: [];

        $this->render('admin_fakultas/detail', [
            'pageTitle' => 'Detail Dokumen: ' . $doc['nama_dokumen'],
            'fakultas' => $this->fakultas,
            'doc' => $doc,
            'files' => $files,
            'reviews' => $reviews
        ]);
    }

    /**
     * Form Ubah Dokumen Mutu Tingkat Fakultas
     */
    public function editDocument(string $id): void {
        $stmt = $this->db->prepare("
            SELECT d.*, u.name as reviewer_name, u.role as reviewer_role 
            FROM ppepp_documents d 
            LEFT JOIN users u ON d.reviewed_by = u.id 
            WHERE d.id = ? AND d.fakultas_id = ? AND d.level = 'fakultas' AND d.deleted_at IS NULL
        ");
        $stmt->execute([(int)$id, $this->fakultasId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik fakultas Anda.');
            redirect('fakultas/dokumen');
            return;
        }

        $stmtFiles = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id = ? ORDER BY sort_order ASC, id ASC");
        $stmtFiles->execute([$doc['id']]);
        $docFiles = $stmtFiles->fetchAll();

        if (empty($docFiles) && !empty($doc['file_path'])) {
            $docFiles = [build_legacy_file_entry($doc, true)];
        }

        $bidangList = $this->getScopedBidangList();
        $subBidangList = $this->getScopedSubBidangList();
        $butirList = $this->getScopedButirList();

        $doc['files'] = $docFiles;

        $this->render('admin_fakultas/document_form', [
            'pageTitle' => 'Ubah Dokumen Mutu: ' . $doc['nama_dokumen'],
            'fakultas' => $this->fakultas,
            'bidangList' => $bidangList,
            'subBidangList' => $subBidangList,
            'butirList' => $butirList,
            'doc' => $doc,
            'docFiles' => $docFiles,
            'isEdit' => true
        ]);
    }

    /**
     * Simpan Dokumen (Batch Create atau Single Edit)
     */
    public function saveDocument(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('fakultas/dokumen');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $isEdit = !empty($id);
        $isDraft = (isset($_POST['action_submit']) && $_POST['action_submit'] === 'draft');
        $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a', 'txt', 'csv', 'zip'];

        // =======================================================
        // 1. BATCH MULTI-UPLOAD TINGKAT FAKULTAS (CREATE UP TO 10)
        // =======================================================
        if (!$isEdit && !empty($_POST['docs']) && is_array($_POST['docs'])) {
            $docsData = $_POST['docs'];
            $successCount = 0;
            $createdDocNames = [];

            if (count($docsData) > 10) {
                Auth::setFlash('danger', 'Maksimal dokumen yang dapat diunggah sekaligus adalah 10 dokumen.');
                redirect('fakultas/dokumen/create');
                return;
            }

            $this->db->beginTransaction();
            try {
                foreach ($docsData as $cardIdx => $d) {
                    $docNumber = is_numeric($cardIdx) ? ($cardIdx + 1) : 1;
                    $namaDokumen = trim($d['nama_dokumen'] ?? '');
                    $nomorDokumen = trim($d['nomor_dokumen'] ?? '');
                    $bidangId = !empty($d['bidang_id']) ? (int)$d['bidang_id'] : null;
                    $subBidangId = !empty($d['sub_bidang_id']) ? (int)$d['sub_bidang_id'] : null;
                    $siklus = trim($d['siklus'] ?? '');
                    $rawTgl = trim($d['tanggal_dokumen'] ?? '');
                    $tanggalDokumen = ($rawTgl !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTgl)) ? $rawTgl : null;
                    $tahunAkademik = normalize_tahun_akademik($d['tahun_akademik'] ?? '');
                    if ($tahunAkademik === '' && !empty($tanggalDokumen)) {
                        $tahunAkademik = calculate_tahun_akademik_from_date($tanggalDokumen);
                    }
                    $startDate = null;
                    $endDate = null;
                    $jenisUpload = trim($d['jenis_upload'] ?? 'file');

                    // Validasi tautan Google Drive
                    $rawLinks = [];
                    $batchLinkSubs = $d['external_link_sub_bidang'] ?? [];
                    $batchLinkButirs = $d['external_link_butir'] ?? [];
                    $batchLinkKeys = !empty($d['external_link_key']) && is_array($d['external_link_key']) ? array_values($d['external_link_key']) : [];
                    $batchLinkFolders = !empty($d['external_link_folder']) && is_array($d['external_link_folder']) ? array_values($d['external_link_folder']) : [];
                    if (!empty($d['external_links']) && is_array($d['external_links'])) {
                        $linkNarasis = !empty($d['external_link_narasi']) && is_array($d['external_link_narasi']) ? array_values($d['external_link_narasi']) : [];
                        $linkCanDls = !empty($d['external_link_can_download']) && is_array($d['external_link_can_download']) ? array_values($d['external_link_can_download']) : [];
                        $linkIsLims = !empty($d['external_link_is_limited']) && is_array($d['external_link_is_limited']) ? array_values($d['external_link_is_limited']) : [];
                        $linkPLims = !empty($d['external_link_page_limit']) && is_array($d['external_link_page_limit']) ? array_values($d['external_link_page_limit']) : [];
                        foreach (array_values($d['external_links']) as $lIdx => $linkItem) {
                            $tLink = trim($linkItem);
                            $tNarasi = trim($linkNarasis[$lIdx] ?? ($d['external_link_narasi'][$lIdx] ?? ''));
                            if (!empty($tLink)) {
                                $errLink = validate_document_external_url($tLink);
                                if ($errLink !== null) {
                                    throw new \Exception("Dokumen #{$docNumber} (Tautan #" . ($lIdx + 1) . "): {$errLink}");
                                }
                                if (empty($tNarasi)) {
                                    $tNarasi = "Tautan dokumen resmi untuk " . (!empty($namaDokumen) ? $namaDokumen : 'dokumen mutu');
                                }
                                $lKey = $batchLinkKeys[$lIdx] ?? $lIdx;
                                $rawLButirs = $batchLinkButirs[$lKey] ?? ($batchLinkButirs[$lIdx] ?? []);
                                $lButirs = is_array($rawLButirs) ? array_values(array_filter(array_map('intval', $rawLButirs))) : [];
                                $rawLSubs = $batchLinkSubs[$lKey] ?? ($batchLinkSubs[$lIdx] ?? []);
                                $lSubs = is_array($rawLSubs) && !empty($rawLSubs)
                                    ? array_values(array_filter(array_map('intval', $rawLSubs)))
                                    : ($subBidangId ? [(int)$subBidangId] : []);
                                if (!empty($lButirs)) {
                                    $derivedL = derive_standards_from_butir_ids($this->db, $lButirs);
                                    $lSubs = $derivedL['sub_bidang_ids'];
                                }
                                $isLim = isset($linkIsLims[$lIdx]) ? (!empty($linkIsLims[$lIdx]) ? 1 : 0) : 1;
                                $pLim = isset($linkPLims[$lIdx]) ? max(1, (int)$linkPLims[$lIdx]) : 1;
                                $canDl = !empty($linkCanDls[$lIdx]) ? 1 : 0;
                                $tFolder = trim($batchLinkFolders[$lIdx] ?? 'Utama') ?: 'Utama';
                                $rawLinks[] = [
                                    'url' => $tLink,
                                    'narasi' => $tNarasi,
                                    'folder_name' => $tFolder,
                                    'file_category' => 'link',
                                    'is_page_limited' => $isLim,
                                    'public_page_limit' => $pLim,
                                    'can_download_public' => $canDl,
                                    'sub_bidang_ids' => $lSubs,
                                    'butir_ids' => $lButirs
                                ];
                            }
                        }
                    } elseif (!empty($d['external_link'])) {
                        $tLink = trim($d['external_link']);
                        if (!empty($tLink)) {
                            $errLink = validate_document_external_url($tLink);
                            if ($errLink !== null) {
                                throw new \Exception("Dokumen #{$docNumber}: {$errLink}");
                            }
                            $rawLinks[] = [
                                'url' => $tLink, 
                                'narasi' => '', 
                                'folder_name' => 'Utama',
                                'file_category' => 'link',
                                'is_page_limited' => 1,
                                'public_page_limit' => 1,
                                'can_download_public' => 0,
                                'sub_bidang_ids' => $subBidangId ? [(int)$subBidangId] : [],
                                'butir_ids' => []
                            ];
                        }
                    }
                    $externalLink = !empty($rawLinks) ? json_encode($rawLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                    $deskripsi = null;

                    // Fallback parent doc public settings inherited from item #1
                    if ($jenisUpload === 'file') {
                        $fIsLim0 = isset($d['file_is_limited'][0]) ? (!empty($d['file_is_limited'][0]) ? 1 : 0) : 1;
                        $publicPageLimit = $fIsLim0 ? max(1, (int)($d['file_page_limit'][0] ?? 1)) : 0;
                        $canDownloadPublic = !empty($d['file_can_download'][0]) ? 1 : 0;
                    } elseif (!empty($rawLinks)) {
                        $publicPageLimit = !empty($rawLinks[0]['is_page_limited']) ? max(1, (int)($rawLinks[0]['public_page_limit'] ?? 1)) : 0;
                        $canDownloadPublic = !empty($rawLinks[0]['can_download_public']) ? 1 : 0;
                    } else {
                        $publicPageLimit = 1;
                        $canDownloadPublic = 0;
                    }
                    $isPageLimited = $publicPageLimit > 0 ? 1 : 0;

                    // Proses berkas yang diunggah
                    $uploadedFilesList = [];
                    $fileKey = "files_{$cardIdx}";
                    $batchFileSubs = $d['file_sub_bidang'] ?? [];
                    $batchFileButirs = $d['file_butir'] ?? [];
                    $batchFileKeys = !empty($d['file_key']) && is_array($d['file_key']) ? array_values($d['file_key']) : [];
                    $batchFileFolders = !empty($d['file_folder']) && is_array($d['file_folder']) ? array_values($d['file_folder']) : [];
                    $batchFileCats = !empty($d['file_category']) && is_array($d['file_category']) ? array_values($d['file_category']) : [];

                    if (!empty($_FILES[$fileKey]['name']) && is_array($_FILES[$fileKey]['name'])) {
                        foreach ($_FILES[$fileKey]['name'] as $fIdx => $origName) {
                            if (!empty($origName) && $_FILES[$fileKey]['error'][$fIdx] === UPLOAD_ERR_OK) {
                                $tmpName = $_FILES[$fileKey]['tmp_name'][$fIdx];
                                $uploadCheck = validate_uploaded_file_candidate($origName, $tmpName);
                                if (!$uploadCheck['allowed']) {
                                    throw new \Exception("Dokumen #{$docNumber}: " . $uploadCheck['reason']);
                                }
                                $ext = $uploadCheck['ext'];
                                if (true) {
                                    $fileNarasis = !empty($d['file_narasi']) && is_array($d['file_narasi']) ? array_values($d['file_narasi']) : [];
                                    $fNarasi = trim($fileNarasis[$fIdx] ?? ($d['file_narasi'][$fIdx] ?? ''));
                                    if (empty($fNarasi)) {
                                        $fNarasi = "Berkas lampiran resmi untuk dokumen " . (!empty($namaDokumen) ? $namaDokumen : $origName);
                                    }
                                    $fKeyId = $batchFileKeys[$fIdx] ?? $fIdx;
                                    $rawFButirs = $batchFileButirs[$fKeyId] ?? ($batchFileButirs[$fIdx] ?? []);
                                    $fButirs = is_array($rawFButirs) ? array_values(array_filter(array_map('intval', $rawFButirs))) : [];
                                    $rawFSubs = $batchFileSubs[$fKeyId] ?? ($batchFileSubs[$fIdx] ?? []);
                                    $fSubs = is_array($rawFSubs) && !empty($rawFSubs)
                                        ? array_values(array_filter(array_map('intval', $rawFSubs)))
                                        : ($subBidangId ? [(int)$subBidangId] : []);
                                    if (!empty($fButirs)) {
                                        $derivedF = derive_standards_from_butir_ids($this->db, $fButirs);
                                        $fSubs = $derivedF['sub_bidang_ids'];
                                    }
                                    $tmpName = $_FILES[$fileKey]['tmp_name'][$fIdx];
                                    $size = $_FILES[$fileKey]['size'][$fIdx];
                                    $fileName = 'FAK_' . $this->fakultasId . '_' . time() . '_' . uniqid() . '.' . $ext;
                                    $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                                    $fFolder = trim($batchFileFolders[$fIdx] ?? 'Utama') ?: 'Utama';
                                    $fCat = !empty($batchFileCats[$fIdx]) ? $batchFileCats[$fIdx] : (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) ? 'photo' : (in_array($ext, ['mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a']) ? 'video' : 'file'));
                                    if (move_uploaded_file($tmpName, $targetFile)) {
                                        $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                        if ($opt['is_image']) {
                                            $fCat = 'photo';
                                        }
                                        $batchFileCustomNames = !empty($d['file_custom_name']) && is_array($d['file_custom_name']) ? array_values($d['file_custom_name']) : [];
                                        $customName = trim($batchFileCustomNames[$fIdx] ?? ($d['file_custom_name'][$fIdx] ?? ''));
                                        if (empty($customName)) $customName = $opt['orig_name'];
                                        $fileExtLower = strtolower(pathinfo($opt['orig_name'], PATHINFO_EXTENSION));
                                        if (!empty($fileExtLower) && strtolower(pathinfo($customName, PATHINFO_EXTENSION)) !== $fileExtLower) {
                                            $customName .= '.' . $fileExtLower;
                                        }

                                        $uploadedFilesList[] = [
                                            'file_name' => $customName,
                                            'file_path' => $opt['file_path'],
                                            'file_size' => $opt['file_size'],
                                            'file_extension' => $opt['file_extension'],
                                            'folder_name' => $fFolder,
                                            'file_category' => $fCat,
                                            'narasi' => $fNarasi,
                                            'sub_bidang_ids' => $fSubs,
                                            'butir_ids' => $fButirs
                                        ];
                                    }
                                }
                            }
                        }
                    }

                    // Dukungan berkas Base64 (mengatasi blokir 403 OpenResty WAF pada multipart/form-data)
                    if (empty($uploadedFilesList) && !empty($d['files_base64']) && is_array($d['files_base64'])) {
                        foreach ($d['files_base64'] as $fIdx => $b64Item) {
                            $origName = trim($b64Item['name'] ?? '');
                            $rawB64 = $b64Item['data'] ?? '';
                            if (empty($origName) || empty($rawB64)) continue;
                            $preCheck = validate_uploaded_file_candidate($origName);
                            if (!$preCheck['allowed']) {
                                throw new \Exception("Dokumen #{$docNumber}: " . $preCheck['reason']);
                            }
                            $ext = $preCheck['ext'];
                            if (true) {
                                $fileNarasis = !empty($d['file_narasi']) && is_array($d['file_narasi']) ? array_values($d['file_narasi']) : [];
                                $fNarasi = trim($fileNarasis[$fIdx] ?? ($d['file_narasi'][$fIdx] ?? ''));
                                if (empty($fNarasi)) {
                                    $fNarasi = "Berkas lampiran resmi untuk dokumen " . (!empty($namaDokumen) ? $namaDokumen : $origName);
                                }
                                $fKeyId = ($b64Item['file_key'] ?? '') !== '' ? $b64Item['file_key'] : ($batchFileKeys[$fIdx] ?? $fIdx);
                                $rawFButirs = $batchFileButirs[$fKeyId] ?? ($batchFileButirs[$fIdx] ?? []);
                                $fButirs = is_array($rawFButirs) ? array_values(array_filter(array_map('intval', $rawFButirs))) : [];
                                $rawFSubs = $batchFileSubs[$fKeyId] ?? ($batchFileSubs[$fIdx] ?? []);
                                $fSubs = is_array($rawFSubs) && !empty($rawFSubs)
                                    ? array_values(array_filter(array_map('intval', $rawFSubs)))
                                    : ($subBidangId ? [(int)$subBidangId] : []);
                                if (!empty($fButirs)) {
                                    $derivedF = derive_standards_from_butir_ids($this->db, $fButirs);
                                    $fSubs = $derivedF['sub_bidang_ids'];
                                }
                                
                                if (preg_match('/^data:.*?;base64,/', $rawB64, $m)) {
                                    $rawB64 = substr($rawB64, strlen($m[0]));
                                }
                                $bin = base64_decode($rawB64);
                                if ($bin !== false) {
                                    $binCheck = validate_uploaded_file_candidate($origName, '', $bin);
                                    if (!$binCheck['allowed']) {
                                        throw new \Exception("Dokumen #{$docNumber}: " . $binCheck['reason']);
                                    }
                                    $size = strlen($bin);
                                    $fileName = 'FAK_' . $this->fakultasId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                                    $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                                    if (file_put_contents($targetFile, $bin) !== false) {
                                        $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                        $fFolder = trim($b64Item['folder_name'] ?? ($batchFileFolders[$fIdx] ?? 'Utama')) ?: 'Utama';
                                        $fCat = !empty($b64Item['file_category']) ? $b64Item['file_category'] : ($opt['is_image'] ? 'photo' : (in_array($ext, ['mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a']) ? 'video' : 'file'));
                                        $batchFileCustomNames = !empty($d['file_custom_name']) && is_array($d['file_custom_name']) ? array_values($d['file_custom_name']) : [];
                                        $customName = trim($batchFileCustomNames[$fIdx] ?? ($d['file_custom_name'][$fIdx] ?? ''));
                                        if (empty($customName)) $customName = $opt['orig_name'];
                                        $fileExtLower = strtolower(pathinfo($opt['orig_name'], PATHINFO_EXTENSION));
                                        if (!empty($fileExtLower) && strtolower(pathinfo($customName, PATHINFO_EXTENSION)) !== $fileExtLower) {
                                            $customName .= '.' . $fileExtLower;
                                        }

                                        $uploadedFilesList[] = [
                                            'file_name' => $customName,
                                            'file_path' => $opt['file_path'],
                                            'file_size' => $opt['file_size'],
                                            'file_extension' => $opt['file_extension'],
                                            'folder_name' => $fFolder,
                                            'file_category' => $fCat,
                                            'narasi' => $fNarasi,
                                            'sub_bidang_ids' => $fSubs,
                                            'butir_ids' => $fButirs
                                        ];
                                    }
                                }
                            }
                        }
                    }

                    // Kumpulkan seluruh sub standar & butir standar 2026 dari berkas dan link
                    $allDocSubIds = [];
                    $allDocButirIds = [];
                    if ($subBidangId) $allDocSubIds[] = (int)$subBidangId;
                    foreach ($uploadedFilesList as $uf) {
                        if (!empty($uf['sub_bidang_ids'])) {
                            $allDocSubIds = array_merge($allDocSubIds, $uf['sub_bidang_ids']);
                        }
                        if (!empty($uf['butir_ids'])) {
                            $allDocButirIds = array_merge($allDocButirIds, $uf['butir_ids']);
                        }
                    }
                    foreach ($rawLinks as $rl) {
                        if (!empty($rl['sub_bidang_ids'])) {
                            $allDocSubIds = array_merge($allDocSubIds, $rl['sub_bidang_ids']);
                        }
                        if (!empty($rl['butir_ids'])) {
                            $allDocButirIds = array_merge($allDocButirIds, $rl['butir_ids']);
                        }
                    }
                    $allDocButirIds = array_values(array_unique(array_filter($allDocButirIds)));
                    if (!empty($allDocButirIds)) {
                        $derivedDoc = derive_standards_from_butir_ids($this->db, $allDocButirIds);
                        $allDocSubIds = array_merge($allDocSubIds, $derivedDoc['sub_bidang_ids']);
                        if (empty($bidangId) && !empty($derivedDoc['bidang_ids'])) {
                            $bidangId = $derivedDoc['bidang_ids'][0];
                        }
                    }
                    $allDocSubIds = array_values(array_unique(array_filter($allDocSubIds)));
                    if (empty($subBidangId) && !empty($allDocSubIds)) {
                        $subBidangId = $allDocSubIds[0];
                    }
                    if (empty($bidangId) && !empty($subBidangId)) {
                        $stmtB = $this->db->prepare("SELECT bidang_id FROM sub_bidang_standar WHERE id = ?");
                        $stmtB->execute([$subBidangId]);
                        $bidangId = (int)$stmtB->fetchColumn();
                    }

                    if (empty($namaDokumen)) throw new \Exception("Nama dokumen pada Dokumen #{$docNumber} wajib diisi.");
                    if (empty($tahunAkademik) || !preg_match('/^\d{4}\/\d{4}$/', $tahunAkademik)) throw new \Exception("Tahun akademik pada Dokumen #{$docNumber} wajib diisi dengan format YYYY/YYYY (misal: 2026/2027).");

                    // Validasi Kunci Akses & Tenggat Waktu Unggah (LPM)
                    if (!$isDraft) {
                        $accessCheck = check_academic_year_upload_access($tahunAkademik, 'fakultas', null, $this->fakultasId, $this->db);
                        if ($accessCheck['is_locked']) {
                            throw new \Exception("Akses unggah untuk Tahun Akademik {$tahunAkademik} pada Dokumen #{$docNumber} terkunci: {$accessCheck['reason']}. Silakan ajukan izin buka akses ke LPM.");
                        }
                    }

                    if (empty($siklus)) throw new \Exception("Kategori Siklus PPEPP pada Dokumen #{$docNumber} wajib dipilih.");
                    if (empty($bidangId)) throw new \Exception("Bidang standar mutu pada Dokumen #{$docNumber} wajib dipilih.");

                    $filePath = null;
                    $fileSize = null;
                    $fileExt = null;

                    $hasFiles = !empty($uploadedFilesList);
                    $hasLinks = !empty($rawLinks);

                    if ($hasFiles && $hasLinks) {
                        $jenisUpload = 'kombinasi';
                    } elseif ($hasFiles) {
                        $jenisUpload = 'file';
                    } elseif ($hasLinks) {
                        $jenisUpload = 'link';
                    } else {
                        $jenisUpload = trim($d['jenis_upload'] ?? 'file');
                    }

                    if (!$isDraft) {
                        if (!$hasFiles && !$hasLinks) {
                            throw new \Exception("Dokumen #{$docNumber} ({$namaDokumen}) wajib memiliki minimal 1 berkas fisik atau tautan Google Drive untuk diajukan ke GPM Fakultas.");
                        }
                    }

                    if ($hasFiles) {
                        $filePath = $uploadedFilesList[0]['file_path'];
                        $fileSize = $uploadedFilesList[0]['file_size'];
                        $fileExt = $uploadedFilesList[0]['file_extension'];
                        if (empty($deskripsi) && !empty($uploadedFilesList[0]['narasi'])) {
                            $deskripsi = $uploadedFilesList[0]['narasi'];
                        }
                    } else {
                        $filePath = null;
                        $fileSize = null;
                        $fileExt = null;
                    }

                    if ($hasLinks) {
                        $externalLink = json_encode($rawLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                        if (empty($deskripsi) && !empty($rawLinks[0]['narasi'])) {
                            $deskripsi = $rawLinks[0]['narasi'];
                        }
                    } else {
                        $externalLink = null;
                    }

                    $statusReview = $isDraft ? 'draft' : 'menunggu_review_gpm';
                    $tahapReview  = $isDraft ? 'draft' : 'gpm';

                    // Pastikan terhubung ke ppepp_cycles (Siklus Berkelanjutan Tingkat Fakultas)
                    $cycleId = !empty($d['cycle_id']) ? (int)$d['cycle_id'] : null;
                    if (!$cycleId) {
                        try {
                            $stmtCheckCyc = $this->db->prepare("SELECT id FROM ppepp_cycles WHERE judul_siklus = ? AND fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NULL LIMIT 1");
                            $stmtCheckCyc->execute([$namaDokumen, $this->fakultasId]);
                            $foundCyc = $stmtCheckCyc->fetchColumn();
                            if ($foundCyc) {
                                $cycleId = (int)$foundCyc;
                            } else {
                                $stmtInsCyc = $this->db->prepare("
                                    INSERT INTO ppepp_cycles (judul_siklus, level, prodi_id, fakultas_id, bidang_id, sub_bidang_id, tahun_akademik, deskripsi, created_by, created_at)
                                    VALUES (?, 'fakultas', NULL, ?, ?, ?, ?, ?, ?, NOW())
                                ");
                                $stmtInsCyc->execute([
                                    $namaDokumen, $this->fakultasId,
                                    $bidangId, $subBidangId, $tahunAkademik, $deskripsi, Auth::id()
                                ]);
                                $cycleId = (int)$this->db->lastInsertId();
                            }
                        } catch (\PDOException $e) {
                            $cycleId = null;
                        }
                    } else {
                        try {
                            $this->db->prepare("UPDATE ppepp_cycles SET updated_at = NOW() WHERE id = ?")->execute([$cycleId]);
                        } catch (\PDOException $e) {}
                    }

                    // Insert ke tabel `ppepp_documents` dengan level = 'fakultas'
                    $stmt = $this->db->prepare("
                        INSERT INTO ppepp_documents (
                            cycle_id, fakultas_id, prodi_id, user_id, bidang_id, sub_bidang_id,
                            nama_dokumen, nomor_dokumen, siklus, tahun_akademik, tanggal_dokumen,
                            tanggal_berlaku_mulai, tanggal_berlaku_selesai,
                            jenis_upload, file_path, file_size, file_extension, external_link,
                            public_page_limit, can_download_public, status_review, tahap_review, deskripsi, level, created_at
                        ) VALUES (
                            ?, ?, NULL, ?, ?, ?,
                            ?, ?, ?, ?, ?,
                            ?, ?,
                            ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, 'fakultas', NOW()
                        )
                    ");
                    $stmt->execute([
                        $cycleId, $this->fakultasId, Auth::id(), $bidangId, $subBidangId,
                        $namaDokumen, $nomorDokumen, $siklus, $tahunAkademik, $tanggalDokumen,
                        $startDate, $endDate,
                        $jenisUpload, $filePath, $fileSize, $fileExt, $externalLink,
                        $publicPageLimit, $canDownloadPublic, $statusReview, $tahapReview, $deskripsi
                    ]);
                    $docId = (int)$this->db->lastInsertId();

                    // Sinkronisasi sub bidang & butir standar dokumen induk
                    sync_document_standards_dual($this->db, $docId, $allDocSubIds, $allDocButirIds);

                    // Simpan lampiran berkas ke tabel `ppepp_document_files`
                    $fSort = 1;
                    if (!empty($uploadedFilesList)) {
                        $stmtFileInsert = $this->db->prepare("
                            INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        $batchFileIsLim = $d['file_is_limited'] ?? [];
                        $batchFilePLim = $d['file_page_limit'] ?? [];
                        $batchFileCanDl = $d['file_can_download'] ?? [];

                        foreach ($uploadedFilesList as $uIdx => $fItem) {
                            $fIsLim = isset($batchFileIsLim[$uIdx]) ? (!empty($batchFileIsLim[$uIdx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                            $fPLim = isset($batchFilePLim[$uIdx]) ? max(1, (int)$batchFilePLim[$uIdx]) : ($isPageLimited ? $publicPageLimit : 1);
                            $fCanDl = isset($batchFileCanDl[$uIdx]) ? (!empty($batchFileCanDl[$uIdx]) ? 1 : 0) : $canDownloadPublic;
                            $fSubsJson = json_encode($fItem['sub_bidang_ids']);

                            $stmtFileInsert->execute([
                                $docId, $fItem['file_name'], $fItem['file_path'], $fItem['file_size'], $fItem['file_extension'],
                                $fItem['folder_name'] ?? 'Utama', $fItem['file_category'] ?? 'file',
                                $fItem['narasi'], $fSubsJson, $fSort++,
                                $fIsLim, $fPLim, $fCanDl
                            ]);
                            $newFileId = (int)$this->db->lastInsertId();
                            sync_file_standards_dual($this->db, $newFileId, $fItem['sub_bidang_ids'] ?? [], $fItem['butir_ids'] ?? []);
                        }
                    }

                    // Simpan juga tautan Google Drive ke tabel `ppepp_document_files`
                    if (!empty($rawLinks)) {
                        $stmtLinkInsert = $this->db->prepare("
                            INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                            VALUES (?, 'Tautan Google Drive', ?, 'Link', 'url', ?, 'link', ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        foreach ($rawLinks as $rl) {
                            $rlSubsJson = json_encode($rl['sub_bidang_ids'] ?? []);
                            $stmtLinkInsert->execute([
                                $docId, $rl['url'], $rl['folder_name'] ?? 'Utama',
                                $rl['narasi'] ?? '', $rlSubsJson, $fSort++,
                                $rl['is_page_limited'] ?? 1, $rl['public_page_limit'] ?? 1, $rl['can_download_public'] ?? 0
                            ]);
                            $newLinkId = (int)$this->db->lastInsertId();
                            if (!empty($rl['sub_bidang_ids']) || !empty($rl['butir_ids'])) {
                                sync_file_standards_dual($this->db, $newLinkId, $rl['sub_bidang_ids'] ?? [], $rl['butir_ids'] ?? []);
                            }
                        }
                    }

                    // Catat Audit Log
                    AuditLogger::log(
                        aksi: 'CREATE',
                        modul: 'Dokumen PPEPP Fakultas',
                        targetId: (string)$docId,
                        targetName: $namaDokumen,
                        newValues: [
                            'fakultas_id' => $this->fakultasId,
                            'level' => 'fakultas',
                            'siklus' => $siklus,
                            'tahun' => $tahunAkademik,
                            'status_review' => $statusReview,
                            'jenis' => $jenisUpload
                        ]
                    );

                    $successCount++;
                    $createdDocNames[] = $namaDokumen;
                }

                $this->db->commit();

                if ($isDraft) {
                    $msg = ($successCount > 1)
                        ? "Berhasil menyimpan {$successCount} dokumen fakultas sebagai draf."
                        : "Dokumen fakultas '{$createdDocNames[0]}' berhasil disimpan sebagai draf.";
                    Auth::setFlash('success', $msg);
                    redirect('fakultas/draft');
                    return;
                } else {
                    Auth::setFlash('success', "Berhasil mengunggah {$successCount} dokumen mutu tingkat fakultas sekaligus dan diajukan ke GPM Fakultas!");
                    redirect('fakultas/dokumen');
                    return;
                }

            } catch (\Exception $e) {
                $this->db->rollBack();
                Auth::setFlash('danger', 'Gagal mengunggah dokumen: ' . $e->getMessage());
                redirect('fakultas/dokumen/create');
                return;
            }
        }

        // =======================================================
        // 2. SINGLE EDIT MODE TINGKAT FAKULTAS
        // =======================================================
        if ($isEdit) {
            $stmtCheck = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NULL");
            $stmtCheck->execute([$id, $this->fakultasId]);
            $existing = $stmtCheck->fetch();

            if (!$existing) {
                Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik fakultas Anda.');
                redirect('fakultas/dokumen');
                return;
            }

            $namaDokumen = trim($_POST['nama_dokumen'] ?? '');
            $nomorDokumen = trim($_POST['nomor_dokumen'] ?? '');
            $bidangId = !empty($_POST['bidang_id']) ? (int)$_POST['bidang_id'] : null;
            $subBidangId = !empty($_POST['sub_bidang_id']) ? (int)$_POST['sub_bidang_id'] : null;
            $siklus = trim($_POST['siklus'] ?? '');
            $rawTgl = trim($_POST['tanggal_dokumen'] ?? '');
            $tanggalDokumen = ($rawTgl !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTgl)) ? $rawTgl : null;
            $tahunAkademik = normalize_tahun_akademik($_POST['tahun_akademik'] ?? '');
            if ($tahunAkademik === '' && !empty($tanggalDokumen)) {
                $tahunAkademik = calculate_tahun_akademik_from_date($tanggalDokumen);
            }

            // Validasi Kunci Akses & Tenggat Waktu Unggah (LPM)
            if (!$isDraft) {
                $accessCheck = check_academic_year_upload_access($tahunAkademik, 'fakultas', null, $this->fakultasId, $this->db);
                if ($accessCheck['is_locked']) {
                    Auth::setFlash('danger', "Akses unggah untuk Tahun Akademik {$tahunAkademik} saat ini terkunci: {$accessCheck['reason']}. Silakan ajukan izin pembukaan akses ke LPM.");
                    redirect("fakultas/dokumen/edit/{$id}");
                    return;
                }
            }

            $startDate = null;
            $endDate = null;
            $jenisUpload = trim($_POST['jenis_upload'] ?? 'file');

            // Parse multi-links GDrive
            $rawLinks = [];
            $linkSubBidangs = $_POST['external_link_sub_bidang'] ?? [];
            $linkButirs = $_POST['external_link_butir'] ?? [];
            if (!empty($_POST['external_links']) && is_array($_POST['external_links'])) {
                $linkNarasis = !empty($_POST['external_link_narasi']) && is_array($_POST['external_link_narasi']) ? array_values($_POST['external_link_narasi']) : [];
                $linkCanDls = !empty($_POST['external_link_can_download']) && is_array($_POST['external_link_can_download']) ? array_values($_POST['external_link_can_download']) : [];
                $linkIsLims = !empty($_POST['external_link_is_limited']) && is_array($_POST['external_link_is_limited']) ? array_values($_POST['external_link_is_limited']) : [];
                $linkPLims = !empty($_POST['external_link_page_limit']) && is_array($_POST['external_link_page_limit']) ? array_values($_POST['external_link_page_limit']) : [];
                foreach (array_values($_POST['external_links']) as $lIdx => $linkItem) {
                    $tLink = trim($linkItem);
                    $tNarasi = trim($linkNarasis[$lIdx] ?? ($_POST['external_link_narasi'][$lIdx] ?? ''));
                    if (!empty($tLink)) {
                        $errLink = validate_document_external_url($tLink);
                        if ($errLink !== null) {
                            Auth::setFlash('danger', "Tautan Berkas #" . ($lIdx + 1) . ": {$errLink}");
                            redirect('fakultas/dokumen/edit/' . $id);
                            return;
                        }
                        if (empty($tNarasi)) {
                            $tNarasi = "Tautan dokumen resmi untuk " . (!empty($namaDokumen) ? $namaDokumen : 'dokumen mutu');
                        }
                        $lButirs = !empty($linkButirs[$lIdx]) && is_array($linkButirs[$lIdx])
                            ? array_values(array_filter(array_map('intval', $linkButirs[$lIdx])))
                            : [];
                        $lSubs = !empty($linkSubBidangs[$lIdx]) && is_array($linkSubBidangs[$lIdx])
                            ? array_values(array_filter(array_map('intval', $linkSubBidangs[$lIdx])))
                            : ($subBidangId ? [(int)$subBidangId] : []);
                        if (!empty($lButirs)) {
                            $derivedL = derive_standards_from_butir_ids($this->db, $lButirs);
                            $lSubs = $derivedL['sub_bidang_ids'];
                        }
                        $isLim = isset($linkIsLims[$lIdx]) ? (!empty($linkIsLims[$lIdx]) ? 1 : 0) : 1;
                        $pLim = isset($linkPLims[$lIdx]) ? max(1, (int)$linkPLims[$lIdx]) : 1;
                        $canDl = !empty($linkCanDls[$lIdx]) ? 1 : 0;
                        $rawLinks[] = [
                            'url' => $tLink,
                            'narasi' => $tNarasi,
                            'is_page_limited' => $isLim,
                            'public_page_limit' => $pLim,
                            'can_download_public' => $canDl,
                            'sub_bidang_ids' => $lSubs,
                            'butir_ids' => $lButirs
                        ];
                    }
                }
            } elseif (!empty($_POST['external_link'])) {
                $tLink = trim($_POST['external_link']);
                if (!empty($tLink)) {
                    $errLink = validate_document_external_url($tLink);
                    if ($errLink !== null) {
                        Auth::setFlash('danger', $errLink);
                        redirect('fakultas/dokumen/edit/' . $id);
                        return;
                    }
                    $rawLinks[] = [
                        'url' => $tLink,
                        'narasi' => '',
                        'is_page_limited' => 1,
                        'public_page_limit' => 1,
                        'can_download_public' => 0,
                        'sub_bidang_ids' => $subBidangId ? [(int)$subBidangId] : [],
                        'butir_ids' => []
                    ];
                }
            }
            $externalLink = !empty($rawLinks) ? json_encode($rawLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
            $deskripsi = null;

            // Parent document access settings: inherit from item #1 (file #1 or link #1)
            if ($jenisUpload === 'file') {
                $firstExId = null;
                if (!empty($_POST['existing_file_narasi'])) {
                    foreach (array_keys($_POST['existing_file_narasi']) as $fid) {
                        if (!in_array((int)$fid, array_map('intval', $_POST['delete_file_ids'] ?? []), true)) {
                            $firstExId = (int)$fid;
                            break;
                        }
                    }
                }
                if ($firstExId !== null) {
                    $isLim0 = !empty($_POST['existing_file_is_limited'][$firstExId]) ? 1 : 0;
                    $publicPageLimit = $isLim0 ? max(1, (int)($_POST['existing_file_page_limit'][$firstExId] ?? 1)) : 0;
                    $canDownloadPublic = !empty($_POST['existing_file_can_download'][$firstExId]) ? 1 : 0;
                } elseif (!empty($_POST['new_file_is_limited'])) {
                    $isLim0 = !empty($_POST['new_file_is_limited'][0]) ? 1 : 0;
                    $publicPageLimit = $isLim0 ? max(1, (int)($_POST['new_file_page_limit'][0] ?? 1)) : 0;
                    $canDownloadPublic = !empty($_POST['new_file_can_download'][0]) ? 1 : 0;
                } else {
                    $publicPageLimit = 1;
                    $canDownloadPublic = 0;
                }
            } elseif (!empty($rawLinks)) {
                $publicPageLimit = !empty($rawLinks[0]['is_page_limited']) ? max(1, (int)($rawLinks[0]['public_page_limit'] ?? 1)) : 0;
                $canDownloadPublic = !empty($rawLinks[0]['can_download_public']) ? 1 : 0;
            } else {
                $publicPageLimit = 1;
                $canDownloadPublic = 0;
            }
            $isPageLimited = $publicPageLimit > 0 ? 1 : 0;

            // Himpun seluruh sub standar & butir standar dari link, berkas eksisting, dan berkas baru
            $allDocSubIds = [];
            $allDocButirIds = [];
            if ($subBidangId) $allDocSubIds[] = (int)$subBidangId;
            foreach ($rawLinks as $rl) {
                if (!empty($rl['sub_bidang_ids'])) $allDocSubIds = array_merge($allDocSubIds, $rl['sub_bidang_ids']);
                if (!empty($rl['butir_ids'])) $allDocButirIds = array_merge($allDocButirIds, $rl['butir_ids']);
            }
            if (!empty($_POST['existing_file_sub_bidang']) && is_array($_POST['existing_file_sub_bidang'])) {
                foreach ($_POST['existing_file_sub_bidang'] as $fSubs) {
                    if (is_array($fSubs)) $allDocSubIds = array_merge($allDocSubIds, $fSubs);
                }
            }
            if (!empty($_POST['existing_file_butir']) && is_array($_POST['existing_file_butir'])) {
                foreach ($_POST['existing_file_butir'] as $fBts) {
                    if (is_array($fBts)) $allDocButirIds = array_merge($allDocButirIds, $fBts);
                }
            }
            if (!empty($_POST['new_file_sub_bidang']) && is_array($_POST['new_file_sub_bidang'])) {
                foreach ($_POST['new_file_sub_bidang'] as $fSubs) {
                    if (is_array($fSubs)) $allDocSubIds = array_merge($allDocSubIds, $fSubs);
                }
            }
            if (!empty($_POST['new_file_butir']) && is_array($_POST['new_file_butir'])) {
                foreach ($_POST['new_file_butir'] as $fBts) {
                    if (is_array($fBts)) $allDocButirIds = array_merge($allDocButirIds, $fBts);
                }
            }
            $allDocButirIds = array_values(array_unique(array_filter(array_map('intval', $allDocButirIds))));
            if (!empty($allDocButirIds)) {
                $derivedFakDoc = derive_standards_from_butir_ids($this->db, $allDocButirIds);
                $allDocSubIds = array_merge($allDocSubIds, $derivedFakDoc['sub_bidang_ids']);
                if (empty($bidangId) && !empty($derivedFakDoc['bidang_ids'])) {
                    $bidangId = $derivedFakDoc['bidang_ids'][0];
                }
            }
            $allDocSubIds = array_values(array_unique(array_filter(array_map('intval', $allDocSubIds))));

            if (empty($subBidangId) && !empty($allDocSubIds)) {
                $subBidangId = $allDocSubIds[0];
            }
            if (empty($subBidangId) && !empty($bidangId)) {
                $stmtSbFirst = $this->db->prepare("SELECT id FROM sub_bidang_standar WHERE bidang_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
                $stmtSbFirst->execute([$bidangId]);
                $subBidangId = $stmtSbFirst->fetchColumn() ?: null;
            }
            if (empty($bidangId) && !empty($subBidangId)) {
                $stmtB = $this->db->prepare("SELECT bidang_id FROM sub_bidang_standar WHERE id = ?");
                $stmtB->execute([$subBidangId]);
                $bidangId = (int)$stmtB->fetchColumn();
            }

            if (empty($namaDokumen) || empty($tahunAkademik) || !preg_match('/^\d{4}\/\d{4}$/', $tahunAkademik) || empty($siklus) || empty($bidangId)) {
                Auth::setFlash('danger', 'Harap lengkapi semua kolom bertanda bintang (*) dan pastikan format Tahun Akademik YYYY/YYYY.');
                redirect('fakultas/dokumen/edit/' . $id);
                return;
            }

            // Hapus file terpilih jika ada instruksi
            $deletedLegacy = false;
            if (!empty($_POST['delete_file_ids']) && is_array($_POST['delete_file_ids'])) {
                foreach ($_POST['delete_file_ids'] as $delFid) {
                    $delFidInt = (int)$delFid;
                    if ($delFidInt === 0 || $delFid === 'legacy') {
                        $deletedLegacy = true;
                        if (!empty($existing['file_path']) && file_exists(ROOT_PATH . '/' . $existing['file_path'])) {
                            @unlink(ROOT_PATH . '/' . $existing['file_path']);
                        }
                        $existing['file_path'] = null;
                        $existing['file_size'] = null;
                        $existing['file_extension'] = null;
                    } else {
                        $stmtF = $this->db->prepare("SELECT file_path FROM ppepp_document_files WHERE id = ? AND document_id = ?");
                        $stmtF->execute([$delFidInt, $id]);
                        $filePathToDel = $stmtF->fetchColumn();
                        if ($filePathToDel && file_exists(ROOT_PATH . '/' . $filePathToDel)) {
                            @unlink(ROOT_PATH . '/' . $filePathToDel);
                        }
                        $stmtDelFile = $this->db->prepare("DELETE FROM ppepp_document_files WHERE id = ? AND document_id = ?");
                        $stmtDelFile->execute([$delFidInt, $id]);
                    }
                }
            }

            // Update narasi & sub-standar file yang sudah ada
            if (!empty($_POST['existing_file_narasi']) && is_array($_POST['existing_file_narasi'])) {
                $deletedIds = array_map('intval', $_POST['delete_file_ids'] ?? []);
                $stmtUpdNarasi = $this->db->prepare("
                    UPDATE ppepp_document_files 
                    SET narasi = ?, folder_name = ?, is_page_limited = ?, public_page_limit = ?, can_download_public = ? 
                    WHERE id = ? AND document_id = ?
                ");
                $exIsLim = $_POST['existing_file_is_limited'] ?? [];
                $exPLim = $_POST['existing_file_page_limit'] ?? [];
                $exCanDl = $_POST['existing_file_can_download'] ?? [];
                $exSubs = $_POST['existing_file_sub_bidang'] ?? [];
                $exButirs = $_POST['existing_file_butir'] ?? [];
                $exFolders = $_POST['existing_file_folder'] ?? [];

                foreach ($_POST['existing_file_narasi'] as $fId => $fNarasi) {
                    $fId = (int)$fId;
                    if ($fId <= 0 || in_array($fId, $deletedIds, true)) continue;
                    $fIsLimVal = !empty($exIsLim[$fId]) ? 1 : 0;
                    $fPLimVal = $fIsLimVal ? max(1, (int)($exPLim[$fId] ?? 1)) : 1;
                    $fCanDlVal = !empty($exCanDl[$fId]) ? 1 : 0;
                    $fFolderVal = trim($exFolders[$fId] ?? 'Utama') ?: 'Utama';

                    $stmtUpdNarasi->execute([trim($fNarasi), $fFolderVal, $fIsLimVal, $fPLimVal, $fCanDlVal, $fId, $id]);

                    if (!empty($_POST['existing_file_name'][$fId])) {
                        $newName = trim($_POST['existing_file_name'][$fId]);
                        $stmtOldF = $this->db->prepare("SELECT file_name, file_extension FROM ppepp_document_files WHERE id = ? AND document_id = ?");
                        $stmtOldF->execute([$fId, $id]);
                        $oldFRow = $stmtOldF->fetch();
                        if ($oldFRow) {
                            $oldExt = strtolower($oldFRow['file_extension'] ?: pathinfo($oldFRow['file_name'], PATHINFO_EXTENSION));
                            if (!empty($oldExt) && strtolower(pathinfo($newName, PATHINFO_EXTENSION)) !== $oldExt) {
                                $newName .= '.' . $oldExt;
                            }
                            $stmtUpdName = $this->db->prepare("UPDATE ppepp_document_files SET file_name = ? WHERE id = ? AND document_id = ?");
                            $stmtUpdName->execute([$newName, $fId, $id]);
                        }
                    }

                    $fButirArray = !empty($exButirs[$fId]) && is_array($exButirs[$fId])
                        ? array_values(array_filter(array_map('intval', $exButirs[$fId])))
                        : [];
                    $fSubArray = !empty($exSubs[$fId]) && is_array($exSubs[$fId])
                        ? array_values(array_filter(array_map('intval', $exSubs[$fId])))
                        : (!empty($fButirArray) ? [] : ($subBidangId ? [(int)$subBidangId] : []));
                    sync_file_standards_dual($this->db, $fId, $fSubArray, $fButirArray);
                }
            }

            // Upload berkas baru jika ada
            if (!empty($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
                $stmtNewFile = $this->db->prepare("
                    INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $newNarasis = !empty($_POST['new_file_narasi']) && is_array($_POST['new_file_narasi']) ? array_values($_POST['new_file_narasi']) : [];
                $newIsLim = $_POST['new_file_is_limited'] ?? [];
                $newPLim = $_POST['new_file_page_limit'] ?? [];
                $newCanDl = $_POST['new_file_can_download'] ?? [];
                $newSubs = $_POST['new_file_sub_bidang'] ?? [];
                $newButirs = $_POST['new_file_butir'] ?? [];
                $newFolders = !empty($_POST['new_file_folder']) && is_array($_POST['new_file_folder']) ? array_values($_POST['new_file_folder']) : [];
                $newCats = !empty($_POST['new_file_category']) && is_array($_POST['new_file_category']) ? array_values($_POST['new_file_category']) : [];
                $nextSort = 1;

                foreach ($_FILES['files']['name'] as $idx => $origName) {
                    if (!empty($origName) && $_FILES['files']['error'][$idx] === UPLOAD_ERR_OK) {
                        $tmpName = $_FILES['files']['tmp_name'][$idx];
                        $uploadCheck = validate_uploaded_file_candidate($origName, $tmpName);
                        if (!$uploadCheck['allowed']) {
                            Auth::setFlash('danger', $uploadCheck['reason']);
                            redirect('fakultas/dokumen/edit/' . $id);
                            return;
                        }
                        $ext = $uploadCheck['ext'];
                        if (true) {
                            $fNarasi = trim($newNarasis[$idx] ?? ($_POST['file_narasi'][$idx] ?? ''));
                            if (empty($fNarasi)) {
                                $fNarasi = pathinfo($origName, PATHINFO_FILENAME);
                            }
                            $fIsLimVal = isset($newIsLim[$idx]) ? (!empty($newIsLim[$idx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                            $fPLimVal = isset($newPLim[$idx]) ? max(1, (int)$newPLim[$idx]) : ($isPageLimited ? $publicPageLimit : 1);
                            $fCanDlVal = isset($newCanDl[$idx]) ? (!empty($newCanDl[$idx]) ? 1 : 0) : $canDownloadPublic;
                            $fButirArray = !empty($newButirs[$idx]) && is_array($newButirs[$idx])
                                ? array_values(array_filter(array_map('intval', $newButirs[$idx])))
                                : [];
                            $fSubArray = !empty($newSubs[$idx]) && is_array($newSubs[$idx])
                                ? array_values(array_filter(array_map('intval', $newSubs[$idx])))
                                : (!empty($fButirArray) ? [] : ($subBidangId ? [(int)$subBidangId] : []));
                            $fSubsJson = json_encode($fSubArray);
                            $fFolder = trim($newFolders[$idx] ?? 'Utama') ?: 'Utama';
                            $fCat = !empty($newCats[$idx]) ? $newCats[$idx] : (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) ? 'photo' : (in_array($ext, ['mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a']) ? 'video' : 'file'));

                            $tmpName = $_FILES['files']['tmp_name'][$idx];
                            $size = $_FILES['files']['size'][$idx];
                            $fileName = 'FAK_' . $this->fakultasId . '_' . time() . '_' . uniqid() . '.' . $ext;
                            $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                            if (move_uploaded_file($tmpName, $targetFile)) {
                                $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                if ($opt['is_image']) {
                                    $fCat = 'photo';
                                }
                                $customName = trim($_POST['new_file_custom_name'][$idx] ?? '');
                                if (empty($customName)) $customName = $opt['orig_name'];
                                $fileExtLower = strtolower(pathinfo($opt['orig_name'], PATHINFO_EXTENSION));
                                if (!empty($fileExtLower) && strtolower(pathinfo($customName, PATHINFO_EXTENSION)) !== $fileExtLower) {
                                    $customName .= '.' . $fileExtLower;
                                }
                                $stmtNewFile->execute([
                                    $id, $customName, $opt['file_path'],
                                    $opt['file_size'], $opt['file_extension'],
                                    $fFolder, $fCat,
                                    $fNarasi, $fSubsJson, $nextSort++,
                                    $fIsLimVal, $fPLimVal, $fCanDlVal
                                ]);
                                $newFid = (int)$this->db->lastInsertId();
                                sync_file_standards_dual($this->db, $newFid, $fSubArray, $fButirArray);
                            }
                        }
                    }
                }
            }

            // Dukungan upload berkas baru via Base64 untuk Single Edit (mengatasi blokir 403 OpenResty WAF)
            if (!empty($_POST['new_files_base64']) && is_array($_POST['new_files_base64'])) {
                $stmtNewFile = $this->db->prepare("
                    INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $newNarasis = !empty($_POST['new_file_narasi']) && is_array($_POST['new_file_narasi']) ? array_values($_POST['new_file_narasi']) : [];
                $newIsLim = $_POST['new_file_is_limited'] ?? [];
                $newPLim = $_POST['new_file_page_limit'] ?? [];
                $newCanDl = $_POST['new_file_can_download'] ?? [];
                $newSubs = $_POST['new_file_sub_bidang'] ?? [];
                $newButirs = $_POST['new_file_butir'] ?? [];
                $newFolders = !empty($_POST['new_file_folder']) && is_array($_POST['new_file_folder']) ? array_values($_POST['new_file_folder']) : [];
                $newCats = !empty($_POST['new_file_category']) && is_array($_POST['new_file_category']) ? array_values($_POST['new_file_category']) : [];
                $nextSort = 1;

                foreach ($_POST['new_files_base64'] as $idx => $b64Item) {
                    $origName = trim($b64Item['name'] ?? '');
                    $rawB64 = $b64Item['data'] ?? '';
                    if (empty($origName) || empty($rawB64)) continue;
                    $preCheck = validate_uploaded_file_candidate($origName);
                    if (!$preCheck['allowed']) {
                        Auth::setFlash('danger', $preCheck['reason']);
                        redirect('fakultas/dokumen/edit/' . $id);
                        return;
                    }
                    $ext = $preCheck['ext'];
                    if (true) {
                        $fNarasi = trim($newNarasis[$idx] ?? ($_POST['file_narasi'][$idx] ?? ''));
                        if (empty($fNarasi)) {
                            $fNarasi = pathinfo($origName, PATHINFO_FILENAME);
                        }
                        $fIsLimVal = isset($newIsLim[$idx]) ? (!empty($newIsLim[$idx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                        $fPLimVal = isset($newPLim[$idx]) ? max(1, (int)$newPLim[$idx]) : ($isPageLimited ? $publicPageLimit : 1);
                        $fCanDlVal = isset($newCanDl[$idx]) ? (!empty($newCanDl[$idx]) ? 1 : 0) : $canDownloadPublic;
                        $fButirArray = !empty($newButirs[$idx]) && is_array($newButirs[$idx])
                            ? array_values(array_filter(array_map('intval', $newButirs[$idx])))
                            : [];
                        $fSubArray = !empty($newSubs[$idx]) && is_array($newSubs[$idx])
                            ? array_values(array_filter(array_map('intval', $newSubs[$idx])))
                            : (!empty($fButirArray) ? [] : ($subBidangId ? [(int)$subBidangId] : []));
                        $fSubsJson = json_encode($fSubArray);
                        $fFolder = trim($b64Item['folder_name'] ?? ($newFolders[$idx] ?? 'Utama')) ?: 'Utama';
                        $fCat = !empty($b64Item['file_category']) ? $b64Item['file_category'] : (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) ? 'photo' : (in_array($ext, ['mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a']) ? 'video' : 'file'));

                        if (preg_match('/^data:.*?;base64,/', $rawB64, $m)) {
                            $rawB64 = substr($rawB64, strlen($m[0]));
                        }
                        $bin = base64_decode($rawB64);
                        if ($bin !== false) {
                            $binCheck = validate_uploaded_file_candidate($origName, '', $bin);
                            if (!$binCheck['allowed']) {
                                Auth::setFlash('danger', $binCheck['reason']);
                                redirect('fakultas/dokumen/edit/' . $id);
                                return;
                            }
                            $size = strlen($bin);
                            $fileName = 'FAK_' . $this->fakultasId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                            $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                            if (file_put_contents($targetFile, $bin) !== false) {
                                $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                if ($opt['is_image']) {
                                    $fCat = 'photo';
                                }
                                $customName = trim($_POST['new_file_custom_name'][$idx] ?? '');
                                if (empty($customName)) $customName = $opt['orig_name'];
                                $fileExtLower = strtolower(pathinfo($opt['orig_name'], PATHINFO_EXTENSION));
                                if (!empty($fileExtLower) && strtolower(pathinfo($customName, PATHINFO_EXTENSION)) !== $fileExtLower) {
                                    $customName .= '.' . $fileExtLower;
                                }
                                $stmtNewFile->execute([
                                    $id, $customName, $opt['file_path'],
                                    $opt['file_size'], $opt['file_extension'],
                                    $fFolder, $fCat,
                                    $fNarasi, $fSubsJson, $nextSort++,
                                    $fIsLimVal, $fPLimVal, $fCanDlVal
                                ]);
                                $newFid = (int)$this->db->lastInsertId();
                                sync_file_standards_dual($this->db, $newFid, $fSubArray, $fButirArray);
                            }
                        }
                    }
                }
            }

            // Dapatkan file utama terbaru
            $stmtPrimary = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
            $stmtPrimary->execute([$id]);
            $primaryFile = $stmtPrimary->fetch();

            if ($primaryFile) {
                $filePath = $primaryFile['file_path'];
                $fileSize = $primaryFile['file_size'];
                $fileExt = $primaryFile['file_extension'];
                if (empty($deskripsi) && !empty($primaryFile['narasi'])) {
                    $deskripsi = $primaryFile['narasi'];
                }
            } else {
                if (!$deletedLegacy && !empty($existing['file_path'])) {
                    $filePath = $existing['file_path'];
                    $fileSize = $existing['file_size'];
                    $fileExt = $existing['file_extension'];
                    if (empty($deskripsi) && !empty($existing['deskripsi'])) {
                        $deskripsi = $existing['deskripsi'];
                    }
                } else {
                    $filePath = null;
                    $fileSize = null;
                    $fileExt = null;
                }
            }

            if (empty($deskripsi)) {
                if (!empty($rawLinks[0]['narasi'])) {
                    $deskripsi = $rawLinks[0]['narasi'];
                } elseif (!empty($_POST['new_file_narasi'][0])) {
                    $deskripsi = trim($_POST['new_file_narasi'][0]);
                }
            }

            $hasFiles = !empty($filePath);
            $hasLinks = !empty($rawLinks);

            if ($hasFiles && $hasLinks) {
                $jenisUpload = 'kombinasi';
            } elseif ($hasFiles) {
                $jenisUpload = 'file';
                $externalLink = null;
            } elseif ($hasLinks) {
                $jenisUpload = 'link';
                $filePath = null;
                $fileSize = null;
                $fileExt = null;
            } else {
                $jenisUpload = trim($_POST['jenis_upload'] ?? 'file');
            }

            if (!$isDraft) {
                if (!$hasFiles && !$hasLinks) {
                    Auth::setFlash('danger', 'Dokumen aktif wajib memiliki minimal 1 berkas fisik yang diunggah atau tautan Google Drive.');
                    redirect('fakultas/dokumen/edit/' . $id);
                    return;
                }
            }

            // Status review handling
            $newStatusReview = $existing['status_review'] ?? 'menunggu_review_gpm';
            $newTahapReview  = $existing['tahap_review'] ?? 'gpm';
            if ($isDraft) {
                $newStatusReview = 'draft';
                $newTahapReview  = 'draft';
            } else {
                if (in_array($newStatusReview, ['revisi_gpm', 'revisi_lpm', 'perlu_perbaikan', 'sudah_diperbaiki'])) {
                    $newStatusReview = 'sudah_diperbaiki';
                    $newTahapReview  = 'gpm';
                } elseif (in_array($newStatusReview, ['draft', 'belum_direview'])) {
                    $newStatusReview = 'menunggu_review_gpm';
                    $newTahapReview  = 'gpm';
                }
            }

            $catatanPerbaikanUnit = trim($_POST['catatan_perbaikan_unit'] ?? '');
            $finalCatatanPerbaikan = $catatanPerbaikanUnit !== '' ? $catatanPerbaikanUnit : ($existing['catatan_perbaikan_unit'] ?? null);

            $stmtUpdate = $this->db->prepare("
                UPDATE ppepp_documents SET 
                    nama_dokumen = ?, nomor_dokumen = ?, bidang_id = ?, sub_bidang_id = ?,
                    siklus = ?, tahun_akademik = ?, tanggal_dokumen = ?, tanggal_berlaku_mulai = ?, tanggal_berlaku_selesai = ?,
                    jenis_upload = ?, file_path = ?, file_size = ?, file_extension = ?, external_link = ?,
                    public_page_limit = ?, can_download_public = ?, status_review = ?, tahap_review = ?, deskripsi = ?, catatan_perbaikan_unit = ?, updated_at = NOW()
                WHERE id = ? AND fakultas_id = ? AND level = 'fakultas'
            ");
            $stmtUpdate->execute([
                $namaDokumen, $nomorDokumen, $bidangId, $subBidangId,
                $siklus, $tahunAkademik, $tanggalDokumen, $startDate, $endDate,
                $jenisUpload, $filePath, $fileSize, $fileExt, $externalLink,
                $publicPageLimit, $canDownloadPublic, $newStatusReview, $newTahapReview, $deskripsi, $finalCatatanPerbaikan,
                $id, $this->fakultasId
            ]);

            // Sinkronisasi seluruh sub bidang & butir standar ke dokumen induk
            sync_document_standards_dual($this->db, (int)$id, $allDocSubIds, $allDocButirIds);

            // Jika statusnya adalah perbaikan atas revisi yang diminta, catat ke riwayat revisi dan reviews
            if ($newStatusReview === 'sudah_diperbaiki') {
                $curUser = Auth::user();
                $uploaderName = ($curUser['name'] ?? 'Admin Fakultas') . ' (Dekanat ' . ($this->fakultas['nama_fakultas'] ?? 'Fakultas') . ')';
                $stmtRevUp = $this->db->prepare("
                    UPDATE ppepp_document_revisions 
                    SET uploader_id = ?, uploader_name = ?, uploader_role = ?, status_review = 'sudah_diperbaiki', catatan_perbaikan = ?, revised_at = NOW() 
                    WHERE document_id = ? AND revised_at IS NULL 
                    ORDER BY id DESC LIMIT 1
                ");
                $stmtRevUp->execute([
                    Auth::id(),
                    $uploaderName,
                    Auth::role(),
                    $finalCatatanPerbaikan,
                    $id
                ]);

                // Catat log pengajuan ulang revisi ke ppepp_document_reviews agar tercatat di Riwayat Review
                $logCatatan = !empty($finalCatatanPerbaikan)
                    ? 'Tindak Lanjut Revisi Unit: ' . $finalCatatanPerbaikan
                    : 'Dokumen hasil revisi telah diunggah oleh Dekanat Fakultas dan diajukan kembali ke GPM untuk di-review.';

                $stmtRevLog = $this->db->prepare("
                    INSERT INTO ppepp_document_reviews 
                    (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
                    VALUES (?, ?, 'admin_fakultas', ?, 'resubmission', ?, 'sudah_diperbaiki', ?, NOW())
                ");
                $stmtRevLog->execute([
                    $id,
                    Auth::id(),
                    $uploaderName,
                    $existing['status_review'] ?? 'perlu_perbaikan',
                    $logCatatan
                ]);
            }

            AuditLogger::log(
                aksi: 'UPDATE',
                modul: 'Dokumen PPEPP Fakultas',
                targetId: (string)$id,
                targetName: $namaDokumen,
                oldValues: ['nama' => $existing['nama_dokumen'], 'siklus' => $existing['siklus']],
                newValues: ['nama' => $namaDokumen, 'siklus' => $siklus, 'status_review' => $newStatusReview, 'tahap_review' => $newTahapReview]
            );

            if ($isDraft) {
                Auth::setFlash('success', "Perubahan draf dokumen fakultas '{$namaDokumen}' berhasil disimpan.");
                redirect('fakultas/draft');
                return;
            }

            $msg = in_array($existing['status_review'], ['revisi_gpm', 'revisi_lpm', 'perlu_perbaikan'])
                ? "Dokumen '{$namaDokumen}' berhasil diperbaiki dan statusnya kini 'Sudah Diperbaiki' untuk ditinjau kembali oleh Gugus Penjaminan Mutu (GPM) Fakultas sebelum diteruskan ke LPM."
                : (($existing['status_review'] === 'draft')
                    ? "Dokumen '{$namaDokumen}' berhasil diajukan ke GPM Fakultas untuk direview."
                    : "Dokumen mutu fakultas berhasil diperbarui.");

            Auth::setFlash('success', $msg);
            redirect('fakultas/dokumen');
        }
    }

    /**
     * Soft Delete Dokumen ke Arsip
     */
    public function softDeleteDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND fakultas_id = ? AND level = 'fakultas'");
        $stmt->execute([(int)$id, $this->fakultasId]);
        $doc = $stmt->fetch();

        if ($doc) {
            $this->db->prepare("UPDATE ppepp_documents SET deleted_at = NOW() WHERE id = ?")->execute([(int)$id]);
            AuditLogger::log(
                aksi: 'DELETE',
                modul: 'Dokumen PPEPP Fakultas',
                targetId: (string)$id,
                targetName: $doc['nama_dokumen']
            );
            Auth::setFlash('info', "Dokumen '{$doc['nama_dokumen']}' telah dipindahkan ke Arsip Riwayat Hapus.");
        }
        redirect('fakultas/dokumen');
    }

    /**
     * Restore Dokumen dari Arsip
     */
    public function restoreDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NOT NULL");
        $stmt->execute([(int)$id, $this->fakultasId]);
        $doc = $stmt->fetch();

        if ($doc) {
            $this->db->prepare("UPDATE ppepp_documents SET deleted_at = NULL WHERE id = ?")->execute([(int)$id]);
            AuditLogger::log(
                aksi: 'RESTORE',
                modul: 'Dokumen PPEPP Fakultas',
                targetId: (string)$id,
                targetName: $doc['nama_dokumen']
            );
            Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' berhasil dipulihkan.");
        }
        redirect('fakultas/dokumen/arsip');
    }

    /**
     * Hapus Dokumen Secara Permanen dari Arsip (Hard Delete)
     */
    public function forceDeleteDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NOT NULL");
        $stmt->execute([(int)$id, $this->fakultasId]);
        $doc = $stmt->fetch();

        if ($doc) {
            // 1. Ambil seluruh file lampiran di ppepp_document_files
            $stmtFiles = $this->db->prepare("SELECT file_path FROM ppepp_document_files WHERE document_id = ?");
            $stmtFiles->execute([(int)$id]);
            $files = $stmtFiles->fetchAll();

            foreach ($files as $f) {
                if (!empty($f['file_path'])) {
                    $realPath = ROOT_PATH . '/' . ltrim($f['file_path'], '/\\');
                    if (file_exists($realPath) && is_file($realPath)) {
                        @unlink($realPath);
                    }
                }
            }

            // 2. Berkas lama jika ada
            if (!empty($doc['file_path'])) {
                $legacyPath = ROOT_PATH . '/' . ltrim($doc['file_path'], '/\\');
                if (file_exists($legacyPath) && is_file($legacyPath)) {
                    @unlink($legacyPath);
                }
            }

            // 3. Hapus record file
            $this->db->prepare("DELETE FROM ppepp_document_files WHERE document_id = ?")->execute([(int)$id]);

            // 4. Hapus data dokumen utama
            $this->db->prepare("DELETE FROM ppepp_documents WHERE id = ?")->execute([(int)$id]);

            // 5. Catat audit trail
            AuditLogger::log(
                aksi: 'DELETE',
                modul: 'Dokumen PPEPP Fakultas (Permanen)',
                targetId: (string)$id,
                targetName: $doc['nama_dokumen'],
                oldValues: $doc
            );

            Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' dan seluruh berkas lampirannya telah berhasil dihapus secara permanen.");
        } else {
            Auth::setFlash('danger', "Dokumen tidak ditemukan dalam arsip atau Anda tidak memiliki akses.");
        }

        redirect('fakultas/dokumen/arsip');
    }

    /**
     * Arsip / Riwayat Terhapus
     */
    public function arsip(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.deleted_at IS NOT NULL 
            ORDER BY d.deleted_at DESC
        ");
        $stmt->execute([$this->fakultasId]);
        $archivedDocs = $stmt->fetchAll();
        $this->attachFilesToDocs($archivedDocs);

        $this->render('admin_fakultas/arsip', [
            'pageTitle' => 'Arsip Dokumen Terhapus ' . $this->fakultas['nama_fakultas'],
            'fakultas' => $this->fakultas,
            'archivedDocs' => $archivedDocs
        ]);
    }

    /**
     * Pengaturan Profil Dekanat
     */
    public function dekanat(): void {
        $stmt = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmt->execute([$this->fakultasId]);
        $this->fakultas = $stmt->fetch() ?: $this->fakultas;

        $this->render('admin_fakultas/dekanat', [
            'pageTitle' => 'Pengaturan Profil Dekanat ' . $this->fakultas['nama_fakultas'],
            'fakultas' => $this->fakultas
        ]);
    }

    /**
     * Simpan Perubahan Profil Dekanat
     */
    public function saveDekanat(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('fakultas/dekanat');
            return;
        }

        $namaDekan = trim($_POST['nama_dekan'] ?? '');
        $nidnDekan = trim($_POST['nidn_dekan'] ?? '');
        $namaWadek = trim($_POST['nama_wadek'] ?? '');
        $nidnWadek = trim($_POST['nidn_wadek'] ?? '');

        if (empty($namaDekan)) {
            Auth::setFlash('danger', 'Nama lengkap Dekan wajib diisi.');
            redirect('fakultas/dekanat');
            return;
        }

        $stmt = $this->db->prepare("
            UPDATE fakultas SET 
                nama_dekan = ?, nidn_dekan = ?,
                nama_wadek = ?, nidn_wadek = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$namaDekan, $nidnDekan, $namaWadek, $nidnWadek, $this->fakultasId]);

        AuditLogger::log(
            aksi: 'UPDATE',
            modul: 'Profil Dekanat',
            targetId: (string)$this->fakultasId,
            targetName: $this->fakultas['nama_fakultas'],
            newValues: ['dekan' => $namaDekan, 'wadek' => $namaWadek]
        );

        Auth::setFlash('success', 'Profil Dekanat berhasil diperbarui.');
        redirect('fakultas/dekanat');
    }

    /**
     * Helper: Attach files to documents array
     */
    private function attachFilesToDocs(array &$documents): void {
        if (empty($documents)) return;
        $docIds = array_column($documents, 'id');
        if (empty($docIds)) return;

        $inClause = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id IN ({$inClause}) ORDER BY id ASC");
        $stmt->execute($docIds);
        $allFiles = $stmt->fetchAll();

        $groupedFiles = [];
        foreach ($allFiles as $f) {
            $groupedFiles[$f['document_id']][] = $f;
        }

        foreach ($documents as &$d) {
            $d['files'] = $groupedFiles[$d['id']] ?? [];
            if (empty($d['files']) && !empty($d['file_path'])) {
                $d['files'][] = build_legacy_file_entry($d);
            }
        }
        unset($d);
    }

    /**
     * Permohonan Izin Buka Akses Upload Dokumen ke LPM (Fakultas)
     */
    public function requestUploadAccess(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $tahunAkademik = normalize_tahun_akademik($input['tahun_akademik'] ?? '');
            $alasan = trim($input['alasan'] ?? '');

            if (empty($tahunAkademik)) {
                echo json_encode(['success' => false, 'message' => 'Tahun akademik yang diajukan wajib ditentukan.']);
                exit;
            }
            if (empty($alasan)) {
                echo json_encode(['success' => false, 'message' => 'Alasan permohonan izin buka akses wajib diisi.']);
                exit;
            }

            // Cek apakah permohonan pending sudah ada
            $stmtPending = $this->db->prepare("
                SELECT id FROM upload_access_requests 
                WHERE level = 'fakultas' AND fakultas_id = ? AND tahun_akademik = ? AND status = 'pending'
            ");
            $stmtPending->execute([$this->fakultasId, $tahunAkademik]);
            if ($stmtPending->fetch()) {
                echo json_encode(['success' => true, 'message' => "Permohonan izin buka akses untuk Tahun Akademik {$tahunAkademik} sudah ada dalam antrean dan sedang menunggu tinjauan LPM."]);
                exit;
            }

            $stmt = $this->db->prepare("
                INSERT INTO upload_access_requests 
                (user_id, level, prodi_id, fakultas_id, tahun_akademik, alasan, status, created_at)
                VALUES (?, 'fakultas', NULL, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                Auth::id(),
                $this->fakultasId,
                $tahunAkademik,
                $alasan
            ]);

            // Kirim notifikasi email ke TU LPM
            if (class_exists('MailHelper')) {
                $pemohonName = method_exists('Auth', 'name') ? Auth::name() : ($_SESSION['user_name'] ?? (Auth::user()['name'] ?? 'Dekan / Pimpinan Fakultas'));
                $pemohonRole = method_exists('Auth', 'roleName') ? Auth::roleName() : ($_SESSION['user_role'] ?? 'Fakultas');
                MailHelper::sendUploadAccessRequestNotification([
                    'pemohon_name'   => $pemohonName,
                    'pemohon_role'   => $pemohonRole,
                    'pemohon_email'  => Auth::user()['email'] ?? '',
                    'unit_name'      => $this->fakultas['nama_fakultas'] ?? 'Fakultas',
                    'tahun_akademik' => $tahunAkademik,
                    'alasan'         => $alasan,
                    'level'          => 'fakultas',
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
            }

            echo json_encode([
                'success' => true, 
                'message' => "Permohonan izin buka akses untuk Tahun Akademik {$tahunAkademik} berhasil diajukan melalui sistem dan notifikasi telah dikirimkan ke email TU LPM (tu.lpm@unika.ac.id)."
            ]);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal mengajukan permohonan: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Tampilan Rapor Kinerja Mutu SPMI Dekanat (Diteruskan Resmi oleh GPM)
     */
    public function raporKinerja(): void {
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? 'Semua');
        $academicYears = UnitPerformanceCalculator::getAcademicYears($this->db);

        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'fakultas', $this->fakultasId, $tahunAkademik);

        $this->render('admin_fakultas/rapor_kinerja', [
            'pageTitle'     => 'Rapor Kinerja Mutu SPMI - Dekanat ' . $this->fakultas['nama_fakultas'],
            'fakultas'      => $this->fakultas,
            'academicYears' => $academicYears,
            'tahunAkademik' => $tahunAkademik,
            'perf'          => $perf
        ]);
    }

    /**
     * Cetak / Unduh Softfile PDF Rapor Kinerja Mutu Dekanat
     */
    public function cetakRaporKinerja(): void {
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? 'Semua');
        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'fakultas', $this->fakultasId, $tahunAkademik);

        $this->render('shared/rapor_kinerja_cetak', [
            'pageTitle' => 'Rapor Kinerja Mutu SPMI - ' . $perf['unit_name'],
            'perf'      => $perf,
            'isPrint'   => true
        ]);
    }
}
