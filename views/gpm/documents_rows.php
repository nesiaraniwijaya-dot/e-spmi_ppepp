<?php
/**
 * views/gpm/documents_rows.php
 * Partial baris dokumen & modal review GPM (paginasi per 50 dokumen).
 */

if (!isset($no)) {
    $no = isset($startNum) && $startNum > 0 ? $startNum : 1;
}

if (!empty($documents)):
    foreach ($documents as $doc): 
        $adaptive = get_doc_adaptive_standards_and_bidang($doc);
?>
<tr class="gpm-doc-row" id="doc-row-<?= $doc['id'] ?>">
                                <td class="ps-3 align-top py-3 text-muted fw-semibold small text-center gpm-row-no"><?= $no++ ?></td>

                                <!-- Unit Sasaran Badge -->
                                <td class="align-top py-3">
                                    <?php if ($doc['level'] === 'fakultas'): ?>
                                        <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" style="background: #EDE9FE; color: #6D28D9; border: 1px solid #DDD6FE; font-size: 0.74rem;">
                                            <i class="fas fa-building-columns"></i> Fakultas
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1 shadow-2xs" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; font-size: 0.74rem;">
                                            <i class="fas fa-graduation-cap"></i> <?= htmlspecialchars($doc['jenjang'] ?? 'S1') ?> <?= htmlspecialchars($doc['nama_prodi'] ?? '') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Dokumen Mutu & Berkas -->
                                <td class="align-top py-3">
                                    <div class="fw-bold text-dark-blue mb-1" style="font-size: 0.9rem; line-height: 1.35;">
                                        <?= htmlspecialchars($doc['nama_dokumen']) ?>
                                    </div>
                                    
                                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted mb-1.5">
                                        <?php if (!empty($doc['nomor_dokumen'])): ?>
                                            <span><i class="fas fa-hashtag text-muted"></i> <?= htmlspecialchars($doc['nomor_dokumen']) ?></span>
                                            <span>&bull;</span>
                                        <?php endif; ?>
                                        <span><i class="far fa-calendar text-muted"></i> TA <?= htmlspecialchars($doc['tahun_akademik'] ?? '-') ?></span>
                                    </div>

                                    <!-- Lampiran Berkas / Links -->
                                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                                        <?php 
                                        $files = $doc['files'] ?? [];
                                        $links = parse_external_links($doc['external_link'] ?? '');
                                        ?>
                                        <?php if (!empty($files)): ?>
                                            <?php if (count($files) === 1): 
                                                $singleF = $files[0];
                                                $singleMeta = get_portal_file_meta($singleF['file_path'] ?? '', $singleF['file_extension'] ?? '', $singleF['file_category'] ?? '');
                                            ?>
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-xs <?= $singleMeta['btn_outline_class'] ?> rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#pdfPreviewModal" 
                                                            data-pdf-url="<?= base_url($singleF['file_path']) ?>" 
                                                            data-file-type="<?= htmlspecialchars($singleMeta['type']) ?>"
                                                            data-file-ext="<?= htmlspecialchars($singleMeta['ext']) ?>"
                                                            data-doc-title="<?= htmlspecialchars($singleF['file_name']) ?>" 
                                                            data-doc-narasi="<?= htmlspecialchars($singleF['narasi'] ?? '') ?>" 
                                                            data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($singleF, $doc, true)) ?>" 
                                                            data-public-limit="0" 
                                                            data-can-download="1"
                                                            data-can-access="1"
                                                            data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                            data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                            style="font-size: 0.72rem;" title="Pratinjau <?= htmlspecialchars($singleMeta['label']) ?>">
                                                        <i class="<?= $singleMeta['icon'] ?> <?= $singleMeta['color_class'] ?>"></i> <?= htmlspecialchars($singleMeta['tag']) ?>
                                                    </button>
                                                    <?php if (!empty($singleF['folder_name'])): ?>
                                                        <span class="badge rounded-pill shadow-2xs" style="background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; font-size: 0.65rem; font-weight: 600;" title="Folder: <?= htmlspecialchars($singleF['folder_name']) ?>">
                                                            <i class="fas fa-folder me-0.5"></i><?= htmlspecialchars($singleF['folder_name']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="dropdown d-inline-block">
                                                    <button class="btn btn-xs btn-outline-danger dropdown-toggle rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs fw-semibold" 
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.72rem;">
                                                        <i class="fas fa-folder-open text-danger"></i> <?= count($files) ?> Berkas
                                                    </button>
                                                    <ul class="dropdown-menu shadow-lg border-0 p-2 rounded-3" style="min-width: 280px; max-width: 380px; font-size: 0.78rem;">
                                                        <li class="dropdown-header text-muted fw-bold px-2 py-1" style="font-size: 0.68rem;">PILIH BERKAS:</li>
                                                        <?php foreach ($files as $fItem): 
                                                            $fMeta = get_portal_file_meta($fItem['file_path'] ?? '', $fItem['file_extension'] ?? '', $fItem['file_category'] ?? '');
                                                        ?>
                                                            <li class="mb-1">
                                                                <button type="button" class="dropdown-item p-2 rounded-2 text-wrap text-start border-bottom border-light"
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#pdfPreviewModal" 
                                                                        data-pdf-url="<?= base_url($fItem['file_path']) ?>" 
                                                                        data-file-type="<?= htmlspecialchars($fMeta['type']) ?>"
                                                                        data-file-ext="<?= htmlspecialchars($fMeta['ext']) ?>"
                                                                        data-doc-title="<?= htmlspecialchars($fItem['file_name']) ?>"
                                                                        data-doc-narasi="<?= htmlspecialchars($fItem['narasi'] ?? '') ?>"
                                                                        data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($fItem, $doc, true)) ?>"
                                                                        data-public-limit="0"
                                                                        data-can-download="1"
                                                                        data-can-access="1"
                                                                        data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                        data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>">
                                                                    <div class="d-flex align-items-center justify-content-between gap-1.5 mb-0.5">
                                                                        <div class="d-flex align-items-center gap-1.5 fw-semibold text-dark text-truncate">
                                                                            <i class="<?= $fMeta['icon'] ?> <?= $fMeta['color_class'] ?> flex-shrink-0"></i>
                                                                            <span class="text-truncate" style="max-width: 170px;"><?= htmlspecialchars($fItem['file_name']) ?></span>
                                                                        </div>
                                                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                                            <?php if (!empty($fItem['folder_name'])): ?>
                                                                                <span class="badge rounded-pill shadow-2xs" style="background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; font-size: 0.62rem; font-weight: 600;">
                                                                                    <i class="fas fa-folder me-0.5"></i><?= htmlspecialchars($fItem['folder_name']) ?>
                                                                                </span>
                                                                            <?php endif; ?>
                                                                            <span class="badge rounded-pill shadow-2xs" style="<?= $fMeta['badge_style'] ?> font-size: 0.62rem; font-weight: 700;"><?= htmlspecialchars($fMeta['tag']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <?= render_item_standar_badges($fItem, $doc, false) ?>
                                                                </button>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if (!empty($links)): ?>
                                            <?php if (count($links) === 1): 
                                                $singleL = $links[0];
                                            ?>
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs fw-semibold" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#pdfPreviewModal" 
                                                            data-is-link="1" 
                                                            data-link-url="<?= htmlspecialchars($singleL['url']) ?>" 
                                                            data-doc-title="<?= htmlspecialchars(!empty($singleL['label']) ? $singleL['label'] : (!empty($singleL['narasi']) ? $singleL['narasi'] : ($doc['nama_dokumen'] ?? 'Dokumen'))) ?>" 
                                                            data-doc-narasi="<?= htmlspecialchars($singleL['narasi'] ?? '') ?>" 
                                                            data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($singleL, $doc, true)) ?>" 
                                                            data-can-access="1" 
                                                            data-can-download="1"
                                                            data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                            data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                            style="font-size: 0.72rem;" title="Pratinjau Link GDrive">
                                                        <i class="fab fa-google-drive"></i> GDrive
                                                    </button>
                                                    <?php if (!empty($singleL['folder_name'])): ?>
                                                        <span class="badge rounded-pill shadow-2xs" style="background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; font-size: 0.65rem; font-weight: 600;" title="Folder: <?= htmlspecialchars($singleL['folder_name']) ?>">
                                                            <i class="fas fa-folder me-0.5"></i><?= htmlspecialchars($singleL['folder_name']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="dropdown d-inline-block">
                                                    <button class="btn btn-xs btn-outline-primary dropdown-toggle rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-2xs fw-semibold" 
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.72rem;">
                                                        <i class="fab fa-google-drive text-primary"></i> <?= count($links) ?> Drive
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 rounded-3" style="min-width: 280px; max-width: 380px; font-size: 0.78rem;">
                                                        <li class="dropdown-header text-muted fw-bold px-2 py-1" style="font-size: 0.68rem;">PILIH TAUTAN DRIVE:</li>
                                                        <?php foreach ($links as $lIdx => $lItem): ?>
                                                            <li class="mb-1">
                                                                <button type="button" class="dropdown-item p-2 rounded-2 text-wrap text-start border-bottom border-light"
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#pdfPreviewModal" 
                                                                        data-is-link="1" 
                                                                        data-link-url="<?= htmlspecialchars($lItem['url']) ?>" 
                                                                        data-doc-title="<?= htmlspecialchars(!empty($lItem['label']) ? $lItem['label'] : (!empty($lItem['narasi']) ? $lItem['narasi'] : ('Tautan GDrive #' . ($lIdx + 1)))) ?>" 
                                                                        data-doc-narasi="<?= htmlspecialchars($lItem['narasi'] ?? '') ?>" 
                                                                        data-doc-standar="<?= htmlspecialchars(render_item_standar_badges($lItem, $doc, true)) ?>"  
                                                                        data-can-access="1" 
                                                                        data-can-download="1"
                                                                        data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                        data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>">
                                                                    <div class="d-flex align-items-center justify-content-between gap-1.5 mb-0.5">
                                                                        <div class="d-flex align-items-center gap-1.5 fw-semibold text-primary text-truncate">
                                                                            <i class="fab fa-google-drive flex-shrink-0"></i>
                                                                            <span class="text-truncate" style="max-width: 180px;"><?= htmlspecialchars(!empty($lItem['label']) ? $lItem['label'] : (!empty($lItem['narasi']) ? $lItem['narasi'] : ('Tautan GDrive #' . ($lIdx + 1)))) ?></span>
                                                                        </div>
                                                                        <?php if (!empty($lItem['folder_name'])): ?>
                                                                            <span class="badge rounded-pill shadow-2xs flex-shrink-0" style="background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; font-size: 0.65rem; font-weight: 600;">
                                                                                <i class="fas fa-folder me-0.5"></i><?= htmlspecialchars($lItem['folder_name']) ?>
                                                                            </span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <?= render_item_standar_badges($lItem, $doc, false) ?>
                                                                </button>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if (empty($files) && empty($links)): ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-0.5" style="font-size: 0.7rem;">
                                                <i class="fas fa-triangle-exclamation me-1"></i> Belum ada lampiran
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($doc['catatan_perbaikan_unit'])): ?>
                                        <div class="mt-2.5 p-2.5 rounded-3 border border-info border-opacity-25 shadow-2xs" style="background: #F0F9FF; font-size: 0.75rem;">
                                            <div class="d-flex align-items-center gap-1.5 fw-bold text-primary mb-1">
                                                <i class="fas fa-rotate-left"></i>
                                                <span>TINDAK LANJUT REVISI UNIT:</span>
                                            </div>
                                            <div class="text-dark" style="line-height: 1.45; white-space: normal; overflow-wrap: anywhere;"><?= render_clean_multiline_text($doc['catatan_perbaikan_unit']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Siklus PPEPP & Keterkaitan -->
                                <td class="align-top py-3" style="width: 185px; min-width: 175px;">
                                    <?php
                                    $curSiklusKey = strtolower(trim($doc['siklus'] ?? ''));
                                    $relCount     = (int)($doc['related_ppepp_count'] ?? 1);
                                    $relStages    = $doc['related_stages'] ?? [$curSiklusKey];
                                    $stageCodeMap = [
                                        'penetapan'    => ['P1', '#2563EB', '#EFF6FF'],
                                        'pelaksanaan'  => ['P2', '#059669', '#ECFDF5'],
                                        'evaluasi'     => ['E',  '#D97706', '#FFFBEB'],
                                        'pengendalian' => ['P3', '#7C3AED', '#F5F3FF'],
                                        'peningkatan'  => ['P4', '#0891B2', '#ECFEFF'],
                                    ];
                                    ?>
                                    <div class="d-flex flex-column align-items-start gap-1.5">
                                        <div><?= siklus_badge($doc['siklus']) ?></div>

                                        <!-- Tombol Pindahkan Tahapan Siklus PPEPP -->
                                        <button type="button"
                                                class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5 d-inline-flex align-items-center gap-1 shadow-2xs"
                                                style="font-size: 0.68rem;"
                                                title="Pindahkan dokumen ke tahapan siklus PPEPP lain"
                                                onclick="openGpmMoveSiklusModal(<?= (int)$doc['id'] ?>, <?= htmlspecialchars(json_encode($doc['nama_dokumen']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($curSiklusKey), ENT_QUOTES, 'UTF-8') ?>)">
                                            <i class="fas fa-right-left text-primary"></i>
                                            <span>Pindah Siklus</span>
                                        </button>

                                        <!-- Tombol Lihat Keterkaitan PPEPP & Download Semua -->
                                        <button type="button"
                                                class="btn btn-xs rounded-pill px-2 py-0.5 d-inline-flex align-items-center gap-1 shadow-2xs border"
                                                style="font-size: 0.68rem; background: <?= $relCount > 1 ? '#EFF6FF' : '#F8FAFC' ?>; color: <?= $relCount > 1 ? '#1D4ED8' : '#475569' ?>; border-color: <?= $relCount > 1 ? '#BFDBFE' : '#CBD5E1' ?> !important;"
                                                title="Lihat dokumen PPEPP yang saling terkait &amp; unduh seluruh berkas"
                                                onclick="openGpmRelatedPpeppModal(<?= (int)$doc['id'] ?>)">
                                            <i class="fas fa-diagram-project"></i>
                                            <span>Terkait PPEPP (<?= $relCount ?>)</span>
                                        </button>

                                        <?php if ($relCount > 1 && !empty($relStages)): ?>
                                            <div class="d-flex flex-wrap gap-1 mt-0.5">
                                                <?php foreach ($relStages as $rSt):
                                                    if (!isset($stageCodeMap[$rSt])) continue;
                                                    [$stCode, $stCol, $stBg] = $stageCodeMap[$rSt];
                                                ?>
                                                    <span class="badge rounded-pill px-1.5 py-0.5 fw-bold"
                                                          style="font-size: 0.6rem; background: <?= $stBg ?>; color: <?= $stCol ?>; border: 1px solid <?= $stCol ?>33;">
                                                        <?= $stCode ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Bidang & Standar -->
                                <td class="align-top py-3">
                                    <?= $adaptive['bidang_html'] ?>
                                    <?php if (!empty($adaptive['standards_html'])): ?>
                                        <div class="mt-1">
                                            <?= $adaptive['standards_html'] ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Status & Tahap Review -->
                                <td class="align-top py-3">
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <div class="cursor-pointer btn-review-history d-inline-block" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>" title="Klik untuk melihat riwayat review lengkap">
                                            <?= render_review_status_badge($doc['status_review']) ?>
                                        </div>
                                        
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5 btn-review-history d-inline-flex align-items-center gap-1 mt-1 shadow-2xs" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>" style="font-size: 0.68rem;">
                                            <i class="fas fa-history text-secondary"></i> Riwayat Review
                                        </button>

                                        <?php if (!empty($doc['gpm_reviewed_at']) || !empty($doc['lpm_reviewed_at']) || (!empty($doc['reviewed_at']) && !in_array($doc['status_review'], ['draft', 'belum_direview', 'menunggu_review_gpm']))): ?>
                                            <div class="text-muted d-flex align-items-center gap-1 mt-0.5" style="font-size: 0.68rem;">
                                                <i class="far fa-clock text-secondary opacity-75"></i>
                                                <span><?= date('d/m/Y H:i', strtotime($doc['gpm_reviewed_at'] ?? $doc['lpm_reviewed_at'] ?? $doc['reviewed_at'])) ?> WIB</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Aksi (Satu Tombol: Review / Tinjau Langsung Menampilkan Berkas & Form di Halaman Akhir) -->
                                <td class="pe-3 align-top text-end py-3">
                                    <?php
                                    $firstFile = !empty($files) ? $files[0] : null;
                                    $firstLink = !empty($links) ? $links[0] : null;

                                    $allFilesData = [];
                                    if (!empty($files)) {
                                        foreach ($files as $fIdx => $f) {
                                            $fMeta = get_portal_file_meta($f['file_path'] ?? '', $f['file_extension'] ?? '', $f['file_category'] ?? '');
                                            $allFilesData[] = [
                                                'type' => 'file',
                                                'file_type' => $fMeta['type'],
                                                'file_ext' => $fMeta['ext'],
                                                'file_tag' => $fMeta['tag'],
                                                'icon' => $fMeta['icon'],
                                                'color_class' => $fMeta['color_class'],
                                                'name' => $f['file_name'] ?? 'Berkas ' . ($fIdx + 1),
                                                'url' => base_url($f['file_path']),
                                                'narasi' => $f['narasi'] ?? '',
                                                'standar' => render_item_standar_badges($f, $doc, true),
                                                'size' => $f['file_size'] ?? ''
                                            ];
                                        }
                                    }
                                    if (!empty($links)) {
                                        foreach ($links as $lIdx => $l) {
                                            $allFilesData[] = [
                                                'type' => 'link',
                                                'file_type' => 'link',
                                                'file_ext' => 'link',
                                                'file_tag' => 'GDrive',
                                                'icon' => 'fab fa-google-drive',
                                                'color_class' => 'text-primary',
                                                'name' => !empty($l['narasi']) ? $l['narasi'] : ('Tautan GDrive ' . ($lIdx + 1)),
                                                'url' => $l['url'],
                                                'narasi' => $l['narasi'] ?? '',
                                                'standar' => render_item_standar_badges($l, $doc, true),
                                                'size' => ''
                                            ];
                                        }
                                    }

                                    $firstFileMeta = $firstFile ? get_portal_file_meta($firstFile['file_path'] ?? '', $firstFile['file_extension'] ?? '', $firstFile['file_category'] ?? '') : null;
                                    $isFirstLink = !$firstFile && $firstLink;
                                    $previewPdfUrl = $firstFile ? base_url($firstFile['file_path']) : '';
                                    $previewFileType = $firstFileMeta ? $firstFileMeta['type'] : '';
                                    $previewFileExt = $firstFileMeta ? $firstFileMeta['ext'] : '';
                                    $previewLinkUrl = $firstLink ? htmlspecialchars($firstLink['url'], ENT_QUOTES) : '';
                                    $previewDocTitle = $firstFile ? $firstFile['file_name'] : ($firstLink ? $doc['nama_dokumen'] : $doc['nama_dokumen']);
                                    $previewNarasi = $firstFile ? ($firstFile['narasi'] ?? '') : ($firstLink ? ($firstLink['narasi'] ?? '') : '');
                                    $previewStandar = render_item_standar_badges($firstFile ?: ($firstLink ?: []), $doc, true);
                                    ?>
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <?php if (in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm'])): ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-primary bg-scu-blue border-0 rounded-pill px-3.5 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-2xs text-white fw-bold" 
                                                    title="Buka Berkas & Review Dokumen Ini" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#pdfPreviewModal"
                                                    data-is-review="1"
                                                    data-review-role="gpm"
                                                    data-doc-id="<?= $doc['id'] ?>"
                                                    data-doc-title="<?= htmlspecialchars($previewDocTitle, ENT_QUOTES) ?>"
                                                    data-pdf-url="<?= $previewPdfUrl ?>"
                                                    data-file-type="<?= htmlspecialchars($previewFileType, ENT_QUOTES) ?>"
                                                    data-file-ext="<?= htmlspecialchars($previewFileExt, ENT_QUOTES) ?>"
                                                    data-is-link="<?= $isFirstLink ? '1' : '0' ?>"
                                                    data-link-url="<?= $previewLinkUrl ?>"
                                                    data-doc-narasi="<?= htmlspecialchars($previewNarasi, ENT_QUOTES) ?>"
                                                    data-doc-standar="<?= htmlspecialchars($previewStandar, ENT_QUOTES) ?>"
                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                    data-all-files="<?= htmlspecialchars(json_encode($allFilesData), ENT_QUOTES) ?>"
                                                    data-review-source="#gpmReviewTemplate_<?= $doc['id'] ?>"
                                                    data-can-download="1"
                                                    data-can-access="1"
                                                    style="font-size: 0.8rem;">
                                                <i class="fas fa-clipboard-check"></i> Review
                                            </button>
                                        <?php elseif ($doc['status_review'] === 'revisi_gpm'): ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-semibold" 
                                                    title="Buka Berkas & Tinjau Arahan Revisi Unit (Sedang Diperbaiki Unit)" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#pdfPreviewModal"
                                                    data-is-review="1"
                                                    data-review-role="gpm"
                                                    data-doc-id="<?= $doc['id'] ?>"
                                                    data-doc-title="<?= htmlspecialchars($previewDocTitle, ENT_QUOTES) ?>"
                                                    data-pdf-url="<?= $previewPdfUrl ?>"
                                                    data-file-type="<?= htmlspecialchars($previewFileType, ENT_QUOTES) ?>"
                                                    data-file-ext="<?= htmlspecialchars($previewFileExt, ENT_QUOTES) ?>"
                                                    data-is-link="<?= $isFirstLink ? '1' : '0' ?>"
                                                    data-link-url="<?= $previewLinkUrl ?>"
                                                    data-doc-narasi="<?= htmlspecialchars($previewNarasi, ENT_QUOTES) ?>"
                                                    data-doc-standar="<?= htmlspecialchars($previewStandar, ENT_QUOTES) ?>"
                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                    data-all-files="<?= htmlspecialchars(json_encode($allFilesData), ENT_QUOTES) ?>"
                                                    data-review-source="#gpmReviewTemplate_<?= $doc['id'] ?>"
                                                    data-can-download="1"
                                                    data-can-access="1"
                                                    style="font-size: 0.78rem;">
                                                <i class="fas fa-clock-rotate-left"></i> Tinjau
                                            </button>
                                        <?php elseif ($doc['status_review'] === 'menunggu_review_lpm'): ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-semibold" 
                                                    title="Buka Berkas & Tinjau Status Antrean LPM" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#pdfPreviewModal"
                                                    data-is-review="1"
                                                    data-review-role="gpm"
                                                    data-doc-id="<?= $doc['id'] ?>"
                                                    data-doc-title="<?= htmlspecialchars($previewDocTitle, ENT_QUOTES) ?>"
                                                    data-pdf-url="<?= $previewPdfUrl ?>"
                                                    data-file-type="<?= htmlspecialchars($previewFileType, ENT_QUOTES) ?>"
                                                    data-file-ext="<?= htmlspecialchars($previewFileExt, ENT_QUOTES) ?>"
                                                    data-is-link="<?= $isFirstLink ? '1' : '0' ?>"
                                                    data-link-url="<?= $previewLinkUrl ?>"
                                                    data-doc-narasi="<?= htmlspecialchars($previewNarasi, ENT_QUOTES) ?>"
                                                    data-doc-standar="<?= htmlspecialchars($previewStandar, ENT_QUOTES) ?>"
                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                    data-all-files="<?= htmlspecialchars(json_encode($allFilesData), ENT_QUOTES) ?>"
                                                    data-review-source="#gpmReviewTemplate_<?= $doc['id'] ?>"
                                                    data-can-download="1"
                                                    data-can-access="1"
                                                    style="font-size: 0.78rem;">
                                                <i class="fas fa-clipboard-list text-primary"></i> Tinjau
                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5 text-muted shadow-2xs fw-semibold" 
                                                    title="Buka Berkas & Detail Review Dokumen" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#pdfPreviewModal"
                                                    data-is-review="1"
                                                    data-review-role="gpm"
                                                    data-doc-id="<?= $doc['id'] ?>"
                                                    data-doc-title="<?= htmlspecialchars($previewDocTitle, ENT_QUOTES) ?>"
                                                    data-pdf-url="<?= $previewPdfUrl ?>"
                                                    data-file-type="<?= htmlspecialchars($previewFileType, ENT_QUOTES) ?>"
                                                    data-file-ext="<?= htmlspecialchars($previewFileExt, ENT_QUOTES) ?>"
                                                    data-is-link="<?= $isFirstLink ? '1' : '0' ?>"
                                                    data-link-url="<?= $previewLinkUrl ?>"
                                                    data-doc-narasi="<?= htmlspecialchars($previewNarasi, ENT_QUOTES) ?>"
                                                    data-doc-standar="<?= htmlspecialchars($previewStandar, ENT_QUOTES) ?>"
                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                    data-all-files="<?= htmlspecialchars(json_encode($allFilesData), ENT_QUOTES) ?>"
                                                    data-review-source="#gpmReviewTemplate_<?= $doc['id'] ?>"
                                                    data-can-download="1"
                                                    data-can-access="1"
                                                    style="font-size: 0.78rem;">
                                                <i class="fas fa-clipboard-list"></i> Tinjau
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr id="gpmEmptyRow">
        <td colspan="7" class="text-center py-5 text-muted">
            <div class="py-4">
                <div class="rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; font-size: 1.8rem;">
                    <i class="fas fa-folder-open text-secondary"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">Tidak Ada Dokumen yang Sesuai</h6>
                <p class="small text-muted mb-0">Coba ubah kata kunci pencarian atau filter yang dipilih.</p>
            </div>
        </td>
    </tr>
<?php endif; ?>

<!-- Modals Container: Terpisah di luar card dan container agar tidak terpengaruh stacking context / z-index card -->
<?php if (!empty($documents)): ?>
    <tr class="d-none"><td colspan="7">
    <?php foreach ($documents as $doc): 
                $files = $doc['files'] ?? [];
                $links = $doc['links'] ?? [];
                if (!empty($doc['external_link']) && empty($links)) {
                    $links = parse_external_links($doc['external_link']);
                }
            ?>
                <!-- Modal Detail Dokumen -->
                <div class="modal fade" id="docModal<?= $doc['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <div class="modal-header border-0 px-4 py-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0A192F 0%, #1E3E62 100%) !important;">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="p-2 rounded-3 bg-white bg-opacity-10 text-info d-flex align-items-center justify-content-center">
                                        <i class="fas fa-file-lines fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="modal-title fw-bold text-white mb-0" style="font-size: 1.05rem; letter-spacing: -0.2px;">Rincian Dokumen Mutu</h6>
                                        <div class="text-white-50 small" style="font-size: 0.72rem;">Detail metadata dan berkas lampiran</div>
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <span class="small text-muted d-block mb-1">Unit Pemilik / Sasaran:</span>
                                        <div>
                                            <?php if ($doc['level'] === 'fakultas'): ?>
                                                <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold" style="background: #EDE9FE; color: #6D28D9; border: 1px solid #DDD6FE;">
                                                    <i class="fas fa-building-columns me-1"></i> Fakultas <?= htmlspecialchars($fakultas['nama_fakultas'] ?? '') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                                    <i class="fas fa-graduation-cap me-1"></i> <?= htmlspecialchars($doc['jenjang'] ?? 'S1') ?> <?= htmlspecialchars($doc['nama_prodi'] ?? '') ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="small text-muted d-block mb-1">Siklus PPEPP & Status:</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <?= siklus_badge($doc['siklus']) ?>
                                            <?= render_review_status_badge($doc['status_review']) ?>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <span class="small text-muted d-block mb-1">Nama Dokumen:</span>
                                        <h5 class="fw-bold text-dark-blue mb-0"><?= htmlspecialchars($doc['nama_dokumen']) ?></h5>
                                        <?php if (!empty($doc['nomor_dokumen'])): ?>
                                            <div class="small text-muted mt-1"><i class="fas fa-hashtag me-1"></i> Nomor: <?= htmlspecialchars($doc['nomor_dokumen']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4">
                                        <span class="small text-muted d-block mb-1">Tahun Akademik:</span>
                                        <div class="fw-semibold text-dark">TA <?= htmlspecialchars($doc['tahun_akademik'] ?? '-') ?></div>
                                    </div>
                                    <div class="col-12">
                                        <span class="small text-muted d-block mb-1.5">Bidang &amp; Standar:</span>
                                        <?= render_modal_standards_detail($adaptive, $doc) ?>
                                    </div>
                                    <?php if (!empty($doc['deskripsi'])): ?>
                                        <div class="col-12">
                                            <div class="p-3 rounded-3 border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                                                <div class="small fw-bold text-secondary d-flex align-items-center gap-1.5 mb-1.5" style="font-size: 0.74rem;">
                                                    <i class="fas fa-align-left text-primary"></i> <span>Deskripsi / Narasi Dokumen:</span>
                                                </div>
                                                <div class="small text-dark" style="line-height: 1.55; white-space: normal; overflow-wrap: anywhere; font-size: 0.84rem;"><?= render_clean_multiline_text($doc['deskripsi']) ?></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Catatan Evaluasi LPM (Khusus Akses GPM) -->
                                <?php 
                                $detailLpmNote = !empty($doc['lpm_catatan']) ? $doc['lpm_catatan'] : (($doc['status_review'] !== 'revisi_gpm' && !empty($doc['catatan_review'])) ? $doc['catatan_review'] : '');
                                if (!empty($detailLpmNote)): ?>
                                    <div class="p-3 rounded-3 mb-3 border <?= in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? 'border-danger' : 'border-primary' ?>" style="background: <?= in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? '#FFF1F2' : '#EFF6FF' ?>; border-left: 4px solid <?= in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? '#DC2626' : '#2563EB' ?> !important;">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                            <span class="small fw-bold text-uppercase <?= in_array($doc['status_review'], ['perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? 'text-danger' : 'text-primary' ?>" style="font-size: 0.74rem;">
                                                <i class="fas fa-lock me-1"></i> Catatan Evaluasi Internal LPM (Akses GPM):
                                            </span>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5" style="font-size: 0.68rem; font-weight: 600;">
                                                <i class="fas fa-award me-0.5"></i> Pusat Penjaminan Mutu LPM
                                            </span>
                                        </div>
                                        <div class="small text-dark mb-2" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($detailLpmNote) ?></div>
                                        <div class="small text-muted d-flex align-items-center gap-2 pt-1 border-top" style="font-size: 0.72rem; border-color: rgba(0,0,0,0.06) !important;">
                                            <span><i class="fas fa-building-columns text-primary me-1"></i>Pusat Penjaminan Mutu LPM</span>
                                            <?php if (!empty($doc['reviewed_at']) || !empty($doc['lpm_reviewed_at'])): ?>
                                                <span>&bull;</span>
                                                <span><i class="far fa-clock text-secondary me-1"></i><?= date('d M Y, H:i', strtotime($doc['lpm_reviewed_at'] ?? $doc['reviewed_at'])) ?> WIB</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Berkas Lampiran Fisik (Hanya tampil jika ada berkas) -->
                                <?php if (!empty($files)): ?>
                                    <div class="p-3.5 p-md-4 rounded-4 bg-light border mb-4">
                                        <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3 border-bottom border-light-subtle">
                                            <span class="small fw-bold text-dark text-uppercase d-flex align-items-center gap-2" style="font-size: 0.78rem; letter-spacing: 0.5px;">
                                                <i class="fas fa-paperclip text-primary"></i> Berkas Lampiran Dokumen (<?= count($files) ?>):
                                            </span>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2.5 py-1 rounded-pill fw-medium" style="font-size: 0.7rem;">Pratinjau &amp; Unduhan</span>
                                        </div>
                                        <div class="d-flex flex-column gap-3">
                                            <?php foreach ($files as $f): 
                                                $subBadgesHtml = render_item_standar_badges($f, $doc, true);
                                                $fMeta = get_portal_file_meta($f['file_path'] ?? '', $f['file_extension'] ?? '', $f['file_category'] ?? '');
                                            ?>
                                        <div class="card border rounded-3 p-3.5 bg-white shadow-2xs">
                                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                                <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0 me-sm-3">
                                                    <div class="p-2.5 rounded-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="<?= $fMeta['badge_style'] ?> width: 44px; height: 44px;">
                                                        <i class="<?= $fMeta['icon'] ?> fa-xl"></i>
                                                    </div>
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="fw-bold text-dark text-break mb-1" style="font-size: 0.92rem; line-height: 1.45; word-break: break-word;">
                                                            <?= htmlspecialchars($f['file_name']) ?>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                            <span class="badge rounded-pill px-2 py-0.5 fw-bold" style="<?= $fMeta['badge_style'] ?> font-size: 0.66rem;"><?= htmlspecialchars($fMeta['tag']) ?></span>
                                                            <?php if (!empty($f['file_size'])): ?>
                                                                <span class="badge bg-light text-muted border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                                    <?= htmlspecialchars($f['file_size']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 flex-shrink-0 align-self-sm-center align-self-end">
                                                            <button type="button" class="btn btn-sm btn-primary bg-scu-blue border-0 rounded-pill px-3.5 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-2xs fw-semibold"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#pdfPreviewModal" 
                                                                    data-pdf-url="<?= base_url($f['file_path']) ?>" 
                                                                    data-file-type="<?= htmlspecialchars($fMeta['type']) ?>"
                                                                    data-file-ext="<?= htmlspecialchars($fMeta['ext']) ?>"
                                                                    data-doc-title="<?= htmlspecialchars($f['file_name']) ?>" 
                                                                    data-doc-narasi="<?= htmlspecialchars($f['narasi'] ?? '') ?>" 
                                                                    data-doc-standar="<?= htmlspecialchars($subBadgesHtml) ?>" 
                                                                    data-public-limit="0" 
                                                                    data-can-download="1"
                                                                    data-can-access="1"
                                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                                    style="font-size: 0.78rem;">
                                                                <i class="fas fa-eye"></i> Pratinjau
                                                            </button>
                                                            <a href="<?= base_url($f['file_path']) ?>" target="_blank" download class="btn btn-sm btn-outline-secondary rounded-pill px-3.5 py-1.5 d-inline-flex align-items-center gap-1.5 fw-semibold" style="font-size: 0.78rem;">
                                                                <i class="fas fa-download"></i> Unduh
                                                            </a>
                                                        </div>
                                                    </div>

                                                    <?php if (!empty($subBadgesHtml)): ?>
                                                        <div class="mt-2.5 pt-1 d-flex flex-wrap align-items-center gap-1.5">
                                                            <?= $subBadgesHtml ?>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($f['narasi'])): ?>
                                                        <div class="mt-2.5 p-2.5 px-3 rounded-3 bg-light-subtle border border-light-subtle text-secondary small d-flex align-items-start gap-2" style="font-size: 0.8rem; line-height: 1.5;">
                                                            <i class="fas fa-comment-dots text-primary mt-0.5 opacity-75 flex-shrink-0"></i>
                                                            <span class="text-break"><?= htmlspecialchars($f['narasi']) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Tautan Google Drive Eksternal (Hanya tampil jika ada tautan) -->
                                <?php if (!empty($links)): ?>
                                    <div class="p-3.5 p-md-4 rounded-4 bg-light border mb-4">
                                        <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3 border-bottom border-light-subtle">
                                            <span class="small fw-bold text-dark text-uppercase d-flex align-items-center gap-2" style="font-size: 0.78rem; letter-spacing: 0.5px;">
                                                <i class="fab fa-google-drive text-success"></i> Tautan Google Drive Eksternal (<?= count($links) ?>):
                                            </span>
                                            <span class="badge bg-success bg-opacity-10 text-success border px-2.5 py-1 rounded-pill fw-medium" style="font-size: 0.7rem;">Cloud Storage</span>
                                        </div>
                                        <div class="d-flex flex-column gap-3">
                                            <?php foreach ($links as $lIdx => $l): 
                                                $subBadgesHtml = render_item_standar_badges($l, $doc, true);
                                            ?>
                                                <div class="card border rounded-3 p-3.5 bg-white shadow-2xs">
                                                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                                        <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0 me-sm-3">
                                                            <div class="p-2.5 rounded-3 bg-success bg-opacity-10 text-success flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                                                <i class="fab fa-google-drive fa-xl"></i>
                                                            </div>
                                                            <div class="flex-grow-1 min-w-0">
                                                                <div class="fw-bold text-dark text-break mb-1" style="font-size: 0.92rem; line-height: 1.45;">
                                                                    <?= htmlspecialchars($l['narasi'] ?: ('Tautan Google Drive #' . ($lIdx + 1))) ?>
                                                                </div>
                                                                <div class="text-muted text-break small" style="font-size: 0.76rem;">
                                                                    <i class="fas fa-link text-secondary me-1 opacity-75"></i><?= htmlspecialchars($l['url']) ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2 flex-shrink-0 align-self-sm-center align-self-end">
                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3.5 py-1.5 d-inline-flex align-items-center gap-1.5 fw-semibold"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#pdfPreviewModal" 
                                                                    data-is-link="1" 
                                                                    data-link-url="<?= htmlspecialchars($l['url']) ?>" 
                                                                    data-doc-title="<?= htmlspecialchars($l['narasi'] ?: $doc['nama_dokumen']) ?>" 
                                                                    data-doc-narasi="<?= htmlspecialchars($l['narasi'] ?? '') ?>" 
                                                                    data-doc-standar="<?= htmlspecialchars($subBadgesHtml) ?>" 
                                                                    data-can-access="1" 
                                                                    data-can-download="1"
                                                                    data-doc-siklus="<?= htmlspecialchars($doc['siklus'] ?? '') ?>"
                                                                    data-doc-ta="<?= htmlspecialchars($doc['tahun_akademik'] ?? '') ?>"
                                                                    style="font-size: 0.78rem;">
                                                                <i class="fas fa-eye"></i> Pratinjau
                                                            </button>
                                                            <a href="<?= htmlspecialchars($l['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3.5 py-1.5 d-inline-flex align-items-center gap-1.5 fw-semibold" style="font-size: 0.78rem;">
                                                                <i class="fas fa-arrow-up-right-from-square"></i> Buka Link
                                                            </a>
                                                        </div>
                                                    </div>

                                                    <?php if (!empty($subBadgesHtml)): ?>
                                                        <div class="mt-2.5 pt-1 d-flex flex-wrap align-items-center gap-1.5">
                                                            <?= $subBadgesHtml ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Jika tidak ada berkas maupun tautan sama sekali -->
                                <?php if (empty($files) && empty($links)): ?>
                                    <div class="p-3 rounded-3 bg-light border text-center text-muted small mb-3">
                                        <i class="fas fa-circle-info text-secondary me-1"></i> Belum ada berkas fisik maupun tautan yang dilampirkan pada dokumen ini.
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="modal-footer border-top pt-3">
                                <button type="button" class="btn btn-light rounded-pill px-3.5 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                                <button type="button" class="btn btn-primary bg-scu-blue border-0 rounded-pill px-4 btn-sm fw-semibold shadow-xs" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#gpmReviewModal<?= $doc['id'] ?>">
                                    <i class="fas fa-clipboard-check me-1.5"></i> <?= in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? 'Review Dokumen' : 'Tinjau Review' ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Template Review Terpadu GPM (Disematkan di halaman akhir PDF Preview) -->
                <div id="gpmReviewTemplate_<?= $doc['id'] ?>" class="d-none">
                    <div class="card border-0 rounded-4 p-3.5 p-md-4 bg-white shadow-sm" style="max-width: 920px; margin: 0 auto;">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="p-2.5 rounded-3 bg-scu-blue text-white d-flex align-items-center justify-content-center shadow-2xs">
                                    <i class="fas fa-clipboard-check fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark-blue mb-0" style="font-size: 1.05rem;">
                                        <?= in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? 'Keputusan Hasil Review Dokumen (GPM Fakultas)' : 'Status & Catatan Review Dokumen' ?>
                                    </h6>
                                    <div class="text-muted small" style="font-size: 0.75rem;">Gugus Penjaminan Mutu &bull; Penilaian Tingkat Fakultas</div>
                                </div>
                            </div>
                            <div>
                                <?= render_review_status_badge($doc['status_review'], $doc['tahap_review'] ?? null) ?>
                            </div>
                        </div>

                        <!-- Metadata Dokumen Ringkas -->
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold <?= $doc['level'] === 'fakultas' ? 'bg-primary text-white' : 'bg-info text-white' ?>" style="font-size: 0.7rem;">
                                    <i class="fas <?= $doc['level'] === 'fakultas' ? 'fa-building-columns' : 'fa-graduation-cap' ?> me-1"></i>
                                    <?= $doc['level'] === 'fakultas' ? 'Fakultas ' . htmlspecialchars($fakultas['nama_fakultas'] ?? '') : htmlspecialchars(($doc['jenjang'] ?? 'S1') . ' ' . ($doc['nama_prodi'] ?? '')) ?>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark-blue mb-1" style="line-height: 1.4;"><?= htmlspecialchars($doc['nama_dokumen']) ?></h6>
                            <div class="text-muted small" style="font-size: 0.75rem;">
                                <span><i class="fas fa-folder me-1"></i><?= htmlspecialchars(implode(', ', $adaptive['unique_bidangs'] ?? []) ?: ($doc['nama_bidang'] ?? 'Standar Mutu')) ?></span>
                                <span class="mx-1">&bull;</span>
                                <span><i class="far fa-calendar me-1"></i>TA <?= htmlspecialchars($doc['tahun_akademik'] ?? '-') ?></span>
                                <span class="mx-1">&bull;</span>
                                <span><i class="fas fa-arrows-spin me-1"></i><?= strtoupper($doc['siklus']) ?></span>
                            </div>
                            <?php if (!empty($adaptive['butir_ids'])): ?>
                                <div class="mt-2 d-flex flex-column gap-1"><?= render_butir_standar_badges($adaptive['butir_ids'], null, true) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php
                        $reviewFiles = $doc['files'] ?? [];
                        $reviewLinks = parse_external_links($doc['external_link'] ?? '');
                        $hasReviewNarasi = !empty(trim($doc['deskripsi'] ?? ''));
                        if (!$hasReviewNarasi) {
                            foreach ($reviewFiles as $rf) {
                                if (!empty(trim($rf['narasi'] ?? ''))) { $hasReviewNarasi = true; break; }
                            }
                        }
                        if (!$hasReviewNarasi) {
                            foreach ($reviewLinks as $rl) {
                                if (!empty(trim($rl['narasi'] ?? ''))) { $hasReviewNarasi = true; break; }
                            }
                        }
                        ?>
                        <?php if ($hasReviewNarasi): ?>
                            <div class="card p-3 rounded-3 border-0 mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0 !important;">
                                <div class="d-flex align-items-center gap-1.5 fw-bold text-dark mb-2" style="font-size: 0.8rem;">
                                    <i class="fas fa-align-left text-primary"></i>
                                    <span>Narasi &amp; Keterangan Pengunggah:</span>
                                </div>
                                <?php if (!empty(trim($doc['deskripsi'] ?? ''))): ?>
                                    <div class="mb-2 p-3 rounded-3 bg-white border border-primary-subtle text-secondary shadow-2xs" style="line-height: 1.55;">
                                        <span class="fw-bold text-primary d-block mb-1" style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.3px;"><i class="fas fa-file-lines me-1"></i>Narasi Dokumen:</span>
                                        <span class="text-dark fw-semibold" style="white-space: normal; overflow-wrap: anywhere; font-size: 0.98rem;"><?= render_clean_multiline_text($doc['deskripsi']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php foreach ($reviewFiles as $rf): ?>
                                    <?php if (!empty(trim($rf['narasi'] ?? '')) && trim($rf['narasi']) !== trim($doc['deskripsi'] ?? '')): ?>
                                        <div class="mb-2 p-3 rounded-3 bg-white border border-light-subtle text-secondary shadow-2xs" style="line-height: 1.55;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                                <?php $rfMeta = get_portal_file_meta($rf['file_path'] ?? '', $rf['file_extension'] ?? '', $rf['file_category'] ?? ''); ?>
                                                <span class="fw-bold text-dark d-flex align-items-center gap-1.5 text-truncate" style="max-width: 450px; font-size: 0.88rem;">
                                                    <i class="<?= $rfMeta['icon'] ?> <?= $rfMeta['color_class'] ?> flex-shrink-0"></i>
                                                    <span class="text-truncate"><?= htmlspecialchars($rf['file_name']) ?></span>
                                                </span>
                                                <?php if (!empty($rf['folder_name'])): ?>
                                                    <span class="badge bg-light text-muted border" style="font-size: 0.68rem;"><?= htmlspecialchars($rf['folder_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-dark fw-semibold mt-1 ps-2.5 border-start border-3 border-primary" style="white-space: normal; overflow-wrap: anywhere; font-size: 0.98rem;"><?= render_clean_multiline_text($rf['narasi']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php foreach ($reviewLinks as $rlIdx => $rl): ?>
                                    <?php if (!empty(trim($rl['narasi'] ?? '')) && trim($rl['narasi']) !== trim($doc['deskripsi'] ?? '')): ?>
                                        <div class="mb-2 p-3 rounded-3 bg-white border border-light-subtle text-secondary shadow-2xs" style="line-height: 1.55;">
                                            <span class="fw-bold text-dark d-flex align-items-center gap-1.5 mb-1" style="font-size: 0.88rem;">
                                                <i class="fab fa-google-drive text-success flex-shrink-0"></i>
                                                <span><?= htmlspecialchars(!empty($rl['label']) ? $rl['label'] : ('Tautan Google Drive #' . ($rlIdx + 1))) ?></span>
                                            </span>
                                            <div class="text-dark fw-semibold mt-1 ps-2.5 border-start border-3 border-success" style="white-space: normal; overflow-wrap: anywhere; font-size: 0.98rem;"><?= render_clean_multiline_text($rl['narasi']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($doc['status_review'] === 'revisi_gpm'): ?>
                            <!-- TAMPILAN STATUS DOKUMEN SEDANG DIPERBAIKI UNIT -->
                            <div class="alert alert-danger border-danger border-opacity-25 rounded-3 mb-3 d-flex align-items-start gap-2.5">
                                <i class="fas fa-tools text-danger mt-1"></i>
                                <div class="small">
                                    <strong class="text-danger">Dokumen Sedang Dalam Perbaikan oleh Unit Sasaran:</strong>
                                    <div class="text-muted mt-0.5" style="line-height: 1.45;">
                                        GPM telah memberikan arahan perbaikan untuk dokumen ini. Saat ini dokumen berstatus <strong>Menunggu Unit</strong>. Anda dapat melihat kembali berkas dan catatan arahan revisi di bawah ini. Formulir keputusan review akan aktif kembali secara otomatis setelah unit sasaran mengunggah dan mengajukan hasil perbaikan.
                                    </div>
                                </div>
                            </div>

                            <!-- Tampilkan Catatan Arahan Revisi GPM yang Sedang Dikerjakan Unit -->
                            <?php if (!empty($doc['catatan_review'])): ?>
                                <div class="p-3 rounded-3 mb-3 border border-danger-subtle" style="background: #FFF5F5;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                        <span class="small fw-bold text-danger text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                            <i class="fas fa-clipboard-list text-danger"></i> Arahan Revisi GPM ke Unit Sasaran:
                                        </span>
                                        <?php if (!empty($doc['gpm_reviewed_at']) || !empty($doc['reviewed_at'])): ?>
                                            <span class="badge bg-white text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="far fa-clock me-1 text-secondary opacity-75"></i><?= date('d M Y, H:i', strtotime($doc['gpm_reviewed_at'] ?? $doc['reviewed_at'])) ?> WIB
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bg-white p-3 rounded-3 border border-danger border-opacity-25 small text-dark" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($doc['catatan_review']) ?></div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                    <i class="fas fa-history"></i> Buka Riwayat Review Lengkap
                                </button>
                                <button type="button" class="btn btn-light rounded-pill px-4 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                            </div>

                        <?php elseif (in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm'])): ?>
                            <!-- FORM TELAAH AKTIF OLEH GPM -->
                            <?php if ($doc['status_review'] === 'sudah_diperbaiki'): ?>
                                <div class="alert alert-info border-info border-opacity-25 rounded-3 mb-3 d-flex align-items-start gap-2.5">
                                    <i class="fas fa-clock-rotate-left text-primary mt-1"></i>
                                    <div class="small">
                                        <strong>Dokumen Telah Diperbaiki oleh Unit Sasaran:</strong>
                                        <div class="text-muted mt-0.5">Unit telah mengunggah revisi terbaru. Silakan berikan keputusan review untuk diteruskan ke LPM atau meminta perbaikan lanjutan.</div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($doc['catatan_perbaikan_unit'])): ?>
                                <div class="p-3 rounded-3 mb-3 border border-primary-subtle" style="background: #F0F9FF;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                        <span class="small fw-bold text-primary text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                            <i class="fas fa-check-circle text-primary"></i> Catatan Tindak Lanjut Revisi oleh Unit Sasaran:
                                        </span>
                                    </div>
                                    <div class="bg-white p-2.5 rounded-3 border border-primary border-opacity-25 small text-dark" style="line-height: 1.55; white-space: normal; overflow-wrap: anywhere; font-size: 0.84rem;"><?= render_clean_multiline_text($doc['catatan_perbaikan_unit']) ?></div>
                                </div>
                            <?php endif; ?>

                            <!-- Catatan Evaluasi Internal LPM (Khusus Akses GPM) jika ada -->
                            <?php if (!empty($doc['lpm_catatan'])): ?>
                                <div class="p-3 rounded-3 mb-3 border border-warning-subtle" style="background: #FFFBEB;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                        <span class="small fw-bold text-warning-emphasis text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                            <i class="fas fa-lock text-warning"></i> Catatan Evaluasi Internal dari Tim LPM (Khusus GPM):
                                        </span>
                                        <?php if (!empty($doc['lpm_reviewed_at'])): ?>
                                            <span class="badge bg-white text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="far fa-clock me-1 text-secondary opacity-75"></i><?= date('d M Y, H:i', strtotime($doc['lpm_reviewed_at'])) ?> WIB
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bg-white p-3 rounded-3 border border-warning border-opacity-25 small text-dark" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($doc['lpm_catatan']) ?></div>
                                    <div class="text-muted small mt-1" style="font-size: 0.71rem;">
                                        <i class="fas fa-info-circle text-primary me-1"></i> Catatan asli dari LPM ini <strong>tidak akan diperlihatkan</strong> kepada Program Studi / Dekanat.
                                    </div>
                                </div>
                            <?php elseif (!empty($doc['catatan_review'])): ?>
                                <div class="p-3 rounded-3 mb-3 border border-warning-subtle bg-warning bg-opacity-10">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                        <span class="small fw-bold text-dark text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                            <i class="fas fa-comment-dots text-warning"></i> Catatan Evaluasi Sebelumnya:
                                        </span>
                                        <?php if (!empty($doc['gpm_reviewed_at']) || !empty($doc['reviewed_at'])): ?>
                                            <span class="badge bg-white text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="far fa-clock me-1 text-secondary opacity-75"></i><?= date('d M Y, H:i', strtotime($doc['gpm_reviewed_at'] ?? $doc['reviewed_at'])) ?> WIB
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bg-white p-3 rounded-3 border border-warning border-opacity-25 small text-dark" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($doc['catatan_review']) ?></div>
                                </div>
                            <?php endif; ?>

                            <form action="<?= base_url('gpm/review/submit') ?>" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
                                <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                                <input type="hidden" name="redirect_to" value="gpm/dokumen">

                                <div class="mb-3">
                                    <label class="form-label fw-bold text-dark small mb-2">
                                        Keputusan Hasil Review GPM <span class="text-danger">*</span>
                                    </label>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="card h-100 p-3 rounded-3 border cursor-pointer review-decision-card position-relative" style="transition: all 0.2s ease;">
                                                <input type="radio" name="status_review" value="menunggu_review_lpm" class="form-check-input position-absolute top-0 end-0 m-3" required>
                                                <div class="d-flex align-items-center gap-2.5 mb-1.5">
                                                    <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                        <i class="fas fa-check"></i>
                                                    </div>
                                                    <span class="fw-bold text-dark" style="font-size: 0.88rem;">Disetujui GPM</span>
                                                </div>
                                                <div class="text-muted small" style="font-size: 0.75rem; line-height: 1.4;">
                                                    Dokumen dinyatakan sesuai kriteria mutu fakultas dan <strong>diteruskan ke antrean review LPM</strong>.
                                                </div>
                                            </label>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="card h-100 p-3 rounded-3 border cursor-pointer review-decision-card position-relative" style="transition: all 0.2s ease;">
                                                <input type="radio" name="status_review" value="revisi_gpm" class="form-check-input position-absolute top-0 end-0 m-3" required>
                                                <div class="d-flex align-items-center gap-2.5 mb-1.5">
                                                    <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                        <i class="fas fa-triangle-exclamation"></i>
                                                    </div>
                                                    <span class="fw-bold text-dark" style="font-size: 0.88rem;">Perlu Revisi</span>
                                                </div>
                                                <div class="text-muted small" style="font-size: 0.75rem; line-height: 1.4;">
                                                    Dokumen belum sesuai. Dikembalikan ke unit sasaran untuk <strong>diperbaiki sesuai catatan review</strong>.
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <?php
                                    $isLpmReturn = in_array($doc['status_review'] ?? '', ['revisi_lpm', 'perlu_perbaikan']);
                                    $cleanLpmRef = trim(preg_replace('/^\[CATATAN\s+INTERNAL\s+LPM[^\]]*\]\s*/i', '', (string)($doc['lpm_catatan'] ?? '')));
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <label class="form-label fw-bold text-dark small mb-0">
                                            <?= $isLpmReturn ? 'Arahan Perbaikan Resmi GPM ke Unit' : 'Catatan Evaluasi / Rekomendasi GPM' ?>
                                        </label>
                                        <?php if ($isLpmReturn && !empty($cleanLpmRef)): ?>
                                            <button type="button" class="btn btn-xs btn-outline-warning text-dark bg-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.7rem;"
                                                    data-copy-text="<?= htmlspecialchars($cleanLpmRef, ENT_QUOTES) ?>"
                                                    onclick="const ta=this.closest('form').querySelector('textarea[name=\'catatan_review\']'); if(ta){ta.value=this.getAttribute('data-copy-text')||''; ta.focus();}">
                                                <i class="fas fa-copy text-warning me-1"></i>Salin Catatan LPM
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <textarea name="catatan_review" rows="3" class="form-control rounded-3" placeholder="Tuliskan arahan resmi GPM atau detail evaluasi perbaikan untuk unit..."></textarea>
                                    <div class="form-text small" style="font-size: 0.72rem;">
                                        <i class="fas fa-info-circle text-primary me-1"></i> Wajib diisi bila memilih opsi "Perlu Revisi". <?= $isLpmReturn ? 'Unit hanya akan menerima arahan resmi ini atas nama GPM (catatan LPM tetap tersembunyi).' : 'Catatan ini akan terbaca oleh unit sasaran dan reviewer LPM.' ?>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between pt-3 border-top flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                        <i class="fas fa-history"></i> Riwayat Catatan
                                    </button>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-light rounded-pill px-3.5 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                                        <button type="button" class="btn btn-primary bg-scu-blue border-0 rounded-pill px-4 btn-sm fw-semibold shadow-xs btn-submit-review" data-action="submit-review" data-doc-id="<?= $doc['id'] ?>">
                                            <i class="fas fa-paper-plane me-1.5"></i> Simpan Keputusan Review
                                        </button>
                                    </div>
                                </div>
                            </form>

                        <?php elseif ($doc['status_review'] === 'menunggu_review_lpm'): ?>
                            <!-- TAMPILAN DOKUMEN DALAM ANTREAN LPM -->
                            <div class="p-3.5 rounded-3 mb-3 border border-primary-subtle bg-primary bg-opacity-10">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <span class="small fw-bold text-primary text-uppercase d-flex align-items-center gap-1.5">
                                        <i class="fas fa-paper-plane"></i> Telah Disetujui GPM &bull; Dalam Antrean Review LPM
                                    </span>
                                    <span class="badge bg-primary text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        Sedang Ditinjau LPM
                                    </span>
                                </div>
                                <p class="small text-dark mb-2" style="line-height: 1.5;">
                                    Dokumen ini telah disetujui oleh GPM Fakultas dan saat ini sedang menunggu telaah akhir / verifikasi oleh tim Pusat Penjaminan Mutu LPM Universitas.
                                </p>
                                <?php if (!empty($doc['gpm_catatan'])): ?>
                                    <div class="bg-white p-2.5 rounded-2 border border-primary border-opacity-25 small text-secondary">
                                        <strong>Catatan / Rekomendasi GPM:</strong><br>
                                        <?= htmlspecialchars($doc['gpm_catatan']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pt-3 border-top flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                    <i class="fas fa-history"></i> Buka Riwayat Review Lengkap
                                </button>
                                <button type="button" class="btn btn-light rounded-pill px-4 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                            </div>

                        <?php else: ?>
                            <!-- DOKUMEN SESUAI -->
                            <div class="alert alert-success border-success border-opacity-25 rounded-3 mb-3">
                                <div class="fw-bold text-success small mb-1"><i class="fas fa-circle-check me-1"></i> Status: Dokumen Telah Disetujui (Sesuai Standar Mutu)</div>
                                <p class="small text-muted mb-0" style="line-height: 1.5; font-size: 0.78rem;">
                                    Dokumen telah divalidasi dan disetujui oleh Lembaga Penjaminan Mutu (LPM). Siklus mutu pada dokumen ini telah terpenuhi.
                                </p>
                            </div>

                            <div class="d-flex align-items-center justify-content-between pt-3 border-top flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                    <i class="fas fa-history"></i> Buka Riwayat Review Lengkap
                                </button>
                                <button type="button" class="btn btn-light rounded-pill px-4 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Modal Review Dokumen oleh GPM (Fallback backward compatibility) -->
                <div class="modal fade" id="gpmReviewModal<?= $doc['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow-lg">
                            <div class="modal-header border-0 px-4 py-3" style="background: linear-gradient(135deg, #0A192F 0%, #1E3E62 100%) !important;">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="p-2 rounded-3 bg-white bg-opacity-10 text-warning d-flex align-items-center justify-content-center">
                                        <i class="fas fa-clipboard-check fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="modal-title fw-bold text-white mb-0" style="font-size: 1.05rem;">
                                            <?= in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm', 'revisi_gpm']) ? 'Review Dokumen Mutu (GPM)' : 'Status & Catatan Review Dokumen' ?>
                                        </h6>
                                        <div class="text-white-50 small" style="font-size: 0.72rem;">Gugus Penjaminan Mutu &bull; Penilaian Tingkat Fakultas</div>
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>

                            <div class="modal-body p-4">
                                <!-- Ringkasan Metadata Dokumen -->
                                <div class="p-3 rounded-3 bg-light border mb-3">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                        <span class="badge rounded-pill px-2.5 py-1 fw-semibold <?= $doc['level'] === 'fakultas' ? 'bg-primary text-white' : 'bg-info text-white' ?>" style="font-size: 0.7rem;">
                                            <i class="fas <?= $doc['level'] === 'fakultas' ? 'fa-building-columns' : 'fa-graduation-cap' ?> me-1"></i>
                                            <?= $doc['level'] === 'fakultas' ? 'Fakultas ' . htmlspecialchars($fakultas['nama_fakultas'] ?? '') : htmlspecialchars(($doc['jenjang'] ?? 'S1') . ' ' . ($doc['nama_prodi'] ?? '')) ?>
                                        </span>
                                        <?= render_review_status_badge($doc['status_review'], $doc['tahap_review'] ?? null) ?>
                                    </div>
                                    <h6 class="fw-bold text-dark-blue mb-1" style="line-height: 1.4;"><?= htmlspecialchars($doc['nama_dokumen']) ?></h6>
                                    <div class="text-muted small" style="font-size: 0.75rem;">
                                        <span><i class="fas fa-folder me-1"></i><?= htmlspecialchars(implode(', ', $adaptive['unique_bidangs'] ?? []) ?: ($doc['nama_bidang'] ?? 'Standar Mutu')) ?></span>
                                        <span class="mx-1">&bull;</span>
                                        <span><i class="far fa-calendar me-1"></i>TA <?= htmlspecialchars($doc['tahun_akademik'] ?? '-') ?></span>
                                        <span class="mx-1">&bull;</span>
                                        <span><i class="fas fa-arrows-spin me-1"></i><?= strtoupper($doc['siklus']) ?></span>
                                    </div>
                                    <?php if (!empty($adaptive['butir_ids'])): ?>
                                        <div class="mt-2 d-flex flex-column gap-1"><?= render_butir_standar_badges($adaptive['butir_ids'], null, true) ?></div>
                                    <?php endif; ?>
                                </div>

                                <?php if (in_array($doc['status_review'], ['menunggu_review_gpm', 'sudah_diperbaiki', 'belum_direview', 'perlu_perbaikan', 'revisi_lpm', 'revisi_gpm'])): ?>
                                    <!-- FORM TELAAH AKTIF OLEH GPM -->
                                    <?php if ($doc['status_review'] === 'sudah_diperbaiki'): ?>
                                        <div class="alert alert-info border-info border-opacity-25 rounded-3 mb-3 d-flex align-items-start gap-2.5">
                                            <i class="fas fa-clock-rotate-left text-primary mt-1"></i>
                                            <div class="small">
                                                <strong>Dokumen Telah Diperbaiki oleh Unit Sasaran:</strong>
                                                <div class="text-muted mt-0.5">Unit telah mengunggah revisi terbaru berdasarkan evaluasi sebelumnya. Silakan periksa berkas/link dokumen sebelum menyetujui untuk diteruskan ke LPM atau meminta perbaikan lanjutan.</div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Catatan Evaluasi Internal LPM (Khusus Akses GPM) jika ada -->
                                    <?php if (!empty($doc['lpm_catatan'])): ?>
                                        <div class="p-3 rounded-3 mb-3 border border-warning-subtle" style="background: #FFFBEB;">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                                <span class="small fw-bold text-warning-emphasis text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                                    <i class="fas fa-lock text-warning"></i> Catatan Evaluasi Internal dari Tim LPM (Khusus GPM):
                                                </span>
                                                <?php if (!empty($doc['lpm_reviewed_at'])): ?>
                                                    <span class="badge bg-white text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                        <i class="far fa-clock me-1 text-secondary opacity-75"></i><?= date('d M Y, H:i', strtotime($doc['lpm_reviewed_at'])) ?> WIB
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="bg-white p-3 rounded-3 border border-warning border-opacity-25 small text-dark" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($doc['lpm_catatan']) ?></div>
                                            <div class="text-muted small mt-1" style="font-size: 0.71rem;">
                                                <i class="fas fa-info-circle text-primary me-1"></i> Catatan asli dari LPM ini <strong>tidak akan diperlihatkan</strong> kepada Program Studi / Dekanat.
                                            </div>
                                        </div>
                                    <?php elseif (!empty($doc['catatan_review'])): ?>
                                        <div class="p-3 rounded-3 mb-3 border border-warning-subtle bg-warning bg-opacity-10">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1.5">
                                                <span class="small fw-bold text-dark text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                                                    <i class="fas fa-comment-dots text-warning"></i> Catatan Evaluasi Sebelumnya:
                                                </span>
                                                <?php if (!empty($doc['gpm_reviewed_at']) || !empty($doc['reviewed_at'])): ?>
                                                    <span class="badge bg-white text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                        <i class="far fa-clock me-1 text-secondary opacity-75"></i><?= date('d M Y, H:i', strtotime($doc['gpm_reviewed_at'] ?? $doc['reviewed_at'])) ?> WIB
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="bg-white p-3 rounded-3 border border-warning border-opacity-25 small text-dark" style="line-height: 1.55; white-space: pre-wrap; font-size: 0.85rem;"><?= htmlspecialchars($doc['catatan_review']) ?></div>
                                        </div>
                                    <?php endif; ?>

                                    <form action="<?= base_url('gpm/review/submit') ?>" method="POST" novalidate>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
                                        <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                                        <input type="hidden" name="redirect_to" value="gpm/dokumen">

                                        <div class="mb-3">
                                            <label class="form-label fw-bold text-dark small mb-2">
                                                Keputusan Hasil Review GPM <span class="text-danger">*</span>
                                            </label>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="card h-100 p-3 rounded-3 border cursor-pointer review-decision-card position-relative" style="transition: all 0.2s ease;">
                                                        <input type="radio" name="status_review" value="menunggu_review_lpm" class="form-check-input position-absolute top-0 end-0 m-3" required>
                                                        <div class="d-flex align-items-center gap-2.5 mb-1.5">
                                                            <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                                <i class="fas fa-check"></i>
                                                            </div>
                                                            <span class="fw-bold text-dark" style="font-size: 0.88rem;">Disetujui GPM</span>
                                                        </div>
                                                        <div class="text-muted small" style="font-size: 0.75rem; line-height: 1.4;">
                                                            Dokumen dinyatakan sesuai kriteria mutu fakultas dan <strong>diteruskan ke antrean review LPM</strong>.
                                                        </div>
                                                    </label>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="card h-100 p-3 rounded-3 border cursor-pointer review-decision-card position-relative" style="transition: all 0.2s ease;">
                                                        <input type="radio" name="status_review" value="revisi_gpm" class="form-check-input position-absolute top-0 end-0 m-3" required>
                                                        <div class="d-flex align-items-center gap-2.5 mb-1.5">
                                                            <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                                <i class="fas fa-triangle-exclamation"></i>
                                                            </div>
                                                            <span class="fw-bold text-dark" style="font-size: 0.88rem;">Perlu Revisi</span>
                                                        </div>
                                                        <div class="text-muted small" style="font-size: 0.75rem; line-height: 1.4;">
                                                            Dokumen belum sesuai. Dikembalikan ke unit sasaran untuk <strong>diperbaiki sesuai catatan review</strong>.
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <?php
                                            $isLpmReturn = in_array($doc['status_review'] ?? '', ['revisi_lpm', 'perlu_perbaikan']);
                                            $hasFreshGpmText = !empty($doc['gpm_catatan']) && (
                                                !$isLpmReturn
                                                || (!empty($doc['gpm_reviewed_at']) && !empty($doc['lpm_reviewed_at']) && strtotime($doc['gpm_reviewed_at']) > strtotime($doc['lpm_reviewed_at']))
                                            );
                                            $prefillGpmText = $hasFreshGpmText ? $doc['gpm_catatan'] : '';
                                            $cleanLpmRef = trim(preg_replace('/^\[CATATAN\s+INTERNAL\s+LPM[^\]]*\]\s*/i', '', (string)($doc['lpm_catatan'] ?? '')));
                                        ?>
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <label for="catatanGpm<?= $doc['id'] ?>" class="form-label fw-bold text-dark small mb-0">
                                                    <?= $isLpmReturn ? 'Arahan Perbaikan Resmi GPM ke Unit' : 'Catatan Evaluasi / Rekomendasi GPM' ?>
                                                </label>
                                                <?php if ($isLpmReturn && !empty($cleanLpmRef)): ?>
                                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark bg-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.7rem;"
                                                            data-copy-text="<?= htmlspecialchars($cleanLpmRef, ENT_QUOTES) ?>"
                                                            onclick="const ta=document.getElementById('catatanGpm<?= $doc['id'] ?>'); if(ta){ta.value=this.getAttribute('data-copy-text')||''; ta.focus();}">
                                                        <i class="fas fa-copy text-warning me-1"></i>Salin Catatan LPM
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <textarea name="catatan_review" id="catatanGpm<?= $doc['id'] ?>" rows="3" class="form-control rounded-3" placeholder="Tuliskan arahan resmi GPM atau detail evaluasi perbaikan untuk unit..."></textarea>
                                            <div class="form-text small" style="font-size: 0.72rem;">
                                                <i class="fas fa-info-circle text-primary me-1"></i> Wajib diisi bila memilih opsi "Perlu Revisi". <?= $isLpmReturn ? 'Unit hanya akan menerima arahan resmi ini atas nama GPM (catatan LPM tetap tersembunyi).' : 'Catatan ini akan terbaca oleh unit sasaran dan reviewer LPM.' ?>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                                <i class="fas fa-history"></i> Riwayat Review
                                            </button>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-light rounded-pill px-3.5 btn-sm fw-semibold" data-bs-dismiss="modal">Batal</button>
                                                <button type="button" class="btn btn-primary bg-scu-blue border-0 rounded-pill px-4 btn-sm fw-semibold shadow-xs btn-submit-review" data-action="submit-review" data-doc-id="<?= $doc['id'] ?>">
                                                    <i class="fas fa-paper-plane me-1.5"></i> Simpan Keputusan Review
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                <?php elseif ($doc['status_review'] === 'menunggu_review_lpm'): ?>
                                    <!-- TAMPILAN DOKUMEN DALAM ANTREAN LPM -->
                                    <div class="p-3.5 rounded-3 mb-3 border border-primary-subtle bg-primary bg-opacity-10">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                            <span class="small fw-bold text-primary text-uppercase d-flex align-items-center gap-1.5">
                                                <i class="fas fa-paper-plane"></i> Telah Disetujui GPM &bull; Dalam Antrean Review LPM
                                            </span>
                                            <span class="badge bg-primary text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                                Sedang Ditinjau LPM
                                            </span>
                                        </div>
                                        <p class="small text-dark mb-2" style="line-height: 1.5;">
                                            Dokumen ini telah disetujui oleh GPM Fakultas dan saat ini sedang menunggu telaah akhir / verifikasi oleh tim Pusat Penjaminan Mutu LPM Universitas.
                                        </p>
                                        <?php if (!empty($doc['gpm_catatan'])): ?>
                                            <div class="bg-white p-2.5 rounded-2 border border-primary border-opacity-25 small text-secondary">
                                                <strong>Catatan / Rekomendasi GPM:</strong><br>
                                                <?= htmlspecialchars($doc['gpm_catatan']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                            <i class="fas fa-history"></i> Buka Riwayat Review Lengkap
                                        </button>
                                        <button type="button" class="btn btn-light rounded-pill px-4 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                                    </div>

                                <?php else: ?>
                                    <!-- DOKUMEN SESUAI -->
                                    <div class="alert alert-success border-success border-opacity-25 rounded-3 mb-3">
                                        <div class="fw-bold text-success small mb-1"><i class="fas fa-circle-check me-1"></i> Status: Dokumen Telah Disetujui (Sesuai Standar Mutu)</div>
                                        <p class="small text-muted mb-0" style="line-height: 1.5; font-size: 0.78rem;">
                                            Dokumen telah divalidasi dan disetujui oleh Lembaga Penjaminan Mutu (LPM). Siklus mutu pada dokumen ini telah terpenuhi.
                                        </p>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5 btn-sm btn-review-history d-inline-flex align-items-center gap-1.5" data-doc-id="<?= $doc['id'] ?>" data-doc-name="<?= htmlspecialchars($doc['nama_dokumen'], ENT_QUOTES) ?>">
                                            <i class="fas fa-history"></i> Buka Riwayat Review Lengkap
                                        </button>
                                        <button type="button" class="btn btn-light rounded-pill px-4 btn-sm fw-semibold" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>
                </div>

    <?php endforeach; ?>
    </td></tr>
<?php else: ?>
    <tr id="gpmEmptyRow">
        <td colspan="7" class="text-center py-5 text-muted">
            <div class="py-4">
                <div class="rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; font-size: 1.8rem;">
                    <i class="fas fa-folder-open text-secondary"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">Tidak Ada Dokumen yang Sesuai</h6>
                <p class="small text-muted mb-0">Coba ubah kata kunci pencarian atau filter yang dipilih.</p>
            </div>
        </td>
    </tr>
<?php endif; ?>
