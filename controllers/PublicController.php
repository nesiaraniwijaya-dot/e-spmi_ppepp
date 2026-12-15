<?php
/**
 * Public Controller (Guest / Read-Only Portal)
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../core/Controller.php';

class PublicController extends Controller {

    /**
     * 1. Halaman Utama: Daftar Fakultas UNIKA Soegijapranata
     */
    public function index(): void {
        // Fetch all fakultas with prodi count, doc count, and prodi list
        $stmt = $this->db->query("
            SELECT f.*, 
                   COUNT(DISTINCT p.id) as total_prodi,
                   COUNT(DISTINCT d.id) as total_dokumen,
                   GROUP_CONCAT(DISTINCT p.nama_prodi ORDER BY p.nama_prodi SEPARATOR '||') as prodi_names
            FROM fakultas f
            LEFT JOIN prodis p ON f.id = p.fakultas_id
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            GROUP BY f.id
            ORDER BY f.nama_fakultas ASC
        ");
        $fakultasList = $stmt->fetchAll();

        // Overall statistics
        $totalFakultas = count($fakultasList);
        $totalProdi = $this->db->query("SELECT COUNT(*) FROM prodis")->fetchColumn();
        $totalDokumen = $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn();

        // Count per cycle across university (excluding draft and non-approved)
        $cycleCounts = [
            'penetapan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='penetapan' AND deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn(),
            'pelaksanaan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='pelaksanaan' AND deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn(),
            'evaluasi' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='evaluasi' AND deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn(),
            'pengendalian' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='pengendalian' AND deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn(),
            'peningkatan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='peningkatan' AND deleted_at IS NULL AND status_review = 'sesuai'")->fetchColumn(),
        ];

        $this->render('public/home', [
            'pageTitle' => 'Portal SISTA 2',
            'activeNav' => 'home',
            'fakultasList' => $fakultasList,
            'totalFakultas' => $totalFakultas,
            'totalProdi' => $totalProdi,
            'totalDokumen' => $totalDokumen,
            'cycleCounts' => $cycleCounts
        ]);
    }

    /**
     * 2. Halaman Program Studi di Bawah Fakultas Terpilih
     */
    public function prodis(string $fakultasId): void {
        $stmtFak = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmtFak->execute([$fakultasId]);
        $fakultas = $stmtFak->fetch();

        if (!$fakultas) {
            Auth::setFlash('danger', 'Fakultas tidak ditemukan.');
            redirect('');
        }

        // Fetch all prodis under this fakultas with document statistics
        $stmtProdi = $this->db->prepare("
            SELECT p.*, 
                   COUNT(DISTINCT d.id) as total_dokumen,
                   SUM(CASE WHEN d.siklus = 'penetapan' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as count_p1,
                   SUM(CASE WHEN d.siklus = 'pelaksanaan' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as count_p2,
                   SUM(CASE WHEN d.siklus = 'evaluasi' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as count_e,
                   SUM(CASE WHEN d.siklus = 'pengendalian' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as count_p3,
                   SUM(CASE WHEN d.siklus = 'peningkatan' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as count_p4
            FROM prodis p
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            WHERE p.fakultas_id = ?
            GROUP BY p.id
            ORDER BY p.jenjang ASC, p.nama_prodi ASC
        ");
        $stmtProdi->execute([$fakultasId]);
        $prodiList = $stmtProdi->fetchAll();

        // Fetch fakultas-level PPEPP documents statistics
        $stmtFakDocs = $this->db->prepare("
            SELECT 
                COUNT(id) as total_dokumen,
                SUM(CASE WHEN siklus = 'penetapan' THEN 1 ELSE 0 END) as count_p1,
                SUM(CASE WHEN siklus = 'pelaksanaan' THEN 1 ELSE 0 END) as count_p2,
                SUM(CASE WHEN siklus = 'evaluasi' THEN 1 ELSE 0 END) as count_e,
                SUM(CASE WHEN siklus = 'pengendalian' THEN 1 ELSE 0 END) as count_p3,
                SUM(CASE WHEN siklus = 'peningkatan' THEN 1 ELSE 0 END) as count_p4
            FROM ppepp_documents
            WHERE fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NULL AND status_review = 'sesuai'
        ");
        $stmtFakDocs->execute([$fakultasId]);
        $fakultasDocStats = $stmtFakDocs->fetch() ?: [
            'total_dokumen' => 0, 'count_p1' => 0, 'count_p2' => 0, 'count_e' => 0, 'count_p3' => 0, 'count_p4' => 0
        ];

        $this->render('public/prodi_list', [
            'pageTitle' => 'Program Studi - ' . $fakultas['nama_fakultas'],
            'activeNav' => 'home',
            'fakultas' => $fakultas,
            'fakultasDocStats' => $fakultasDocStats,
            'prodiList' => $prodiList
        ]);
    }

    /**
     * Helper: Attach files to documents array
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
     * 3. Halaman Dashboard PPEPP Publik Program Studi
     */
    public function ppepp(string $prodiId): void {
        // Fetch Prodi & Fakultas Details
        $stmt = $this->db->prepare("
            SELECT p.*, f.nama_fakultas, f.kode_fakultas, f.id as fak_id
            FROM prodis p
            JOIN fakultas f ON p.fakultas_id = f.id
            WHERE p.id = ?
        ");
        $stmt->execute([$prodiId]);
        $prodi = $stmt->fetch();

        if (!$prodi) {
            Auth::setFlash('danger', 'Program Studi tidak ditemukan.');
            redirect('');
        }

        // Fetch All Active Bidang Standar for Filtering (Scoped to University + This Faculty/Prodi)
        $fakId = (int)($prodi['fakultas_id'] ?? 0);
        $bidangList = $this->db->query("
            SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$fakId}) OR (scope = 'prodi' AND prodi_id = {$prodiId}))
            ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC
        ")->fetchAll();

        // Fetch All Active Documents for this prodi (Excluding soft deleted, only approved by LPM)
        $stmtDocs = $this->db->prepare("
            SELECT d.*, b.nama_bidang, b.kode_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as uploader_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.prodi_id = ? AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            ORDER BY d.created_at DESC
        ");
        $stmtDocs->execute([$prodiId]);
        $allDocuments = $stmtDocs->fetchAll();

        $this->attachFilesToDocs($allDocuments);

        // Accurate statistics per cycle & bidang (single pass, zero duplication)
        $cycleStats = [
            'penetapan' => 0,
            'pelaksanaan' => 0,
            'evaluasi' => 0,
            'pengendalian' => 0,
            'peningkatan' => 0,
            'total' => 0
        ];
        $bidangStats = [];

        foreach ($allDocuments as $doc) {
            $siklus = $doc['siklus'];
            if (isset($cycleStats[$siklus])) {
                $cycleStats[$siklus]++;
                $cycleStats['total']++;
            }

            $bidangName = $doc['nama_bidang'] ?? 'Lainnya';
            $bidangStats[$bidangName] = ($bidangStats[$bidangName] ?? 0) + 1;
        }

        // Fetch fakultas details
        $fakultasId = (int)$prodi['fakultas_id'];
        $stmtFak = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmtFak->execute([$fakultasId]);
        $fakultas = $stmtFak->fetch();

        // Calculate total faculty documents count (only approved by LPM)
        $stmtFakCount = $this->db->prepare("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NULL AND status_review = 'sesuai'");
        $stmtFakCount->execute([$fakultasId]);
        $fakultas['total_dokumen'] = (int)$stmtFakCount->fetchColumn();

        // Fetch all prodis under the same fakultas with document counts for switcher
        $stmtProdis = $this->db->prepare("
            SELECT p.id, p.nama_prodi, p.jenjang, p.kode_prodi,
                   COUNT(d.id) as total_dokumen
            FROM prodis p
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            WHERE p.fakultas_id = ?
            GROUP BY p.id
            ORDER BY p.jenjang ASC, p.nama_prodi ASC
        ");
        $stmtProdis->execute([$fakultasId]);
        $prodiList = $stmtProdis->fetchAll();

        $this->render('public/ppepp_dashboard', [
            'pageTitle' => 'Siklus PPEPP ' . $prodi['nama_prodi'],
            'activeNav' => 'home',
            'prodi' => $prodi,
            'fakultas' => $fakultas,
            'prodiList' => $prodiList,
            'bidangList' => $bidangList,
            'allDocuments' => $allDocuments,
            'cycleStats' => $cycleStats,
            'bidangStats' => $bidangStats
        ]);
    }

    /**
     * 3b. Halaman Dashboard PPEPP Publik Tingkat Fakultas (Dekanat)
     */
    public function fakultasPpepp(string $fakultasId): void {
        $stmtFak = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmtFak->execute([$fakultasId]);
        $fakultas = $stmtFak->fetch();

        if (!$fakultas) {
            Auth::setFlash('danger', 'Fakultas tidak ditemukan.');
            redirect('');
        }

        $fId = (int)$fakultas['id'];

        // Calculate total faculty documents count (only approved by LPM)
        $stmtFakCount = $this->db->prepare("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = ? AND level = 'fakultas' AND deleted_at IS NULL AND status_review = 'sesuai'");
        $stmtFakCount->execute([$fId]);
        $fakultas['total_dokumen'] = (int)$stmtFakCount->fetchColumn();

        // Fetch All Active Bidang Standar for Filtering (Scoped to University + This Faculty)
        $bidangList = $this->db->query("
            SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$fId}))
            ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC
        ")->fetchAll();

        // Fetch All Active Faculty Documents (level = 'fakultas', only approved by LPM)
        $stmtDocs = $this->db->prepare("
            SELECT d.*, b.nama_bidang, b.kode_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, u.name as uploader_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE d.fakultas_id = ? AND d.level = 'fakultas' AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            ORDER BY d.created_at DESC
        ");
        $stmtDocs->execute([$fId]);
        $allDocuments = $stmtDocs->fetchAll();

        $this->attachFilesToDocs($allDocuments);

        // Accurate statistics per cycle & bidang (single pass, zero duplication)
        $cycleStats = [
            'penetapan' => 0,
            'pelaksanaan' => 0,
            'evaluasi' => 0,
            'pengendalian' => 0,
            'peningkatan' => 0,
            'total' => 0
        ];
        $bidangStats = [];

        foreach ($allDocuments as $doc) {
            $siklus = $doc['siklus'];
            if (isset($cycleStats[$siklus])) {
                $cycleStats[$siklus]++;
                $cycleStats['total']++;
            }

            $bidangName = $doc['nama_bidang'] ?? 'Lainnya';
            $bidangStats[$bidangName] = ($bidangStats[$bidangName] ?? 0) + 1;
        }

        // Fetch prodi list under this fakultas with document count for switcher
        $stmtProdis = $this->db->prepare("
            SELECT p.id, p.nama_prodi, p.jenjang, p.kode_prodi,
                   COUNT(d.id) as total_dokumen
            FROM prodis p
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            WHERE p.fakultas_id = ?
            GROUP BY p.id
            ORDER BY p.jenjang ASC, p.nama_prodi ASC
        ");
        $stmtProdis->execute([$fId]);
        $prodiList = $stmtProdis->fetchAll();

        $this->render('public/fakultas_ppepp', [
            'pageTitle' => 'Dokumen Mutu Dekanat - ' . $fakultas['nama_fakultas'],
            'activeNav' => 'home',
            'fakultas' => $fakultas,
            'bidangList' => $bidangList,
            'allDocuments' => $allDocuments,
            'cycleStats' => $cycleStats,
            'bidangStats' => $bidangStats,
            'prodiList' => $prodiList
        ]);
    }

    /**
     * 4. Halaman Repositori Dokumen Mutu Keseluruhan (Paginated per 50 dokumen)
     */
    public function allDocuments(): void {
        $bidangList = $this->db->query("SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar WHERE is_active = 1 ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC")->fetchAll();
        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();
        $prodiList = $this->db->query("SELECT id, nama_prodi, jenjang, fakultas_id FROM prodis ORDER BY nama_prodi ASC")->fetchAll();

        // Filter parameters
        $initialSiklus = isset($_GET['siklus']) ? strtolower(trim($_GET['siklus'])) : '';
        if (!in_array($initialSiklus, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $initialSiklus = '';
        }

        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $fakultas = isset($_GET['fakultas']) ? trim($_GET['fakultas']) : '';
        $prodi = isset($_GET['prodi']) ? (int)$_GET['prodi'] : 0;
        $bidang = isset($_GET['bidang']) ? (int)$_GET['bidang'] : 0;
        $subBidang = isset($_GET['sub_bidang']) ? (int)$_GET['sub_bidang'] : 0;
        $butir = isset($_GET['butir']) ? (int)$_GET['butir'] : 0;
        $tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';

        // Default pagination: 50 dokumen per page (sesuai request user)
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Base Query Builder (semua filter KECUALI siklus) agar jumlah tab per siklus real-time sesuai periode/filter aktif
        // HANYA dokumen yang telah disetujui LPM (status_review = 'sesuai') yang ditampilkan di portal publik
        $baseWhere = ["d.deleted_at IS NULL", "d.status_review = 'sesuai'"];
        $baseParams = [];

        // Pencarian teks pada nama dokumen, nomor dokumen, nama prodi, nama bidang
        if (!empty($search)) {
            $baseWhere[] = "(d.nama_dokumen LIKE :search1 OR d.nomor_dokumen LIKE :search2 OR p.nama_prodi LIKE :search3 OR b.nama_bidang LIKE :search4)";
            $searchVal = '%' . $search . '%';
            $baseParams[':search1'] = $searchVal;
            $baseParams[':search2'] = $searchVal;
            $baseParams[':search3'] = $searchVal;
            $baseParams[':search4'] = $searchVal;
        }

        // Filter Fakultas
        if ($fakultas === 'tingkat_fakultas') {
            $baseWhere[] = "(d.level = 'fakultas' OR d.prodi_id IS NULL OR d.prodi_id = 0)";
        } elseif (!empty($fakultas) && is_numeric($fakultas)) {
            $baseWhere[] = "(p.fakultas_id = :fakultas1 OR (d.prodi_id IS NULL AND d.fakultas_id = :fakultas2))";
            $baseParams[':fakultas1'] = (int)$fakultas;
            $baseParams[':fakultas2'] = (int)$fakultas;
        }

        // Filter Prodi
        if (!empty($prodi)) {
            $baseWhere[] = "d.prodi_id = :prodi";
            $baseParams[':prodi'] = $prodi;
        }

        // Filter Bidang / Standar / Kelompok / Butir (adaptif multi-standar)
        if ($bidang > 0 || $subBidang > 0 || $butir > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidang, $subBidang, $butir, true, 'pub');
            foreach ($stdFlt['clauses'] as $cl) {
                $baseWhere[] = $cl;
            }
            $baseParams = array_merge($baseParams, $stdFlt['params']);
        }

        // Filter Tahun Akademik (Periode)
        if (!empty($tahun)) {
            $baseWhere[] = "d.tahun_akademik = :tahun";
            $baseParams[':tahun'] = $tahun;
        }

        $baseWhereClause = implode(" AND ", $baseWhere);

        // Hitung statistik per siklus real-time sesuai periode & filter aktif
        $cycleCounts = [
            'penetapan' => 0,
            'pelaksanaan' => 0,
            'evaluasi' => 0,
            'pengendalian' => 0,
            'peningkatan' => 0
        ];
        $stmtCycles = $this->db->prepare("
            SELECT LOWER(TRIM(d.siklus)) as s, COUNT(*) as cnt
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            WHERE $baseWhereClause
            GROUP BY LOWER(TRIM(d.siklus))
        ");
        $stmtCycles->execute($baseParams);
        while ($row = $stmtCycles->fetch()) {
            $s = strtolower(trim($row['s'] ?? ''));
            if (isset($cycleCounts[$s])) {
                $cycleCounts[$s] = (int)$row['cnt'];
            }
        }
        $totalDokumen = array_sum($cycleCounts);
        $maxDocs = max(1, ...array_values($cycleCounts));

        // Terapkan filter siklus untuk daftar tabel utama
        $where = $baseWhere;
        $params = $baseParams;

        // STRICT SIKLUS PROTECTION: Ketika memilih siklus tertentu (contoh: penetapan),
        // query hanya mengizinkan dokumen siklus tersebut sehingga siklus lain tidak bocor
        if (!empty($initialSiklus)) {
            $where[] = "LOWER(TRIM(d.siklus)) = :siklus";
            $params[':siklus'] = $initialSiklus;
        }

        $whereClause = implode(" AND ", $where);

        // Hitung total data yang cocok dengan filter
        $countSql = "
            SELECT COUNT(*) 
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            WHERE $whereClause
        ";
        $stmtCount = $this->db->prepare($countSql);
        $stmtCount->execute($params);
        $filteredTotal = (int)$stmtCount->fetchColumn();

        $totalPages = max(1, (int)ceil($filteredTotal / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Ambil data hanya sejumlah $perPage (50 data)
        $sql = "
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, 
                   COALESCE(p.nama_prodi, 'Dekanat / Tingkat Fakultas') as nama_prodi, 
                   p.jenjang, 
                   COALESCE(f_prodi.nama_fakultas, f_doc.nama_fakultas) as nama_fakultas,
                   COALESCE(p.fakultas_id, d.fakultas_id) as computed_fakultas_id
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f_prodi ON p.fakultas_id = f_prodi.id
            LEFT JOIN fakultas f_doc ON d.fakultas_id = f_doc.id
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            WHERE $whereClause
            ORDER BY d.created_at DESC
            LIMIT $perPage OFFSET $offset
        ";
        $stmtDocs = $this->db->prepare($sql);
        $stmtDocs->execute($params);
        $documents = $stmtDocs->fetchAll();

        // Lampirkan berkas HANYA untuk 50 dokumen pada halaman ini (super cepat & hemat memori)
        $this->attachFilesToDocs($documents);

        $startNum = $filteredTotal > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $filteredTotal);

        // Jika request melalui AJAX, kembalikan respons JSON langsung
        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            require ROOT_PATH . '/views/public/all_documents_rows.php';
            $rowsHtml = ob_get_clean();

            echo json_encode([
                'success' => true,
                'html' => $rowsHtml,
                'page' => $page,
                'per_page' => $perPage,
                'total' => $filteredTotal,
                'total_pages' => $totalPages,
                'start_num' => $startNum,
                'end_num' => $endNum,
                'siklus' => $initialSiklus,
                'cycle_counts' => $cycleCounts,
                'total_all_cycles' => $totalDokumen
            ]);
            exit;
        }

        $this->render('public/all_documents', [
            'pageTitle' => 'Portal Repositori Dokumen Mutu',
            'activeNav' => 'dokumen',
            'bidangList' => $bidangList,
            'fakultasList' => $fakultasList,
            'prodiList' => $prodiList,
            'documents' => $documents,
            'cycleCounts' => $cycleCounts,
            'totalDokumen' => $totalDokumen,
            'maxDocs' => $maxDocs,
            'filteredTotal' => $filteredTotal,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'offset' => $offset,
            'startNum' => $startNum,
            'endNum' => $endNum,
            'initialSiklus' => $initialSiklus,
            'search' => $search,
            'fakultas' => $fakultas,
            'prodi' => $prodi,
            'bidang' => $bidang,
            'tahun' => $tahun
        ]);
    }
    /**
     * 5. Halaman Tentang PPEPP
     */
    public function about(): void {
        $this->render('public/about', [
            'pageTitle' => 'Tentang Siklus PPEPP SPMI',
            'activeNav' => 'tentang'
        ]);
    }

    /**
     * 6. API Publik: Ambil metadata satu dokumen mutu untuk auto-preview deep-linking
     */
    public function getDocumentJson(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        $docId = (int)$id;
        if ($docId <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID dokumen tidak valid']);
            exit;
        }

        $stmt = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang,
                   COALESCE(p.nama_prodi, 'Dekanat / Tingkat Fakultas') as nama_prodi,
                   COALESCE(f_prodi.nama_fakultas, f_doc.nama_fakultas) as nama_fakultas
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f_prodi ON p.fakultas_id = f_prodi.id
            LEFT JOIN fakultas f_doc ON d.fakultas_id = f_doc.id
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            WHERE d.id = ? AND d.deleted_at IS NULL AND d.status_review = 'sesuai'
            LIMIT 1
        ");
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan atau belum disetujui.']);
            exit;
        }

        $docsList = [$doc];
        $this->attachFilesToDocs($docsList);
        $doc = $docsList[0];

        $isUnikaUser = is_unika_user_logged_in();
        $files = $doc['files'] ?? [];
        $links = parse_external_links($doc['external_link'] ?? '');
        $firstFile = !empty($files) ? $files[0] : (!empty($doc['file_path']) ? build_legacy_file_entry($doc) : null);
        $firstLink = !empty($links) ? $links[0] : null;
        $isFirstLink = !$firstFile && (bool)$firstLink;

        $allFilesData = [];
        foreach ($files as $fIdx => $f) {
            $fm = get_portal_file_meta($f['file_path'] ?? '', $f['file_extension'] ?? '', $f['file_category'] ?? '');
            $fLim = $isUnikaUser ? 0 : ((isset($f['is_page_limited']) && (int)$f['is_page_limited'] === 0) ? 0 : (int)($f['public_page_limit'] ?? 1));
            $fDl = $isUnikaUser ? 1 : (int)($f['can_download_public'] ?? 0);
            $allFilesData[] = [
                'type' => 'file',
                'file_type' => $fm['type'],
                'file_ext' => $fm['ext'],
                'file_tag' => $fm['tag'],
                'icon' => $fm['icon'],
                'color_class' => $fm['color_class'],
                'name' => $f['file_name'] ?? ('Berkas ' . ($fIdx + 1)),
                'url' => base_url($f['file_path'] ?? ''),
                'narasi' => $f['narasi'] ?? '',
                'standar' => render_item_standar_badges($f, $doc, true),
                'size' => $f['file_size'] ?? '',
                'public_limit' => $fLim,
                'can_download' => $fDl,
            ];
        }
        if (empty($files) && $firstFile && !empty($firstFile['file_path'])) {
            $fm = get_portal_file_meta($firstFile['file_path'] ?? '', $firstFile['file_extension'] ?? '');
            $allFilesData[] = [
                'type' => 'file',
                'file_type' => $fm['type'],
                'file_ext' => $fm['ext'],
                'file_tag' => $fm['tag'],
                'icon' => $fm['icon'],
                'color_class' => $fm['color_class'],
                'name' => $firstFile['file_name'] ?? $doc['nama_dokumen'],
                'url' => base_url($firstFile['file_path']),
                'narasi' => '',
                'standar' => render_item_standar_badges($firstFile, $doc, true),
                'size' => $firstFile['file_size'] ?? '',
                'public_limit' => $isUnikaUser ? 0 : (int)($doc['public_page_limit'] ?? 1),
                'can_download' => $isUnikaUser ? 1 : (int)($doc['can_download_public'] ?? 0),
            ];
        }
        foreach ($links as $lIdx => $l) {
            $lDl = $isUnikaUser ? 1 : (int)($l['can_download_public'] ?? $doc['can_download_public'] ?? 0);
            $allFilesData[] = [
                'type' => 'link',
                'file_type' => 'link',
                'file_ext' => 'link',
                'file_tag' => 'GDrive',
                'icon' => 'fab fa-google-drive',
                'color_class' => 'text-primary',
                'name' => !empty($l['label']) ? $l['label'] : (!empty($l['narasi']) ? $l['narasi'] : ('Tautan GDrive ' . ($lIdx + 1))),
                'url' => $l['url'],
                'narasi' => $l['narasi'] ?? '',
                'standar' => render_item_standar_badges($l, $doc, true),
                'size' => '',
                'can_access' => ($isUnikaUser || $lDl === 1) ? 1 : 0,
                'can_download' => $lDl,
            ];
        }

        $meta = $firstFile
            ? get_portal_file_meta($firstFile['file_path'] ?? '', $firstFile['file_extension'] ?? '', $firstFile['file_category'] ?? '')
            : ['type' => 'link', 'ext' => 'link'];
        $firstLimit = $isUnikaUser ? 0 : ($firstFile
            ? ((isset($firstFile['is_page_limited']) && (int)$firstFile['is_page_limited'] === 0) ? 0 : (int)($firstFile['public_page_limit'] ?? $doc['public_page_limit'] ?? 1))
            : 1);
        $firstCanDl = $isUnikaUser ? 1 : ($firstFile
            ? (int)($firstFile['can_download_public'] ?? $doc['can_download_public'] ?? 0)
            : (int)($firstLink['can_download_public'] ?? $doc['can_download_public'] ?? 0));

        echo json_encode([
            'success' => true,
            'doc' => [
                'id' => $doc['id'],
                'nama_dokumen' => $doc['nama_dokumen'],
                'siklus' => $doc['siklus'] ?? '',
                'tahun_akademik' => $doc['tahun_akademik'] ?? '',
                'is_link' => $isFirstLink ? 1 : 0,
                'link_url' => $firstLink['url'] ?? '',
                'can_access' => ($isUnikaUser || $firstCanDl === 1) ? 1 : 0,
                'file_path' => ($firstFile && !empty($firstFile['file_path'])) ? base_url($firstFile['file_path']) : '',
                'file_name' => $firstFile ? ($firstFile['file_name'] ?? $doc['nama_dokumen']) : $doc['nama_dokumen'],
                'narasi' => $firstFile ? ($firstFile['narasi'] ?? '') : ($firstLink['narasi'] ?? ''),
                'standar_html' => render_item_standar_badges($firstFile ?: ($firstLink ?: []), $doc, true),
                'public_limit' => $firstLimit,
                'can_download' => $firstCanDl,
                'file_type' => $meta['type'],
                'file_ext' => $meta['ext'],
                'files' => $allFilesData,
                'all_files' => $allFilesData,
            ]
        ]);
        exit;
    }
}
