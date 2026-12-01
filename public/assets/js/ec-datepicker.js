/**
 * Lightweight Ethiopian Calendar (E.C.) Date Picker
 * Auto-attaches to any <input data-ec-datepicker="1"> element.
 * Outputs YYYY-MM-DD in Ethiopian Calendar.
 */
(function () {
    'use strict';

    const MONTHS_AM = [
        'መስከረም', 'ጥቅምት', 'ኅዳር', 'ታኅሣሥ', 'ጥር', 'የካቲት',
        'መጋቢት', 'ሚያዝያ', 'ግንቦት', 'ሰኔ', 'ሐምሌ', 'ነሐሴ', 'ጳጉሜ'
    ];
    const MONTHS_EN = [
        'Meskerem', 'Tikimt', 'Hidar', 'Tahsas', 'Tir', 'Yekatit',
        'Megabit', 'Miazia', 'Ginbot', 'Sene', 'Hamle', 'Nehase', 'Pagume'
    ];
    const DAYS_AM = ['እሑድ', 'ሰኞ', 'ማክሰ', 'ረቡዕ', 'ሐሙስ', 'ዓርብ', 'ቅዳሜ'];
    const DAYS_EN = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

    function ethiopicToJDN(year, month, day) {
        const ERA = 1723856;
        return (ERA + 365) + 365 * (year - 1) + Math.floor(year / 4) + 30 * (month - 1) + day - 1;
    }

    function gregorianToJDN(year, month, day) {
        const a = Math.floor((14 - month) / 12);
        const y = year + 4800 - a;
        const m = month + 12 * a - 3;
        return day + Math.floor((153 * m + 2) / 5) + 365 * y + Math.floor(y / 4) - Math.floor(y / 100) + Math.floor(y / 400) - 32045;
    }

    function jdnToEthiopic(jdn) {
        const r = (jdn - 1723856) % 1461;
        const n = (r % 365) + 365 * Math.floor(r / 1460);
        const year = 4 * Math.floor((jdn - 1723856) / 1461) + Math.floor(r / 365) - Math.floor(r / 1460);
        const month = Math.floor(n / 30) + 1;
        const day = (n % 30) + 1;
        return { year, month, day };
    }

    function getTodayEth() {
        const now = new Date();
        return jdnToEthiopic(gregorianToJDN(now.getFullYear(), now.getMonth() + 1, now.getDate()));
    }

    function daysInEthMonth(year, month) {
        if (month < 13) return 30;
        return (year % 4 === 3) ? 6 : 5;
    }

    function formatEth(y, m, d) {
        return `${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    function parseEth(val) {
        const m = String(val || '').trim().match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/);
        if (!m) return null;
        const year = parseInt(m[1], 10);
        const month = parseInt(m[2], 10);
        const day = parseInt(m[3], 10);
        if (month < 1 || month > 13 || day < 1 || day > daysInEthMonth(year, month)) return null;
        return { year, month, day };
    }

    function injectStyles() {
        if (document.getElementById('ecDatepickerStyles')) return;
        const style = document.createElement('style');
        style.id = 'ecDatepickerStyles';
        style.textContent = `
            .ec-dp-popup {
                position: fixed;
                z-index: 2060;
                width: 280px;
                background: #fff;
                border: 1px solid #d7c3a3;
                border-radius: 10px;
                box-shadow: 0 12px 30px rgba(0,0,0,0.18);
                padding: 10px;
                font-family: inherit;
                display: none;
                user-select: none;
            }
            .ec-dp-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 4px;
                margin-bottom: 8px;
                padding-bottom: 6px;
                border-bottom: 1px solid #f0e4d2;
            }
            .ec-dp-nav {
                border: 1px solid #e2d3bc;
                background: #fdf9f0;
                color: #5D4037;
                border-radius: 6px;
                width: 28px;
                height: 28px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                font-weight: 700;
            }
            .ec-dp-nav:hover { background: #E6C98E; }
            .ec-dp-select {
                border: 1px solid #e2d3bc;
                border-radius: 6px;
                padding: 2px 4px;
                font-size: 12.5px;
                font-weight: 600;
                color: #4a332b;
                background: #fff;
            }
            .ec-dp-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 2px;
                text-align: center;
            }
            .ec-dp-dow {
                font-size: 11px;
                font-weight: 700;
                color: #8B4513;
                padding: 4px 0;
            }
            .ec-dp-day {
                font-size: 12.5px;
                padding: 5px 0;
                border-radius: 6px;
                cursor: pointer;
                color: #333;
            }
            .ec-dp-day:hover { background: #f6ead6; }
            .ec-dp-day.is-today { border: 1px solid #8B4513; font-weight: 700; color: #8B4513; }
            .ec-dp-day.is-selected { background: #8B4513; color: #fff; font-weight: 700; }
            .ec-dp-footer {
                display: flex;
                justify-content: space-between;
                margin-top: 8px;
                padding-top: 6px;
                border-top: 1px solid #f0e4d2;
            }
            .ec-dp-btn {
                border: none;
                background: #fdf9f0;
                color: #5D4037;
                font-size: 11.5px;
                font-weight: 600;
                padding: 4px 10px;
                border-radius: 6px;
                cursor: pointer;
            }
            .ec-dp-btn:hover { background: #E6C98E; }
            .ec-dp-wrap { position: relative; display: flex; align-items: center; }
            .ec-dp-wrap input { padding-right: 30px !important; }
            .ec-dp-trigger {
                position: absolute;
                right: 8px;
                background: transparent;
                border: none;
                color: #8B4513;
                cursor: pointer;
                padding: 0;
                line-height: 1;
                font-size: 14px;
            }
        `;
        document.head.appendChild(style);
    }

    let popup = null;
    let activeInput = null;
    let viewYear = 2019;
    let viewMonth = 1;

    function ensurePopup() {
        if (popup) return popup;
        injectStyles();
        popup = document.createElement('div');
        popup.className = 'ec-dp-popup';
        popup.id = 'ecDatepickerPopup';
        popup.addEventListener('mousedown', (e) => e.stopPropagation());
        document.body.appendChild(popup);
        return popup;
    }

    function render() {
        if (!popup || !activeInput) return;
        const isEn = (document.documentElement.lang === 'en') || (window.IS_EN === true);
        const months = isEn ? MONTHS_EN : MONTHS_AM;
        const days = isEn ? DAYS_EN : DAYS_AM;
        const today = getTodayEth();
        const selected = parseEth(activeInput.value);

        const maxDay = daysInEthMonth(viewYear, viewMonth);
        const firstDow = (ethiopicToJDN(viewYear, viewMonth, 1) + 1) % 7;

        let monthOpts = '';
        for (let m = 1; m <= 13; m++) {
            monthOpts += `<option value="${m}" ${m === viewMonth ? 'selected' : ''}>${months[m - 1]}</option>`;
        }

        let yearOpts = '';
        const minY = Math.min(viewYear - 5, today.year - 20);
        const maxY = Math.max(viewYear + 5, today.year + 10);
        for (let y = minY; y <= maxY; y++) {
            yearOpts += `<option value="${y}" ${y === viewYear ? 'selected' : ''}>${y}</option>`;
        }

        let gridHtml = days.map(d => `<div class="ec-dp-dow">${d}</div>`).join('');
        for (let i = 0; i < firstDow; i++) {
            gridHtml += `<div></div>`;
        }
        for (let d = 1; d <= maxDay; d++) {
            const isToday = (today.year === viewYear && today.month === viewMonth && today.day === d);
            const isSel = selected && (selected.year === viewYear && selected.month === viewMonth && selected.day === d);
            const cls = ['ec-dp-day', isToday ? 'is-today' : '', isSel ? 'is-selected' : ''].filter(Boolean).join(' ');
            gridHtml += `<div class="${cls}" data-day="${d}">${d}</div>`;
        }

        popup.innerHTML = `
            <div class="ec-dp-header">
                <button type="button" class="ec-dp-nav" data-nav="-1">&lsaquo;</button>
                <div style="display:flex;gap:4px;align-items:center;">
                    <select class="ec-dp-select" data-role="month">${monthOpts}</select>
                    <select class="ec-dp-select" data-role="year">${yearOpts}</select>
                </div>
                <button type="button" class="ec-dp-nav" data-nav="1">&rsaquo;</button>
            </div>
            <div class="ec-dp-grid">${gridHtml}</div>
            <div class="ec-dp-footer">
                <button type="button" class="ec-dp-btn" data-act="today">${isEn ? 'Today (E.C.)' : 'ዛሬ (ዓ.ም)'}</button>
                <button type="button" class="ec-dp-btn" data-act="clear">${isEn ? 'Clear' : 'አጽዳ'}</button>
            </div>
        `;

        popup.querySelectorAll('[data-nav]').forEach(btn => {
            btn.addEventListener('click', () => {
                const delta = parseInt(btn.getAttribute('data-nav'), 10);
                viewMonth += delta;
                if (viewMonth < 1) { viewMonth = 13; viewYear--; }
                if (viewMonth > 13) { viewMonth = 1; viewYear++; }
                render();
            });
        });
        popup.querySelector('[data-role="month"]').addEventListener('change', (e) => {
            viewMonth = parseInt(e.target.value, 10);
            render();
        });
        popup.querySelector('[data-role="year"]').addEventListener('change', (e) => {
            viewYear = parseInt(e.target.value, 10);
            render();
        });
        popup.querySelectorAll('[data-day]').forEach(cell => {
            cell.addEventListener('click', () => {
                const d = parseInt(cell.getAttribute('data-day'), 10);
                activeInput.value = formatEth(viewYear, viewMonth, d);
                activeInput.dispatchEvent(new Event('input', { bubbles: true }));
                activeInput.dispatchEvent(new Event('change', { bubbles: true }));
                closePopup();
            });
        });
        popup.querySelector('[data-act="today"]').addEventListener('click', () => {
            const t = getTodayEth();
            activeInput.value = formatEth(t.year, t.month, t.day);
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeInput.dispatchEvent(new Event('change', { bubbles: true }));
            closePopup();
        });
        popup.querySelector('[data-act="clear"]').addEventListener('click', () => {
            activeInput.value = '';
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeInput.dispatchEvent(new Event('change', { bubbles: true }));
            closePopup();
        });
    }

    function positionPopup(input) {
        const rect = input.getBoundingClientRect();
        const popW = 280;
        const popH = 290;
        let top = rect.bottom + 4;
        if (top + popH > window.innerHeight - 10) {
            top = Math.max(10, rect.top - popH - 4);
        }
        let left = rect.left;
        if (left + popW > window.innerWidth - 10) {
            left = Math.max(10, window.innerWidth - popW - 10);
        }
        popup.style.top = `${top}px`;
        popup.style.left = `${left}px`;
    }

    function openPopup(input) {
        ensurePopup();
        activeInput = input;
        const parsed = parseEth(input.value) || getTodayEth();
        viewYear = parsed.year;
        viewMonth = parsed.month;
        render();
        popup.style.display = 'block';
        positionPopup(input);
    }

    function closePopup() {
        if (popup) popup.style.display = 'none';
        activeInput = null;
    }

    function attachInput(input) {
        if (input.dataset.ecBound === '1') return;
        input.dataset.ecBound = '1';

        const wrap = document.createElement('div');
        wrap.className = 'ec-dp-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ec-dp-trigger';
        btn.title = 'Ethiopian Calendar (E.C.)';
        btn.innerHTML = '<i class="bi bi-calendar3"></i>';
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (activeInput === input && popup && popup.style.display === 'block') {
                closePopup();
            } else {
                openPopup(input);
            }
        });
        wrap.appendChild(btn);

        input.addEventListener('focus', () => openPopup(input));
        input.addEventListener('click', (e) => {
            e.stopPropagation();
            openPopup(input);
        });
    }

    function initAll() {
        document.querySelectorAll('input[data-ec-datepicker="1"]').forEach(attachInput);
    }

    document.addEventListener('mousedown', (e) => {
        if (!popup || popup.style.display !== 'block') return;
        if (activeInput && (e.target === activeInput || e.target.closest('.ec-dp-wrap') || e.target.closest('#ecDatepickerPopup'))) {
            return;
        }
        closePopup();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    window.EcDatePicker = { initAll, openPopup, closePopup };
})();
