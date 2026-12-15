<?php
/**
 * Super Admin / Admin LPM Controller
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/AuditLogger.php';
require_once __DIR__ . '/../core/UnitPerformanceCalculator.php';

class SuperAdminController extends Controller {

    public function __construct() {
        parent::__construct();
        Auth::requireRole(Auth::LPM_ROLES);
    }

    /**
     * Dashboard Super Admin
     */
    public function dashboard(): void {
        if (!Auth::canViewLpmMenu('dashboard')) {
            if (Auth::canViewLpmMenu('review_dokumen')) redirect('admin/review');
            if (Auth::canViewLpmMenu('monitoring_berkas')) redirect('admin/monitoring-berkas');
            if (Auth::canViewLpmMenu('monitoring_gpm')) redirect('admin/monitoring-gpm');
            if (Auth::canViewLpmMenu('upload_access')) redirect('admin/upload-access');
            if (Auth::canViewLpmMenu('master_fakultas')) redirect('admin/fakultas');
            if (Auth::canViewLpmMenu('master_prodi')) redirect('admin/prodi');
            if (Auth::canViewLpmMenu('master_bidang')) redirect('admin/bidang');
            redirect('dokumen');
            return;
        }
        $totalFakultas = $this->db->query("SELECT COUNT(*) FROM fakultas")->fetchColumn();
        $totalProdi = $this->db->query("SELECT COUNT(*) FROM prodis")->fetchColumn();
        $totalUsers = $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalDokumen = $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review != 'draft'")->fetchColumn();

        // 5 Siklus Stats (hanya dokumen non-draft yang telah diajukan)
        $cycleStats = [
            'penetapan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='penetapan' AND deleted_at IS NULL AND status_review != 'draft'")->fetchColumn(),
            'pelaksanaan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='pelaksanaan' AND deleted_at IS NULL AND status_review != 'draft'")->fetchColumn(),
            'evaluasi' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='evaluasi' AND deleted_at IS NULL AND status_review != 'draft'")->fetchColumn(),
            'pengendalian' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='pengendalian' AND deleted_at IS NULL AND status_review != 'draft'")->fetchColumn(),
            'peningkatan' => $this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE siklus='peningkatan' AND deleted_at IS NULL AND status_review != 'draft'")->fetchColumn(),
        ];

        // Review Statistics for Executive Summary (Hanya dokumen yang berada di tahap LPM / telah diteruskan GPM)
        $menungguLpmCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE status_review = 'menunggu_review_lpm' AND deleted_at IS NULL")->fetchColumn();
        $sudahDiperbaikiLpmCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE status_review = 'sudah_diperbaiki' AND tahap_review = 'lpm' AND deleted_at IS NULL")->fetchColumn();
        $perluPerbaikanLpmCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE status_review IN ('revisi_lpm', 'perlu_perbaikan') AND deleted_at IS NULL")->fetchColumn();
        $sesuaiCount = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE status_review = 'sesuai' AND deleted_at IS NULL")->fetchColumn();

        $reviewStats = [
            'perlu_tindakan' => $menungguLpmCount + $sudahDiperbaikiLpmCount,
            'belum_direview' => $menungguLpmCount,
            'menunggu_review_lpm' => $menungguLpmCount,
            'sudah_diperbaiki' => $sudahDiperbaikiLpmCount,
            'perlu_perbaikan' => $perluPerbaikanLpmCount,
            'sesuai' => $sesuaiCount,
            'total' => (int)$totalDokumen
        ];

        // Antrean 6 Dokumen Paling Mendesak Membutuhkan Review LPM (Hanya dokumen yang telah disetujui & diteruskan GPM)
        $stmtUrgent = $this->db->query("
            SELECT d.*, 
                   b.nama_bidang, b.kode_bidang, 
                   sb.nama_sub_bidang, sb.kode_sub_bidang, 
                   p.nama_prodi, p.kode_prodi, p.jenjang,
                   f.id as calculated_fakultas_id, f.nama_fakultas, f.kode_fakultas,
                   u.name as uploader_name,
                   gpm_u.name as gpm_reviewer_name
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON (f.id = COALESCE(d.fakultas_id, p.fakultas_id))
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users gpm_u ON d.gpm_reviewed_by = gpm_u.id
            WHERE (d.status_review = 'menunggu_review_lpm' OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm')) 
              AND d.deleted_at IS NULL
            ORDER BY 
              CASE WHEN d.status_review = 'sudah_diperbaiki' THEN 1 ELSE 2 END ASC,
              d.updated_at DESC
            LIMIT 6
        ");
        $urgentReviewDocs = $stmtUrgent->fetchAll();
        $this->attachFilesToDocs($urgentReviewDocs);

        // Recent Audit Logs
        $stmtLogs = $this->db->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10");
        $recentLogs = $stmtLogs->fetchAll();

        // Fakultas list & Prodis grouped by Fakultas for hierarchical review workspace
        $stmtFakultas = $this->db->query("
            SELECT f.id, f.kode_fakultas, f.nama_fakultas, COUNT(p.id) as prodi_count
            FROM fakultas f
            LEFT JOIN prodis p ON f.id = p.fakultas_id
            GROUP BY f.id
            ORDER BY f.nama_fakultas ASC
        ");
        $fakultasGroups = $stmtFakultas->fetchAll();

        // Prodi summary with review status breakdown
        $stmtProdiSummary = $this->db->query("
            SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang, p.fakultas_id, f.nama_fakultas, p.nama_kaprodi,
                   COUNT(d.id) as total_dokumen,
                   SUM(CASE WHEN d.status_review IN ('belum_direview', 'sudah_diperbaiki') AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as perlu_review_count,
                   SUM(CASE WHEN d.status_review = 'perlu_perbaikan' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as revisi_count,
                   SUM(CASE WHEN d.status_review = 'sesuai' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as sesuai_count
            FROM prodis p
            JOIN fakultas f ON p.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY p.id
            ORDER BY f.nama_fakultas ASC, p.jenjang ASC, p.nama_prodi ASC
        ");
        $prodiSummaries = $stmtProdiSummary->fetchAll();

        $prodisByFakultas = [];
        foreach ($prodiSummaries as $ps) {
            $prodisByFakultas[$ps['fakultas_id']][] = $ps;
        }

        // Fakultas PPEPP summary (dokumen level = 'fakultas')
        $stmtFakPpepp = $this->db->query("
            SELECT f.id, f.kode_fakultas, f.nama_fakultas, f.nama_dekan,
                   COUNT(d.id) as total_dokumen_fakultas,
                   SUM(CASE WHEN d.status_review IN ('belum_direview', 'sudah_diperbaiki') AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as perlu_review_count,
                   SUM(CASE WHEN d.status_review = 'perlu_perbaikan' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as revisi_count,
                   SUM(CASE WHEN d.status_review = 'sesuai' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as sesuai_count
            FROM fakultas f
            LEFT JOIN ppepp_documents d ON f.id = d.fakultas_id AND d.level = 'fakultas' AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY f.id
        ");
        $fakultasPpeppSummaries = [];
        foreach ($stmtFakPpepp->fetchAll() as $fps) {
            $fakultasPpeppSummaries[$fps['id']] = $fps;
        }

        $this->render('super_admin/dashboard', [
            'pageTitle' => 'Dashboard Admin LPM',
            'totalFakultas' => $totalFakultas,
            'totalProdi' => $totalProdi,
            'totalUsers' => $totalUsers,
            'totalDokumen' => $totalDokumen,
            'cycleStats' => $cycleStats,
            'reviewStats' => $reviewStats,
            'urgentReviewDocs' => $urgentReviewDocs,
            'recentLogs' => $recentLogs,
            'prodiSummaries' => $prodiSummaries,
            'fakultasGroups' => $fakultasGroups,
            'prodisByFakultas' => $prodisByFakultas,
            'fakultasPpeppSummaries' => $fakultasPpeppSummaries
        ]);
    }

    /**
     * Master Fakultas
     */
    public function fakultas(): void {
        if (!Auth::canViewLpmMenu('master_fakultas')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Master Fakultas.');
            redirect('admin/dashboard');
            return;
        }

        $stmt = $this->db->query("
            SELECT f.*, COUNT(p.id) as total_prodi 
            FROM fakultas f 
            LEFT JOIN prodis p ON f.id = p.fakultas_id 
            GROUP BY f.id 
            ORDER BY f.nama_fakultas ASC
        ");
        $fakultasList = $stmt->fetchAll();

        $this->render('super_admin/fakultas', [
            'pageTitle' => 'Kelola Master Fakultas',
            'fakultasList' => $fakultasList
        ]);
    }

    public function saveFakultas(): void {
        if (!Auth::canActionLpmMenu('master_fakultas')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Fakultas.');
            redirect('admin/fakultas');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $kode = strtoupper(trim($_POST['kode_fakultas'] ?? ''));
        $nama = trim($_POST['nama_fakultas'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-landmark');
        $warna = trim($_POST['warna'] ?? '#2563EB');

        if (empty($kode) || empty($nama)) {
            Auth::setFlash('danger', 'Kode dan Nama Fakultas wajib diisi.');
            redirect('admin/fakultas');
        }

        // Normalisasi icon (bisa FontAwesome fa-* atau 1 huruf inisial 'letter:X')
        if (empty($icon)) {
            $icon = 'fa-landmark';
        } elseif (preg_match('/^[a-zA-Z0-9]$/', $icon)) {
            $icon = 'letter:' . strtoupper($icon);
        } elseif (str_starts_with($icon, 'letter:')) {
            $cleanLetter = trim(str_replace('letter:', '', $icon));
            $icon = 'letter:' . strtoupper(substr($cleanLetter, 0, 1));
        } elseif (!str_starts_with($icon, 'fa-')) {
            $icon = 'fa-' . $icon;
        }

        // Pre-validation: Cek duplikasi kode fakultas
        $checkStmt = $this->db->prepare("SELECT id, nama_fakultas FROM fakultas WHERE kode_fakultas = ?" . ($id ? " AND id != ?" : ""));
        $checkParams = $id ? [$kode, $id] : [$kode];
        $checkStmt->execute($checkParams);
        $existing = $checkStmt->fetch();
        if ($existing) {
            Auth::setFlash('danger', "Kode Fakultas '{$kode}' sudah digunakan oleh Fakultas '{$existing['nama_fakultas']}'. Harap gunakan kode fakultas yang berbeda.");
            redirect('admin/fakultas');
        }

        try {
            if ($id) {
                // Update
                $stmtOld = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
                $stmtOld->execute([$id]);
                $oldData = $stmtOld->fetch();

                $stmt = $this->db->prepare("UPDATE fakultas SET kode_fakultas = ?, nama_fakultas = ?, deskripsi = ?, icon = ?, warna = ? WHERE id = ?");
                $stmt->execute([$kode, $nama, $deskripsi, $icon, $warna, $id]);

                AuditLogger::log('UPDATE', 'Master Fakultas', (string)$id, $nama, $oldData, ['kode' => $kode, 'nama' => $nama, 'deskripsi' => $deskripsi, 'icon' => $icon, 'warna' => $warna]);
                Auth::setFlash('success', "Fakultas '{$nama}' berhasil diperbarui.");
            } else {
                // Create
                $stmt = $this->db->prepare("INSERT INTO fakultas (kode_fakultas, nama_fakultas, deskripsi, icon, warna) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$kode, $nama, $deskripsi, $icon, $warna]);
                $newId = $this->db->lastInsertId();

                AuditLogger::log('CREATE', 'Master Fakultas', (string)$newId, $nama, null, ['kode' => $kode, 'nama' => $nama, 'deskripsi' => $deskripsi, 'icon' => $icon, 'warna' => $warna]);
                Auth::setFlash('success', "Fakultas baru '{$nama}' berhasil ditambahkan.");
            }
        } catch (\PDOException $e) {
            error_log("Error saveFakultas: " . $e->getMessage());
            Auth::setFlash('danger', 'Gagal menyimpan Fakultas: ' . ($e->getCode() == 23000 ? "Kode Fakultas '{$kode}' sudah digunakan." : 'Terjadi kendala pada basis data.'));
        }

        redirect('admin/fakultas');
    }

    public function deleteFakultas(string $id): void {
        if (!Auth::canActionLpmMenu('master_fakultas')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Fakultas.');
            redirect('admin/fakultas');
            return;
        }

        $stmtOld = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmtOld->execute([$id]);
        $fak = $stmtOld->fetch();

        if ($fak) {
            $stmt = $this->db->prepare("DELETE FROM fakultas WHERE id = ?");
            $stmt->execute([$id]);

            AuditLogger::log('DELETE', 'Master Fakultas', (string)$id, $fak['nama_fakultas'], $fak, null);
            Auth::setFlash('success', "Fakultas '{$fak['nama_fakultas']}' beserta data prodi terkait telah dihapus.");
        }

        redirect('admin/fakultas');
    }

    /**
     * Master Program Studi (Prodi)
     */
    public function prodi(): void {
        if (!Auth::canViewLpmMenu('master_prodi')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Master Program Studi.');
            redirect('admin/dashboard');
            return;
        }

        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();

        $stmt = $this->db->query("
            SELECT p.*, f.nama_fakultas, f.kode_fakultas as kode_fak,
                   COUNT(d.id) as total_dokumen,
                   (SELECT u.name FROM users u WHERE u.prodi_id = p.id AND u.role = 'kaprodi' LIMIT 1) as kaprodi_user_name,
                   (SELECT u.name FROM users u WHERE u.prodi_id = p.id AND u.role = 'sekprodi' LIMIT 1) as sekprodi_user_name
            FROM prodis p
            JOIN fakultas f ON p.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY p.id
            ORDER BY f.nama_fakultas ASC, p.nama_prodi ASC
        ");
        $prodiList = $stmt->fetchAll();

        $this->render('super_admin/prodi', [
            'pageTitle' => 'Kelola Master Program Studi',
            'fakultasList' => $fakultasList,
            'prodiList' => $prodiList
        ]);
    }

    public function saveProdi(): void {
        if (!Auth::canActionLpmMenu('master_prodi')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Program Studi.');
            redirect('admin/prodi');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $fakultasId = (int)($_POST['fakultas_id'] ?? 0);
        $kodeProdi = trim($_POST['kode_prodi'] ?? '');
        $namaProdi = trim($_POST['nama_prodi'] ?? '');
        $jenjang = trim($_POST['jenjang'] ?? 'S1');
        $namaKaprodi = trim($_POST['nama_kaprodi'] ?? '');
        $nidnKaprodi = trim($_POST['nidn_kaprodi'] ?? '');
        $namaSekprodi = trim($_POST['nama_sekprodi'] ?? '');
        $nidnSekprodi = trim($_POST['nidn_sekprodi'] ?? '');

        if (empty($fakultasId) || empty($kodeProdi) || empty($namaProdi)) {
            Auth::setFlash('danger', 'Fakultas, Kode Prodi, dan Nama Prodi wajib diisi.');
            redirect('admin/prodi');
        }

        // Pre-validation: Cek duplikasi kode_prodi (unik)
        $checkStmt = $this->db->prepare("SELECT id, nama_prodi FROM prodis WHERE kode_prodi = ?" . ($id ? " AND id != ?" : ""));
        $checkParams = $id ? [$kodeProdi, $id] : [$kodeProdi];
        $checkStmt->execute($checkParams);
        $existing = $checkStmt->fetch();
        if ($existing) {
            Auth::setFlash('danger', "Kode Program Studi '{$kodeProdi}' sudah digunakan oleh Program Studi '{$existing['nama_prodi']}'. Harap gunakan kode prodi yang unik.");
            redirect('admin/prodi');
        }

        try {
            if ($id) {
                $stmtOld = $this->db->prepare("SELECT * FROM prodis WHERE id = ?");
                $stmtOld->execute([$id]);
                $oldData = $stmtOld->fetch();

                $stmt = $this->db->prepare("UPDATE prodis SET fakultas_id = ?, kode_prodi = ?, nama_prodi = ?, jenjang = ?, nama_kaprodi = ?, nidn_kaprodi = ?, nama_sekprodi = ?, nidn_sekprodi = ? WHERE id = ?");
                $stmt->execute([$fakultasId, $kodeProdi, $namaProdi, $jenjang, $namaKaprodi, $nidnKaprodi, $namaSekprodi, $nidnSekprodi, $id]);

                AuditLogger::log('UPDATE', 'Master Prodi', (string)$id, $namaProdi, $oldData, ['kode' => $kodeProdi, 'nama' => $namaProdi, 'kaprodi' => $namaKaprodi, 'sekprodi' => $namaSekprodi], $id, $namaProdi);
                Auth::setFlash('success', "Program Studi '{$namaProdi}' berhasil diperbarui.");
            } else {
                $stmt = $this->db->prepare("INSERT INTO prodis (fakultas_id, kode_prodi, nama_prodi, jenjang, nama_kaprodi, nidn_kaprodi, nama_sekprodi, nidn_sekprodi) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$fakultasId, $kodeProdi, $namaProdi, $jenjang, $namaKaprodi, $nidnKaprodi, $namaSekprodi, $nidnSekprodi]);
                $newId = $this->db->lastInsertId();

                AuditLogger::log('CREATE', 'Master Prodi', (string)$newId, $namaProdi, null, ['kode' => $kodeProdi, 'nama' => $namaProdi, 'jenjang' => $jenjang], (int)$newId, $namaProdi);
                Auth::setFlash('success', "Program Studi baru '{$namaProdi}' berhasil ditambahkan.");
            }
        } catch (\PDOException $e) {
            error_log("Error saveProdi: " . $e->getMessage());
            Auth::setFlash('danger', 'Gagal menyimpan Program Studi: ' . ($e->getCode() == 23000 ? "Kode Program Studi '{$kodeProdi}' sudah digunakan." : 'Terjadi kendala pada basis data.'));
        }

        redirect('admin/prodi');
    }

    public function deleteProdi(string $id): void {
        if (!Auth::canActionLpmMenu('master_prodi')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Program Studi.');
            redirect('admin/prodi');
            return;
        }

        $stmtOld = $this->db->prepare("SELECT * FROM prodis WHERE id = ?");
        $stmtOld->execute([$id]);
        $p = $stmtOld->fetch();

        if ($p) {
            $stmt = $this->db->prepare("DELETE FROM prodis WHERE id = ?");
            $stmt->execute([$id]);

            AuditLogger::log('DELETE', 'Master Prodi', (string)$id, $p['nama_prodi'], $p, null, (int)$id, $p['nama_prodi']);
            Auth::setFlash('success', "Program Studi '{$p['nama_prodi']}' telah dihapus.");
        }

        redirect('admin/prodi');
    }

    /**
     * Master Bidang Standar Dokumen Kustom (Permintaan User: Dapat dikustomisasi Admin LPM)
     */
    public function bidang(): void {
        if (!Auth::canViewLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Master Standar Mutu.');
            redirect('admin/dashboard');
            return;
        }

        $stmt = $this->db->query("
            SELECT b.*, f.kode_fakultas, f.nama_fakultas, COUNT(DISTINCT d.id) as total_dokumen
            FROM bidang_standar b
            LEFT JOIN fakultas f ON b.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON b.id = d.bidang_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY b.id
            ORDER BY COALESCE(b.versi_skema, 'legacy') DESC, b.id ASC
        ");
        $bidangList = $stmt->fetchAll();

        // Fetch sub-bidang standar with total associated documents
        $stmtSub = $this->db->query("
            SELECT s.*, f.kode_fakultas, p.nama_prodi, COUNT(DISTINCT d.id) as total_dokumen
            FROM sub_bidang_standar s
            LEFT JOIN fakultas f ON s.fakultas_id = f.id
            LEFT JOIN prodis p ON s.prodi_id = p.id
            LEFT JOIN ppepp_documents d ON s.id = d.sub_bidang_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY s.id
            ORDER BY s.bidang_id ASC, s.id ASC
        ");
        $allSub = $stmtSub->fetchAll();

        // Fetch 2026+ butir statements with attached document counts
        $stmtButir = $this->db->query("
            SELECT bt.*, f.kode_fakultas, p.nama_prodi, COUNT(DISTINCT CASE WHEN d.id IS NOT NULL THEN d.id END) AS total_dokumen
            FROM standar_butir_items bt
            LEFT JOIN fakultas f ON bt.fakultas_id = f.id
            LEFT JOIN prodis p ON bt.prodi_id = p.id
            LEFT JOIN ppepp_document_butir db ON bt.id = db.butir_id
            LEFT JOIN ppepp_documents d ON db.document_id = d.id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY bt.id
            ORDER BY bt.bidang_id ASC, bt.sub_bidang_id ASC, bt.sort_order ASC, bt.id ASC
        ");
        $allButir = $stmtButir->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $butirBySub = [];
        foreach ($allButir as $bt) {
            $butirBySub[(int)$bt['sub_bidang_id']][] = $bt;
        }

        $subByBidang = [];
        foreach ($allSub as $sub) {
            $sub['butir_items'] = $butirBySub[(int)$sub['id']] ?? [];
            $sub['total_butir'] = count($sub['butir_items']);
            $subByBidang[$sub['bidang_id']][] = $sub;
        }

        foreach ($bidangList as &$b) {
            $b['sub_bidang'] = $subByBidang[$b['id']] ?? [];
            $b['total_sub'] = count($b['sub_bidang']);
            $b['total_butir'] = array_sum(array_map(fn($s) => (int)($s['total_butir'] ?? 0), $b['sub_bidang']));
        }
        unset($b);

        $this->render('super_admin/bidang', [
            'pageTitle' => 'Kelola Master Standar & Bidang Mutu',
            'bidangList' => $bidangList,
            'activeTab' => ($_GET['tab'] ?? '2026') === 'legacy' ? 'legacy' : '2026'
        ]);
    }

    public function saveBidang(): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Standar Mutu.');
            redirect('admin/bidang');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $kode = trim($_POST['kode_bidang'] ?? '');
        $nama = trim($_POST['nama_bidang'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $versiSkema = (($_POST['versi_skema'] ?? '') === '2026') ? '2026' : 'legacy';
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($nama)) {
            Auth::setFlash('danger', 'Nama Standar / Bidang wajib diisi.');
            redirect('admin/bidang?tab=' . $versiSkema);
        }

        if ($id) {
            $stmtOld = $this->db->prepare("SELECT * FROM bidang_standar WHERE id = ?");
            $stmtOld->execute([$id]);
            $oldData = $stmtOld->fetch();
            $keepVersi = ($oldData['versi_skema'] ?? '') ?: $versiSkema;

            $stmt = $this->db->prepare("UPDATE bidang_standar SET kode_bidang = ?, nama_bidang = ?, deskripsi = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$kode, $nama, $deskripsi, $isActive, $id]);

            AuditLogger::log('UPDATE', 'Master Bidang Standar', (string)$id, $nama, $oldData, ['kode' => $kode, 'nama' => $nama, 'is_active' => $isActive]);
            Auth::setFlash('success', "Standar / Bidang '{$nama}' berhasil diperbarui.");
            redirect('admin/bidang?tab=' . $keepVersi);
        } else {
            $stmt = $this->db->prepare("INSERT INTO bidang_standar (kode_bidang, nama_bidang, deskripsi, is_active, versi_skema) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$kode, $nama, $deskripsi, $isActive, $versiSkema]);
            $newId = $this->db->lastInsertId();

            AuditLogger::log('CREATE', 'Master Bidang Standar', (string)$newId, $nama, null, ['kode' => $kode, 'nama' => $nama, 'versi_skema' => $versiSkema, 'is_active' => $isActive]);
            Auth::setFlash('success', "Standar / Bidang baru '{$nama}' berhasil ditambahkan.");
            redirect('admin/bidang?tab=' . $versiSkema);
        }
    }

    public function deleteBidang(string $id): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Standar Mutu.');
            redirect('admin/bidang');
            return;
        }

        $stmtOld = $this->db->prepare("SELECT * FROM bidang_standar WHERE id = ?");
        $stmtOld->execute([$id]);
        $b = $stmtOld->fetch();

        if ($b) {
            // Check if any documents are tied to this bidang
            $stmtDocs = $this->db->prepare("SELECT COUNT(*) FROM ppepp_documents WHERE bidang_id = ? AND deleted_at IS NULL");
            $stmtDocs->execute([$id]);
            $docCount = (int)$stmtDocs->fetchColumn();
            if ($docCount > 0) {
                Auth::setFlash('danger', "Bidang Standar '{$b['nama_bidang']}' tidak dapat dihapus karena masih digunakan oleh {$docCount} dokumen aktif. Silakan nonaktifkan status bidang.");
                redirect('admin/bidang');
            }

            $stmt = $this->db->prepare("DELETE FROM bidang_standar WHERE id = ?");
            $stmt->execute([$id]);

            AuditLogger::log('DELETE', 'Master Bidang Standar', (string)$id, $b['nama_bidang'], $b, null);
            Auth::setFlash('success', "Bidang Standar '{$b['nama_bidang']}' telah dihapus.");
        }

        redirect('admin/bidang');
    }

    /**
     * Master Sub-Bidang Standar Mutu CRUD
     */
    public function saveSubBidang(): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Standar Mutu.');
            redirect('admin/bidang');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $bidangId = !empty($_POST['bidang_id']) ? (int)$_POST['bidang_id'] : null;
        $kode = trim($_POST['kode_sub_bidang'] ?? '');
        $nama = trim($_POST['nama_sub_bidang'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($bidangId)) {
            Auth::setFlash('danger', 'Bidang Standar Mutu induk wajib dipilih.');
            redirect('admin/bidang');
        }

        if (empty($nama)) {
            Auth::setFlash('danger', 'Nama Sub Standar / Kelompok Mutu wajib diisi.');
            redirect('admin/bidang#bidang-' . $bidangId);
        }

        $stmtParentB = $this->db->prepare("SELECT COALESCE(versi_skema, 'legacy') FROM bidang_standar WHERE id = ?");
        $stmtParentB->execute([$bidangId]);
        $parentVersi = $stmtParentB->fetchColumn() ?: 'legacy';

        if ($id) {
            $stmtOld = $this->db->prepare("SELECT * FROM sub_bidang_standar WHERE id = ?");
            $stmtOld->execute([$id]);
            $oldData = $stmtOld->fetch();

            $stmt = $this->db->prepare("UPDATE sub_bidang_standar SET bidang_id = ?, kode_sub_bidang = ?, nama_sub_bidang = ?, deskripsi = ?, is_active = ?, versi_skema = ? WHERE id = ?");
            $stmt->execute([$bidangId, $kode, $nama, $deskripsi, $isActive, $parentVersi, $id]);

            AuditLogger::log('UPDATE', 'Master Sub Standar', (string)$id, $nama, $oldData, ['bidang_id' => $bidangId, 'kode' => $kode, 'nama' => $nama, 'is_active' => $isActive]);
            Auth::setFlash('success', "Standar / Kelompok '{$nama}' berhasil diperbarui.");
        } else {
            $stmt = $this->db->prepare("INSERT INTO sub_bidang_standar (bidang_id, kode_sub_bidang, nama_sub_bidang, deskripsi, is_active, versi_skema) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$bidangId, $kode, $nama, $deskripsi, $isActive, $parentVersi]);
            $newId = $this->db->lastInsertId();

            AuditLogger::log('CREATE', 'Master Sub Standar', (string)$newId, $nama, null, ['bidang_id' => $bidangId, 'kode' => $kode, 'nama' => $nama, 'is_active' => $isActive]);
            Auth::setFlash('success', "Standar / Kelompok baru '{$nama}' berhasil ditambahkan.");
        }

        redirect('admin/bidang?tab=' . $parentVersi . '#bidang-' . $bidangId);
    }

    public function deleteSubBidang(string $id): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Standar Mutu.');
            redirect('admin/bidang');
            return;
        }

        $stmtOld = $this->db->prepare("SELECT s.*, b.nama_bidang FROM sub_bidang_standar s JOIN bidang_standar b ON s.bidang_id = b.id WHERE s.id = ?");
        $stmtOld->execute([$id]);
        $sub = $stmtOld->fetch();

        if ($sub) {
            $bidangId = $sub['bidang_id'];
            // Check if any documents use this sub_bidang_id
            $stmtDocs = $this->db->prepare("SELECT COUNT(*) FROM ppepp_documents WHERE sub_bidang_id = ? AND deleted_at IS NULL");
            $stmtDocs->execute([$id]);
            $usedDocsCount = (int)$stmtDocs->fetchColumn();

            if ($usedDocsCount > 0) {
                Auth::setFlash('danger', "Sub Standar '{$sub['nama_sub_bidang']}' tidak dapat dihapus karena masih digunakan oleh {$usedDocsCount} dokumen aktif. Anda dapat mengubah statusnya menjadi 'Non-Aktif' jika tidak ingin digunakan kembali.");
                redirect('admin/bidang#bidang-' . $bidangId);
            }

            $stmt = $this->db->prepare("DELETE FROM sub_bidang_standar WHERE id = ?");
            $stmt->execute([$id]);

            AuditLogger::log('DELETE', 'Master Sub Standar', (string)$id, $sub['nama_sub_bidang'], $sub, null);
            Auth::setFlash('success', "Sub Standar Mutu '{$sub['nama_sub_bidang']}' berhasil dihapus.");
            redirect('admin/bidang?tab=' . ($sub['versi_skema'] ?? 'legacy') . '#bidang-' . $bidangId);
        }

        redirect('admin/bidang');
    }

    /**
     * Tambah / Ubah Butir Pernyataan Standar Skema 2026/2027+ (LPM)
     */
    public function saveButir(): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Master Standar Mutu.');
            redirect('admin/bidang?tab=2026');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $subBidangId = !empty($_POST['sub_bidang_id']) ? (int)$_POST['sub_bidang_id'] : 0;
        $namaTopik = trim($_POST['nama_topik'] ?? '');
        $nomor = trim($_POST['nomor_standar'] ?? '');
        $pernyataan = trim($_POST['pernyataan_standar'] ?? '');
        $indikator = trim($_POST['indikator'] ?? '');
        $pasal = trim($_POST['referensi_pasal'] ?? '');
        $strategi = trim($_POST['strategi_pemenuhan'] ?? '');
        $pj = trim($_POST['penanggung_jawab'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($subBidangId <= 0 || $nomor === '' || $pernyataan === '') {
            Auth::setFlash('danger', 'Kelompok Standar, Nomor Standar, dan Pernyataan Standar wajib diisi.');
            redirect('admin/bidang?tab=2026');
            return;
        }

        $stmtParent = $this->db->prepare("SELECT bidang_id FROM sub_bidang_standar WHERE id = ?");
        $stmtParent->execute([$subBidangId]);
        $bidangId = (int)$stmtParent->fetchColumn();
        if ($bidangId <= 0) {
            Auth::setFlash('danger', 'Kelompok Standar tidak ditemukan.');
            redirect('admin/bidang?tab=2026');
            return;
        }

        if ($id) {
            $stmt = $this->db->prepare("
                UPDATE standar_butir_items
                SET bidang_id = ?, sub_bidang_id = ?, nama_topik = ?, nomor_standar = ?, pernyataan_standar = ?, indikator = ?, referensi_pasal = ?, strategi_pemenuhan = ?, penanggung_jawab = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$bidangId, $subBidangId, $namaTopik, $nomor, $pernyataan, $indikator, $pasal, $strategi, $pj, $isActive, $id]);
            AuditLogger::log('UPDATE', 'Master Butir Standar 2026', (string)$id, "No. {$nomor}", null, ['nomor' => $nomor, 'sub_bidang_id' => $subBidangId]);
            Auth::setFlash('success', "Butir Standar No. {$nomor} berhasil diperbarui.");
        } else {
            $stmtMax = $this->db->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM standar_butir_items WHERE bidang_id = ?");
            $stmtMax->execute([$bidangId]);
            $nextSort = (int)$stmtMax->fetchColumn();

            $stmt = $this->db->prepare("
                INSERT INTO standar_butir_items (bidang_id, sub_bidang_id, nama_topik, nomor_standar, pernyataan_standar, indikator, referensi_pasal, strategi_pemenuhan, penanggung_jawab, scope, created_by_role, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'universitas', 'lpm', ?, ?)
            ");
            $stmt->execute([$bidangId, $subBidangId, $namaTopik, $nomor, $pernyataan, $indikator, $pasal, $strategi, $pj, $nextSort, $isActive]);
            $newId = (int)$this->db->lastInsertId();
            AuditLogger::log('CREATE', 'Master Butir Standar 2026', (string)$newId, "No. {$nomor}", null, ['nomor' => $nomor, 'sub_bidang_id' => $subBidangId]);
            Auth::setFlash('success', "Butir Standar baru No. {$nomor} berhasil ditambahkan.");
        }

        redirect('admin/bidang?tab=2026#bidang-' . $bidangId);
    }

    public function deleteButir(string $id): void {
        if (!Auth::canActionLpmMenu('master_bidang')) {
            Auth::setFlash('danger', 'Akses ditolak.');
            redirect('admin/bidang?tab=2026');
            return;
        }
        $butirId = (int)$id;
        $stmt = $this->db->prepare("SELECT * FROM standar_butir_items WHERE id = ?");
        $stmt->execute([$butirId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            redirect('admin/bidang?tab=2026');
            return;
        }
        $stmtCnt = $this->db->prepare("
            SELECT COUNT(*) FROM ppepp_document_butir db
            JOIN ppepp_documents d ON db.document_id = d.id
            WHERE db.butir_id = ? AND d.deleted_at IS NULL
        ");
        $stmtCnt->execute([$butirId]);
        $usedCnt = (int)$stmtCnt->fetchColumn();
        if ($usedCnt > 0) {
            $this->db->prepare("UPDATE standar_butir_items SET is_active = 0 WHERE id = ?")->execute([$butirId]);
            Auth::setFlash('warning', "Butir Standar No. {$row['nomor_standar']} dinonaktifkan karena sudah digunakan oleh {$usedCnt} dokumen aktif.");
        } else {
            $this->db->prepare("DELETE FROM standar_butir_items WHERE id = ?")->execute([$butirId]);
            AuditLogger::log('DELETE', 'Master Butir Standar 2026', (string)$butirId, "No. {$row['nomor_standar']}", $row, null);
            Auth::setFlash('success', "Butir Standar No. {$row['nomor_standar']} berhasil dihapus.");
        }
        redirect('admin/bidang?tab=2026#bidang-' . (int)$row['bidang_id']);
    }

    /**
     * Manajemen Pengguna (Users & Roles)
     */
    public function users(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Menu Manajemen Pengguna khusus diperuntukkan bagi Admin.');
            redirect('admin/dashboard');
            return;
        }

        $fakultasList = $this->db->query("SELECT id, kode_fakultas, nama_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();
        $prodiList = $this->db->query("SELECT p.id, p.nama_prodi, p.jenjang, f.nama_fakultas FROM prodis p JOIN fakultas f ON p.fakultas_id = f.id ORDER BY p.nama_prodi ASC")->fetchAll();

        $stmt = $this->db->query("
            SELECT u.*, p.nama_prodi, p.jenjang, 
                   COALESCE(f_direct.nama_fakultas, f_prodi.nama_fakultas) as nama_fakultas,
                   COALESCE(u.fakultas_id, p.fakultas_id) as resolved_fakultas_id
            FROM users u
            LEFT JOIN prodis p ON u.prodi_id = p.id
            LEFT JOIN fakultas f_prodi ON p.fakultas_id = f_prodi.id
            LEFT JOIN fakultas f_direct ON u.fakultas_id = f_direct.id
            ORDER BY u.role ASC, u.name ASC
        ");
        $usersList = $stmt->fetchAll();

        // Ambil riwayat penugasan resmi untuk setiap akun dari user_assignments
        $allAssignments = $this->db->query("
            SELECT ua.*, f.nama_fakultas, f.kode_fakultas, p.nama_prodi, p.jenjang 
            FROM user_assignments ua
            LEFT JOIN fakultas f ON ua.fakultas_id = f.id
            LEFT JOIN prodis p ON ua.prodi_id = p.id
            ORDER BY ua.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $assignmentsByUser = [];
        foreach ($allAssignments as $a) {
            $assignmentsByUser[$a['user_id']][] = $a;
        }

        foreach ($usersList as &$user) {
            $user['assignments'] = $assignmentsByUser[$user['id']] ?? [];
        }
        unset($user);

        $this->render('super_admin/users', [
            'pageTitle' => 'Manajemen Pengguna & Hak Akses',
            'fakultasList' => $fakultasList,
            'prodiList' => $prodiList,
            'usersList' => $usersList
        ]);
    }

    public function saveUser(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak mengelola data pengguna.');
            redirect('admin/dashboard');
            return;
        }

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $accountType = trim($_POST['account_type'] ?? 'fakultas_prodi');

        if (empty($name) || empty($email)) {
            Auth::setFlash('danger', 'Nama Lengkap dan Alamat Email wajib diisi.');
            redirect('admin/users');
            return;
        }

        // Cek apakah admin sedang mengedit akunnya sendiri
        $isSelfEdit = ($id && $id === Auth::id());

        // Ambil data lama jika mode edit
        $oldData = null;
        if ($id) {
            $stmtOld = $this->db->prepare("SELECT id, name, email, role, prodi_id, fakultas_id, is_active FROM users WHERE id = ?");
            $stmtOld->execute([$id]);
            $oldData = $stmtOld->fetch();
            if (!$oldData) {
                Auth::setFlash('danger', 'Pengguna tidak ditemukan.');
                redirect('admin/users');
                return;
            }
        }

        // Cek duplikasi email agar tidak terjadi crash / layar kosong karena constraint database
        $checkSql = "SELECT id, name, role FROM users WHERE LOWER(email) = LOWER(?)";
        $checkParams = [$email];
        if ($id) {
            $checkSql .= " AND id != ?";
            $checkParams[] = $id;
        }
        $checkSql .= " LIMIT 1";
        $stmtCheck = $this->db->prepare($checkSql);
        $stmtCheck->execute($checkParams);
        $existingUser = $stmtCheck->fetch();

        if ($existingUser) {
            $roleLabel = match($existingUser['role']) {
                'super_admin', 'admin_lpm' => 'Admin (Super Admin)',
                'kepala_lpm'                => 'Kepala LPM',
                'sekretaris_lpm'            => 'Sekretaris LPM',
                'ketua_pusat_spm'           => 'Ketua Pusat SPM',
                'ketua_pusat_ami'           => 'Ketua Pusat AMI',
                'ketua_pusat_pemeringkatan' => 'Ketua Pusat Pemeringkatan',
                'tu_lpm'                    => 'TU LPM',
                'dekan'                     => 'Dekan Fakultas',
                'wadek'                     => 'Wakil Dekan',
                'gpm'                       => 'GPM Fakultas',
                'kaprodi'                   => 'Kaprodi',
                'sekprodi'                  => 'Sekprodi',
                'pengguna'                  => 'Pengguna Publik (Akses Penuh)',
                'testing'                   => 'Akun Testing (Multi-Role)',
                default                     => ucfirst($existingUser['role'])
            };
            Auth::setFlash('danger', "Peringatan: Alamat email '<strong>" . htmlspecialchars($email) . "</strong>' sudah terdaftar dalam sistem atas nama <strong>" . htmlspecialchars($existingUser['name']) . "</strong> ({$roleLabel}). Silakan gunakan alamat email yang lain.");
            redirect('admin/users');
            return;
        }

        // ================= PENENTUAN PENUGASAN & ROLE =================
        $assignmentsToSave = [];

        // Proteksi: Admin yang sedang login tidak dapat mengubah perannya sendiri
        if ($isSelfEdit && (Auth::isSuperAdmin() || Auth::isRootAdmin())) {
            $primaryRole = $oldData['role'] ?? 'super_admin';
            $primaryFakultasId = null;
            $primaryProdiId = null;
            $assignmentsToSave[] = [
                'role' => $primaryRole,
                'fakultas_id' => null,
                'prodi_id' => null
            ];
        } elseif ($accountType === 'fakultas_prodi') {
            $fakultasId = !empty($_POST['fakultas_id']) ? (int)$_POST['fakultas_id'] : null;
            if (!$fakultasId) {
                Auth::setFlash('danger', 'Silakan pilih Fakultas untuk penugasan tingkat Fakultas / Program Studi.');
                redirect('admin/users');
                return;
            }

            $dekanatRoles = $_POST['dekanat_roles'] ?? []; // ['dekan', 'wadek']
            $prodiRoles   = $_POST['prodi_roles'] ?? [];   // ['kaprodi', 'sekprodi']
            $prodiIds     = $_POST['prodi_ids'] ?? [];     // [1, 2]
            $roleNamaGelar = $_POST['role_nama_gelar'] ?? [];
            $prodiNamaGelar = $_POST['prodi_nama_gelar'] ?? [];

            // 1. Tambah penugasan Dekanat jika dipilih
            foreach ($dekanatRoles as $dRole) {
                if (in_array($dRole, ['dekan', 'wadek'], true)) {
                    $namaGelar = !empty($roleNamaGelar[$dRole]) ? trim($roleNamaGelar[$dRole]) : null;
                    $assignmentsToSave[] = [
                        'role' => $dRole,
                        'fakultas_id' => $fakultasId,
                        'prodi_id' => null,
                        'nama_lengkap_gelar' => $namaGelar
                    ];
                }
            }

            // 2. Tambah penugasan Prodi jika dipilih
            foreach ($prodiRoles as $pRole) {
                if (in_array($pRole, ['kaprodi', 'sekprodi'], true)) {
                    foreach ($prodiIds as $prId) {
                        $prId = (int)$prId;
                        if ($prId > 0) {
                            $namaGelar = !empty($prodiNamaGelar[$prId]) ? trim($prodiNamaGelar[$prId]) : null;
                            $assignmentsToSave[] = [
                                'role' => $pRole,
                                'fakultas_id' => $fakultasId,
                                'prodi_id' => $prId,
                                'nama_lengkap_gelar' => $namaGelar
                            ];
                        }
                    }
                }
            }

            if (empty($assignmentsToSave)) {
                Auth::setFlash('danger', 'Mohon pilih minimal satu penugasan (Tingkat Dekanat atau Program Studi yang dikelola).');
                redirect('admin/users');
                return;
            }

            // Tetapkan peran utama (primary role) untuk kompatibilitas tabel users
            $primaryAssignment = $assignmentsToSave[0];
            $primaryRole = $primaryAssignment['role'];
            $primaryFakultasId = $primaryAssignment['fakultas_id'];
            $primaryProdiId = $primaryAssignment['prodi_id'];

        } elseif ($accountType === 'gpm') {
            $fakultasId = !empty($_POST['gpm_fakultas_id']) ? (int)$_POST['gpm_fakultas_id'] : null;
            if (!$fakultasId) {
                Auth::setFlash('danger', 'Silakan pilih Fakultas untuk penugasan GPM.');
                redirect('admin/users');
                return;
            }
            $roleNamaGelar = $_POST['role_nama_gelar'] ?? [];
            $namaGelar = !empty($roleNamaGelar['gpm']) ? trim($roleNamaGelar['gpm']) : null;

            $primaryRole = 'gpm';
            $primaryFakultasId = $fakultasId;
            $primaryProdiId = null;
            $assignmentsToSave[] = [
                'role' => 'gpm',
                'fakultas_id' => $fakultasId,
                'prodi_id' => null,
                'nama_lengkap_gelar' => $namaGelar
            ];

        } elseif ($accountType === 'lpm') {
            $lpmRole = trim($_POST['lpm_role'] ?? 'super_admin');
            if (!in_array($lpmRole, Auth::LPM_ROLES, true)) {
                $lpmRole = 'super_admin';
            }
            $roleNamaGelar = $_POST['role_nama_gelar'] ?? [];
            $namaGelar = !empty($roleNamaGelar['lpm']) ? trim($roleNamaGelar['lpm']) : null;

            $primaryRole = $lpmRole;
            $primaryFakultasId = null;
            $primaryProdiId = null;
            $assignmentsToSave[] = [
                'role' => $primaryRole,
                'fakultas_id' => null,
                'prodi_id' => null,
                'nama_lengkap_gelar' => $namaGelar
            ];

        } else {
            // Pengguna Publik atau Testing
            $otherRole = trim($_POST['other_role'] ?? 'pengguna');
            if (!in_array($otherRole, ['pengguna', 'testing'], true)) {
                $otherRole = 'pengguna';
            }
            $primaryRole = $otherRole;
            $primaryFakultasId = null;
            $primaryProdiId = null;
            $assignmentsToSave[] = [
                'role' => $primaryRole,
                'fakultas_id' => null,
                'prodi_id' => null
            ];
        }

        try {
            if ($id) {
                $stmt = $this->db->prepare("UPDATE users SET name = ?, email = ?, role = ?, prodi_id = ?, fakultas_id = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $email, $primaryRole, $primaryProdiId, $primaryFakultasId, $isActive, $id]);

                $targetUserId = $id;
                AuditLogger::log('UPDATE', 'Manajemen User', (string)$id, $name, $oldData, [
                    'name' => $name, 
                    'email' => $email, 
                    'primary_role' => $primaryRole, 
                    'assignments_count' => count($assignmentsToSave),
                    'is_active' => $isActive
                ]);
                Auth::setFlash('success', "Akun pengguna '{$name}' dan penugasan perannya berhasil diperbarui.");
            } else {
                $plainPwd = '-(Diatur via Google SSO)-';
                $hashed = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);

                $stmt = $this->db->prepare("INSERT INTO users (name, email, password, password_plain, role, prodi_id, fakultas_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed, $plainPwd, $primaryRole, $primaryProdiId, $primaryFakultasId, $isActive]);
                $targetUserId = (int)$this->db->lastInsertId();

                AuditLogger::log('CREATE', 'Manajemen User', (string)$targetUserId, $name, null, [
                    'name' => $name, 
                    'email' => $email, 
                    'primary_role' => $primaryRole, 
                    'assignments_count' => count($assignmentsToSave)
                ]);
                Auth::setFlash('success', "Akun pengguna baru '{$name}' ({$email}) berhasil didaftarkan ke sistem.");
            }

            // Sinkronkan ke tabel user_assignments
            $this->db->prepare("DELETE FROM user_assignments WHERE user_id = ?")->execute([$targetUserId]);
            $stmtInsAssign = $this->db->prepare("INSERT INTO user_assignments (user_id, role, fakultas_id, prodi_id, nama_lengkap_gelar) VALUES (?, ?, ?, ?, ?)");
            foreach ($assignmentsToSave as $asg) {
                $stmtInsAssign->execute([$targetUserId, $asg['role'], $asg['fakultas_id'], $asg['prodi_id'], $asg['nama_lengkap_gelar'] ?? null]);
            }

            // Jika mengedit akun sendiri, segarkan sesi profil
            if ($isSelfEdit) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
            }

        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'Duplicate entry') || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                Auth::setFlash('danger', "Peringatan: Alamat email '<strong>" . htmlspecialchars($email) . "</strong>' sudah terdaftar dalam sistem. Mohon gunakan alamat email lain.");
            } else {
                Auth::setFlash('danger', "Terjadi kesalahan database saat menyimpan data pengguna: " . htmlspecialchars($e->getMessage()));
            }
        }

        redirect('admin/users');
    }

    public function deleteUser(string $id): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak menghapus akun pengguna.');
            redirect('admin/dashboard');
            return;
        }

        if ((int)$id === Auth::id()) {
            Auth::setFlash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
            redirect('admin/users');
        }

        $stmtOld = $this->db->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
        $stmtOld->execute([$id]);
        $u = $stmtOld->fetch();

        if ($u) {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            AuditLogger::log('DELETE', 'Manajemen User', (string)$id, $u['name'], $u, null);
            Auth::setFlash('success', "Pengguna '{$u['name']}' telah dihapus.");
        }

        redirect('admin/users');
    }

    /**
     * Monitoring Unggah Dokumen PPEPP oleh Admin Prodi
     */
    public function monitoringDokumen(): void {
        $fakultasId = !empty($_GET['fakultas_id']) ? (int)$_GET['fakultas_id'] : '';
        $prodiId    = !empty($_GET['prodi_id']) ? (int)$_GET['prodi_id'] : '';
        $siklus     = trim($_GET['siklus'] ?? '');
        $aksi       = trim($_GET['aksi'] ?? '');
        $startDate  = trim($_GET['start_date'] ?? '');
        $endDate    = trim($_GET['end_date'] ?? '');

        // Base Query: Focus purely on Dokumen PPEPP activities
        $sql = "
            SELECT a.*, 
                   p.nama_prodi, p.kode_prodi, p.jenjang,
                   f.nama_fakultas, f.kode_fakultas,
                   d.nama_dokumen as doc_nama, d.siklus as doc_siklus,
                   d.jenis_upload, d.file_path, d.external_link, d.deleted_at as doc_deleted,
                   b.nama_bidang
            FROM audit_logs a
            LEFT JOIN prodis p ON a.prodi_id = p.id
            LEFT JOIN fakultas f ON p.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON a.target_id = d.id
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            WHERE a.modul = 'Dokumen PPEPP'
        ";
        $params = [];

        if ($fakultasId) {
            $sql .= " AND p.fakultas_id = ?";
            $params[] = $fakultasId;
        }

        if ($prodiId) {
            $sql .= " AND a.prodi_id = ?";
            $params[] = $prodiId;
        }

        if ($aksi) {
            $sql .= " AND a.aksi = ?";
            $params[] = $aksi;
        }

        if ($siklus) {
            $sql .= " AND (d.siklus = ? OR a.new_values LIKE ? OR a.old_values LIKE ?)";
            $params[] = $siklus;
            $params[] = '%"siklus":"' . $siklus . '"%';
            $params[] = '%"siklus":"' . $siklus . '"%';
        }

        if ($startDate) {
            $sql .= " AND DATE(a.created_at) >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $sql .= " AND DATE(a.created_at) <= ?";
            $params[] = $endDate;
        }

        $sql .= " ORDER BY a.created_at DESC LIMIT 100";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $activities = $stmt->fetchAll();

        // Statistics
        $totalUploads = $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE modul='Dokumen PPEPP' AND aksi='CREATE'")->fetchColumn();
        $totalUpdates = $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE modul='Dokumen PPEPP' AND aksi='UPDATE'")->fetchColumn();
        $totalArchives = $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE modul='Dokumen PPEPP' AND aksi='DELETE'")->fetchColumn();
        $totalThisMonth = $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE modul='Dokumen PPEPP' AND aksi='CREATE' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn();

        // Master lists for filters
        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();
        $prodiList = $this->db->query("SELECT id, fakultas_id, nama_prodi, kode_prodi, jenjang FROM prodis ORDER BY nama_prodi ASC")->fetchAll();

        $this->render('super_admin/monitoring_dokumen', [
            'pageTitle' => 'Monitoring Unggah Dokumen PPEPP',
            'activities' => $activities,
            'fakultasList' => $fakultasList,
            'prodiList' => $prodiList,
            'filters' => [
                'fakultas_id' => $fakultasId,
                'prodi_id' => $prodiId,
                'siklus' => $siklus,
                'aksi' => $aksi,
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'stats' => [
                'total_uploads' => (int)$totalUploads,
                'total_updates' => (int)$totalUpdates,
                'total_archives' => (int)$totalArchives,
                'this_month' => (int)$totalThisMonth
            ]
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
     * Pusat Review Dokumen Mutu Terpusat (Admin LPM / Super Admin)
     */
    public function reviewHub(): void {
        if (!Auth::canViewLpmMenu('review_dokumen')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Pusat Review Dokumen.');
            redirect('admin/dashboard');
            return;
        }

        // Parameter pagination & filter
        $statusFilter  = trim($_GET['status'] ?? 'perlu_tindakan');
        $fakultasId    = !empty($_GET['fakultas_id']) ? (int)$_GET['fakultas_id'] : 0;
        $prodiId       = !empty($_GET['prodi_id']) ? (int)$_GET['prodi_id'] : 0;
        $siklusFilter  = strtolower(trim($_GET['siklus'] ?? ''));
        $bidangId      = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : 0;
        $subBidangId   = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirId       = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $tahunAkademik = trim($_GET['tahun_akademik'] ?? '');
        $search        = trim($_GET['search'] ?? $_GET['q'] ?? '');
        $perPage       = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Kondisi dasar dokumen review LPM
        $baseLpmCondition = "
            d.deleted_at IS NULL 
            AND d.status_review != 'draft'
            AND d.status_review NOT IN ('menunggu_review_gpm', 'revisi_gpm')
            AND (
                d.status_review IN ('menunggu_review_lpm', 'revisi_lpm', 'perlu_perbaikan', 'sesuai')
                OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm')
                OR (d.level = 'universitas')
            )
        ";

        // Hitung statistik review terpusat LPM secara kilat dengan 1 agregasi SQL
        $stmtStats = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as menunggu_review_lpm,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as belum_direview,
                SUM(CASE WHEN d.status_review = 'sudah_diperbaiki' THEN 1 ELSE 0 END) as sudah_diperbaiki,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview', 'sudah_diperbaiki') THEN 1 ELSE 0 END) as perlu_tindakan,
                SUM(CASE WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm') THEN 1 ELSE 0 END) as perlu_perbaikan,
                SUM(CASE WHEN d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'penetapan' THEN 1 ELSE 0 END) as penetapan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pelaksanaan' THEN 1 ELSE 0 END) as pelaksanaan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'evaluasi' THEN 1 ELSE 0 END) as evaluasi,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pengendalian' THEN 1 ELSE 0 END) as pengendalian,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'peningkatan' THEN 1 ELSE 0 END) as peningkatan
            FROM ppepp_documents d
            WHERE {$baseLpmCondition}
        ");
        $rawStats = $stmtStats->fetch() ?: [];

        $reviewStats = [
            'total'               => (int)($rawStats['total'] ?? 0),
            'perlu_tindakan'      => (int)($rawStats['perlu_tindakan'] ?? 0),
            'menunggu_review_lpm' => (int)($rawStats['menunggu_review_lpm'] ?? 0),
            'belum_direview'      => (int)($rawStats['belum_direview'] ?? 0),
            'sudah_diperbaiki'    => (int)($rawStats['sudah_diperbaiki'] ?? 0),
            'perlu_perbaikan'     => (int)($rawStats['perlu_perbaikan'] ?? 0),
            'sesuai'              => (int)($rawStats['sesuai'] ?? 0)
        ];

        $cycleStats = [
            'penetapan'    => (int)($rawStats['penetapan'] ?? 0),
            'pelaksanaan'  => (int)($rawStats['pelaksanaan'] ?? 0),
            'evaluasi'     => (int)($rawStats['evaluasi'] ?? 0),
            'pengendalian' => (int)($rawStats['pengendalian'] ?? 0),
            'peningkatan'  => (int)($rawStats['peningkatan'] ?? 0)
        ];

        // Bangun kondisi WHERE sesuai filter aktif
        $where = [$baseLpmCondition];
        $params = [];

        // Filter status
        if ($statusFilter === 'perlu_tindakan') {
            $where[] = "(d.status_review IN ('menunggu_review_lpm', 'belum_direview') OR d.status_review = 'sudah_diperbaiki')";
        } elseif ($statusFilter === 'menunggu_review_lpm' || $statusFilter === 'belum_direview') {
            $where[] = "d.status_review IN ('menunggu_review_lpm', 'belum_direview')";
        } elseif ($statusFilter === 'sudah_diperbaiki') {
            $where[] = "d.status_review = 'sudah_diperbaiki'";
        } elseif ($statusFilter === 'perlu_perbaikan') {
            $where[] = "d.status_review IN ('perlu_perbaikan', 'revisi_lpm')";
        } elseif ($statusFilter === 'sesuai') {
            $where[] = "d.status_review = 'sesuai'";
        } // jika 'all', tampilkan semua status

        // Filter fakultas
        if (!empty($fakultasId)) {
            $where[] = "(d.fakultas_id = :fakultas1 OR p.fakultas_id = :fakultas2)";
            $params[':fakultas1'] = $fakultasId;
            $params[':fakultas2'] = $fakultasId;
        }

        // Filter prodi
        if (!empty($prodiId)) {
            $where[] = "d.prodi_id = :prodi";
            $params[':prodi'] = $prodiId;
        }

        // Filter siklus
        if (!empty($siklusFilter) && in_array($siklusFilter, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = :siklus";
            $params[':siklus'] = $siklusFilter;
        }

        // Filter bidang / standar / kelompok / butir (adaptif multi-standar)
        if ($bidangId > 0 || $subBidangId > 0 || $butirId > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidangId, $subBidangId, $butirId, true, 'hub');
            foreach ($stdFlt['clauses'] as $cl) {
                $where[] = $cl;
            }
            $params = array_merge($params, $stdFlt['params']);
        }

        // Filter tahun akademik
        if (!empty($tahunAkademik)) {
            $where[] = "d.tahun_akademik = :tahun";
            $params[':tahun'] = $tahunAkademik;
        }

        // Search query
        if (!empty($search)) {
            $where[] = "(d.nama_dokumen LIKE :s1 OR d.nomor_dokumen LIKE :s2 OR u.name LIKE :s3 OR p.nama_prodi LIKE :s4 OR f.nama_fakultas LIKE :s5)";
            $searchParam = '%' . $search . '%';
            $params[':s1'] = $searchParam;
            $params[':s2'] = $searchParam;
            $params[':s3'] = $searchParam;
            $params[':s4'] = $searchParam;
            $params[':s5'] = $searchParam;
        }

        $whereClause = implode(" AND ", $where);

        // Hitung total data yang cocok
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*)
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON (f.id = COALESCE(d.fakultas_id, p.fakultas_id))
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

        // Ambil data hanya sejumlah $perPage (default 50 dokumen)
        $stmtDocs = $this->db->prepare("
            SELECT d.*, 
                   b.nama_bidang, b.kode_bidang, 
                   sb.nama_sub_bidang, sb.kode_sub_bidang, 
                   p.nama_prodi, p.kode_prodi, p.jenjang,
                   f.id as calculated_fakultas_id, f.nama_fakultas, f.kode_fakultas,
                   u.name as uploader_name, 
                   r.name as reviewer_name,
                   gpm_u.name as gpm_reviewer_name
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN fakultas f ON (f.id = COALESCE(d.fakultas_id, p.fakultas_id))
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users r ON d.reviewed_by = r.id
            LEFT JOIN users gpm_u ON d.gpm_reviewed_by = gpm_u.id
            WHERE {$whereClause}
            ORDER BY 
              CASE 
                WHEN d.status_review = 'menunggu_review_lpm' THEN 1
                WHEN d.status_review = 'sudah_diperbaiki' THEN 2
                WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm') THEN 3
                WHEN d.status_review = 'sesuai' THEN 4
                ELSE 5
              END ASC,
              d.updated_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmtDocs->execute($params);
        $documents = $stmtDocs->fetchAll();

        // Lampirkan data file HANYA untuk dokumen di halaman aktif ini (cepat dan hemat memori)
        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        // Jika request via AJAX, return JSON langsung
        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $rowNo = $startNum;
            require ROOT_PATH . '/views/super_admin/review_hub_rows.php';
            $rowsHtml = ob_get_clean();

            echo json_encode([
                'success'      => true,
                'html'         => $rowsHtml,
                'page'         => $page,
                'per_page'     => $perPage,
                'total'        => $totalFiltered,
                'total_pages'  => $totalPages,
                'start_num'    => $startNum,
                'end_num'      => $endNum,
                'review_stats' => $reviewStats,
                'cycle_stats'  => $cycleStats
            ]);
            exit;
        }

        // Master lists untuk filter terpusat
        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();
        $prodiList = $this->db->query("SELECT id, fakultas_id, nama_prodi, kode_prodi, jenjang FROM prodis ORDER BY nama_prodi ASC")->fetchAll();
        $bidangList = $this->db->query("
            SELECT b.id, b.nama_bidang, b.kode_bidang, COALESCE(b.versi_skema, 'legacy') AS versi_skema, b.scope, b.fakultas_id, f.kode_fakultas 
            FROM bidang_standar b 
            LEFT JOIN fakultas f ON b.fakultas_id = f.id 
            WHERE b.is_active = 1 
            ORDER BY COALESCE(b.versi_skema, 'legacy') DESC, b.id ASC
        ")->fetchAll();

        // Data Ringkasan Kepatuhan per Unit (Prodi) untuk Tab 2
        $stmtProdiSummary = $this->db->query("
            SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang, p.fakultas_id, f.nama_fakultas, f.kode_fakultas, p.nama_kaprodi,
                   COUNT(d.id) as total_dokumen,
                   SUM(CASE WHEN (d.status_review = 'menunggu_review_lpm' OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm')) AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as perlu_review_count,
                   SUM(CASE WHEN d.status_review = 'menunggu_review_lpm' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as belum_direview_count,
                   SUM(CASE WHEN d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as sudah_diperbaiki_count,
                   SUM(CASE WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm', 'revisi_gpm') AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as revisi_count,
                   SUM(CASE WHEN d.status_review = 'sesuai' AND d.deleted_at IS NULL THEN 1 ELSE 0 END) as sesuai_count
            FROM prodis p
            JOIN fakultas f ON p.fakultas_id = f.id
            LEFT JOIN ppepp_documents d ON p.id = d.prodi_id AND d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY p.id
            ORDER BY f.nama_fakultas ASC, p.jenjang ASC, p.nama_prodi ASC
        ");
        $prodiSummaries = $stmtProdiSummary->fetchAll();

        // Rekapitulasi Tingkat Fakultas via agregasi cepat (bebas N+1 query & hemat RAM/DOM)
        $stmtFakSummary = $this->db->query("
            SELECT 
                f.id, f.kode_fakultas, f.nama_fakultas, f.nama_dekan,
                COALESCE(doc_agg.total_dokumen_fakultas, 0) as total_dokumen_fakultas,
                COALESCE(doc_agg.perlu_review_count, 0) as perlu_review_count,
                COALESCE(doc_agg.revisi_count, 0) as revisi_count,
                COALESCE(doc_agg.sesuai_count, 0) as sesuai_count,
                COALESCE(cyc_agg.total_cycles, 0) as total_cycles
            FROM fakultas f
            LEFT JOIN (
                SELECT 
                    COALESCE(d.fakultas_id, p.fakultas_id) as f_id,
                    COUNT(d.id) as total_dokumen_fakultas,
                    SUM(CASE WHEN (d.status_review = 'menunggu_review_lpm' OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm') OR d.status_review = 'belum_direview') THEN 1 ELSE 0 END) as perlu_review_count,
                    SUM(CASE WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm', 'revisi_gpm') THEN 1 ELSE 0 END) as revisi_count,
                    SUM(CASE WHEN d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai_count
                FROM ppepp_documents d
                LEFT JOIN prodis p ON d.prodi_id = p.id
                WHERE d.deleted_at IS NULL AND d.status_review != 'draft'
                GROUP BY COALESCE(d.fakultas_id, p.fakultas_id)
            ) doc_agg ON f.id = doc_agg.f_id
            LEFT JOIN (
                SELECT 
                    COALESCE(c.fakultas_id, p.fakultas_id) as f_id,
                    COUNT(c.id) as total_cycles
                FROM ppepp_cycles c
                LEFT JOIN prodis p ON c.prodi_id = p.id
                WHERE c.deleted_at IS NULL
                GROUP BY COALESCE(c.fakultas_id, p.fakultas_id)
            ) cyc_agg ON f.id = cyc_agg.f_id
            ORDER BY f.id ASC
        ");
        $fakultasSummaries = $stmtFakSummary->fetchAll();
        foreach ($fakultasSummaries as &$f) {
            $tot = (int)$f['total_dokumen_fakultas'];
            $acc = (int)$f['sesuai_count'];
            $f['progres_kepatuhan'] = $tot > 0 ? round(($acc / $tot) * 100) : 0;
            $f['cycles'] = []; // Dimuat on-demand via AJAX untuk performa instan tanpa lag
        }
        unset($f);

        $this->render('super_admin/review_hub', [
            'pageTitle'         => 'Pusat Review Dokumen Mutu PPEPP',
            'documents'         => $documents,
            'reviewStats'       => $reviewStats,
            'cycleStats'        => $cycleStats,
            'fakultasList'      => $fakultasList,
            'prodiList'         => $prodiList,
            'bidangList'        => $bidangList,
            'prodiSummaries'    => $prodiSummaries,
            'fakultasSummaries' => $fakultasSummaries,
            'page'              => $page,
            'perPage'           => $perPage,
            'totalFiltered'     => $totalFiltered,
            'totalPages'        => $totalPages,
            'startNum'          => $startNum,
            'endNum'            => $endNum,
            'currentStatus'     => $statusFilter,
            'currentFakultas'   => $fakultasId,
            'currentProdi'      => $prodiId,
            'currentSiklus'     => $siklusFilter,
            'currentBidang'     => $bidangId,
            'currentTahun'      => $tahunAkademik,
            'currentSearch'     => $search
        ]);
    }

        /**
     * AJAX endpoint: Mengambil 15 siklus terbaru suatu fakultas on-demand
     * Mencegah DOM freeze dan menghemat puluhan megabyte HTML
     */
    public function fakultasCyclesAjax(string $fakultasId): void {
        header('Content-Type: application/json; charset=utf-8');
        $fakId = (int)$fakultasId;

        $stmtFak = $this->db->prepare("SELECT id, nama_fakultas, kode_fakultas FROM fakultas WHERE id = ?");
        $stmtFak->execute([$fakId]);
        $fak = $stmtFak->fetch();

        if (!$fak) {
            echo json_encode(['success' => false, 'message' => 'Fakultas tidak ditemukan']);
            exit;
        }

        // Ambil total siklus
        $stmtCount = $this->db->prepare("
            SELECT COUNT(*) 
            FROM ppepp_cycles c
            LEFT JOIN prodis p ON c.prodi_id = p.id
            WHERE (c.fakultas_id = ? OR p.fakultas_id = ?) AND c.deleted_at IS NULL
        ");
        $stmtCount->execute([$fakId, $fakId]);
        $totalCycles = (int)$stmtCount->fetchColumn();

        if ($totalCycles === 0) {
            $html = '<div class="p-4 text-center text-muted small"><i class="fas fa-folder-open fa-2x opacity-50 mb-2 d-block"></i>Belum ada judul siklus dokumen PPEPP yang diunggah untuk fakultas ini.</div>';
            echo json_encode(['success' => true, 'total_cycles' => 0, 'html' => $html]);
            exit;
        }

        // Ambil 15 siklus terbaru
        $stmtCycles = $this->db->prepare("
            SELECT c.*, p.nama_prodi, p.jenjang
            FROM ppepp_cycles c
            LEFT JOIN prodis p ON c.prodi_id = p.id
            WHERE (c.fakultas_id = ? OR p.fakultas_id = ?) AND c.deleted_at IS NULL
            ORDER BY c.created_at DESC
            LIMIT 15
        ");
        $stmtCycles->execute([$fakId, $fakId]);
        $cycles = $stmtCycles->fetchAll();

        // Ambil dokumen sekaligus (1 single batch query, no N+1)
        $cycleIds = array_column($cycles, 'id');
        $docsByCycle = [];
        if (!empty($cycleIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($cycleIds), '?'));
            $stmtDocs = $this->db->prepare("
                SELECT id, cycle_id, nama_dokumen, nomor_dokumen, siklus, status_review, tahap_review, file_path, external_link, jenis_upload, created_at
                FROM ppepp_documents
                WHERE cycle_id IN ({$inPlaceholders}) AND deleted_at IS NULL AND status_review != 'draft'
                ORDER BY created_at ASC
            ");
            $stmtDocs->execute($cycleIds);
            foreach ($stmtDocs->fetchAll() as $d) {
                $docsByCycle[$d['cycle_id']][] = $d;
            }
        }

        // Generate HTML
        ob_start();
        $detailUrl = base_url('admin/review-fakultas/' . $fakId);
        ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                <thead class="table-light text-secondary" style="font-size: 0.72rem; text-transform: uppercase;">
                    <tr>
                        <th class="ps-3" style="width: 30px;">#</th>
                        <th style="min-width: 220px;">Judul Aspek / Topik Mutu PPEPP</th>
                        <th style="min-width: 140px;">Unit Pengunggah</th>
                        <th class="text-center" style="min-width: 130px;">Progres Kepatuhan</th>
                        <th class="text-center" style="min-width: 250px;">Tahapan PPEPP (P-P-E-P-P)</th>
                        <th class="text-center" style="width: 100px;">Total Berkas</th>
                        <th class="text-center pe-3" style="width: 160px;">Aksi &amp; Riwayat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $cIdx = 1;
                    $stageMap = [
                        'penetapan'    => ['P', 'Penetapan'],
                        'pelaksanaan'  => ['P', 'Pelaksanaan'],
                        'evaluasi'     => ['E', 'Evaluasi'],
                        'pengendalian' => ['P', 'Pengendalian'],
                        'peningkatan'  => ['P', 'Peningkatan'],
                    ];

                    foreach ($cycles as $cyc): 
                        $cId = (int)$cyc['id'];
                        $docs = $docsByCycle[$cId] ?? [];
                        $stages = [
                            'penetapan'    => ['exists' => false, 'status' => 'belum_diisi', 'score' => 0, 'doc' => null],
                            'pelaksanaan'  => ['exists' => false, 'status' => 'belum_diisi', 'score' => 0, 'doc' => null],
                            'evaluasi'     => ['exists' => false, 'status' => 'belum_diisi', 'score' => 0, 'doc' => null],
                            'pengendalian' => ['exists' => false, 'status' => 'belum_diisi', 'score' => 0, 'doc' => null],
                            'peningkatan'  => ['exists' => false, 'status' => 'belum_diisi', 'score' => 0, 'doc' => null],
                        ];
                        foreach ($docs as $d) {
                            $cy = $d['siklus'];
                            if (isset($stages[$cy])) {
                                $stages[$cy]['exists'] = true;
                                $stages[$cy]['status'] = $d['status_review'];
                                $stages[$cy]['doc'] = $d;
                                if ($d['status_review'] === 'sesuai') {
                                    $stages[$cy]['score'] = 20;
                                }
                            }
                        }
                        $cScore = array_sum(array_column($stages, 'score'));
                        $unitLabel = !empty($cyc['nama_prodi']) ? 'Prodi ' . htmlspecialchars($cyc['nama_prodi']) : 'Dekanat (Fakultas)';
                        $unitBadge = !empty($cyc['nama_prodi']) ? 'bg-primary bg-opacity-10 text-primary' : 'bg-warning bg-opacity-20 text-dark';
                    ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $cIdx++ ?></td>
                            <td>
                                <div class="fw-bold text-dark mb-0.5"><?= htmlspecialchars($cyc['judul_siklus']) ?></div>
                                <?php if (!empty($cyc['tahun_akademik'])): ?>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.65rem;"><?= htmlspecialchars($cyc['tahun_akademik']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $unitBadge ?> border px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                    <?= $unitLabel ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex flex-column align-items-center justify-content-center py-1" style="min-width: 110px;">
                                    <div class="d-flex align-items-center justify-content-center gap-2 w-100 mb-1" style="max-width: 115px;">
                                        <div class="progress flex-grow-1 rounded-pill" style="height: 8px; background-color: #E2E8F0;">
                                            <div class="progress-bar rounded-pill <?= $cScore >= 100 ? 'bg-success' : ($cScore >= 60 ? 'bg-info' : ($cScore >= 20 ? 'bg-warning' : 'bg-secondary')) ?>" 
                                                 role="progressbar" 
                                                 style="width: <?= $cScore ?>%"></div>
                                        </div>
                                        <span class="badge <?= $cScore >= 100 ? 'bg-success text-white' : ($cScore >= 60 ? 'bg-info text-dark' : ($cScore >= 20 ? 'bg-warning text-dark' : 'bg-light text-secondary border')) ?> fw-bold rounded-pill px-2 py-0.5" style="font-size: 0.72rem; min-width: 36px; text-align: center;">
                                            <?= $cScore ?>%
                                        </span>
                                    </div>
                                    <div class="text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: -0.01em;">
                                        (<?= $cScore / 20 ?>/5 Tahap Disetujui)
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <?php 
                                    foreach ($stageMap as $stKey => $stMeta):
                                        $stInfo = $stages[$stKey];
                                        $isAcc = ($stInfo['status'] === 'sesuai');
                                        $isRevisi = in_array($stInfo['status'], ['revisi_gpm', 'revisi_lpm', 'perlu_perbaikan']);
                                        $isReviewLpm = in_array($stInfo['status'], ['menunggu_review_lpm', 'sudah_diperbaiki']);
                                        $isReviewGpm = in_array($stInfo['status'], ['menunggu_review_gpm', 'belum_direview']);
                                        $docItem = $stInfo['doc'];

                                        $badgeClass = 'bg-light text-muted border';
                                        $badgeTitle = $stMeta[1] . ': Belum Diisi';
                                        $iconHtml = '';

                                        if ($isAcc) {
                                            $badgeClass = 'bg-success text-white shadow-xs';
                                            $badgeTitle = $stMeta[1] . ': Disetujui (Sesuai Mutu)';
                                            $iconHtml = '<i class="fas fa-check-circle me-0.5"></i>';
                                        } elseif ($isRevisi) {
                                            $badgeClass = 'bg-warning text-dark border border-warning';
                                            $badgeTitle = $stMeta[1] . ': Perlu Revisi';
                                            $iconHtml = '<i class="fas fa-exclamation-triangle me-0.5"></i>';
                                        } elseif ($isReviewLpm) {
                                            $badgeClass = 'bg-primary text-white shadow-xs';
                                            $badgeTitle = $stMeta[1] . ': Menunggu Review LPM';
                                            $iconHtml = '<i class="fas fa-clock me-0.5"></i>';
                                        } elseif ($isReviewGpm) {
                                            $badgeClass = 'bg-info bg-opacity-25 text-info-emphasis border border-info border-opacity-50';
                                            $badgeTitle = $stMeta[1] . ': Menunggu Review GPM';
                                            $iconHtml = '<i class="fas fa-hourglass-half me-0.5"></i>';
                                        }
                                    ?>
                                        <span class="badge rounded-pill px-2 py-1 <?= $badgeClass ?>" 
                                              style="font-size: 0.68rem; cursor: <?= $docItem ? 'pointer' : 'default' ?>;"
                                              title="<?= $badgeTitle ?>"
                                              <?php if ($docItem): ?>
                                                  onclick="openDocReviewHistory(<?= $docItem['id'] ?>)"
                                              <?php endif; ?>>
                                            <?= $iconHtml ?><?= $stMeta[0] ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <?= count($docs) ?> Berkas
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <?php if (!empty($docs)): ?>
                                        <button type="button" 
                                                class="btn btn-xs btn-outline-info rounded-pill px-2 py-0.5 btn-open-revisions" 
                                                data-doc-id="<?= $docs[0]['id'] ?>"
                                                title="Lihat Riwayat Catatan Revisi">
                                            <i class="fas fa-history me-1"></i> Revisi
                                        </button>
                                    <?php endif; ?>
                                    <?php if (!empty($cyc['prodi_id'])): ?>
                                        <a href="<?= base_url('admin/review-prodi/' . $cyc['prodi_id']) ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0.5" title="Review Dokumen Prodi">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= $detailUrl ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0.5" title="Review Dokumen Dekanat">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalCycles > count($cycles)): ?>
            <div class="p-2.5 bg-light text-center border-top">
                <a href="<?= $detailUrl ?>" class="btn btn-xs btn-primary rounded-pill px-3 py-1 fw-semibold text-white shadow-2xs">
                    <i class="fas fa-arrow-up-right-from-square me-1"></i> Lihat Seluruh <?= number_format($totalCycles, 0, ',', '.') ?> Siklus di Halaman Review Fakultas &rarr;
                </a>
            </div>
        <?php endif; ?>
        <?php
        $html = ob_get_clean();

        echo json_encode([
            'success'      => true,
            'total_cycles' => $totalCycles,
            'shown_cycles' => count($cycles),
            'html'         => $html
        ]);
        exit;
    }

/**
     * Halaman Review Dokumen Mutu per Program Studi (LPM)
     */
    public function reviewProdi(string $prodiId): void {
        if (!Auth::canViewLpmMenu('review_dokumen')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Pusat Review Dokumen.');
            redirect('admin/dashboard');
            return;
        }
        $id = (int)$prodiId;
        $stmtProdi = $this->db->prepare("
            SELECT p.*, f.nama_fakultas, f.kode_fakultas 
            FROM prodis p 
            JOIN fakultas f ON p.fakultas_id = f.id 
            WHERE p.id = ?
        ");
        $stmtProdi->execute([$id]);
        $prodi = $stmtProdi->fetch();

        if (!$prodi) {
            Auth::setFlash('danger', 'Program Studi tidak ditemukan.');
            redirect('admin/dashboard');
            return;
        }

        // Filter & Pagination parameters
        $siklusFilter    = strtolower(trim($_GET['siklus'] ?? ''));
        $statusFilter    = trim($_GET['status_review'] ?? '');
        $bidangFilter    = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : 0;
        $subBidangFilter = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirFilter     = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $tahunFilter     = trim($_GET['tahun_akademik'] ?? '');
        $search        = trim($_GET['search'] ?? $_GET['q'] ?? '');
        $perPage       = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Base condition untuk dokumen review LPM prodi
        $baseProdiCondition = "
            d.prodi_id = ? 
            AND d.deleted_at IS NULL 
            AND d.status_review != 'draft'
            AND d.status_review NOT IN ('menunggu_review_gpm', 'revisi_gpm')
            AND (
                d.status_review IN ('menunggu_review_lpm', 'revisi_lpm', 'perlu_perbaikan', 'sesuai')
                OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm')
            )
        ";

        // Hitung statistik review & siklus prodi secara cepat via SQL
        $stmtStats = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as belum_direview,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as menunggu_review_lpm,
                SUM(CASE WHEN d.status_review = 'sudah_diperbaiki' THEN 1 ELSE 0 END) as sudah_diperbaiki,
                SUM(CASE WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm') THEN 1 ELSE 0 END) as perlu_perbaikan,
                SUM(CASE WHEN d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'penetapan' THEN 1 ELSE 0 END) as penetapan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pelaksanaan' THEN 1 ELSE 0 END) as pelaksanaan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'evaluasi' THEN 1 ELSE 0 END) as evaluasi,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pengendalian' THEN 1 ELSE 0 END) as pengendalian,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'peningkatan' THEN 1 ELSE 0 END) as peningkatan
            FROM ppepp_documents d
            WHERE {$baseProdiCondition}
        ");
        $stmtStats->execute([$id]);
        $rawStats = $stmtStats->fetch() ?: [];

        $reviewStats = [
            'total'               => (int)($rawStats['total'] ?? 0),
            'belum_direview'      => (int)($rawStats['belum_direview'] ?? 0),
            'menunggu_review_lpm' => (int)($rawStats['menunggu_review_lpm'] ?? 0),
            'perlu_perbaikan'     => (int)($rawStats['perlu_perbaikan'] ?? 0),
            'sudah_diperbaiki'    => (int)($rawStats['sudah_diperbaiki'] ?? 0),
            'sesuai'              => (int)($rawStats['sesuai'] ?? 0)
        ];

        // Filter dinamis dasar (tanpa filter siklus agar angka tab per siklus tetap real-time)
        $baseWhere = [$baseProdiCondition];
        $baseParams = [$id];

        if (!empty($statusFilter)) {
            if ($statusFilter === 'belum_direview' || $statusFilter === 'menunggu_review_lpm') {
                $baseWhere[] = "d.status_review IN ('menunggu_review_lpm', 'belum_direview')";
            } elseif ($statusFilter === 'perlu_perbaikan') {
                $baseWhere[] = "d.status_review IN ('perlu_perbaikan', 'revisi_lpm')";
            } elseif ($statusFilter === 'sudah_diperbaiki') {
                $baseWhere[] = "d.status_review = 'sudah_diperbaiki'";
            } elseif ($statusFilter === 'sesuai') {
                $baseWhere[] = "d.status_review = 'sesuai'";
            }
        }

        if (!empty($tahunFilter)) {
            $baseWhere[] = "d.tahun_akademik = ?";
            $baseParams[] = $tahunFilter;
        }

        if ($bidangFilter > 0 || $subBidangFilter > 0 || $butirFilter > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidangFilter, $subBidangFilter, $butirFilter);
            foreach ($stdFlt['clauses'] as $cl) {
                $baseWhere[] = $cl;
            }
            $baseParams = array_merge($baseParams, $stdFlt['params']);
        }

        if (!empty($search)) {
            $baseWhere[] = "(d.nama_dokumen LIKE ? OR d.nomor_dokumen LIKE ? OR u.name LIKE ?)";
            $sParam = '%' . $search . '%';
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
        }

        $baseWhereClause = implode(" AND ", $baseWhere);
        $cycleStats = $this->getSiklusCountsByWhere(
            "FROM ppepp_documents d LEFT JOIN users u ON d.user_id = u.id",
            $baseWhereClause,
            $baseParams
        );
        $totalAllCycles = array_sum($cycleStats);

        $where = $baseWhere;
        $params = $baseParams;
        if (!empty($siklusFilter) && in_array($siklusFilter, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = ?";
            $params[] = $siklusFilter;
        }

        $whereClause = implode(" AND ", $where);

        // Count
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

        // Ambil data dokumen per halaman (default 50)
        $stmtDocs = $this->db->prepare("
            SELECT d.*, b.nama_bidang, b.kode_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, 
                   u.name as uploader_name, r.name as reviewer_name, gpm_u.name as gpm_reviewer_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users r ON d.reviewed_by = r.id
            LEFT JOIN users gpm_u ON d.gpm_reviewed_by = gpm_u.id
            WHERE {$whereClause}
            ORDER BY d.created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmtDocs->execute($params);
        $documents = $stmtDocs->fetchAll();

        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $no = $startNum;
            require ROOT_PATH . '/views/super_admin/review_prodi_rows.php';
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
                'review_stats'     => $reviewStats,
                'cycle_stats'      => $cycleStats,
                'cycle_counts'     => $cycleStats,
                'total_all_cycles' => $totalAllCycles
            ]);
            exit;
        }

        $prodiFakId = (int)($prodi['fakultas_id'] ?? 0);
        $bidangList = $this->db->query("
            SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$prodiFakId}) OR (scope = 'prodi' AND prodi_id = {$id}))
            ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC
        ")->fetchAll();

        $this->render('super_admin/review_prodi', [
            'pageTitle'      => 'Review Dokumen: ' . $prodi['nama_prodi'],
            'prodi'          => $prodi,
            'documents'      => $documents,
            'reviewStats'    => $reviewStats,
            'cycleStats'     => $cycleStats,
            'totalAllCycles' => $totalAllCycles,
            'bidangList'    => $bidangList,
            'page'          => $page,
            'perPage'       => $perPage,
            'totalFiltered' => $totalFiltered,
            'totalPages'    => $totalPages,
            'startNum'      => $startNum,
            'endNum'        => $endNum,
            'currentSiklus' => $siklusFilter,
            'currentStatus' => $statusFilter,
            'currentTahun'  => $tahunFilter,
            'currentSearch' => $search
        ]);
    }

    /**
     * Halaman Review Dokumen Mutu per Fakultas (LPM)
     */
    public function reviewFakultas(string $fakultasId): void {
        if (!Auth::canViewLpmMenu('review_dokumen')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Pusat Review Dokumen.');
            redirect('admin/dashboard');
            return;
        }
        $id = (int)$fakultasId;
        $stmtFak = $this->db->prepare("SELECT * FROM fakultas WHERE id = ?");
        $stmtFak->execute([$id]);
        $fakultas = $stmtFak->fetch();

        if (!$fakultas) {
            Auth::setFlash('danger', 'Fakultas tidak ditemukan.');
            redirect('admin/dashboard');
            return;
        }

        // Filter & Pagination parameters
        $siklusFilter    = strtolower(trim($_GET['siklus'] ?? ''));
        $statusFilter    = trim($_GET['status_review'] ?? '');
        $bidangFilter    = !empty($_GET['bidang_id']) ? (int)$_GET['bidang_id'] : 0;
        $subBidangFilter = !empty($_GET['sub_bidang_id']) ? (int)$_GET['sub_bidang_id'] : 0;
        $butirFilter     = !empty($_GET['butir_id']) ? (int)$_GET['butir_id'] : 0;
        $tahunFilter     = trim($_GET['tahun_akademik'] ?? '');
        $search        = trim($_GET['search'] ?? $_GET['q'] ?? '');
        $perPage       = !empty($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 50;
        }
        $page = max(1, (int)($_GET['page'] ?? 1));

        // Base condition untuk dokumen review LPM fakultas
        $baseFakCondition = "
            d.fakultas_id = ? 
            AND d.level = 'fakultas' 
            AND d.deleted_at IS NULL 
            AND d.status_review != 'draft'
            AND d.status_review NOT IN ('menunggu_review_gpm', 'revisi_gpm')
            AND (
                d.status_review IN ('menunggu_review_lpm', 'revisi_lpm', 'perlu_perbaikan', 'sesuai')
                OR (d.status_review = 'sudah_diperbaiki' AND d.tahap_review = 'lpm')
            )
        ";

        // Hitung statistik review & siklus fakultas secara cepat via SQL
        $stmtStats = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as belum_direview,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'belum_direview') THEN 1 ELSE 0 END) as menunggu_review_lpm,
                SUM(CASE WHEN d.status_review = 'sudah_diperbaiki' THEN 1 ELSE 0 END) as sudah_diperbaiki,
                SUM(CASE WHEN d.status_review IN ('perlu_perbaikan', 'revisi_lpm') THEN 1 ELSE 0 END) as perlu_perbaikan,
                SUM(CASE WHEN d.status_review = 'sesuai' THEN 1 ELSE 0 END) as sesuai,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'penetapan' THEN 1 ELSE 0 END) as penetapan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pelaksanaan' THEN 1 ELSE 0 END) as pelaksanaan,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'evaluasi' THEN 1 ELSE 0 END) as evaluasi,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'pengendalian' THEN 1 ELSE 0 END) as pengendalian,
                SUM(CASE WHEN LOWER(TRIM(d.siklus)) = 'peningkatan' THEN 1 ELSE 0 END) as peningkatan
            FROM ppepp_documents d
            WHERE {$baseFakCondition}
        ");
        $stmtStats->execute([$id]);
        $rawStats = $stmtStats->fetch() ?: [];

        $reviewStats = [
            'total'               => (int)($rawStats['total'] ?? 0),
            'belum_direview'      => (int)($rawStats['belum_direview'] ?? 0),
            'menunggu_review_lpm' => (int)($rawStats['menunggu_review_lpm'] ?? 0),
            'perlu_perbaikan'     => (int)($rawStats['perlu_perbaikan'] ?? 0),
            'sudah_diperbaiki'    => (int)($rawStats['sudah_diperbaiki'] ?? 0),
            'sesuai'              => (int)($rawStats['sesuai'] ?? 0)
        ];

        // Filter dinamis dasar (tanpa filter siklus agar angka tab per siklus tetap real-time)
        $baseWhere = [$baseFakCondition];
        $baseParams = [$id];

        if (!empty($statusFilter)) {
            if ($statusFilter === 'belum_direview' || $statusFilter === 'menunggu_review_lpm') {
                $baseWhere[] = "d.status_review IN ('menunggu_review_lpm', 'belum_direview')";
            } elseif ($statusFilter === 'perlu_perbaikan') {
                $baseWhere[] = "d.status_review IN ('perlu_perbaikan', 'revisi_lpm')";
            } elseif ($statusFilter === 'sudah_diperbaiki') {
                $baseWhere[] = "d.status_review = 'sudah_diperbaiki'";
            } elseif ($statusFilter === 'sesuai') {
                $baseWhere[] = "d.status_review = 'sesuai'";
            }
        }

        if (!empty($tahunFilter)) {
            $baseWhere[] = "d.tahun_akademik = ?";
            $baseParams[] = $tahunFilter;
        }

        if ($bidangFilter > 0 || $subBidangFilter > 0 || $butirFilter > 0) {
            $stdFlt = build_adaptive_standard_filter_sql('d', $bidangFilter, $subBidangFilter, $butirFilter);
            foreach ($stdFlt['clauses'] as $cl) {
                $baseWhere[] = $cl;
            }
            $baseParams = array_merge($baseParams, $stdFlt['params']);
        }

        if (!empty($search)) {
            $baseWhere[] = "(d.nama_dokumen LIKE ? OR d.nomor_dokumen LIKE ? OR u.name LIKE ?)";
            $sParam = '%' . $search . '%';
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
            $baseParams[] = $sParam;
        }

        $baseWhereClause = implode(" AND ", $baseWhere);
        $cycleStats = $this->getSiklusCountsByWhere(
            "FROM ppepp_documents d LEFT JOIN users u ON d.user_id = u.id",
            $baseWhereClause,
            $baseParams
        );
        $totalAllCycles = array_sum($cycleStats);

        $where = $baseWhere;
        $params = $baseParams;
        if (!empty($siklusFilter) && in_array($siklusFilter, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $where[] = "LOWER(TRIM(d.siklus)) = ?";
            $params[] = $siklusFilter;
        }

        $whereClause = implode(" AND ", $where);

        // Count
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
        $stmtDocs = $this->db->prepare("
            SELECT d.*, b.nama_bidang, b.kode_bidang, sb.nama_sub_bidang, sb.kode_sub_bidang, 
                   u.name as uploader_name, r.name as reviewer_name, gpm_u.name as gpm_reviewer_name
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN users r ON d.reviewed_by = r.id
            LEFT JOIN users gpm_u ON d.gpm_reviewed_by = gpm_u.id
            WHERE {$whereClause}
            ORDER BY d.created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmtDocs->execute($params);
        $documents = $stmtDocs->fetchAll();

        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? $offset + 1 : 0;
        $endNum = min($offset + $perPage, $totalFiltered);

        if (!empty($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $no = $startNum;
            require ROOT_PATH . '/views/super_admin/review_fakultas_rows.php';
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
                'review_stats'     => $reviewStats,
                'cycle_stats'      => $cycleStats,
                'cycle_counts'     => $cycleStats,
                'total_all_cycles' => $totalAllCycles
            ]);
            exit;
        }

        $bidangList = $this->db->query("
            SELECT *, COALESCE(versi_skema, 'legacy') AS versi_skema FROM bidang_standar 
            WHERE is_active = 1 
              AND (scope = 'universitas' OR (scope = 'fakultas' AND fakultas_id = {$id}))
            ORDER BY COALESCE(versi_skema, 'legacy') DESC, id ASC
        ")->fetchAll();

        $this->render('super_admin/review_fakultas', [
            'pageTitle'      => 'Review Dokumen PPEPP ' . $fakultas['nama_fakultas'],
            'fakultas'       => $fakultas,
            'documents'      => $documents,
            'reviewStats'    => $reviewStats,
            'cycleStats'     => $cycleStats,
            'totalAllCycles' => $totalAllCycles,
            'bidangList'    => $bidangList,
            'page'          => $page,
            'perPage'       => $perPage,
            'totalFiltered' => $totalFiltered,
            'totalPages'    => $totalPages,
            'startNum'      => $startNum,
            'endNum'        => $endNum,
            'currentSiklus' => $siklusFilter,
            'currentStatus' => $statusFilter,
            'currentTahun'  => $tahunFilter,
            'currentSearch' => $search
        ]);
    }

    /**
     * Submit Review Dokumen (Setujui / Minta Revisi dengan Catatan)
     */
    public function submitReview(): void {
        if (!Auth::canActionLpmMenu('review_dokumen')) {
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Akses ditolak: TU LPM dan Sekretaris LPM hanya memiliki hak akses untuk memantau telaah dokumen, tidak berwenang memberikan keputusan review.']);
                exit;
            }
            Auth::setFlash('danger', 'Akses ditolak: TU LPM dan Sekretaris LPM hanya memiliki hak akses untuk memantau telaah dokumen.');
            redirect('admin/review');
            return;
        }
        $docId = !empty($_POST['document_id']) ? (int)$_POST['document_id'] : 0;
        $statusReview = trim($_POST['status_review'] ?? '');
        $catatanReview = trim($_POST['catatan_review'] ?? '');
        $customRedirect = trim($_POST['redirect_to'] ?? '');
        $allowedRedirects = ['admin/review', 'admin/dashboard', 'admin/review-dokumen', 'admin/review-prodi', 'admin/review-fakultas'];
        $isAllowedRedirect = false;
        foreach ($allowedRedirects as $ar) {
            if ($customRedirect === $ar || str_starts_with($customRedirect, $ar . '/')) {
                $isAllowedRedirect = true;
                break;
            }
        }
        $fallbackRedirect = ($customRedirect && $isAllowedRedirect) ? $customRedirect : 'admin/dashboard';

        $allowedStatuses = ['sesuai', 'perlu_perbaikan'];
        if (!$docId || !in_array($statusReview, $allowedStatuses)) {
            Auth::setFlash('danger', 'Data verifikasi dokumen tidak valid.');
            redirect($fallbackRedirect);
            return;
        }

        // Ambil dokumen
        $stmt = $this->db->prepare("
            SELECT d.*, p.nama_prodi, f.nama_fakultas 
            FROM ppepp_documents d 
            LEFT JOIN prodis p ON d.prodi_id = p.id 
            LEFT JOIN fakultas f ON (f.id = COALESCE(d.fakultas_id, p.fakultas_id))
            WHERE d.id = ? AND d.deleted_at IS NULL
        ");
        $stmt->execute([$docId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Auth::setFlash('danger', 'Dokumen tidak ditemukan.');
            redirect($fallbackRedirect);
            return;
        }

        // Validasi Alur Multi-Tier GPM -> LPM:
        // Dokumen yang masih ditelaah GPM belum boleh direview oleh LPM
        if (in_array($doc['status_review'], ['draft', 'menunggu_review_gpm', 'revisi_gpm']) || $doc['tahap_review'] === 'gpm') {
            Auth::setFlash('danger', 'Dokumen ini masih dalam tahap review oleh GPM Fakultas dan belum disetujui untuk diteruskan ke LPM.');
            redirect($fallbackRedirect);
            return;
        }

        $isFakultasDoc = ($doc['level'] === 'fakultas' || empty($doc['prodi_id']));
        $redirectUrl = $isFakultasDoc ? "admin/review-fakultas/{$doc['fakultas_id']}" : "admin/review-prodi/{$doc['prodi_id']}";

        if ($customRedirect && $isAllowedRedirect) {
            $redirectUrl = $customRedirect;
        }

        if ($statusReview === 'perlu_perbaikan' && empty($catatanReview)) {
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Catatan / komentar perbaikan wajib diisi jika meminta revisi dokumen.']);
                exit;
            }
            Auth::setFlash('danger', 'Catatan / komentar perbaikan wajib diisi jika meminta revisi dokumen.');
            redirect($redirectUrl);
            return;
        }

        // Review formal diterbitkan atas nama Pusat Penjaminan Mutu LPM
        // Verifikator dicatat sesuai akun yang sedang login (Kepala LPM atau Admin LPM)
        $reviewerId = Auth::id();
        $officialReviewerName = 'Pusat Penjaminan Mutu LPM';

        $oldStatus = $doc['status_review'];
        $finalStatus = ($statusReview === 'sesuai') ? 'sesuai' : 'revisi_lpm';
        $tahapReview = ($statusReview === 'sesuai') ? 'selesai' : 'gpm';
        $finalCatatan = ($statusReview === 'sesuai') ? ($catatanReview ?: 'Disetujui dan sesuai standar mutu.') : $catatanReview;

        // Masking Privasi Catatan LPM:
        // Jika LPM meminta perbaikan, catatan LPM disimpan di kolom `lpm_catatan` (hanya bisa diakses GPM).
        // Kolom `catatan_review` (yang dibaca Prodi/Dekanat) tidak dioverwrite dengan catatan LPM,
        // melainkan tetap mempertahankan catatan arahan GPM sebelumnya (atau NULL) hingga GPM meneruskannya.
        $catatanReviewDoc = ($statusReview === 'sesuai') ? $finalCatatan : ($doc['gpm_catatan'] ?? null);
        $lpmCatatanVal = $finalCatatan;

        // Gunakan transaksi database untuk menjamin konsistensi
        $this->db->beginTransaction();
        try {
            // Update status review (disahkan atas nama Pusat Penjaminan Mutu LPM)
            $stmtUpdate = $this->db->prepare("
                UPDATE ppepp_documents 
                SET status_review = ?,
                    tahap_review = ?,
                    catatan_review = ?,
                    lpm_reviewed_by = ?,
                    lpm_reviewed_at = NOW(),
                    lpm_catatan = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpdate->execute([
                $finalStatus,
                $tahapReview,
                $catatanReviewDoc,
                $reviewerId,
                $lpmCatatanVal,
                $reviewerId,
                $docId
            ]);

            // Catat riwayat ke ppepp_document_reviews (GPM multi-tier workflow)
            $stmtLogRev = $this->db->prepare("
                INSERT INTO ppepp_document_reviews 
                (document_id, reviewer_id, reviewer_role, reviewer_name, tahap, status_sebelumnya, status_hasil, catatan, created_at)
                VALUES (?, ?, 'lpm', ?, 'lpm', ?, ?, ?, NOW())
            ");
            $stmtLogRev->execute([
                $docId,
                $reviewerId,
                $officialReviewerName,
                $oldStatus,
                $finalStatus,
                $finalCatatan
            ]);

            // Jika disetujui (sesuai), catat juga pengesahan ke ppepp_document_revisions
            if ($finalStatus === 'sesuai') {
                try {
                    $revNumberStmt = $this->db->prepare("SELECT COUNT(*) FROM ppepp_document_revisions WHERE document_id = ?");
                    $revNumberStmt->execute([$docId]);
                    $nextRevNumber = (int)$revNumberStmt->fetchColumn() + 1;

                    $reviewerUser = Auth::user();
                    $reviewerDisplayName = ($reviewerUser['name'] ?? 'Verifikator LPM') . ' (' . Auth::getRoleLabel($reviewerUser['role'] ?? 'super_admin') . ')';

                    $stmtInsRev = $this->db->prepare("
                        INSERT INTO ppepp_document_revisions 
                        (document_id, cycle_id, revisi_ke, reviewer_id, reviewer_name, reviewer_role, status_review, catatan_review, reviewed_at, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmtInsRev->execute([
                        $docId,
                        $doc['cycle_id'] ?? null,
                        $nextRevNumber,
                        $reviewerId,
                        $reviewerDisplayName,
                        $reviewerUser['role'] ?? 'super_admin',
                        $finalStatus,
                        $finalCatatan
                    ]);
                } catch (\Throwable $e) {
                    // Abaikan jika tabel revisi belum dimigrasi
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Gagal menyimpan review: ' . $e->getMessage()]);
                exit;
            }
            Auth::setFlash('danger', 'Gagal menyimpan review LPM: ' . $e->getMessage());
            redirect($redirectUrl);
            return;
        }

        $unitName = $isFakultasDoc ? ($doc['nama_fakultas'] ?? 'Fakultas') : ($doc['nama_prodi'] ?? 'Program Studi');
        AuditLogger::log('UPDATE', 'Review Dokumen PPEPP', (string)$docId, $doc['nama_dokumen'], $doc, [
            'status_review' => $finalStatus,
            'catatan_review' => $finalCatatan,
            'pengesahan' => 'Atas Nama Pusat Penjaminan Mutu LPM',
            'reviewer' => $officialReviewerName,
            'verifikator' => Auth::user()['name'] ?? 'Admin LPM'
        ], (int)($doc['prodi_id'] ?? 0), $unitName);

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
        $flashMsg = ($finalStatus === 'sesuai') 
            ? "Dokumen '{$doc['nama_dokumen']}' berhasil disetujui atas nama Pusat Penjaminan Mutu LPM." 
            : "Dokumen '{$doc['nama_dokumen']}' telah dikembalikan ke GPM Fakultas dengan catatan perbaikan untuk ditindaklanjuti ke unit pengunggah.";

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => $flashMsg,
                'redirect' => base_url($redirectUrl)
            ]);
            exit;
        }

        if ($finalStatus === 'sesuai') {
            Auth::setFlash('success', $flashMsg);
        } else {
            Auth::setFlash('warning', $flashMsg);
        }
        redirect($redirectUrl);
    }

    /**
     * API JSON: Mengambil Riwayat Catatan Revisi Dokumen dari tabel ppepp_document_reviews
     */
    public function reviewHistoryJson(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $docId = (int)$id;
            $stmtDoc = $this->db->prepare("SELECT id, nama_dokumen, nomor_dokumen, status_review, level, prodi_id, fakultas_id FROM ppepp_documents WHERE id = ? AND deleted_at IS NULL");
            $stmtDoc->execute([$docId]);
            $doc = $stmtDoc->fetch();

            if (!$doc) {
                echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);
                exit;
            }

            $stmtHist = $this->db->prepare("
                SELECT r.*, u.name as reviewer_user_name, u.role as reviewer_user_role
                FROM ppepp_document_reviews r
                LEFT JOIN users u ON r.reviewer_id = u.id
                WHERE r.document_id = ?
                ORDER BY r.created_at ASC, r.id ASC
            ");
            $stmtHist->execute([$docId]);
            $history = $stmtHist->fetchAll();

            echo json_encode([
                'success' => true,
                'document' => [
                    'id' => $doc['id'],
                    'nama_dokumen' => $doc['nama_dokumen'],
                    'nomor_dokumen' => $doc['nomor_dokumen'],
                    'status_review' => $doc['status_review'],
                    'status_badge' => render_review_status_badge($doc['status_review']),
                    'status_label' => get_review_status_label($doc['status_review'])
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
     * Endpoint API JSON untuk mengambil riwayat revisi dokumen
     */
    public function getDocumentRevisions(string $idStr): void {
        $id = (int)$idStr;
        if (!Auth::check()) {
            $this->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
            return;
        }

        // Ambil info dokumen
        $stmtDoc = $this->db->prepare("
            SELECT d.id, d.nama_dokumen, d.nomor_dokumen, d.siklus, d.status_review, d.catatan_review,
                   c.judul_siklus, f.nama_fakultas, p.nama_prodi
            FROM ppepp_documents d
            LEFT JOIN ppepp_cycles c ON d.cycle_id = c.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            WHERE d.id = ? AND d.deleted_at IS NULL
        ");
        $stmtDoc->execute([$id]);
        $doc = $stmtDoc->fetch();

        if (!$doc) {
            $this->json(['status' => 'error', 'message' => 'Dokumen tidak ditemukan'], 404);
            return;
        }

        // Ambil riwayat revisi
        $stmtRev = $this->db->prepare("
            SELECT r.*,
                   DATE_FORMAT(r.reviewed_at, '%d %b %Y, %H:%i') as reviewed_at_formatted,
                   DATE_FORMAT(r.revised_at, '%d %b %Y, %H:%i') as revised_at_formatted
            FROM ppepp_document_revisions r
            WHERE r.document_id = ?
            ORDER BY r.revisi_ke ASC, r.id ASC
        ");
        $stmtRev->execute([$id]);
        $revisions = $stmtRev->fetchAll();

        // Fallback ke ppepp_document_reviews atau catatan dokumen jika ppepp_document_revisions belum terisi
        if (empty($revisions)) {
            $stmtHist = $this->db->prepare("
                SELECT r.*,
                       DATE_FORMAT(r.created_at, '%d %b %Y, %H:%i') as reviewed_at_formatted
                FROM ppepp_document_reviews r
                WHERE r.document_id = ?
                ORDER BY r.created_at ASC, r.id ASC
            ");
            $stmtHist->execute([$id]);
            $histRows = $stmtHist->fetchAll();

            if (!empty($histRows)) {
                $idx = 1;
                foreach ($histRows as $hr) {
                    $revisions[] = [
                        'id' => $hr['id'],
                        'document_id' => $hr['document_id'],
                        'revisi_ke' => $idx++,
                        'reviewer_id' => $hr['reviewer_id'],
                        'reviewer_name' => $hr['reviewer_name'] ?? 'Reviewer LPM',
                        'reviewer_role' => $hr['reviewer_role'] ?? 'super_admin',
                        'status_review' => $hr['status_hasil'],
                        'catatan_review' => $hr['catatan'],
                        'reviewed_at' => $hr['created_at'],
                        'reviewed_at_formatted' => $hr['reviewed_at_formatted'],
                        'uploader_name' => null,
                        'catatan_perbaikan' => null,
                        'revised_at' => null,
                        'revised_at_formatted' => null
                    ];
                }
            } elseif (!empty($doc['catatan_review'])) {
                $revisions[] = [
                    'id' => 0,
                    'document_id' => $doc['id'],
                    'revisi_ke' => 1,
                    'reviewer_id' => null,
                    'reviewer_name' => 'Reviewer LPM',
                    'reviewer_role' => 'super_admin',
                    'status_review' => $doc['status_review'],
                    'catatan_review' => $doc['catatan_review'],
                    'reviewed_at' => date('Y-m-d H:i:s'),
                    'reviewed_at_formatted' => date('d M Y, H:i'),
                    'uploader_name' => null,
                    'catatan_perbaikan' => null,
                    'revised_at' => null,
                    'revised_at_formatted' => null
                ];
            }
        }

        $this->json([
            'status' => 'success',
            'document' => $doc,
            'revisions' => $revisions
        ]);
    }

    /**
     * Halaman Kelola Konten Beranda Publik & Footer
     */
    public function landingSettings(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Menu Kelola Beranda & Footer khusus diperuntukkan bagi Admin.');
            redirect('admin/dashboard');
            return;
        }
        // Pastikan nilai warisan (PETRA/MITRA) di landing_settings tersinkronisasi ke SISTA 2
        get_landing_settings();

        $stmt = $this->db->query("SELECT setting_key, setting_value, setting_group FROM landing_settings");
        $allRows = $stmt->fetchAll();
        
        $settings = [];
        foreach ($allRows as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }

        $totalFakultas = (int)$this->db->query("SELECT COUNT(*) FROM fakultas")->fetchColumn();
        $totalProdi    = (int)$this->db->query("SELECT COUNT(*) FROM prodis")->fetchColumn();
        $totalDokumen  = (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND file_path IS NOT NULL AND file_path != ''")->fetchColumn();
        $lastUpdated   = $this->db->query("SELECT MAX(updated_at) FROM landing_settings")->fetchColumn();

        $this->render('super_admin/landing_settings', [
            'pageTitle'     => 'Kelola Beranda & Footer Publik',
            'activeNav'     => 'landing_settings',
            'settings'      => $settings,
            'totalFakultas' => $totalFakultas,
            'totalProdi'    => $totalProdi,
            'totalDokumen'  => $totalDokumen,
            'lastUpdated'   => $lastUpdated
        ]);
    }

    /**
     * Simpan Pengaturan Konten Beranda Publik & Footer
     */
    public function saveLandingSettings(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak mengubah konten beranda & footer.');
            redirect('admin/dashboard');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/landing-settings');
            return;
        }

        $posted = $_POST['settings'] ?? [];
        if (!is_array($posted)) {
            Auth::setFlash('danger', 'Format data tidak valid.');
            redirect('admin/landing-settings');
            return;
        }

        // Ambil data lama untuk audit log
        $stmtOld = $this->db->query("SELECT setting_key, setting_value FROM landing_settings");
        $oldSettings = $stmtOld->fetchAll(PDO::FETCH_KEY_PAIR);

        $stmtUpsert = $this->db->prepare("
            INSERT INTO landing_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        $updatedKeys = [];
        foreach ($posted as $key => $val) {
            $key = trim($key);
            if ($key === '') continue;
            $val = trim($val);
            $stmtUpsert->execute([$key, $val]);
            $updatedKeys[] = $key;
        }

        AuditLogger::log(
            'UPDATE',
            'Kelola Beranda Publik',
            'landing_settings',
            'Konten Beranda & Footer Publik (' . count($updatedKeys) . ' item)',
            $oldSettings,
            $posted
        );

        Auth::setFlash('success', 'Konten beranda publik dan footer berhasil diperbarui secara langsung!');
        redirect('admin/landing-settings');
    }

    /**
     * Reset Pengaturan Beranda Publik ke Standar Pabrik
     */
    public function resetLandingSettings(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak mereset konten beranda & footer.');
            redirect('admin/dashboard');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/landing-settings');
            return;
        }

        $defaultSettings = [
            'hero_badge' => ['Lembaga Penjaminan Mutu • UNIKA Soegijapranata', 'hero'],
            'hero_title' => ['Sistem Penjaminan Mutu Internal', 'hero'],
            'hero_highlight' => ['Siklus PPEPP Berkelanjutan', 'hero'],
            'hero_desc' => ['Portal terpadu pengawasan dan repositori dokumen Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan mutu tridharma di seluruh program studi Universitas Katolik Soegijapranata.', 'hero'],
            'hero_btn1_text' => ['Jelajahi Direktori Fakultas', 'hero'],
            'hero_btn1_url' => ['#direktoriFakultas', 'hero'],
            'hero_btn2_text' => ['Repositori Dokumen Mutu', 'hero'],
            'hero_btn2_url' => ['dokumen', 'hero'],

            'stats_fakultas_label' => ['Fakultas & Pascasarjana', 'stats'],
            'stats_prodi_label' => ['Program Studi Aktif', 'stats'],
            'stats_dokumen_label' => ['Dokumen Mutu Terverifikasi', 'stats'],
            'stats_siklus_label' => ['Siklus PPEPP Terintegrasi', 'stats'],

            'siklus_section_tag' => ['ALUR PENJAMINAN MUTU', 'siklus'],
            'siklus_section_title' => ['5 Siklus Penjaminan Mutu Internal (PPEPP)', 'siklus'],
            'siklus_section_desc' => ['Implementasi siklus berkelanjutan (Continuous Quality Improvement) sesuai pedoman Permendikbudristek No. 53 Tahun 2023 untuk mencapai akreditasi unggul institusi.', 'siklus'],
            'siklus_p1_title' => ['Penetapan', 'siklus'],
            'siklus_p1_desc' => ['Perumusan standar, manual mutu, kebijakan SPMI, dan Capaian Pembelajaran Lulusan (CPL).', 'siklus'],
            'siklus_p2_title' => ['Pelaksanaan', 'siklus'],
            'siklus_p2_desc' => ['Implementasi kurikulum, RPS, SOP pembelajaran, penelitian, dan pengabdian masyarakat prodi.', 'siklus'],
            'siklus_e_title' => ['Evaluasi', 'siklus'],
            'siklus_e_desc' => ['Audit Mutu Internal (AMI), monitoring berkala, monev pembelajaran, dan pengukuran kepuasan pengguna.', 'siklus'],
            'siklus_p3_title' => ['Pengendalian', 'siklus'],
            'siklus_p3_desc' => ['Tindakan koreksi terhadap deviasi standar, evaluasi akar masalah, dan Rapat Tinjauan Manajemen (RTM).', 'siklus'],
            'siklus_p4_title' => ['Peningkatan', 'siklus'],
            'siklus_p4_desc' => ['Pembaruan dan peningkatan standar mutu secara berkelanjutan (Kaizen) melampaui SN-Dikti.', 'siklus'],

            'direktori_section_tag' => ['DIREKTORI AKADEMIK', 'direktori'],
            'direktori_section_title' => ['Fakultas & Program Studi', 'direktori'],
            'direktori_section_desc' => ['Pilih fakultas di bawah untuk meninjau profil kepemimpinan, sebaran dokumen mutu 5 siklus PPEPP, dan status kepatuhan standar mutu masing-masing prodi.', 'direktori'],

            'footer_brand_title' => ['SISTA 2', 'footer'],
            'footer_brand_sub' => ['Monitoring dan Implementasi Tahapan PPEPP & Rencana Aksi', 'footer'],
            'footer_desc' => ['', 'footer'],
            'footer_address' => ['Ruang Lembaga Penjaminan Mutu, Gedung Thomas Aquinas Lantai 5, Kampus Universitas Katolik Soegijapranata, Jalan Pawiyatan Luhur IV/1 Bendan Duwur, Semarang 50234', 'footer'],
            'footer_akreditasi' => ['Terakreditasi UNGGUL • BAN-PT', 'footer'],
            'footer_siklus_heading' => ['5 Siklus PPEPP SISTA 2', 'footer'],
            'footer_contact_title' => ['Layanan Bantuan LPM', 'footer'],
            'footer_email' => ['lpm@unika.ac.id', 'footer'],
            'footer_phone' => ['024-8441555 Ext 1473', 'footer'],
            'footer_website_url' => ['https://www.unika.ac.id', 'footer'],
            'footer_website_text' => ['Website Utama SCU', 'footer'],
            'footer_website_lpm_url' => ['https://lpm.unika.ac.id', 'footer'],
            'footer_website_lpm_text' => ['Website Resmi LPM', 'footer'],
            'footer_website_custom_url' => ['', 'footer'],
            'footer_website_custom_text' => ['', 'footer'],
            'footer_copyright_text' => ['Universitas Katolik Soegijapranata', 'footer'],
        ];

        $stmtReset = $this->db->prepare("
            INSERT INTO landing_settings (setting_key, setting_value, setting_group, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_at = NOW()
        ");

        foreach ($defaultSettings as $k => [$v, $grp]) {
            $stmtReset->execute([$k, $v, $grp]);
        }

        AuditLogger::log(
            'RESET',
            'Kelola Beranda Publik',
            'landing_settings',
            'Reset Seluruh Konten Beranda ke Standar Default'
        );

        Auth::setFlash('success', 'Konten beranda publik berhasil dikembalikan ke standar awal.');
        redirect('admin/landing-settings');
    }

    /**
     * Manajemen Buka / Tutup Jatah Upload per Tahun Akademik (LPM)
     * (Dialihkan ke portal terpadu Manajemen Tahun Akademik & Akses Upload)
     */
    public function tahunAkademik(): void {
        redirect('admin/upload-access');
    }

    public function toggleTahunAkademik(string $id): void {
        $id = (int)$id;
        $stmt = $this->db->prepare("SELECT * FROM tahun_akademik_settings WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                  || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

        if (!$row) {
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Tahun akademik tidak ditemukan.']);
                exit;
            }
            Auth::setFlash('danger', 'Tahun akademik tidak ditemukan.');
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        $newStatus = $row['is_open'] ? 0 : 1;
        try {
            $this->db->beginTransaction();
            $res = $this->syncUnifiedPeriodState($row['tahun_akademik'], $newStatus);
            $this->db->commit();

            $statusText = $newStatus ? 'AKTIF & DIBUKA' : 'DITUTUP';
            $suffix = ($newStatus === 1 && !empty($res['deadline_cleared'])) ? ' (tenggat lampau otomatis dibebaskan)' : '';
            $msg = "Periode Tahun Akademik {$row['tahun_akademik']} sekarang {$statusText}{$suffix}.";
            AuditLogger::log('UPDATE', 'Tahun Akademik', "ID {$id}", "Mengubah status upload TA {$row['tahun_akademik']} menjadi {$statusText}");

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'is_open' => $newStatus,
                    'is_active' => $newStatus,
                    'deadline_cleared' => $res['deadline_cleared'],
                    'message' => $msg
                ]);
                exit;
            }

            Auth::setFlash('success', $msg);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            Auth::setFlash('danger', $e->getMessage());
        }

        redirect('admin/upload-access#tab-deadlines');
    }

    public function saveTahunAkademik(): void {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $tahunAkademik = normalize_tahun_akademik($_POST['tahun_akademik'] ?? '');
        $catatan = trim($_POST['catatan'] ?? '');
        $isOpen = isset($_POST['is_open']) ? 1 : 0;

        if (empty($tahunAkademik)) {
            Auth::setFlash('danger', 'Tahun akademik wajib diisi (Contoh: 2026/2027).');
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        try {
            [$tglMulai, $tglSelesai] = $this->validateAndResolvePeriodRange(
                $tahunAkademik,
                $_POST['tanggal_mulai'] ?? null,
                $_POST['tanggal_selesai'] ?? null
            );

            $this->db->beginTransaction();
            $res = $this->syncUnifiedPeriodState($tahunAkademik, $isOpen, $catatan, true, $tglMulai, $tglSelesai);
            $this->db->commit();

            $overlaps = $this->findOverlappingPeriods($tahunAkademik, $tglMulai, $tglSelesai);
            $actionLabel = $id ? 'diperbarui' : 'ditambahkan';
            $statusLabel = $isOpen ? 'Aktif & Dibuka' : 'Ditutup (Nonaktif)';
            $rangeFmt = date('d M Y', strtotime($tglMulai)) . ' s/d ' . date('d M Y', strtotime($tglSelesai));
            $suffix = ($isOpen === 1 && !empty($res['deadline_cleared'])) ? ' Tenggat lampau otomatis dibebaskan.' : '';
            $suffix .= $this->formatOverlapFlashSuffix($overlaps);
            Auth::setFlash('success', "Periode Tahun Akademik {$tahunAkademik} ({$rangeFmt}) berhasil {$actionLabel} ({$statusLabel}).{$suffix}");
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Auth::setFlash('danger', $e->getMessage());
        }

        redirect('admin/upload-access#tab-deadlines');
    }


    public function monitoringLaluLintas(): void {
        $this->monitoringBerkas();
    }

    /**
     * Halaman Monitoring Dokumen Mutu & SLA Berkas LPM
     * Memantau status file, antrean review GPM, durasi turnaround (jarak tanggal upload vs review),
     * serta unit yang belum mengunggah dokumen.
     */
    public function monitoringBerkas(): void {
        if (!Auth::canViewLpmMenu('monitoring_berkas')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Monitoring Dokumen.');
            redirect('admin/dashboard');
            return;
        }
        $tahunList = $this->db->query("SELECT tahun_akademik, is_open FROM tahun_akademik_settings ORDER BY tahun_akademik DESC")->fetchAll();
        $defaultTA = '';
        foreach ($tahunList as $t) {
            if ($t['is_open']) { $defaultTA = $t['tahun_akademik']; break; }
        }
        if (empty($defaultTA) && !empty($tahunList)) {
            $defaultTA = $tahunList[0]['tahun_akademik'];
        }

        $activeTA = trim($_GET['tahun_akademik'] ?? $defaultTA);
        $level = trim($_GET['level'] ?? '');
        $fakultasId = !empty($_GET['fakultas_id']) ? (int)$_GET['fakultas_id'] : '';
        $prodiId = !empty($_GET['prodi_id']) ? (int)$_GET['prodi_id'] : '';
        $siklus = trim($_GET['siklus'] ?? '');
        $statusReview = trim($_GET['status_review'] ?? '');
        $trafficFilter = trim($_GET['kategori_traffic'] ?? '');

        // Query Utama Dokumen Lalu Lintas
        $sql = "
            SELECT d.*, 
                   b.nama_bidang, b.kode_bidang,
                   sb.nama_sub_bidang, sb.kode_sub_bidang,
                   f.nama_fakultas, f.kode_fakultas,
                   p.nama_prodi, p.kode_prodi, p.jenjang,
                   u_upload.name as uploader_name, u_upload.role as uploader_role,
                   u_gpm.name as gpm_reviewer_name,
                   u_lpm.name as lpm_reviewer_name,
                   TIMESTAMPDIFF(HOUR, d.created_at, d.gpm_reviewed_at) as diff_hours_upload_to_gpm,
                   TIMESTAMPDIFF(DAY, d.created_at, d.gpm_reviewed_at) as diff_days_upload_to_gpm,
                   TIMESTAMPDIFF(DAY, d.created_at, NOW()) as pending_days_gpm,
                   TIMESTAMPDIFF(DAY, d.gpm_reviewed_at, NOW()) as pending_days_lpm
            FROM ppepp_documents d
            LEFT JOIN bidang_standar b ON d.bidang_id = b.id
            LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
            LEFT JOIN fakultas f ON d.fakultas_id = f.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN users u_upload ON d.user_id = u_upload.id
            LEFT JOIN users u_gpm ON d.gpm_reviewed_by = u_gpm.id
            LEFT JOIN users u_lpm ON d.lpm_reviewed_by = u_lpm.id
            WHERE d.deleted_at IS NULL AND d.status_review != 'draft'
        ";
        $params = [];

        if ($activeTA && $activeTA !== 'all') {
            $sql .= " AND d.tahun_akademik = ?";
            $params[] = $activeTA;
        }
        if ($level && in_array($level, ['fakultas', 'prodi'])) {
            $sql .= " AND d.level = ?";
            $params[] = $level;
        }
        if ($fakultasId) {
            $sql .= " AND (d.fakultas_id = ? OR p.fakultas_id = ?)";
            $params[] = $fakultasId;
            $params[] = $fakultasId;
        }
        if ($prodiId) {
            $sql .= " AND d.prodi_id = ?";
            $params[] = $prodiId;
        }
        if ($siklus && in_array($siklus, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $sql .= " AND d.siklus = ?";
            $params[] = $siklus;
        }
        if ($statusReview) {
            $sql .= " AND d.status_review = ?";
            $params[] = $statusReview;
        }

        // Kategori Filter Khusus Lalu Lintas
        if ($trafficFilter === 'menunggu_gpm') {
            $sql .= " AND d.status_review = 'menunggu_review_gpm'";
        } elseif ($trafficFilter === 'revisi_unit') {
            $sql .= " AND d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan')";
        } elseif ($trafficFilter === 'menunggu_lpm') {
            $sql .= " AND d.status_review = 'menunggu_review_lpm'";
        } elseif ($trafficFilter === 'sesuai') {
            $sql .= " AND d.status_review = 'sesuai'";
        }

        // Hitung total data hasil filter (server-side pagination)
        $countSql = "SELECT COUNT(*) FROM ppepp_documents d
                     LEFT JOIN bidang_standar b ON d.bidang_id = b.id
                     LEFT JOIN sub_bidang_standar sb ON d.sub_bidang_id = sb.id
                     LEFT JOIN fakultas f ON d.fakultas_id = f.id
                     LEFT JOIN prodis p ON d.prodi_id = p.id
                     WHERE d.deleted_at IS NULL AND d.status_review != 'draft'";
        $countParams = [];
        if ($activeTA && $activeTA !== 'all') {
            $countSql .= " AND d.tahun_akademik = ?";
            $countParams[] = $activeTA;
        }
        if ($level && in_array($level, ['fakultas', 'prodi'])) {
            $countSql .= " AND d.level = ?";
            $countParams[] = $level;
        }
        if ($fakultasId) {
            $countSql .= " AND (d.fakultas_id = ? OR p.fakultas_id = ?)";
            $countParams[] = $fakultasId;
            $countParams[] = $fakultasId;
        }
        if ($prodiId) {
            $countSql .= " AND d.prodi_id = ?";
            $countParams[] = $prodiId;
        }
        if ($siklus && in_array($siklus, ['penetapan', 'pelaksanaan', 'evaluasi', 'pengendalian', 'peningkatan'])) {
            $countSql .= " AND d.siklus = ?";
            $countParams[] = $siklus;
        }
        if ($statusReview) {
            $countSql .= " AND d.status_review = ?";
            $countParams[] = $statusReview;
        }
        if ($trafficFilter === 'menunggu_gpm') {
            $countSql .= " AND d.status_review = 'menunggu_review_gpm'";
        } elseif ($trafficFilter === 'revisi_unit') {
            $countSql .= " AND d.status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan')";
        } elseif ($trafficFilter === 'menunggu_lpm') {
            $countSql .= " AND d.status_review = 'menunggu_review_lpm'";
        } elseif ($trafficFilter === 'sesuai') {
            $countSql .= " AND d.status_review = 'sesuai'";
        }

        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($countParams);
        $totalFiltered = (int)$countStmt->fetchColumn();

        // Paginasi: default 50 dokumen per page
        $perPage = !empty($_GET['per_page']) ? max(10, min(100, (int)$_GET['per_page'])) : 50;
        $page = !empty($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $sql .= " ORDER BY FIELD(d.status_review, 'menunggu_review_gpm', 'menunggu_review_lpm', 'revisi_gpm', 'revisi_lpm', 'sudah_diperbaiki', 'sesuai'), d.created_at DESC";
        $sql .= " LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        // Lampirkan data file ke masing-masing dokumen (hanya 50 dokumen aktif)
        $this->attachFilesToDocs($documents);

        $startNum = $totalFiltered > 0 ? ($offset + 1) : 0;
        $endNum = min($offset + count($documents), $totalFiltered);

        if (!empty($_GET['ajax'])) {
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            $dataForRows = [
                'documents' => $documents,
                'startNum'  => $startNum
            ];
            extract($dataForRows);
            include ROOT_PATH . '/views/super_admin/monitoring_lalulintas_rows.php';
            $rowsHtml = ob_get_clean();

            echo json_encode([
                'status'        => 'success',
                'html'          => $rowsHtml,
                'totalFiltered' => $totalFiltered,
                'totalPages'    => $totalPages,
                'page'          => $page,
                'perPage'       => $perPage,
                'startNum'      => $startNum,
                'endNum'        => $endNum
            ]);
            exit;
        }

        // Hitung KPI Lalu Lintas
        $whereTA = ($activeTA && $activeTA !== 'all') ? " AND tahun_akademik = " . $this->db->quote($activeTA) : "";
        $stats = [
            'total_berjalan' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review != 'draft' {$whereTA}")->fetchColumn(),
            'menunggu_gpm' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review = 'menunggu_review_gpm' {$whereTA}")->fetchColumn(),
            'revisi_unit' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review IN ('revisi_gpm', 'revisi_lpm', 'perlu_perbaikan') {$whereTA}")->fetchColumn(),
            'menunggu_lpm' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review = 'menunggu_review_lpm' {$whereTA}")->fetchColumn(),
            'sesuai' => (int)$this->db->query("SELECT COUNT(*) FROM ppepp_documents WHERE deleted_at IS NULL AND status_review = 'sesuai' {$whereTA}")->fetchColumn(),
            'avg_gpm_days' => (float)$this->db->query("SELECT COALESCE(AVG(TIMESTAMPDIFF(HOUR, created_at, gpm_reviewed_at)), 0) / 24 FROM ppepp_documents WHERE gpm_reviewed_at IS NOT NULL AND deleted_at IS NULL {$whereTA}")->fetchColumn()
        ];

        // Daftar Unit yang BELUM mengunggah dokumen pada tahun akademik ini
        $fakultasBelumUpload = [];
        $prodiBelumUpload = [];
        if ($activeTA && $activeTA !== 'all') {
            $fakultasBelumUpload = $this->db->query("
                SELECT f.id, f.kode_fakultas, f.nama_fakultas,
                       (SELECT COUNT(*) FROM ppepp_documents d WHERE d.fakultas_id = f.id AND d.level = 'fakultas' AND d.tahun_akademik = {$this->db->quote($activeTA)} AND d.deleted_at IS NULL AND d.status_review != 'draft') as total_doc
                FROM fakultas f
                HAVING total_doc = 0
                ORDER BY f.nama_fakultas ASC
            ")->fetchAll();

            $prodiBelumUpload = $this->db->query("
                SELECT p.id, p.kode_prodi, p.nama_prodi, p.jenjang, f.nama_fakultas,
                       (SELECT COUNT(*) FROM ppepp_documents d WHERE d.prodi_id = p.id AND d.tahun_akademik = {$this->db->quote($activeTA)} AND d.deleted_at IS NULL AND d.status_review != 'draft') as total_doc
                FROM prodis p
                JOIN fakultas f ON p.fakultas_id = f.id
                HAVING total_doc = 0
                ORDER BY f.nama_fakultas ASC, p.nama_prodi ASC
            ")->fetchAll();
        }

        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll();
        $prodiList = $this->db->query("SELECT id, fakultas_id, nama_prodi, kode_prodi, jenjang FROM prodis ORDER BY nama_prodi ASC")->fetchAll();

        $this->render('super_admin/monitoring_lalulintas', [
            'pageTitle' => 'Monitoring Dokumen Mutu',
            'documents' => $documents,
            'stats' => $stats,
            'tahunList' => $tahunList,
            'activeTA' => $activeTA,
            'level' => $level,
            'fakultasId' => $fakultasId,
            'prodiId' => $prodiId,
            'siklus' => $siklus,
            'statusReview' => $statusReview,
            'trafficFilter' => $trafficFilter,
            'fakultasList' => $fakultasList,
            'prodiList' => $prodiList,
            'fakultasBelumUpload' => $fakultasBelumUpload,
            'prodiBelumUpload' => $prodiBelumUpload
        ]);
    }

    /**
     * Halaman Monitoring Kinerja Anggota GPM (Skor Otomatis Sistem Eksklusif LPM)
     * Berbasis Akurasi Lolos LPM (50%), Ketuntasan Antrean & Relay (30%), dan Kecepatan Respon (20%).
     */
    public function monitoringGpm(): void {
        if (!Auth::canViewLpmMenu('monitoring_gpm')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Monitoring Kinerja GPM.');
            redirect('admin/dashboard');
            return;
        }
        $gpmMembersRaw = $this->db->query("
            SELECT u.id, u.name, u.email, u.avatar, u.fakultas_id, u.created_at as member_since,
                   f.nama_fakultas, f.kode_fakultas
            FROM users u
            LEFT JOIN fakultas f ON u.fakultas_id = f.id
            WHERE u.role = 'gpm'
            ORDER BY f.id ASC, u.id ASC
        ")->fetchAll();

        // Tentukan GPM utama per fakultas agar aksi Multi-Role dikaitkan ke fakultas yang dipilih tanpa double-count
        $primaryGpmByFak = [];
        foreach ($gpmMembersRaw as $m) {
            $fid = (int)($m['fakultas_id'] ?? 0);
            if ($fid > 0 && !isset($primaryGpmByFak[$fid])) {
                $primaryGpmByFak[$fid] = (int)$m['id'];
            }
        }

        // 1. Agregasi dokumen per fakultas (cakupan, antrean baru, antrean revisi LPM belum diteruskan, status akhir, durasi)
        $docAggByFak = [];
        $stmtDocAgg = $this->db->query("
            SELECT 
                COALESCE(d.fakultas_id, p.fakultas_id) as fak_id,
                COUNT(*) as total_dokumen_scope,
                SUM(CASE WHEN d.gpm_reviewed_at IS NOT NULL THEN 1 ELSE 0 END) as total_reviewed_fac,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview') THEN 1 ELSE 0 END) as pending_telaah_baru,
                SUM(CASE WHEN d.status_review = 'revisi_lpm' THEN 1 ELSE 0 END) as pending_relay_lpm,
                SUM(CASE WHEN d.status_review = 'revisi_gpm' THEN 1 ELSE 0 END) as current_revisi_gpm,
                SUM(CASE WHEN d.status_review IN ('menunggu_review_lpm', 'sesuai') THEN 1 ELSE 0 END) as current_diteruskan_lpm,
                SUM(CASE WHEN d.status_review = 'sesuai' THEN 1 ELSE 0 END) as lpm_sesuai_docs,
                MAX(d.gpm_reviewed_at) as last_reviewed_at,
                AVG(CASE WHEN d.gpm_reviewed_at IS NOT NULL AND d.gpm_reviewed_at >= d.created_at 
                         THEN TIMESTAMPDIFF(HOUR, d.created_at, d.gpm_reviewed_at) END) as avg_review_hours,
                AVG(CASE WHEN d.status_review = 'revisi_gpm' AND d.lpm_reviewed_at IS NOT NULL AND d.gpm_reviewed_at >= d.lpm_reviewed_at 
                         THEN TIMESTAMPDIFF(HOUR, d.lpm_reviewed_at, d.gpm_reviewed_at) END) as avg_relay_hours_doc
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL AND d.status_review != 'draft'
            GROUP BY COALESCE(d.fakultas_id, p.fakultas_id)
        ");
        foreach ($stmtDocAgg->fetchAll() as $row) {
            if (!empty($row['fak_id'])) {
                $docAggByFak[(int)$row['fak_id']] = $row;
            }
        }

        // 2. Hitung dokumen yang langsung disetujui LPM tanpa pernah ditolak LPM (First-Pass LPM Acceptance)
        $firstPassByFak = [];
        $stmtFirstPass = $this->db->query("
            SELECT COALESCE(d.fakultas_id, p.fakultas_id) as fak_id,
                   COUNT(*) as first_pass_sesuai
            FROM ppepp_documents d
            LEFT JOIN prodis p ON d.prodi_id = p.id
            WHERE d.deleted_at IS NULL
              AND d.status_review = 'sesuai'
              AND NOT EXISTS (
                  SELECT 1 FROM ppepp_document_reviews r
                  WHERE r.document_id = d.id AND r.tahap = 'lpm' AND r.status_hasil IN ('revisi_lpm', 'perlu_perbaikan')
              )
            GROUP BY COALESCE(d.fakultas_id, p.fakultas_id)
        ");
        foreach ($stmtFirstPass->fetchAll() as $row) {
            if (!empty($row['fak_id'])) {
                $firstPassByFak[(int)$row['fak_id']] = (int)$row['first_pass_sesuai'];
            }
        }

        // 3. Agregasi riwayat review dari ppepp_document_reviews (termasuk aktivitas Multi-Role per fakultas + tolakan LPM)
        $lpmFeedbackByFak = [];
        $gpmActivityByUser = [];
        $relayDurationsByUser = [];

        $stmtLogs = $this->db->query("
            SELECT r.id, r.document_id, r.reviewer_id, r.reviewer_role, r.tahap,
                   r.status_sebelumnya, r.status_hasil, r.created_at,
                   COALESCE(d.fakultas_id, p.fakultas_id) as fak_id,
                   u_rev.role as actual_user_role
            FROM ppepp_document_reviews r
            JOIN ppepp_documents d ON r.document_id = d.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN users u_rev ON r.reviewer_id = u_rev.id
            WHERE d.deleted_at IS NULL
            ORDER BY r.document_id ASC, r.created_at ASC, r.id ASC
        ");

        $lastLpmReturnAtByDoc = [];
        foreach ($stmtLogs->fetchAll() as $log) {
            $fakId = (int)($log['fak_id'] ?? 0);
            if ($fakId <= 0) continue;

            // Catat penolakan LPM per fakultas
            if ($log['tahap'] === 'lpm' && in_array($log['status_hasil'], ['revisi_lpm', 'perlu_perbaikan'])) {
                if (!isset($lpmFeedbackByFak[$fakId])) {
                    $lpmFeedbackByFak[$fakId] = ['events' => 0, 'doc_ids' => []];
                }
                $lpmFeedbackByFak[$fakId]['events']++;
                $lpmFeedbackByFak[$fakId]['doc_ids'][(int)$log['document_id']] = true;
                $lastLpmReturnAtByDoc[(int)$log['document_id']] = strtotime($log['created_at']);
            }

            // Kaitkan aksi GPM (baik akun GPM asli maupun Multi-Role switcher pada fakultas tersebut)
            if ($log['reviewer_role'] === 'gpm' || $log['tahap'] === 'gpm') {
                $targetGpmId = ($log['actual_user_role'] === 'gpm')
                    ? (int)$log['reviewer_id']
                    : ($primaryGpmByFak[$fakId] ?? 0);

                if ($targetGpmId <= 0) continue;

                if (!isset($gpmActivityByUser[$targetGpmId])) {
                    $gpmActivityByUser[$targetGpmId] = [
                        'diteruskan' => 0,
                        'revisi_murni' => 0,
                        'relay_lpm' => 0,
                        'reviewed_docs' => [],
                        'last_at' => null,
                        'multi_role_count' => 0,
                    ];
                }

                $gpmActivityByUser[$targetGpmId]['reviewed_docs'][(int)$log['document_id']] = true;
                if ($log['actual_user_role'] !== 'gpm') {
                    $gpmActivityByUser[$targetGpmId]['multi_role_count']++;
                }
                if (!$gpmActivityByUser[$targetGpmId]['last_at'] || $log['created_at'] > $gpmActivityByUser[$targetGpmId]['last_at']) {
                    $gpmActivityByUser[$targetGpmId]['last_at'] = $log['created_at'];
                }

                if (in_array($log['status_hasil'], ['menunggu_review_lpm', 'sesuai'])) {
                    $gpmActivityByUser[$targetGpmId]['diteruskan']++;
                } elseif ($log['status_hasil'] === 'revisi_gpm') {
                    if ($log['status_sebelumnya'] === 'revisi_lpm') {
                        $gpmActivityByUser[$targetGpmId]['relay_lpm']++;
                        $docId = (int)$log['document_id'];
                        if (isset($lastLpmReturnAtByDoc[$docId])) {
                            $diffHours = max(0.1, (strtotime($log['created_at']) - $lastLpmReturnAtByDoc[$docId]) / 3600);
                            $relayDurationsByUser[$targetGpmId][] = $diffHours;
                        }
                    } else {
                        $gpmActivityByUser[$targetGpmId]['revisi_murni']++;
                    }
                }
            }
        }

        // 4. Susun & hitung metrik gabungan + Skor Kinerja Otomatis per anggota GPM
        $gpmMembers = [];
        foreach ($gpmMembersRaw as $m) {
            $uid = (int)$m['id'];
            $fakId = (int)($m['fakultas_id'] ?? 0);
            $docAgg = $docAggByFak[$fakId] ?? [
                'total_dokumen_scope' => 0, 'total_reviewed_fac' => 0,
                'pending_telaah_baru' => 0, 'pending_relay_lpm' => 0,
                'current_revisi_gpm' => 0, 'current_diteruskan_lpm' => 0,
                'lpm_sesuai_docs' => 0, 'last_reviewed_at' => null,
                'avg_review_hours' => null, 'avg_relay_hours_doc' => null
            ];
            $act = $gpmActivityByUser[$uid] ?? [
                'diteruskan' => 0, 'revisi_murni' => 0, 'relay_lpm' => 0,
                'reviewed_docs' => [], 'last_at' => null, 'multi_role_count' => 0
            ];
            $lpmFb = $lpmFeedbackByFak[$fakId] ?? ['events' => 0, 'doc_ids' => []];

            $totalScope       = (int)$docAgg['total_dokumen_scope'];
            $pendingBaru      = (int)$docAgg['pending_telaah_baru'];
            $pendingRelayLpm  = (int)$docAgg['pending_relay_lpm'];
            $pendingTotal     = $pendingBaru + $pendingRelayLpm;

            $isPrimaryForFak  = ($primaryGpmByFak[$fakId] ?? 0) === $uid;
            $totalDiteruskan  = max($act['diteruskan'], $isPrimaryForFak ? (int)$docAgg['current_diteruskan_lpm'] : 0);
            $totalRevisiMurni = $act['revisi_murni'];
            $totalRelayLpm    = $act['relay_lpm'];
            $totalRevisi      = max($totalRevisiMurni + $totalRelayLpm, $isPrimaryForFak ? (int)$docAgg['current_revisi_gpm'] : 0);
            $totalReviewed    = max(count($act['reviewed_docs']), $isPrimaryForFak ? (int)$docAgg['total_reviewed_fac'] : 0);

            $lpmSesuaiDocs         = (int)$docAgg['lpm_sesuai_docs'];
            $firstPassSesuai       = $firstPassByFak[$fakId] ?? 0;
            $lpmReturnedEvents     = (int)$lpmFb['events'];
            $lpmReturnedUniqueDocs = count($lpmFb['doc_ids']);

            $evaluatedByLpm = $firstPassSesuai + $lpmReturnedUniqueDocs;
            $accuracyLpm    = $evaluatedByLpm > 0 ? round(($firstPassSesuai / $evaluatedByLpm) * 100, 1) : null;

            $avgReviewHours = isset($docAgg['avg_review_hours']) && $docAgg['avg_review_hours'] !== null ? (float)$docAgg['avg_review_hours'] : null;
            $relayDurs = $relayDurationsByUser[$uid] ?? [];
            $avgRelayHours = !empty($relayDurs)
                ? (array_sum($relayDurs) / count($relayDurs))
                : (isset($docAgg['avg_relay_hours_doc']) && $docAgg['avg_relay_hours_doc'] !== null ? (float)$docAgg['avg_relay_hours_doc'] : null);

            // Pilar 1: Akurasi Lolos LPM (bobot 50%)
            $scoreAkurasi = $accuracyLpm;

            // Pilar 2: Ketuntasan Antrean & Relay Catatan LPM (bobot 30%)
            $scoreAntrean = $totalScope > 0
                ? max(0, min(100, round((1 - (($pendingBaru + ($pendingRelayLpm * 1.5)) / max(1, $totalScope))) * 100, 1)))
                : null;
            if ($lpmReturnedUniqueDocs > 0 && $scoreAntrean !== null) {
                $relayCompletionPct = max(0, (($lpmReturnedUniqueDocs - $pendingRelayLpm) / max(1, $lpmReturnedUniqueDocs)) * 100);
                $scoreAntrean = round(($scoreAntrean * 0.55) + ($relayCompletionPct * 0.45), 1);
            }

            // Pilar 3: Kecepatan Respon / Relay (bobot 20%)
            $speedHours = $avgRelayHours ?? $avgReviewHours;
            $scoreKecepatan = null;
            if ($speedHours !== null && $speedHours > 0) {
                if ($speedHours <= 24) $scoreKecepatan = 100.0;
                elseif ($speedHours <= 48) $scoreKecepatan = 85.0;
                elseif ($speedHours <= 72) $scoreKecepatan = 70.0;
                elseif ($speedHours <= 168) $scoreKecepatan = 55.0;
                else $scoreKecepatan = 40.0;
            }

            // Hitung Skor Otomatis Sistem (ternormalisasi sesuai pilar yang memiliki data)
            $autoScore = null;
            if ($totalScope > 0 || $evaluatedByLpm > 0 || $totalReviewed > 0) {
                $wSum = 0.0;
                $wTotal = 0.0;
                if ($scoreAkurasi !== null)   { $wSum += $scoreAkurasi * 0.50;   $wTotal += 0.50; }
                if ($scoreAntrean !== null)   { $wSum += $scoreAntrean * 0.30;   $wTotal += 0.30; }
                if ($scoreKecepatan !== null) { $wSum += $scoreKecepatan * 0.20; $wTotal += 0.20; }
                $autoScore = $wTotal > 0 ? round($wSum / $wTotal, 1) : null;
            }

            $finalScore = $autoScore;

            // Predikat Kinerja
            $predikat = 'Belum Ada Data';
            $predikatColor = 'secondary';
            if ($finalScore !== null) {
                if ($finalScore >= 85) {
                    $predikat = 'Sangat Baik';
                    $predikatColor = 'success';
                } elseif ($finalScore >= 70) {
                    $predikat = 'Baik';
                    $predikatColor = 'primary';
                } elseif ($finalScore >= 55) {
                    $predikat = 'Cukup';
                    $predikatColor = 'warning';
                } else {
                    $predikat = 'Perlu Pembinaan';
                    $predikatColor = 'danger';
                }
            }

            $m['total_dokumen_scope']      = $totalScope;
            $m['total_reviewed']           = $totalReviewed;
            $m['pending_telaah_baru']      = $pendingBaru;
            $m['pending_relay_lpm']        = $pendingRelayLpm;
            $m['pending_review']           = $pendingTotal;
            $m['total_revisi_murni']       = $totalRevisiMurni;
            $m['total_relay_lpm']          = $totalRelayLpm;
            $m['total_revisi']             = $totalRevisi;
            $m['total_diteruskan']         = $totalDiteruskan;
            $m['lpm_sesuai_docs']          = $lpmSesuaiDocs;
            $m['first_pass_sesuai']        = $firstPassSesuai;
            $m['lpm_returned_events']      = $lpmReturnedEvents;
            $m['lpm_returned_unique_docs'] = $lpmReturnedUniqueDocs;
            $m['evaluated_by_lpm']         = $evaluatedByLpm;
            $m['accuracy_lpm']             = $accuracyLpm;
            $m['score_akurasi']            = $scoreAkurasi;
            $m['score_antrean']            = $scoreAntrean;
            $m['score_kecepatan']          = $scoreKecepatan;
            $m['auto_score']               = $autoScore;
            $m['combined_score']           = $finalScore;
            $m['predikat']                 = $predikat;
            $m['predikat_color']           = $predikatColor;
            $m['last_reviewed_at']         = $act['last_at'] ?? $docAgg['last_reviewed_at'];
            $m['avg_review_hours']         = $avgReviewHours;
            $m['avg_relay_hours']          = $avgRelayHours;
            $m['multi_role_count']         = $act['multi_role_count'];

            $gpmMembers[] = $m;
        }

        // Hitung rangkuman global
        $totalGpm = count($gpmMembers);
        $totalReviewedAll = array_sum(array_column($gpmMembers, 'total_reviewed'));
        $totalPendingAll = array_sum(array_column($gpmMembers, 'pending_review'));
        $totalPendingRelayAll = array_sum(array_column($gpmMembers, 'pending_relay_lpm'));
        $totalLpmReturnedAll = array_sum(array_column($gpmMembers, 'lpm_returned_events'));

        $this->render('super_admin/monitoring_gpm', [
            'pageTitle'            => 'Monitoring Kinerja Anggota GPM',
            'gpmMembers'           => $gpmMembers,
            'totalGpm'             => $totalGpm,
            'totalReviewedAll'     => $totalReviewedAll,
            'totalPendingAll'      => $totalPendingAll,
            'totalPendingRelayAll' => $totalPendingRelayAll,
            'totalLpmReturnedAll'  => $totalLpmReturnedAll,
        ]);
    }

    /**
     * API JSON: Riwayat Telaah, Relay LPM & Pengembalian LPM (Khusus LPM)
     */
    public function gpmReviewHistory(string $id): void {
        header('Content-Type: application/json; charset=utf-8');
        $gpmId = (int)$id;

        $stmtGpm = $this->db->prepare("
            SELECT u.id, u.name, u.email, u.avatar, u.fakultas_id, f.nama_fakultas 
            FROM users u 
            LEFT JOIN fakultas f ON u.fakultas_id = f.id 
            WHERE u.id = ? AND u.role = 'gpm'
        ");
        $stmtGpm->execute([$gpmId]);
        $gpm = $stmtGpm->fetch();

        if (!$gpm) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Anggota GPM tidak ditemukan.']);
            exit;
        }

        $fakId = (int)($gpm['fakultas_id'] ?? 0);

        // Cek apakah GPM ini merupakan GPM utama fakultas untuk kaitkan aksi Multi-Role
        $stmtPrim = $this->db->prepare("SELECT MIN(id) FROM users WHERE role = 'gpm' AND fakultas_id = ?");
        $stmtPrim->execute([$fakId]);
        $isPrimaryForFak = ((int)$stmtPrim->fetchColumn() === $gpmId);

        // Ambil riwayat dari ppepp_document_reviews:
        // 1. Aksi review langsung oleh GPM ini (r.reviewer_id = ?)
        // 2. Aksi GPM via akun Multi-Role pada dokumen fakultas ini (jika GPM utama)
        // 3. Pengembalian LPM (tahap = 'lpm', status_hasil IN ('revisi_lpm', 'perlu_perbaikan')) pada dokumen fakultas ini
        $sqlHist = "
            SELECT r.id, r.document_id, r.reviewer_id, r.reviewer_role, r.reviewer_name, r.tahap,
                   r.status_sebelumnya, r.status_hasil, r.catatan, r.created_at,
                   d.nama_dokumen, d.nomor_dokumen, d.level, d.siklus, d.tahun_akademik,
                   d.status_review as current_doc_status,
                   f.nama_fakultas, p.nama_prodi, p.jenjang,
                   u_rev.name as actor_name, u_rev.role as actor_base_role
            FROM ppepp_document_reviews r
            JOIN ppepp_documents d ON r.document_id = d.id
            LEFT JOIN fakultas f ON COALESCE(d.fakultas_id, (SELECT p2.fakultas_id FROM prodis p2 WHERE p2.id = d.prodi_id)) = f.id
            LEFT JOIN prodis p ON d.prodi_id = p.id
            LEFT JOIN users u_rev ON r.reviewer_id = u_rev.id
            WHERE d.deleted_at IS NULL
              AND (
                    r.reviewer_id = ?
                    " . ($fakId > 0 ? "OR (COALESCE(d.fakultas_id, p.fakultas_id) = ? AND r.tahap = 'lpm' AND r.status_hasil IN ('revisi_lpm', 'perlu_perbaikan'))" : "") . "
                    " . ($fakId > 0 && $isPrimaryForFak ? "OR (COALESCE(d.fakultas_id, p.fakultas_id) = ? AND (r.reviewer_role = 'gpm' OR r.tahap = 'gpm') AND COALESCE(u_rev.role, '') != 'gpm')" : "") . "
              )
            ORDER BY r.created_at DESC, r.id DESC
        ";
        $histParams = [$gpmId];
        if ($fakId > 0) $histParams[] = $fakId;
        if ($fakId > 0 && $isPrimaryForFak) $histParams[] = $fakId;

        $stmtRev = $this->db->prepare($sqlHist);
        $stmtRev->execute($histParams);
        $rawHistory = $stmtRev->fetchAll() ?: [];

        $history = [];
        foreach ($rawHistory as $row) {
            if ($row['tahap'] === 'lpm' && in_array($row['status_hasil'], ['revisi_lpm', 'perlu_perbaikan'])) {
                $cat = 'returned_lpm';
            } elseif (in_array($row['status_hasil'], ['menunggu_review_lpm', 'sesuai'])) {
                $cat = 'approve';
            } elseif ($row['status_hasil'] === 'revisi_gpm' && $row['status_sebelumnya'] === 'revisi_lpm') {
                $cat = 'relay_lpm';
            } else {
                $cat = 'revisi_gpm';
            }
            $row['action_category'] = $cat;
            $row['is_multi_role'] = (($row['reviewer_role'] === 'gpm' || $row['tahap'] === 'gpm') && ($row['actor_base_role'] ?? '') !== 'gpm');
            $history[] = $row;
        }

        // Fallback untuk dokumen eksisting tanpa log ppepp_document_reviews
        if (empty($history)) {
            $stmtDoc = $this->db->prepare("
                SELECT d.id as document_id, d.status_review as status_hasil, d.gpm_catatan as catatan, 
                       d.gpm_reviewed_at as created_at,
                       d.nama_dokumen, d.nomor_dokumen, d.level, d.siklus, d.tahun_akademik,
                       d.status_review as current_doc_status,
                       f.nama_fakultas, p.nama_prodi, p.jenjang
                FROM ppepp_documents d
                LEFT JOIN prodis p ON d.prodi_id = p.id
                LEFT JOIN fakultas f ON COALESCE(d.fakultas_id, p.fakultas_id) = f.id
                WHERE (d.gpm_reviewed_by = ? " . ($fakId > 0 && $isPrimaryForFak ? "OR COALESCE(d.fakultas_id, p.fakultas_id) = ?" : "") . ")
                  AND d.gpm_reviewed_at IS NOT NULL AND d.deleted_at IS NULL
                ORDER BY d.gpm_reviewed_at DESC
            ");
            $docParams = [$gpmId];
            if ($fakId > 0 && $isPrimaryForFak) $docParams[] = $fakId;
            $stmtDoc->execute($docParams);
            foreach ($stmtDoc->fetchAll() ?: [] as $row) {
                $row['action_category'] = in_array($row['status_hasil'], ['menunggu_review_lpm', 'sesuai']) ? 'approve' : 'revisi_gpm';
                $row['is_multi_role'] = false;
                $row['actor_name'] = $gpm['name'];
                $history[] = $row;
            }
        }

        echo json_encode([
            'success' => true,
            'gpm'     => $gpm,
            'history' => $history,
        ]);
        exit;
    }

    /**
     * Memastikan tabel academic_year_deadlines & upload_access_requests tersedia di database
     */
    private function ensureUploadAccessTables(): void {
        try {
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS `academic_year_deadlines` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `tahun_akademik` varchar(20) NOT NULL UNIQUE,
                    `is_active` tinyint(1) NOT NULL DEFAULT 0,
                    `deadline_upload` datetime DEFAULT NULL,
                    `keterangan` varchar(255) DEFAULT NULL,
                    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // Seed tahun akademik default jika tabel baru/masih kosong
            $count = (int)$this->db->query("SELECT COUNT(*) FROM `academic_year_deadlines`")->fetchColumn();
            if ($count === 0) {
                $now = date('Y-m-d H:i:s');
                $defaultYears = [
                    ['2026/2027', 1, null, 'Periode Aktif Dibuka (Bebas Tenggat)'],
                    ['2025/2026', 1, null, 'Periode Aktif Dibuka (Bebas Tenggat)'],
                    ['2024/2025', 0, null, 'Periode Lampau (Ditutup)'],
                    ['2023/2024', 0, null, 'Periode Lampau (Ditutup)'],
                ];
                $stmtIns = $this->db->prepare("INSERT IGNORE INTO `academic_year_deadlines` (`tahun_akademik`, `is_active`, `deadline_upload`, `keterangan`, `created_at`) VALUES (?, ?, ?, ?, ?)");
                foreach ($defaultYears as $row) {
                    $stmtIns->execute([$row[0], $row[1], $row[2], $row[3], $now]);
                }
            }

            $this->db->exec("
                CREATE TABLE IF NOT EXISTS `upload_access_requests` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `level` enum('prodi','fakultas') NOT NULL,
                    `prodi_id` int(11) DEFAULT NULL,
                    `fakultas_id` int(11) DEFAULT NULL,
                    `tahun_akademik` varchar(20) NOT NULL,
                    `alasan` text NOT NULL,
                    `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                    `akses_berlaku_sampai` datetime DEFAULT NULL,
                    `catatan_admin` text DEFAULT NULL,
                    `processed_by` int(11) DEFAULT NULL,
                    `processed_at` datetime DEFAULT NULL,
                    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } catch (\Throwable $e) {
            error_log('[ensureUploadAccessTables] Error: ' . $e->getMessage());
        }
    }

    /**
     * Manajemen Terpadu Tahun Akademik, Akses Unggah, & Tenggat Waktu (LPM)
     */
    public function uploadAccess(): void {
        if (!Auth::canViewLpmMenu('upload_access')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda tidak memiliki izin untuk melihat Akses Upload & Kalender Akademik.');
            redirect('admin/dashboard');
            return;
        }

        $this->ensureUploadAccessTables();

        // Otomatis sinkronkan rekaman antara academic_year_deadlines dan tahun_akademik_settings
        $this->syncAcademicYearTables();

        // 1. Data Terpadu Tahun Akademik (Multi-Periode Aktif, Rentang Kalender Custom per Periode, Tenggat Opsional, dan Dokumen)
        $deadlines = $this->db->query("
            SELECT 
                d.id,
                d.tahun_akademik,
                d.is_active,
                d.deadline_upload,
                d.keterangan,
                s.id as setting_id,
                s.tanggal_mulai,
                s.tanggal_selesai,
                d.is_active as is_open,
                s.catatan as setting_catatan,
                (SELECT COUNT(*) FROM ppepp_documents doc WHERE doc.tahun_akademik = d.tahun_akademik AND doc.deleted_at IS NULL) as total_dokumen
            FROM academic_year_deadlines d
            LEFT JOIN tahun_akademik_settings s ON d.tahun_akademik = s.tahun_akademik
            ORDER BY d.tahun_akademik DESC
        ")->fetchAll() ?: [];

        $activeAy = get_active_tahun_akademik($this->db);
        $activeDeadlines = array_values(array_filter($deadlines, fn($t) => (int)($t['is_active'] ?? 0) === 1));

        // 2. Data Seluruh Permohonan Izin Buka Akses dari Prodi & Fakultas
        $requests = [];
        try {
            $requests = $this->db->query("
                SELECT r.*,
                       u.name as pemohon_name, u.email as pemohon_email, u.role as pemohon_role,
                       p.nama_prodi, p.kode_prodi, p.jenjang,
                       f.nama_fakultas, f.kode_fakultas,
                       admin_u.name as processor_name
                FROM upload_access_requests r
                LEFT JOIN users u ON r.user_id = u.id
                LEFT JOIN prodis p ON r.prodi_id = p.id
                LEFT JOIN fakultas f ON (r.fakultas_id = f.id OR p.fakultas_id = f.id)
                LEFT JOIN users admin_u ON r.processed_by = admin_u.id
                ORDER BY r.created_at DESC
            ")->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $requests = [];
        }

        $pendingCount = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
        $approvedCount = count(array_filter($requests, fn($r) => $r['status'] === 'approved'));

        // Statistik agregat (berdasarkan sakelar terpadu Status Upload Aktif)
        $totalDocsAll = array_sum(array_column($deadlines, 'total_dokumen'));
        $openCount = count($activeDeadlines);
        $closedCount = count($deadlines) - $openCount;

        $this->render('super_admin/upload_access', [
            'pageTitle' => 'Manajemen Tahun Akademik & Akses Upload',
            'deadlines' => $deadlines,
            'activeAy' => $activeAy,
            'activeDeadlines' => $activeDeadlines,
            'requests' => $requests,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'totalDocsAll' => $totalDocsAll,
            'openCount' => $openCount,
            'closedCount' => $closedCount
        ]);
    }

    /**
     * Hitung rentang tanggal kalender bawaan (1 September - 31 Agustus) dari Tahun Akademik
     * @return array{0: string, 1: string}
     */
    private function resolveAcademicYearDates(string $tahunAkademik): array {
        if (preg_match('/^(\d{4})\/(\d{4})$/', $tahunAkademik, $matches)) {
            return [$matches[1] . '-09-01', $matches[2] . '-08-31'];
        }
        return [date('Y') . '-09-01', (date('Y') + 1) . '-08-31'];
    }

    /**
     * Normalisasi dan validasi rentang tanggal_mulai s/d tanggal_selesai untuk satu periode akademik.
     * @return array{0: string, 1: string}
     */
    private function validateAndResolvePeriodRange(string $tahunAkademik, ?string $rawMulai, ?string $rawSelesai): array {
        [$defMulai, $defSelesai] = $this->resolveAcademicYearDates($tahunAkademik);
        $mulaiStr = trim((string)$rawMulai);
        $selesaiStr = trim((string)$rawSelesai);

        $tglMulai = $mulaiStr !== '' ? date('Y-m-d', strtotime($mulaiStr) ?: 0) : $defMulai;
        $tglSelesai = $selesaiStr !== '' ? date('Y-m-d', strtotime($selesaiStr) ?: 0) : $defSelesai;

        if (($mulaiStr !== '' && !strtotime($mulaiStr)) || ($selesaiStr !== '' && !strtotime($selesaiStr))) {
            throw new \Exception('Format tanggal mulai atau tanggal selesai periode tidak valid.');
        }
        if ($tglSelesai < $tglMulai) {
            throw new \Exception('Tanggal selesai tidak boleh lebih awal dari tanggal mulai periode.');
        }
        return [$tglMulai, $tglSelesai];
    }

    /**
     * Cari periode akademik lain yang rentang tanggalnya beririsan dengan rentang periode target.
     */
    private function findOverlappingPeriods(string $tahunAkademik, string $tglMulai, string $tglSelesai): array {
        try {
            $stmt = $this->db->prepare("
                SELECT tahun_akademik, tanggal_mulai, tanggal_selesai
                FROM tahun_akademik_settings
                WHERE tahun_akademik != ?
                  AND tanggal_mulai IS NOT NULL
                  AND tanggal_selesai IS NOT NULL
                  AND tanggal_mulai <= ?
                  AND tanggal_selesai >= ?
                ORDER BY tahun_akademik DESC
            ");
            $stmt->execute([$tahunAkademik, $tglSelesai, $tglMulai]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Format informasi ringan apabila terdapat irisan tanggal antar periode akademik.
     */
    private function formatOverlapFlashSuffix(array $overlaps): string {
        if (empty($overlaps)) {
            return '';
        }
        $labels = array_map(function ($ov) {
            $m = !empty($ov['tanggal_mulai']) ? date('d M Y', strtotime($ov['tanggal_mulai'])) : '-';
            $s = !empty($ov['tanggal_selesai']) ? date('d M Y', strtotime($ov['tanggal_selesai'])) : '-';
            return htmlspecialchars($ov['tahun_akademik']) . " ({$m}–{$s})";
        }, $overlaps);
        return ' Catatan: Rentang tanggal beririsan dengan ' . implode(', ', $labels)
            . '; pemetaan otomatis akan memprioritaskan Tahun Akademik terbaru.';
    }

    /**
     * Helper terpadu untuk menyinkronkan status aktif/dibuka periode pada kedua tabel
     * (mendukung multi-periode aktif, wajib minimal 1 periode aktif, serta membebaskan
     * tenggat lampau otomatis saat periode diaktifkan kembali).
     */
    private function syncUnifiedPeriodState(
        string $tahunAkademik,
        int $isActive,
        ?string $catatan = null,
        bool $clearExpiredDeadlineOnActivate = true,
        ?string $tglMulai = null,
        ?string $tglSelesai = null
    ): array {
        $ta = normalize_tahun_akademik($tahunAkademik);
        if ($ta === '') {
            throw new \Exception('Tahun Akademik tidak valid.');
        }

        $stmtAy = $this->db->prepare("SELECT * FROM academic_year_deadlines WHERE tahun_akademik = ? LIMIT 1");
        $stmtAy->execute([$ta]);
        $existingAy = $stmtAy->fetch();

        if ($isActive === 0 && $existingAy && (int)$existingAy['is_active'] === 1) {
            $activeCount = (int)$this->db->query("SELECT COUNT(*) FROM academic_year_deadlines WHERE is_active = 1")->fetchColumn();
            if ($activeCount <= 1) {
                throw new \Exception('Minimal harus ada 1 Tahun Akademik yang tetap aktif dibuka. Aktifkan periode lain terlebih dahulu sebelum menutup periode ini.');
            }
        }

        $deadlineCleared = false;
        if ($existingAy) {
            $newDeadline = $existingAy['deadline_upload'];
            if ($isActive === 1 && $clearExpiredDeadlineOnActivate && !empty($newDeadline)) {
                $dlTs = strtotime($newDeadline);
                if ($dlTs !== false && $dlTs <= time()) {
                    $newDeadline = null;
                    $deadlineCleared = true;
                }
            }
            $finalKeterangan = ($catatan !== null) ? $catatan : ($existingAy['keterangan'] ?? null);
            $stmtUpdAy = $this->db->prepare("
                UPDATE academic_year_deadlines
                SET is_active = ?, deadline_upload = ?, keterangan = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpdAy->execute([$isActive, $newDeadline, $finalKeterangan, $existingAy['id']]);
        } else {
            $defaultKet = $catatan !== null ? $catatan : ($isActive ? 'Periode Aktif Dibuka' : 'Periode Nonaktif');
            $stmtInsAy = $this->db->prepare("
                INSERT INTO academic_year_deadlines (tahun_akademik, is_active, deadline_upload, keterangan, created_at)
                VALUES (?, ?, NULL, ?, NOW())
            ");
            $stmtInsAy->execute([$ta, $isActive, $defaultKet]);
        }

        [$defMulai, $defSelesai] = $this->resolveAcademicYearDates($ta);
        $stmtSet = $this->db->prepare("SELECT * FROM tahun_akademik_settings WHERE tahun_akademik = ? LIMIT 1");
        $stmtSet->execute([$ta]);
        $existingSet = $stmtSet->fetch();

        if ($existingSet) {
            $finalMulai = $tglMulai ?: ($existingSet['tanggal_mulai'] ?: $defMulai);
            $finalSelesai = $tglSelesai ?: ($existingSet['tanggal_selesai'] ?: $defSelesai);
            $finalCatatan = ($catatan !== null) ? $catatan : ($existingSet['catatan'] ?? 'Tahun Akademik');
            $stmtUpdSet = $this->db->prepare("
                UPDATE tahun_akademik_settings
                SET tanggal_mulai = ?, tanggal_selesai = ?, is_open = ?, catatan = ?
                WHERE id = ?
            ");
            $stmtUpdSet->execute([$finalMulai, $finalSelesai, $isActive, $finalCatatan, $existingSet['id']]);
        } else {
            $finalMulai = $tglMulai ?: $defMulai;
            $finalSelesai = $tglSelesai ?: $defSelesai;
            $finalCatatan = ($catatan !== null) ? $catatan : ($isActive ? 'Periode Aktif Dibuka' : 'Periode Nonaktif');
            $stmtInsSet = $this->db->prepare("
                INSERT INTO tahun_akademik_settings (tahun_akademik, tanggal_mulai, tanggal_selesai, is_open, catatan)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsSet->execute([$ta, $finalMulai, $finalSelesai, $isActive, $finalCatatan]);
        }

        return [
            'tahun_akademik' => $ta,
            'is_active' => $isActive,
            'deadline_cleared' => $deadlineCleared
        ];
    }

    /**
     * Helper: Sinkronisasi data yang belum ada antara tabel academic_year_deadlines dan tahun_akademik_settings
     */
    private function syncAcademicYearTables(): void {
        try {
            // Data di academic_year_deadlines yang belum ada di tahun_akademik_settings
            $missingInSettings = $this->db->query("
                SELECT d.tahun_akademik, d.is_active 
                FROM academic_year_deadlines d
                LEFT JOIN tahun_akademik_settings s ON d.tahun_akademik = s.tahun_akademik
                WHERE s.id IS NULL
            ")->fetchAll() ?: [];

            foreach ($missingInSettings as $m) {
                $ta = $m['tahun_akademik'];
                [$tMulai, $tSelesai] = $this->resolveAcademicYearDates($ta);
                $isOpen = ($m['is_active'] == 1) ? 1 : 0;
                $stmt = $this->db->prepare("
                    INSERT IGNORE INTO tahun_akademik_settings (tahun_akademik, tanggal_mulai, tanggal_selesai, is_open, catatan)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$ta, $tMulai, $tSelesai, $isOpen, 'Tahun Akademik']);
            }

            // Data di tahun_akademik_settings yang belum ada di academic_year_deadlines (default bebas tenggat)
            $missingInDeadlines = $this->db->query("
                SELECT s.tahun_akademik, s.is_open
                FROM tahun_akademik_settings s
                LEFT JOIN academic_year_deadlines d ON s.tahun_akademik = d.tahun_akademik
                WHERE d.id IS NULL
            ")->fetchAll() ?: [];

            foreach ($missingInDeadlines as $m) {
                $ta = $m['tahun_akademik'];
                $isAct = ($m['is_open'] == 1) ? 1 : 0;
                $stmt = $this->db->prepare("
                    INSERT IGNORE INTO academic_year_deadlines (tahun_akademik, is_active, deadline_upload, keterangan)
                    VALUES (?, ?, NULL, ?)
                ");
                $stmt->execute([$ta, $isAct, 'Sinkronisasi dari Pengaturan Periode']);
            }
        } catch (\Throwable $e) {
            // Silently continue
        }
    }

    /**
     * Simpan / Perbarui Tenggat Waktu & Tambah Tahun Akademik (LPM)
     */
    public function saveAcademicDeadline(): void {
        if (!Auth::canActionLpmMenu('upload_access')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Akses Upload & Kalender Akademik.');
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        $this->ensureUploadAccessTables();

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $tahunAkademik = normalize_tahun_akademik($_POST['tahun_akademik'] ?? '');
        $hasDeadline = isset($_POST['has_deadline']) ? ((int)$_POST['has_deadline'] === 1) : (!empty($_POST['deadline_upload']));
        $deadlineUpload = ($hasDeadline && !empty($_POST['deadline_upload'])) ? trim($_POST['deadline_upload']) : null;
        $hasKeteranganParam = array_key_exists('keterangan', $_POST);
        $keteranganInput = trim($_POST['keterangan'] ?? '');
        $isActive = isset($_POST['is_active']) ? ((int)$_POST['is_active'] === 1 ? 1 : 0) : null;

        try {
            $overlaps = [];
            $tglMulai = null;
            $tglSelesai = null;

            $this->db->beginTransaction();

            if ($id) {
                $stmtOld = $this->db->prepare("SELECT * FROM academic_year_deadlines WHERE id = ?");
                $stmtOld->execute([$id]);
                $existing = $stmtOld->fetch();

                if (!$existing) {
                    throw new \Exception('Data Tahun Akademik tidak ditemukan.');
                }

                $finalTa = !empty($tahunAkademik) ? $tahunAkademik : $existing['tahun_akademik'];
                $finalIsActive = ($isActive !== null) ? $isActive : (int)$existing['is_active'];
                $finalKet = $hasKeteranganParam ? $keteranganInput : ($existing['keterangan'] ?? null);

                $this->syncUnifiedPeriodState($finalTa, $finalIsActive, $finalKet, false);

                $stmt = $this->db->prepare("
                    UPDATE academic_year_deadlines 
                    SET tahun_akademik = ?, deadline_upload = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$finalTa, $deadlineUpload, $id]);
                $actionType = 'UPDATE';
                $tahunAkademik = $finalTa;
            } else {
                if (empty($tahunAkademik)) {
                    throw new \Exception('Tahun akademik wajib diisi.');
                }

                [$tglMulai, $tglSelesai] = $this->validateAndResolvePeriodRange(
                    $tahunAkademik,
                    $_POST['tanggal_mulai'] ?? null,
                    $_POST['tanggal_selesai'] ?? null
                );

                $finalIsActive = ($isActive !== null) ? $isActive : 1;
                $finalKet = $keteranganInput !== '' ? $keteranganInput : ($finalIsActive ? 'Periode Aktif Dibuka' : 'Periode Nonaktif');

                $this->syncUnifiedPeriodState($tahunAkademik, $finalIsActive, $finalKet, false, $tglMulai, $tglSelesai);

                $stmtUpdDl = $this->db->prepare("
                    UPDATE academic_year_deadlines
                    SET deadline_upload = ?, updated_at = NOW()
                    WHERE tahun_akademik = ?
                ");
                $stmtUpdDl->execute([$deadlineUpload, $tahunAkademik]);

                $stmtId = $this->db->prepare("SELECT id FROM academic_year_deadlines WHERE tahun_akademik = ? LIMIT 1");
                $stmtId->execute([$tahunAkademik]);
                $id = (int)$stmtId->fetchColumn();
                $actionType = 'CREATE';
                $overlaps = $this->findOverlappingPeriods($tahunAkademik, $tglMulai, $tglSelesai);
            }

            $this->db->commit();

            $deadlineLabel = $deadlineUpload ? date('d M Y, H:i', strtotime($deadlineUpload)) . ' WIB' : 'Bebas Tenggat Waktu';
            $overlapSuffix = $this->formatOverlapFlashSuffix($overlaps);
            AuditLogger::log($actionType, 'Pengaturan Tenggat Akademik', (string)$id, "TA {$tahunAkademik} (Deadline: {$deadlineLabel})");
            Auth::setFlash('success', "Pengaturan Tahun Akademik {$tahunAkademik} ({$deadlineLabel}) berhasil disimpan.{$overlapSuffix}");
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Auth::setFlash('danger', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
        }

        redirect('admin/upload-access#tab-deadlines');
    }

    /**
     * Switch On/Off Multi-Periode Tahun Akademik Aktif (AJAX atau POST)
     */
    public function toggleActiveAcademicYear(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        $this->ensureUploadAccessTables();

        $id = (int)($_POST['id'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                  || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

        if (!$id) {
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID Tahun Akademik tidak valid.']);
                exit;
            }
            Auth::setFlash('danger', 'ID Tahun Akademik tidak valid.');
            redirect('admin/upload-access#tab-deadlines');
            return;
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM academic_year_deadlines WHERE id = ?");
            $stmt->execute([$id]);
            $targetAy = $stmt->fetch();

            if (!$targetAy) {
                throw new \Exception('Data Tahun Akademik tidak ditemukan.');
            }

            $this->db->beginTransaction();
            $res = $this->syncUnifiedPeriodState($targetAy['tahun_akademik'], $isActive, null, true);
            $this->db->commit();

            if ($isActive === 1) {
                $msg = "Periode {$targetAy['tahun_akademik']} sekarang AKTIF & DIBUKA untuk pengunggahan"
                    . (!empty($res['deadline_cleared']) ? ' (tenggat lampau otomatis dibebaskan).' : '.');
            } else {
                $msg = "Periode {$targetAy['tahun_akademik']} dinonaktifkan (ditutup untuk pengunggahan).";
            }

            AuditLogger::log('UPDATE', 'Tahun Akademik Aktif', (string)$id, "Tahun Akademik {$targetAy['tahun_akademik']} status aktif diubah: {$isActive}");

            if ($isAjax) {
                $activeList = get_active_tahun_akademik_list($this->db);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => $msg,
                    'tahun_akademik' => $targetAy['tahun_akademik'],
                    'is_active' => $isActive,
                    'is_open' => $isActive,
                    'deadline_cleared' => $res['deadline_cleared'],
                    'active_years' => array_values(array_column($activeList, 'tahun_akademik'))
                ]);
                exit;
            }

            Auth::setFlash('success', $msg);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            Auth::setFlash('danger', $e->getMessage());
        }

        redirect('admin/upload-access#tab-deadlines');
    }

    /**
     * Proses Persetujuan / Penolakan Permohonan Akses Upload dari Unit (LPM)
     */
    public function processAccessRequest(): void {
        if (!Auth::canActionLpmMenu('upload_access')) {
            Auth::setFlash('danger', 'Akses ditolak: Anda hanya memiliki izin Lihat Saja pada Akses Upload & Kalender Akademik.');
            redirect('admin/upload-access#tab-requests');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/upload-access');
            return;
        }

        $this->ensureUploadAccessTables();

        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = trim($_POST['action'] ?? ''); // 'approve' or 'reject'
        $catatanLpm = trim($_POST['catatan_lpm'] ?? '');
        $durasiHari = (int)($_POST['durasi_hari'] ?? 7);
        $customExpiredAt = !empty($_POST['custom_expired_at']) ? trim($_POST['custom_expired_at']) : null;

        if (!$requestId || !in_array($action, ['approve', 'reject'])) {
            Auth::setFlash('danger', 'Permintaan proses akses tidak valid.');
            redirect('admin/upload-access');
            return;
        }

        try {
            $stmtOld = $this->db->prepare("SELECT * FROM upload_access_requests WHERE id = ?");
            $stmtOld->execute([$requestId]);
            $req = $stmtOld->fetch();

            if (!$req) {
                Auth::setFlash('danger', 'Permohonan akses tidak ditemukan.');
                redirect('admin/upload-access');
                return;
            }

            if ($action === 'approve') {
                $status = 'approved';
                if (!empty($customExpiredAt)) {
                    $aksesBerlakuSampai = $customExpiredAt;
                } else {
                    $aksesBerlakuSampai = date('Y-m-d 23:59:59', strtotime("+{$durasiHari} days"));
                }
                $pesanSukses = "Permohonan akses upload TA {$req['tahun_akademik']} berhasil DISETUJUI sampai dengan " . date('d M Y, H:i', strtotime($aksesBerlakuSampai)) . " WIB.";
            } else {
                $status = 'rejected';
                $aksesBerlakuSampai = null;
                $pesanSukses = "Permohonan akses upload TA {$req['tahun_akademik']} telah DITOLAK.";
            }

            $stmtUpd = $this->db->prepare("
                UPDATE upload_access_requests 
                SET status = ?, akses_berlaku_sampai = ?, catatan_lpm = ?, processed_by = ?, processed_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $status,
                $aksesBerlakuSampai,
                $catatanLpm,
                Auth::id(),
                $requestId
            ]);

            AuditLogger::log('UPDATE', 'Persetujuan Akses Upload', (string)$requestId, "Permohonan ID #{$requestId} diproses: {$status}", $req, [
                'status' => $status,
                'akses_berlaku_sampai' => $aksesBerlakuSampai,
                'catatan_lpm' => $catatanLpm
            ]);

            Auth::setFlash('success', $pesanSukses);
        } catch (\Throwable $e) {
            Auth::setFlash('danger', 'Gagal memproses permohonan akses: ' . $e->getMessage());
        }

        redirect('admin/upload-access');
    }

    /**
     * Halaman Pengaturan Hak Akses & Visibilitas Menu LPM (RBAC Dinamis)
     * Khusus diperuntukkan bagi Root Administrator (tu.lpm@unika.ac.id)
     */
    public function menuPermissions(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Pengaturan Hak Akses Menu LPM khusus diperuntukkan bagi Admin.');
            redirect('admin/dashboard');
            return;
        }

        $lpmRoles = [
            'kepala_lpm' => [
                'label'      => 'Kepala LPM',
                'full_title' => 'Kepala Lembaga Penjaminan Mutu',
                'email'      => 'lpm@unika.ac.id',
                'icon'       => 'fas fa-user-tie',
                'badge'      => 'bg-warning text-dark',
            ],
            'sekretaris_lpm' => [
                'label'      => 'Sekretaris LPM',
                'full_title' => 'Sekretaris Lembaga Penjaminan Mutu',
                'email'      => 'lpm.sekretaris@unika.ac.id',
                'icon'       => 'fas fa-user-check',
                'badge'      => 'text-white" style="background:#2563EB;"',
            ],
            'ketua_pusat_spm' => [
                'label'      => 'Ketua Pusat SPM',
                'full_title' => 'Ketua Pusat Pengembangan Sistem Penjaminan Mutu',
                'email'      => 'lpm.spm@unika.ac.id',
                'icon'       => 'fas fa-award',
                'badge'      => 'text-white" style="background:#4338CA;"',
            ],
            'ketua_pusat_ami' => [
                'label'      => 'Ketua Pusat AMI',
                'full_title' => 'Ketua Pusat Audit Mutu Internal',
                'email'      => 'lpm.ami@unika.ac.id',
                'icon'       => 'fas fa-clipboard-check',
                'badge'      => 'text-white" style="background:#0F766E;"',
            ],
            'ketua_pusat_pemeringkatan' => [
                'label'      => 'Ketua Pemeringkatan',
                'full_title' => 'Ketua Pusat Pemeringkatan',
                'email'      => 'lpm.pemeringkatan@unika.ac.id',
                'icon'       => 'fas fa-medal',
                'badge'      => 'text-white" style="background:#7C3AED;"',
            ],
        ];

        $menuList = [
            'dashboard' => [
                'title'      => 'Dashboard Utama',
                'desc'       => 'Statistik PPEPP, grafik mutu institusi, dan ringkasan antrean verifikasi',
                'path'       => 'admin/dashboard',
                'icon'       => 'fas fa-gauge',
                'category'   => 'Menu Utama LPM',
                'has_action' => false,
            ],
            'review_dokumen' => [
                'title'      => 'Pusat Review Dokumen',
                'desc'       => 'Pemeriksaan kesesuaian dokumen SPMI, persetujuan mutu, dan catatan perbaikan/revisi',
                'path'       => 'admin/review',
                'icon'       => 'fas fa-clipboard-check',
                'category'   => 'Menu Utama LPM',
                'has_action' => true,
                'action_label' => 'Beri Keputusan Sesuai / Revisi LPM',
            ],
            'monitoring_berkas' => [
                'title'      => 'Monitoring Dokumen',
                'desc'       => 'Pemantauan alur berkas, status telaah, dan log riwayat lalulintas dokumen institusi',
                'path'       => 'admin/monitoring-berkas',
                'icon'       => 'fas fa-file-waveform',
                'category'   => 'Menu Utama LPM',
                'has_action' => false,
            ],
            'monitoring_gpm' => [
                'title'      => 'Monitoring Kinerja GPM',
                'desc'       => 'Pemantauan kecepatan verifikasi, ketelitian, dan evaluasi berkala kinerja GPM Fakultas',
                'path'       => 'admin/monitoring-gpm',
                'icon'       => 'fas fa-users-viewfinder',
                'category'   => 'Menu Utama LPM',
                'has_action' => true,
                'action_label' => 'Input Skor & Evaluasi Kinerja GPM',
            ],
            'upload_access' => [
                'title'      => 'Tahun Akademik & Akses Upload',
                'desc'       => 'Jadwal kalender akademik, buka/tutup jatah unggah unit, dan persetujuan permohonan akses',
                'path'       => 'admin/upload-access',
                'icon'       => 'fas fa-calendar-check',
                'category'   => 'Data Master & Kalender',
                'has_action' => true,
                'action_label' => 'Buka/Tutup Akses & Proses Permohonan',
            ],
            'master_fakultas' => [
                'title'      => 'Master Fakultas',
                'desc'       => 'Data induk fakultas, kode unit, dan pimpinan dekanat',
                'path'       => 'admin/fakultas',
                'icon'       => 'fas fa-landmark',
                'category'   => 'Data Master & Kalender',
                'has_action' => true,
                'action_label' => 'Tambah / Edit / Hapus Fakultas',
            ],
            'master_prodi' => [
                'title'      => 'Master Program Studi',
                'desc'       => 'Data induk program studi, kode prodi, jenjang akreditasi, dan kaprodi',
                'path'       => 'admin/prodi',
                'icon'       => 'fas fa-graduation-cap',
                'category'   => 'Data Master & Kalender',
                'has_action' => true,
                'action_label' => 'Tambah / Edit / Hapus Prodi',
            ],
            'master_bidang' => [
                'title'      => 'Master Bidang Mutu',
                'desc'       => 'Standar mutu institusi PPEPP, kode standar, kriteria, dan sub-bidang standar mutu',
                'path'       => 'admin/bidang',
                'icon'       => 'fas fa-layer-group',
                'category'   => 'Data Master & Kalender',
                'has_action' => true,
                'action_label' => 'Tambah / Edit / Hapus Standar Mutu',
            ],
        ];

        // Ambil data permission yang tersimpan di database
        $permissions = [];
        try {
            $stmt = $this->db->query("SELECT role, menu_key, can_view, can_action FROM lpm_menu_permissions");
            while ($row = $stmt->fetch()) {
                $permissions[$row['role']][$row['menu_key']] = [
                    'can_view'   => (int)$row['can_view'],
                    'can_action' => (int)$row['can_action'],
                ];
            }
        } catch (\Throwable $e) {
            $permissions = [];
        }

        $this->render('super_admin/menu_permissions', [
            'pageTitle'   => 'Pengaturan Hak Akses Menu LPM',
            'activeNav'   => 'menu_permissions',
            'lpmRoles'    => $lpmRoles,
            'menuList'    => $menuList,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Simpan Pengaturan Hak Akses Menu LPM
     */
    public function saveMenuPermissions(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak mengubah hak akses menu.');
            redirect('admin/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/menu-permissions');
            return;
        }

        $postedPerms = $_POST['permissions'] ?? [];

        $lpmRoles = [
            'kepala_lpm',
            'sekretaris_lpm',
            'ketua_pusat_spm',
            'ketua_pusat_ami',
            'ketua_pusat_pemeringkatan',
        ];

        $configurableMenus = [
            'dashboard',
            'review_dokumen',
            'monitoring_berkas',
            'monitoring_gpm',
            'upload_access',
            'master_fakultas',
            'master_prodi',
            'master_bidang',
        ];

        try {
            $stmtUpsert = $this->db->prepare("
                INSERT INTO lpm_menu_permissions (role, menu_key, can_view, can_action)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE can_view = VALUES(can_view), can_action = VALUES(can_action), updated_at = NOW()
            ");

            foreach ($lpmRoles as $r) {
                foreach ($configurableMenus as $m) {
                    $canView = !empty($postedPerms[$r][$m]['can_view']) ? 1 : 0;
                    // Jika canView = 0, otomatis canAction = 0
                    $canAction = ($canView === 1 && !empty($postedPerms[$r][$m]['can_action'])) ? 1 : 0;

                    $stmtUpsert->execute([$r, $m, $canView, $canAction]);
                }
            }

            Auth::clearPermissionCache();

            AuditLogger::log('UPDATE', 'Hak Akses Menu LPM', 'matrix', 'Pembaruan matriks hak akses menu LPM institusi');
            Auth::setFlash('success', 'Hak akses dan visibilitas menu LPM berhasil diperbarui dan diterapkan!');
        } catch (\Throwable $e) {
            Auth::setFlash('danger', 'Gagal memperbarui hak akses menu: ' . $e->getMessage());
        }

        redirect('admin/menu-permissions');
    }

    /**
     * Reset Pengaturan Hak Akses Menu LPM ke Pengaturan Awal (Semua Aktif)
     */
    public function resetMenuPermissions(): void {
        if (!Auth::isRootAdmin()) {
            Auth::setFlash('danger', 'Akses ditolak: Hanya Admin yang berhak mereset hak akses menu.');
            redirect('admin/dashboard');
            return;
        }

        $lpmRoles = [
            'kepala_lpm',
            'sekretaris_lpm',
            'ketua_pusat_spm',
            'ketua_pusat_ami',
            'ketua_pusat_pemeringkatan',
        ];

        $configurableMenus = [
            'dashboard',
            'review_dokumen',
            'monitoring_berkas',
            'monitoring_gpm',
            'upload_access',
            'master_fakultas',
            'master_prodi',
            'master_bidang',
        ];

        try {
            $stmtUpsert = $this->db->prepare("
                INSERT INTO lpm_menu_permissions (role, menu_key, can_view, can_action)
                VALUES (?, ?, 1, 1)
                ON DUPLICATE KEY UPDATE can_view = 1, can_action = 1, updated_at = NOW()
            ");

            foreach ($lpmRoles as $r) {
                foreach ($configurableMenus as $m) {
                    $stmtUpsert->execute([$r, $m]);
                }
            }

            Auth::clearPermissionCache();

            AuditLogger::log('RESET', 'Hak Akses Menu LPM', 'matrix', 'Reset seluruh hak akses menu LPM ke default institusi');
            Auth::setFlash('success', 'Seluruh hak akses menu LPM berhasil dikembalikan ke pengaturan awal institusi (semua aktif & akses penuh)!');
        } catch (\Throwable $e) {
            Auth::setFlash('danger', 'Gagal mereset hak akses menu: ' . $e->getMessage());
        }

        redirect('admin/menu-permissions');
    }

    /**
     * Monitoring Kinerja Unit (Dekanat & Program Studi) Seluruh Universitas
     */
    public function monitoringKinerjaUnit(): void {
        $fakultasFilter = trim($_GET['fakultas_id'] ?? 'all');
        $taFilter       = trim($_GET['tahun_akademik'] ?? 'Semua');
        $targetType     = trim($_GET['target_type'] ?? 'all'); // 'all', 'fakultas', 'prodi'
        $predikatFilter = trim($_GET['predikat'] ?? 'all');
        $searchQuery    = trim($_GET['q'] ?? '');

        // 1. Data referensi filter
        $academicYears = UnitPerformanceCalculator::getAcademicYears($this->db);
        $fakultasList = $this->db->query("SELECT id, nama_fakultas, kode_fakultas FROM fakultas ORDER BY nama_fakultas ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $allResults = [];

        // Hitung Kinerja Dekanat (Fakultas)
        if ($targetType === 'all' || $targetType === 'fakultas') {
            foreach ($fakultasList as $fak) {
                if ($fakultasFilter !== 'all' && (int)$fak['id'] !== (int)$fakultasFilter) {
                    continue;
                }
                $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'fakultas', (int)$fak['id'], $taFilter);
                $allResults[] = $perf;
            }
        }

        // Hitung Kinerja Program Studi
        if ($targetType === 'all' || $targetType === 'prodi') {
            $queryProdis = "SELECT id, fakultas_id, nama_prodi, jenjang FROM prodis";
            $paramsP = [];
            if ($fakultasFilter !== 'all' && is_numeric($fakultasFilter)) {
                $queryProdis .= " WHERE fakultas_id = ?";
                $paramsP[] = (int)$fakultasFilter;
            }
            $queryProdis .= " ORDER BY fakultas_id ASC, nama_prodi ASC";
            $stmtProdis = $this->db->prepare($queryProdis);
            $stmtProdis->execute($paramsP);
            $prodis = $stmtProdis->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($prodis as $prd) {
                $perf = UnitPerformanceCalculator::calculateForUnit($this->db, 'prodi', (int)$prd['id'], $taFilter);
                $allResults[] = $perf;
            }
        }

        // Filter Predikat & Search Query
        $filteredResults = [];
        $totalScoreSum = 0;
        $predikatCounts = [
            'Sangat Baik'     => 0,
            'Baik'            => 0,
            'Cukup'           => 0,
            'Perlu Pembinaan' => 0
        ];
        $emptyCyclesCount = 0;
        $forwardedCount = 0;

        foreach ($allResults as $res) {
            $score = $res['skor_total'];
            $pred = $res['predikat'];

            if (isset($predikatCounts[$pred])) {
                $predikatCounts[$pred]++;
            }
            if (!empty($res['siklus_kosong'])) {
                $emptyCyclesCount++;
            }
            if (!empty($res['is_forwarded'])) {
                $forwardedCount++;
            }
            $totalScoreSum += $score;

            // Apply Predikat Filter
            if ($predikatFilter !== 'all' && $pred !== $predikatFilter) {
                continue;
            }

            // Apply Search Query Filter
            if ($searchQuery !== '') {
                $matchUnit = stripos($res['unit_name'], $searchQuery) !== false;
                $matchFak = stripos($res['fakultas_name'], $searchQuery) !== false;
                $matchPimpinan = stripos($res['pimpinan_name'], $searchQuery) !== false;
                if (!$matchUnit && !$matchFak && !$matchPimpinan) {
                    continue;
                }
            }

            $filteredResults[] = $res;
        }

        // Urutkan berdasarkan Skor Tertinggi (Leaderboard)
        usort($filteredResults, function($a, $b) {
            return $b['skor_total'] <=> $a['skor_total'];
        });

        $totalUnits = count($allResults);
        $avgScore = $totalUnits > 0 ? round($totalScoreSum / $totalUnits, 1) : 0;

        $this->render('super_admin/monitoring_kinerja_unit', [
            'pageTitle'       => 'Monitoring Kinerja Unit (Dekanat & Program Studi)',
            'academicYears'   => $academicYears,
            'fakultasList'    => $fakultasList,
            'currentFakultas' => $fakultasFilter,
            'currentTa'       => $taFilter,
            'currentType'     => $targetType,
            'currentPredikat' => $predikatFilter,
            'currentSearch'   => $searchQuery,
            'results'         => $filteredResults,
            'totalUnits'      => $totalUnits,
            'avgScore'        => $avgScore,
            'predikatCounts'  => $predikatCounts,
            'emptyCyclesCount'=> $emptyCyclesCount,
            'forwardedCount'  => $forwardedCount
        ]);
    }

    /**
     * Simpan Catatan / Masukan Evaluasi LPM
     */
    public function saveKinerjaLpmNote(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/monitoring-kinerja-unit');
            return;
        }

        $targetType = trim($_POST['target_type'] ?? '');
        $targetId   = (int)($_POST['target_id'] ?? 0);
        $ta         = trim($_POST['tahun_akademik'] ?? 'Semua');
        $catatanLpm = trim($_POST['catatan_lpm'] ?? '');

        if (!in_array($targetType, ['fakultas', 'prodi']) || $targetId <= 0) {
            Auth::setFlash('danger', 'Parameter evaluasi unit tidak valid.');
            redirect('admin/monitoring-kinerja-unit');
            return;
        }

        $currentUser = Auth::user();

        // Hitung ulang kalkulasi terbaru
        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, $targetType, $targetId, $ta);

        $fakultasId = ($targetType === 'fakultas') ? $targetId : (int)($perf['fakultas_id'] ?? 0);
        $prodiId    = ($targetType === 'prodi') ? $targetId : null;

        $saveData = [
            'target_type'       => $targetType,
            'fakultas_id'       => $fakultasId,
            'prodi_id'          => $prodiId,
            'tahun_akademik'    => $ta,
            'skor_otomatis'     => $perf['skor_total'],
            'predikat'          => $perf['predikat'],
            'siklus_terpenuhi'  => $perf['siklus_terpenuhi'],
            'siklus_kosong'     => $perf['siklus_kosong'],
            'catatan_lpm'       => $catatanLpm,
            'lpm_user_id'       => $currentUser['id'] ?? null,
            'lpm_user_name'     => $currentUser['name'] ?? 'LPM Universitas',
            'lpm_evaluated_at'  => date('Y-m-d H:i:s')
        ];

        $saved = UnitPerformanceCalculator::saveEvaluation($this->db, $saveData);

        if ($saved) {
            AuditLogger::log('EVALUATION', 'Kinerja Mutu Unit', $targetType . ':' . $targetId, 'LPM memberikan catatan evaluasi untuk ' . $perf['unit_name'] . ' (TA: ' . $ta . ')');
            Auth::setFlash('success', 'Catatan dan masukan pembinaan LPM untuk ' . htmlspecialchars($perf['unit_name']) . ' berhasil disimpan!');
        } else {
            Auth::setFlash('danger', 'Gagal menyimpan evaluasi LPM ke database.');
        }

        $redirectQuery = http_build_query([
            'fakultas_id'    => $_POST['filter_fakultas'] ?? 'all',
            'tahun_akademik' => $ta,
            'target_type'    => $_POST['filter_type'] ?? 'all',
            'predikat'       => $_POST['filter_predikat'] ?? 'all',
            'q'              => $_POST['filter_q'] ?? ''
        ]);

        redirect('admin/monitoring-kinerja-unit?' . $redirectQuery);
    }

    /**
     * Cetak Softfile Rapor Kinerja Unit dari LPM
     */
    public function cetakRaporKinerjaUnit(string $type, string $id): void {
        $targetType = ($type === 'fakultas') ? 'fakultas' : 'prodi';
        $targetId   = (int)$id;
        $ta         = trim($_GET['tahun_akademik'] ?? 'Semua');

        $perf = UnitPerformanceCalculator::calculateForUnit($this->db, $targetType, $targetId, $ta);

        $this->render('shared/rapor_kinerja_cetak', [
            'pageTitle' => 'Rapor Kinerja Mutu SPMI - ' . $perf['unit_name'],
            'perf'      => $perf,
            'isPrint'   => true
        ]);
    }
}
