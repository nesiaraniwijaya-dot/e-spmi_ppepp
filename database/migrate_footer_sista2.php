<?php
/**
 * Migrasi Idempoten: Perbarui branding footer pada landing_settings ke SISTA 2
 * SPMI PPEPP UNIKA Soegijapranata
 */

require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getInstance()->getConnection();

    $updates = [
        'footer_brand_title' => [
            'value' => 'SISTA 2',
            'group' => 'footer',
        ],
        'footer_brand_sub' => [
            'value' => 'Monitoring dan Implementasi Tahapan PPEPP & Rencana Aksi',
            'group' => 'footer',
        ],
        'footer_desc' => [
            'value' => '',
            'group' => 'footer',
        ],
    ];

    $stmtUpsert = $db->prepare("
        INSERT INTO `landing_settings` (`setting_key`, `setting_value`, `setting_group`, `updated_at`)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            `setting_value` = VALUES(`setting_value`),
            `setting_group` = VALUES(`setting_group`),
            `updated_at` = NOW()
    ");

    foreach ($updates as $key => $item) {
        $stmtUpsert->execute([$key, $item['value'], $item['group']]);
        echo "[OK] landing_settings['{$key}'] => '{$item['value']}'\n";
    }

    // Jika footer_siklus_heading masih bernilai PETRA/MITRA, perbarui ke SISTA 2
    $stmtHeading = $db->prepare("
        UPDATE `landing_settings`
        SET `setting_value` = '5 Siklus PPEPP SISTA 2', `updated_at` = NOW()
        WHERE `setting_key` = 'footer_siklus_heading'
          AND `setting_value` IN ('5 Siklus PPEPP PETRA', '5 Siklus PPEPP MITRA')
    ");
    $stmtHeading->execute();

    echo "[DONE] Migrasi branding footer SISTA 2 selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
