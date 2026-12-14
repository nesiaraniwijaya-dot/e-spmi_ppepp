/**
 * Standar Mutu Interactive Multi-Picker Dual-Skema
 * Mendukung Skema < 2026/2027 (Bidang & Sub-Standar)
 * dan Skema 2026/2027+ (Standar Utama -> Kelompok Standar -> Nomor & Pernyataan Standar)
 * SPMI PPEPP UNIKA Soegijapranata
 */

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function getEffectivePickerSchemaMode(wrap, explicitSchemaMode) {
    if (explicitSchemaMode === '2026' || explicitSchemaMode === 'legacy') {
        return explicitSchemaMode;
    }
    if (wrap) {
        const card = wrap.closest('.doc-batch-card');
        if (card && card.getAttribute('data-schema-mode')) {
            return card.getAttribute('data-schema-mode') === '2026' ? '2026' : 'legacy';
        }
        const form = wrap.closest('form');
        if (form && form.getAttribute('data-schema-mode')) {
            return form.getAttribute('data-schema-mode') === '2026' ? '2026' : 'legacy';
        }
        if (wrap.getAttribute('data-schema-mode')) {
            return wrap.getAttribute('data-schema-mode') === '2026' ? '2026' : 'legacy';
        }
    }
    if (typeof window.CURRENT_DOC_SCHEMA_MODE !== 'undefined' && window.CURRENT_DOC_SCHEMA_MODE === '2026') {
        return '2026';
    }
    return 'legacy';
}

function resolveEffectivePickerInputName(baseInputName, schemaMode) {
    if (!baseInputName) return '';
    if (schemaMode === '2026') {
        return baseInputName.replace(/sub_bidang_ids|sub_bidang/g, m => (m === 'sub_bidang_ids' ? 'butir_ids' : 'butir'));
    }
    return baseInputName;
}

function buildPickerOptions2026(effectiveInputName, uniqueKey, parsedBidangId, selectedIds) {
    const btAll = (typeof BUTIR_2026_DATA !== 'undefined' && Array.isArray(BUTIR_2026_DATA)) ? BUTIR_2026_DATA : [];
    const filteredButirs = parsedBidangId
        ? btAll.filter(bt => parseInt(bt.bidang_id) === parsedBidangId)
        : [];

    if (!parsedBidangId) {
        return {
            optionsHtml: `
                <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                    <i class="fas fa-arrow-left text-primary me-1"></i> Silakan pilih Standar Utama pada formulir dokumen terlebih dahulu
                </div>
            `,
            groupPillsHtml: '',
            filteredItems: []
        };
    }

    if (filteredButirs.length === 0) {
        return {
            optionsHtml: `
                <div class="px-3 py-3 text-center text-muted small fst-italic">
                    Belum ada butir pernyataan standar untuk Standar Utama ini.
                </div>
            `,
            groupPillsHtml: '',
            filteredItems: []
        };
    }

    const grouped = [];
    const groupIdx = {};
    filteredButirs.forEach(bt => {
        const sId = parseInt(bt.sub_bidang_id);
        if (typeof groupIdx[sId] === 'undefined') {
            groupIdx[sId] = grouped.length;
            grouped.push({
                id: sId,
                name: bt.nama_sub_bidang || 'Kelompok Standar',
                items: []
            });
        }
        grouped[groupIdx[sId]].items.push(bt);
    });

    let groupPillsHtml = '';
    if (grouped.length > 1) {
        groupPillsHtml += `<div class="d-flex flex-wrap gap-1 px-1 pb-2 mb-1.5 border-bottom sub-group-pills" id="group_pills_${uniqueKey}">`;
        groupPillsHtml += `<button type="button" class="btn btn-xs btn-primary rounded-pill px-2 py-0.5 active" style="font-size:0.69rem;" onclick="filterSubStandarGroup('${uniqueKey}', 'all', this)">Semua (${filteredButirs.length})</button>`;
        grouped.forEach(g => {
            groupPillsHtml += `<button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5" style="font-size:0.69rem;" onclick="filterSubStandarGroup('${uniqueKey}', '${g.id}', this)">${escapeHtml(g.name)} (${g.items.length})</button>`;
        });
        groupPillsHtml += `</div>`;
    }

    let optionsHtml = '';
    grouped.forEach(g => {
        optionsHtml += `
            <div class="px-2.5 py-1.5 mt-1.5 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between sub-group-header" data-group-id="${g.id}" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                <span class="text-truncate"><i class="fas fa-folder-open text-primary me-1"></i> ${escapeHtml(g.name)}</span>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill" style="font-size: 0.68rem;">${g.items.length} Butir</span>
            </div>
        `;
        let lastTopik = '';
        g.items.forEach(bt => {
            const btId = parseInt(bt.id);
            const isChecked = Array.isArray(selectedIds) && selectedIds.includes(btId);
            const topik = (bt.nama_topik || '').trim();
            if (topik && topik.toLowerCase() !== g.name.toLowerCase() && topik !== lastTopik) {
                optionsHtml += `<div class="px-2.5 pt-1.5 pb-0.5 text-uppercase fw-bold text-primary sub-topic-header" data-group-id="${g.id}" style="font-size:0.66rem; letter-spacing:0.4px;"><i class="fas fa-caret-right me-1"></i>${escapeHtml(topik)}</div>`;
                lastTopik = topik;
            }
            const compactName = `${g.name} • ${bt.nomor_standar || '-'}`;
            const topicPart = (topik && topik.toLowerCase() !== g.name.toLowerCase()) ? ` (${topik})` : '';
            const fullTooltip = `${bt.nama_bidang || ''} › ${g.name}${topicPart} • No. ${bt.nomor_standar || '-'}: ${bt.pernyataan_standar || ''}`;
            const searchStr = `${bt.nama_bidang || ''} ${g.name} ${topik} ${bt.nomor_standar || ''} ${bt.pernyataan_standar || ''} ${bt.indikator || ''}`.toLowerCase();

            optionsHtml += `
                <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item border-bottom border-light"
                       style="font-size: 0.78rem; white-space: normal;"
                       data-group-id="${g.id}"
                       data-search-text="${escapeHtml(searchStr)}">
                    <input type="checkbox" class="form-check-input flex-shrink-0 mt-1 sub-check-input"
                           name="${escapeHtml(effectiveInputName)}" value="${btId}" ${isChecked ? 'checked' : ''}
                           onchange="handleSubStandarCheckChange('${uniqueKey}', this, ${btId}, '${escapeHtml(bt.nomor_standar || '')}', '${escapeHtml(compactName)}', '${escapeHtml(fullTooltip)}')">
                    <div class="lh-sm w-100">
                        <div class="d-flex align-items-center gap-1.5 mb-0.5">
                            <span class="badge text-white px-1.5 py-0.5" style="background:#4F46E5; font-size:0.68rem;">No. ${escapeHtml(bt.nomor_standar || '-')}</span>
                            <span class="text-muted fw-semibold" style="font-size:0.69rem;">${escapeHtml(g.name)}</span>
                        </div>
                        <div class="text-dark" style="font-size:0.76rem;">${escapeHtml(bt.pernyataan_standar || '')}</div>
                    </div>
                </label>
            `;
        });
    });

    return { optionsHtml, groupPillsHtml, filteredItems: filteredButirs };
}

