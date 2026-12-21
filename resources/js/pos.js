import apiClient, { formatters, alert } from './api';

export function registerInvoiceModalStore(Alpine) {
    const escapeHtml = (val) =>
        String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

    const buildThermalReceiptHtml = (inv) => {
        const cfg = window.ABM_CONFIG || {};
        const storeName = cfg.storeName || 'Abubakar Medical Store';
        const tagline = cfg.tagline || 'PHARMACY INVENTORY SYSTEM';
        const address = cfg.address || 'Main Bazar, Medical Market, Pakistan';
        const phone = cfg.phone || '+92 300 1234567';
        const licenseNumber = cfg.licenseNumber || 'PB-LHR-2026-99042';
        const logoUrl = cfg.logoUrl || '/images/logo-mark.png?v=3';
        const paperWidthMm = Number(cfg.thermalPaperWidthMm) === 58 ? 58 : 80;
        const contentWidthMm = paperWidthMm === 58 ? 52 : 72;

        const invoiceNumber = inv?.invoiceNumber || '';
        const dateStr = formatters.formatDateTime(inv?.date || inv?.invoiceDate || inv?.saleDateTime);
        const patientName = inv?.patientName || 'Walk-in Customer';
        const salesman = inv?.employeeName || 'Salesman';
        const paymentMethod = inv?.paymentMethod || 'Cash';
        const items = Array.isArray(inv?.items) ? inv.items : [];
        const subtotal = formatters.formatCurrency(inv?.subtotal);
        const discountVal = Number(inv?.totalDiscount ?? inv?.discountAmount) || 0;
        const discountStr = formatters.formatCurrency(discountVal);
        const netTotal = formatters.formatCurrency(inv?.grandTotal ?? inv?.finalAmount);
        const receivedVal = Number(inv?.amountReceived) || 0;
        const receivedStr = formatters.formatCurrency(receivedVal);
        const changeVal = Number(inv?.changeReturned) || 0;
        const changeStr = formatters.formatCurrency(changeVal);

        const itemsRows = items
            .map((item) => {
                const name = escapeHtml(item.medicineName || item.name || '');
                const batch = escapeHtml(item.batchNumber || 'N/A');
                const qty = escapeHtml(item.quantity ?? 0);
                const total = escapeHtml(formatters.formatCurrency(item.total ?? item.finalTotal));
                return `
                    <tr>
                        <td class="item-col">
                            <div class="item-name">${name}</div>
                            <div class="item-batch">B:${batch}</div>
                        </td>
                        <td class="qty-col">${qty}</td>
                        <td class="total-col">${total}</td>
                    </tr>
                `;
            })
            .join('');

        return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #${escapeHtml(invoiceNumber)}</title>
<style>
    @page {
        size: ${paperWidthMm}mm auto;
        margin: 0;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    html, body {
        width: ${contentWidthMm}mm;
        height: auto;
        min-height: 0;
        margin: 0 auto;
        padding: 2mm 1.5mm;
        background: #ffffff;
        color: #000000;
        font-family: 'Courier New', Courier, monospace;
        font-size: ${paperWidthMm === 58 ? '10px' : '11px'};
        line-height: 1.35;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .center { text-align: center; }
    .logo {
        width: 44px;
        height: 44px;
        object-fit: contain;
        display: block;
        margin: 0 auto 4px;
    }
    .store-name {
        font-size: 14px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .tagline {
        font-size: 9.5px;
        font-weight: 700;
        margin-top: 1px;
    }
    .meta-sub {
        font-size: 9px;
        margin-top: 1px;
    }
    .divider {
        border-top: 1px dashed #000000;
        margin: 6px 0;
    }
    .row {
        display: flex;
        justify-content: space-between;
        gap: 6px;
        font-size: 10px;
        margin-bottom: 2px;
    }
    .row strong {
        font-weight: 700;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
    }
    thead th {
        border-bottom: 1px solid #000000;
        padding: 3px 0;
        font-size: 9px;
        text-transform: uppercase;
        text-align: left;
    }
    thead th.qty-col { text-align: center; }
    thead th.total-col { text-align: right; }
    tbody td {
        padding: 4px 0;
        border-bottom: 1px dotted #666666;
        vertical-align: top;
    }
    .item-col { padding-right: 4px; }
    .item-name { font-weight: 700; word-break: break-word; }
    .item-batch { font-size: 8.5px; }
    .qty-col { text-align: center; font-weight: 700; white-space: nowrap; }
    .total-col { text-align: right; font-weight: 700; white-space: nowrap; }
    .totals .row { font-size: 10.5px; margin-bottom: 3px; }
    .net-total {
        display: flex;
        justify-content: space-between;
        font-size: 13px;
        font-weight: 900;
        border-top: 1px solid #000000;
        padding-top: 4px;
        margin-top: 4px;
    }
    .urdu-terms {
        direction: rtl;
        text-align: right;
        font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
        font-size: 10.5px;
        line-height: 1.55;
        color: #000000;
    }
    .footer-note {
        text-align: center;
        font-size: 9px;
        margin-top: 4px;
    }
</style>
</head>
<body>
    <div class="center">
        <img src="${escapeHtml(logoUrl)}" alt="${escapeHtml(storeName)}" class="logo" />
        <div class="store-name">${escapeHtml(storeName)}</div>
        <div class="tagline">${escapeHtml(tagline)}</div>
        <div class="meta-sub">${escapeHtml(address)}</div>
        <div class="meta-sub">Ph: ${escapeHtml(phone)} | Lic: ${escapeHtml(licenseNumber)}</div>
    </div>

    <div class="divider"></div>

    <div class="row"><span>INVOICE:</span><strong>${escapeHtml(invoiceNumber)}</strong></div>
    <div class="row"><span>DATE:</span><span>${escapeHtml(dateStr)}</span></div>
    <div class="row"><span>PATIENT:</span><strong>${escapeHtml(patientName)}</strong></div>
    <div class="row"><span>SALESMAN:</span><span>${escapeHtml(salesman)}</span></div>
    <div class="row"><span>PAYMENT:</span><strong>${escapeHtml(paymentMethod)}</strong></div>

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th>ITEM</th>
                <th class="qty-col">QTY</th>
                <th class="total-col">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            ${itemsRows}
        </tbody>
    </table>

    <div class="divider"></div>

    <div class="totals">
        <div class="row"><span>SUBTOTAL:</span><span>${escapeHtml(subtotal)}</span></div>
        ${discountVal > 0 ? `<div class="row"><span>ADJUSTMENT / DISC:</span><span>-${escapeHtml(discountStr)}</span></div>` : ''}
        <div class="net-total"><span>NET TOTAL:</span><span>${escapeHtml(netTotal)}</span></div>
        ${receivedVal > 0 ? `<div class="row" style="margin-top:4px;"><span>CASH RECEIVED:</span><span>${escapeHtml(receivedStr)}</span></div>` : ''}
        ${changeVal > 0 ? `<div class="row"><span>CHANGE:</span><strong>${escapeHtml(changeStr)}</strong></div>` : ''}
    </div>

    <div class="divider"></div>

    <div class="urdu-terms" dir="rtl" lang="ur">
        <div>1- ادویات کی واپسی سات یوم کے اندر ہوگی۔</div>
        <div>2- فریج آئٹم واپسی / تبدیل نہیں ہوں گے۔</div>
        <div>3- سرجیکل آئٹم واپسی / تبدیل نہیں ہوں گے۔</div>
    </div>

    <div class="divider"></div>

    <div class="footer-note">Thank you for visiting! Get well soon.</div>
</body>
</html>`;
    };

    const triggerThermalIframePrint = (inv) => {
        if (!inv) return;

        const cfg = window.ABM_CONFIG || {};
        const paperWidthMm = Number(cfg.thermalPaperWidthMm) === 58 ? 58 : 80;
        const contentWidthMm = paperWidthMm === 58 ? 52 : 72;
        const bottomFeedMm = Math.max(0, Math.min(40, Number(cfg.thermalBottomFeedMm ?? 8)));

        const existingFrame = document.getElementById('abm-thermal-print-frame');
        if (existingFrame) {
            existingFrame.remove();
        }

        // Render off-screen at the real thermal paper width so we can measure exact single-slip height
        const iframe = document.createElement('iframe');
        iframe.id = 'abm-thermal-print-frame';
        iframe.setAttribute('aria-hidden', 'true');
        iframe.style.position = 'fixed';
        iframe.style.left = '-9999px';
        iframe.style.top = '0';
        iframe.style.width = `${contentWidthMm}mm`;
        iframe.style.height = 'auto';
        iframe.style.border = '0';
        iframe.style.visibility = 'hidden';
        document.body.appendChild(iframe);

        const doc = iframe.contentDocument || iframe.contentWindow?.document;
        if (!doc) {
            iframe.remove();
            window.print();
            return;
        }

        doc.open();
        doc.write(buildThermalReceiptHtml(inv));
        doc.close();

        let printed = false;
        const doPrint = () => {
            if (printed) return;
            printed = true;
            try {
                // Measure exact rendered slip height in pixels -> convert to mm (96px = 25.4mm)
                const contentPx = Math.ceil(
                    Math.max(doc.body?.scrollHeight || 0, doc.documentElement?.scrollHeight || 0)
                );
                const exactHeightMm = Math.max(55, Math.ceil(contentPx * 0.264583) + bottomFeedMm);

                // Inject explicit numeric @page height so Chrome on Windows prints ONLY this single slip
                const pageStyle = doc.createElement('style');
                pageStyle.textContent = `
                    @page {
                        size: ${paperWidthMm}mm ${exactHeightMm}mm !important;
                        margin: 0 !important;
                    }
                    @media print {
                        html, body {
                            width: ${contentWidthMm}mm !important;
                            height: ${exactHeightMm}mm !important;
                            min-height: 0 !important;
                            max-height: ${exactHeightMm}mm !important;
                            overflow: hidden !important;
                            page-break-after: avoid !important;
                            break-after: avoid !important;
                        }
                    }
                `;
                doc.head?.appendChild(pageStyle);

                const win = iframe.contentWindow;
                win?.focus();
                win?.print();
            } catch {
                window.print();
            } finally {
                setTimeout(() => {
                    iframe.remove();
                }, 2500);
            }
        };

        const img = doc.querySelector('img');
        if (img && !img.complete) {
            img.onload = () => setTimeout(doPrint, 30);
            img.onerror = () => setTimeout(doPrint, 30);
            setTimeout(doPrint, 450);
        } else {
            setTimeout(doPrint, 40);
        }
    };

    Alpine.store('invoiceModal', {
        isOpen: false,
        invoice: null,
        printFormat: 'thermal',

        open(invoiceData) {
            if (!invoiceData) return;
            this.invoice = invoiceData;
            this.printFormat = 'thermal';
            this.isOpen = true;
            document.body.classList.add('invoice-modal-open');
            setTimeout(() => window.refreshLucideIcons?.(), 20);
        },

        close() {
            this.isOpen = false;
            this.invoice = null;
            document.body.classList.remove('invoice-modal-open');
        },

        print(invoiceData = null) {
            const target = invoiceData || this.invoice;
            if (!target) return;
            triggerThermalIframePrint(target);
        },

        printDirect(invoiceData) {
            if (!invoiceData) return;
            this.invoice = invoiceData;
            triggerThermalIframePrint(invoiceData);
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
    qty: '',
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
        cashAdjustment: '',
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
            const incompleteIdx = this.findIncompleteQtyRow(idx);
            if (incompleteIdx !== -1) {
                const badRow = this.rows[incompleteIdx];
                alert.toast(`Please enter quantity for ${badRow.medicineName || 'selected medicine'} first.`, 'warning');
                this.closeDropdown();
                this.focusRowQty(incompleteIdx);
                return;
            }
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
                if (!this.isRowQtyValid(row)) {
                    alert.toast(`Please enter quantity for ${row.medicineName} first.`, 'warning');
                    this.focusRowQty(idx);
                    return;
                }
                if (idx === this.rows.length - 1) {
                    this.addRowAndFocus();
                } else {
                    this.focusRowSearch(idx + 1);
                }
            }
        },

        onRowFieldEnter(idx) {
            const row = this.rows[idx];
            if (!row || !row.medicineId) return;

            const qtyNum = parseInt(row.qty, 10);
            const maxStock = Math.max(1, Number(row.stock) || 1);
            if (!Number.isFinite(qtyNum) || qtyNum < 1) {
                alert.toast(`Please enter quantity for ${row.medicineName} before moving to the next medicine.`, 'warning');
                this.focusRowQty(idx);
                return;
            }
            if (qtyNum > maxStock) {
                row.qty = maxStock;
                alert.toast(`Maximum available stock (${maxStock}) reached for ${row.medicineName}.`, 'warning');
                this.syncRowsToPosCart();
                this.focusRowQty(idx);
                return;
            }

            row.qty = qtyNum;
            this.syncRowsToPosCart();

            if (idx === this.rows.length - 1) {
                this.addRowAndFocus();
            } else {
                this.focusRowSearch(idx + 1);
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
            row.qty = '';
            row.stock = Math.max(0, Number(batch.availableQuantity) || 0);
            row.purchasePrice = Number(batch.purchasePrice ?? med.purchasePrice ?? 0);
            row.price = Number(batch.sellingPrice ?? med.sellingPrice ?? 0);

            this.closeDropdown();
            this.syncRowsToPosCart();

            // Auto-focus QTY field immediately so user must enter quantity before moving to next medicine
            this.focusRowQty(rowIdx);
        },

        isRowQtyValid(row) {
            if (!row || !row.medicineId) return true;
            const raw = String(row.qty ?? '').trim();
            if (raw === '') return false;
            const num = parseInt(raw, 10);
            const maxStock = Math.max(1, Number(row.stock) || 1);
            return Number.isFinite(num) && num >= 1 && num <= maxStock;
        },

        findIncompleteQtyRow(excludeIdx = -1) {
            return this.rows.findIndex((r, i) => i !== excludeIdx && r.medicineId && !this.isRowQtyValid(r));
        },

        ensureRowsHaveValidQty(excludeIdx = -1) {
            const badIdx = this.findIncompleteQtyRow(excludeIdx);
            if (badIdx === -1) return true;
            const badRow = this.rows[badIdx];
            const num = parseInt(badRow.qty, 10);
            if (Number.isFinite(num) && num > Number(badRow.stock)) {
                badRow.qty = Math.max(1, Number(badRow.stock) || 1);
                alert.toast(`Maximum available stock (${badRow.stock}) for ${badRow.medicineName}.`, 'warning');
            } else {
                alert.toast(`Please enter quantity for ${badRow.medicineName || 'selected medicine'} before moving to the next medicine.`, 'warning');
            }
            this.focusRowQty(badIdx);
            return false;
        },

        addRowAndFocus() {
            if (!this.ensureRowsHaveValidQty()) {
                return;
            }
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

        focusRowQty(idx) {
            const row = this.rows[idx];
            if (!row) return;
            this.$nextTick(() => {
                setTimeout(() => {
                    const el = document.getElementById(`pos-qty-${row.uid}`);
                    if (el) {
                        el.focus();
                        try {
                            el.select();
                        } catch {
                            // Ignore if input type does not support select()
                        }
                    }
                }, 10);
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
            const current = parseInt(row.qty, 10);
            if (!Number.isFinite(current) || current < 1) {
                row.qty = 1;
            } else {
                row.qty = Math.max(1, Math.min(maxStock, current + delta));
            }
            this.syncRowsToPosCart();
        },

        onQtyTyping(idx) {
            const row = this.rows[idx];
            if (!row) return;
            const raw = String(row.qty ?? '').trim();
            if (raw === '') {
                return;
            }
            const parsed = parseInt(raw, 10);
            if (!Number.isFinite(parsed)) {
                row.qty = '';
                return;
            }
            const maxStock = row.medicineId ? Math.max(1, Number(row.stock) || 1) : 9999;
            if (row.medicineId && parsed > maxStock) {
                row.qty = maxStock;
                alert.toast(`Maximum available stock is ${maxStock} for ${row.medicineName}.`, 'warning');
            }
            this.syncRowsToPosCart();
        },

        onQtyBlur(idx) {
            const row = this.rows[idx];
            if (!row) return;
            const raw = String(row.qty ?? '').trim();
            if (raw === '') return;
            const maxStock = row.medicineId ? Math.max(1, Number(row.stock) || 1) : 9999;
            const parsed = parseInt(raw, 10);
            if (Number.isFinite(parsed) && parsed >= 1) {
                row.qty = Math.min(maxStock, parsed);
                this.syncRowsToPosCart();
            } else {
                row.qty = '';
            }
        },

        onQtyInput(idx) {
            this.onQtyBlur(idx);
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

        get computedCashAdjustment() {
            const val = Math.max(0, Number(this.cashAdjustment) || 0);
            const afterDiscount = Math.max(0, Math.round((this.productsTotal - this.computedDiscountAmount) * 100) / 100);
            if (val <= 0 || afterDiscount <= 0) return 0;
            return Math.min(afterDiscount, Math.round(val * 100) / 100);
        },

        get billTotal() {
            return Math.max(
                0,
                Math.round((this.productsTotal - this.computedDiscountAmount - this.computedCashAdjustment) * 100) / 100
            );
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
            this.cashAdjustment = '';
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

            // Prevent moving out of Qty via Left/Right arrows if medicine is selected without valid quantity
            if (navKind === 'qty' && (key === 'ArrowLeft' || key === 'ArrowRight')) {
                const rowIdx = Number(active.getAttribute('data-pos-row'));
                const row = this.rows[rowIdx];
                if (row && row.medicineId && !this.isRowQtyValid(row)) {
                    event.preventDefault();
                    alert.toast(`Please enter quantity for ${row.medicineName} first.`, 'warning');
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
                const badQtyIdx = this.findIncompleteQtyRow();
                if (badQtyIdx !== -1) {
                    setTimeout(() => this.focusRowQty(badQtyIdx), 100);
                } else if (needsReceivedFocus) {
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
                orderDiscount: Math.round((this.computedDiscountAmount + this.computedCashAdjustment) * 100) / 100,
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
                    Alpine.store('invoiceModal').printDirect(invoice);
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
