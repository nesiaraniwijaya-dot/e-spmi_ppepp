/**
 * Shared Academic Year Formatting & Custom Date Range Helpers
 * SPMI PPEPP (SISTA 2) UNIKA Soegijapranata
 */
(function (global) {
    if (global.__ACADEMIC_YEAR_HELPER_INIT__) {
        return;
    }
    global.__ACADEMIC_YEAR_HELPER_INIT__ = true;

    global.autoPairTahunAkademik = function (input, event) {
        if (!input) return;

        if (event && (
            event.inputType === 'deleteContentBackward' ||
            event.inputType === 'deleteContentForward' ||
            event.key === 'Backspace' ||
            event.key === 'Delete'
        )) {
            return;
        }

        const val = (input.value || '').trim();
        if (!val) return;

        let formatted = null;

        if (/^\d{4}$/.test(val)) {
            const y1 = parseInt(val, 10);
            if (y1 >= 1990 && y1 <= 2099) {
                formatted = y1 + '/' + (y1 + 1);
            }
        } else if (/^(\d{4})[\/-]$/.test(val)) {
            const y1 = parseInt(val.substring(0, 4), 10);
            if (y1 >= 1990 && y1 <= 2099) {
                formatted = y1 + '/' + (y1 + 1);
            }
        } else if (/^(\d{4})-(\d{4})$/.test(val)) {
            const m = val.match(/^(\d{4})-(\d{4})$/);
            formatted = m[1] + '/' + m[2];
        } else if (/^(\d{4})[\/-](\d{2})$/.test(val)) {
            const m = val.match(/^(\d{4})[\/-](\d{2})$/);
            const century = m[1].substring(0, 2);
            formatted = m[1] + '/' + century + m[2];
        } else if (/^(\d{4})\/(\d{4})$/.test(val)) {
            const m = val.match(/^(\d{4})\/(\d{4})$/);
            const y1 = parseInt(m[1], 10);
            const y2 = parseInt(m[2], 10);
            const selStart = (typeof input.selectionStart === 'number') ? input.selectionStart : 9;
            const isActiveEdit = !!(event && (event.type === 'input' || event.type === 'keyup' || event.type === 'paste'));
            if (y1 >= 1990 && y1 <= 2099 && y2 !== y1 + 1 && isActiveEdit && selStart <= 5) {
                formatted = y1 + '/' + (y1 + 1);
            }
        } else if (event && (event.type === 'blur' || event.type === 'focusout' || event.type === 'change')) {
            const match4 = val.match(/^(\d{4})/);
            if (match4) {
                const y1 = parseInt(match4[1], 10);
                if (y1 >= 1990 && y1 <= 2099) {
                    formatted = y1 + '/' + (y1 + 1);
                }
            }
        }

        if (formatted && formatted !== input.value) {
            const prevCaret = (typeof input.selectionStart === 'number') ? input.selectionStart : formatted.length;
            const hadFullPairBefore = /^\d{4}\/\d{4}$/.test(val);
            input.value = formatted;
            try {
                if (typeof input.setSelectionRange === 'function') {
                    const pos = (hadFullPairBefore && prevCaret <= 4) ? prevCaret : input.value.length;
                    input.setSelectionRange(pos, pos);
                }
            } catch (err) {}
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    };

    function extractYmd(dateStr) {
        if (!dateStr) return '';
        const clean = String(dateStr).trim();
        const m = clean.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (m) {
            return m[1] + '-' + m[2] + '-' + m[3];
        }
        const d = new Date(clean);
        if (isNaN(d.getTime())) return '';
        const y = d.getFullYear();
        const mo = String(d.getMonth() + 1).padStart(2, '0');
        const da = String(d.getDate()).padStart(2, '0');
        return y + '-' + mo + '-' + da;
    }

    /**
     * Hitung Tahun Akademik berdasarkan tanggal dokumen:
     * 1. Cek rentang tanggal_mulai s/d tanggal_selesai kustom dari pengaturan LPM
     *    (terurut tahun akademik terbaru terlebih dahulu bila ada irisan/overlap).
     * 2. Fallback ke aturan bawaan 1 September - 31 Agustus bila di luar rentang terdaftar.
     */
    global.calculateTahunAkademikFromDate = function (dateStr) {
        const ymd = extractYmd(dateStr);
        if (!ymd) return '';

        const ranges = Array.isArray(global.ACADEMIC_YEAR_RANGES) ? global.ACADEMIC_YEAR_RANGES : [];
        for (let i = 0; i < ranges.length; i++) {
            const r = ranges[i];
            if (!r || !r.tahun_akademik || !r.tanggal_mulai || !r.tanggal_selesai) continue;
            if (ymd >= r.tanggal_mulai && ymd <= r.tanggal_selesai) {
                return r.tahun_akademik;
            }
        }

        const parts = ymd.split('-');
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10);
        if (!isNaN(year) && !isNaN(month)) {
            return (month >= 9) ? (year + '/' + (year + 1)) : ((year - 1) + '/' + year);
        }
        return '';
    };

    function isTahunAkademikInput(el) {
        if (!el || el.tagName !== 'INPUT') return false;
        return el.classList.contains('input-tahun-akademik') ||
               el.id === 'tahun_akademik' ||
               (el.name && el.name.indexOf('tahun_akademik') !== -1);
    }

    ['input', 'keyup', 'focusout', 'change', 'paste'].forEach(function (evtName) {
        document.addEventListener(evtName, function (e) {
            const el = e.target;
            if (!isTahunAkademikInput(el)) return;
            global.autoPairTahunAkademik(el, e);
        });
    });
})(window);
