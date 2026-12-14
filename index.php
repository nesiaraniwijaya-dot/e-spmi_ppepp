<?php
/**
 * Application Entry Point & Route Registry
 * Sistem Informasi Manajemen SPMI PPEPP
 * Universitas Katolik Soegijapranata (UNIKA Soegijapranata / SCU)
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/AuditLogger.php';
require_once __DIR__ . '/core/MailHelper.php';
require_once __DIR__ . '/core/UnitPerformanceCalculator.php';

// Instantiate Router
$router = new Router();

// ==========================================
// 1. PUBLIC ROUTES (GUEST / READ-ONLY)
// ==========================================
$router->get('', ['PublicController', 'index']);
$router->get('fakultas/{id:\d+}', ['PublicController', 'fakultasPpepp']);
$router->get('fakultas/{id:\d+}/ppepp', ['PublicController', 'fakultasPpepp']);
$router->get('prodi/{id:\d+}', ['PublicController', 'ppepp']);
$router->get('dokumen', ['PublicController', 'allDocuments']);
$router->get('tentang', ['PublicController', 'about']);
$router->get('api/public/document/{id:\d+}', ['PublicController', 'getDocumentJson']);

// ==========================================
// 2. AUTHENTICATION ROUTES
// ==========================================
$router->get('login', ['AuthController', 'showLogin']);
$router->post('login', ['AuthController', 'login']);
$router->get('logout', ['AuthController', 'logout']);
$router->get('auth/google', ['AuthController', 'redirectToGoogle']);
$router->get('auth/google/callback', ['AuthController', 'handleGoogleCallback']);
$router->get('auth/select-role', ['AuthController', 'showSelectRole']);
$router->post('auth/select-role', ['AuthController', 'processSelectRole']);
$router->get('auth/switch-role/{id}', ['AuthController', 'switchRole']);

// ==========================================
// 3. SUPER ADMIN / ADMIN LPM ROUTES
// ==========================================
$router->get('admin/dashboard', ['SuperAdminController', 'dashboard']);

// Master Fakultas
$router->get('admin/fakultas', ['SuperAdminController', 'fakultas']);
$router->post('admin/fakultas/save', ['SuperAdminController', 'saveFakultas']);
$router->get('admin/fakultas/save', function() { redirect('admin/fakultas'); });
$router->post('admin/fakultas/delete/{id}', ['SuperAdminController', 'deleteFakultas']);

// Master Program Studi
$router->get('admin/prodi', ['SuperAdminController', 'prodi']);
$router->post('admin/prodi/save', ['SuperAdminController', 'saveProdi']);
$router->get('admin/prodi/save', function() { redirect('admin/prodi'); });
$router->post('admin/prodi/delete/{id}', ['SuperAdminController', 'deleteProdi']);

// Master Bidang Standar Mutu (Customizable by Admin LPM)
$router->get('admin/bidang', ['SuperAdminController', 'bidang']);
$router->post('admin/bidang/save', ['SuperAdminController', 'saveBidang']);
$router->get('admin/bidang/save', function() { redirect('admin/bidang'); });
$router->post('admin/bidang/delete/{id}', ['SuperAdminController', 'deleteBidang']);

// Master Sub-Bidang Standar Mutu (CRUD per Bidang)
$router->post('admin/sub-bidang/save', ['SuperAdminController', 'saveSubBidang']);
$router->get('admin/sub-bidang/save', function() { redirect('admin/bidang'); });
$router->post('admin/sub-bidang/delete/{id}', ['SuperAdminController', 'deleteSubBidang']);

// Master Butir Standar Mutu Skema 2026/2027+ (LPM)
$router->post('admin/standar-butir/save', ['SuperAdminController', 'saveButir']);
$router->post('admin/standar-butir/delete/{id:\d+}', ['SuperAdminController', 'deleteButir']);

// Pusat Review & Verifikasi Dokumen Mutu (Admin LPM / Super Admin)
$router->get('admin/review', ['SuperAdminController', 'reviewHub']);
$router->get('admin/review-hub', ['SuperAdminController', 'reviewHub']);
$router->get('admin/review-dokumen', ['SuperAdminController', 'reviewHub']);
$router->get('admin/review/fakultas-cycles/{id:\d+}', ['SuperAdminController', 'fakultasCyclesAjax']);
$router->get('admin/monitoring-dokumen', ['SuperAdminController', 'monitoringDokumen']);
$router->get('admin/monitoring-berkas', ['SuperAdminController', 'monitoringBerkas']);
$router->get('admin/monitoring-lalulintas', ['SuperAdminController', 'monitoringBerkas']);
$router->get('admin/monitoring-gpm', ['SuperAdminController', 'monitoringGpm']);
$router->get('admin/monitoring-gpm/history/{id:\d+}', ['SuperAdminController', 'gpmReviewHistory']);
$router->get('admin/monitoring-kinerja-unit', ['SuperAdminController', 'monitoringKinerjaUnit']);
$router->post('admin/monitoring-kinerja-unit/save', ['SuperAdminController', 'saveKinerjaLpmNote']);
$router->get('admin/monitoring-kinerja-unit/cetak/{type}/{id:\d+}', ['SuperAdminController', 'cetakRaporKinerjaUnit']);
$router->get('admin/review-prodi/{id:\d+}', ['SuperAdminController', 'reviewProdi']);
$router->get('admin/review/prodi/{id:\d+}', ['SuperAdminController', 'reviewProdi']);
$router->get('admin/review-fakultas/{id:\d+}', ['SuperAdminController', 'reviewFakultas']);
$router->get('admin/review/fakultas/{id:\d+}', ['SuperAdminController', 'reviewFakultas']);
$router->post('admin/review-dokumen/submit', ['SuperAdminController', 'submitReview']);
$router->get('api/dokumen-revisi/{id:\d+}', ['SuperAdminController', 'getDocumentRevisions']);

// Manajemen Buka / Tutup Jatah Upload per Tahun Akademik (LPM)
$router->get('admin/tahun-akademik', ['SuperAdminController', 'tahunAkademik']);
$router->post('admin/tahun-akademik/save', ['SuperAdminController', 'saveTahunAkademik']);
$router->get('admin/tahun-akademik/save', function() { redirect('admin/tahun-akademik'); });
$router->post('admin/tahun-akademik/toggle/{id:\d+}', ['SuperAdminController', 'toggleTahunAkademik']);

// Manajemen Akses & Tenggat Waktu Unggah (LPM)
$router->get('admin/upload-access', ['SuperAdminController', 'uploadAccess']);
$router->post('admin/upload-access/save-deadline', ['SuperAdminController', 'saveAcademicDeadline']);
$router->post('admin/upload-access/toggle-active', ['SuperAdminController', 'toggleActiveAcademicYear']);
$router->post('admin/upload-access/process-request', ['SuperAdminController', 'processAccessRequest']);

// Manajemen Hak Akses Menu LPM (Khusus Root Admin tu.lpm@unika.ac.id)
$router->get('admin/menu-permissions', ['SuperAdminController', 'menuPermissions']);
$router->post('admin/menu-permissions/save', ['SuperAdminController', 'saveMenuPermissions']);
$router->post('admin/menu-permissions/reset', ['SuperAdminController', 'resetMenuPermissions']);

// Manajemen Pengguna & Hak Akses
$router->get('admin/users', ['SuperAdminController', 'users']);
$router->post('admin/users/save', ['SuperAdminController', 'saveUser']);
$router->get('admin/users/save', function() {
    redirect('admin/users');
});
$router->post('admin/users/delete/{id}', ['SuperAdminController', 'deleteUser']);

// Manajemen Konten Beranda Publik & Footer (LPM)
$router->get('admin/landing-settings', ['SuperAdminController', 'landingSettings']);
$router->post('admin/landing-settings/save', ['SuperAdminController', 'saveLandingSettings']);
$router->post('admin/landing-settings/reset', ['SuperAdminController', 'resetLandingSettings']);

// Profil & Foto Admin LPM
$router->get('admin/profile', ['ProfileController', 'index']);
$router->post('admin/profile/update', ['ProfileController', 'update']);

// Profil Pengguna / Civitas
$router->get('profile', ['ProfileController', 'index']);
$router->post('profile/update', ['ProfileController', 'update']);

// ==========================================
// 4. ADMIN PROGRAM STUDI ROUTES
// ==========================================
$router->get('prodi/dashboard', ['AdminProdiController', 'dashboard']);

// Dokumen PPEPP CRUD + Soft Delete
$router->get('prodi/dokumen', ['AdminProdiController', 'documents']);
$router->get('prodi/perbaikan', ['AdminProdiController', 'perbaikan']);
$router->get('prodi/draft', ['AdminProdiController', 'draft']);
$router->get('prodi/dokumen/create', ['AdminProdiController', 'createDocument']);
$router->get('prodi/dokumen/cycles', ['AdminProdiController', 'cycles']);
$router->get('prodi/dokumen/detail/{id:\d+}', ['AdminProdiController', 'detailDocument']);
$router->get('prodi/dokumen/edit/{id:\d+}', ['AdminProdiController', 'editDocument']);
$router->post('prodi/dokumen/save', ['AdminProdiController', 'saveDocument']);
$router->post('prodi/request-upload-access', ['AdminProdiController', 'requestUploadAccess']);
$router->post('prodi/dokumen/ajukan/{id:\d+}', ['AdminProdiController', 'ajukanDraft']);
$router->post('prodi/dokumen/delete/{id:\d+}', ['AdminProdiController', 'softDeleteDocument']);
$router->post('prodi/dokumen/restore/{id:\d+}', ['AdminProdiController', 'restoreDocument']);
$router->post('prodi/dokumen/force-delete/{id:\d+}', ['AdminProdiController', 'forceDeleteDocument']);
$router->get('prodi/dokumen/arsip', ['AdminProdiController', 'arsip']);

// Rapor Kinerja Mutu SPMI Program Studi
$router->get('prodi/rapor-kinerja', ['AdminProdiController', 'raporKinerja']);
$router->get('prodi/rapor-kinerja/cetak', ['AdminProdiController', 'cetakRaporKinerja']);

// Profil Kaprodi
$router->get('prodi/kaprodi', ['AdminProdiController', 'kaprodi']);
$router->post('prodi/kaprodi/save', ['AdminProdiController', 'saveKaprodi']);

// Profil & Foto Admin Prodi
$router->get('prodi/profile', ['ProfileController', 'index']);
$router->post('prodi/profile/update', ['ProfileController', 'update']);

// ==========================================
// 5. ADMIN FAKULTAS ROUTES
// ==========================================
$router->get('fakultas/dashboard', ['AdminFakultasController', 'dashboard']);
$router->get('fakultas/dokumen', ['AdminFakultasController', 'documents']);
$router->get('fakultas/perbaikan', ['AdminFakultasController', 'perbaikan']);
$router->get('fakultas/draft', ['AdminFakultasController', 'draft']);
$router->get('fakultas/dokumen/create', ['AdminFakultasController', 'createDocument']);
$router->get('fakultas/dokumen/cycles', ['AdminFakultasController', 'cycles']);
$router->get('fakultas/dokumen/detail/{id:\d+}', ['AdminFakultasController', 'detailDocument']);
$router->get('fakultas/dokumen/edit/{id:\d+}', ['AdminFakultasController', 'editDocument']);
$router->post('fakultas/dokumen/save', ['AdminFakultasController', 'saveDocument']);
$router->post('fakultas/request-upload-access', ['AdminFakultasController', 'requestUploadAccess']);
$router->post('fakultas/dokumen/ajukan/{id:\d+}', ['AdminFakultasController', 'ajukanDraft']);
$router->post('fakultas/dokumen/delete/{id:\d+}', ['AdminFakultasController', 'softDeleteDocument']);
$router->post('fakultas/dokumen/restore/{id:\d+}', ['AdminFakultasController', 'restoreDocument']);
$router->post('fakultas/dokumen/force-delete/{id:\d+}', ['AdminFakultasController', 'forceDeleteDocument']);
$router->get('fakultas/dokumen/arsip', ['AdminFakultasController', 'arsip']);

// Rapor Kinerja Mutu SPMI Dekanat
$router->get('fakultas/rapor-kinerja', ['AdminFakultasController', 'raporKinerja']);
$router->get('fakultas/rapor-kinerja/cetak', ['AdminFakultasController', 'cetakRaporKinerja']);

// Profil Dekanat
$router->get('fakultas/dekanat', ['AdminFakultasController', 'dekanat']);
$router->post('fakultas/dekanat/save', ['AdminFakultasController', 'saveDekanat']);

// Profil & Foto Admin Fakultas
$router->get('fakultas/profile', ['ProfileController', 'index']);
$router->post('fakultas/profile/update', ['ProfileController', 'update']);

// ==========================================
// 6. GUGUS PENJAMINAN MUTU (GPM) ROUTES
// ==========================================
$router->get('gpm/dashboard', ['GpmController', 'dashboard']);
$router->get('gpm/rekapitulasi', ['GpmController', 'rekapitulasi']);
$router->get('gpm/dokumen', ['GpmController', 'documents']);
$router->get('gpm/perbaikan', ['GpmController', 'perbaikan']);
$router->get('gpm/draft', ['GpmController', 'draft']);
$router->get('gpm/dokumen/create', ['GpmController', 'createDocument']);
$router->get('gpm/dokumen/edit/{id:\d+}', ['GpmController', 'editDocument']);
$router->post('gpm/dokumen/save', ['GpmController', 'saveDocument']);
$router->post('gpm/request-upload-access', ['GpmController', 'requestUploadAccess']);
$router->post('gpm/dokumen/ajukan/{id:\d+}', ['GpmController', 'ajukanDraft']);
$router->post('gpm/dokumen/delete/{id:\d+}', ['GpmController', 'softDeleteDocument']);
$router->post('gpm/dokumen/restore/{id:\d+}', ['GpmController', 'restoreDocument']);
$router->post('gpm/dokumen/force-delete/{id:\d+}', ['GpmController', 'forceDeleteDocument']);
$router->get('gpm/dokumen/arsip', ['GpmController', 'arsip']);

// GPM Review Submission
$router->post('gpm/review/submit', ['GpmController', 'submitReview']);
$router->post('gpm/review/forward-lpm', ['GpmController', 'forwardLpmRevision']);
$router->post('gpm/dokumen/move-siklus', ['GpmController', 'moveSiklus']);
$router->get('gpm/dokumen/related/{id:\d+}', ['GpmController', 'getRelatedDocuments']);
$router->get('gpm/dokumen/download-related/{id:\d+}', ['GpmController', 'downloadRelatedFiles']);

// GPM Master Standar Mutu (Fakultas & Prodi Binaan)
$router->get('gpm/master-standar', ['GpmController', 'masterStandar']);
$router->post('gpm/master-standar/bidang/save', ['GpmController', 'saveBidang']);
$router->post('gpm/master-standar/bidang/delete/{id:\d+}', ['GpmController', 'deleteBidang']);
$router->post('gpm/master-standar/sub-bidang/save', ['GpmController', 'saveSubBidang']);
$router->post('gpm/master-standar/sub-bidang/delete/{id:\d+}', ['GpmController', 'deleteSubBidang']);
$router->post('gpm/master-standar/butir/save', ['GpmController', 'saveButir']);
$router->post('gpm/master-standar/butir/delete/{id:\d+}', ['GpmController', 'deleteButir']);

// GPM Monitoring & Evaluasi Kinerja Dekanat & Prodi Binaan
$router->get('gpm/monitoring-kinerja', ['GpmController', 'monitoringKinerja']);
$router->post('gpm/monitoring-kinerja/save', ['GpmController', 'saveKinerjaEvaluation']);
$router->get('gpm/monitoring-kinerja/cetak/{type}/{id:\d+}', ['GpmController', 'cetakRaporKinerja']);

$router->get('api/document-review-history/{id:\d+}', ['ApiController', 'reviewHistoryJson']);
$router->get('api/review/related-cycle/{id:\d+}', ['ApiController', 'reviewRelatedCycleJson']);
$router->get('api/check-upload-access', ['ApiController', 'checkUploadAccess']);
$router->post('api/check-upload-access', ['ApiController', 'checkUploadAccess']);

// Profil & Foto GPM (Hanya Profil Akun, Tanpa Dekanat / Kaprodi)
$router->get('gpm/profile', ['ProfileController', 'index']);
$router->post('gpm/profile/update', ['ProfileController', 'update']);

// Redirect rute lama kepala/* ke admin/* (dengan perlindungan RBAC LPM)
$router->get('kepala/dashboard', function() {
    Auth::requireRole(Auth::LPM_ROLES);
    redirect('admin/dashboard');
});
$router->get('kepala/rekapitulasi', function() {
    Auth::requireRole(Auth::LPM_ROLES);
    redirect('admin/monitoring-berkas');
});
$router->get('kepala/audit', function() {
    Auth::requireRole(Auth::LPM_ROLES);
    redirect('admin/monitoring-dokumen');
});

// Dispatch Request
$router->dispatch();