/**
 * Render template picker standar mutu untuk berkas / tautan
 */
function renderSubStandarPicker(inputName, selectedSubIds = [], uniqueKey = '', currentBidangId = null, schemaMode = null) {
    if (!uniqueKey) uniqueKey = 'picker_' + Math.random().toString(36).substring(2, 9);
    const mode = getEffectivePickerSchemaMode(null, schemaMode);
    let selectedIds = (selectedSubIds || []).map(id => parseInt(id)).filter(id => !isNaN(id) && id > 0);
    const parsedBidangId = (currentBidangId && parseInt(currentBidangId) > 0) ? parseInt(currentBidangId) : null;
    const effectiveInputName = resolveEffectivePickerInputName(inputName, mode);

    let badgesHtml = '';
    let optionsHtml = '';
    let groupPillsHtml = '';

    if (mode === '2026') {
        const res = buildPickerOptions2026(effectiveInputName, uniqueKey, parsedBidangId, selectedIds);
        optionsHtml = res.optionsHtml;
        groupPillsHtml = res.groupPillsHtml;
        const validIds = res.filteredItems.map(bt => parseInt(bt.id));
        selectedIds = parsedBidangId ? selectedIds.filter(id => validIds.includes(id)) : [];

        selectedIds.forEach(btId => {
            const bt = res.filteredItems.find(x => parseInt(x.id) === btId);
            if (!bt) return;
            const gName = bt.nama_sub_bidang || 'Kelompok Standar';
            const compact = `${gName} • ${bt.nomor_standar || '-'}`;
            const topik = (bt.nama_topik || '').trim();
            const topicPart = (topik && topik.toLowerCase() !== gName.toLowerCase()) ? ` (${topik})` : '';
            const fullTooltip = `${bt.nama_bidang || ''} › ${gName}${topicPart} • No. ${bt.nomor_standar || '-'}: ${bt.pernyataan_standar || ''}`;
            badgesHtml += `
                <span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm"
                      style="background: #EEF2FF; color: #3730A3; border-color: #C7D2FE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;"
                      id="badge_${uniqueKey}_${bt.id}" title="${escapeHtml(fullTooltip)}">
                    <i class="fas fa-list-check opacity-75 flex-shrink-0" style="font-size: 0.7rem; color:#4F46E5 !important;"></i>
                    <span>${escapeHtml(compact)}</span>
                    <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0"
                       onclick="removeSubStandarTag('${uniqueKey}', ${bt.id})" title="Hapus butir standar ini"></i>
                </span>
            `;
        });
    } else {
        const bData = (typeof BIDANGS_DATA !== 'undefined' && Array.isArray(BIDANGS_DATA)) ? BIDANGS_DATA : [];
        let sbData = (typeof SUB_BIDANGS_DATA !== 'undefined' && Array.isArray(SUB_BIDANGS_DATA)) ? SUB_BIDANGS_DATA : [];

        if (parsedBidangId) {
            sbData = sbData.filter(s => parseInt(s.bidang_id) === parsedBidangId);
            const validIds = sbData.map(s => parseInt(s.id));
            selectedIds = selectedIds.filter(id => validIds.includes(id));
        } else {
            selectedIds = [];
        }

        selectedIds.forEach(sId => {
            const sb = sbData.find(s => parseInt(s.id) === sId);
            if (sb) {
                const name = escapeHtml(sb.nama_sub_bidang);
                badgesHtml += `
                    <span class="badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm"
                          style="background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;"
                          id="badge_${uniqueKey}_${sb.id}" title="${name}">
                        <i class="fas fa-bookmark text-primary opacity-75 flex-shrink-0" style="font-size: 0.7rem;"></i>
                        <span>${name}</span>
                        <i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0"
                           onclick="removeSubStandarTag('${uniqueKey}', ${sb.id})" title="Hapus standar ini"></i>
                    </span>
                `;
            }
        });

        if (!parsedBidangId) {
            optionsHtml = `
                <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                    <i class="fas fa-arrow-left text-primary me-1"></i> Silakan pilih Bidang pada dokumen terlebih dahulu
                </div>
            `;
        } else {
            const curBidang = bData.find(b => parseInt(b.id) === parsedBidangId);
            const bName = curBidang ? curBidang.nama_bidang : 'Bidang Terpilih';
            if (sbData.length > 0) {
                optionsHtml += `
                    <div class="px-2.5 py-1.5 mt-1 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-layer-group text-primary me-1"></i> ${escapeHtml(bName)}</span>
                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill" style="font-size: 0.68rem;">${sbData.length} Standar</span>
                    </div>
                `;
                sbData.forEach(sb => {
                    const isChecked = selectedIds.includes(parseInt(sb.id));
                    const searchStr = `${sb.nama_sub_bidang || ''} ${bName}`.toLowerCase();
                    optionsHtml += `
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item"
                               style="font-size: 0.8rem; white-space: normal;"
                               data-search-text="${escapeHtml(searchStr)}">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0.5 sub-check-input"
                                   name="${escapeHtml(effectiveInputName)}" value="${sb.id}" ${isChecked ? 'checked' : ''}
                                   onchange="handleSubStandarCheckChange('${uniqueKey}', this, ${sb.id}, '', '${escapeHtml(sb.nama_sub_bidang)}')">
                            <span class="lh-sm text-dark">${escapeHtml(sb.nama_sub_bidang)}</span>
                        </label>
                    `;
                });
            } else {
                optionsHtml = `
                    <div class="px-3 py-3 text-center text-muted small fst-italic">
                        Belum ada standar mutu yang terdaftar untuk bidang ini.
                    </div>
                `;
            }
        }
    }

    const emptyNoun = mode === '2026' ? 'Standar Utama' : 'Bidang';
    const pickerTitle = mode === '2026' ? 'Nomor & Pernyataan Standar Berkas Ini:' : 'Standar Mutu Berkas Ini:';
    const searchPlaceholder = mode === '2026' ? 'Cari nomor, topik, atau pernyataan standar...' : 'Cari nama standar...';
    const noSubPlaceholder = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
    const buttonLabel = parsedBidangId
        ? `<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah ${mode === '2026' ? 'Nomor & Pernyataan Standar...' : 'Standar...'}`
        : `<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih ${emptyNoun} pada dokumen terlebih dahulu`;

    const toggleAttrs = parsedBidangId
        ? 'data-bs-toggle="dropdown" data-bs-auto-close="outside" style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: pointer; background-color: #ffffff;"'
        : 'style="font-size: 0.82rem; border-style: dashed; border-width: 1.5px; cursor: not-allowed; background-color: #f8fafc; opacity: 0.85;"';

    return `
        <div class="sub-standar-picker-wrap p-3 rounded-3 bg-white border shadow-2xs mt-2"
             id="picker_wrap_${uniqueKey}"
             data-picker-key="${uniqueKey}"
             data-input-name="${escapeHtml(inputName)}"
             data-schema-mode="${mode}"
             data-current-bidang="${parsedBidangId || ''}">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-1.5 picker-title-label" style="font-size: 0.82rem;">
                    <i class="fas fa-tags text-primary"></i>
                    <span>${pickerTitle} <span class="text-danger">*</span></span>
                </label>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">Bisa > 1 Standar</span>
            </div>

            <!-- Selected Tags List -->
            <div class="selected-sub-badges d-flex flex-wrap gap-1 mb-2" id="badges_container_${uniqueKey}">
                ${badgesHtml || noSubPlaceholder}
            </div>

            <!-- Dropdown Selector Button -->
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center py-2 px-3 rounded-3 dropdown-toggle-custom"
                        id="btn_toggle_${uniqueKey}"
                        onclick="handleSubStandarToggleClick('${uniqueKey}', event)"
                        ${toggleAttrs} aria-expanded="false">
                    <span class="text-truncate ${parsedBidangId ? 'text-secondary' : 'text-muted'} dropdown-label-text">
                        ${buttonLabel}
                    </span>
                    <i class="fas fa-chevron-down text-muted ms-1" style="font-size: 0.75rem;"></i>
                </button>
                <div class="dropdown-menu p-2.5 shadow-lg border rounded-3 w-100" style="max-height: 360px; overflow-y: auto; font-size: 0.8rem; z-index: 1060;">
                    <div class="px-1 pb-2 mb-1.5 border-bottom">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted px-2.5"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control py-1 px-2.5 picker-search-input" placeholder="${searchPlaceholder}" onkeyup="filterSubStandarList('${uniqueKey}', this.value)">
                        </div>
                    </div>
                    <div class="sub-group-pills-wrap" id="group_pills_wrap_${uniqueKey}">${groupPillsHtml}</div>
                    <div class="sub-standar-options-list" id="options_list_${uniqueKey}">
                        ${optionsHtml}
                    </div>
                </div>
            </div>
        </div>
    `;
}

