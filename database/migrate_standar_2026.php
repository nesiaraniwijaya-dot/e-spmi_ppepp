<?php
/**
 * Migrasi Skema Database: Standar Mutu Dual-Skema (< 2026/2027 vs >= 2026/2027)
 * Menambahkan:
 *  - versi_skema ('legacy' | '2026') pada bidang_standar & sub_bidang_standar
 *  - Tabel standar_butir_items (Nomor Standar, Pernyataan Standar, Indikator, Pasal, Strategi, Penanggung Jawab)
 *  - Kolom butir_ids & tabel pivot ppepp_document_butir serta ppepp_document_file_butir
 */

require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "=== MEMULAI MIGRASI SKEMA STANDAR MUTU 2026/2027 ===\n\n";

    // 1. Tambah kolom versi_skema pada bidang_standar
    $colsBidang = $db->query("SHOW COLUMNS FROM bidang_standar")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('versi_skema', $colsBidang, true)) {
        $db->exec("ALTER TABLE `bidang_standar` ADD COLUMN `versi_skema` ENUM('legacy', '2026') NOT NULL DEFAULT 'legacy' AFTER `is_active`, ADD INDEX `idx_bidang_versi` (`versi_skema`)");
        echo "[OK] Kolom 'versi_skema' berhasil ditambahkan ke bidang_standar.\n";
    } else {
        echo "[SKIP] Kolom 'versi_skema' sudah ada di bidang_standar.\n";
    }

    // 2. Tambah kolom versi_skema pada sub_bidang_standar
    $colsSub = $db->query("SHOW COLUMNS FROM sub_bidang_standar")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('versi_skema', $colsSub, true)) {
        $db->exec("ALTER TABLE `sub_bidang_standar` ADD COLUMN `versi_skema` ENUM('legacy', '2026') NOT NULL DEFAULT 'legacy' AFTER `is_active`, ADD INDEX `idx_sub_versi` (`versi_skema`)");
        echo "[OK] Kolom 'versi_skema' berhasil ditambahkan ke sub_bidang_standar.\n";
    } else {
        echo "[SKIP] Kolom 'versi_skema' sudah ada di sub_bidang_standar.\n";
    }

    // 3. Buat tabel standar_butir_items
    $db->exec("
        CREATE TABLE IF NOT EXISTS `standar_butir_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `bidang_id` INT NOT NULL,
            `sub_bidang_id` INT NOT NULL,
            `nama_topik` VARCHAR(255) NULL,
            `nomor_standar` VARCHAR(50) NOT NULL,
            `pernyataan_standar` TEXT NOT NULL,
            `indikator` TEXT NULL,
            `referensi_pasal` VARCHAR(255) NULL,
            `strategi_pemenuhan` TEXT NULL,
            `penanggung_jawab` VARCHAR(255) NULL,
            `scope` ENUM('universitas', 'fakultas', 'prodi') NOT NULL DEFAULT 'universitas',
            `fakultas_id` INT NULL,
            `prodi_id` INT NULL,
            `created_by_role` VARCHAR(50) NOT NULL DEFAULT 'lpm',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_butir_bidang` (`bidang_id`),
            KEY `idx_butir_sub` (`sub_bidang_id`),
            KEY `idx_butir_scope` (`scope`, `fakultas_id`, `prodi_id`),
            KEY `idx_butir_active_sort` (`is_active`, `sort_order`),
            CONSTRAINT `fk_butir_bidang` FOREIGN KEY (`bidang_id`) REFERENCES `bidang_standar`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_butir_sub` FOREIGN KEY (`sub_bidang_id`) REFERENCES `sub_bidang_standar`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Tabel 'standar_butir_items' siap.\n";

    // 4. Tambah kolom butir_ids pada ppepp_documents & ppepp_document_files
    $colsDocs = $db->query("SHOW COLUMNS FROM ppepp_documents")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('butir_ids', $colsDocs, true)) {
        $db->exec("ALTER TABLE `ppepp_documents` ADD COLUMN `butir_ids` TEXT NULL AFTER `sub_bidang_id`");
        echo "[OK] Kolom 'butir_ids' berhasil ditambahkan ke ppepp_documents.\n";
    } else {
        echo "[SKIP] Kolom 'butir_ids' sudah ada di ppepp_documents.\n";
    }

    $colsFiles = $db->query("SHOW COLUMNS FROM ppepp_document_files")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('butir_ids', $colsFiles, true)) {
        $db->exec("ALTER TABLE `ppepp_document_files` ADD COLUMN `butir_ids` TEXT NULL AFTER `sub_bidang_ids`");
        echo "[OK] Kolom 'butir_ids' berhasil ditambahkan ke ppepp_document_files.\n";
    } else {
        echo "[SKIP] Kolom 'butir_ids' sudah ada di ppepp_document_files.\n";
    }

    // 5. Tabel pivot ppepp_document_butir
    $db->exec("
        CREATE TABLE IF NOT EXISTS `ppepp_document_butir` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `document_id` INT NOT NULL,
            `butir_id` INT NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_doc_butir` (`document_id`, `butir_id`),
            KEY `idx_db_doc` (`document_id`),
            KEY `idx_db_butir` (`butir_id`),
            CONSTRAINT `fk_db_doc` FOREIGN KEY (`document_id`) REFERENCES `ppepp_documents`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_db_butir` FOREIGN KEY (`butir_id`) REFERENCES `standar_butir_items`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Tabel pivot 'ppepp_document_butir' siap.\n";

    // 6. Tabel pivot ppepp_document_file_butir
    $db->exec("
        CREATE TABLE IF NOT EXISTS `ppepp_document_file_butir` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `document_file_id` INT NOT NULL,
            `butir_id` INT NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_file_butir` (`document_file_id`, `butir_id`),
            KEY `idx_dfb_file` (`document_file_id`),
            KEY `idx_dfb_butir` (`butir_id`),
            CONSTRAINT `fk_dfb_file` FOREIGN KEY (`document_file_id`) REFERENCES `ppepp_document_files`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_dfb_butir` FOREIGN KEY (`butir_id`) REFERENCES `standar_butir_items`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "[OK] Tabel pivot 'ppepp_document_file_butir' siap.\n";

    echo "\n=== MIGRASI SKEMA STANDAR 2026/2027 SELESAI ===\n";
} catch (\Throwable $e) {
    fwrite(STDERR, "[ERROR] Migrasi skema standar 2026 gagal: " . $e->getMessage() . "\n");
    exit(1);
}
