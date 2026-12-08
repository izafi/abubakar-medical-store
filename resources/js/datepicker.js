/**
 * Global Custom Calendar Picker (Compact, Viewport-Clamped, Matches Reference 1-to-1)
 * Automatically upgrades every <input type="date"> across the app with:
 * - Compact 232px width & 5-week adaptive grid (no wasted trailing week)
 * - Month & Year dropdowns + < / > navigation arrows
 * - Rounded green selected date highlight (#1C9A58)
 * - Clear & Done footer actions
 * - Smart horizontal & vertical viewport clamping (never overflows off-screen)
 * - Full Alpine.js x-model compatibility (dispatches input & change events)
 */

const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

function parseIsoDate(str) {
    if (!str || typeof str !== 'string') return null;
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(str.trim());
    if (!m) return null;
    const y = Number(m[1]);
    const mo = Number(m[2]) - 1;
    const d = Number(m[3]);
    const dt = new Date(y, mo, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo || dt.getDate() !== d) return null;
    return dt;
}

function toIsoDate(year, monthIndex, day) {
    const y = String(year).padStart(4, '0');
    const m = String(monthIndex + 1).padStart(2, '0');
    const d = String(day).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function initGlobalDatePicker() {
    if (typeof document === 'undefined' || window.__abmDatePickerInitialized) return;
    window.__abmDatePickerInitialized = true;

    let activeInput = null;
    let viewYear = new Date().getFullYear();
    let viewMonth = new Date().getMonth();
    let selectedIso = '';

    const POP_WIDTH = 232;

    const popover = document.createElement('div');
    popover.id = 'abm-custom-datepicker';
    popover.setAttribute('role', 'dialog');
    popover.setAttribute('aria-label', 'Date Picker');
    popover.style.cssText =
        `position:fixed;z-index:9999;display:none;width:${POP_WIDTH}px;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 16px 32px -10px rgba(15,23,42,0.18),0 4px 10px rgba(15,23,42,0.06);padding:10px;font-family:"Plus Jakarta Sans",sans-serif;user-select:none;`;
    document.body.appendChild(popover);

    // Prevent clicks/taps inside the calendar (including Month/Year dropdowns)
    // from bubbling to window/document and triggering Alpine @click.outside on modals!
    ['click', 'mousedown', 'pointerdown', 'mouseup'].forEach((evt) => {
        popover.addEventListener(evt, (e) => e.stopPropagation());
    });

    function positionPopover() {
        if (!activeInput || popover.style.display === 'none') return;
        if (!activeInput.isConnected || activeInput.offsetParent === null) {
            close();
            return;
        }
        const rect = activeInput.getBoundingClientRect();
        const popW = POP_WIDTH;
        const popH = popover.offsetHeight || 256;
        const margin = 12;

        // If input is on the right half of the viewport, align right edge with input's right edge
        let left = rect.left > window.innerWidth / 2 ? rect.right - popW : rect.left;
        if (left + popW > window.innerWidth - margin) {
            left = window.innerWidth - popW - margin;
        }
        if (left < margin) {
            left = margin;
        }

        // Flip vertically above input if not enough room below
        const spaceBelow = window.innerHeight - rect.bottom;
        const spaceAbove = rect.top;
        let top;
        if (spaceBelow >= popH + 8) {
            top = rect.bottom + 5;
        } else if (spaceAbove >= popH + 8) {
            top = rect.top - popH - 5;
        } else {
            top = Math.max(margin, Math.min(rect.bottom + 5, window.innerHeight - popH - margin));
        }

        popover.style.left = `${Math.round(left)}px`;
        popover.style.top = `${Math.round(top)}px`;
    }

    function applyValueToInput(iso) {
        if (!activeInput) return;
        selectedIso = iso;
        activeInput.value = iso;
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
        activeInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function render() {
        const today = new Date();
        const todayIso = toIsoDate(today.getFullYear(), today.getMonth(), today.getDate());

        const firstDayOfMonth = new Date(viewYear, viewMonth, 1).getDay();
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();

        const totalNeeded = firstDayOfMonth + daysInMonth;
        const totalCells = totalNeeded <= 35 ? 35 : 42;

        const cells = [];
        for (let i = firstDayOfMonth - 1; i >= 0; i--) {
            const d = daysInPrevMonth - i;
            const prevMonth = viewMonth === 0 ? 11 : viewMonth - 1;
            const prevYear = viewMonth === 0 ? viewYear - 1 : viewYear;
            cells.push({ day: d, iso: toIsoDate(prevYear, prevMonth, d), inMonth: false });
        }
        for (let d = 1; d <= daysInMonth; d++) {
            cells.push({ day: d, iso: toIsoDate(viewYear, viewMonth, d), inMonth: true });
        }
        let nextDay = 1;
        while (cells.length < totalCells) {
            const nextMonth = viewMonth === 11 ? 0 : viewMonth + 1;
            const nextYear = viewMonth === 11 ? viewYear + 1 : viewYear;
            cells.push({ day: nextDay, iso: toIsoDate(nextYear, nextMonth, nextDay), inMonth: false });
            nextDay++;
        }

        const minYear = Math.min(2020, viewYear - 5);
        const maxYear = Math.max(2036, viewYear + 10);
        const yearOptions = [];
        for (let y = minYear; y <= maxYear; y++) {
            yearOptions.push(`<option value="${y}" ${y === viewYear ? 'selected' : ''}>${y}</option>`);
        }

        const monthOptions = MONTHS.map(
            (name, idx) => `<option value="${idx}" ${idx === viewMonth ? 'selected' : ''}>${name}</option>`
        ).join('');

        const weekdayHtml = WEEKDAYS.map(
            (w) =>
                `<div style="font-size:10px;font-weight:700;color:#64748b;text-align:center;padding:3px 0;">${w}</div>`
        ).join('');

        const daysHtml = cells
            .map((cell) => {
                const isSelected = cell.iso === selectedIso;
                const isToday = cell.iso === todayIso;

                let style =
                    'height:26px;border-radius:7px;font-size:11px;font-weight:600;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 120ms;';
                if (isSelected) {
                    style += 'background:#1C9A58;color:#ffffff;font-weight:800;box-shadow:0 2px 5px rgba(28,154,88,0.35);';
                } else if (!cell.inMonth) {
                    style += 'background:transparent;color:#cbd5e1;';
                } else if (isToday) {
                    style += 'background:#ecfdf5;color:#1C9A58;font-weight:800;box-shadow:inset 0 0 0 1px #a7f3d0;';
                } else {
                    style += 'background:transparent;color:#0f172a;';
                }

                return `<button type="button" data-dp-iso="${cell.iso}" style="${style}">${cell.day}</button>`;
            })
            .join('');

        popover.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:space-between;gap:4px;padding-bottom:8px;border-bottom:1px solid #f1f5f9;">
                <button type="button" data-dp-prev aria-label="Previous month" style="width:24px;height:24px;border-radius:7px;border:0;background:transparent;color:#334155;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;">&lsaquo;</button>
                <div style="display:flex;align-items:center;gap:4px;flex:1;justify-content:center;">
                    <select data-dp-month style="height:24px;padding:0 5px;border-radius:7px;border:1px solid #e2e8f0;background:#ffffff;color:#000000;font-size:11px;font-weight:700;cursor:pointer;outline:none;">${monthOptions}</select>
                    <select data-dp-year style="height:24px;padding:0 5px;border-radius:7px;border:1px solid #e2e8f0;background:#ffffff;color:#000000;font-size:11px;font-weight:700;cursor:pointer;outline:none;">${yearOptions.join('')}</select>
                </div>
                <button type="button" data-dp-next aria-label="Next month" style="width:24px;height:24px;border-radius:7px;border:0;background:transparent;color:#334155;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;">&rsaquo;</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr);margin-top:6px;">${weekdayHtml}</div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;margin-top:2px;">${daysHtml}</div>
            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:8px;margin-top:8px;border-top:1px solid #f1f5f9;">
                <button type="button" data-dp-clear style="background:transparent;border:0;color:#475569;font-size:11px;font-weight:700;padding:3px 6px;border-radius:7px;cursor:pointer;">Clear</button>
                <button type="button" data-dp-done style="background:#ecfdf5;border:1px solid #d1fae5;color:#1C9A58;font-size:11px;font-weight:800;padding:4px 12px;border-radius:8px;cursor:pointer;">Done</button>
            </div>
        `;

        popover.querySelector('[data-dp-prev]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (viewMonth === 0) {
                viewMonth = 11;
                viewYear--;
            } else {
                viewMonth--;
            }
            render();
        });

        popover.querySelector('[data-dp-next]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (viewMonth === 11) {
                viewMonth = 0;
                viewYear++;
            } else {
                viewMonth++;
            }
            render();
        });

        popover.querySelector('[data-dp-month]')?.addEventListener('change', (e) => {
            e.stopPropagation();
            viewMonth = Number(e.target.value);
            render();
        });

        popover.querySelector('[data-dp-year]')?.addEventListener('change', (e) => {
            e.stopPropagation();
            viewYear = Number(e.target.value);
            render();
        });

        popover.querySelectorAll('[data-dp-iso]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const iso = btn.getAttribute('data-dp-iso');
                if (iso) {
                    const parsed = parseIsoDate(iso);
                    if (parsed) {
                        viewYear = parsed.getFullYear();
                        viewMonth = parsed.getMonth();
                    }
                    applyValueToInput(iso);
                    render();
                }
            });
        });

        popover.querySelector('[data-dp-clear]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            applyValueToInput('');
            render();
        });

        popover.querySelector('[data-dp-done]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            close();
        });

        positionPopover();
    }

    function openForInput(input) {
        if (!input || input.disabled || input.readOnly) return;
        activeInput = input;
        const parsed = parseIsoDate(input.value) || new Date();
        viewYear = parsed.getFullYear();
        viewMonth = parsed.getMonth();
        selectedIso = parseIsoDate(input.value) ? input.value.slice(0, 10) : '';

        popover.style.display = 'block';
        render();
    }

    function close() {
        popover.style.display = 'none';
        activeInput = null;
    }

    document.addEventListener(
        'click',
        (e) => {
            const target = e.target;
            if (target instanceof HTMLInputElement && target.type === 'date' && !target.disabled && !target.readOnly) {
                e.preventDefault();
                openForInput(target);
                return;
            }
            if (popover.style.display === 'block' && !popover.contains(target)) {
                close();
            }
        },
        true
    );

    document.addEventListener(
        'mousedown',
        (e) => {
            const target = e.target;
            if (target instanceof HTMLInputElement && target.type === 'date' && !target.disabled && !target.readOnly) {
                e.preventDefault();
                target.focus();
                openForInput(target);
            }
        },
        true
    );

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && popover.style.display === 'block') {
            e.stopPropagation();
            close();
        }
    });

    window.addEventListener('resize', positionPopover, { passive: true });
    window.addEventListener('scroll', positionPopover, true);
}