/**
 * Tangani klik pada tombol standar mutu: jika belum memilih bidang/standar utama, cegah dropdown & beri alert
 */
window.handleSubStandarToggleClick = function(uniqueKey, e) {
    const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
    if (!wrap) return;

    const mode = getEffectivePickerSchemaMode(wrap);
    const curBidang = wrap.getAttribute('data-current-bidang');
    if (!curBidang || parseInt(curBidang) <= 0) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) e.stopImmediatePropagation();
        }

        let bidangSelect = null;
        const card = wrap.closest('.doc-batch-card');
        if (card) {
            bidangSelect = card.querySelector('select[name*="[bidang_id]"]') || card.querySelector('.input-bidang-select');
            if (typeof window.openCardIfCollapsed === 'function') {
                window.openCardIfCollapsed(card);
            }
        } else {
            const form = wrap.closest('form') || document;
            bidangSelect = form.querySelector('#bidang_id') || form.querySelector('select[name="bidang_id"]');
        }

        const is2026 = (mode === '2026');
        const alertTitle = is2026 ? 'Pilih Standar Utama Terlebih Dahulu' : 'Pilih Bidang Terlebih Dahulu';
        const alertText = is2026
            ? 'Silakan pilih Standar Utama (Pendidikan / Penelitian / Pengabdian / Standar Tambahan) pada formulir terlebih dahulu.'
            : 'Silakan pilih Bidang Standar Mutu pada formulir dokumen terlebih dahulu sebelum memilih standar mutu berkas ini.';
        const confirmTxt = is2026 ? '<i class="fas fa-check me-1.5"></i> Mengerti, Pilih Standar' : '<i class="fas fa-check me-1.5"></i> Mengerti, Pilih Bidang';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: alertTitle,
                text: alertText,
                confirmButtonText: confirmTxt,
                confirmButtonColor: '#2563EB',
                customClass: {
                    popup: 'rounded-4 shadow-lg border-0',
                    confirmButton: 'btn btn-primary px-4 py-2 rounded-3 fw-bold'
                }
            }).then(() => {
                if (bidangSelect) {
                    bidangSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    bidangSelect.focus();
                    if (typeof window.highlightBidangField === 'function') {
                        window.highlightBidangField(bidangSelect);
                    }
                }
            });
        } else {
            alert(alertText);
            if (bidangSelect) {
                bidangSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
                bidangSelect.focus();
                if (typeof window.highlightBidangField === 'function') {
                    window.highlightBidangField(bidangSelect);
                }
            }
        }
        return false;
    }

    const toggleBtn = document.getElementById(`btn_toggle_${uniqueKey}`);
    if (toggleBtn && !toggleBtn.hasAttribute('data-bs-toggle')) {
        toggleBtn.setAttribute('data-bs-toggle', 'dropdown');
        toggleBtn.setAttribute('data-bs-auto-close', 'outside');
        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
            const dropdownInstance = bootstrap.Dropdown.getOrCreateInstance(toggleBtn);
            dropdownInstance.toggle();
        }
    }
};

