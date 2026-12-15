<?php
/**
 * Admin Program Studi Controller
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/AuditLogger.php';
require_once __DIR__ . '/../core/UnitPerformanceCalculator.php';

class AdminProdiController extends Controller {

    private int $prodiId;
    private array $prodi;

    public function __construct() {
        parent::__construct();
        Auth::requireRole(['kaprodi', 'sekprodi']);

        $this->prodiId = (int)(Auth::prodiId() ?? 0);
        if (!$this->prodiId) {
            Auth::setFlash('danger', 'Akun Anda belum dipetakan ke Program Studi mana pun. Hubungi Admin LPM.');
            redirect('logout');
        }

        $stmt = $this->db->prepare("
            SELECT p.*, f.nama_fakultas, f.kode_fakultas 
            FROM prodis p 
            JOIN fakultas f ON p.fakultas_id = f.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$this->prodiId]);
        $this->prodi = $stmt->fetch() ?: [];

        if (empty($this->prodi)) {
            Auth::setFlash('danger', 'Data Program Studi tidak valid.');
            redirect('logout');
        }
    }

    /**
     * Dashboard Admin Prodi
     */
    public function dashboard(): void {
        // Statistics for current prodi
        $cycleStats = [
            'penetapan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND siklus='penetapan' AND deleted_at IS NULL")->fetchColumn(),
            'pelaksanaan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND siklus='pelaksanaan' AND deleted_at IS NULL")->fetchColumn(),
            'evaluasi' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND siklus='evaluasi' AND deleted_at IS NULL")->fetchColumn(),
            'pengendalian' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND siklus='pengendalian' AND deleted_at IS NULL")->fetchColumn(),
            'peningkatan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND siklus='peningkatan' AND deleted_at IS NULL")->fetchColumn(),
            'total' => 0,
            'arsip' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id={$this->prodiId} AND deleted_at IS NOT NULL")->fetchColumn()
        ];
        $cycleStats['total'] = $cycleStats['penetapan'] + $cycleStats['pelaksanaan'] + $cycleStats['evaluasi'] + $cycleStats['pengendalian'] + $cycleStats['peningkatan'];

        // Documents in review/revision cycle with GPM (revisi_gpm, perlu_perbaikan & sudah_diperbaiki)
        // Masking privasi: revisi_lpm tetap tersembunyi dari Prodi sampai diteruskan resmi oleh GPM
        $stmtRevisi = $this->db->prepare("
            SELECT d.*, b.nama_bidang, u.name as reviewer_name 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN users u ON d.reviewed_by = u.id
            WHERE d.prodi_id = ? AND d.status_review IN ('revisi_gpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL 
            ORDER BY 
                GREATEST(
                    COALESCE(d.lpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.updated_at, '1970-01-01 00:00:00')
                ) DESC, d.id DESC
        ");
        $stmtRevisi->execute([$this->prodiId]);
        $revisiDocs = $stmtRevisi->fetchAll();

        // Dokumen yang diunggah HARI INI untuk prodi ini
        $stmtRecent = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            WHERE d.prodi_id = ? AND d.deleted_at IS NULL AND DATE(d.created_at) = CURDATE()
            ORDER BY d.created_at DESC
        ");
        $stmtRecent->execute([$this->prodiId]);
        $recentDocs = $stmtRecent->fetchAll();
        $this->attachFilesToDocs($recentDocs);

        // Cek apakah ada Rapor Kinerja Mutu yang telah diteruskan oleh GPM
        $stmtRapor = $this->db->prepare("
            SELECT * FROM unit_kinerja_evaluations 
            WHERE target_type = 'prodi' AND prodi_id = ? AND is_forwarded = 1 
            ORDER BY forwarded_at DESC LIMIT 1
        ");
        $stmtRapor->execute([$this->prodiId]);
        $latestRapor = $stmtRapor->fetch() ?: null;

        $this->render('admin_prodi/dashboard', [
            'pageTitle'   => 'Dashboard ' . $this->prodi['nama_prodi'],
            'prodi'       => $this->prodi,
            'cycleStats'  => $cycleStats,
            'recentDocs'  => $recentDocs,
            'revisiDocs'  => $revisiDocs,
            'latestRapor' => $latestRapor
        ]);
    }

    /**
     * Helper: Attach files and sub-bidang to documents array
     */
    private function attachFilesToDocs(array &$documents): void {
        if (empty($documents)) return;
        $docIds = array_column($documents, 'id');
        if (empty($docIds)) return;

        $placeholders = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id IN ($placeholders) ORDER BY sort_order ASC, id ASC");
        $stmt->execute($docIds);
        $files = $stmt->fetchAll();

        $filesByDoc = [];
        foreach ($files as $f) {
            $filesByDoc[$f['document_id']][] = $f;
        }

        foreach ($documents as &$d) {
            $d['files'] = $filesByDoc[$d['id']] ?? [];
            if (empty($d['files']) && !empty($d['file_path'])) {
                $d['files'][] = build_legacy_file_entry($d);
            }
            $d['files_count'] = count($d['files']);
        }
    }

    /**
     * Daftar Dokumen PPEPP Prodi (Active & Non-Draft)
     */
    public function documents(): void {
        $bidangList = $this->getScopedBidangList();

        // Parameter filter & paginasi
        $siklusFilter    = strtolower(trim($_GET['siklus'] ?? ''));
        $bidangFilter    = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : 0;
        $subBidangFilter = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirFilter     = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $tahunFilter     = trim($_GET['tahun_akademik'] ?? '');
        $statusFilter  = trim($_GET['status_review'] ?? '');
        $search        = trim($_GET['search'] ?? $_GET['q'] ?? '');
        $perPage       = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Hitung count banner cepat (Masking: revisi_lpm masih ditelaah di GPM, belum masuk daftar revisi Prodi)
        $perluCount = (int)$this->db->query("
            SELECT COUNT(*) 
            FROM ppepp_documents 
            WHERE prodi_id = {$this->prodiId} 
              AND status_review IN ('revisi_gpm', 'perlu_perbaikan') 
              AND deleted_at IS NULL
        ")->fetchColumn();

        $sudahCount = (int)$this->db->query("
            SELECT COUNT(*) 
            FROM ppepp_documents 
            WHERE prodi_id = {$this->prodiId} 
              AND status_review IN ('sudah_diperbaiki', 'menunggu_review_lpm', 'menunggu_review_gpm', 'revisi_lpm') 
              AND deleted_at IS NULL
        ")->fetchColumn();

        $draftCount = (int)$this->db->query("
            SELECT COUNT(*) 
            FROM ppepp_documents 
            WHERE prodi_id = {$this->prodiId} 
              AND status_review = 'draft' 
              AND deleted_at IS NULL
        ")->fetchColumn();

        // Query filter dinamis dasar (tanpa filter siklus untuk tab counter real-time)
        $baseWhere = ["d.prodi_id = ?", "d.deleted_at IS NULL", "d.status_review != 'draft'"];
        $baseParams = [$this->prodiId];

        if (!empty($bidangFilter) || $subBidangFilter > 0 || $butirFilter > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidangFilter, $subBidangFilter, $butirFilter);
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
            $baseWhere[] = "(d.nama_dokumen LIKE ? OR d.nomor_dokumen LIKE ? OR u.name LIKE ?)";
            $sParam = '%' . $search . '%';
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
        }

        $baseWhereClause = implode(" AND ", $baseWhere);
        $cycleCounts = $this->getSiklusCountsByWhere(
            "FROM ppepp_documents d LEFT JOIN users u ON d.user_id = u.id",
            $baseWhereClause,
            $baseParams
        );
        $totalAllCycles = array_sum($cycleCounts);
        $ppeppCounts = array_merge(['all' => $totalAllCycles], $cycleCounts);

        $where = $baseWhere;
        $params = $baseParams;
        if (!empty($siklusFilter) && in_array($siklusFilter, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = ?";
            $params[] = $siklusFilter;
        }

        $whereClause = implode(" AND ", $where);

        // Count total
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*)
            FROM ppepp_documents d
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
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as uploader_name,
                   rev.name as reviewer_name, rev.role as reviewer_role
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
        ");
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $no = $startNum;
            require ROOT_PATH . '/views/admin_prodi/documents_rows.php';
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
                'cycle_counts'     => $cycleCounts,
                'total_all_cycles' => $totalAllCycles
            ]);
            exit;
        }

        $this->render('admin_prodi/documents', [
            'pageTitle'           => 'Dokumen PPEPP ' . $this->prodi['nama_prodi'],
            'prodi'               => $this->prodi,
            'bidangList'          => $bidangList,
            'documents'           => $documents,
            'ppeppCounts'         => $ppeppCounts,
            'perluCount'          => $perluCount,
            'sudahCount'          => $sudahCount,
            'draftCount'          => $draftCount,
            'page'                => $page,
            'perPage'             => $perPage,
            'totalFiltered'       => $totalFiltered,
            'totalPages'          => $totalPages,
            'startNum'            => $startNum,
            'endNum'              => $endNum,
            'currentSiklus'       => $siklusFilter,
            'currentBidang'       => $bidangFilter,
            'currentTahun'        => $tahunFilter,
            'currentStatus'       => $statusFilter,
            'currentSearch'       => $search
        ]);
    }

    /**
     * Halaman Khusus Perbaikan Dokumen Mutu (Inbox Revisi dari LPM)
     */
    public function perbaikan(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as uploader_name,
                   rev.name as reviewer_name, rev.role as reviewer_role
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users rev ON d.reviewed_by = rev.id
            WHERE d.prodi_id = ? AND d.status_review IN ('revisi_gpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL
            ORDER BY 
                GREATEST(
                    COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.updated_at, '1970-01-01 00:00:00')
                ) DESC, d.id DESC
        ");
        $stmt->execute([$this->prodiId]);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);

        // Masking privasi alur berjenjang:
        // Seluruh catatan evaluasi dan identitas reviewer untuk Program Studi diposisikan murni atas nama GPM Fakultas
        foreach ($documents as &$d) {
            $d['reviewer_name'] = 'Gugus Penjaminan Mutu (GPM) Fakultas';
            $d['reviewer_role'] = 'gpm';
            if (!empty($d['gpm_catatan'])) {
                $d['catatan_review'] = $d['gpm_catatan'];
            }
        }
        unset($d);

        $perluDocs = array_values(array_filter($documents, fn($d) => in_array($d['status_review'] ?? '', ['revisi_gpm', 'perlu_perbaikan'])));
        $sudahDocs = array_values(array_filter($documents, fn($d) => in_array($d['status_review'] ?? '', ['sudah_diperbaiki', 'menunggu_review_lpm', 'menunggu_review_gpm'])));

        $this->render('admin_prodi/perbaikan', [
            'pageTitle' => 'Perbaikan Dokumen Mutu - ' . $this->prodi['nama_prodi'],
            'prodi' => $this->prodi,
            'documents' => $documents,
            'perluDocs' => $perluDocs,
            'sudahDocs' => $sudahDocs,
            'perluCount' => count($perluDocs),
            'sudahCount' => count($sudahDocs)
        ]);
    }

    /**
     * Halaman Draf Dokumen Mutu (Belum Diajukan ke LPM)
     */
    public function draft(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as uploader_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.prodi_id = ? AND d.status_review = 'draft' AND d.deleted_at IS NULL
            ORDER BY d.updated_at DESC
        ");
        $stmt->execute([$this->prodiId]);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);

        $this->render('admin_prodi/draft', [
            'pageTitle' => 'Draf Dokumen Mutu - ' . $this->prodi['nama_prodi'],
            'prodi' => $this->prodi,
            'documents' => $documents,
            'totalDraft' => count($documents)
        ]);
    }

    /**
     * Ajukan Dokumen Draf ke LPM untuk Diverifikasi
     */
    public function ajukanDraft(string $id): void {
        $docId = (int)$id;
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND prodi_id = ? AND status_review = 'draft' AND deleted_at IS NULL");
        $stmt->execute([$docId, $this->prodiId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Draf dokumen tidak ditemukan atau sudah diajukan.');
            redirect('prodi/draft');
            return;
        }

        // Check if doc has at least 1 file or link
        $filesCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_document_files WHERE document_id = {$docId}")->fetchColumn();
        $hasLink = !empty($doc['external_link']);
        $hasLegacyFile = !empty($doc['file_path']);

        if ($filesCount === 0 && !$hasLink && !$hasLegacyFile) {
            Auth::setFlash('warning', "Dokumen '{$doc['nama_dokumen']}' belum memiliki berkas terlampir atau tautan Google Drive. Harap lengkapi berkas terlebih dahulu sebelum mengajukan ke GPM.");
            redirect("prodi/dokumen/edit/{$docId}");
            return;
        }

        $stmtUpd = $this->db->prepare("UPDATE ppepp_documents SET status_review = 'menunggu_review_gpm', tahap_review = 'gpm', updated_at = NOW() WHERE id = ?");
        $stmtUpd->execute([$docId]);

        AuditLogger::log('UPDATE', 'Dokumen PPEPP', (string)$docId, $doc['nama_dokumen'], [
            'status_review' => 'draft'
        ], [
            'status_review' => 'menunggu_review_gpm',
            'tahap_review' => 'gpm',
            'action' => 'publish_draft'
        ], $this->prodiId, $this->prodi['nama_prodi']);

        Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' berhasil diajukan ke Gugus Penjaminan Mutu (GPM) Fakultas untuk direview.");
        redirect('prodi/dokumen');
    }

    /**
     * Helper: Ambil daftar siklus PPEPP beserta dokumen per tahap untuk prodi ini
     */
    private function getExistingCyclesWithStages(): array {
        $stmtCycles = $this->db->prepare("
            SELECT c.*, b.nama_bidang, sb.nama_sub_bidang
            FROM ppepp_cycles c
            LEFT JOIN bidang_standar b ON c.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON c.sub_bidang_id = sb.id
            WHERE c.prodi_id = ? AND c.deleted_at IS NULL
            ORDER BY c.updated_at DESC, c.id DESC
        ");
        $stmtCycles->execute([$this->prodiId]);
        $cycles = $stmtCycles->fetchAll() ?: [];

        $stmtDocs = $this->db->prepare("
            SELECT d.id, d.cycle_id, d.nama_dokumen, d.nomor_dokumen, d.siklus, d.status_review, d.tahap_review, d.file_path, d.external_link, d.updated_at
            FROM ppepp_documents d
            WHERE d.prodi_id = ? AND d.cycle_id IS NOT NULL AND d.deleted_at IS NULL
            ORDER BY d.id ASC
        ");
        $stmtDocs->execute([$this->prodiId]);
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
     * Halaman Khusus: Judul yang Sudah Ada & Kelengkapan Tahapan PPEPP
     */
    public function cycles(): void {
        $existingCyclesWithStages = $this->getExistingCyclesWithStages();
        $bidangList = $this->getScopedBidangList();

        $this->render('admin_prodi/cycles', [
            'pageTitle' => 'Judul yang Sudah Ada - Tahapan Siklus PPEPP',
            'prodi' => $this->prodi,
            'existingCycles' => $existingCyclesWithStages,
            'bidangList' => $bidangList
        ]);
    }

    /**
     * Dapatkan daftar bidang standar yang relevan untuk prodi ini (universitas, fakultas prodi ini, atau khusus prodi ini)
     */
    private function getScopedBidangList(): array {
        $fakId = (int)($this->prodi['fakultas_id'] ?? 0);
        return $this->db->query("
            SELECT * FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$fakId}) OR (scope = 'prodi' AND prodi_id = {$this->prodiId}))
            ORDER BY id ASC
        ")->fetchAll();
    }

    /**
     * Dapatkan daftar sub-bidang standar yang relevan untuk prodi ini
     */
    private function getScopedSubBidangList(): array {
        $fakId = (int)($this->prodi['fakultas_id'] ?? 0);
        return $this->db->query("
            SELECT * FROM sub_bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$fakId}) OR (scope = 'prodi' AND prodi_id = {$this->prodiId}))
            ORDER BY bidang_id ASC, id ASC
        ")->fetchAll();
    }

    /**
     * Dapatkan daftar butir standar skema 2026/2027+ yang relevan untuk prodi ini
     */
    private function getScopedButirList(): array {
        $fakId = (int)($this->prodi['fakultas_id'] ?? 0);
        return array_values(array_filter(get_all_butir_standar_map(), function ($bt) use ($fakId) {
            $sc = $bt['scope'] ?? 'universitas';
            if ($sc === 'universitas') return true;
            if ($sc === 'fakultas' && (int)($bt['fakultas_id'] ?? 0) === $fakId) return true;
            if ($sc === 'prodi' && (int)($bt['prodi_id'] ?? 0) === $this->prodiId) return true;
            return false;
        }));
    }

    /**
     * Form Tambah Dokumen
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

        $this->render('admin_prodi/document_form', [
            'pageTitle' => 'Unggah Dokumen Mutu Baru',
            'prodi' => $this->prodi,
            'bidangList' => $bidangList,
            'subBidangList' => $subBidangList,
            'butirList' => $butirList,
            'doc' => null,
            'docFiles' => [],
            'existingCycles' => $existingCyclesWithStages,
            'presetCycle' => $presetCycle,
            'presetSiklus' => $targetSiklus
        ]);
    }

    /**
     * Detail Dokumen Mutu Program Studi
     */
    public function detailDocument(string $id): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang,
                   u.name as uploader_name,
                   rev.name as reviewer_name, rev.role as reviewer_role
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users rev ON d.reviewed_by = rev.id
            WHERE d.id = ? AND d.prodi_id = ? AND d.deleted_at IS NULL
        ");
        $stmt->execute([(int)$id, $this->prodiId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik Program Studi Anda.');
            redirect('prodi/dokumen');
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

        $this->render('admin_prodi/detail', [
            'pageTitle' => 'Detail Dokumen: ' . $doc['nama_dokumen'],
            'prodi' => $this->prodi,
            'doc' => $doc,
            'files' => $files,
            'reviews' => $reviews
        ]);
    }

    /**
     * Form Edit Dokumen
     */
    public function editDocument(string $id): void {
        $stmt = $this->db->prepare("
            SELECT d.*, u.name as reviewer_name, u.role as reviewer_role 
            FROM ppepp_documents d 
            LEFT JOIN users u ON d.reviewed_by = u.id 
            WHERE d.id = ? AND d.prodi_id = ? AND d.deleted_at IS NULL
        ");
        $stmt->execute([$id, $this->prodiId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik program studi Anda.');
            redirect('prodi/dokumen');
        }

        $stmtFiles = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id = ? ORDER BY sort_order ASC, id ASC");
        $stmtFiles->execute([$id]);
        $docFiles = $stmtFiles->fetchAll();

        if (empty($docFiles) && !empty($doc['file_path'])) {
            $docFiles = [build_legacy_file_entry($doc, true)];
        }

        $bidangList = $this->getScopedBidangList();
        $subBidangList = $this->getScopedSubBidangList();
        $butirList = $this->getScopedButirList();

        $doc['files'] = $docFiles;

        $this->render('admin_prodi/document_form', [
            'pageTitle' => 'Ubah Dokumen: ' . $doc['nama_dokumen'],
            'prodi' => $this->prodi,
            'bidangList' => $bidangList,
            'subBidangList' => $subBidangList,
            'butirList' => $butirList,
            'doc' => $doc,
            'docFiles' => $docFiles,
            'isEdit' => true
        ]);
    }

    /**
     * Simpan Dokumen (Create / Update Multi-File Dokumen Mutu & Batch Multi-Upload hingga 10 Dokumen)
     */
    public function saveDocument(): void {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $isEdit = !empty($id);
        $isDraft = (isset($_POST['action_submit']) && $_POST['action_submit'] === 'draft');
        $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'mp4', 'mkv', 'mov', 'webm', 'avi', 'm4a', 'txt', 'csv', 'zip'];

        // ==========================================
        // 1. BATCH MULTI-UPLOAD (CREATE UP TO 10 DOCS)
        // ==========================================
        if (!$isEdit && !empty($_POST['docs']) && is_array($_POST['docs'])) {
            $docsData = $_POST['docs'];
            $successCount = 0;
            $createdDocNames = [];

            if (count($docsData) > 10) {
                Auth::setFlash('danger', 'Maksimal dokumen yang dapat diunggah sekaligus adalah 10 dokumen.');
                redirect('prodi/dokumen/create');
                return;
            }

            $this->db->beginTransaction();
            try {
                foreach ($docsData as $cardIdx => $d) {
                    $docNumber = $cardIdx + 1;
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
                    
                    // Parse multi-links GDrive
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

                    // Process files for this card (files_{$cardIdx})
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
                                    $fileName = 'DOC_' . $this->prodiId . '_' . time() . '_' . uniqid() . '.' . $ext;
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
                                    $fileName = 'DOC_' . $this->prodiId . '_' . time() . '_' . uniqid() . '.' . $ext;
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

                    // Validation per document
                    if (empty($namaDokumen)) {
                        throw new \Exception("Nama dokumen pada Dokumen #{$docNumber} wajib diisi.");
                    }
                    if (empty($tahunAkademik) || !preg_match('/^\d{4}\/\d{4}$/', $tahunAkademik)) {
                        throw new \Exception("Tahun akademik pada Dokumen #{$docNumber} wajib diisi dengan format YYYY/YYYY (misal: 2026/2027).");
                    }

                    // Validasi Kunci Akses & Tenggat Waktu Unggah (LPM)
                    if (!$isDraft) {
                        $accessCheck = check_academic_year_upload_access($tahunAkademik, 'prodi', $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0), $this->db);
                        if ($accessCheck['is_locked']) {
                            throw new \Exception("Akses unggah untuk Tahun Akademik {$tahunAkademik} pada Dokumen #{$docNumber} terkunci: {$accessCheck['reason']}. Silakan ajukan izin buka akses ke LPM.");
                        }
                    }
                    if (empty($siklus)) {
                        throw new \Exception("Kategori Siklus PPEPP pada Dokumen #{$docNumber} wajib dipilih.");
                    }
                    if (empty($bidangId)) {
                        throw new \Exception("Bidang standar mutu pada Dokumen #{$docNumber} wajib dipilih.");
                    }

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
                            throw new \Exception("Dokumen #{$docNumber} ({$namaDokumen}) wajib memiliki minimal 1 berkas file dokumen atau tautan Google Drive untuk diajukan ke GPM.");
                        }
                    }

                    if ($hasFiles) {
                        $primary = $uploadedFilesList[0];
                        $filePath = $primary['file_path'];
                        $fileSize = $primary['file_size'];
                        $fileExt = $primary['file_extension'];
                        if (empty($deskripsi) && !empty($primary['narasi'])) {
                            $deskripsi = $primary['narasi'];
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

                    // Pastikan terhubung ke ppepp_cycles (Siklus Berkelanjutan)
                    $cycleId = !empty($d['cycle_id']) ? (int)$d['cycle_id'] : null;
                    if (!$cycleId) {
                        try {
                            $stmtCheckCyc = $this->db->prepare("SELECT id FROM ppepp_cycles WHERE judul_siklus = ? AND prodi_id = ? AND deleted_at IS NULL LIMIT 1");
                            $stmtCheckCyc->execute([$namaDokumen, $this->prodiId]);
                            $foundCyc = $stmtCheckCyc->fetchColumn();
                            if ($foundCyc) {
                                $cycleId = (int)$foundCyc;
                            } else {
                                $stmtInsCyc = $this->db->prepare("
                                    INSERT INTO ppepp_cycles (judul_siklus, level, prodi_id, fakultas_id, bidang_id, sub_bidang_id, tahun_akademik, deskripsi, created_by, created_at)
                                    VALUES (?, 'prodi', ?, ?, ?, ?, ?, ?, ?, NOW())
                                ");
                                $stmtInsCyc->execute([
                                    $namaDokumen, $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0),
                                    $bidangId, $subBidangId, $tahunAkademik, $deskripsi, Auth::id()
                                ]);
                                $cycleId = (int)$this->db->lastInsertId();
                            }
                        } catch (\PDOException $e) {
                            $cycleId = null;
                        }
                    } else {
                        try {
                            $stmtUpdCyc = $this->db->prepare("UPDATE ppepp_cycles SET updated_at = NOW() WHERE id = ?");
                            $stmtUpdCyc->execute([$cycleId]);
                        } catch (\PDOException $e) {}
                    }

                    // Insert into ppepp_documents
                    $stmt = $this->db->prepare("
                        INSERT INTO ppepp_documents 
                        (cycle_id, prodi_id, fakultas_id, level, user_id, bidang_id, sub_bidang_id, nama_dokumen, nomor_dokumen, siklus, tahun_akademik, tanggal_dokumen,
                         tanggal_berlaku_mulai, tanggal_berlaku_selesai, jenis_upload, file_path, file_size, 
                         file_extension, external_link, public_page_limit, can_download_public, status_review, tahap_review, deskripsi)
                        VALUES (?, ?, ?, 'prodi', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $cycleId, $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0), Auth::id(), $bidangId, $subBidangId, $namaDokumen, $nomorDokumen,
                        $siklus, $tahunAkademik, $tanggalDokumen, $startDate, $endDate, $jenisUpload,
                        $filePath, $fileSize, $fileExt, $externalLink,
                        $publicPageLimit, $canDownloadPublic, $statusReview, $tahapReview, $deskripsi
                    ]);
                    $newDocId = (int)$this->db->lastInsertId();

                    // Sinkronisasi sub bidang & butir standar 2026 dokumen induk
                    sync_document_standards_dual($this->db, $newDocId, $allDocSubIds, $allDocButirIds);

                    // Insert all files into ppepp_document_files with narasi
                    $sortOrder = 1;
                    if (!empty($uploadedFilesList)) {
                        $stmtInsF = $this->db->prepare("
                            INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        $batchFileIsLim = $d['file_is_limited'] ?? [];
                        $batchFilePLim = $d['file_page_limit'] ?? [];
                        $batchFileCanDl = $d['file_can_download'] ?? [];

                        foreach ($uploadedFilesList as $uIdx => $uFile) {
                            $fIsLim = isset($batchFileIsLim[$uIdx]) ? (!empty($batchFileIsLim[$uIdx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                            $fPLim = isset($batchFilePLim[$uIdx]) ? max(1, (int)$batchFilePLim[$uIdx]) : ($isPageLimited ? $publicPageLimit : 1);
                            $fCanDl = isset($batchFileCanDl[$uIdx]) ? (!empty($batchFileCanDl[$uIdx]) ? 1 : 0) : $canDownloadPublic;
                            $fSubsJson = json_encode($uFile['sub_bidang_ids']);

                            $stmtInsF->execute([
                                $newDocId, $uFile['file_name'], $uFile['file_path'], $uFile['file_size'], $uFile['file_extension'],
                                $uFile['folder_name'] ?? 'Utama', $uFile['file_category'] ?? 'file',
                                $uFile['narasi'], $fSubsJson, $sortOrder++,
                                $fIsLim, $fPLim, $fCanDl
                            ]);
                            $newFileId = (int)$this->db->lastInsertId();
                            sync_file_standards_dual($this->db, $newFileId, $uFile['sub_bidang_ids'] ?? [], $uFile['butir_ids'] ?? []);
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
                                $newDocId, $rl['url'], $rl['folder_name'] ?? 'Utama',
                                $rl['narasi'] ?? '', $rlSubsJson, $sortOrder++,
                                $rl['is_page_limited'] ?? 1, $rl['public_page_limit'] ?? 1, $rl['can_download_public'] ?? 0
                            ]);
                            $newLinkId = (int)$this->db->lastInsertId();
                            if (!empty($rl['sub_bidang_ids']) || !empty($rl['butir_ids'])) {
                                sync_file_standards_dual($this->db, $newLinkId, $rl['sub_bidang_ids'] ?? [], $rl['butir_ids'] ?? []);
                            }
                        }
                    }

                    AuditLogger::log('CREATE', 'Dokumen PPEPP', (string)$newDocId, $namaDokumen, null, [
                        'nama' => $namaDokumen,
                        'siklus' => $siklus,
                        'bidang_id' => $bidangId,
                        'sub_bidang_id' => $subBidangId,
                        'jenis' => $jenisUpload,
                        'status_review' => $statusReview,
                        'files_count' => count($uploadedFilesList),
                        'batch_index' => $cardIdx
                    ], $this->prodiId, $this->prodi['nama_prodi']);

                    $successCount++;
                    $createdDocNames[] = $namaDokumen;
                }

                $this->db->commit();

                if ($isDraft) {
                    $msg = ($successCount > 1)
                        ? "Berhasil menyimpan {$successCount} dokumen sebagai draf. Anda dapat melengkapi berkasnya dan mengajukannya kapan saja."
                        : "Dokumen '{$createdDocNames[0]}' berhasil disimpan sebagai draf.";
                    Auth::setFlash('success', $msg);
                    redirect('prodi/draft');
                    return;
                } else {
                    $msg = ($successCount > 1) 
                        ? "Berhasil mengunggah {$successCount} dokumen mutu sekaligus dan diajukan ke GPM Fakultas untuk diverifikasi."
                        : "Dokumen mutu '{$createdDocNames[0]}' berhasil diunggah dan diajukan ke GPM Fakultas.";
                    Auth::setFlash('success', $msg);
                    redirect('prodi/dokumen');
                    return;
                }

            } catch (\Throwable $e) {
                $this->db->rollBack();
                Auth::setFlash('danger', 'Gagal mengunggah dokumen batch: ' . $e->getMessage());
                redirect('prodi/dokumen/create');
                return;
            }
        }

        // ==========================================
        // 2. SINGLE DOCUMENT PROCESSING (EDIT OR FALLBACK SINGLE CREATE)
        // ==========================================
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
        $startDate = null;
        $endDate = null;
        $jenisUpload = trim($_POST['jenis_upload'] ?? 'file');
        
        $redirectUrl = $isEdit ? "prodi/dokumen/edit/{$id}" : 'prodi/dokumen/create';

        if (!$isDraft) {
            $accessCheck = check_academic_year_upload_access($tahunAkademik, 'prodi', $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0), $this->db);
            if ($accessCheck['is_locked']) {
                Auth::setFlash('danger', "Akses unggah untuk Tahun Akademik {$tahunAkademik} saat ini terkunci: {$accessCheck['reason']}. Silakan ajukan izin pembukaan akses ke LPM.");
                redirect($redirectUrl);
                return;
            }
        }

        // Process Google Drive Links
        $rawSingleLinks = [];
        $linkSubBidangs = $_POST['external_link_sub_bidang'] ?? [];
        $linkButirs = $_POST['external_link_butir'] ?? [];
        if (!empty($_POST['external_links']) && is_array($_POST['external_links'])) {
            $linkCanDls = !empty($_POST['external_link_can_download']) && is_array($_POST['external_link_can_download']) ? array_values($_POST['external_link_can_download']) : [];
            $linkIsLims = !empty($_POST['external_link_is_limited']) && is_array($_POST['external_link_is_limited']) ? array_values($_POST['external_link_is_limited']) : [];
            $linkPLims = !empty($_POST['external_link_page_limit']) && is_array($_POST['external_link_page_limit']) ? array_values($_POST['external_link_page_limit']) : [];
            foreach ($_POST['external_links'] as $lIdx => $linkItem) {
                $tLink = trim($linkItem);
                $tNarasi = trim($_POST['external_link_narasi'][$lIdx] ?? '');
                if (!empty($tLink)) {
                    $errLink = validate_document_external_url($tLink);
                    if ($errLink !== null) {
                        Auth::setFlash('danger', "Tautan Berkas #" . ($lIdx + 1) . ": {$errLink}");
                        redirect($redirectUrl);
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
                    $rawSingleLinks[] = [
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
                    redirect($redirectUrl);
                }
                $rawSingleLinks[] = [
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
        $externalLink = !empty($rawSingleLinks) ? json_encode($rawSingleLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
        $deskripsi = null;

        // Parent document access settings: inherit from item #1 (file #1 or link #1)
        if ($jenisUpload === 'file') {
            if ($isEdit) {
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
            } else {
                $isLim0 = !empty($_POST['new_file_is_limited'][0]) ? 1 : 0;
                $publicPageLimit = $isLim0 ? max(1, (int)($_POST['new_file_page_limit'][0] ?? 1)) : 0;
                $canDownloadPublic = !empty($_POST['new_file_can_download'][0]) ? 1 : 0;
            }
        } elseif (!empty($rawSingleLinks)) {
            $publicPageLimit = !empty($rawSingleLinks[0]['is_page_limited']) ? max(1, (int)($rawSingleLinks[0]['public_page_limit'] ?? 1)) : 0;
            $canDownloadPublic = !empty($rawSingleLinks[0]['can_download_public']) ? 1 : 0;
        } else {
            $publicPageLimit = 1;
            $canDownloadPublic = 0;
        }
        $isPageLimited = $publicPageLimit > 0 ? 1 : 0;

        // 1. Validasi Field Wajib
        if (empty($namaDokumen)) {
            Auth::setFlash('danger', 'Nama dokumen mutu wajib diisi.');
            redirect($redirectUrl);
        }

        if (empty($tahunAkademik) || !preg_match('/^\d{4}\/\d{4}$/', $tahunAkademik)) {
            Auth::setFlash('danger', 'Tahun akademik wajib diisi dengan format YYYY/YYYY (misal: 2026/2027).');
            redirect($redirectUrl);
        }

        if (empty($siklus)) {
            Auth::setFlash('danger', 'Kategori Siklus PPEPP wajib dipilih.');
            redirect($redirectUrl);
        }

        if (empty($bidangId)) {
            Auth::setFlash('danger', 'Bidang standar mutu wajib dipilih.');
            redirect($redirectUrl);
        }

        // Himpun seluruh sub standar & butir standar dari link, berkas eksisting, dan berkas baru
        $allDocSubIds = [];
        $allDocButirIds = [];
        if ($subBidangId) $allDocSubIds[] = (int)$subBidangId;
        foreach ($rawSingleLinks as $rl) {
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
            $derivedSingleDoc = derive_standards_from_butir_ids($this->db, $allDocButirIds);
            $allDocSubIds = array_merge($allDocSubIds, $derivedSingleDoc['sub_bidang_ids']);
            if (empty($bidangId) && !empty($derivedSingleDoc['bidang_ids'])) {
                $bidangId = $derivedSingleDoc['bidang_ids'][0];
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
            if ($subBidangId && !in_array((int)$subBidangId, $allDocSubIds, true)) {
                $allDocSubIds[] = (int)$subBidangId;
            }
        }

        if (empty($bidangId) && !empty($subBidangId)) {
            $stmtB = $this->db->prepare("SELECT bidang_id FROM sub_bidang_standar WHERE id = ?");
            $stmtB->execute([$subBidangId]);
            $bidangId = (int)$stmtB->fetchColumn();
        }

        if (empty($subBidangId)) {
            Auth::setFlash('danger', 'Bidang yang dipilih belum memiliki daftar Standar Mutu di sistem.');
            redirect($redirectUrl);
            return;
        }

        // Process Multi-File Uploads from $_FILES
        $uploadedFilesList = [];
        
        // Handle files[] (multiple upload array)
        if (!empty($_FILES['files']['name'])) {
            if (is_array($_FILES['files']['name'])) {
                foreach ($_FILES['files']['name'] as $idx => $origName) {
                    if (!empty($origName) && $_FILES['files']['error'][$idx] === UPLOAD_ERR_OK) {
                        $tmpName = $_FILES['files']['tmp_name'][$idx];
                        $uploadCheck = validate_uploaded_file_candidate($origName, $tmpName);
                        if (!$uploadCheck['allowed']) {
                            Auth::setFlash('danger', $uploadCheck['reason']);
                            redirect($redirectUrl);
                            return;
                        }
                        $ext = $uploadCheck['ext'];
                        if (true) {
                            $fNarasi = trim($_POST['new_file_narasi'][$idx] ?? ($_POST['file_narasi'][$idx] ?? ''));
                            if (empty($fNarasi)) {
                                $fNarasi = pathinfo($origName, PATHINFO_FILENAME);
                            }
                            $tmpName = $_FILES['files']['tmp_name'][$idx];
                            $size = $_FILES['files']['size'][$idx];
                            $fileName = 'DOC_' . $this->prodiId . '_' . time() . '_' . uniqid() . '.' . $ext;
                            $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                            if (move_uploaded_file($tmpName, $targetFile)) {
                                $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                $customName = trim($_POST['new_file_custom_name'][$idx] ?? '');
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
                                    'narasi' => $fNarasi
                                ];
                            }
                        }
                    }
                }
            }
        }

        // Handle single legacy file_dokumen
        if (!empty($_FILES['file_dokumen']['name']) && $_FILES['file_dokumen']['error'] === UPLOAD_ERR_OK) {
            $origName = $_FILES['file_dokumen']['name'];
            $tmpName = $_FILES['file_dokumen']['tmp_name'];
            $uploadCheck = validate_uploaded_file_candidate($origName, $tmpName);
            if (!$uploadCheck['allowed']) {
                Auth::setFlash('danger', $uploadCheck['reason']);
                redirect($redirectUrl);
                return;
            }
            $ext = $uploadCheck['ext'];
            if (true) {
                $fNarasi = trim($_POST['narasi'] ?? ($_POST['file_narasi'][0] ?? ''));
                if (empty($fNarasi)) {
                    $fNarasi = pathinfo($origName, PATHINFO_FILENAME);
                }
                $tmpName = $_FILES['file_dokumen']['tmp_name'];
                $size = $_FILES['file_dokumen']['size'];
                $fileName = 'DOC_' . $this->prodiId . '_' . time() . '_' . uniqid() . '.' . $ext;
                $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                if (move_uploaded_file($tmpName, $targetFile)) {
                    $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                    $uploadedFilesList[] = [
                        'file_name' => $opt['orig_name'],
                        'file_path' => $opt['file_path'],
                        'file_size' => $opt['file_size'],
                        'file_extension' => $opt['file_extension'],
                        'narasi' => $fNarasi
                    ];
                }
            }
        }

        // ==========================================
        // 4. MODE EDIT (UPDATE)
        // ==========================================
        if ($isEdit) {
            $stmtOld = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND prodi_id = ? AND deleted_at IS NULL");
            $stmtOld->execute([$id, $this->prodiId]);
            $oldDoc = $stmtOld->fetch();

            if (!$oldDoc) {
                Auth::setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik program studi Anda.');
                redirect('prodi/dokumen');
                return;
            }

            // Handle deleted files
            $deletedLegacy = false;
            if (!empty($_POST['delete_file_ids']) && is_array($_POST['delete_file_ids'])) {
                foreach ($_POST['delete_file_ids'] as $delFileId) {
                    $delFileIdInt = (int)$delFileId;
                    if ($delFileIdInt === 0 || $delFileId === 'legacy') {
                        $deletedLegacy = true;
                        if (!empty($oldDoc['file_path']) && file_exists(ROOT_PATH . '/' . $oldDoc['file_path'])) {
                            @unlink(ROOT_PATH . '/' . $oldDoc['file_path']);
                        }
                        $oldDoc['file_path'] = null;
                        $oldDoc['file_size'] = null;
                        $oldDoc['file_extension'] = null;
                    } else {
                        $stmtF = $this->db->prepare("SELECT file_path FROM ppepp_document_files WHERE id = ? AND document_id = ?");
                        $stmtF->execute([$delFileIdInt, $id]);
                        $filePathToDel = $stmtF->fetchColumn();
                        if ($filePathToDel && file_exists(ROOT_PATH . '/' . $filePathToDel)) {
                            @unlink(ROOT_PATH . '/' . $filePathToDel);
                        }
                        $stmtDelF = $this->db->prepare("DELETE FROM ppepp_document_files WHERE id = ? AND document_id = ?");
                        $stmtDelF->execute([$delFileIdInt, $id]);
                    }
                }
            }

            // Pastikan sub standar induk terbarui
            if ($subBidangId && !in_array((int)$subBidangId, $allDocSubIds, true)) {
                $allDocSubIds[] = (int)$subBidangId;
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

            // Update narasi & sub-standar for existing files
            if (!empty($_POST['existing_file_narasi']) && is_array($_POST['existing_file_narasi'])) {
                $deletedIds = array_map('intval', $_POST['delete_file_ids'] ?? []);
                $stmtUpdF = $this->db->prepare("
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
                    $fNarasiTrimmed = trim($fNarasi);
                    $fIsLimVal = !empty($exIsLim[$fId]) ? 1 : 0;
                    $fPLimVal = $fIsLimVal ? max(1, (int)($exPLim[$fId] ?? 1)) : 1;
                    $fCanDlVal = !empty($exCanDl[$fId]) ? 1 : 0;
                    $fFolderVal = trim($exFolders[$fId] ?? 'Utama') ?: 'Utama';

                    $stmtUpdF->execute([$fNarasiTrimmed, $fFolderVal, $fIsLimVal, $fPLimVal, $fCanDlVal, $fId, $id]);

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

            // Insert newly uploaded files
            if (!empty($uploadedFilesList)) {
                $stmtInsF = $this->db->prepare("
                    INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, folder_name, file_category, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $newIsLim = $_POST['new_file_is_limited'] ?? [];
                $newPLim = $_POST['new_file_page_limit'] ?? [];
                $newCanDl = $_POST['new_file_can_download'] ?? [];
                $newSubs = $_POST['new_file_sub_bidang'] ?? [];
                $newButirs = $_POST['new_file_butir'] ?? [];
                $newFolders = !empty($_POST['new_file_folder']) && is_array($_POST['new_file_folder']) ? array_values($_POST['new_file_folder']) : [];
                $newCats = !empty($_POST['new_file_category']) && is_array($_POST['new_file_category']) ? array_values($_POST['new_file_category']) : [];
                $sortOrder = 1;

                foreach ($uploadedFilesList as $uIdx => $uFile) {
                    $fIsLimVal = isset($newIsLim[$uIdx]) ? (!empty($newIsLim[$uIdx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                    $fPLimVal = isset($newPLim[$uIdx]) ? max(1, (int)$newPLim[$uIdx]) : ($isPageLimited ? $publicPageLimit : 1);
                    $fCanDlVal = isset($newCanDl[$uIdx]) ? (!empty($newCanDl[$uIdx]) ? 1 : 0) : $canDownloadPublic;
                    $fButirArray = !empty($newButirs[$uIdx]) && is_array($newButirs[$uIdx])
                        ? array_values(array_filter(array_map('intval', $newButirs[$uIdx])))
                        : [];
                    $fSubArray = !empty($newSubs[$uIdx]) && is_array($newSubs[$uIdx])
                        ? array_values(array_filter(array_map('intval', $newSubs[$uIdx])))
                        : (!empty($fButirArray) ? [] : ($subBidangId ? [(int)$subBidangId] : []));
                    $fSubsJson = json_encode($fSubArray);
                    $fFolder = trim($newFolders[$uIdx] ?? 'Utama') ?: 'Utama';
                    $fCat = !empty($newCats[$uIdx]) ? $newCats[$uIdx] : (in_array(strtolower($uFile['file_extension'] ?? ''), ['jpg', 'jpeg', 'png', 'webp']) ? 'photo' : 'file');

                    $stmtInsF->execute([
                        $id, $uFile['file_name'], $uFile['file_path'], $uFile['file_size'], $uFile['file_extension'],
                        $fFolder, $fCat,
                        $uFile['narasi'], $fSubsJson, $sortOrder++,
                        $fIsLimVal, $fPLimVal, $fCanDlVal
                    ]);
                    $newFileId = (int)$this->db->lastInsertId();
                    sync_file_standards_dual($this->db, $newFileId, $fSubArray, $fButirArray);
                    if (!empty($fSubArray)) {
                        $allDocSubIds = array_merge($allDocSubIds, $fSubArray);
                    }
                    if (!empty($fButirArray)) {
                        $allDocButirIds = array_merge($allDocButirIds, $fButirArray);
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
                        redirect($redirectUrl);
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
                                redirect($redirectUrl);
                                return;
                            }
                            $size = strlen($bin);
                            $fileName = 'DOC_' . $this->prodiId . '_' . time() . '_' . uniqid() . '.' . $ext;
                            $targetFile = DOC_UPLOAD_PATH . '/' . $fileName;
                            if (file_put_contents($targetFile, $bin) !== false) {
                                $opt = ImageOptimizer::processUploadedFile($targetFile, $origName, 'uploads/documents');
                                if ($opt['is_image']) {
                                    $fCat = 'photo';
                                }
                                $customName = trim($_POST['new_file_custom_name'][$idx] ?? ($origName ?: ''));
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
                                if (!empty($fSubArray)) {
                                    $allDocSubIds = array_merge($allDocSubIds, $fSubArray);
                                }
                                if (!empty($fButirArray)) {
                                    $allDocButirIds = array_merge($allDocButirIds, $fButirArray);
                                }
                            }
                        }
                    }
                }
            }

            // Get primary file from ppepp_document_files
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
                if (!$deletedLegacy && !empty($oldDoc['file_path'])) {
                    $filePath = $oldDoc['file_path'];
                    $fileSize = $oldDoc['file_size'];
                    $fileExt = $oldDoc['file_extension'];
                    if (empty($deskripsi) && !empty($oldDoc['deskripsi'])) {
                        $deskripsi = $oldDoc['deskripsi'];
                    }
                } else {
                    $filePath = null;
                    $fileSize = null;
                    $fileExt = null;
                }
            }

            if (empty($deskripsi)) {
                if (!empty($rawSingleLinks[0]['narasi'])) {
                    $deskripsi = $rawSingleLinks[0]['narasi'];
                } elseif (!empty($_POST['new_file_narasi'][0])) {
                    $deskripsi = trim($_POST['new_file_narasi'][0]);
                }
            }

            $hasFiles = !empty($filePath);
            $hasLinks = !empty($rawSingleLinks);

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
                    Auth::setFlash('danger', 'Dokumen aktif wajib memiliki minimal 1 berkas file dokumen atau tautan Google Drive untuk diajukan ke GPM.');
                    redirect($redirectUrl);
                    return;
                }
            }

            $newStatusReview = $oldDoc['status_review'] ?? 'menunggu_review_gpm';
            $newTahapReview  = $oldDoc['tahap_review'] ?? 'gpm';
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
            $finalCatatanPerbaikan = $catatanPerbaikanUnit !== '' ? $catatanPerbaikanUnit : ($oldDoc['catatan_perbaikan_unit'] ?? null);

            $stmt = $this->db->prepare("
                UPDATE ppepp_documents 
                SET bidang_id = ?, sub_bidang_id = ?, nama_dokumen = ?, nomor_dokumen = ?, siklus = ?, 
                    tahun_akademik = ?, tanggal_dokumen = ?, tanggal_berlaku_mulai = ?, tanggal_berlaku_selesai = ?, 
                    jenis_upload = ?, file_path = ?, file_size = ?, file_extension = ?, 
                    external_link = ?, public_page_limit = ?, can_download_public = ?, 
                    status_review = ?, tahap_review = ?, deskripsi = ?, catatan_perbaikan_unit = ?, updated_at = NOW()
                WHERE id = ? AND prodi_id = ?
            ");
            $stmt->execute([
                $bidangId, $subBidangId, $namaDokumen, $nomorDokumen, $siklus, $tahunAkademik,
                $tanggalDokumen, $startDate, $endDate, $jenisUpload, $filePath, $fileSize, $fileExt,
                $externalLink, $publicPageLimit, $canDownloadPublic, 
                $newStatusReview, $newTahapReview, $deskripsi, $finalCatatanPerbaikan, $id, $this->prodiId
            ]);

            // Sinkronisasi seluruh sub bidang & butir standar ke dokumen induk
            $allDocButirIds = array_values(array_unique(array_filter(array_map('intval', $allDocButirIds))));
            if (!empty($allDocButirIds)) {
                $derivedFinal = derive_standards_from_butir_ids($this->db, $allDocButirIds);
                $allDocSubIds = array_merge($allDocSubIds, $derivedFinal['sub_bidang_ids']);
            }
            $allDocSubIds = array_values(array_unique(array_filter(array_map('intval', $allDocSubIds))));
            if (empty($allDocSubIds) && !empty($subBidangId)) {
                $allDocSubIds = [(int)$subBidangId];
            }
            sync_document_standards_dual($this->db, (int)$id, $allDocSubIds, $allDocButirIds);

            // Jika statusnya adalah perbaikan atas revisi yang diminta, catat ke riwayat revisi dan reviews
            if ($newStatusReview === 'sudah_diperbaiki') {
                $curUser = Auth::user();
                $uploaderName = ($curUser['name'] ?? 'Admin Prodi') . ' (' . ($this->prodi['nama_prodi'] ?? 'Prodi') . ')';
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
                    : 'Dokumen hasil revisi telah diunggah oleh Program Studi dan diajukan kembali ke GPM Fakultas untuk di-review.';

                $stmtRevLog = $this->db->prepare("
                    INSERT INTO ppepp_document_reviews 
                    (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
                    VALUES (?, ?, 'admin_prodi', ?, 'resubmission', ?, 'sudah_diperbaiki', ?, NOW())
                ");
                $stmtRevLog->execute([
                    $id,
                    Auth::id(),
                    $uploaderName,
                    $oldDoc['status_review'] ?? 'perlu_perbaikan',
                    $logCatatan
                ]);
            }

            AuditLogger::log('UPDATE', 'Dokumen PPEPP', (string)$id, $namaDokumen, $oldDoc, [
                'nama' => $namaDokumen,
                'siklus' => $siklus,
                'bidang_id' => $bidangId,
                'sub_bidang_id' => $subBidangId,
                'status_review' => $newStatusReview,
                'tahap_review' => $newTahapReview,
                'jenis' => $jenisUpload,
                'public_page_limit' => $publicPageLimit,
                'can_download_public' => $canDownloadPublic
            ], $this->prodiId, $this->prodi['nama_prodi']);

            if ($isDraft) {
                Auth::setFlash('success', "Perubahan draf dokumen '{$namaDokumen}' berhasil disimpan.");
                redirect('prodi/draft');
                return;
            }

            $pesanSukses = in_array($oldDoc['status_review'], ['revisi_gpm', 'revisi_lpm', 'perlu_perbaikan'])
                ? "Dokumen '{$namaDokumen}' berhasil diperbaiki dan statusnya kini 'Sudah Diperbaiki' untuk ditinjau kembali oleh Gugus Penjaminan Mutu (GPM) Fakultas sebelum diteruskan ke LPM."
                : (($oldDoc['status_review'] === 'draft')
                    ? "Dokumen '{$namaDokumen}' berhasil diajukan ke GPM Fakultas untuk direview."
                    : "Dokumen '{$namaDokumen}' berhasil diperbarui.");

            Auth::setFlash('success', $pesanSukses);
            redirect('prodi/dokumen');
            return;
        }

        // ==========================================
        // 5. MODE CREATE (SINGLE INSERT FALLBACK)
        // ==========================================
        $hasFiles = !empty($uploadedFilesList);
        $hasLinks = !empty($rawSingleLinks);

        if ($hasFiles && $hasLinks) {
            $jenisUpload = 'kombinasi';
        } elseif ($hasFiles) {
            $jenisUpload = 'file';
        } elseif ($hasLinks) {
            $jenisUpload = 'link';
        } else {
            $jenisUpload = trim($_POST['jenis_upload'] ?? 'file');
        }

        if (!$isDraft) {
            if (!$hasFiles && !$hasLinks) {
                Auth::setFlash('danger', 'Harap unggah minimal 1 berkas file dokumen mutu atau masukkan tautan Google Drive.');
                redirect($redirectUrl);
                return;
            }
        }

        if ($hasFiles) {
            $primary = $uploadedFilesList[0];
            $filePath = $primary['file_path'];
            $fileSize = $primary['file_size'];
            $fileExt = $primary['file_extension'];
        } else {
            $filePath = null;
            $fileSize = null;
            $fileExt = null;
        }

        if ($hasLinks) {
            $externalLink = json_encode($rawSingleLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } else {
            $externalLink = null;
        }

        $statusReview = $isDraft ? 'draft' : 'menunggu_review_gpm';
        $tahapReview  = $isDraft ? 'draft' : 'gpm';

        // Hubungkan ke ppepp_cycles untuk single mode
        $cycleId = !empty($_POST['cycle_id']) ? (int)$_POST['cycle_id'] : null;
        if (!$cycleId) {
            try {
                $stmtCheckCyc = $this->db->prepare("SELECT id FROM ppepp_cycles WHERE judul_siklus = ? AND prodi_id = ? AND deleted_at IS NULL LIMIT 1");
                $stmtCheckCyc->execute([$namaDokumen, $this->prodiId]);
                $foundCyc = $stmtCheckCyc->fetchColumn();
                if ($foundCyc) {
                    $cycleId = (int)$foundCyc;
                } else {
                    $stmtInsCyc = $this->db->prepare("
                        INSERT INTO ppepp_cycles (judul_siklus, level, prodi_id, fakultas_id, bidang_id, sub_bidang_id, tahun_akademik, deskripsi, created_by, created_at)
                        VALUES (?, 'prodi', ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmtInsCyc->execute([
                        $namaDokumen, $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0),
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

        $stmt = $this->db->prepare("
            INSERT INTO ppepp_documents 
            (cycle_id, prodi_id, fakultas_id, level, user_id, bidang_id, sub_bidang_id, nama_dokumen, nomor_dokumen, siklus, tahun_akademik, tanggal_dokumen,
             tanggal_berlaku_mulai, tanggal_berlaku_selesai, jenis_upload, file_path, file_size, 
             file_extension, external_link, public_page_limit, can_download_public, status_review, tahap_review, deskripsi)
            VALUES (?, ?, ?, 'prodi', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $cycleId, $this->prodiId, (int)($this->prodi['fakultas_id'] ?? 0), Auth::id(), $bidangId, $subBidangId, $namaDokumen, $nomorDokumen,
            $siklus, $tahunAkademik, $tanggalDokumen, $startDate, $endDate, $jenisUpload,
            $filePath, $fileSize, $fileExt, $externalLink,
            $publicPageLimit, $canDownloadPublic, $statusReview, $tahapReview, $deskripsi
        ]);
        $newId = (int)$this->db->lastInsertId();

        // Save all uploaded files to ppepp_document_files with sub_bidang_ids and pivot sync
        if (!empty($uploadedFilesList)) {
            $stmtInsF = $this->db->prepare("
                INSERT INTO ppepp_document_files (document_id, file_name, file_path, file_size, file_extension, narasi, sub_bidang_ids, sort_order, is_page_limited, public_page_limit, can_download_public, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $newIsLim = $_POST['new_file_is_limited'] ?? [];
            $newPLim = $_POST['new_file_page_limit'] ?? [];
            $newCanDl = $_POST['new_file_can_download'] ?? [];
            $newSubs = $_POST['new_file_sub_bidang'] ?? [];
            $newButirs = $_POST['new_file_butir'] ?? [];
            $sortOrder = 1;

            foreach ($uploadedFilesList as $uIdx => $uFile) {
                $fIsLimVal = isset($newIsLim[$uIdx]) ? (!empty($newIsLim[$uIdx]) ? 1 : 0) : ($isPageLimited ? 1 : 0);
                $fPLimVal = isset($newPLim[$uIdx]) ? max(1, (int)$newPLim[$uIdx]) : ($isPageLimited ? $publicPageLimit : 1);
                $fCanDlVal = isset($newCanDl[$uIdx]) ? (!empty($newCanDl[$uIdx]) ? 1 : 0) : $canDownloadPublic;
                $fButirArray = !empty($newButirs[$uIdx]) && is_array($newButirs[$uIdx])
                    ? array_values(array_filter(array_map('intval', $newButirs[$uIdx])))
                    : [];
                $fSubArray = !empty($newSubs[$uIdx]) && is_array($newSubs[$uIdx])
                    ? array_values(array_filter(array_map('intval', $newSubs[$uIdx])))
                    : (!empty($fButirArray) ? [] : ($subBidangId ? [(int)$subBidangId] : []));
                $fSubsJson = json_encode($fSubArray);

                $stmtInsF->execute([
                    $newId, $uFile['file_name'], $uFile['file_path'], $uFile['file_size'], $uFile['file_extension'],
                    $uFile['narasi'] ?? null, $fSubsJson, $sortOrder++,
                    $fIsLimVal, $fPLimVal, $fCanDlVal
                ]);
                $newFileId = (int)$this->db->lastInsertId();
                sync_file_standards_dual($this->db, $newFileId, $fSubArray, $fButirArray);
                if (!empty($fSubArray)) {
                    $allDocSubIds = array_merge($allDocSubIds, $fSubArray);
                }
                if (!empty($fButirArray)) {
                    $allDocButirIds = array_merge($allDocButirIds, $fButirArray);
                }
            }
        }

        $allDocButirIds = array_values(array_unique(array_filter(array_map('intval', $allDocButirIds))));
        if (!empty($allDocButirIds)) {
            $derivedCreateFinal = derive_standards_from_butir_ids($this->db, $allDocButirIds);
            $allDocSubIds = array_merge($allDocSubIds, $derivedCreateFinal['sub_bidang_ids']);
        }
        $allDocSubIds = array_values(array_unique(array_filter(array_map('intval', $allDocSubIds))));
        if (empty($allDocSubIds) && !empty($subBidangId)) {
            $allDocSubIds = [(int)$subBidangId];
        }

        // Sinkronisasi seluruh sub bidang & butir standar ke dokumen induk
        sync_document_standards_dual($this->db, $newId, $allDocSubIds, $allDocButirIds);

        AuditLogger::log('CREATE', 'Dokumen PPEPP', (string)$newId, $namaDokumen, null, [
            'nama' => $namaDokumen,
            'siklus' => $siklus,
            'bidang_id' => $bidangId,
            'sub_bidang_id' => $subBidangId,
            'jenis' => $jenisUpload,
            'status_review' => $statusReview,
            'files_count' => count($uploadedFilesList),
            'public_page_limit' => $publicPageLimit,
            'can_download_public' => $canDownloadPublic
        ], $this->prodiId, $this->prodi['nama_prodi']);

        if ($isDraft) {
            Auth::setFlash('success', "Dokumen '{$namaDokumen}' berhasil disimpan sebagai draf.");
            redirect('prodi/draft');
        } else {
            Auth::setFlash('success', "Dokumen mutu '{$namaDokumen}' berhasil diunggah dan diajukan ke GPM Fakultas (" . ($jenisUpload === 'file' ? count($uploadedFilesList) . ' berkas file' : 'Link Google Drive') . ").");
            redirect('prodi/dokumen');
        }
    }

    /**
     * Soft Delete Dokumen (Sesuai instruksi khusus: Jangan langsung dihapus permanen, masuk ke riwayat/arsip)
     */
    public function softDeleteDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND prodi_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id, $this->prodiId]);
        $doc = $stmt->fetch();

        if ($doc) {
            $stmtDel = $this->db->prepare("UPDATE ppepp_documents SET deleted_at = NOW() WHERE id = ?");
            $stmtDel->execute([$id]);

            AuditLogger::log('DELETE', 'Dokumen PPEPP', (string)$id, $doc['nama_dokumen'], $doc, ['status' => 'soft_deleted'], $this->prodiId, $this->prodi['nama_prodi']);
            Auth::setFlash('warning', "Dokumen '{$doc['nama_dokumen']}' telah dipindahkan ke riwayat arsip (Soft Delete).");
        }

        redirect('prodi/dokumen');
    }

    /**
     * Restore Dokumen Terhapus dari Arsip
     */
    public function restoreDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND prodi_id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id, $this->prodiId]);
        $doc = $stmt->fetch();

        if ($doc) {
            $stmtRest = $this->db->prepare("UPDATE ppepp_documents SET deleted_at = NULL WHERE id = ?");
            $stmtRest->execute([$id]);

            AuditLogger::log('RESTORE', 'Dokumen PPEPP', (string)$id, $doc['nama_dokumen'], null, ['status' => 'restored'], $this->prodiId, $this->prodi['nama_prodi']);
            Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' berhasil dipulihkan dari arsip.");
        }

        redirect('prodi/dokumen/arsip');
    }

    /**
     * Hapus Dokumen Secara Permanen dari Arsip (Hard Delete)
     */
    public function forceDeleteDocument(string $id): void {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND prodi_id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id, $this->prodiId]);
        $doc = $stmt->fetch();

        if ($doc) {
            // 1. Ambil seluruh file lampiran di ppepp_document_files
            $stmtFiles = $this->db->prepare("SELECT file_path FROM ppepp_document_files WHERE document_id = ?");
            $stmtFiles->execute([$id]);
            $files = $stmtFiles->fetchAll();

            foreach ($files as $f) {
                if (!empty($f['file_path'])) {
                    $realPath = ROOT_PATH . '/' . ltrim($f['file_path'], '/\\');
                    if (file_exists($realPath) && is_file($realPath)) {
                        @unlink($realPath);
                    }
                }
            }

            // 2. Berkas lama di ppepp_documents.file_path jika ada
            if (!empty($doc['file_path'])) {
                $legacyPath = ROOT_PATH . '/' . ltrim($doc['file_path'], '/\\');
                if (file_exists($legacyPath) && is_file($legacyPath)) {
                    @unlink($legacyPath);
                }
            }

            // 3. Hapus record file
            $this->db->prepare("DELETE FROM ppepp_document_files WHERE document_id = ?")->execute([$id]);

            // 4. Hapus data dokumen utama
            $this->db->prepare("DELETE FROM ppepp_documents WHERE id = ?")->execute([$id]);

            // 5. Catat ke audit trail
            AuditLogger::log(
                'DELETE',
                'Dokumen PPEPP (Permanen)',
                (string)$id,
                $doc['nama_dokumen'],
                $doc,
                null,
                $this->prodiId,
                $this->prodi['nama_prodi'] ?? null
            );

            Auth::setFlash('success', "Dokumen '{$doc['nama_dokumen']}' dan seluruh berkas lampirannya telah berhasil dihapus secara permanen.");
        } else {
            Auth::setFlash('danger', "Dokumen tidak ditemukan dalam arsip atau Anda tidak memiliki akses.");
        }

        redirect('prodi/dokumen/arsip');
    }

    /**
     * Tab Arsip Dokumen Terhapus (Soft Deleted Archive)
     */
    public function arsip(): void {
        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, u.name as uploader_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.prodi_id = ? AND d.deleted_at IS NOT NULL
            ORDER BY d.deleted_at DESC
        ");
        $stmt->execute([$this->prodiId]);
        $archivedDocs = $stmt->fetchAll();
        $this->attachFilesToDocs($archivedDocs);

        $this->render('admin_prodi/arsip', [
            'pageTitle' => 'Arsip Dokumen Terhapus',
            'prodi' => $this->prodi,
            'archivedDocs' => $archivedDocs
        ]);
    }

    /**
     * Kelola Profil Ketua Program Studi
     */
    public function kaprodi(): void {
        $this->render('admin_prodi/kaprodi', [
            'pageTitle' => 'Kelola Informasi Ketua Program Studi',
            'prodi' => $this->prodi
        ]);
    }

    public function saveKaprodi(): void {
        $namaKaprodi = trim($_POST['nama_kaprodi'] ?? '');
        $nidnKaprodi = trim($_POST['nidn_kaprodi'] ?? '');

        if (empty($namaKaprodi)) {
            Auth::setFlash('danger', 'Nama Ketua Program Studi wajib diisi.');
            redirect('prodi/kaprodi');
            return;
        }

        $stmtOld = $this->db->prepare("SELECT nama_kaprodi, nidn_kaprodi FROM prodis WHERE id = ?");
        $stmtOld->execute([$this->prodiId]);
        $oldData = $stmtOld->fetch();

        $stmt = $this->db->prepare("UPDATE prodis SET nama_kaprodi = ?, nidn_kaprodi = ? WHERE id = ?");
        $stmt->execute([$namaKaprodi, $nidnKaprodi, $this->prodiId]);

        AuditLogger::log('UPDATE', 'Profil Kaprodi', (string)$this->prodiId, $this->prodi['nama_prodi'], $oldData, [
            'nama_kaprodi' => $namaKaprodi,
            'nidn_kaprodi' => $nidnKaprodi
        ], $this->prodiId, $this->prodi['nama_prodi']);

        Auth::setFlash('success', 'Informasi Ketua Program Studi (Kaprodi) berhasil diperbarui.');
        redirect('prodi/kaprodi');
    }

    /**
     * Permohonan Izin Buka Akses Upload Dokumen ke LPM (Prodi)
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
                WHERE level = 'prodi' AND prodi_id = ? AND tahun_akademik = ? AND status = 'pending'
            ");
            $stmtPending->execute([$this->prodiId, $tahunAkademik]);
            if ($stmtPending->fetch()) {
                echo json_encode(['success' => true, 'message' => "Permohonan izin buka akses untuk Tahun Akademik {$tahunAkademik} sudah ada dalam antrean dan sedang menunggu tinjauan LPM."]);
                exit;
            }

            $stmt = $this->db->prepare("
                INSERT INTO upload_access_requests 
                (user_id, level, prodi_id, fakultas_id, tahun_akademik, alasan, status, created_at)
                VALUES (?, 'prodi', ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                Auth::id(),
                $this->prodiId,
                (int)($this->prodi['fakultas_id'] ?? 0),
                $tahunAkademik,
                $alasan
            ]);

            // Kirim notifikasi email ke TU LPM
            if (class_exists('MailHelper')) {
                $pemohonName = method_exists('Auth', 'name') ? Auth::name() : ($_SESSION['user_name'] ?? (Auth::user()['name'] ?? 'Kaprodi'));
                $pemohonRole = method_exists('Auth', 'roleName') ? Auth::roleName() : ($_SESSION['user_role'] ?? 'Kaprodi');
                MailHelper::sendUploadAccessRequestNotification([
                    'pemohon_name'   => $pemohonName,
                    'pemohon_role'   => $pemohonRole,
                    'pemohon_email'  => Auth::user()['email'] ?? '',
                    'unit_name'      => $this->prodi['nama_prodi'] ?? 'Program Studi',
                    'tahun_akademik' => $tahunAkademik,
                    'alasan'         => $alasan,
                    'level'          => 'prodi',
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
     * Tampilan Rapor Kinerja Mutu SPMI Program Studi (Diteruskan Resmi oleh GPM)
     */
    public function raporKinerja(): void {
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? 'Semua');
        $academicYears = UnitPerformanceCalculator::getAcademicYears($this->db);

        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'prodi', $this->prodiId, $tahunAkademik);

        $this->render('admin_prodi/rapor_kinerja', [
            'pageTitle'     => 'Rapor Kinerja Mutu SPMI - ' . $this->prodi['nama_prodi'],
            'prodi'         => $this->prodi,
            'academicYears' => $academicYears,
            'tahunAkademik' => $tahunAkademik,
            'perf'          => $perf
        ]);
    }

    /**
     * Cetak / Unduh Softfile PDF Rapor Kinerja Mutu Program Studi
     */
    public function cetakRaporKinerja(): void {
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? 'Semua');
        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'prodi', $this->prodiId, $tahunAkademik);

        $this->render('shared/rapor_kinerja_cetak', [
            'pageTitle' => 'Rapor Kinerja Mutu SPMI - ' . $perf['unit_name'],
            'perf'      => $perf,
            'isPrint'   => true
        ]);
    }
}
