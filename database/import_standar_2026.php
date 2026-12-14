<?php
/**
 * Importer & Seeder Idempoten Standar Mutu Skema 2026/2027+
 * Mengimpor 4 Standar Utama (Pendidikan, Penelitian, Pengabdian kepada Masyarakat, Standar Tambahan),
 * 27 Kelompok Standar, dan 308 Butir Pernyataan Standar dari database/seed_standar_2026.json
 * (hasil ekstraksi resmi dokumen SK Rektor 3a, 3b, 3c, 3d).
 */

require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    $jsonFile = __DIR__ . '/seed_standar_2026.json';
    if (!file_exists($jsonFile)) {
        throw new \RuntimeException("File seed tidak ditemukan: {$jsonFile}");
    }

    $data = json_decode(file_get_contents($jsonFile), true);
    if (!is_array($data)) {
        throw new \RuntimeException("Format seed_standar_2026.json tidak valid.");
    }

    echo "=== MEMULAI IMPOR STANDAR MUTU SKEMA 2026/2027 ===\n\n";

    $db->beginTransaction();

    $stmtFindBidang = $db->prepare("
        SELECT id FROM bidang_standar
        WHERE kode_bidang = ? AND versi_skema = '2026' AND scope = 'universitas'
        LIMIT 1
    ");
    $stmtInsBidang = $db->prepare("
        INSERT INTO bidang_standar (kode_bidang, nama_bidang, deskripsi, scope, fakultas_id, prodi_id, created_by_role, is_active, versi_skema)
        VALUES (?, ?, ?, 'universitas', NULL, NULL, 'lpm', 1, '2026')
    ");
    $stmtUpdBidang = $db->prepare("
        UPDATE bidang_standar SET nama_bidang = ?, deskripsi = ?, is_active = 1 WHERE id = ?
    ");

    $stmtFindSub = $db->prepare("
        SELECT id FROM sub_bidang_standar
        WHERE bidang_id = ? AND kode_sub_bidang = ? AND versi_skema = '2026' AND scope = 'universitas'
        LIMIT 1
    ");
    $stmtInsSub = $db->prepare("
        INSERT INTO sub_bidang_standar (bidang_id, kode_sub_bidang, nama_sub_bidang, deskripsi, scope, fakultas_id, prodi_id, created_by_role, is_active, versi_skema)
        VALUES (?, ?, ?, ?, 'universitas', NULL, NULL, 'lpm', 1, '2026')
    ");
    $stmtUpdSub = $db->prepare("
        UPDATE sub_bidang_standar SET nama_sub_bidang = ?, is_active = 1 WHERE id = ?
    ");

    $stmtFindButir = $db->prepare("
        SELECT id FROM standar_butir_items
        WHERE sub_bidang_id = ? AND COALESCE(nama_topik, '') = ? AND nomor_standar = ? AND scope = 'universitas'
        LIMIT 1
    ");
    $stmtInsButir = $db->prepare("
        INSERT INTO standar_butir_items
            (bidang_id, sub_bidang_id, nama_topik, nomor_standar, pernyataan_standar, indikator, referensi_pasal, strategi_pemenuhan, penanggung_jawab, scope, fakultas_id, prodi_id, created_by_role, sort_order, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'universitas', NULL, NULL, 'lpm', ?, 1)
    ");
    $stmtUpdButir = $db->prepare("
        UPDATE standar_butir_items
        SET bidang_id = ?, pernyataan_standar = ?, indikator = ?, referensi_pasal = ?, strategi_pemenuhan = ?, penanggung_jawab = ?, sort_order = ?, is_active = 1
        WHERE id = ?
    ");

    $countRoots = 0;
    $countGroups = 0;
    $countInserted = 0;
    $countUpdated = 0;

    foreach ($data as $root) {
        $kodeBidang = trim($root['kode_bidang']);
        $namaBidang = trim($root['nama_bidang']);
        $deskripsiBidang = trim($root['deskripsi'] ?? '');

        $stmtFindBidang->execute([$kodeBidang]);
        $bidangId = $stmtFindBidang->fetchColumn();
        if ($bidangId) {
            $stmtUpdBidang->execute([$namaBidang, $deskripsiBidang, $bidangId]);
        } else {
            $stmtInsBidang->execute([$kodeBidang, $namaBidang, $deskripsiBidang]);
            $bidangId = (int)$db->lastInsertId();
        }
        $countRoots++;

        foreach ($root['groups'] ?? [] as $grp) {
            $kodeSub = trim($grp['kode_sub_bidang']);
            $namaSub = trim($grp['nama_sub_bidang']);
            $deskSub = "Kelompok {$namaSub} pada {$namaBidang} (Skema 2026/2027+)";

            $stmtFindSub->execute([$bidangId, $kodeSub]);
            $subId = $stmtFindSub->fetchColumn();
            if ($subId) {
                $stmtUpdSub->execute([$namaSub, $subId]);
            } else {
                $stmtInsSub->execute([$bidangId, $kodeSub, $namaSub, $deskSub]);
                $subId = (int)$db->lastInsertId();
            }
            $countGroups++;

            foreach ($grp['items'] ?? [] as $item) {
                $namaTopik = trim($item['nama_topik'] ?? '');
                $nomor = trim($item['nomor_standar'] ?? '');
                $pernyataan = trim($item['pernyataan_standar'] ?? '');
                $indikator = trim($item['indikator'] ?? '');
                $pasal = trim($item['referensi_pasal'] ?? '');
                $strategi = trim($item['strategi_pemenuhan'] ?? '');
                $pj = trim($item['penanggung_jawab'] ?? '');
                $sortOrder = (int)($item['sort_order'] ?? 0);

                $stmtFindButir->execute([$subId, $namaTopik, $nomor]);
                $butirId = $stmtFindButir->fetchColumn();
                if ($butirId) {
                    $stmtUpdButir->execute([$bidangId, $pernyataan, $indikator, $pasal, $strategi, $pj, $sortOrder, $butirId]);
                    $countUpdated++;
                } else {
                    $stmtInsButir->execute([$bidangId, $subId, $namaTopik, $nomor, $pernyataan, $indikator, $pasal, $strategi, $pj, $sortOrder]);
                    $countInserted++;
                }
            }
        }
        echo "  [OK] {$namaBidang} disinkronkan.\n";
    }

    $db->commit();
    echo "\n=== IMPOR SELESAI: {$countRoots} Standar Utama, {$countGroups} Kelompok, {$countInserted} baru, {$countUpdated} diperbarui ===\n";
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "[ERROR] Impor standar 2026 gagal: " . $e->getMessage() . "\n");
    exit(1);
}