window.highlightBidangField = function(el) {
    if (!el) return;
    const origBorder = el.style.border;
    const origBoxShadow = el.style.boxShadow;
    const origTransition = el.style.transition;

    el.style.transition = 'all 0.3s ease';
    el.style.border = '2px solid #EF4444';
    el.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.25)';

    setTimeout(() => {
        el.style.transition = origTransition;
        el.style.border = origBorder;
        el.style.boxShadow = origBoxShadow;
    }, 2800);
};

/**
 * Update opsi dan pilihan standar mutu pada suatu picker secara dinamis ketika Bidang/Standar atau Skema berubah
 */
function updateSubStandarPickerOptions(uniqueKey, newBidangId, inputName, explicitSchemaMode = null) {
    const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
    if (!wrap) return;

    if (!inputName) {
        inputName = wrap.getAttribute('data-input-name') || '';
    }

    const mode = getEffectivePickerSchemaMode(wrap, explicitSchemaMode);
    wrap.setAttribute('data-schema-mode', mode);
    const effectiveInputName = resolveEffectivePickerInputName(inputName, mode);

    const parsedBidangId = (newBidangId && parseInt(newBidangId) > 0) ? parseInt(newBidangId) : null;
    wrap.setAttribute('data-current-bidang', parsedBidangId || '');
    wrap.setAttribute('data-active-group', 'all');

    const titleSpan = wrap.querySelector('.picker-title-label span');
    if (titleSpan) {
        titleSpan.innerHTML = (mode === '2026' ? 'Nomor & Pernyataan Standar Berkas Ini:' : 'Standar Mutu Berkas Ini:') + ' <span class="text-danger">*</span>';
    }
    const searchInput = wrap.querySelector('.picker-search-input');
    if (searchInput) {
        searchInput.placeholder = mode === '2026' ? 'Cari nomor, topik, atau pernyataan standar...' : 'Cari nama standar...';
        searchInput.value = '';
    }

    const container = document.getElementById(`badges_container_${uniqueKey}`);
    const optionsContainer = document.getElementById(`options_list_${uniqueKey}`);
    const pillsWrap = document.getElementById(`group_pills_wrap_${uniqueKey}`);
    const toggleBtn = document.getElementById(`btn_toggle_${uniqueKey}`);
    const labelSpan = toggleBtn ? toggleBtn.querySelector('.dropdown-label-text') : null;

    // Kumpulkan ID yang saat ini terpilih (agar dipertahankan jika masih valid)
    const currentlyCheckedIds = [];
    if (optionsContainer) {
        optionsContainer.querySelectorAll('input.sub-check-input:checked').forEach(cb => {
            const v = parseInt(cb.value);
            if (!isNaN(v) && v > 0) currentlyCheckedIds.push(v);
        });
    }

    if (mode === '2026') {
        const res = buildPickerOptions2026(effectiveInputName, uniqueKey, parsedBidangId, currentlyCheckedIds);
        const validIds = res.filteredItems.map(bt => parseInt(bt.id));

        if (container) {
            container.querySelectorAll('.badge').forEach(b => {
                const m = b.id.match(new RegExp(`badge_${uniqueKey}_(\\d+)`));
                if (!m || !validIds.includes(parseInt(m[1])) || wrap.getAttribute('data-rendered-mode') !== '2026') {
                    b.remove();
                }
            });
            if (container.querySelectorAll('.badge').length === 0) {
                container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
            }
        }
        if (pillsWrap) pillsWrap.innerHTML = res.groupPillsHtml;
        if (optionsContainer) optionsContainer.innerHTML = res.optionsHtml;
    } else {
        const bData = (typeof BIDANGS_DATA !== 'undefined' && Array.isArray(BIDANGS_DATA)) ? BIDANGS_DATA : [];
        const sbData = (typeof SUB_BIDANGS_DATA !== 'undefined' && Array.isArray(SUB_BIDANGS_DATA)) ? SUB_BIDANGS_DATA : [];
        const validSubs = parsedBidangId ? sbData.filter(s => parseInt(s.bidang_id) === parsedBidangId) : [];
        const validIds = validSubs.map(s => parseInt(s.id));

        if (container) {
            container.querySelectorAll('.badge').forEach(b => {
                const m = b.id.match(new RegExp(`badge_${uniqueKey}_(\\d+)`));
                if (!m || !validIds.includes(parseInt(m[1])) || wrap.getAttribute('data-rendered-mode') !== 'legacy') {
                    b.remove();
                }
            });
            if (container.querySelectorAll('.badge').length === 0) {
                container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
            }
        }
        if (pillsWrap) pillsWrap.innerHTML = '';

        let newOptionsHtml = '';
        if (!parsedBidangId) {
            newOptionsHtml = `
                <div class="px-3 py-3 text-center text-muted small fst-italic no-bidang-notice">
                    <i class="fas fa-lock text-secondary me-1"></i> Silakan pilih Bidang pada dokumen terlebih dahulu
                </div>
            `;
        } else {
            const curBidang = bData.find(b => parseInt(b.id) === parsedBidangId);
            const bName = curBidang ? curBidang.nama_bidang : 'Bidang Terpilih';
            if (validSubs.length > 0) {
                newOptionsHtml += `
                    <div class="px-2.5 py-1.5 mt-1 mb-1 fw-bold text-dark-blue rounded bg-light border-bottom d-flex align-items-center justify-content-between" style="font-size: 0.76rem; letter-spacing: 0.2px;">
                        <span class="text-truncate"><i class="fas fa-layer-group text-primary me-1"></i> ${escapeHtml(bName)}</span>
                        <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill" style="font-size: 0.68rem;">${validSubs.length} Standar</span>
                    </div>
                `;
                validSubs.forEach(sb => {
                    const checked = currentlyCheckedIds.includes(parseInt(sb.id)) ? 'checked' : '';
                    const searchStr = `${sb.nama_sub_bidang || ''} ${bName}`.toLowerCase();
                    newOptionsHtml += `
                        <label class="dropdown-item d-flex align-items-start gap-2 py-2 px-2.5 rounded cursor-pointer sub-option-item"
                               style="font-size: 0.8rem; white-space: normal;"
                               data-search-text="${escapeHtml(searchStr)}">
                            <input type="checkbox" class="form-check-input flex-shrink-0 mt-0.5 sub-check-input"
                                   name="${escapeHtml(effectiveInputName)}" value="${sb.id}" ${checked}
                                   onchange="handleSubStandarCheckChange('${uniqueKey}', this, ${sb.id}, '', '${escapeHtml(sb.nama_sub_bidang)}')">
                            <span class="lh-sm text-dark">${escapeHtml(sb.nama_sub_bidang)}</span>
                        </label>
                    `;
                });
            } else {
                newOptionsHtml = `
                    <div class="px-3 py-3 text-center text-muted small fst-italic">
                        Belum ada standar mutu yang terdaftar untuk bidang ini.
                    </div>
                `;
            }
        }
        if (optionsContainer) optionsContainer.innerHTML = newOptionsHtml;
    }

    wrap.setAttribute('data-rendered-mode', mode);

    const emptyNoun = mode === '2026' ? 'Standar Utama' : 'Bidang';
    if (!parsedBidangId) {
        if (labelSpan) {
            labelSpan.innerHTML = `<i class="fas fa-lock text-secondary me-1.5"></i> Silakan pilih ${emptyNoun} pada dokumen terlebih dahulu`;
            labelSpan.className = 'text-truncate text-muted dropdown-label-text';
        }
        if (toggleBtn) {
            toggleBtn.removeAttribute('data-bs-toggle');
            toggleBtn.style.cursor = 'not-allowed';
            toggleBtn.style.backgroundColor = '#f8fafc';
            toggleBtn.style.opacity = '0.85';
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const bsDrop = bootstrap.Dropdown.getInstance(toggleBtn);
                if (bsDrop) bsDrop.hide();
            }
        }
    } else {
        if (labelSpan) {
            labelSpan.innerHTML = `<i class="fas fa-plus-circle text-primary me-1.5"></i> Pilih / Tambah ${mode === '2026' ? 'Nomor & Pernyataan Standar...' : 'Standar...'}`;
            labelSpan.className = 'text-truncate text-secondary dropdown-label-text';
        }
        if (toggleBtn) {
            toggleBtn.setAttribute('data-bs-toggle', 'dropdown');
            toggleBtn.setAttribute('data-bs-auto-close', 'outside');
            toggleBtn.style.cursor = 'pointer';
            toggleBtn.style.backgroundColor = '#ffffff';
            toggleBtn.style.opacity = '1';
        }
    }

    if (typeof window.refreshBatchAddCardState === 'function') {
        window.refreshBatchAddCardState();
    }
}

