/**
 * Global Responsive Custom Select Popover (All Screen Sizes: Mobile, Tablet & Desktop)
 * Prevents native <select> dropdowns (e.g. Therapeutic Category, All Categories, Reports, etc.)
 * from overflowing out of the top/bottom/sides of the screen on ANY page or modal.
 *
 * - Strictly viewport-clamped horizontally and vertically (never leaves the screen)
 * - Smooth scrollable max-height capped inside available space below or above the trigger
 * - Keyboard accessible (ArrowUp / ArrowDown / Enter / Escape)
 * - Safe inside Alpine.js modals (stops propagation so @click.outside never closes modals)
 * - Full Alpine.js x-model / @change compatibility
 */

export function initMobileSelectEnhancer() {
    if (typeof document === 'undefined' || window.__abmMobileSelectInitialized) return;
    window.__abmMobileSelectInitialized = true;

    let activeSelect = null;
    let highlightedIdx = -1;

    const popover = document.createElement('div');
    popover.id = 'abm-custom-select-popover';
    popover.setAttribute('role', 'listbox');
    popover.style.cssText =
        'position:fixed;z-index:9998;display:none;background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 16px 32px -8px rgba(15,23,42,0.20),0 4px 10px rgba(15,23,42,0.08);overflow-y:auto;-webkit-overflow-scrolling:touch;padding:5px;font-family:"Plus Jakarta Sans",sans-serif;user-select:none;';
    document.body.appendChild(popover);

    // Prevent clicks/taps inside the select popover from closing parent Alpine modals
    ['click', 'mousedown', 'pointerdown', 'mouseup'].forEach((evt) => {
        popover.addEventListener(evt, (e) => e.stopPropagation());
    });

    function positionPopover() {
        if (!activeSelect || popover.style.display === 'none') return;
        if (!activeSelect.isConnected || activeSelect.offsetParent === null) {
            close();
            return;
        }

        const rect = activeSelect.getBoundingClientRect();
        const margin = 12;
        const maxWidth = Math.max(160, window.innerWidth - margin * 2);
        const popW = Math.min(Math.max(rect.width, 190), maxWidth);

        let left = rect.left;
        if (left + popW > window.innerWidth - margin) {
            left = window.innerWidth - popW - margin;
        }
        if (left < margin) {
            left = margin;
        }

        const spaceBelow = window.innerHeight - rect.bottom - margin;
        const spaceAbove = rect.top - margin;
        const maxDesiredH = 240;

        let top;
        let maxH;
        if (spaceBelow >= 150 || spaceBelow >= spaceAbove) {
            top = rect.bottom + 4;
            maxH = Math.max(100, Math.min(maxDesiredH, spaceBelow - 4));
        } else {
            maxH = Math.max(100, Math.min(maxDesiredH, spaceAbove - 4));
            top = Math.max(margin, rect.top - maxH - 4);
        }

        popover.style.left = `${Math.round(left)}px`;
        popover.style.top = `${Math.round(top)}px`;
        popover.style.width = `${Math.round(popW)}px`;
        popover.style.maxHeight = `${Math.round(maxH)}px`;
    }

    function selectOptionIndex(idx) {
        if (!activeSelect) return;
        const opt = activeSelect.options[idx];
        if (!opt || opt.disabled) return;
        activeSelect.selectedIndex = idx;
        activeSelect.value = opt.value;
        activeSelect.dispatchEvent(new Event('input', { bubbles: true }));
        activeSelect.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    }

    function updateHighlightStyles() {
        const buttons = popover.querySelectorAll('[data-opt-idx]');
        buttons.forEach((btn) => {
            const idx = Number(btn.getAttribute('data-opt-idx'));
            const isSelected = btn.getAttribute('aria-selected') === 'true';
            const isHovered = idx === highlightedIdx;
            if (isSelected) {
                btn.style.background = '#ecfdf5';
                btn.style.color = '#1C9A58';
            } else if (isHovered) {
                btn.style.background = '#f1f5f9';
                btn.style.color = '#000000';
            } else {
                btn.style.background = 'transparent';
                btn.style.color = '#000000';
            }
        });
    }

    function renderOptions() {
        if (!activeSelect) return;
        const options = Array.from(activeSelect.options || []);
        const currentVal = activeSelect.value;
        highlightedIdx = Math.max(0, activeSelect.selectedIndex);

        popover.innerHTML = '';

        options.forEach((opt, idx) => {
            if (opt.hidden) return;
            const isSelected = opt.value === currentVal;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.disabled = Boolean(opt.disabled);
            btn.setAttribute('role', 'option');
            btn.setAttribute('data-opt-idx', String(idx));
            btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            btn.style.cssText = [
                'width:100%',
                'text-align:left',
                'padding:7px 10px',
                'border-radius:8px',
                'border:0',
                'font-size:12px',
                'line-height:1.3',
                'display:flex',
                'align-items:center',
                'justify-content:space-between',
                'gap:8px',
                'cursor:pointer',
                'transition:background 100ms',
                isSelected
                    ? 'background:#ecfdf5;color:#1C9A58;font-weight:800;'
                    : 'background:transparent;color:#000000;font-weight:600;',
                opt.disabled ? 'opacity:0.45;cursor:not-allowed;' : '',
            ].join(';');

            const labelSpan = document.createElement('span');
            labelSpan.textContent = opt.textContent || opt.label || '';
            labelSpan.style.cssText = 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;';
            btn.appendChild(labelSpan);

            if (isSelected) {
                const check = document.createElement('span');
                check.textContent = '✓';
                check.style.cssText = 'font-weight:900;color:#1C9A58;flex-shrink:0;';
                btn.appendChild(check);
            }

            btn.addEventListener('mouseenter', () => {
                highlightedIdx = idx;
                updateHighlightStyles();
            });

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectOptionIndex(idx);
            });

            popover.appendChild(btn);
        });

        positionPopover();

        const selectedBtn = popover.querySelector('[aria-selected="true"]');
        if (selectedBtn) {
            selectedBtn.scrollIntoView({ block: 'nearest' });
        }
    }

    function shouldEnhance(el) {
        if (!(el instanceof HTMLSelectElement)) return false;
        if (el.disabled || el.multiple) return false;
        // Skip internal month/year selects inside our custom datepicker
        if (el.hasAttribute('data-dp-month') || el.hasAttribute('data-dp-year')) return false;
        return true;
    }

    function openForSelect(selectEl) {
        if (activeSelect === selectEl && popover.style.display === 'block') {
            close();
            return;
        }
        activeSelect = selectEl;
        popover.style.display = 'block';
        renderOptions();
    }

    function close() {
        popover.style.display = 'none';
        activeSelect = null;
        highlightedIdx = -1;
    }

    document.addEventListener(
        'mousedown',
        (e) => {
            const target = e.target;
            if (shouldEnhance(target)) {
                e.preventDefault();
                e.stopPropagation();
                target.focus();
                openForSelect(target);
            }
        },
        true
    );

    document.addEventListener(
        'click',
        (e) => {
            const target = e.target;
            if (shouldEnhance(target)) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }
            if (popover.style.display === 'block' && !popover.contains(target)) {
                close();
            }
        },
        true
    );

    document.addEventListener('keydown', (e) => {
        if (popover.style.display !== 'block' || !activeSelect) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            close();
            return;
        }

        const total = activeSelect.options.length;
        if (total === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightedIdx = (highlightedIdx + 1) % total;
            updateHighlightStyles();
            popover.querySelector(`[data-opt-idx="${highlightedIdx}"]`)?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightedIdx = (highlightedIdx - 1 + total) % total;
            updateHighlightStyles();
            popover.querySelector(`[data-opt-idx="${highlightedIdx}"]`)?.scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightedIdx >= 0) {
                selectOptionIndex(highlightedIdx);
            }
        }
    });

    window.addEventListener('resize', positionPopover, { passive: true });
    window.addEventListener('scroll', positionPopover, true);
}
