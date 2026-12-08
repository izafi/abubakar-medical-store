import apiClient, { formatters, alert, BATCH_STOCK_STATUS } from './api';

const makeDefaultBatchForm = (firstMed = null) => {
    const today = new Date();
    const todayIso = today.toISOString().slice(0, 10);
    const twoYearsIso = new Date(today.getFullYear() + 2, today.getMonth(), today.getDate())
        .toISOString()
        .slice(0, 10);
    const suffix = Math.floor(100 + Math.random() * 900);

    return {
        medicineId: firstMed?.medicineId || '',
        batchNumber: `BAT-${today.getFullYear()}-${suffix}`,
        quantity: 50,
        supplier: 'Official Pharma Agency',
        purchasePrice: Number(firstMed?.purchasePrice ?? 25).toFixed(2),
        sellingPrice: Number(firstMed?.sellingPrice ?? 35).toFixed(2),
        manufacturingDate: todayIso,
        expiryDate: `${today.getFullYear() + 2}-12-31`,
        rack: firstMed?.rack || 'Rack A-1',
        shelf: firstMed?.shelf || 'Shelf 1',
        reason: 'New stock shipment delivery',
    };
};

export function registerInventoryManager(Alpine) {
    Alpine.data(
        'inventoryManager',
        (
            initialBatches = [],
            initialMedicines = [],
            initialCategories = [],
            initialHistory = [],
            initialSummary = {},
            initialStatusFilter = 'ALL',
            currentUser = null
        ) => ({
            batches: Array.isArray(initialBatches) ? initialBatches : [],
            medicines: Array.isArray(initialMedicines) ? initialMedicines : [],
            categories: Array.isArray(initialCategories) ? initialCategories : [],
            stockHistory: Array.isArray(initialHistory) ? initialHistory : [],
            summary: initialSummary || {
                totalMedicines: 0,
                totalBatches: 0,
                totalStock: 0,
                availableStock: 0,
                inStockCount: 0,
                lowStockCount: 0,
                outOfStockCount: 0,
                nearExpiryCount: 0,
                expiredStockCount: 0,
                expiredUnits: 0,
                totalCostValue: 0,
                totalRetailValue: 0,
            },
            currentUser,

            // Filters & Pagination
            searchQuery: '',
            statusFilter: initialStatusFilter || 'ALL',
            categoryFilter: 'ALL',
            expiryFilter: 'ALL',
            sortField: 'expiryDate',
            sortDirection: 'asc',
            itemsPerPage: 30,
            currentPage: 1,

            lowStockThreshold: Number(window.ABM_CONFIG?.lowStockThreshold) || 15,
            nearExpiryDays: Number(window.ABM_CONFIG?.nearExpiryDays) || 60,

            statusTabs: [
                { label: 'All', value: 'ALL' },
                { label: 'In Stock', value: BATCH_STOCK_STATUS.IN_STOCK },
                { label: 'Low Stock', value: BATCH_STOCK_STATUS.LOW_STOCK },
                { label: 'Near Expiry', value: BATCH_STOCK_STATUS.NEAR_EXPIRY },
                { label: 'Expired', value: BATCH_STOCK_STATUS.EXPIRED },
                { label: 'Out of Stock', value: BATCH_STOCK_STATUS.OUT_OF_STOCK },
            ],

            // Batch Add/Edit Modal State
            showBatchFormModal: false,
            editingBatch: null,
            isSavingBatch: false,
            batchForm: makeDefaultBatchForm(initialMedicines?.[0] || null),
            batchFormErrors: {},

            // Stock Adjust Modal State
            showAdjustModal: false,
            adjustingBatch: null,
            isAdjustingStock: false,
            adjustForm: {
                operation: 'ADD',
                amount: '',
                reason: 'New shipment delivery intake',
            },
            adjustError: '',
            reasonSuggestions: [
                'New shipment delivery intake',
                'Physical stock audit count verification',
                'Damaged / broken container disposal',
                'Customer return to stock',
                'Expired units removal from shelf',
                'Transfer between store racks',
            ],

            // Stock Audit History Modal State
            showHistoryModal: false,
            historySearch: '',
            historyActionFilter: 'ALL',
            historyBatchFilter: '',
            historyBatchFilterLabel: '',
            historyPage: 1,
            historyPerPage: 10,

            init() {
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            statusTabCount(val) {
                if (val === 'ALL') return this.batches.length;
                return this.batches.filter((b) => b.status === val).length;
            },

            get hasActiveFilters() {
                return (
                    this.searchQuery.trim() !== '' ||
                    this.statusFilter !== 'ALL' ||
                    this.categoryFilter !== 'ALL' ||
                    this.expiryFilter !== 'ALL'
                );
            },

            resetFilters() {
                this.searchQuery = '';
                this.statusFilter = 'ALL';
                this.categoryFilter = 'ALL';
                this.expiryFilter = 'ALL';
                this.currentPage = 1;
            },

            toggleSort(field) {
                if (this.sortField === field) {
                    this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortField = field;
                    this.sortDirection = 'asc';
                }
            },

            get filteredBatches() {
                const q = this.searchQuery.trim().toLowerCase();

                const list = this.batches.filter((b) => {
                    if (this.statusFilter !== 'ALL' && b.status !== this.statusFilter) {
                        return false;
                    }
                    if (
                        this.categoryFilter !== 'ALL' &&
                        String(b.category || '').toLowerCase() !== this.categoryFilter.toLowerCase()
                    ) {
                        return false;
                    }

                    const days = Number(b.daysUntilExpiry ?? formatters.getDaysUntilExpiry(b.expiryDate));
                    if (this.expiryFilter === 'NEXT_30_DAYS' && !(days >= 0 && days <= 30)) {
                        return false;
                    }
                    if (this.expiryFilter === 'NEXT_90_DAYS' && !(days >= 0 && days <= 90)) {
                        return false;
                    }
                    if (this.expiryFilter === 'HEALTHY' && !(days > 90)) {
                        return false;
                    }
                    if (this.expiryFilter === 'EXPIRED' && !(days < 0)) {
                        return false;
                    }

                    if (q !== '') {
                        const haystacks = [
                            b.batchNumber,
                            b.batchId,
                            b.medicineName,
                            b.medicineCode,
                            b.genericName,
                            b.brand,
                            b.formula,
                            b.strength,
                            b.category,
                            b.supplier,
                            b.rack,
                            b.shelf,
                        ];
                        if (!haystacks.some((val) => String(val || '').toLowerCase().includes(q))) {
                            return false;
                        }
                    }

                    return true;
                });

                const dir = this.sortDirection === 'desc' ? -1 : 1;
                const field = this.sortField;

                return [...list].sort((a, b) => {
                    if (field === 'expiryDate') {
                        const tA = new Date(a.expiryDate || 0).getTime() || 0;
                        const tB = new Date(b.expiryDate || 0).getTime() || 0;
                        return (tA - tB) * dir;
                    }
                    if (field === 'quantity' || field === 'sellingPrice' || field === 'purchasePrice') {
                        return ((Number(a[field]) || 0) - (Number(b[field]) || 0)) * dir;
                    }
                    const sA = String(a[field] || '').toLowerCase();
                    const sB = String(b[field] || '').toLowerCase();
                    return sA.localeCompare(sB, undefined, { numeric: true }) * dir;
                });
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredBatches.length / this.itemsPerPage));
            },

            get paginatedBatches() {
                const safe = Math.min(this.currentPage, this.totalPages);
                const start = (safe - 1) * this.itemsPerPage;
                return this.filteredBatches.slice(start, start + this.itemsPerPage);
            },

            get paginationStart() {
                if (this.filteredBatches.length === 0) return 0;
                const safe = Math.min(this.currentPage, this.totalPages);
                return (safe - 1) * this.itemsPerPage + 1;
            },

            get paginationEnd() {
                const safe = Math.min(this.currentPage, this.totalPages);
                return Math.min(safe * this.itemsPerPage, this.filteredBatches.length);
            },

            // Display Formatters & Badge Styles
            formatPrice(val) {
                return formatters.formatCurrency(val);
            },

            formatDateLabel(val) {
                return formatters.formatDate(val);
            },

            formatDateTimeLabel(val) {
                return formatters.formatDateTime(val);
            },

            daysRemainingLabel(batch) {
                const days = Number(batch.daysUntilExpiry ?? formatters.getDaysUntilExpiry(batch.expiryDate));
                if (days < 0) {
                    return `Expired ${Math.abs(days)} day${Math.abs(days) === 1 ? '' : 's'} ago`;
                }
                if (days === 0) {
                    return 'Expires today';
                }
                return `${days} day${days === 1 ? '' : 's'} remaining`;
            },

            batchMedicineHeading(batch) {
                const name = String(batch?.medicineName || '').trim();
                const strength = String(batch?.strength || '').trim();
                if (!strength) return name || 'Medicine';
                if (name.toLowerCase().includes(strength.toLowerCase())) return name;
                return `${name} ${strength}`.trim();
            },

            shortRackShelf(batch) {
                const rack = String(batch?.rack || '').replace(/^rack\s*/i, '').trim() || '-';
                const shelf = String(batch?.shelf || '').replace(/^shelf\s*/i, '').trim() || '-';
                return `${rack}, ${shelf}`;
            },

            quantityPillClass(batch) {
                const qty = Number(batch.quantity) || 0;
                if (qty <= 0 || batch.status === BATCH_STOCK_STATUS.EXPIRED) {
                    return 'bg-rose-50 text-rose-700 border-rose-200';
                }
                if (qty <= (Number(batch.minStockAlert) || this.lowStockThreshold)) {
                    return 'bg-amber-50 text-amber-700 border-amber-200';
                }
                return 'bg-emerald-50 text-[#1C9A58] border-emerald-200';
            },

            quantityDotClass(batch) {
                const qty = Number(batch.quantity) || 0;
                if (qty <= 0 || batch.status === BATCH_STOCK_STATUS.EXPIRED) return 'bg-rose-500';
                if (qty <= (Number(batch.minStockAlert) || this.lowStockThreshold)) return 'bg-amber-500';
                return 'bg-[#1C9A58]';
            },

            statusBadgeClass(status) {
                switch (status) {
                    case BATCH_STOCK_STATUS.EXPIRED:
                        return 'bg-rose-50 text-rose-700 border-rose-200';
                    case BATCH_STOCK_STATUS.OUT_OF_STOCK:
                        return 'bg-slate-100 text-slate-700 border-slate-200';
                    case BATCH_STOCK_STATUS.NEAR_EXPIRY:
                        return 'bg-orange-50 text-orange-700 border-orange-200';
                    case BATCH_STOCK_STATUS.LOW_STOCK:
                        return 'bg-amber-50 text-amber-700 border-amber-200';
                    default:
                        return 'bg-emerald-50 text-[#1C9A58] border-emerald-200';
                }
            },

            statusDotClass(status) {
                switch (status) {
                    case BATCH_STOCK_STATUS.EXPIRED:
                        return 'bg-rose-500';
                    case BATCH_STOCK_STATUS.OUT_OF_STOCK:
                        return 'bg-slate-500';
                    case BATCH_STOCK_STATUS.NEAR_EXPIRY:
                        return 'bg-orange-500';
                    case BATCH_STOCK_STATUS.LOW_STOCK:
                        return 'bg-amber-500';
                    default:
                        return 'bg-[#1C9A58]';
                }
            },

            statusDisplayText(batch) {
                if (batch.status === BATCH_STOCK_STATUS.NEAR_EXPIRY) {
                    const days = Number(batch.daysUntilExpiry ?? formatters.getDaysUntilExpiry(batch.expiryDate));
                    return `Near Expiry (${days}d)`;
                }
                return batch.status || BATCH_STOCK_STATUS.IN_STOCK;
            },

            // Refresh Batches, Summary & History from MySQL REST API
            async refreshAll() {
                try {
                    const [batchesRes, summaryRes, historyRes] = await Promise.all([
                        apiClient.get('/batches'),
                        apiClient.get('/inventory/summary'),
                        apiClient.get('/inventory/history', { limit: 200 }),
                    ]);

                    if (Array.isArray(batchesRes?.data)) {
                        this.batches = batchesRes.data;
                    }
                    if (summaryRes?.data) {
                        this.summary = summaryRes.data;
                        window.Alpine?.store('inventoryAlerts')?.syncFromSummary(summaryRes.data);
                    }
                    if (Array.isArray(historyRes?.data?.history)) {
                        this.stockHistory = historyRes.data.history;
                    }
                    this.$nextTick(() => window.refreshLucideIcons?.());
                } catch {
                    // Graceful fallback
                }
            },

            // =================================================================
            // A. ADD / EDIT BATCH MODAL
            // =================================================================
            get selectedBatchMedicineSubtitle() {
                const targetCode = this.batchForm.medicineId;
                const med = this.medicines.find(
                    (m) => m.medicineId === targetCode || String(m.id) === String(targetCode)
                );
                if (!med) {
                    if (this.editingBatch) {
                        const label = this.batchMedicineHeading(this.editingBatch);
                        const code = this.editingBatch.medicineCode || this.editingBatch.medicineId || '';
                        return `Medicine: ${label}${code ? ` (${code})` : ''}`;
                    }
                    return 'Select a medicine and define batch stock, pricing, expiry, and storage location.';
                }
                const cleanName = formatters.getCleanMedicineName(med);
                const strength = med.strength ? ` ${med.strength}` : '';
                const code = med.medicineId ? ` (${med.medicineId})` : '';
                return `Medicine: ${cleanName}${strength}${code}`;
            },

            formatMedicineOption(med) {
                if (!med) return '';
                const cleanName = formatters.getCleanMedicineName(med);
                const strength = med.strength ? ` ${med.strength}` : '';
                const code = med.medicineId ? ` (${med.medicineId})` : '';
                const cat = med.category ? ` • ${med.category}` : '';
                return `${cleanName}${strength}${code}${cat}`;
            },

            openAddBatchModal() {
                this.editingBatch = null;
                this.batchFormErrors = {};
                this.batchForm = makeDefaultBatchForm(this.medicines[0] || null);
                this.showBatchFormModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            openEditBatchModal(batch) {
                if (!batch) return;
                this.editingBatch = batch;
                this.batchFormErrors = {};
                this.batchForm = {
                    medicineId: batch.medicineCode || batch.medicineId || '',
                    batchNumber: batch.batchNumber || '',
                    quantity: batch.quantity ?? 0,
                    supplier: batch.supplier || '',
                    purchasePrice: batch.purchasePrice ?? 0,
                    sellingPrice: batch.sellingPrice ?? 0,
                    manufacturingDate: batch.manufacturingDate || new Date().toISOString().slice(0, 10),
                    expiryDate: batch.expiryDate || '',
                    rack: batch.rack || 'Rack A-1',
                    shelf: batch.shelf || 'Shelf 1',
                    reason: 'Batch record update',
                };
                this.showBatchFormModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            closeBatchFormModal() {
                this.showBatchFormModal = false;
                this.editingBatch = null;
                this.batchFormErrors = {};
            },

            onSelectBatchMedicine(medCode) {
                delete this.batchFormErrors.medicineId;
                const found = this.medicines.find(
                    (m) => m.medicineId === medCode || String(m.id) === String(medCode)
                );
                if (found && !this.editingBatch) {
                    this.batchForm.purchasePrice = found.purchasePrice ?? 0;
                    this.batchForm.sellingPrice = found.sellingPrice ?? 0;
                    this.batchForm.rack = found.rack || 'Rack A-1';
                    this.batchForm.shelf = found.shelf || 'Shelf 1';
                }
            },

            validateBatchForm() {
                const errs = {};
                if (!this.batchForm.medicineId) {
                    errs.medicineId = 'Please select the parent medicine.';
                }
                if (!this.batchForm.batchNumber || String(this.batchForm.batchNumber).trim() === '') {
                    errs.batchNumber = 'Batch number is required.';
                }
                if (this.batchForm.quantity === '' || Number(this.batchForm.quantity) < 0) {
                    errs.quantity = 'Enter a valid quantity (0 or more).';
                }
                if (this.batchForm.purchasePrice === '' || Number(this.batchForm.purchasePrice) < 0) {
                    errs.purchasePrice = 'Enter a valid cost price.';
                }
                if (this.batchForm.sellingPrice === '' || Number(this.batchForm.sellingPrice) < 0) {
                    errs.sellingPrice = 'Enter a valid selling price.';
                }
                if (!this.batchForm.manufacturingDate) {
                    errs.manufacturingDate = 'Manufacturing date is required.';
                }
                if (!this.batchForm.expiryDate) {
                    errs.expiryDate = 'Expiry date is required.';
                }
                if (
                    this.batchForm.manufacturingDate &&
                    this.batchForm.expiryDate &&
                    new Date(this.batchForm.manufacturingDate) > new Date(this.batchForm.expiryDate)
                ) {
                    errs.expiryDate = 'Expiry date cannot be earlier than manufacturing date.';
                }
                if (!String(this.batchForm.rack || '').trim()) {
                    errs.rack = 'Storage rack is required.';
                }
                if (!String(this.batchForm.shelf || '').trim()) {
                    errs.shelf = 'Shelf / Bin is required.';
                }

                this.batchFormErrors = errs;
                return Object.keys(errs).length === 0;
            },

            async submitBatchForm() {
                if (!this.validateBatchForm()) {
                    alert.validationError(
                        this.batchFormErrors,
                        this.editingBatch ? 'Cannot Update Batch' : 'Cannot Register Batch'
                    );
                    return;
                }

                this.isSavingBatch = true;
                const payload = {
                    medicineId: this.batchForm.medicineId,
                    batchNumber: String(this.batchForm.batchNumber).trim().toUpperCase(),
                    quantity: Math.max(0, Number(this.batchForm.quantity) || 0),
                    supplier: String(this.batchForm.supplier || '').trim(),
                    purchasePrice: Math.max(0, Number(this.batchForm.purchasePrice) || 0),
                    sellingPrice: Math.max(0, Number(this.batchForm.sellingPrice) || 0),
                    manufacturingDate: this.batchForm.manufacturingDate,
                    expiryDate: this.batchForm.expiryDate,
                    rack: String(this.batchForm.rack || '').trim() || 'Rack A-1',
                    shelf: String(this.batchForm.shelf || '').trim() || 'Shelf 1',
                    reason: String(this.batchForm.reason || '').trim(),
                };

                try {
                    if (this.editingBatch) {
                        const id = this.editingBatch.batchId || this.editingBatch.id;
                        const res = await apiClient.put(`/batches/${id}`, payload);
                        alert.toast(res?.message || 'Batch updated successfully!', 'success');
                    } else {
                        const res = await apiClient.post('/batches', payload);
                        alert.toast(res?.message || 'Batch registered to inventory!', 'success');
                    }
                    this.closeBatchFormModal();
                    await this.refreshAll();
                } catch (err) {
                    alert.error('Batch Save Failed', err.message || 'Unable to save batch.');
                } finally {
                    this.isSavingBatch = false;
                }
            },

            // =================================================================
            // B. STOCK ADJUST MODAL (ADD / REMOVE / SET)
            // =================================================================
            get adjustCurrentQty() {
                return Number(this.adjustingBatch?.quantity) || 0;
            },

            get adjustDelta() {
                const amt = parseInt(this.adjustForm.amount, 10);
                if (isNaN(amt)) return 0;
                if (this.adjustForm.operation === 'ADD') return amt;
                if (this.adjustForm.operation === 'REMOVE') return -amt;
                return amt - this.adjustCurrentQty;
            },

            get adjustNewQty() {
                return this.adjustCurrentQty + this.adjustDelta;
            },

            openAdjustModal(batch) {
                if (!batch) return;
                this.adjustingBatch = batch;
                this.adjustError = '';
                this.adjustForm = {
                    operation: 'ADD',
                    amount: '',
                    reason: 'New shipment delivery intake',
                };
                this.showAdjustModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            closeAdjustModal() {
                this.showAdjustModal = false;
                this.adjustingBatch = null;
                this.adjustError = '';
            },

            setAdjustOperation(op) {
                this.adjustForm.operation = op;
                this.adjustError = '';
                if (op === 'ADD') {
                    this.adjustForm.reason = 'New shipment delivery intake';
                } else if (op === 'REMOVE') {
                    this.adjustForm.reason = 'Damaged / broken container disposal';
                } else {
                    this.adjustForm.reason = 'Physical stock audit count verification';
                }
            },

            async submitStockAdjustment() {
                if (!this.adjustingBatch) return;

                const numAmount = parseInt(this.adjustForm.amount, 10);
                const op = this.adjustForm.operation;
                const reasons = [];

                if (isNaN(numAmount) || (op !== 'SET' && numAmount <= 0) || (op === 'SET' && numAmount < 0)) {
                    reasons.push(
                        op === 'SET'
                            ? 'Enter a valid non-negative shelf count (0 or more).'
                            : 'Please enter a positive unit quantity greater than 0.'
                    );
                } else if (this.adjustNewQty < 0) {
                    reasons.push(`Cannot remove ${numAmount} units. Available stock is only ${this.adjustCurrentQty}.`);
                }

                if (!this.adjustForm.reason || this.adjustForm.reason.trim() === '') {
                    reasons.push('Audit reason is mandatory for stock tracking.');
                }

                if (reasons.length > 0) {
                    this.adjustError = reasons[0];
                    alert.validationError(reasons, 'Stock Adjustment Error');
                    return;
                }

                this.isAdjustingStock = true;
                const batchRef = this.adjustingBatch.batchId || this.adjustingBatch.id;
                const reason = this.adjustForm.reason.trim();

                try {
                    let res;
                    if (op === 'ADD') {
                        res = await apiClient.post('/inventory/add-stock', {
                            batchId: batchRef,
                            quantity: numAmount,
                            reason,
                        });
                    } else if (op === 'REMOVE') {
                        res = await apiClient.post('/inventory/remove-stock', {
                            batchId: batchRef,
                            quantity: numAmount,
                            reason,
                        });
                    } else {
                        res = await apiClient.put('/inventory/update-stock', {
                            batchId: batchRef,
                            newQuantity: numAmount,
                            actionType: 'UPDATE',
                            reason,
                        });
                    }

                    alert.toast(res?.message || 'Stock updated successfully!', 'success');
                    this.closeAdjustModal();
                    await this.refreshAll();
                } catch (err) {
                    this.adjustError = err.message || 'Failed to update stock.';
                } finally {
                    this.isAdjustingStock = false;
                }
            },

            // =================================================================
            // C. STOCK HISTORY AUDIT MODAL
            // =================================================================
            get historyMetrics() {
                let totalAdded = 0;
                let totalDeducted = 0;
                for (const h of this.stockHistory) {
                    const diff = Number(h.changedQuantity) || 0;
                    if (diff > 0) totalAdded += diff;
                    else if (diff < 0) totalDeducted += Math.abs(diff);
                }
                return {
                    totalAdded,
                    totalDeducted,
                    totalEvents: this.stockHistory.length,
                };
            },

            get filteredHistory() {
                const q = this.historySearch.trim().toLowerCase();
                return this.stockHistory.filter((item) => {
                    if (this.historyBatchFilter !== '' && item.batchId !== this.historyBatchFilter) {
                        return false;
                    }
                    if (
                        this.historyActionFilter !== 'ALL' &&
                        String(item.actionType || '').toUpperCase() !== this.historyActionFilter
                    ) {
                        return false;
                    }
                    if (q !== '') {
                        const haystacks = [
                            item.medicineName,
                            item.medicineId,
                            item.batchNumber,
                            item.batchId,
                            item.employeeName,
                            item.employeeId,
                            item.reason,
                            item.actionType,
                        ];
                        if (!haystacks.some((v) => String(v || '').toLowerCase().includes(q))) {
                            return false;
                        }
                    }
                    return true;
                });
            },

            get historyTotalPages() {
                return Math.max(1, Math.ceil(this.filteredHistory.length / this.historyPerPage));
            },

            get paginatedHistory() {
                const safe = Math.min(this.historyPage, this.historyTotalPages);
                const start = (safe - 1) * this.historyPerPage;
                return this.filteredHistory.slice(start, start + this.historyPerPage);
            },

            historyActionBadgeClass(actionType) {
                const act = String(actionType || '').toUpperCase();
                if (act === 'ADD' || act === 'RETURN' || act === 'ADD STOCK') {
                    return 'bg-emerald-100 text-emerald-950 border-emerald-300';
                }
                if (act === 'SALE' || act === 'SALE DEDUCTION') {
                    return 'bg-blue-100 text-blue-950 border-blue-300';
                }
                if (act === 'REMOVE' || act === 'REMOVE STOCK' || act === 'DISPOSAL / WASTE') {
                    return 'bg-rose-100 text-rose-950 border-rose-300';
                }
                return 'bg-purple-100 text-purple-950 border-purple-300';
            },

            async openHistoryModal(batch = null) {
                this.historyPage = 1;
                this.historySearch = '';
                this.historyActionFilter = 'ALL';

                if (batch) {
                    this.historyBatchFilter = batch.batchId || '';
                    this.historyBatchFilterLabel = `${batch.batchNumber} (${batch.medicineName})`;
                } else {
                    this.historyBatchFilter = '';
                    this.historyBatchFilterLabel = '';
                }

                this.showHistoryModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());

                try {
                    const res = await apiClient.get('/inventory/history', { limit: 200 });
                    if (Array.isArray(res?.data?.history)) {
                        this.stockHistory = res.data.history;
                        this.$nextTick(() => window.refreshLucideIcons?.());
                    }
                } catch {
                    // Keep initial history
                }
            },

            closeHistoryModal() {
                this.showHistoryModal = false;
            },

            // =================================================================
            // D. ADMIN BATCH DELETE
            // =================================================================
            async confirmDeleteBatch(batch) {
                if (!batch) return;
                const confirmed = await alert.confirm({
                    title: `Discard Batch "${batch.batchNumber}"?`,
                    text: `Are you sure you want to permanently discard this batch? Remaining ${batch.quantity || 0} units will be logged in Stock Audit History.`,
                    confirmButtonText: 'Confirm Discard',
                    cancelButtonText: 'Keep Batch',
                    isDanger: true,
                });

                if (!confirmed) return;

                try {
                    const id = batch.batchId || batch.id;
                    const res = await apiClient.delete(`/batches/${id}`);
                    alert.toast(res?.message || 'Batch removed from inventory.', 'success');
                    await this.refreshAll();
                } catch (err) {
                    alert.error('Delete Failed', err.message || 'Only Administrators can delete batches.');
                }
            },
        })
    );
}