/**
 * Perbarui seluruh picker standar mutu di dalam suatu container/elemen (kartu atau form)
 */
function updateSubStandarPickersInContainer(containerOrSelector, newBidangId, explicitSchemaMode = null) {
    let container = null;
    if (typeof containerOrSelector === 'string') {
        container = document.querySelector(containerOrSelector);
    } else if (containerOrSelector instanceof HTMLElement) {
        container = containerOrSelector;
    }
    if (!container) return;

    const pickers = container.querySelectorAll('.sub-standar-picker-wrap');
    pickers.forEach(picker => {
        const key = picker.getAttribute('data-picker-key') || picker.id.replace('picker_wrap_', '');
        const inputName = picker.getAttribute('data-input-name') || '';
        updateSubStandarPickerOptions(key, newBidangId, inputName, explicitSchemaMode);
    });
}

function handleSubStandarCheckChange(uniqueKey, checkbox, subId, subCode, subName, tooltipText = '') {
    const container = document.getElementById(`badges_container_${uniqueKey}`);
    if (!container) return;
    const placeholder = container.querySelector('.no-sub-placeholder');
    if (placeholder) placeholder.remove();

    const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
    const is2026 = wrap && wrap.getAttribute('data-schema-mode') === '2026';

    const existingBadge = document.getElementById(`badge_${uniqueKey}_${subId}`);
    if (checkbox.checked) {
        if (!existingBadge) {
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 border shadow-2xs me-1 mb-1 text-wrap text-start lh-sm';
            badge.style.cssText = is2026
                ? 'background: #EEF2FF; color: #3730A3; border-color: #C7D2FE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;'
                : 'background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE !important; font-size: 0.78rem; font-weight: 600; max-width: 100%; word-break: break-word;';
            badge.id = `badge_${uniqueKey}_${subId}`;
            badge.title = tooltipText || subName;
            badge.innerHTML = is2026
                ? `<i class="fas fa-list-check opacity-75 flex-shrink-0" style="font-size: 0.7rem; color:#4F46E5 !important;"></i><span>${escapeHtml(subName)}</span><i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" onclick="removeSubStandarTag('${uniqueKey}', ${subId})" title="Hapus butir standar ini"></i>`
                : `<i class="fas fa-bookmark text-primary opacity-75 flex-shrink-0" style="font-size: 0.7rem;"></i><span>${escapeHtml(subName)}</span><i class="fas fa-xmark cursor-pointer text-muted hover-danger ms-1 flex-shrink-0" onclick="removeSubStandarTag('${uniqueKey}', ${subId})" title="Hapus standar ini"></i>`;
            container.appendChild(badge);
        }
    } else {
        if (existingBadge) existingBadge.remove();
        if (container.querySelectorAll('.badge').length === 0) {
            container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
        }
    }
}

