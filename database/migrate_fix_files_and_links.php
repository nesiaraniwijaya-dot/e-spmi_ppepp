<?php
/**
 * Migrasi Idempoten: Perbaikan Ekstensi Berkas Salah Label (Non-PDF yang dilabeli .pdf),
 * Pelepasan Pembungkus HTML "Lihat surat", Pemulihan Stub "Google Drive - Virus scan warning"
 * ke tautan Google Drive asli, dan Penonaktifan Tautan Dummy Seeder.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function cleanMisnamedFilename(string $name, string $targetExt): string
{
    $clean = trim($name);
    // Hapus akhiran tipe viewer Google Drive / ekstensi ganda yang tertempel di akhir
    $patterns = [
        '/\s+(?:Compressed archive|WinRAR archive|OpenOffice Writer|Microsoft PowerPoint|Microsoft Word|Microsoft Excel|Microsoft|Unknown|Text|SQL|Video|Document|Spreadsheet|Presentation)\.pdf$/i',
        '/\s+Microsoft\.(?:docx|xlsx|pptx)$/i',
        '/\.pdf$/i',
        '/\.(?:docx|xlsx|pptx)$/i',
    ];
    foreach ($patterns as $pat) {
        if (preg_match($pat, $clean)) {
            $clean = preg_replace($pat, '', $clean);
            break;
        }
    }
    $clean = trim($clean);
    if (!preg_match('/\.' . preg_quote($targetExt, '/') . '$/i', $clean)) {
        $clean .= '.' . $targetExt;
    }
    return $clean;
}

function cleanRecoveredDriveLabel(string $name): string
{
    $clean = trim($name);
    $clean = preg_replace('/\s+(?:Compressed archive|WinRAR archive|OpenOffice Writer|Microsoft PowerPoint|Microsoft|Unknown|Video)\.pdf$/i', '', $clean);
    $clean = preg_replace('/\.pdf$/i', '', $clean);
    return trim($clean) ?: 'Tautan Google Drive';
}

function buildUniqueTargetPath(string $dirAbs, string $dirRel, string $desiredName, int $fileId): array
{
    $desiredName = str_replace(['/', '\\', "\0"], '_', $desiredName);
    $candidateAbs = rtrim($dirAbs, '/\\') . DIRECTORY_SEPARATOR . $desiredName;
    $candidateRel = ltrim(str_replace('\\', '/', rtrim($dirRel, '/') . '/' . $desiredName), '/');

    if (!file_exists($candidateAbs)) {
        return [$candidateAbs, $candidateRel, $desiredName];
    }

    $ext = pathinfo($desiredName, PATHINFO_EXTENSION);
    $base = pathinfo($desiredName, PATHINFO_FILENAME);
    $altName = $base . '_' . $fileId . ($ext ? '.' . $ext : '');
    return [
        rtrim($dirAbs, '/\\') . DIRECTORY_SEPARATOR . $altName,
        ltrim(str_replace('\\', '/', rtrim($dirRel, '/') . '/' . $altName), '/'),
        $altName
    ];
}

function detectPkOfficeExtension(string $fullPath, string $fileName): string
{
    $size = @filesize($fullPath);
    $scanLen = $size ? min($size, 5 * 1024 * 1024) : 5 * 1024 * 1024;
    $fp = @fopen($fullPath, 'rb');
    $buf = $fp ? fread($fp, $scanLen) : '';
    if ($fp) fclose($fp);

    if ($buf !== '') {
        if (strpos($buf, 'ppt/presentation.xml') !== false) return 'pptx';
        if (strpos($buf, 'word/document.xml') !== false) return 'docx';
        if (strpos($buf, 'xl/workbook.xml') !== false) return 'xlsx';
        if (strpos($buf, 'application/vnd.oasis.opendocument.text') !== false) return 'odt';
        if (strpos($buf, 'application/vnd.oasis.opendocument.spreadsheet') !== false) return 'ods';
        if (strpos($buf, 'application/vnd.oasis.opendocument.presentation') !== false) return 'odp';
    }

    // Fallback berbasis pola nama asli sebelum akhiran Google Viewer
    if (preg_match('/\.(pptx|docx|xlsx|odt|ods|odp|zip)(?:\s+[A-Za-z ]+)?\.pdf$/i', $fileName, $m)) {
        return strtolower($m[1]);
    }
    return 'zip';
}

try {
    $pdo = Database::getInstance()->getConnection();

    $backupDir = __DIR__ . '/backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0775, true);
    }
    $backupData = [
        'generated_at' => date('Y-m-d H:i:s'),
        'recovered_virus_stubs' => [],
        'unwrapped_lihat_surat' => [],
        'renamed_non_pdf' => [],
        'renamed_ole_office' => [],
        'soft_deleted_dummy_docs' => [],
        'removed_office_lock_files' => [],
    ];

    $stats = [
        'recovered_virus_stubs' => 0,
        'unwrapped_lihat_surat' => 0,
        'renamed_non_pdf' => 0,
        'renamed_ole_office' => 0,
        'soft_deleted_dummy_docs' => 0,
        'removed_office_lock_files' => 0,
        'skipped' => 0,
    ];

    $stmtUpdateFile = $pdo->prepare("
        UPDATE `ppepp_document_files`
        SET `file_name` = ?, `file_path` = ?, `file_extension` = ?, `file_size` = ?
        WHERE `id` = ?
    ");
    $stmtDeleteFile = $pdo->prepare("DELETE FROM `ppepp_document_files` WHERE `id` = ?");
    $stmtCountDocFiles = $pdo->prepare("SELECT COUNT(*) FROM `ppepp_document_files` WHERE `document_id` = ?");
    $stmtGetDoc = $pdo->prepare("SELECT * FROM `ppepp_documents` WHERE `id` = ?");
    $stmtUpdateDocAfterRecovery = $pdo->prepare("
        UPDATE `ppepp_documents`
        SET `external_link` = ?, `jenis_upload` = ?, `file_path` = ?
        WHERE `id` = ?
    ");
    $stmtUpdateDocPath = $pdo->prepare("UPDATE `ppepp_documents` SET `file_path` = ?, `file_size` = ? WHERE `id` = ? AND `file_path` = ?");
    $stmtUpdateFileSizeOnly = $pdo->prepare("UPDATE `ppepp_document_files` SET `file_size` = ? WHERE `id` = ?");

    $allFiles = $pdo->query("SELECT * FROM `ppepp_document_files` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allFiles as $row) {
        $relPath = ltrim(str_replace('\\', '/', $row['file_path']), '/');
        $fullPath = ROOT_PATH . '/' . $relPath;
        $docId = (int)$row['document_id'];
        $fileId = (int)$row['id'];
        $curExt = strtolower(trim($row['file_extension'] ?? ''));

        // Penanganan khusus berkas Video Presentasi yang kehilangan sufiks " Video.pdf" di disk
        if (!is_file($fullPath) && preg_match('/^(.+?)\s+Video\.pdf$/i', $relPath, $vm)) {
            $altRel = $vm[1];
            $altFull = ROOT_PATH . '/' . $altRel;
            if (is_file($altFull)) {
                $relPath = $altRel;
                $fullPath = $altFull;
            }
        }

        if (!is_file($fullPath)) {
            continue;
        }

        $fp = @fopen($fullPath, 'rb');
        if (!$fp) continue;
        $head = fread($fp, 4096);
        fclose($fp);

        // 1. Pemulihan stub "Google Drive - Virus scan warning" menjadi tautan Google Drive
        if ((stripos($head, '<html') !== false || stripos($head, '<!doctype html') !== false) && stripos($head, 'Virus scan warning') !== false) {
            $html = @file_get_contents($fullPath);
            $driveId = '';
            if (preg_match('/href="[^"]*open\?id=([a-zA-Z0-9_-]+)/i', $html, $dm)) {
                $driveId = $dm[1];
            } elseif (preg_match('/action="[^"]*download[^"]*[?&]id=([a-zA-Z0-9_-]+)/i', $html, $dm)) {
                $driveId = $dm[1];
            }

            if ($driveId !== '') {
                $stmtGetDoc->execute([$docId]);
                $docRow = $stmtGetDoc->fetch(PDO::FETCH_ASSOC);
                if ($docRow) {
                    $gdriveUrl = "https://drive.google.com/file/d/{$driveId}/view";
                    $cleanLabel = cleanRecoveredDriveLabel($row['file_name'] ?? '');
                    $existingLinks = parse_external_links($docRow['external_link'] ?? '');
                    $alreadyHas = false;
                    foreach ($existingLinks as $exL) {
                        if (strpos($exL['url'] ?? '', $driveId) !== false) {
                            $alreadyHas = true;
                            break;
                        }
                    }
                    if (!$alreadyHas) {
                        $subIds = !empty($row['sub_bidang_ids']) ? (json_decode($row['sub_bidang_ids'], true) ?: []) : [];
                        $existingLinks[] = [
                            'url' => $gdriveUrl,
                            'narasi' => trim($row['narasi'] ?: $cleanLabel),
                            'sub_bidang_ids' => $subIds,
                        ];
                    }

                    $backupData['recovered_virus_stubs'][] = [
                        'file_row' => $row,
                        'recovered_url' => $gdriveUrl,
                        'prev_doc_external_link' => $docRow['external_link'],
                    ];

                    $stmtDeleteFile->execute([$fileId]);
                    $stmtCountDocFiles->execute([$docId]);
                    $remCount = (int)$stmtCountDocFiles->fetchColumn();

                    $newJenis = $remCount > 0 ? 'kombinasi' : 'link';
                    $newDocFilePath = ($docRow['file_path'] === $row['file_path'] || $docRow['file_path'] === $relPath) ? null : $docRow['file_path'];
                    $stmtUpdateDocAfterRecovery->execute([
                        json_encode($existingLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        $newJenis,
                        $newDocFilePath,
                        $docId
                    ]);

                    @unlink($fullPath);
                    $stats['recovered_virus_stubs']++;
                }
            }
            continue;
        }

        // 2. Lepaskan pembungkus HTML "Lihat surat" yang membungkus PDF valid
        if ((stripos($head, '<html') !== false || stripos($head, '<!doctype html') !== false) && stripos($head, 'Lihat surat') !== false) {
            $raw = @file_get_contents($fullPath);
            $pdfPos = $raw !== false ? strpos($raw, '%PDF-') : false;
            if ($pdfPos !== false && $pdfPos > 0 && $pdfPos < 16384) {
                $backupData['unwrapped_lihat_surat'][] = [
                    'file_id' => $fileId,
                    'doc_id' => $docId,
                    'file_path' => $relPath,
                    'trimmed_prefix_bytes' => $pdfPos,
                ];
                $pdfPayload = substr($raw, $pdfPos);
                if (@file_put_contents($fullPath, $pdfPayload) !== false) {
                    $newSizeStr = format_file_size(strlen($pdfPayload));
                    $stmtUpdateFileSizeOnly->execute([$newSizeStr, $fileId]);
                    $stats['unwrapped_lihat_surat']++;
                }
            }
            continue;
        }

        // 3. Perbaiki berkas non-PDF yang salah ber-ekstensi 'pdf'
        if ($curExt === 'pdf' && !str_starts_with($head, '%PDF-') && stripos($head, '<html') === false && stripos($head, '<!doctype html') === false) {
            $trueExt = '';
            if (str_starts_with($head, "PK\x03\x04")) {
                $trueExt = detectPkOfficeExtension($fullPath, $row['file_name'] ?? '');
            } elseif (str_starts_with($head, 'Rar!')) {
                $trueExt = 'rar';
            } elseif (str_starts_with($head, "\xD0\xCF\x11\xE0")) {
                if (preg_match('/\.(ppt|xls|doc)(?:\s+[A-Za-z ]+)?\.pdf$/i', $row['file_name'] ?? '', $om)) {
                    $trueExt = strtolower($om[1]);
                } else {
                    $trueExt = 'doc';
                }
            } elseif (preg_match('/\.(txt|sql|conf|md|csv|json|xml|log)(?:\s+(?:Text|SQL|Unknown))?\.pdf$/i', $row['file_name'] ?? '', $tm)) {
                $trueExt = strtolower($tm[1]);
            }

            if ($trueExt !== '' && $trueExt !== 'pdf') {
                $newDisplayName = cleanMisnamedFilename($row['file_name'] ?? basename($relPath), $trueExt);
                $newDiskBase = cleanMisnamedFilename(basename($relPath), $trueExt);
                $dirRel = dirname($relPath);
                $dirAbs = dirname($fullPath);
                [$targetAbs, $targetRel, $actualDiskName] = buildUniqueTargetPath($dirAbs, $dirRel, $newDiskBase, $fileId);

                if (@rename($fullPath, $targetAbs)) {
                    $newSizeStr = $row['file_size'] ?: format_file_size((int)@filesize($targetAbs));
                    $backupData['renamed_non_pdf'][] = [
                        'file_id' => $fileId,
                        'doc_id' => $docId,
                        'old_name' => $row['file_name'],
                        'new_name' => $newDisplayName,
                        'old_path' => $row['file_path'],
                        'new_path' => $targetRel,
                        'old_ext' => $curExt,
                        'new_ext' => $trueExt,
                    ];
                    $stmtUpdateFile->execute([$newDisplayName, $targetRel, $trueExt, $newSizeStr, $fileId]);
                    $stmtUpdateDocPath->execute([$targetRel, $newSizeStr, $docId, $row['file_path']]);
                    $stats['renamed_non_pdf']++;
                }
            }
            continue;
        }

        // 4. Perbaiki berkas OLE lama (.doc/.xls/.ppt) yang tertempel akhiran " Microsoft.docx"
        if (
            in_array($curExt, ['docx', 'xlsx', 'pptx'], true)
            && str_starts_with($head, "\xD0\xCF\x11\xE0")
            && preg_match('/\.(doc|xls|ppt)(?:\s+Microsoft[^.]*)?\.(?:docx|xlsx|pptx)$/i', $relPath, $om)
        ) {
            $oleExt = strtolower($om[1]);
            $newDisplayName = cleanMisnamedFilename($row['file_name'] ?? basename($relPath), $oleExt);
            $newDiskBase = cleanMisnamedFilename(basename($relPath), $oleExt);
            $dirRel = dirname($relPath);
            $dirAbs = dirname($fullPath);
            [$targetAbs, $targetRel, $actualDiskName] = buildUniqueTargetPath($dirAbs, $dirRel, $newDiskBase, $fileId);

            if (@rename($fullPath, $targetAbs)) {
                $newSizeStr = $row['file_size'] ?: format_file_size((int)@filesize($targetAbs));
                $backupData['renamed_ole_office'][] = [
                    'file_id' => $fileId,
                    'doc_id' => $docId,
                    'old_name' => $row['file_name'],
                    'new_name' => $newDisplayName,
                    'old_path' => $row['file_path'],
                    'new_path' => $targetRel,
                    'old_ext' => $curExt,
                    'new_ext' => $oleExt,
                ];
                $stmtUpdateFile->execute([$newDisplayName, $targetRel, $oleExt, $newSizeStr, $fileId]);
                $stmtUpdateDocPath->execute([$targetRel, $newSizeStr, $docId, $row['file_path']]);
                $stats['renamed_ole_office']++;
            }
        }
    }

    // 5. Nonaktifkan tautan dummy seeder ber-URL fiktif & dummy file hilang #14 (soft-delete)
    $fakePlaceholders = [
        '1A2bC3dE4fGhIjKlMnOpQrStUvWxYz',
        '1A2bC3dE4fGhljKlMnOpQrStUvWxYz',
        '1SampleDriveLinkPBM2024',
        'drive.google.com/drive/folders/riset-ai-scu-2024',
        '1ReportAMI2024SCU',
        '1TracerStudyReport2024',
        '1PTKP-AMI-XIX-TI',
        '1ManualMutuFIK',
    ];

    $activeDocs = $pdo->query("SELECT id, nama_dokumen, external_link, file_path FROM `ppepp_documents` WHERE `deleted_at` IS NULL")->fetchAll(PDO::FETCH_ASSOC);
    $stmtSoftDeleteDoc = $pdo->prepare("UPDATE `ppepp_documents` SET `deleted_at` = NOW() WHERE `id` = ? AND `deleted_at` IS NULL");

    foreach ($activeDocs as $d) {
        $extLink = (string)($d['external_link'] ?? '');
        $fPath = (string)($d['file_path'] ?? '');
        $isFake = false;

        foreach ($fakePlaceholders as $fpStr) {
            if ($extLink !== '' && strpos($extLink, $fpStr) !== false) {
                $isFake = true;
                break;
            }
        }

        if (!$isFake && (int)$d['id'] === 14 && strpos($fPath, 'GPM_2_1790589865_6aba3ba921cc2.doc') !== false) {
            $physPath = ROOT_PATH . '/' . ltrim($fPath, '/');
            if (!is_file($physPath)) {
                $isFake = true;
            }
        }

        if ($isFake) {
            $backupData['soft_deleted_dummy_docs'][] = $d;
            $stmtSoftDeleteDoc->execute([(int)$d['id']]);
            $stats['soft_deleted_dummy_docs']++;
        }
    }

    // 6. Bersihkan file kunci sementara MS Office (~$*) dan LibreOffice (.~lock.*)
    $lockRows = $pdo->query("
        SELECT f.id AS file_id, f.document_id, f.file_name, f.file_path, f.file_size,
               d.nama_dokumen, d.external_link
        FROM `ppepp_document_files` f
        INNER JOIN `ppepp_documents` d ON d.id = f.document_id
        WHERE d.deleted_at IS NULL
          AND (
              f.file_name LIKE '~$%'
              OR f.file_name LIKE '.~lock.%'
              OR f.file_path LIKE '%/~$%'
              OR f.file_path LIKE '%/.~lock.%'
          )
    ")->fetchAll(PDO::FETCH_ASSOC);

    $stmtCountValidFiles = $pdo->prepare("
        SELECT COUNT(*) FROM `ppepp_document_files`
        WHERE `document_id` = ?
          AND `id` <> ?
          AND `file_name` NOT LIKE '~$%'
          AND `file_name` NOT LIKE '.~lock.%'
          AND `file_path` NOT LIKE '%/~$%'
          AND `file_path` NOT LIKE '%/.~lock.%'
    ");
    $stmtDeleteLockFileRow = $pdo->prepare("DELETE FROM `ppepp_document_files` WHERE `id` = ?");

    foreach ($lockRows as $lr) {
        $docId = (int)$lr['document_id'];
        $fileId = (int)$lr['file_id'];
        $extLinkRaw = trim((string)($lr['external_link'] ?? ''));
        $hasValidLink = ($extLinkRaw !== '' && $extLinkRaw !== '[]' && strtolower($extLinkRaw) !== 'null');
        $stmtCountValidFiles->execute([$docId, $fileId]);
        $otherValidCount = (int)$stmtCountValidFiles->fetchColumn();

        if ($otherValidCount === 0 && !$hasValidLink) {
            $stmtSoftDeleteDoc->execute([$docId]);
            $backupData['removed_office_lock_files'][] = array_merge($lr, ['action' => 'soft_deleted_document']);
        } else {
            $stmtDeleteLockFileRow->execute([$fileId]);
            $backupData['removed_office_lock_files'][] = array_merge($lr, ['action' => 'deleted_file_row_only']);
        }
        $stats['removed_office_lock_files']++;
    }

    // Cek dokumen aktif dengan file_path langsung mengarah ke file kunci ~$ tanpa baris lampiran valid
    $legacyLockDocs = $pdo->query("
        SELECT d.id, d.nama_dokumen, d.file_path, d.external_link
        FROM `ppepp_documents` d
        WHERE d.deleted_at IS NULL
          AND (d.file_path LIKE '%/~$%' OR d.file_path LIKE '%/.~lock.%')
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($legacyLockDocs as $ld) {
        $docId = (int)$ld['id'];
        $extLinkRaw = trim((string)($ld['external_link'] ?? ''));
        $hasValidLink = ($extLinkRaw !== '' && $extLinkRaw !== '[]' && strtolower($extLinkRaw) !== 'null');
        $stmtCountValidFiles->execute([$docId, 0]);
        $validFileCount = (int)$stmtCountValidFiles->fetchColumn();
        if ($validFileCount === 0 && !$hasValidLink) {
            $stmtSoftDeleteDoc->execute([$docId]);
            if ($stmtSoftDeleteDoc->rowCount() > 0) {
                $backupData['removed_office_lock_files'][] = array_merge($ld, ['action' => 'soft_deleted_legacy_doc']);
                $stats['removed_office_lock_files']++;
            }
        }
    }

    $totalChanged = array_sum($stats);
    if ($totalChanged > 0) {
        $backupFile = $backupDir . '/fix_files_links_' . date('Ymd_His') . '.json';
        @file_put_contents($backupFile, json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        echo "[BACKUP] Tersimpan di: {$backupFile}\n";
    } else {
        echo "[SKIP] Tidak ada data yang perlu diperbarui (sudah sinkron).\n";
    }

    echo "[OK] Recovered virus stubs to GDrive links : {$stats['recovered_virus_stubs']}\n";
    echo "[OK] Unwrapped 'Lihat surat' PDFs          : {$stats['unwrapped_lihat_surat']}\n";
    echo "[OK] Renamed misnamed non-PDF files        : {$stats['renamed_non_pdf']}\n";
    echo "[OK] Fixed OLE legacy (.doc/.xls/.ppt) ext : {$stats['renamed_ole_office']}\n";
    echo "[OK] Soft-deleted seeder dummy links/docs  : {$stats['soft_deleted_dummy_docs']}\n";
    echo "[OK] Cleaned MS Office lock (~$) files     : {$stats['removed_office_lock_files']}\n";
    echo "[DONE] Migrasi perbaikan file & tautan selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
