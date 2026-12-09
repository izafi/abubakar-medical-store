import apiClient, { formatters, alert } from './api';

export function registerInvoiceModalStore(Alpine) {
    Alpine.store('invoiceModal', {
        isOpen: false,
        invoice: null,
        printFormat: 'a4',

        open(invoiceData) {
            if (!invoiceData) return;
            this.invoice = invoiceData;
            this.isOpen = true;
            document.body.classList.add('invoice-modal-open');
            setTimeout(() => window.refreshLucideIcons?.(), 20);
        },

        close() {
            this.isOpen = false;
            this.invoice = null;
            document.body.classList.remove('invoice-modal-open');
        },

        print() {
            document.body.classList.add('invoice-modal-open');
            window.print();
        },

        formatPrice(val) {
            return formatters.formatCurrency(val);
        },

        formatDateTime(val) {
            return formatters.formatDateTime(val);
        },
    });
}

const PACK_TYPES = [
    'Tablet',
    'Capsule',
    'Syrup',
    'Injection',
    'Ointment',
    'Cream',
    'Gel',
    'Drops',
    'Inhaler',
    'Strip',
    'Box',
    'Other',
];

let rowUidCounter = 1;
const makeEmptyRow = () => ({
    uid: `pos-row-${rowUidCounter++}`,
    searchQuery: '',
    medicineId: '',
    medicineName: '',
    genericName: '',
    strength: '',
    batchId: '',
    batchNumber: '',
    expiryDate: '',
    pack: 'Tablet',
    pcs: 1,
    qty: 1,
    stock: 0,
    purchasePrice: 0,
    price: 0,
});

