<?php
/**
 * Gugus Penjaminan Mutu (GPM) Controller
 * SPMI PPEPP UNIKA Soegijapranata
 * Bertanggung jawab mengelola dokumen PPEPP tingkat Fakultas dan Program Studi di bawahnya
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/AuditLogger.php';

class GpmController extends Controller {

    private int $fakultasId;
    private array $fakultas;
    private array $prodisList;

    public function __construct() {
        parent::__construct();
        Auth::requireRole(['gpm']);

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

        // Ambil daftar program studi yang berada di bawah naungan fakultas ini
        $stmtP = $this->db->prepare("SELECT * FROM prodis WHERE fakultas_id = ? ORDER BY jenjang ASC, nama_prodi ASC");
        $stmtP->execute([$this->fakultasId]);
        $this->prodisList = $stmtP->fetchAll() ?: [];
    }

    /**
     * Dashboard Gugus Penjaminan Mutu (GPM)
     */
    public function dashboard(): void {
        $prodiIds = array_column($this->prodisList, 'id');
        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';

        // Query Statistik Dokumen PPEPP (Gabungan Fakultas & Prodi di bawahnya)
        $scopeWhereSimple = "( fakultas_id = {$this->fakultasId} OR prodi_id IN ({$prodiIdPlaceholder}) )";
        $scopeWhereAlias  = "( d.fakultas_id = {$this->fakultasId} OR d.prodi_id IN ({$prodiIdPlaceholder}) )";

        $cycleStats = [
            'penetapan'    => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND siklus='penetapan' AND deleted_at IS NULL")->fetchColumn(),
            'pelaksanaan'  => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND siklus='pelaksanaan' AND deleted_at IS NULL")->fetchColumn(),
            'evaluasi'     => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND siklus='evaluasi' AND deleted_at IS NULL")->fetchColumn(),
            'pengendalian' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND siklus='pengendalian' AND deleted_at IS NULL")->fetchColumn(),
            'peningkatan'  => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND siklus='peningkatan' AND deleted_at IS NULL")->fetchColumn(),
            'total'        => 0,
            'arsip'        => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND deleted_at IS NOT NULL")->fetchColumn()
        ];
        $cycleStats['total'] = $cycleStats['penetapan'] + $cycleStats['pelaksanaan'] + $cycleStats['evaluasi'] + $cycleStats['pengendalian'] + $cycleStats['peningkatan'];

        // Statistik per status review (Mendukung alur bertingkat GPM -> LPM)
        $menungguGpmCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL")->fetchColumn();
        $menungguLpmCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'menunggu_review_lpm' AND deleted_at IS NULL")->fetchColumn();
        $revisiGpmCount   = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'revisi_gpm' AND deleted_at IS NULL")->fetchColumn();
        $revisiLpmCount   = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review IN ('revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $sesuaiCount      = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'sesuai' AND deleted_at IS NULL")->fetchColumn();
        $draftCount       = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'draft' AND deleted_at IS NULL")->fetchColumn();

        $reviewStats = [
            'menunggu_review_gpm' => $menungguGpmCount,
            'menunggu_review_lpm' => $menungguLpmCount,
            'revisi_gpm'          => $revisiGpmCount,
            'revisi_lpm'          => $revisiLpmCount,
            'perlu_perbaikan'     => $revisiGpmCount + $revisiLpmCount,
            'sudah_diperbaiki'    => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'sudah_diperbaiki' AND deleted_at IS NULL")->fetchColumn(),
            'belum_direview'      => $menungguGpmCount,
            'sesuai'              => $sesuaiCount,
            'draft'               => $draftCount,
        ];

        // Ringkasan Dokumen Tingkat Fakultas
        $fakultasDocCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE (fakultas_id = {$this->fakultasId} AND (level = 'fakultas' OR prodi_id IS NULL)) AND deleted_at IS NULL")->fetchColumn();
        $fakultasPendingCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE (fakultas_id = {$this->fakultasId} AND (level = 'fakultas' OR prodi_id IS NULL)) AND status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL")->fetchColumn();
        $fakultasPerbaikanCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE (fakultas_id = {$this->fakultasId} AND (level = 'fakultas' OR prodi_id IS NULL)) AND status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();

        // Ringkasan per Program Studi
        $stmtProdis = $this->db->prepare("
            SELECT p.*, 
                   COUNT(DISTINCT CASE WHEN d.deleted_at IS NULL THEN d.id END) as total_doc,
                   COUNT(DISTINCT CASE WHEN d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') AND d.deleted_at IS NULL THEN d.id END) as perbaikan_doc,
                   COUNT(DISTINCT CASE WHEN d.status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND d.deleted_at IS NULL THEN d.id END) as pending_review_doc,
                   COUNT(DISTINCT CASE WHEN d.status_review = 'draft' AND d.deleted_at IS NULL THEN d.id END) as draft_doc
            FROM prodis p 
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id 
            WHERE p.fakultas_id = ? 
            GROUP BY p.id 
            ORDER BY p.jenjang ASC, p.nama_prodi ASC
        ");
        $stmtProdis->execute([$this->fakultasId]);
        $prodiSummary = $stmtProdis->fetchAll();

        // Antrean Dokumen yang Menunggu Review GPM (Prioritas Utama GPM)
        $stmtPending = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas, u.name as uploader_name
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE {$scopeWhereAlias} AND d.status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND d.deleted_at IS NULL 
            ORDER BY FIELD(d.status_review, 'sudah_diperbaiki', 'menunggu_review_gpm', 'belum_direview'), d.updated_at DESC 
            LIMIT 10
        ");
        $stmtPending->execute();
        $pendingReviewDocs = $stmtPending->fetchAll();
        $this->attachFilesToDocs($pendingReviewDocs);

        // Dokumen yang dalam status revisi / perbaikan
        $stmtRevisi = $this->db->prepare("
            SELECT d.*, b.nama_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas, u.name as reviewer_name 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN users u ON COALESCE(d.reviewed_by, d.gpm_reviewed_by, d.lpm_reviewed_by) = u.id
            WHERE {$scopeWhereAlias} AND d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL 
            ORDER BY 
                GREATEST(
                    COALESCE(d.lpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                    COALESCE(d.updated_at, '1970-01-01 00:00:00')
                ) DESC, d.id DESC
            LIMIT 10
        ");
        $stmtRevisi->execute();
        $revisiDocs = $stmtRevisi->fetchAll();
        $this->attachFilesToDocs($revisiDocs);

        // Dokumen yang diunggah HARI INI
        $stmtRecent = $this->db->prepare("
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang 
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            WHERE {$scopeWhereAlias} AND d.deleted_at IS NULL AND DATE(d.created_at) = CURDATE()
            ORDER BY d.created_at DESC
        ");
        $stmtRecent->execute();
        $recentDocs = $stmtRecent->fetchAll();
        $this->attachFilesToDocs($recentDocs);

        $this->render('gpm/dashboard', [
            'pageTitle'              => 'Dashboard GPM ' . $this->fakultas['nama_fakultas'],
            'fakultas'               => $this->fakultas,
            'prodisList'             => $this->prodisList,
            'cycleStats'             => $cycleStats,
            'reviewStats'            => $reviewStats,
            'fakultasDocCount'       => $fakultasDocCount,
            'fakultasPendingCount'   => $fakultasPendingCount,
            'fakultasPerbaikanCount' => $fakultasPerbaikanCount,
            'prodiSummary'           => $prodiSummary,
            'pendingReviewDocs'      => $pendingReviewDocs,
            'revisiDocs'             => $revisiDocs,
            'recentDocs'             => $recentDocs
        ]);
    }

    /**
     * Halaman Khusus Rekapitulasi Gabungan Siklus PPEPP & Status Dokumen (Khusus Fakultas & Prodi Binaan GPM)
     */
    public function rekapitulasi(): void {
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? 'Semua');
        $targetType    = trim($_GET['target_type'] ?? 'all'); // 'all' | 'fakultas' | 'prodi'
        $searchQuery   = trim($_GET['q'] ?? '');
        $academicYears = UnitPerformanceCalculator::getAcademicYears($this->db);

        $rekap = $this->getRekapitulasiData($tahunAkademik);

        $this->render('gpm/rekapitulasi', [
            'pageTitle'       => 'Rekapitulasi Unit & Siklus PPEPP',
            'fakultas'        => $this->fakultas,
            'fakultasSummary' => $rekap['fakultasSummary'],
            'prodiSummaries'  => $rekap['prodiSummaries'],
            'academicYears'   => $academicYears,
            'currentTa'       => $tahunAkademik,
            'currentType'     => $targetType,
            'currentSearch'   => $searchQuery,
        ]);
    }

    /**
     * Helper: Menghitung rekapitulasi gabungan Matriks 5 Siklus PPEPP & Status Review untuk Dekanat & seluruh Prodi binaan
     */
    private function getRekapitulasiData(string $tahunAkademik = 'Semua'): array {
        $useTa = ($tahunAkademik !== '' && $tahunAkademik !== 'Semua' && $tahunAkademik !== 'all');
        $taJoinSql = $useTa ? " AND d.tahun_akademik = ?" : "";

        // 1. Rekapitulasi Tingkat Fakultas (Dekanat)
        $fakParams = $useTa ? [$tahunAkademik, $this->fakultasId] : [$this->fakultasId];
        $stmtFak = $this->db->prepare("
            SELECT f.id, f.kode_fakultas, f.nama_fakultas, f.nama_dekan,
                   COUNT(d.id) as total_dokumen_fakultas,
                   COUNT(DISTINCT CASE WHEN d.id IS NOT NULL AND d.cycle_id IS NOT NULL AND d.cycle_id > 0 THEN d.cycle_id END) as cycle_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'penetapan' THEN 1 ELSE 0 END) as p1_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'pelaksanaan' THEN 1 ELSE 0 END) as p2_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'evaluasi' THEN 1 ELSE 0 END) as e_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'pengendalian' THEN 1 ELSE 0 END) as p3_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'peningkatan' THEN 1 ELSE 0 END) as p4_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review IN ('menunggu_review_gpm', 'belum_direview', 'sudah_diperbaiki') THEN 1 ELSE 0 END) as menunggu_gpm_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND (d.status_review IN ('menunggu_review_gpm', 'belum_direview', 'sudah_diperbaiki')) THEN 1 ELSE 0 END) as perlu_review_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review = 'menunggu_review_lpm' THEN 1 ELSE 0 END) as menunggu_lpm_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') THEN 1 ELSE 0 END) as revisi_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai_count
            FROM fakultas f
            LEFT JOIN ppepp_documents d ON f.id = d.fakultas_id AND d.level = 'fakultas' AND d.deleted_at IS NULL AND d.status_review != 'draft'{$taJoinSql}
            WHERE f.id = ?
            GROUP BY f.id
        ");
        $stmtFak->execute($fakParams);
        $fakultasSummary = $stmtFak->fetch() ?: [
            'id' => $this->fakultasId,
            'kode_fakultas' => $this->fakultas['kode_fakultas'] ?? '',
            'nama_fakultas' => $this->fakultas['nama_fakultas'] ?? '',
            'nama_dekan' => $this->fakultas['nama_dekan'] ?? '-',
            'total_dokumen_fakultas' => 0,
            'cycle_count' => 0,
            'p1_count' => 0, 'p2_count' => 0, 'e_count' => 0, 'p3_count' => 0, 'p4_count' => 0,
            'menunggu_gpm_count' => 0,
            'perlu_review_count' => 0,
            'menunggu_lpm_count' => 0,
            'revisi_count' => 0,
            'sesuai_count' => 0
        ];

        // 2. Rekapitulasi Program Studi di bawah naungan Fakultas
        $prodiParams = $useTa ? [$tahunAkademik, $this->fakultasId] : [$this->fakultasId];
        $stmtProdi = $this->db->prepare("
            SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang, p.fakultas_id, f.nama_fakultas, f.kode_fakultas, p.nama_kaprodi,
                   COUNT(d.id) as total_dokumen,
                   COUNT(DISTINCT CASE WHEN d.id IS NOT NULL AND d.cycle_id IS NOT NULL AND d.cycle_id > 0 THEN d.cycle_id END) as cycle_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'penetapan' THEN 1 ELSE 0 END) as p1_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'pelaksanaan' THEN 1 ELSE 0 END) as p2_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'evaluasi' THEN 1 ELSE 0 END) as e_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'pengendalian' THEN 1 ELSE 0 END) as p3_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND LOWER(TRIM(d.siklus)) = 'peningkatan' THEN 1 ELSE 0 END) as p4_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review IN ('menunggu_review_gpm', 'belum_direview', 'sudah_diperbaiki') THEN 1 ELSE 0 END) as menunggu_gpm_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND (d.status_review IN ('menunggu_review_gpm', 'belum_direview', 'sudah_diperbaiki')) THEN 1 ELSE 0 END) as perlu_review_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review = 'menunggu_review_lpm' THEN 1 ELSE 0 END) as menunggu_lpm_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') THEN 1 ELSE 0 END) as revisi_count,
                   SUM(CASE WHEN d.id IS NOT NULL AND d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai_count
            FROM prodis p
            JOIN fakultas f ON p.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review != 'draft'{$taJoinSql}
            WHERE p.fakultas_id = ?
            GROUP BY p.id
            ORDER BY p.jenjang ASC, p.nama_prodi ASC
        ");
        $stmtProdi->execute($prodiParams);
        $prodiSummaries = $stmtProdi->fetchAll() ?: [];

        return [
            'fakultasSummary' => $fakultasSummary,
            'prodiSummaries'  => $prodiSummaries
        ];
    }

    /**
     * Daftar Dokumen Mutu PPEPP (Fakultas & Prodi)
     */
    public function documents(): void {
        $unitFilter   = trim($_GET['unit'] ?? 'all');
        $siklusFilter = trim($_GET['siklus'] ?? '');
        $bidangFilter    = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : 0;
        $subBidangFilter = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirFilter     = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $statusFilter    = trim($_GET['status_review'] ?? '');
        $tahunFilter  = trim($_GET['tahun_akademik'] ?? '');
        $search       = trim($_GET['search'] ?? $_GET['q'] ?? '');
        $perPage      = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        $prodiIds = array_column($this->prodisList, 'id');
        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';

        // Base WHERE dasar (tanpa filter siklus untuk tab counter real-time)
        $baseWhere = ["d.deleted_at IS NULL"];
        $baseParams = [];

        // Filter Kepemilikan Dokumen (Unit Scope)
        if ($unitFilter === 'fakultas') {
            $baseWhere[] = "(d.fakultas_id = ? AND (d.level = 'fakultas' OR d.prodi_id IS NULL))";
            $baseParams[] = $this->fakultasId;
        } elseif (is_numeric($unitFilter) && in_array((int)$unitFilter, $prodiIds)) {
            $baseWhere[] = "d.prodi_id = ?";
            $baseParams[] = (int)$unitFilter;
        } else {
            // All: Tingkat Fakultas ATAU Seluruh Prodi di bawah fakultas ini
            $baseWhere[] = "(d.fakultas_id = ? OR d.prodi_id IN ({$prodiIdPlaceholder}))";
            $baseParams[] = $this->fakultasId;
        }

        if ($bidangFilter || $subBidangFilter > 0 || $butirFilter > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidangFilter, $subBidangFilter, $butirFilter);
            foreach ($stdFlt['clauses'] as $cl) {
                $baseWhere[] = $cl;
            }
            $baseParams = array_merge($baseParams, $stdFlt['params']);
        }

        if ($statusFilter) {
            if ($statusFilter === 'menunggu_review_gpm' || $statusFilter === 'belum_direview') {
                $baseWhere[] = "d.status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview')";
            } elseif ($statusFilter === 'revisi_gpm') {
                $baseWhere[] = "d.status_review = 'revisi_gpm'";
            } elseif ($statusFilter === 'menunggu_review_lpm') {
                $baseWhere[] = "d.status_review = 'menunggu_review_lpm'";
            } elseif ($statusFilter === 'revisi_lpm') {
                $baseWhere[] = "d.status_review IN ('revisi_lpm', 'perlu_perbaikan')";
            } elseif ($statusFilter === 'perlu_perbaikan') {
                $baseWhere[] = "d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan')";
            } elseif (in_array($statusFilter, ['draft', 'sesuai', 'sudah_diperbaiki'])) {
                $baseWhere[] = "d.status_review = ?";
                $baseParams[] = $statusFilter;
            }
        }

        if ($tahunFilter) {
            $baseWhere[] = "d.tahun_akademik = ?";
            $baseParams[] = $tahunFilter;
        }

        if ($search) {
            $baseWhere[] = "(d.nama_dokumen LIKE ? OR d.nomor_dokumen LIKE ? OR d.deskripsi LIKE ? OR b.nama_bidang LIKE ? OR p.nama_prodi LIKE ?)";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
            $baseParams[] = "%{$search}%";
        }

        $baseWhereClause = implode(" AND ", $baseWhere);
        $cycleCounts = $this->getSiklusCountsByWhere(
            "FROM ppepp_documents d LEFT JOIN bidang_standar b ON d.bidang_id = b.id LEFT JOIN prodis p ON d.prodi_id = p.id",
            $baseWhereClause,
            $baseParams
        );
        $totalAllCycles = array_sum($cycleCounts);
        $siklusCounts = array_merge(['all' => $totalAllCycles], $cycleCounts);

        $where = $baseWhere;
        $params = $baseParams;
        if ($siklusFilter && in_array($siklusFilter, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = ?";
            $params[] = strtolower($siklusFilter);
        }

        $whereClause = implode(" AND ", $where);

        // Count total
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*)
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            WHERE {$whereClause}
        ");
        $stmtCount->execute($params);
        $totalFiltered = (int)$stmtCount->fetchColumn();

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Ambil data per halaman
        $sql = "
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas, u.name as reviewer_name,
                   up.name as uploader_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN users u ON COALESCE(d.reviewed_by, d.gpm_reviewed_by, d.lpm_reviewed_by) = u.id
            LEFT JOIN users up ON d.user_id = up.id
            WHERE {$whereClause}
            ORDER BY 
                CASE 
                    WHEN d.status_review IN ('sudah_diperbaiki', 'menunggu_review_gpm', 'belum_direview') THEN 0
                    WHEN d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') THEN 1
                    WHEN d.status_review = 'menunggu_review_lpm' THEN 2
                    ELSE 3
                END, d.updated_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();
        $this->attachFilesToDocs($documents);
        $this->attachRelatedCycleInfo($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $no = $startNum;
            require ROOT_PATH . '/views/gpm/documents_rows.php';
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

        // Ambil daftar bidang/standar untuk dropdown filter
        $bidangList = $this->db->query("
            SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar
            WHERE is_active = 1
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$this->fakultasId}) OR scope = 'prodi')
            ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC
        ")->fetchAll();

        // Hitung dokumen notifikasi aksi dalam lingkup GPM
        $scopeWhereSimple = "( fakultas_id = {$this->fakultasId} OR prodi_id IN ({$prodiIdPlaceholder}) )";
        $gpmPendingReviewCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') AND deleted_at IS NULL")->fetchColumn();
        $gpmWaitingLpmCount    = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'menunggu_review_lpm' AND deleted_at IS NULL")->fetchColumn();
        $gpmRevisiGpmCount     = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'revisi_gpm' AND deleted_at IS NULL")->fetchColumn();
        $gpmRevisiLpmCount     = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review IN ('revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $gpmPerluCount         = $gpmRevisiGpmCount + $gpmRevisiLpmCount;
        $gpmSesuaiCount        = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'sesuai' AND deleted_at IS NULL")->fetchColumn();
        $gpmDraftCount         = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhereSimple} AND status_review = 'draft' AND deleted_at IS NULL")->fetchColumn();

        $this->render('gpm/documents', [
            'pageTitle'              => 'Review Dokumen Mutu PPEPP | GPM ' . $this->fakultas['nama_fakultas'],
            'fakultas'               => $this->fakultas,
            'prodisList'             => $this->prodisList,
            'documents'              => $documents,
            'siklusCounts'           => $siklusCounts,
            'bidangList'             => $bidangList,
            'unitFilter'             => $unitFilter,
            'siklusFilter'           => $siklusFilter,
            'bidangFilter'           => $bidangFilter,
            'statusFilter'           => $statusFilter,
            'tahunFilter'            => $tahunFilter,
            'search'                 => $search,
            'gpmPendingReviewCount'  => $gpmPendingReviewCount,
            'gpmWaitingLpmCount'     => $gpmWaitingLpmCount,
            'gpmRevisiGpmCount'      => $gpmRevisiGpmCount,
            'gpmRevisiLpmCount'      => $gpmRevisiLpmCount,
            'gpmPerluCount'          => $gpmPerluCount,
            'gpmSesuaiCount'         => $gpmSesuaiCount,
            'gpmDraftCount'          => $gpmDraftCount,
            'page'                   => $page,
            'perPage'                => $perPage,
            'totalFiltered'          => $totalFiltered,
            'totalPages'             => $totalPages,
            'startNum'               => $startNum,
            'endNum'                 => $endNum
        ]);
    }

    /**
     * Submit Review Dokumen oleh GPM
     * Alur: Dokumen Prodi/Fakultas -> Direview GPM -> Jika Sesuai, Diteruskan ke LPM -> Jika Belum, Minta Revisi ke Pengunggah
     */
    public function submitReview(): void {
        $docId         = !empty($_POST['document_id']) ? (int)$_POST['document_id'] : (!empty($_POST['id']) ? (int)$_POST['id'] : 0);
        $statusReview  = trim($_POST['status_review'] ?? '');
        $catatanReview = trim($_POST['catatan_review'] ?? '');
        $redirectUrl   = trim($_POST['redirect_to'] ?? 'gpm/dokumen');
        $isAjax        = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        // Validasi Status Keputusan Review GPM:
        // 1. 'menunggu_review_lpm' : Rekomendasikan / Teruskan ke Review LPM
        // 2. 'revisi_gpm'          : Kembalikan ke Prodi / Fakultas untuk direvisi
        $allowedStatuses = ['menunggu_review_lpm', 'revisi_gpm'];
        if (!$docId || !in_array($statusReview, $allowedStatuses)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Keputusan review dokumen tidak valid.']);
                exit;
            }
            Auth::setFlash('danger', 'Keputusan review dokumen tidak valid.');
            redirect($redirectUrl);
            return;
        }

        // Pastikan dokumen ada dan dalam ruang lingkup fakultas / prodi binaan GPM
        $doc = $this->findDocWithScope($docId);
        if (!$doc) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan atau di luar wewenang review GPM fakultas Anda.']);
                exit;
            }
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau di luar wewenang review GPM fakultas Anda.');
            redirect($redirectUrl);
            return;
        }

        // Dokumen yang berstatus sedang diperbaiki unit tidak dapat di-review ulang sebelum unit mengunggah revisi
        if ($doc['status_review'] === 'revisi_gpm') {
            $msg = 'Dokumen ini sedang dalam perbaikan oleh unit sasaran. Menunggu unit mengunggah revisi terbaru sebelum dapat di-review kembali.';
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            Auth::setFlash('warning', $msg);
            redirect($redirectUrl);
            return;
        }

        if ($statusReview === 'revisi_gpm' && empty($catatanReview)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Catatan / rekomendasi perbaikan wajib diisi jika meminta revisi dokumen.']);
                exit;
            }
            Auth::setFlash('danger', 'Catatan / rekomendasi perbaikan wajib diisi jika meminta revisi dokumen.');
            redirect($redirectUrl);
            return;
        }

        $reviewerId           = Auth::id() ?: 0;
        $officialReviewerName = 'GPM ' . ($this->fakultas['nama_fakultas'] ?? 'Fakultas');
        $oldStatus            = $doc['status_review'];
        $finalStatus          = $statusReview;
        $tahapReview          = ($statusReview === 'menunggu_review_lpm') ? 'lpm' : 'gpm';
        $finalCatatan         = ($statusReview === 'menunggu_review_lpm')
            ? ($catatanReview ?: 'Disetujui oleh GPM tingkat Fakultas dan diteruskan ke LPM untuk review akhir.')
            : $catatanReview;

        try {
            $this->db->beginTransaction();

            // 1. Update Dokumen PPEPP
            $stmtUpdate = $this->db->prepare("
                UPDATE ppepp_documents 
                SET status_review = ?,
                    tahap_review = ?,
                    catatan_review = ?,
                    gpm_reviewed_by = ?,
                    gpm_reviewed_at = NOW(),
                    gpm_catatan = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpdate->execute([
                $finalStatus,
                $tahapReview,
                $finalCatatan,
                $reviewerId,
                $finalCatatan,
                $reviewerId,
                $docId
            ]);

            // 2. Catat Riwayat Review ke ppepp_document_reviews
            $stmtLog = $this->db->prepare("
                INSERT INTO ppepp_document_reviews 
                (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
                VALUES (?, ?, 'gpm', ?, 'gpm', ?, ?, ?, NOW())
            ");
            $stmtLog->execute([
                $docId,
                $reviewerId,
                $officialReviewerName,
                $oldStatus,
                $finalStatus,
                $finalCatatan
            ]);

            // 2b. Jika status 'revisi_gpm', catat juga tracking revisi untuk unit pengunggah
            if ($finalStatus === 'revisi_gpm') {
                $this->recordRevisionTracking($doc, $reviewerId, $officialReviewerName, $finalCatatan);
            }

            // 3. Catat ke Audit Logger
            $unitName = ($doc['level'] === 'fakultas')
                ? ($this->fakultas['nama_fakultas'] ?? 'Dekanat Fakultas')
                : 'Program Studi';
            AuditLogger::log('UPDATE', 'Review Dokumen GPM', (string)$docId, $doc['nama_dokumen'], $doc, [
                'status_review'  => $finalStatus,
                'tahap_review'   => $tahapReview,
                'catatan_review' => $finalCatatan,
                'reviewer_role'  => 'gpm',
                'reviewer'       => $officialReviewerName,
                'verifikator'    => Auth::user()['name'] ?? 'Petugas GPM'
            ], (int)($doc['prodi_id'] ?? 0), $unitName);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[GpmController::submitReview] Error: ' . $e->getMessage());
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem saat menyimpan review: ' . $e->getMessage()]);
                exit;
            }
            Auth::setFlash('danger', 'Terjadi kesalahan sistem saat menyimpan keputusan review.');
            redirect($redirectUrl);
            return;
        }

        $msgSuccess = ($finalStatus === 'menunggu_review_lpm')
            ? "Dokumen '{$doc['nama_dokumen']}' telah berhasil disetujui oleh GPM dan diteruskan ke antrean review LPM."
            : "Dokumen '{$doc['nama_dokumen']}' dikembalikan dengan catatan perbaikan untuk ditindaklanjuti oleh unit pengunggah.";

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => $msgSuccess,
                'status'  => $finalStatus
            ]);
            exit;
        }

        if ($finalStatus === 'menunggu_review_lpm') {
            Auth::setFlash('success', $msgSuccess);
        } else {
            Auth::setFlash('warning', $msgSuccess);
        }

        redirect($redirectUrl);
    }

    /**
     * Meneruskan Catatan Evaluasi dari LPM ke Unit Pengunggah (Prodi / Dekanat).
     * Melakukan masking: catatan dan reviewer diposisikan murni atas nama GPM Fakultas,
     * menyembunyikan deliberasi internal LPM dari akses langsung Prodi/Dekanat.
     */
    public function forwardLpmRevision(): void {
        $docId         = !empty($_POST['document_id']) ? (int)$_POST['document_id'] : (!empty($_POST['id']) ? (int)$_POST['id'] : 0);
        $catatanGpm    = trim($_POST['catatan_gpm'] ?? '');
        $redirectUrl   = trim($_POST['redirect_to'] ?? 'gpm/perbaikan');

        if (!$docId) {
            Auth::setFlash('danger', 'ID Dokumen tidak valid.');
            redirect($redirectUrl);
            return;
        }

        $doc = $this->findDocWithScope($docId);
        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau di luar wewenang review GPM fakultas Anda.');
            redirect($redirectUrl);
            return;
        }

        if (empty($catatanGpm)) {
            Auth::setFlash('danger', 'Arahan perbaikan resmi GPM wajib diisi sebelum diteruskan ke unit sasaran.');
            redirect($redirectUrl ?: 'gpm/perbaikan');
            return;
        }

        // Guard idempotensi: cegah duplikasi record jika tombol Teruskan terklik dua kali dalam rentang singkat
        $gpmTs = !empty($doc['gpm_reviewed_at']) ? strtotime($doc['gpm_reviewed_at']) : 0;
        if (($doc['status_review'] ?? '') === 'revisi_gpm'
            && trim((string)($doc['gpm_catatan'] ?? '')) === $catatanGpm
            && $gpmTs > 0
            && (time() - $gpmTs) <= 15
        ) {
            Auth::setFlash('success', "Arahan perbaikan dokumen '{$doc['nama_dokumen']}' telah berhasil diteruskan ke unit sasaran atas nama GPM Fakultas.");
            redirect($redirectUrl ?: 'gpm/perbaikan');
            return;
        }

        $reviewerId           = Auth::id();
        $officialReviewerName = 'GPM ' . ($this->fakultas['nama_fakultas'] ?? 'Fakultas');
        $prevStatus           = $doc['status_review'] ?? 'revisi_lpm';

        // 1. Update Dokumen PPEPP: Status menjadi 'revisi_gpm', catatan resmi diupdate dengan arahan GPM
        $stmtUpdate = $this->db->prepare("
            UPDATE ppepp_documents 
            SET status_review = 'revisi_gpm',
                tahap_review = 'gpm',
                catatan_review = ?,
                gpm_catatan = ?,
                gpm_reviewed_by = ?,
                gpm_reviewed_at = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmtUpdate->execute([
            $catatanGpm,
            $catatanGpm,
            $reviewerId,
            $docId
        ]);

        // 2. Catat Riwayat Review ke ppepp_document_reviews atas nama GPM Fakultas
        $stmtLog = $this->db->prepare("
            INSERT INTO ppepp_document_reviews 
            (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
            VALUES (?, ?, 'gpm', ?, 'gpm', ?, 'revisi_gpm', ?, NOW())
        ");
        $stmtLog->execute([
            $docId,
            $reviewerId,
            $officialReviewerName,
            $prevStatus,
            $catatanGpm
        ]);

        // 3. Catat ke ppepp_document_revisions atas nama GPM untuk tracking unit pengunggah
        $this->recordRevisionTracking($doc, $reviewerId, $officialReviewerName, $catatanGpm);

        // 4. Audit Log
        $unitName = ($doc['level'] === 'fakultas')
            ? ($this->fakultas['nama_fakultas'] ?? 'Dekanat Fakultas')
            : 'Program Studi';
        AuditLogger::log('UPDATE', 'Teruskan Revisi GPM ke Unit', (string)$docId, $doc['nama_dokumen'], $doc, [
            'status_review'  => 'revisi_gpm',
            'tahap_review'   => 'gpm',
            'catatan_review' => $catatanGpm,
            'reviewer_role'  => 'gpm',
            'reviewer'       => $officialReviewerName,
            'verifikator'    => Auth::user()['name'] ?? 'Petugas GPM'
        ], (int)($doc['prodi_id'] ?? 0), $unitName);

        Auth::setFlash('success', "Arahan perbaikan dokumen '{$doc['nama_dokumen']}' telah berhasil diteruskan ke unit sasaran atas nama GPM Fakultas.");
        redirect($redirectUrl ?: 'gpm/perbaikan');
    }

    /**
     * Catat riwayat tracking revisi pada ppepp_document_revisions untuk unit pengunggah.
     */
    private function recordRevisionTracking(array $doc, int $reviewerId, string $reviewerName, string $catatan): void {
        try {
            $docId = (int)$doc['id'];
            $revNumberStmt = $this->db->prepare("SELECT COUNT(*) FROM ppepp_document_revisions WHERE document_id = ?");
            $revNumberStmt->execute([$docId]);
            $nextRevNumber = (int)$revNumberStmt->fetchColumn() + 1;

            $stmtInsRev = $this->db->prepare("
                INSERT INTO ppepp_document_revisions 
                (document_id, cycle_id, revisi_ke, reviewer_id, reviewer_name, reviewer_role, status_review, catatan_review, reviewed_at, created_at)
                VALUES (?, ?, ?, ?, ?, 'gpm', 'revisi_gpm', ?, NOW(), NOW())
            ");
            $stmtInsRev->execute([
                $docId,
                $doc['cycle_id'] ?? null,
                $nextRevNumber,
                $reviewerId,
                $reviewerName,
                $catatan
            ]);
        } catch (\Throwable $e) {
            // Abaikan jika tabel revisi belum tersedia
        }
    }

    /**
     * GPM tidak lagi mengelola pengunggahan dokumen mandiri.
     * Pengunggahan dilakukan oleh Dekanat Fakultas atau Program Studi binaan.
     */
    public function createDocument(): void {
        Auth::setFlash('info', 'GPM kini bertugas mereview dokumen mutu tingkat Fakultas dan Program Studi. Pengunggahan dokumen dilakukan langsung oleh Dekanat Fakultas atau Program Studi terkait.');
        redirect('gpm/dokumen');
    }

    public function editDocument(string $id): void {
        Auth::setFlash('info', 'GPM tidak memiliki izin mengedit dokumen. Untuk memberi arahan atau perbaikan, silakan gunakan tombol Review Dokumen.');
        redirect('gpm/dokumen');
    }

    /**
     * Simpan Dokumen (Dinonaktifkan untuk GPM)
     */
    public function saveDocument(): void {
        Auth::setFlash('info', 'GPM bertugas sebagai penelaah mutu dan tidak memiliki wewenang untuk mengunggah atau mengubah berkas dokumen.');
        redirect('gpm/dokumen');
        return;
    }


    /**
     * Halaman Monitoring Dokumen Revisi dalam Lingkup Fakultas & Prodi
     */
    public function perbaikan(): void {
        $unitFilter = trim($_GET['unit'] ?? 'all');
        $prodiIds = array_column($this->prodisList, 'id');
        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';

        $sql = "
            SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas, u.name as reviewer_name,
                   up.name as uploader_name
            FROM ppepp_documents d 
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id 
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id 
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN users u ON COALESCE(d.reviewed_by, d.gpm_reviewed_by, d.lpm_reviewed_by) = u.id
            LEFT JOIN users up ON d.user_id = up.id
            WHERE d.status_review IN ('menunggu_review_gpm', 'belum_direview', 'revisi_gpm', 'revisi_lpm', 'perlu_perbaikan', 'sudah_diperbaiki') AND d.deleted_at IS NULL
        ";
        $params = [];

        if ($unitFilter === 'fakultas') {
            $sql .= " AND d.fakultas_id = ? AND (d.level = 'fakultas' OR d.prodi_id IS NULL)";
            $params[] = $this->fakultasId;
        } elseif (is_numeric($unitFilter) && in_array((int)$unitFilter, $prodiIds)) {
            $sql .= " AND d.prodi_id = ?";
            $params[] = (int)$unitFilter;
        } else {
            $sql .= " AND ( (d.fakultas_id = ? AND (d.level = 'fakultas' OR d.prodi_id IS NULL)) OR d.prodi_id IN ({$prodiIdPlaceholder}) )";
            $params[] = $this->fakultasId;
        }

        $sql .= " ORDER BY 
            GREATEST(
                COALESCE(d.lpm_reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(d.gpm_reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(d.reviewed_at, '1970-01-01 00:00:00'),
                COALESCE(d.updated_at, '1970-01-01 00:00:00'),
                COALESCE(d.created_at, '1970-01-01 00:00:00')
            ) DESC, d.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $revisiDocs = $stmt->fetchAll();
        $this->attachFilesToDocs($revisiDocs);

        // Segmentasi dokumen berjenjang:
        // 1. Dokumen yang menunggu review awal GPM
        $menungguGpmDocs = array_values(array_filter($revisiDocs, fn($d) => in_array($d['status_review'] ?? '', ['menunggu_review_gpm', 'belum_direview'])));
        // 2. Dokumen yang baru dikembalikan LPM dan menunggu GPM meneruskannya ke unit
        $lpmRevisiDocs = array_values(array_filter($revisiDocs, fn($d) => in_array($d['status_review'] ?? '', ['revisi_lpm', 'perlu_perbaikan'])));
        // 3. Dokumen yang sudah diteruskan GPM dan sedang dalam pengerjaan oleh unit sasaran
        $unitRevisiDocs = array_values(array_filter($revisiDocs, fn($d) => ($d['status_review'] ?? '') === 'revisi_gpm'));
        // 4. Dokumen hasil revisi dari unit yang siap ditelaah ulang oleh GPM
        $sudahDocs = array_values(array_filter($revisiDocs, fn($d) => ($d['status_review'] ?? '') === 'sudah_diperbaiki'));
        // 5. Seluruh dokumen dalam cakupan perlu tindakan
        $perluDocs = array_values(array_filter($revisiDocs, fn($d) => in_array($d['status_review'] ?? '', ['menunggu_review_gpm', 'belum_direview', 'revisi_lpm', 'revisi_gpm', 'perlu_perbaikan'])));

        // Hitung statistik ringkas perbaikan
        $scopeWhere = "( (fakultas_id = {$this->fakultasId} AND level = 'fakultas') OR prodi_id IN ({$prodiIdPlaceholder}) )";
        $totalMenungguGpm = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhere} AND status_review IN ('menunggu_review_gpm', 'belum_direview') AND deleted_at IS NULL")->fetchColumn();
        $totalRevisiGpm = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhere} AND status_review = 'revisi_gpm' AND deleted_at IS NULL")->fetchColumn();
        $totalRevisiLpm = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhere} AND status_review IN ('revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $totalSudah     = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE {$scopeWhere} AND status_review = 'sudah_diperbaiki' AND deleted_at IS NULL")->fetchColumn();
        $totalPerlu     = $totalRevisiGpm + $totalRevisiLpm;

        $fakultasPerlu = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE fakultas_id = {$this->fakultasId} AND level = 'fakultas' AND status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $prodiPerlu    = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE prodi_id IN ({$prodiIdPlaceholder}) AND level = 'prodi' AND status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();

        $this->render('gpm/perbaikan', [
            'pageTitle'         => 'Monitoring Dokumen Revisi | GPM ' . $this->fakultas['nama_fakultas'],
            'fakultas'          => $this->fakultas,
            'prodisList'        => $this->prodisList,
            'revisiDocs'        => $revisiDocs,
            'menungguGpmDocs'   => $menungguGpmDocs,
            'lpmRevisiDocs'     => $lpmRevisiDocs,
            'unitRevisiDocs'    => $unitRevisiDocs,
            'sudahDocs'         => $sudahDocs,
            'perluDocs'         => $perluDocs,
            'unitFilter'        => $unitFilter,
            'totalPerlu'        => $totalPerlu,
            'totalMenungguGpm'  => $totalMenungguGpm,
            'totalRevisiGpm'    => $totalRevisiGpm,
            'totalRevisiLpm'    => $totalRevisiLpm,
            'totalSudah'        => $totalSudah,
            'fakultasPerlu'     => $fakultasPerlu,
            'prodiPerlu'        => $prodiPerlu
        ]);
    }

    /**
     * Draf dokumen dikelola langsung oleh unit pengunggah (Dekanat & Prodi).
     */
    public function draft(): void {
        Auth::setFlash('info', 'Menu draf dokumen dikelola langsung oleh Dekanat dan Program Studi.');
        redirect('gpm/dokumen');
    }

    public function ajukanDraft(string $id): void {
        Auth::setFlash('info', 'Pengajuan draf dokumen dilakukan oleh pengunggah (Dekanat / Prodi).');
        redirect('gpm/dokumen');
    }

    public function arsip(): void {
        Auth::setFlash('info', 'Arsip dan riwayat dokumen terhapus dikelola oleh Dekanat dan Program Studi.');
        redirect('gpm/dokumen');
    }

    public function softDeleteDocument(string $id): void {
        Auth::setFlash('danger', 'GPM tidak memiliki wewenang untuk menghapus dokumen mutu.');
        redirect('gpm/dokumen');
    }

    public function restoreDocument(string $id): void {
        Auth::setFlash('danger', 'GPM tidak memiliki wewenang untuk memulihkan dokumen terhapus.');
        redirect('gpm/dokumen');
    }

    public function forceDeleteDocument(string $id): void {
        Auth::setFlash('danger', 'GPM tidak memiliki wewenang untuk menghapus dokumen secara permanen.');
        redirect('gpm/dokumen');
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Cek apakah dokumen berada dalam ruang lingkup fakultas GPM ini
     */
    private function findDocWithScope(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM ppepp_documents WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();
        if (!$doc) return null;
        return $this->isDocInScope($doc) ? $doc : null;
    }

    private function isDocInScope(array $doc): bool {
        // 1. Dokumen yang terasosiasi dengan fakultas GPM ini (baik tingkat fakultas maupun prodi di bawahnya)
        if ((int)($doc['fakultas_id'] ?? 0) === $this->fakultasId) {
            return true;
        }
        // 2. Dokumen tingkat Program Studi yang berada di bawah fakultas GPM ini
        $prodiIds = array_column($this->prodisList, 'id');
        if (!empty($doc['prodi_id']) && in_array((int)$doc['prodi_id'], $prodiIds)) {
            return true;
        }
        return false;
    }

    /**
     * Lampirkan berkas ke array dokumen
     */
    private function attachFilesToDocs(array &$documents): void {
        if (empty($documents)) return;
        $docIds = array_column($documents, 'id');
        if (empty($docIds)) return;

        $inClause = implode(',', array_fill(0, count($docIds), '?'));
        $stmt = $this->db->prepare("SELECT * FROM ppepp_document_files WHERE document_id IN ({$inClause}) ORDER BY sort_order ASC, id ASC");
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
            $d['files_count'] = count($d['files']);
        }
        unset($d);
    }

    /**
     * Mengajukan permohonan izin dispensasi buka akses upload ke LPM (GPM)
     */
    public function requestUploadAccess(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $tahunAkademik = normalize_tahun_akademik($input['tahun_akademik'] ?? '');
            $alasan = trim($input['alasan'] ?? '');
            $level = in_array($input['level'] ?? '', ['prodi', 'fakultas']) ? $input['level'] : 'fakultas';
            $prodiId = !empty($input['prodi_id']) ? (int)$input['prodi_id'] : null;

            if (empty($tahunAkademik)) {
                echo json_encode(['success' => false, 'message' => 'Tahun akademik yang diajukan wajib ditentukan.']);
                exit;
            }
            if (empty($alasan)) {
                echo json_encode(['success' => false, 'message' => 'Alasan permohonan izin buka akses wajib diisi.']);
                exit;
            }

            // Cek apakah permohonan pending sudah ada
            if ($level === 'prodi' && $prodiId) {
                $stmtPending = $this->db->prepare("
                    SELECT id FROM upload_access_requests 
                    WHERE level = 'prodi' AND prodi_id = ? AND tahun_akademik = ? AND status = 'pending'
                ");
                $stmtPending->execute([$prodiId, $tahunAkademik]);
            } else {
                $stmtPending = $this->db->prepare("
                    SELECT id FROM upload_access_requests 
                    WHERE level = 'fakultas' AND fakultas_id = ? AND tahun_akademik = ? AND status = 'pending'
                ");
                $stmtPending->execute([$this->fakultasId, $tahunAkademik]);
            }

            if ($stmtPending->fetch()) {
                echo json_encode(['success' => true, 'message' => "Permohonan izin buka akses untuk Tahun Akademik {$tahunAkademik} sudah ada dalam antrean dan sedang menunggu tinjauan LPM."]);
                exit;
            }

            $stmt = $this->db->prepare("
                INSERT INTO upload_access_requests 
                (user_id, level, prodi_id, fakultas_id, tahun_akademik, alasan, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                Auth::id(),
                $level,
                $level === 'prodi' ? $prodiId : null,
                $this->fakultasId,
                $tahunAkademik,
                $alasan
            ]);

            // Kirim notifikasi email ke TU LPM
            if (class_exists('MailHelper')) {
                $unitName = 'Fakultas';
                if ($level === 'prodi' && $prodiId) {
                    $pStmt = $this->db->prepare("SELECT nama_prodi FROM prodis WHERE id = ?");
                    $pStmt->execute([$prodiId]);
                    $unitName = $pStmt->fetchColumn() ?: 'Program Studi';
                } else {
                    $fStmt = $this->db->prepare("SELECT nama_fakultas FROM fakultas WHERE id = ?");
                    $fStmt->execute([$this->fakultasId]);
                    $unitName = $fStmt->fetchColumn() ?: 'Fakultas';
                }

                $pemohonName = method_exists('Auth', 'name') ? Auth::name() : ($_SESSION['user_name'] ?? (Auth::user()['name'] ?? 'GPM Fakultas'));
                $pemohonRole = method_exists('Auth', 'roleName') ? Auth::roleName() : ($_SESSION['user_role'] ?? 'GPM Fakultas');
                MailHelper::sendUploadAccessRequestNotification([
                    'pemohon_name'   => $pemohonName,
                    'pemohon_role'   => $pemohonRole,
                    'pemohon_email'  => Auth::user()['email'] ?? '',
                    'unit_name'      => $unitName,
                    'tahun_akademik' => $tahunAkademik,
                    'alasan'         => $alasan,
                    'level'          => $level,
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
     * Master Standar Mutu & Bidang (Khusus Fakultas & Prodi Binaan GPM)
     */
    public function masterStandar(): void {
        $prodiIds = array_column($this->prodisList, 'id');
        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';

        // 1. Ambil semua Bidang yang berlaku untuk Fakultas & Prodi ini (Universitas + Fakultas + Prodi)
        $bidangList = $this->db->query("
            SELECT b.*, 
                   f.nama_fakultas, p.nama_prodi, p.jenjang,
                   COUNT(DISTINCT d.id) as total_dokumen
            FROM bidang_standar b
            LEFT JOIN fakultas f ON b.fakultas_id = f.id
            LEFT JOIN prodis p ON b.prodi_id = p.id
            LEFT JOIN ppepp_documents d ON b.id = d.bidang_id AND d.deleted_at IS NULL AND d.status_review != 'draft' 
                 AND (d.fakultas_id = {$this->fakultasId} OR d.prodi_id IN ({$prodiIdPlaceholder}))
            WHERE (
                b.scope = 'universitas'
                OR (b.scope = 'fakultas' AND b.fakultas_id = {$this->fakultasId})
                OR (b.scope = 'prodi' AND b.prodi_id IN ({$prodiIdPlaceholder}))
            )
            GROUP BY b.id
            ORDER BY 
                CASE 
                    WHEN b.scope = 'fakultas' THEN 1
                    WHEN b.scope = 'prodi' THEN 2
                    ELSE 3
                END,
                b.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 2. Ambil semua Sub Bidang Standar (Universitas + Fakultas + Prodi)
        $subBidangList = $this->db->query("
            SELECT sb.*, b.nama_bidang, b.kode_bidang,
                   f.nama_fakultas, p.nama_prodi, p.jenjang,
                   COUNT(DISTINCT d.id) as total_dokumen
            FROM sub_bidang_standar sb
            JOIN bidang_standar b ON sb.bidang_id = b.id
            LEFT JOIN fakultas f ON sb.fakultas_id = f.id
            LEFT JOIN prodis p ON sb.prodi_id = p.id
            LEFT JOIN ppepp_documents d ON sb.id = d.sub_bidang_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
                 AND (d.fakultas_id = {$this->fakultasId} OR d.prodi_id IN ({$prodiIdPlaceholder}))
            WHERE (
                sb.scope = 'universitas'
                OR (sb.scope = 'fakultas' AND sb.fakultas_id = {$this->fakultasId})
                OR (sb.scope = 'prodi' AND sb.prodi_id IN ({$prodiIdPlaceholder}))
            )
            GROUP BY sb.id
            ORDER BY 
                CASE 
                    WHEN sb.scope = 'fakultas' THEN 1
                    WHEN sb.scope = 'prodi' THEN 2
                    ELSE 3
                END,
                sb.bidang_id ASC, sb.kode_sub_bidang ASC, sb.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Hitung statistik & group sub bidang ke masing-masing bidang induk + muat butir 2026+
        $butirRows = $this->db->query("
            SELECT bt.*, f.nama_fakultas, p.nama_prodi, p.jenjang,
                   COUNT(DISTINCT CASE WHEN d.id IS NOT NULL THEN d.id END) AS total_dokumen
            FROM standar_butir_items bt
            LEFT JOIN fakultas f ON bt.fakultas_id = f.id
            LEFT JOIN prodis p ON bt.prodi_id = p.id
            LEFT JOIN ppepp_document_butir db ON bt.id = db.butir_id
            LEFT JOIN ppepp_documents d ON db.document_id = d.id AND d.deleted_at IS NULL AND d.status_review != 'draft'
                 AND (d.fakultas_id = {$this->fakultasId} OR d.prodi_id IN ({$prodiIdPlaceholder}))
            WHERE (
                bt.scope = 'universitas'
                OR (bt.scope = 'fakultas' AND bt.fakultas_id = {$this->fakultasId})
                OR (bt.scope = 'prodi' AND bt.prodi_id IN ({$prodiIdPlaceholder}))
            )
            GROUP BY bt.id
            ORDER BY bt.bidang_id ASC, bt.sub_bidang_id ASC, bt.sort_order ASC, bt.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $butirBySub = [];
        foreach ($butirRows as $bt) {
            $butirBySub[(int)$bt['sub_bidang_id']][] = $bt;
        }

        $subByBidang = [];
        $statBidangFakultas = 0;
        $statStandarFakultas = 0;
        $statStandarProdi = 0;

        foreach ($subBidangList as $sb) {
            $sb['butir_items'] = $butirBySub[(int)$sb['id']] ?? [];
            $sb['total_butir'] = count($sb['butir_items']);
            $subByBidang[$sb['bidang_id']][] = $sb;
            if (($sb['scope'] ?? '') === 'fakultas') $statStandarFakultas++;
            elseif (($sb['scope'] ?? '') === 'prodi') $statStandarProdi++;
        }

        foreach ($bidangList as &$b) {
            $b['sub_bidang'] = $subByBidang[$b['id']] ?? [];
            $b['total_sub'] = count($b['sub_bidang']);
            $b['total_butir'] = array_sum(array_map(fn($s) => (int)($s['total_butir'] ?? 0), $b['sub_bidang']));
            if (($b['scope'] ?? '') === 'fakultas') $statBidangFakultas++;
        }
        unset($b);

        $this->render('gpm/master_standar', [
            'pageTitle'           => 'Master Standar & Bidang Mutu | GPM ' . $this->fakultas['nama_fakultas'],
            'fakultas'            => $this->fakultas,
            'prodisList'          => $this->prodisList,
            'bidangList'          => $bidangList,
            'subBidangList'       => $subBidangList,
            'activeTab'           => ($_GET['tab'] ?? '2026') === 'legacy' ? 'legacy' : '2026',
            'statBidangFakultas'  => $statBidangFakultas,
            'statStandarFakultas' => $statStandarFakultas,
            'statStandarProdi'    => $statStandarProdi
        ]);
    }

    /**
     * Simpan Tambah / Edit Bidang Standar Khusus oleh GPM
     */
    public function saveBidang(): void {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $namaBidang = trim($_POST['nama_bidang'] ?? '');
        $kodeBidang = strtoupper(trim($_POST['kode_bidang'] ?? ''));
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $scope = trim($_POST['scope'] ?? 'fakultas');
        $prodiId = !empty($_POST['prodi_id']) ? (int)$_POST['prodi_id'] : null;
        $versiSkema = (($_POST['versi_skema'] ?? '') === '2026') ? '2026' : 'legacy';
        $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        if ($namaBidang === '') {
            Auth::setFlash('danger', 'Nama Bidang Standar wajib diisi.');
            redirect('gpm/master-standar');
            return;
        }

        if (!in_array($scope, ['fakultas', 'prodi'])) {
            $scope = 'fakultas';
        }

        $prodiIds = array_column($this->prodisList, 'id');
        if ($scope === 'prodi' && (!in_array($prodiId, $prodiIds))) {
            Auth::setFlash('danger', 'Program Studi yang dipilih tidak valid atau berada di luar naungan fakultas Anda.');
            redirect('gpm/master-standar');
            return;
        }

        if ($scope === 'fakultas') {
            $prodiId = null;
        }

        if ($kodeBidang === '') {
            $prefix = $scope === 'fakultas' ? 'BF-' : 'BP-';
            $kodeBidang = $prefix . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $namaBidang), 0, 6)) . '-' . rand(10, 99);
        }

        if ($id) {
            $stmtCheck = $this->db->prepare("SELECT * FROM bidang_standar WHERE id = ?");
            $stmtCheck->execute([$id]);
            $existing = $stmtCheck->fetch();

            if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
                Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin mengubah Bidang Standar tingkat Universitas atau Fakultas lain.');
                redirect('gpm/master-standar');
                return;
            }

            $stmt = $this->db->prepare("
                UPDATE bidang_standar 
                SET nama_bidang = ?, kode_bidang = ?, deskripsi = ?, scope = ?, prodi_id = ?, is_active = ?, updated_at = NOW()
                WHERE id = ? AND fakultas_id = ?
            ");
            $stmt->execute([$namaBidang, $kodeBidang, $deskripsi, $scope, $prodiId, $isActive, $id, $this->fakultasId]);
            Auth::setFlash('success', "Bidang Standar \"{$namaBidang}\" berhasil diperbarui.");
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO bidang_standar (kode_bidang, nama_bidang, deskripsi, scope, fakultas_id, prodi_id, created_by_role, is_active, versi_skema, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'gpm', ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$kodeBidang, $namaBidang, $deskripsi, $scope, $this->fakultasId, $prodiId, $isActive, $versiSkema]);
            Auth::setFlash('success', "Standar / Bidang baru \"{$namaBidang}\" berhasil ditambahkan.");
        }

        redirect('gpm/master-standar?tab=' . ($existing['versi_skema'] ?? $versiSkema));
    }

    /**
     * Hapus Bidang Khusus oleh GPM
     */
    public function deleteBidang(string $id): void {
        $bidangId = (int)$id;
        $stmtCheck = $this->db->prepare("SELECT * FROM bidang_standar WHERE id = ?");
        $stmtCheck->execute([$bidangId]);
        $existing = $stmtCheck->fetch();

        if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak dapat menghapus Bidang Standar Universitas atau milik Fakultas lain.');
            redirect('gpm/master-standar');
            return;
        }

        $countDocs = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE bidang_id = {$bidangId} AND deleted_at IS NULL")->fetchColumn();

        if ($countDocs > 0) {
            $this->db->prepare("UPDATE bidang_standar SET is_active = 0 WHERE id = ?")->execute([$bidangId]);
            Auth::setFlash('warning', "Bidang Standar \"{$existing['nama_bidang']}\" dinonaktifkan karena sudah terkait dengan {$countDocs} dokumen mutu aktif.");
        } else {
            $this->db->prepare("DELETE FROM sub_bidang_standar WHERE bidang_id = ? AND scope != 'universitas'")->execute([$bidangId]);
            $this->db->prepare("DELETE FROM bidang_standar WHERE id = ?")->execute([$bidangId]);
            Auth::setFlash('success', "Bidang Standar \"{$existing['nama_bidang']}\" berhasil dihapus.");
        }

        redirect('gpm/master-standar');
    }

    /**
     * Simpan Tambah / Edit Standar Mutu (Sub-Bidang) Khusus oleh GPM
     */
    public function saveSubBidang(): void {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $bidangId = (int)($_POST['bidang_id'] ?? 0);
        $namaSubBidang = trim($_POST['nama_sub_bidang'] ?? '');
        $kodeSubBidang = strtoupper(trim($_POST['kode_sub_bidang'] ?? ''));
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $scope = trim($_POST['scope'] ?? 'fakultas');
        $prodiId = !empty($_POST['prodi_id']) ? (int)$_POST['prodi_id'] : null;
        $versiSkema = (($_POST['versi_skema'] ?? '') === '2026') ? '2026' : 'legacy';
        $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        if ($namaSubBidang === '' || $bidangId <= 0) {
            Auth::setFlash('danger', 'Bidang Mutu dan Nama Standar Mutu wajib diisi.');
            redirect('gpm/master-standar');
            return;
        }

        if (!in_array($scope, ['fakultas', 'prodi'])) {
            $scope = 'fakultas';
        }

        $prodiIds = array_column($this->prodisList, 'id');
        if ($scope === 'prodi' && (!in_array($prodiId, $prodiIds))) {
            Auth::setFlash('danger', 'Program Studi yang dipilih tidak valid.');
            redirect('gpm/master-standar');
            return;
        }

        if ($scope === 'fakultas') {
            $prodiId = null;
        }

        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';
        $bCheck = $this->db->query("
            SELECT * FROM bidang_standar 
            WHERE id = {$bidangId} 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$this->fakultasId}) OR (scope = 'prodi' AND prodi_id IN ({$prodiIdPlaceholder})))
        ")->fetch();

        if (!$bCheck) {
            Auth::setFlash('danger', 'Bidang Mutu yang dipilih tidak valid atau berada di luar wewenang Anda.');
            redirect('gpm/master-standar');
            return;
        }

        if ($kodeSubBidang === '') {
            $prefix = $scope === 'fakultas' ? 'SF-' : 'SP-';
            $kodeSubBidang = $prefix . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $namaSubBidang), 0, 6)) . '-' . rand(10, 99);
        }

        if ($id) {
            $stmtCheck = $this->db->prepare("SELECT * FROM sub_bidang_standar WHERE id = ?");
            $stmtCheck->execute([$id]);
            $existing = $stmtCheck->fetch();

            if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
                Auth::setFlash('danger', 'Akses ditolak: Anda tidak dapat mengubah Standar Mutu Universitas atau milik Fakultas lain.');
                redirect('gpm/master-standar');
                return;
            }

            $stmt = $this->db->prepare("
                UPDATE sub_bidang_standar 
                SET bidang_id = ?, nama_sub_bidang = ?, kode_sub_bidang = ?, deskripsi = ?, scope = ?, prodi_id = ?, is_active = ?, updated_at = NOW()
                WHERE id = ? AND fakultas_id = ?
            ");
            $stmt->execute([$bidangId, $namaSubBidang, $kodeSubBidang, $deskripsi, $scope, $prodiId, $isActive, $id, $this->fakultasId]);
            Auth::setFlash('success', "Standar Mutu \"{$namaSubBidang}\" berhasil diperbarui.");
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO sub_bidang_standar (bidang_id, kode_sub_bidang, nama_sub_bidang, deskripsi, scope, fakultas_id, prodi_id, created_by_role, is_active, versi_skema, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'gpm', ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$bidangId, $kodeSubBidang, $namaSubBidang, $deskripsi, $scope, $this->fakultasId, $prodiId, $isActive, $bCheck['versi_skema'] ?? 'legacy']);
            Auth::setFlash('success', "Standar Mutu baru \"{$namaSubBidang}\" berhasil ditambahkan.");
        }

        redirect('gpm/master-standar?tab=' . ($bCheck['versi_skema'] ?? 'legacy') . '#bidang-' . $bidangId);
    }

    /**
     * Hapus Standar Mutu (Sub-Bidang) Khusus oleh GPM
     */
    public function deleteSubBidang(string $id): void {
        $subId = (int)$id;
        $stmtCheck = $this->db->prepare("SELECT * FROM sub_bidang_standar WHERE id = ?");
        $stmtCheck->execute([$subId]);
        $existing = $stmtCheck->fetch();

        if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak dapat menghapus Standar Mutu Universitas atau milik Fakultas lain.');
            redirect('gpm/master-standar');
            return;
        }

        $countDocs = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE sub_bidang_id = {$subId} AND deleted_at IS NULL")->fetchColumn();
        $countFiles = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_document_files WHERE sub_bidang_ids LIKE '%\"{$subId}\"%' OR sub_bidang_ids LIKE '%{$subId}%'")->fetchColumn();

        if ($countDocs > 0 || $countFiles > 0) {
            $this->db->prepare("UPDATE sub_bidang_standar SET is_active = 0 WHERE id = ?")->execute([$subId]);
            Auth::setFlash('warning', "Standar Mutu \"{$existing['nama_sub_bidang']}\" dinonaktifkan karena telah tertaut dengan dokumen mutu aktif.");
        } else {
            $this->db->prepare("DELETE FROM sub_bidang_standar WHERE id = ?")->execute([$subId]);
            Auth::setFlash('success', "Standar Mutu \"{$existing['nama_sub_bidang']}\" berhasil dihapus.");
        }

        redirect('gpm/master-standar?tab=' . ($existing['versi_skema'] ?? 'legacy'));
    }

    /**
     * Tambah / Edit Butir Standar 2026/2027+ Khusus Fakultas / Prodi oleh GPM
     */
    public function saveButir(): void {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $subBidangId = (int)($_POST['sub_bidang_id'] ?? 0);
        $namaTopik = trim($_POST['nama_topik'] ?? '');
        $nomor = trim($_POST['nomor_standar'] ?? '');
        $pernyataan = trim($_POST['pernyataan_standar'] ?? '');
        $indikator = trim($_POST['indikator'] ?? '');
        $pasal = trim($_POST['referensi_pasal'] ?? '');
        $scope = trim($_POST['scope'] ?? 'fakultas');
        $prodiId = !empty($_POST['prodi_id']) ? (int)$_POST['prodi_id'] : null;
        $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        if ($subBidangId <= 0 || $nomor === '' || $pernyataan === '') {
            Auth::setFlash('danger', 'Kelompok Standar, Nomor Standar, dan Pernyataan Standar wajib diisi.');
            redirect('gpm/master-standar?tab=2026');
            return;
        }
        if (!in_array($scope, ['fakultas', 'prodi'], true)) $scope = 'fakultas';
        $prodiIds = array_column($this->prodisList, 'id');
        if ($scope === 'prodi' && !in_array($prodiId, $prodiIds)) {
            Auth::setFlash('danger', 'Program Studi yang dipilih tidak valid.');
            redirect('gpm/master-standar?tab=2026');
            return;
        }
        if ($scope === 'fakultas') $prodiId = null;

        $prodiIdPlaceholder = !empty($prodiIds) ? implode(',', array_map('intval', $prodiIds)) : '0';
        $sbCheck = $this->db->query("
            SELECT id, bidang_id FROM sub_bidang_standar
            WHERE id = {$subBidangId}
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$this->fakultasId}) OR (scope = 'prodi' AND prodi_id IN ({$prodiIdPlaceholder})))
        ")->fetch(PDO::FETCH_ASSOC);

        if (!$sbCheck) {
            Auth::setFlash('danger', 'Kelompok Standar tidak valid atau berada di luar wewenang Anda.');
            redirect('gpm/master-standar?tab=2026');
            return;
        }
        $bidangId = (int)$sbCheck['bidang_id'];

        if ($id) {
            $stmtCheck = $this->db->prepare("SELECT * FROM standar_butir_items WHERE id = ?");
            $stmtCheck->execute([$id]);
            $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
                Auth::setFlash('danger', 'Akses ditolak: Anda tidak dapat mengubah butir standar baku Universitas atau milik Fakultas lain.');
                redirect('gpm/master-standar?tab=2026');
                return;
            }
            $stmt = $this->db->prepare("
                UPDATE standar_butir_items
                SET bidang_id = ?, sub_bidang_id = ?, nama_topik = ?, nomor_standar = ?, pernyataan_standar = ?, indikator = ?, referensi_pasal = ?, scope = ?, prodi_id = ?, is_active = ?, updated_at = NOW()
                WHERE id = ? AND fakultas_id = ?
            ");
            $stmt->execute([$bidangId, $subBidangId, $namaTopik, $nomor, $pernyataan, $indikator, $pasal, $scope, $prodiId, $isActive, $id, $this->fakultasId]);
            Auth::setFlash('success', "Butir Standar Tambahan No. {$nomor} berhasil diperbarui.");
        } else {
            $stmtMax = $this->db->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM standar_butir_items WHERE bidang_id = ?");
            $stmtMax->execute([$bidangId]);
            $nextSort = (int)$stmtMax->fetchColumn();
            $stmt = $this->db->prepare("
                INSERT INTO standar_butir_items (bidang_id, sub_bidang_id, nama_topik, nomor_standar, pernyataan_standar, indikator, referensi_pasal, scope, fakultas_id, prodi_id, created_by_role, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'gpm', ?, ?)
            ");
            $stmt->execute([$bidangId, $subBidangId, $namaTopik, $nomor, $pernyataan, $indikator, $pasal, $scope, $this->fakultasId, $prodiId, $nextSort, $isActive]);
            Auth::setFlash('success', "Butir Standar Tambahan No. {$nomor} berhasil ditambahkan.");
        }

        redirect('gpm/master-standar?tab=2026#bidang-' . $bidangId);
    }

    /**
     * Hapus Butir Standar Tambahan oleh GPM
     */
    public function deleteButir(string $id): void {
        $butirId = (int)$id;
        $stmtCheck = $this->db->prepare("SELECT * FROM standar_butir_items WHERE id = ?");
        $stmtCheck->execute([$butirId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if (!$existing || $existing['scope'] === 'universitas' || (int)$existing['fakultas_id'] !== $this->fakultasId) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak dapat menghapus butir standar Universitas atau milik Fakultas lain.');
            redirect('gpm/master-standar?tab=2026');
            return;
        }
        $countDocs = (int)$this->db->query("
            SELECT COUNT(*) FROM ppepp_document_butir db
            JOIN ppepp_documents d ON db.document_id = d.id
            WHERE db.butir_id = {$butirId} AND d.deleted_at IS NULL
        ")->fetchColumn();
        if ($countDocs > 0) {
            $this->db->prepare("UPDATE standar_butir_items SET is_active = 0 WHERE id = ?")->execute([$butirId]);
            Auth::setFlash('warning', "Butir Standar No. {$existing['nomor_standar']} dinonaktifkan karena sudah tertaut dengan {$countDocs} dokumen aktif.");
        } else {
            $this->db->prepare("DELETE FROM standar_butir_items WHERE id = ?")->execute([$butirId]);
            Auth::setFlash('success', "Butir Standar No. {$existing['nomor_standar']} berhasil dihapus.");
        }
        redirect('gpm/master-standar?tab=2026#bidang-' . (int)$existing['bidang_id']);
    }

    /**
     * Halaman Monitoring Kinerja Unit (Dekanat & Prodi di Bawah Fakultas Ini - Tampilan Setara LPM)
     */
    public function monitoringKinerja(): void {
        $tahunAkademik  = trim($_GET['tahun_akademik'] ?? 'Semua');
        $targetType     = trim($_GET['target_type'] ?? 'all'); // 'all' | 'fakultas' | 'prodi'
        $predikatFilter = trim($_GET['predikat'] ?? 'all');
        $searchQuery    = trim($_GET['q'] ?? '');
        $academicYears  = UnitPerformanceCalculator::getAcademicYears($this->db);

        // 1. Hitung Kinerja Dekanat (Tingkat Fakultas)
        $fakultasPerf = UnitPerformanceCalculator::calculateForUnit($this->db, 'fakultas', $this->fakultasId, $tahunAkademik);

        // 2. Hitung Kinerja Tiap Program Studi di bawah Fakultas ini
        $prodiPerfs = [];
        foreach ($this->prodisList as $prd) {
            $prodiPerfs[] = UnitPerformanceCalculator::calculateForUnit($this->db, 'prodi', (int)$prd['id'], $tahunAkademik);
        }

        // 3. Ringkasan KPI Kinerja Fakultas & Prodi Binaan
        $allUnits = array_merge([$fakultasPerf], $prodiPerfs);
        $totalUnits = count($allUnits);
        $validScores = array_filter(array_column($allUnits, 'skor_total'), fn($s) => $s > 0);
        $avgScore = !empty($validScores) ? round(array_sum($validScores) / count($validScores), 1) : 0.0;

        $predikatCounts = [
            'Sangat Baik'       => count(array_filter($allUnits, fn($u) => $u['predikat'] === 'Sangat Baik')),
            'Baik'              => count(array_filter($allUnits, fn($u) => $u['predikat'] === 'Baik')),
            'Cukup'             => count(array_filter($allUnits, fn($u) => $u['predikat'] === 'Cukup')),
            'Perlu Pembinaan'   => count(array_filter($allUnits, fn($u) => $u['predikat'] === 'Perlu Pembinaan')),
            'Belum Ada Dokumen' => count(array_filter($allUnits, fn($u) => $u['predikat'] === 'Belum Ada Dokumen'))
        ];

        $unitsWithEmptyCycles = count(array_filter($allUnits, fn($u) => !empty($u['siklus_kosong'])));
        $totalForwarded = count(array_filter($allUnits, fn($u) => !empty($u['is_forwarded'])));

        // 4. Terapkan Filter & Urutkan Leaderboard berdasarkan Skor Tertinggi
        $filteredResults = [];
        foreach ($allUnits as $res) {
            if ($targetType !== 'all' && ($res['target_type'] ?? '') !== $targetType) {
                continue;
            }
            if ($predikatFilter !== 'all' && ($res['predikat'] ?? '') !== $predikatFilter) {
                continue;
            }
            if ($searchQuery !== '') {
                $matchUnit = stripos($res['unit_name'] ?? '', $searchQuery) !== false;
                $matchPimpinan = stripos($res['pimpinan_name'] ?? '', $searchQuery) !== false;
                if (!$matchUnit && !$matchPimpinan) {
                    continue;
                }
            }
            $filteredResults[] = $res;
        }

        usort($filteredResults, function($a, $b) {
            return ($b['skor_total'] ?? 0) <=> ($a['skor_total'] ?? 0);
        });

        $this->render('gpm/monitoring_kinerja', [
            'pageTitle'            => 'Monitoring Kinerja Unit (Dekanat & Prodi Binaan)',
            'fakultas'             => $this->fakultas,
            'tahunAkademik'        => $tahunAkademik,
            'currentTa'            => $tahunAkademik,
            'currentType'          => $targetType,
            'currentPredikat'      => $predikatFilter,
            'currentSearch'        => $searchQuery,
            'academicYears'        => $academicYears,
            'fakultasPerf'         => $fakultasPerf,
            'prodiPerfs'           => $prodiPerfs,
            'results'              => $filteredResults,
            'totalUnits'           => $totalUnits,
            'avgScore'             => $avgScore,
            'predikatCounts'       => $predikatCounts,
            'unitsWithEmptyCycles' => $unitsWithEmptyCycles,
            'totalForwarded'       => $totalForwarded
        ]);
    }

    /**
     * Simpan Catatan Pembinaan GPM & Teruskan Rapor Kinerja ke Unit
     */
    public function saveKinerjaEvaluation(): void {
        $targetType = trim($_POST['target_type'] ?? '');
        $targetId   = (int)($_POST['target_id'] ?? 0);
        $ta         = trim($_POST['tahun_akademik'] ?? 'Semua');
        $catatanGpm = trim($_POST['catatan_gpm'] ?? '');
        $actionType = trim($_POST['action_type'] ?? 'save'); // 'save' | 'forward'
        $fType      = trim($_POST['filter_type'] ?? 'all');
        $fPredikat  = trim($_POST['filter_predikat'] ?? 'all');
        $fQuery     = trim($_POST['filter_q'] ?? '');

        if (!in_array($targetType, ['fakultas', 'prodi']) || $targetId <= 0) {
            Auth::setFlash('danger', 'Parameter unit sasaran tidak valid.');
            redirect('gpm/monitoring-kinerja');
            return;
        }

        // Validasi kepemilikan unit terhadap fakultas ini
        if ($targetType === 'fakultas' && $targetId !== $this->fakultasId) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya dapat mengevaluasi Dekanat fakultas Anda.');
            redirect('gpm/monitoring-kinerja');
            return;
        }
        if ($targetType === 'prodi') {
            $prodiIds = array_column($this->prodisList, 'id');
            if (!in_array($targetId, $prodiIds)) {
                Auth::setFlash('danger', 'Akses ditolak: Program studi tidak berada di bawah fakultas Anda.');
                redirect('gpm/monitoring-kinerja');
                return;
            }
        }

        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, $targetType, $targetId, $ta);
        $isForward = ($actionType === 'forward');

        $saveData = [
            'target_type'         => $targetType,
            'fakultas_id'         => $this->fakultasId,
            'prodi_id'            => ($targetType === 'prodi') ? $targetId : null,
            'tahun_akademik'      => $ta,
            'skor_otomatis'       => $perf['skor_total'],
            'predikat'            => $perf['predikat'],
            'siklus_terpenuhi'    => $perf['siklus_terpenuhi'],
            'siklus_kosong'       => $perf['siklus_kosong'],
            'catatan_gpm'         => $catatanGpm,
            'gpm_user_id'         => Auth::id(),
            'gpm_user_name'       => Auth::name(),
            'is_forwarded'        => $isForward ? 1 : ($perf['is_forwarded'] ? 1 : 0),
            'forwarded_by_user_id'=> $isForward ? Auth::id() : ($perf['eval_record']['forwarded_by_user_id'] ?? null),
            'forwarded_by_name'   => $isForward ? Auth::name() : ($perf['eval_record']['forwarded_by_name'] ?? null)
        ];

        UnitPerformanceCalculator::saveEvaluation($this->db, $saveData);

        if ($isForward) {
            Auth::setFlash('success', "Rapor Kinerja & Arahan Pembinaan berhasil resmi diteruskan ke {$perf['unit_name']}. Unit kini dapat melihat dan mengunduh softfile rapornya.");
        } else {
            Auth::setFlash('success', "Catatan Arahan Pembinaan untuk {$perf['unit_name']} berhasil disimpan.");
        }

        $qs = http_build_query(array_filter([
            'tahun_akademik' => $ta,
            'target_type'    => ($fType !== 'all' ? $fType : null),
            'predikat'       => ($fPredikat !== 'all' ? $fPredikat : null),
            'q'              => ($fQuery !== '' ? $fQuery : null),
        ], fn($v) => $v !== null));
        redirect('gpm/monitoring-kinerja' . ($qs ? ('?' . $qs) : ''));
    }

    /**
     * Cetak / Pratinjau Softfile Rapor Kinerja Unit
     */
    public function cetakRaporKinerja(string $type, string $id): void {
        $targetType = ($type === 'fakultas') ? 'fakultas' : 'prodi';
        $targetId   = (int)$id;
        $ta         = trim($_GET['tahun_akademik'] ?? 'Semua');

        // Validasi hak akses GPM
        if ($targetType === 'fakultas' && $targetId !== $this->fakultasId) {
            die('Akses ditolak.');
        }
        if ($targetType === 'prodi') {
            $prodiIds = array_column($this->prodisList, 'id');
            if (!in_array($targetId, $prodiIds)) {
                die('Akses ditolak.');
            }
        }

        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, $targetType, $targetId, $ta);

        $this->render('shared/rapor_kinerja_cetak', [
            'pageTitle' => 'Rapor Kinerja Mutu SPMI - ' . $perf['unit_name'],
            'perf'      => $perf,
            'isPrint'   => true
        ]);
    }

    /**
     * Helper: Lampirkan informasi keterkaitan siklus PPEPP (cycle_id) pada daftar dokumen GPM
     */
    private function attachRelatedCycleInfo(array &$documents): void {
        if (empty($documents)) return;

        $cycleIds = [];
        foreach ($documents as $d) {
            if (!empty($d['cycle_id'])) {
                $cycleIds[(int)$d['cycle_id']] = (int)$d['cycle_id'];
            }
        }

        $cycleMap = [];
        $cycleTitleMap = [];
        if (!empty($cycleIds)) {
            $placeholders = implode(',', array_fill(0, count($cycleIds), '?'));
            $idVals = array_values($cycleIds);

            $stmtC = $this->db->prepare("SELECT id, judul_siklus FROM ppepp_cycles WHERE id IN ({$placeholders}) AND deleted_at IS NULL");
            $stmtC->execute($idVals);
            foreach ($stmtC->fetchAll() as $cRow) {
                $cycleTitleMap[(int)$cRow['id']] = $cRow['judul_siklus'];
            }

            $stmtD = $this->db->prepare("
                SELECT id, cycle_id, LOWER(TRIM(siklus)) AS siklus
                FROM ppepp_documents
                WHERE cycle_id IN ({$placeholders}) AND deleted_at IS NULL
                ORDER BY FIELD(LOWER(TRIM(siklus)), 'penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'), id ASC
            ");
            $stmtD->execute($idVals);
            foreach ($stmtD->fetchAll() as $rDoc) {
                $cid = (int)$rDoc['cycle_id'];
                if (!isset($cycleMap[$cid])) {
                    $cycleMap[$cid] = ['count' => 0, 'stages' => []];
                }
                $cycleMap[$cid]['count']++;
                $st = $rDoc['siklus'];
                if ($st && !in_array($st, $cycleMap[$cid]['stages'], true)) {
                    $cycleMap[$cid]['stages'][] = $st;
                }
            }
        }

        foreach ($documents as &$doc) {
            $cid = !empty($doc['cycle_id']) ? (int)$doc['cycle_id'] : 0;
            if ($cid > 0 && isset($cycleMap[$cid])) {
                $doc['cycle_title']        = $cycleTitleMap[$cid] ?? $doc['nama_dokumen'];
                $doc['related_ppepp_count'] = $cycleMap[$cid]['count'];
                $doc['related_stages']     = $cycleMap[$cid]['stages'];
            } else {
                $doc['cycle_title']        = $doc['nama_dokumen'];
                $doc['related_ppepp_count'] = 1;
                $doc['related_stages']     = [strtolower(trim($doc['siklus'] ?? ''))];
            }
        }
        unset($doc);
    }

    /**
     * Pindahkan Tahapan Siklus PPEPP Dokumen oleh GPM
     */
    public function moveSiklus(): void {
        $docId        = !empty($_POST['document_id']) ? (int)$_POST['document_id'] : 0;
        $targetSiklus = strtolower(trim($_POST['target_siklus'] ?? ''));
        $alasan       = trim($_POST['alasan'] ?? '');
        $isAjax       = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        $allowedSiklus = ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'];
        $siklusLabels = [
            'penetapan'    => 'Penetapan (P1)',
            'pelaksanaan'  => 'Pelaksanaan (P2)',
            'evaluasi'     => 'Evaluasi (E)',
            'pengendalian' => 'Pengendalian (P3)',
            'peningkatan'  => 'Peningkatan (P4)',
        ];

        if (!$docId || !in_array($targetSiklus, $allowedSiklus, true)) {
            $msg = 'Data dokumen atau tahapan siklus PPEPP tujuan tidak valid.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            Auth::setFlash('danger', $msg);
            redirect('gpm/dokumen');
            return;
        }

        $doc = $this->findDocWithScope($docId);
        if (!$doc) {
            $msg = 'Dokumen tidak ditemukan atau di luar wewenang GPM fakultas Anda.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            Auth::setFlash('danger', $msg);
            redirect('gpm/dokumen');
            return;
        }

        $oldSiklus = strtolower(trim($doc['siklus'] ?? ''));
        if ($oldSiklus === $targetSiklus) {
            $msg = 'Dokumen sudah berada pada tahapan ' . ($siklusLabels[$targetSiklus] ?? ucfirst($targetSiklus)) . '.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            Auth::setFlash('info', $msg);
            redirect('gpm/dokumen');
            return;
        }

        try {
            $stmt = $this->db->prepare("UPDATE ppepp_documents SET siklus = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$targetSiklus, $docId]);

            $oldLabel = $siklusLabels[$oldSiklus] ?? ucfirst($oldSiklus);
            $newLabel = $siklusLabels[$targetSiklus] ?? ucfirst($targetSiklus);
            $logNote  = "GPM memindahkan tahapan siklus PPEPP dari {$oldLabel} ke {$newLabel}." . ($alasan !== '' ? " Alasan: {$alasan}" : '');

            // Catat ke riwayat review agar transparan
            try {
                $user = Auth::user();
                $reviewerId = Auth::id();
                $reviewerName = (Auth::name() ?: ($user['name'] ?? 'GPM')) . ' (GPM ' . ($this->fakultas['nama_fakultas'] ?? '') . ')';
                $stmtLog = $this->db->prepare("
                    INSERT INTO ppepp_document_reviews (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
                    VALUES (?, ?, 'gpm', ?, 'gpm', ?, ?, ?, NOW())
                ");
                $stmtLog->execute([
                    $docId,
                    $reviewerId,
                    $reviewerName,
                    $doc['status_review'] ?? 'menunggu_review_gpm',
                    $doc['status_review'] ?? 'menunggu_review_gpm',
                    $logNote
                ]);
            } catch (\Throwable $e) {
                // Jangan batalkan pemindahan jika log gagal
            }

            AuditLogger::log(
                'UPDATE',
                'Pindah Siklus PPEPP (GPM)',
                (string)$docId,
                $doc['nama_dokumen'],
                ['siklus' => $oldSiklus],
                ['siklus' => $targetSiklus, 'alasan' => $alasan]
            );

            $msg = "Dokumen \"{$doc['nama_dokumen']}\" berhasil dipindahkan dari {$oldLabel} ke {$newLabel}.";
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'       => true,
                    'message'       => $msg,
                    'document_id'   => $docId,
                    'old_siklus'    => $oldSiklus,
                    'target_siklus' => $targetSiklus
                ]);
                exit;
            }
            Auth::setFlash('success', $msg);
            redirect('gpm/dokumen');
        } catch (\Throwable $e) {
            $msg = 'Gagal memindahkan tahapan siklus dokumen: ' . $e->getMessage();
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            Auth::setFlash('danger', $msg);
            redirect('gpm/dokumen');
        }
    }

    /**
     * API JSON: Ambil daftar dokumen & berkas PPEPP yang saling terkait dalam satu siklus (cycle_id)
     */
    public function getRelatedDocuments(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        $docId = (int)$id;
        $doc = $this->findDocWithScope($docId);
        if (!$doc) {
            echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan atau di luar cakupan GPM Anda.']);
            exit;
        }

        $cycleId = !empty($doc['cycle_id']) ? (int)$doc['cycle_id'] : 0;
        $cycleInfo = null;

        if ($cycleId > 0) {
            $stmtC = $this->db->prepare("
                SELECT c.*, b.nama_bidang, sb.nama_sub_bidang
                FROM ppepp_cycles c
                LEFT JOIN bidang_standar b ON c.bidang_id = b.id
                LEFT JOIN sub_bidang_standar sb ON c.sub_bidang_id = sb.id
                WHERE c.id = ? AND c.deleted_at IS NULL
            ");
            $stmtC->execute([$cycleId]);
            $cycleInfo = $stmtC->fetch() ?: null;

            $stmtRel = $this->db->prepare("
                SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas
                FROM ppepp_documents d
                LEFT JOIN bidang_standar b ON d.bidang_id = b.id
                LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
                LEFT JOIN prodis p ON d.prodi_id = p.id
                LEFT JOIN fakultas f ON d.fakultas_id = f.id
                WHERE d.cycle_id = ? AND d.deleted_at IS NULL
                ORDER BY FIELD(LOWER(TRIM(d.siklus)), 'penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'), d.id ASC
            ");
            $stmtRel->execute([$cycleId]);
            $relatedDocs = $stmtRel->fetchAll() ?: [];
        } else {
            $stmtRel = $this->db->prepare("
                SELECT d.*, b.nama_bidang, sb.nama_sub_bidang, p.nama_prodi, p.jenjang, f.nama_fakultas
                FROM ppepp_documents d
                LEFT JOIN bidang_standar b ON d.bidang_id = b.id
                LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
                LEFT JOIN prodis p ON d.prodi_id = p.id
                LEFT JOIN fakultas f ON d.fakultas_id = f.id
                WHERE d.id = ? AND d.deleted_at IS NULL
            ");
            $stmtRel->execute([$docId]);
            $relatedDocs = $stmtRel->fetchAll() ?: [];
        }

        $this->attachFilesToDocs($relatedDocs);

        $stagesOrder = ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'];
        $stageLabels = [
            'penetapan'    => ['code' => 'P1', 'label' => 'Penetapan'],
            'pelaksanaan'  => ['code' => 'P2', 'label' => 'Pelaksanaan'],
            'evaluasi'     => ['code' => 'E',  'label' => 'Evaluasi'],
            'pengendalian' => ['code' => 'P3', 'label' => 'Pengendalian'],
            'peningkatan'  => ['code' => 'P4', 'label' => 'Peningkatan'],
        ];

        $stagesPresent = [];
        $totalDownloadableFiles = 0;
        $totalLinks = 0;
        $formattedDocs = [];

        foreach ($relatedDocs as $rd) {
            $stKey = strtolower(trim($rd['siklus'] ?? ''));
            if ($stKey && !in_array($stKey, $stagesPresent, true)) {
                $stagesPresent[] = $stKey;
            }

            $filesOut = [];
            $rdFiles = $rd['files'] ?? [];
            if (empty($rdFiles) && !empty($rd['file_path']) && ($rd['jenis_upload'] ?? '') !== 'link') {
                $rdFiles = [[
                    'file_name'      => basename($rd['file_path']),
                    'file_path'      => $rd['file_path'],
                    'file_size'      => $rd['file_size'] ?? '',
                    'file_extension' => $rd['file_extension'] ?? '',
                    'file_category'  => '',
                    'narasi'         => ''
                ]];
            }

            foreach ($rdFiles as $f) {
                $relPath = ltrim((string)($f['file_path'] ?? ''), '/\\');
                $absPath = ROOT_PATH . '/' . $relPath;
                $exists = ($relPath !== '' && is_file($absPath));
                if ($exists) {
                    $totalDownloadableFiles++;
                }
                $fMeta = get_portal_file_meta($f['file_path'] ?? '', $f['file_extension'] ?? '', $f['file_category'] ?? '');
                $filesOut[] = [
                    'name'        => $f['file_name'] ?? basename($relPath),
                    'url'         => base_url($f['file_path']),
                    'size'        => $f['file_size'] ?? '',
                    'narasi'      => $f['narasi'] ?? '',
                    'exists'      => $exists,
                    'file_type'   => $fMeta['type'],
                    'file_ext'    => $fMeta['ext'],
                    'file_tag'    => $fMeta['tag'],
                    'icon'        => $fMeta['icon'],
                    'color_class' => $fMeta['color_class'],
                ];
            }

            $linksOut = [];
            $rdLinks = parse_external_links($rd['external_link'] ?? '');
            foreach ($rdLinks as $l) {
                $totalLinks++;
                $linksOut[] = [
                    'url'    => $l['url'] ?? '',
                    'narasi' => $l['narasi'] ?? '',
                ];
            }

            $formattedDocs[] = [
                'id'               => (int)$rd['id'],
                'is_current'       => ((int)$rd['id'] === $docId),
                'nama_dokumen'     => $rd['nama_dokumen'],
                'nomor_dokumen'    => $rd['nomor_dokumen'] ?? '',
                'siklus'           => $stKey,
                'siklus_code'      => $stageLabels[$stKey]['code'] ?? strtoupper($stKey),
                'siklus_label'     => $stageLabels[$stKey]['label'] ?? ucfirst($stKey),
                'tahun_akademik'   => $rd['tahun_akademik'] ?? '',
                'nama_bidang'      => $rd['nama_bidang'] ?? '',
                'status_review'    => $rd['status_review'] ?? '',
                'status_badge_html'=> render_review_status_badge($rd['status_review'] ?? 'menunggu_review_gpm'),
                'unit_label'       => !empty($rd['prodi_id']) ? trim(($rd['jenjang'] ?? '') . ' ' . ($rd['nama_prodi'] ?? '')) : ('Fakultas ' . ($rd['nama_fakultas'] ?? '')),
                'files'            => $filesOut,
                'links'            => $linksOut,
            ];
        }

        echo json_encode([
            'success'                  => true,
            'document_id'              => $docId,
            'cycle_id'                 => $cycleId,
            'cycle_title'              => $cycleInfo['judul_siklus'] ?? $doc['nama_dokumen'],
            'nama_bidang'              => $cycleInfo['nama_bidang'] ?? ($relatedDocs[0]['nama_bidang'] ?? ''),
            'stages_order'             => $stagesOrder,
            'stages_present'           => $stagesPresent,
            'documents'                => $formattedDocs,
            'total_documents'          => count($formattedDocs),
            'total_downloadable_files' => $totalDownloadableFiles,
            'total_links'              => $totalLinks,
            'download_all_url'         => base_url('gpm/dokumen/download-related/' . $docId),
        ]);
        exit;
    }

    /**
     * Download semua file fisik (dan daftar tautan GDrive jika ada) dari dokumen PPEPP yang saling terkait dalam format ZIP
     */
    public function downloadRelatedFiles(string $id): void {
        $docId = (int)$id;
        $doc = $this->findDocWithScope($docId);
        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan atau di luar wewenang GPM fakultas Anda.');
            redirect('gpm/dokumen');
            return;
        }

        if (!class_exists('ZipArchive')) {
            Auth::setFlash('danger', 'Ekstensi ZIP pada server tidak aktif sehingga unduh massal belum tersedia.');
            redirect('gpm/dokumen');
            return;
        }

        $cycleId = !empty($doc['cycle_id']) ? (int)$doc['cycle_id'] : 0;
        $cycleTitle = $doc['nama_dokumen'];

        if ($cycleId > 0) {
            $stmtC = $this->db->prepare("SELECT judul_siklus FROM ppepp_cycles WHERE id = ? AND deleted_at IS NULL");
            $stmtC->execute([$cycleId]);
            $ct = $stmtC->fetchColumn();
            if ($ct) $cycleTitle = $ct;

            $stmtRel = $this->db->prepare("
                SELECT * FROM ppepp_documents
                WHERE cycle_id = ? AND deleted_at IS NULL
                ORDER BY FIELD(LOWER(TRIM(siklus)), 'penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'), id ASC
            ");
            $stmtRel->execute([$cycleId]);
            $relatedDocs = $stmtRel->fetchAll() ?: [];
        } else {
            $relatedDocs = [$doc];
        }

        $this->attachFilesToDocs($relatedDocs);

        $stageFolderMap = [
            'penetapan'    => '01_Penetapan',
            'pelaksanaan'  => '02_Pelaksanaan',
            'evaluasi'     => '03_Evaluasi',
            'pengendalian' => '04_Pengendalian',
            'peningkatan'  => '05_Peningkatan',
        ];

        $tmpZip = tempnam(sys_get_temp_dir(), 'ppepp_zip_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            Auth::setFlash('danger', 'Gagal membuat arsip ZIP untuk mengunduh berkas terkait.');
            redirect('gpm/dokumen');
            return;
        }

        $addedFiles = 0;
        $usedPaths = [];
        $linksLines = [];

        foreach ($relatedDocs as $rd) {
            $stKey = strtolower(trim($rd['siklus'] ?? ''));
            $folder = $stageFolderMap[$stKey] ?? '00_Lainnya';
            $rdFiles = $rd['files'] ?? [];

            if (empty($rdFiles) && !empty($rd['file_path']) && ($rd['jenis_upload'] ?? '') !== 'link') {
                $rdFiles = [[
                    'file_name' => basename($rd['file_path']),
                    'file_path' => $rd['file_path'],
                ]];
            }

            foreach ($rdFiles as $f) {
                $relPath = ltrim((string)($f['file_path'] ?? ''), '/\\');
                $absPath = ROOT_PATH . '/' . $relPath;
                if ($relPath === '' || !is_file($absPath)) {
                    continue;
                }
                $origName = $f['file_name'] ?? basename($absPath);
                $safeName = preg_replace('/[^\w\-. ()\[\]]+/u', '_', $origName);
                if (pathinfo($safeName, PATHINFO_EXTENSION) === '') {
                    $diskExt = pathinfo($absPath, PATHINFO_EXTENSION);
                    if ($diskExt) $safeName .= '.' . $diskExt;
                }

                $entryPath = $folder . '/' . $safeName;
                $counter = 1;
                while (isset($usedPaths[strtolower($entryPath)])) {
                    $base = pathinfo($safeName, PATHINFO_FILENAME);
                    $ext  = pathinfo($safeName, PATHINFO_EXTENSION);
                    $entryPath = $folder . '/' . $base . '_' . $counter . ($ext ? '.' . $ext : '');
                    $counter++;
                }
                $usedPaths[strtolower($entryPath)] = true;

                if ($zip->addFile($absPath, $entryPath)) {
                    $addedFiles++;
                }
            }

            $rdLinks = parse_external_links($rd['external_link'] ?? '');
            foreach ($rdLinks as $lIdx => $l) {
                if (!empty($l['url'])) {
                    $linksLines[] = "[{$folder}] {$rd['nama_dokumen']}" . (!empty($l['narasi']) ? " - {$l['narasi']}" : '') . "\n  URL: {$l['url']}";
                }
            }
        }

        if (!empty($linksLines)) {
            $txtContent = "DAFTAR TAUTAN GOOGLE DRIVE TERKAIT SIKLUS PPEPP\n"
                        . "Judul Siklus: {$cycleTitle}\n"
                        . str_repeat('=', 60) . "\n\n"
                        . implode("\n\n", $linksLines) . "\n";
            $zip->addFromString('Daftar_Tautan_Google_Drive.txt', $txtContent);
            $addedFiles++;
        }

        $zip->close();

        if ($addedFiles === 0) {
            @unlink($tmpZip);
            Auth::setFlash('warning', 'Tidak ada berkas fisik atau tautan yang dapat diunduh pada siklus dokumen ini.');
            redirect('gpm/dokumen');
            return;
        }

        $safeZipName = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $cycleTitle);
        $safeZipName = trim($safeZipName, '_');
        if ($safeZipName === '') $safeZipName = 'Dokumen_' . $docId;
        $safeZipName = substr($safeZipName, 0, 60);
        $downloadFilename = 'PPEPP_Terkait_' . $safeZipName . '.zip';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
        header('Content-Length: ' . filesize($tmpZip));
        header('Pragma: no-cache');
        header('Expires: 0');

        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }
}