function removeSubStandarTag(uniqueKey, subId) {
    const badge = document.getElementById(`badge_${uniqueKey}_${subId}`);
    if (badge) badge.remove();
    const checkbox = document.querySelector(`#options_list_${uniqueKey} input[value="${subId}"]`);
    if (checkbox) {
        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
    }
    const container = document.getElementById(`badges_container_${uniqueKey}`);
    if (container && container.querySelectorAll('.badge').length === 0) {
        container.innerHTML = '<span class="text-muted fst-italic no-sub-placeholder" style="font-size: 0.78rem;">Belum ada standar dipilih (Bisa pilih 1 atau lebih)</span>';
    }
}

function applyPickerFilters(uniqueKey) {
    const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
    if (!wrap) return;
    const activeGroup = wrap.getAttribute('data-active-group') || 'all';
    const searchInput = wrap.querySelector('.picker-search-input');
    const query = (searchInput ? searchInput.value : '').toLowerCase().trim();

    const headers = document.querySelectorAll(`#options_list_${uniqueKey} .sub-group-header, #options_list_${uniqueKey} .sub-topic-header`);
    headers.forEach(h => {
        const gId = h.getAttribute('data-group-id') || '';
        const groupMatch = (activeGroup === 'all' || gId === activeGroup);
        h.style.display = (groupMatch && query === '') ? '' : 'none';
    });

    const items = document.querySelectorAll(`#options_list_${uniqueKey} .sub-option-item`);
    items.forEach(item => {
        const gId = item.getAttribute('data-group-id') || '';
        const text = item.getAttribute('data-search-text') || '';
        const groupMatch = (activeGroup === 'all' || !gId || gId === activeGroup);
        const queryMatch = (query === '' || text.includes(query));
        item.style.display = (groupMatch && queryMatch) ? 'flex' : 'none';
    });
}