export function registerPosManager(Alpine) {
    Alpine.data('posManager', (initialCatalog = [], initialCategories = [], currentUser = null) => ({
        catalog: Array.isArray(initialCatalog) ? initialCatalog : [],
        categories: Array.isArray(initialCategories) ? initialCategories : [],
        currentUser,
        packTypes: PACK_TYPES,

        // Top Bill Header Fields
        buyers: ['Walk-in Customer'],
        selectedBuyer: 'Walk-in Customer',
        addingBuyer: false,
        newBuyerName: '',
        billDate: new Date().toISOString().slice(0, 10),
        note: '',

        // Line Rows
        rows: [makeEmptyRow()],

        // Viewport-Clamped Autocomplete Dropdown State
        activeRowIdx: null,
        activeInputEl: null,
        highlightedIdx: 0,
        dropdownOpen: false,
        dropdownStyle: '',

        // Payment Panel State
        discountValue: '',
        discountMode: 'percent', // 'percent' | 'amount'
        paymentMethod: 'Cash', // 'Cash' | 'Card' | 'JazzCash' | 'EasyPaisa' | 'Bank Transfer'
        paymentMethods: ['Cash', 'Card', 'JazzCash', 'EasyPaisa', 'Bank Transfer'],
        cashReceived: '',
        isSaving: false,

        async init() {
            const store = Alpine.store('posCart');
            if (store?.hydrated) {
                this.hydrateRowsFromCart();
            } else if (store?.whenReady) {
                await store.whenReady();
                if (this.filledRows.length === 0) {
                    this.hydrateRowsFromCart();
                }
            }

            window.addEventListener('abm:pos-cart-hydrated', () => {
                if (this.filledRows.length === 0) {
                    this.hydrateRowsFromCart();
                }
            });
            window.addEventListener('resize', () => this.repositionDropdown(), { passive: true });
            window.addEventListener('scroll', () => this.repositionDropdown(), true);
            this.$nextTick(() => {
                window.refreshLucideIcons?.();
                this.focusRowSearch(0);
            });
        },

        hydrateRowsFromCart() {
            const cartItems = Alpine.store('posCart')?.items || [];
            if (cartItems.length > 0) {
                this.rows = cartItems.map((item) => {
                    const med = this.catalog.find((m) => m.medicineId === item.medicineId);
                    const batch = (med?.availableBatches || []).find((b) => b.batchId === item.batchId) || med?.availableBatches?.[0];
                    return {
                        uid: `pos-row-${rowUidCounter++}`,
                        searchQuery: this.formatMedicineLabel(med || item),
                        medicineId: item.medicineId || '',
                        medicineName: item.medicineName || med?.name || '',
                        genericName: item.genericName || med?.genericName || '',
                        strength: item.strength || med?.strength || '',
                        batchId: item.batchId || batch?.batchId || '',
                        batchNumber: item.batchNumber || batch?.batchNumber || '',
                        expiryDate: item.expiryDate || batch?.expiryDate || '',
                        pack: PACK_TYPES.includes(med?.type) ? med.type : 'Tablet',
                        pcs: 1,
                        qty: Math.max(1, Number(item.quantity) || 1),
                        stock: Math.max(0, Number(batch?.availableQuantity ?? item.maxAvailable ?? 0)),
                        purchasePrice: Number(batch?.purchasePrice ?? med?.purchasePrice ?? 0),
                        price: Number(item.unitPrice ?? batch?.sellingPrice ?? med?.sellingPrice ?? 0),
                    };
                });
            }
        },

        syncRowsToPosCart() {
            const store = Alpine.store('posCart');
            if (!store) return;
            const validItems = this.filledRows.map((row) => ({
                medicineId: row.medicineId,
                medicineName: row.medicineName,
                genericName: row.genericName,
                strength: row.strength,
                batchId: row.batchId,
                batchNumber: row.batchNumber,
                expiryDate: row.expiryDate,
                unitPrice: Number(row.price) || 0,
                quantity: Math.max(1, Number(row.qty) || 1),
                maxAvailable: Math.max(1, Number(row.stock) || 1),
                discountPercent: 0,
                discount: 0,
            }));
            store.items = validItems;
            store.save();
        },

        // Buyer Add Modal
        openAddBuyer() {
            this.addingBuyer = true;
            this.newBuyerName = '';
            this.$nextTick(() => {
                window.refreshLucideIcons?.();
                document.getElementById('pos-new-buyer-input')?.focus();
            });
        },

        closeAddBuyer() {
            this.addingBuyer = false;
            this.newBuyerName = '';
        },

        confirmAddBuyer() {
            const name = this.newBuyerName.trim();
            if (!name) {
                alert.validationError('Please enter a buyer or customer name.', 'Buyer Name Required');
                return;
            }
            if (!this.buyers.includes(name)) {
                this.buyers.push(name);
            }
            this.selectedBuyer = name;
            this.addingBuyer = false;
            this.newBuyerName = '';
            alert.toast(`Buyer "${name}" added`, 'success');
        },

        // Alphabet-by-Alphabet Prefix-Prioritized Search (ONLY when user types)
        getSuggestionsForRow(rowIdx) {
            if (rowIdx === null || rowIdx === undefined || !this.rows[rowIdx]) return [];
            const raw = String(this.rows[rowIdx].searchQuery || '').trim().toLowerCase();
            if (!raw) return [];

            const list = this.catalog.map((med) => {
                const name = String(med.name || '').toLowerCase();
                const generic = String(med.genericName || '').toLowerCase();
                const formula = String(med.formula || '').toLowerCase();
                const code = String(med.medicineId || '').toLowerCase();
                const batches = Array.isArray(med.availableBatches) ? med.availableBatches : [];
                const batchMatch = batches.some((b) => String(b.batchNumber || '').toLowerCase().includes(raw));

                // Tier 1: Exact alphabet-by-alphabet prefix match on name or generic name
                if (name.startsWith(raw)) return { med, score: 1 };
                if (generic.startsWith(raw)) return { med, score: 2 };
                if (code.startsWith(raw)) return { med, score: 3 };

                // Tier 2: Any word starts with typed letters
                const words = `${name} ${generic} ${formula}`.split(/[\s\-/]+/);
                if (words.some((w) => w.startsWith(raw))) return { med, score: 4 };

                // Tier 3: Substring match anywhere (name, generic, formula, code, strength, batch)
                if (
                    name.includes(raw) ||
                    generic.includes(raw) ||
                    formula.includes(raw) ||
                    code.includes(raw) ||
                    String(med.strength || '').toLowerCase().includes(raw) ||
                    batchMatch
                ) {
                    return { med, score: 5 };
                }

                return null;
            }).filter(Boolean);

            list.sort((a, b) => {
                if (a.score !== b.score) return a.score - b.score;
                return String(a.med.name || '').localeCompare(String(b.med.name || ''));
            });

            return list.slice(0, 12).map((x) => x.med);
        },

        get activeSuggestions() {
            return this.getSuggestionsForRow(this.activeRowIdx);
        },

        onSearchFocus(idx, inputEl) {
            this.activeRowIdx = idx;
            this.activeInputEl = inputEl || null;
            this.highlightedIdx = 0;
            const row = this.rows[idx];
            const hasTypedText = String(row?.searchQuery || '').trim().length > 0 && !row?.medicineId;
            if (hasTypedText) {
                this.dropdownOpen = true;
                this.positionDropdownForElement(inputEl);
            } else {
                this.dropdownOpen = false;
            }
        },

        onSearchInput(idx, inputEl) {
            const row = this.rows[idx];
            if (row && row.medicineId) {
                const expected = this.formatMedicineLabel(row);
                if (row.searchQuery !== expected) {
                    row.medicineId = '';
                    row.batchId = '';
                    row.batchNumber = '';
                    row.stock = 0;
                    row.price = 0;
                    row.purchasePrice = 0;
                }
            }
            this.activeRowIdx = idx;
            this.activeInputEl = inputEl || null;
            this.highlightedIdx = 0;
            if (String(row?.searchQuery || '').trim().length > 0) {
                this.dropdownOpen = true;
                this.positionDropdownForElement(inputEl);
            } else {
                this.dropdownOpen = false;
            }
        },

        repositionDropdown() {
            if (!this.dropdownOpen || this.activeRowIdx === null) return;
            const row = this.rows[this.activeRowIdx];
            if (!row) return;
            const inputEl =
                this.activeInputEl ||
                document.getElementById(`pos-search-${row.uid}`) ||
                document.getElementById(`pos-search-mob-${row.uid}`);
            if (inputEl) {
                this.positionDropdownForElement(inputEl);
            }
        },

        positionDropdownForElement(inputEl) {
            if (!inputEl) return;
            const rect = inputEl.getBoundingClientRect();
            const margin = 12;
            const dropWidth = Math.min(Math.max(rect.width, 280), window.innerWidth - margin * 2);

            let left = rect.left;
            if (left + dropWidth > window.innerWidth - margin) {
                left = window.innerWidth - dropWidth - margin;
            }
            if (left < margin) {
                left = margin;
            }

            // Always position cleanly BENEATH the search bar (never jump above)
            const top = rect.bottom + 4;
            const availableBelow = window.innerHeight - top - margin;
            const maxH = Math.min(240, Math.max(110, availableBelow));

            this.dropdownStyle = `position:fixed;left:${Math.round(left)}px;top:${Math.round(top)}px;width:${Math.round(dropWidth)}px;max-height:${Math.round(maxH)}px;z-index:9990;`;
        },

        closeDropdown() {
            this.dropdownOpen = false;
            this.activeRowIdx = null;
            this.activeInputEl = null;
        },

        onSearchArrowDown(idx, event) {
            const suggestions = this.getSuggestionsForRow(idx);
            if (!this.dropdownOpen || suggestions.length === 0) {
                return;
            }
            event?.preventDefault();
            event?.stopPropagation();
            this.activeRowIdx = idx;
            this.highlightedIdx = (this.highlightedIdx + 1) % suggestions.length;
            this.scrollHighlightedIntoView();
        },

        onSearchArrowUp(idx, event) {
            const suggestions = this.getSuggestionsForRow(idx);
            if (!this.dropdownOpen || suggestions.length === 0) {
                return;
            }
            event?.preventDefault();
            event?.stopPropagation();
            this.activeRowIdx = idx;
            this.highlightedIdx = (this.highlightedIdx - 1 + suggestions.length) % suggestions.length;
            this.scrollHighlightedIntoView();
        },

        onSearchEnter(idx) {
            const row = this.rows[idx];
            if (!row) return;

            const suggestions = this.getSuggestionsForRow(idx);
            if (!row.medicineId && suggestions.length > 0) {
                const chosen = suggestions[this.highlightedIdx] || suggestions[0];
                this.selectSuggestion(idx, chosen);
                return;
            }

            if (row.medicineId) {
                this.addRowAndFocus();
            }
        },

        onRowFieldEnter(idx) {
            const row = this.rows[idx];
            if (row && row.medicineId) {
                this.addRowAndFocus();
            }
        },

        scrollHighlightedIntoView() {
            this.$nextTick(() => {
                const el = document.querySelector(`[data-pos-sug-idx="${this.highlightedIdx}"]`);
                el?.scrollIntoView({ block: 'nearest' });
            });
        },

        selectSuggestion(rowIdx, med) {
            if (!med || !this.rows[rowIdx]) return;
            const batches = Array.isArray(med.availableBatches) ? med.availableBatches : [];
            if (batches.length === 0 || Number(med.availableQuantity) <= 0) {
                alert.validationError(
                    `"${this.formatMedicineLabel(med)}" has no available non-expired stock.`,
                    'Out of Stock'
                );
                return;
            }

            const batch = batches[0];
            const existingIdx = this.rows.findIndex(
                (r, i) => i !== rowIdx && r.medicineId === med.medicineId && r.batchId === batch.batchId
            );

            if (existingIdx !== -1) {
                const existing = this.rows[existingIdx];
                if (existing.qty < existing.stock) {
                    existing.qty += 1;
                    alert.toast(`Increased ${existing.medicineName} qty to ${existing.qty}`, 'success');
                } else {
                    alert.validationError(`Maximum available stock (${existing.stock}) reached for ${existing.medicineName}.`, 'Stock Limit');
                }
                this.rows[rowIdx].searchQuery = '';
                this.closeDropdown();
                this.syncRowsToPosCart();
                this.focusRowSearch(rowIdx);
                return;
            }

            const row = this.rows[rowIdx];
            row.medicineId = med.medicineId;
            row.medicineName = formatters.getCleanMedicineName(med);
            row.genericName = med.genericName || '';
            row.strength = med.strength || '';
            row.searchQuery = this.formatMedicineLabel(med);
            row.batchId = batch.batchId;
            row.batchNumber = batch.batchNumber;
            row.expiryDate = batch.expiryDate || '';
            row.pack = PACK_TYPES.includes(med.type) ? med.type : 'Tablet';
            row.pcs = 1;
            row.qty = 1;
            row.stock = Math.max(0, Number(batch.availableQuantity) || 0);
            row.purchasePrice = Number(batch.purchasePrice ?? med.purchasePrice ?? 0);
            row.price = Number(batch.sellingPrice ?? med.sellingPrice ?? 0);

            this.closeDropdown();
            this.syncRowsToPosCart();

            // Automatically ensure there's a ready next row if this was the last row
            if (rowIdx === this.rows.length - 1) {
                this.addRowAndFocus();
            }
        },

        addRowAndFocus() {
            const newRow = makeEmptyRow();
            this.rows.push(newRow);
            this.$nextTick(() => {
                window.refreshLucideIcons?.();
                this.focusRowSearch(this.rows.length - 1);
            });
        },

        focusRowSearch(idx) {
            const row = this.rows[idx];
            if (!row) return;
            this.$nextTick(() => {
                const el = document.getElementById(`pos-search-${row.uid}`);
                el?.focus();
            });
        },

        removeRow(idx) {
            if (this.rows.length <= 1) {
                this.rows = [makeEmptyRow()];
            } else {
                this.rows.splice(idx, 1);
            }
            this.closeDropdown();
            this.syncRowsToPosCart();
        },

        stepQty(idx, delta) {
            const row = this.rows[idx];
            if (!row) return;
            const maxStock = row.medicineId ? Math.max(1, Number(row.stock) || 1) : 9999;
            const next = Math.max(1, Math.min(maxStock, (Number(row.qty) || 1) + delta));
            row.qty = next;
            this.syncRowsToPosCart();
        },

        onQtyInput(idx) {
            const row = this.rows[idx];
            if (!row) return;
            const maxStock = row.medicineId ? Math.max(1, Number(row.stock) || 1) : 9999;
            row.qty = Math.max(1, Math.min(maxStock, parseInt(row.qty, 10) || 1));
            this.syncRowsToPosCart();
        },

        rowAmount(row) {
            if (!row || !row.medicineId) return 0;
            return Math.round((Number(row.qty) || 0) * (Number(row.price) || 0) * 100) / 100;
        },

        get filledRows() {
            return this.rows.filter((r) => Boolean(r.medicineId && r.batchId));
        },

        get productsTotal() {
            return Math.round(this.filledRows.reduce((sum, r) => sum + this.rowAmount(r), 0) * 100) / 100;
        },

        get computedDiscountAmount() {
            const val = Math.max(0, Number(this.discountValue) || 0);
            if (val <= 0 || this.productsTotal <= 0) return 0;
            if (this.discountMode === 'percent') {
                const pct = Math.min(100, val);
                return Math.round(this.productsTotal * (pct / 100) * 100) / 100;
            }
            return Math.min(this.productsTotal, Math.round(val * 100) / 100);
        },

        get billTotal() {
            return Math.max(0, Math.round((this.productsTotal - this.computedDiscountAmount) * 100) / 100);
        },

        get numericReceived() {
            if (this.cashReceived === '' || this.cashReceived === null) return 0;
            return Math.max(0, Number(this.cashReceived) || 0);
        },

        get balanceDue() {
            return Math.max(0, Math.round((this.billTotal - this.numericReceived) * 100) / 100);
        },

        get changeToReturn() {
            return Math.max(0, Math.round((this.numericReceived - this.billTotal) * 100) / 100);
        },

        get totalQty() {
            return this.filledRows.reduce((sum, r) => sum + (Number(r.qty) || 0), 0);
        },

        get totalPurchaseCost() {
            return Math.round(
                this.filledRows.reduce((sum, r) => sum + (Number(r.qty) || 0) * (Number(r.purchasePrice) || 0), 0) * 100
            ) / 100;
        },

        get estimatedProfit() {
            return Math.round((this.billTotal - this.totalPurchaseCost) * 100) / 100;
        },

        setExactCash() {
            this.cashReceived = this.billTotal > 0 ? this.billTotal.toFixed(2) : '';
        },

        addQuickCash(amount) {
            const next = Math.round(((Number(this.cashReceived) || 0) + amount) * 100) / 100;
            this.cashReceived = next.toFixed(2);
        },

        get paymentReceivedLabel() {
            switch (this.paymentMethod) {
                case 'Card':
                    return 'Card received';
                case 'JazzCash':
                    return 'JazzCash received';
                case 'EasyPaisa':
                    return 'EasyPaisa received';
                case 'Bank Transfer':
                    return 'Bank transfer received';
                default:
                    return 'Cash received';
            }
        },

        togglePaymentMethod() {
            const idx = this.paymentMethods.indexOf(this.paymentMethod);
            this.paymentMethod = this.paymentMethods[(idx + 1) % this.paymentMethods.length];
        },

        newBill() {
            this.rows = [makeEmptyRow()];
            this.selectedBuyer = 'Walk-in Customer';
            this.addingBuyer = false;
            this.newBuyerName = '';
            this.billDate = new Date().toISOString().slice(0, 10);
            this.note = '';
            this.discountValue = '';
            this.discountMode = 'percent';
            this.paymentMethod = 'Cash';
            this.cashReceived = '';
            this.closeDropdown();
            Alpine.store('posCart')?.clear();
            this.focusRowSearch(0);
        },

        handleGlobalKeydown(event) {
            if (event.key === 'F2') {
                event.preventDefault();
                event.stopPropagation();
                this.saveSale('save');
                return;
            }
            if (event.key === 'F9') {
                event.preventDefault();
                event.stopPropagation();
                this.saveSale('print');
                return;
            }
            if (event.key === 'F4') {
                event.preventDefault();
                event.stopPropagation();
                this.addRowAndFocus();
                return;
            }
            if (event.key === 'F8') {
                event.preventDefault();
                event.stopPropagation();
                this.newBill();
                return;
            }

            if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
                this.navigatePosFields(event);
            }
        },

        focusNavElement(el) {
            if (!el) return;
            el.focus();
            if (el.tagName === 'INPUT' && (el.type === 'text' || el.type === 'number')) {
                try {
                    el.select();
                } catch {
                    // Some input types do not support select()
                }
            }
        },

        navigatePosFields(event) {
            // Do not interfere when modals, custom dropdowns, or custom datepicker are open
            if (this.addingBuyer || Alpine.store('invoiceModal')?.isOpen) return;
            const customSelect = document.getElementById('abm-custom-select-popover');
            if (customSelect && customSelect.style.display === 'block') return;
            const customDatepicker = document.getElementById('abm-custom-datepicker');
            if (customDatepicker && customDatepicker.style.display === 'block') return;

            const root = this.$root || this.$el || document;
            const allFields = Array.from(root.querySelectorAll('[data-pos-nav]')).filter(
                (el) => !el.disabled && el.offsetParent !== null
            );
            if (allFields.length === 0) return;

            const active = document.activeElement;
            if (!active || !active.hasAttribute('data-pos-nav')) {
                const isOtherInput = active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName);
                if (!isOtherInput && (event.key === 'ArrowDown' || event.key === 'ArrowRight')) {
                    event.preventDefault();
                    const firstProduct = allFields.find((el) => el.getAttribute('data-pos-nav') === 'product') || allFields[0];
                    this.focusNavElement(firstProduct);
                }
                return;
            }

            const key = event.key;
            const navKind = active.getAttribute('data-pos-nav');

            // On Pack, Pcs, and Qty: keep Up/Down locked to change options or adjust values instead of jumping fields
            if (key === 'ArrowUp' || key === 'ArrowDown') {
                if (navKind === 'pack' || navKind === 'pcs') {
                    return;
                }
                if (navKind === 'qty') {
                    const rowIdx = Number(active.getAttribute('data-pos-row'));
                    if (!Number.isNaN(rowIdx)) {
                        event.preventDefault();
                        this.stepQty(rowIdx, key === 'ArrowUp' ? 1 : -1);
                    }
                    return;
                }
            }

            // If product autocomplete dropdown is open, let ArrowUp/ArrowDown navigate suggestions
            if (navKind === 'product' && this.dropdownOpen && (key === 'ArrowDown' || key === 'ArrowUp')) {
                return;
            }

            // Respect text cursor position inside text inputs and textarea before jumping fields
            if (active.tagName === 'INPUT' && active.type === 'text') {
                const len = active.value.length;
                const start = active.selectionStart ?? 0;
                const end = active.selectionEnd ?? 0;
                const allSelected = start === 0 && end === len;
                if (key === 'ArrowLeft' && !allSelected && start > 0) return;
                if (key === 'ArrowRight' && !allSelected && end < len) return;
            } else if (active.tagName === 'TEXTAREA') {
                const val = active.value;
                const start = active.selectionStart ?? 0;
                const end = active.selectionEnd ?? 0;
                const allSelected = start === 0 && end === val.length;
                if (key === 'ArrowLeft' && !allSelected && start > 0) return;
                if (key === 'ArrowRight' && !allSelected && end < val.length) return;
                if (key === 'ArrowUp' && !allSelected && val.slice(0, start).includes('\n')) return;
                if (key === 'ArrowDown' && !allSelected && val.slice(end).includes('\n')) return;
            }

            const currentIdx = allFields.indexOf(active);
            if (currentIdx === -1) return;

            const rowAttr = active.getAttribute('data-pos-row');
            const colAttr = active.getAttribute('data-pos-col');
            let target = null;

            if (rowAttr !== null && colAttr !== null && (key === 'ArrowUp' || key === 'ArrowDown')) {
                const rowIdx = Number(rowAttr);
                const colIdx = Number(colAttr);
                const nextRow = key === 'ArrowDown' ? rowIdx + 1 : rowIdx - 1;
                target = allFields.find(
                    (el) =>
                        el.getAttribute('data-pos-row') === String(nextRow) &&
                        el.getAttribute('data-pos-col') === String(colIdx)
                );
                if (!target) {
                    if (key === 'ArrowUp') {
                        target = allFields.find((el) => el.getAttribute('data-pos-nav') === (colIdx <= 1 ? 'buyer' : 'date'));
                    } else {
                        target = allFields.find((el) => el.getAttribute('data-pos-nav') === (colIdx <= 1 ? 'note' : 'discount'));
                    }
                }
            } else if (key === 'ArrowRight' || key === 'ArrowDown') {
                target = allFields[currentIdx + 1] || null;
            } else if (key === 'ArrowLeft' || key === 'ArrowUp') {
                target = allFields[currentIdx - 1] || null;
            }

            if (target) {
                event.preventDefault();
                if (navKind === 'product') {
                    this.closeDropdown();
                }
                this.focusNavElement(target);
            }
        },

        async saveSale(mode = 'save') {
            if (this.isSaving) return;

            const validRows = this.filledRows;
            const errs = [];
            if (validRows.length === 0) {
                errs.push('Please add at least one medicine product to the bill.');
            }
            if (!this.billDate) {
                errs.push('Bill date is required.');
            }
            validRows.forEach((r) => {
                if ((Number(r.qty) || 0) <= 0) {
                    errs.push(`Enter a valid quantity for ${r.medicineName}.`);
                }
                if (Number(r.qty) > Number(r.stock)) {
                    errs.push(`${r.medicineName} exceeds available stock (${r.stock} units).`);
                }
            });

            let needsReceivedFocus = false;
            if (validRows.length > 0 && this.billTotal > 0) {
                const rawReceived = String(this.cashReceived ?? '').trim();
                if (rawReceived === '' || this.numericReceived <= 0) {
                    errs.push(`Please enter ${this.paymentReceivedLabel.toLowerCase()} before generating the sale.`);
                    needsReceivedFocus = true;
                } else if (this.numericReceived < this.billTotal) {
                    errs.push(
                        `${this.paymentReceivedLabel} (Rs. ${this.formatAmount(this.numericReceived)}) cannot be less than the bill total (Rs. ${this.formatAmount(this.billTotal)}).`
                    );
                    needsReceivedFocus = true;
                }
            }

            if (errs.length > 0) {
                alert.validationError(errs, 'Cannot Complete Sale');
                if (needsReceivedFocus) {
                    const receivedInput = (this.$root || this.$el || document).querySelector('[data-pos-nav="received"]');
                    setTimeout(() => this.focusNavElement(receivedInput), 100);
                }
                return;
            }

            this.isSaving = true;
            const idempotencyKey = `POS-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;

            const payload = {
                idempotencyKey,
                patientName: this.selectedBuyer || 'Walk-in Customer',
                doctorName: 'Counter',
                prescription: this.note.trim() || 'Counter dispensing',
                paymentMethod: this.paymentMethod,
                orderDiscount: this.computedDiscountAmount,
                amountReceived: this.numericReceived,
                items: validRows.map((r) => ({
                    batchId: r.batchId,
                    batchNumber: r.batchNumber,
                    medicineId: r.medicineId,
                    medicineName: r.medicineName,
                    quantity: Math.max(1, Number(r.qty) || 1),
                    discountPercent: 0,
                })),
            };

            try {
                const res = await apiClient.post('/sales', payload);
                const invoice = res?.data?.invoice || res?.data?.sale || res?.data;

                alert.toast(res?.message || 'Sale saved successfully!', 'success');
                this.newBill();
                await this.refreshCatalog();
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));

                if ((mode === 'print' || mode === 'pdf') && invoice) {
                    Alpine.store('invoiceModal').open(invoice);
                    if (mode === 'print') {
                        setTimeout(() => Alpine.store('invoiceModal').print(), 250);
                    }
                }
            } catch (err) {
                alert.error('Sale Failed', err?.message || 'Unable to complete sale.');
            } finally {
                this.isSaving = false;
            }
        },

        async refreshCatalog() {
            try {
                const res = await apiClient.get('/medicines/counter/catalog', { limit: 150 });
                if (Array.isArray(res?.data?.medicines)) {
                    this.catalog = res.data.medicines;
                }
            } catch {
                // Non-blocking fallback
            }
        },

        formatMedicineLabel(med) {
            if (!med) return '';
            const clean = formatters.getCleanMedicineName(med);
            const strength = med.strength ? ` ${med.strength}` : '';
            if (strength && clean.toLowerCase().includes(String(med.strength).toLowerCase())) {
                return clean;
            }
            return `${clean}${strength}`.trim();
        },

        formatAmount(val) {
            return (Number(val) || 0).toLocaleString('en-PK', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
    }));
}
