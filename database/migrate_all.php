<?php
/**
 * Skrip Migrasi Terpadu (Idempoten & Aman untuk Kolaborator)
 * Menjalankan pembaruan skema database terbaru secara aman tanpa menghapus data dokumen.
 *
 * Cara menjalankan setelah git pull:
 *   php database/migrate_all.php
 */

echo "========================================================\n";
echo "  SINKRONISASI DATABASE SPMI PPEPP (IDEMPOTEN)\n";
echo "========================================================\n\n";

$steps = [
    'Update ENUM ppepp_documents.jenis_upload (file/link/kombinasi)' => __DIR__ . '/migration_multi_upload_kombinasi.php',
    'Pastikan tabel gpm_evaluations tersedia'                         => __DIR__ . '/migration_gpm_evaluations.php',
    'Terapkan 11 indeks performa query'                               => __DIR__ . '/apply_performance_indexes.php',
    'Sinkronisasi 6 role resmi LPM pada users'                        => __DIR__ . '/migration_lpm_roles.php',
    'Tabel hak akses menu LPM & akun Admin (tu.lpm@unika.ac.id)'     => __DIR__ . '/migration_lpm_menu_permissions.php',
    'Penambahan kolom icon dan warna pada tabel fakultas'             => __DIR__ . '/migration_fakultas_icon_warna.php',
    'Penambahan kolom scope pada bidang_standar & sub_bidang_standar' => __DIR__ . '/migrate_scoped_bidang_standar.php',
    'Pembuatan tabel evaluasi kinerja unit'                           => __DIR__ . '/migrate_unit_kinerja.php',
    'Pembuatan tabel penugasan multi-peran (user_assignments)'        => __DIR__ . '/migrate_user_assignments.php',
    'Penambahan kolom nama_lengkap_gelar pada user_assignments'       => __DIR__ . '/migrate_assignment_nama_gelar.php',
    'Sinkronisasi branding footer SISTA 2 di landing_settings'        => __DIR__ . '/migrate_footer_sista2.php',
    'Perbaikan ekstensi berkas non-PDF & pemulihan link GDrive'       => __DIR__ . '/migrate_fix_files_and_links.php',
    'Sinkronisasi 53 pengguna resmi (LPM, GPM, Auditee Dekan/Kaprodi)' => __DIR__ . '/sync_official_users.php',
    'Pembersihan akun dummy lama & transfer dokumen ke akun resmi'     => __DIR__ . '/cleanup_old_dummy_users.php',
    'Pengesahan dokumen lampau & penyiapan antrean reviu 2026/2027'    => __DIR__ . '/approve_historical_documents.php',
    'Migrasi skema standar mutu dual-versi (<2026/2027 vs >=2026/2027)' => __DIR__ . '/migrate_standar_2026.php',
    'Impor 4 standar utama, 27 kelompok, dan 308 butir SK Rektor 2025'  => __DIR__ . '/import_standar_2026.php',
];

$phpBin = PHP_BINARY ?: 'php';
$failed = false;

foreach ($steps as $label => $scriptPath) {
    echo "--> {$label}\n";
    if (!file_exists($scriptPath)) {
        fwrite(STDERR, "    [ERR] File tidak ditemukan: {$scriptPath}\n");
        $failed = true;
        continue;
    }
    $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($scriptPath);
    passthru($cmd, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, "    [ERR] Langkah gagal dengan kode keluar {$exitCode}\n");
        $failed = true;
    }
    echo "\n";
}

if ($failed) {
    fwrite(STDERR, "Sinkronisasi selesai dengan peringatan/error. Periksa log di atas.\n");
    exit(1);
}

echo "[DONE] Seluruh pembaruan skema database berhasil disinkronkan.\n";
exit(0);