function filterSubStandarList(uniqueKey, query) {
    applyPickerFilters(uniqueKey);
}

window.filterSubStandarGroup = function(uniqueKey, groupId, btnEl) {
    const wrap = document.getElementById(`picker_wrap_${uniqueKey}`);
    if (!wrap) return;
    wrap.setAttribute('data-active-group', groupId || 'all');

    const pillsWrap = document.getElementById(`group_pills_${uniqueKey}`);
    if (pillsWrap) {
        pillsWrap.querySelectorAll('button').forEach(b => {
            b.classList.remove('btn-primary', 'active');
            b.classList.add('btn-outline-secondary');
        });
        if (btnEl) {
            btnEl.classList.remove('btn-outline-secondary');
            btnEl.classList.add('btn-primary', 'active');
        }
    }
    applyPickerFilters(uniqueKey);
};

window.isNewStandarPeriodJS = function(taOrDateStr) {
    if (!taOrDateStr) return false;
    const s = String(taOrDateStr).trim();
    const mTa = s.match(/^(\d{4})\/\d{4}$/);
    if (mTa) return parseInt(mTa[1], 10) >= 2026;
    const mDate = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (mDate) {
        const y = parseInt(mDate[1], 10);
        const mo = parseInt(mDate[2], 10);
        const startYear = (mo >= 9) ? y : (y - 1);
        return startYear >= 2026;
    }
    return false;
};

window.buildBidangOrStandarOptionsHtml = function(schemaMode, selectedId = '', legacyFallbackOption = null) {
    const is2026 = (schemaMode === '2026');
    const placeholder = is2026 ? '-- Pilih Standar Utama --' : '-- Pilih Bidang --';
    let html = `<option value="">${placeholder}</option>`;
    const list = is2026
        ? ((typeof STANDAR_2026_DATA !== 'undefined' && Array.isArray(STANDAR_2026_DATA)) ? STANDAR_2026_DATA : [])
        : ((typeof BIDANGS_DATA !== 'undefined' && Array.isArray(BIDANGS_DATA)) ? BIDANGS_DATA : []);
    list.forEach(item => {
        const sel = (String(selectedId) === String(item.id)) ? 'selected' : '';
        const versi = is2026 ? '2026' : 'legacy';
        html += `<option value="${item.id}" data-versi="${versi}" ${sel}>${escapeHtml(item.nama_bidang)}</option>`;
    });
    if (legacyFallbackOption && legacyFallbackOption.id) {
        const sel = (String(selectedId) === String(legacyFallbackOption.id)) ? 'selected' : '';
        html += `<optgroup label="Bidang Skema Lama (Terpasang Saat Ini)">`;
        html += `<option value="${legacyFallbackOption.id}" data-versi="legacy" ${sel}>${escapeHtml(legacyFallbackOption.nama_bidang)} (Skema Lama)</option>`;
        html += `</optgroup>`;
    }
    return html;
};

/**
 * Sinkronkan opsi dropdown filter Bidang/Standar (data-versi="2026|legacy") saat Tahun Akademik berubah
 */
window.syncStandarFilterByTahun = function(tahunVal, bidangSelectEl) {
    if (!bidangSelectEl) return false;
    const ta = String(tahunVal || '').trim();
    const mode = (ta !== '' && ta.toLowerCase() !== 'semua')
        ? (window.isNewStandarPeriodJS(ta) ? '2026' : 'legacy')
        : 'all';

    // Update label default option ""
    const allOpt = bidangSelectEl.querySelector('option[value=""]');
    if (allOpt) {
        const lbl = mode === '2026'
            ? (allOpt.getAttribute('data-all-label-2026') || 'Semua Standar (2026+)')
            : (mode === 'legacy'
                ? (allOpt.getAttribute('data-all-label-legacy') || 'Semua Bidang')
                : (allOpt.getAttribute('data-all-label-both') || 'Semua Bidang / Standar'));
        allOpt.textContent = lbl;
    }

    // Tampilkan/sembunyikan optgroup & option berdasarkan versi skema
    bidangSelectEl.querySelectorAll('optgroup[data-versi-group]').forEach(grp => {
        const gVer = grp.getAttribute('data-versi-group');
        const hideGrp = (mode !== 'all' && gVer !== mode);
        grp.hidden = hideGrp;
        grp.disabled = hideGrp;
        grp.querySelectorAll('option').forEach(o => {
            o.hidden = hideGrp;
            o.disabled = hideGrp;
        });
    });

    bidangSelectEl.querySelectorAll('option[data-versi]').forEach(opt => {
        const oVer = opt.getAttribute('data-versi');
        const hideOpt = (mode !== 'all' && oVer !== mode);
        opt.hidden = hideOpt;
        opt.disabled = hideOpt;
    });

    // Jika pilihan aktif ternyata berasal dari skema yang tersembunyi, reset ke "" dan beri tahu pemanggil
    const curVal = bidangSelectEl.value;
    if (curVal !== '' && mode !== 'all') {
        const selOpt = bidangSelectEl.querySelector(`option[value="${CSS.escape ? CSS.escape(curVal) : curVal}"]`);
        if (selOpt && (selOpt.hidden || selOpt.disabled || (selOpt.getAttribute('data-versi') && selOpt.getAttribute('data-versi') !== mode))) {
            bidangSelectEl.value = '';
            return true;
        }
    }
    return false;
};

/**
 * Menyaring berkas sementara MS Office (~$*), LibreOffice (.~lock.*), dan berkas sampah sistem
 * sebelum dimasukkan ke daftar lampiran pada formulir unggah dokumen.
 */
window.filterAllowedUploadFiles = function(fileList) {
    const files = Array.from(fileList || []);
    const accepted = [];
    const rejectedNames = [];
    const blockedExts = new Set(['tmp', 'temp', 'bak', 'crdownload', 'part', 'swp', 'lnk', 'exe', 'bat', 'cmd', 'sh', 'php', 'phtml', 'msi', 'dll']);
    const junkExact = new Set(['thumbs.db', '.ds_store', 'desktop.ini', '__macosx']);
    const zipOfficeExts = new Set(['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp']);

    files.forEach(f => {
        const rawName = String((f && f.name) || '').trim();
        const baseName = rawName.split(/[\\/]/).pop() || rawName;
        const lowerName = baseName.toLowerCase();
        const ext = lowerName.includes('.') ? lowerName.split('.').pop() : '';
        const isOfficeLock = baseName.startsWith('~$') || lowerName.startsWith('.~lock.');
        const isTinyBrokenOffice = zipOfficeExts.has(ext) && typeof f.size === 'number' && f.size > 0 && f.size < 300;

        if (!baseName || isOfficeLock || junkExact.has(lowerName) || blockedExts.has(ext) || isTinyBrokenOffice) {
            rejectedNames.push(baseName || '(berkas tanpa nama)');
        } else {
            accepted.push(f);
        }
    });

    if (rejectedNames.length > 0) {
        const listText = rejectedNames.slice(0, 5).join(', ') + (rejectedNames.length > 5 ? ` (+${rejectedNames.length - 5} lainnya)` : '');
        const msg = `Berkas berikut ditolak karena merupakan file sementara/kunci MS Office (~$...) atau format tidak didukung:\n${listText}\n\nPilih file dokumen asli yang tidak diawali ~$ dan berukuran normal.`;
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'warning',
                title: 'File Sementara / Rusak Ditolak',
                text: msg,
                confirmButtonText: 'Mengerti'
            });
        } else {
            alert(msg);
        }
    }

    return accepted;
};
