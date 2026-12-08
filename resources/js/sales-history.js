import apiClient, { formatters, alert } from './api';

export function registerSalesHistoryManager(Alpine) {
    Alpine.data(
        'salesHistoryManager',
        (initialSales = [], initialSummary = {}, initialEmployees = [], currentUser = null) => ({
            sales: Array.isArray(initialSales) ? initialSales : [],
            summary: initialSummary || {
                totalSalesCount: 0,
                todaySalesCount: 0,
                totalRevenue: 0,
                todayRevenue: 0,
                totalDiscountGiven: 0,
                averageOrderValue: 0,
                paymentMethods: { cash: 0, card: 0 },
            },
            employees: Array.isArray(initialEmployees) ? initialEmployees : [],
            currentUser,

            // Filters & Pagination
            searchQuery: '',
            dateRangeFilter: 'all',
            employeeFilter: 'all',
            paymentFilter: 'all',
            sortField: 'date',
            sortOrder: 'desc',
            pageSize: 10,
            currentPage: 1,
            expandedInvoice: null,

            // Customer Return Modal State
            showReturnModal: false,
            returnTargetSale: null,
            isReturning: false,
            returnError: '',
            returnForm: {
                selectedBatchNumber: '',
                medicineName: '',
                medicineId: '',
                batchId: '',
                quantity: 1,
                reason: 'Customer returned unused unopened medicine',
            },

            init() {
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            get hasActiveFilters() {
                return (
                    this.searchQuery.trim() !== '' ||
                    this.dateRangeFilter !== 'all' ||
                    this.employeeFilter !== 'all' ||
                    this.paymentFilter !== 'all'
                );
            },

            resetFilters() {
                this.searchQuery = '';
                this.dateRangeFilter = 'all';
                this.employeeFilter = 'all';
                this.paymentFilter = 'all';
                this.sortField = 'date';
                this.sortOrder = 'desc';
                this.currentPage = 1;
            },

            toggleSort(field) {
                if (this.sortField === field) {
                    this.sortOrder = this.sortOrder === 'desc' ? 'asc' : 'desc';
                } else {
                    this.sortField = field;
                    this.sortOrder = 'desc';
                }
            },

            toggleExpand(invoiceNumber) {
                this.expandedInvoice = this.expandedInvoice === invoiceNumber ? null : invoiceNumber;
            },

            get filteredSales() {
                const q = this.searchQuery.trim().toLowerCase();
                const now = new Date();
                const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();

                const list = this.sales.filter((s) => {
                    if (this.employeeFilter !== 'all') {
                        const empName = String(s.employeeName || '').toLowerCase();
                        if (empName !== this.employeeFilter.toLowerCase() && s.employeeId !== this.employeeFilter) {
                            return false;
                        }
                    }

                    if (this.paymentFilter !== 'all' && s.paymentMethod !== this.paymentFilter) {
                        return false;
                    }

                    if (this.dateRangeFilter !== 'all') {
                        const ts = new Date(s.saleDateTime || s.date || 0).getTime();
                        if (this.dateRangeFilter === 'today' && ts < todayStart) return false;
                        if (this.dateRangeFilter === 'week' && ts < todayStart - 7 * 86400000) return false;
                        if (this.dateRangeFilter === 'month') {
                            const monthStart = new Date(now.getFullYear(), now.getMonth(), 1).getTime();
                            if (ts < monthStart) return false;
                        }
                    }

                    if (q !== '') {
                        const itemMatch = Array.isArray(s.items)
                            ? s.items.some((it) =>
                                [it.medicineName, it.genericName, it.batchNumber]
                                    .some((v) => String(v || '').toLowerCase().includes(q))
                            )
                            : false;

                        const headerMatch = [
                            s.invoiceNumber,
                            s.patientName,
                            s.doctorName,
                            s.prescription,
                            s.prescriptionRef,
                            s.employeeName,
                        ].some((v) => String(v || '').toLowerCase().includes(q));

                        if (!itemMatch && !headerMatch) return false;
                    }

                    return true;
                });

                const dir = this.sortOrder === 'asc' ? 1 : -1;
                const field = this.sortField;

                return [...list].sort((a, b) => {
                    if (field === 'finalAmount') {
                        return ((Number(a.finalAmount ?? a.grandTotal) || 0) - (Number(b.finalAmount ?? b.grandTotal) || 0)) * dir;
                    }
                    if (field === 'invoiceNumber') {
                        return String(a.invoiceNumber || '').localeCompare(String(b.invoiceNumber || '')) * dir;
                    }
                    const tA = new Date(a.saleDateTime || a.date || 0).getTime();
                    const tB = new Date(b.saleDateTime || b.date || 0).getTime();
                    return (tA - tB) * dir;
                });
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredSales.length / this.pageSize));
            },

            get paginatedSales() {
                const safe = Math.min(this.currentPage, this.totalPages);
                const start = (safe - 1) * this.pageSize;
                return this.filteredSales.slice(start, start + this.pageSize);
            },

            get paginationStart() {
                if (this.filteredSales.length === 0) return 0;
                const safe = Math.min(this.currentPage, this.totalPages);
                return (safe - 1) * this.pageSize + 1;
            },

            get paginationEnd() {
                const safe = Math.min(this.currentPage, this.totalPages);
                return Math.min(safe * this.pageSize, this.filteredSales.length);
            },

            saleItemsSummary(sale) {
                const items = Array.isArray(sale?.items) ? sale.items : [];
                if (items.length === 0) return 'No items';
                const names = items.slice(0, 2).map((i) => i.medicineName || i.name);
                const extra = items.length - names.length;
                return extra > 0 ? `${names.join(', ')} +${extra} more` : names.join(', ');
            },

            saleTotalUnits(sale) {
                return (sale?.items || []).reduce((sum, i) => sum + (Number(i.quantity) || 0), 0);
            },

            formatPrice(val) {
                return formatters.formatCurrency(val);
            },

            formatDateTimeLabel(val) {
                return formatters.formatDateTime(val);
            },

            // Reusable Invoice Modal Actions
            viewInvoice(sale) {
                if (!sale) return;
                Alpine.store('invoiceModal').open(sale);
            },

            printInvoice(sale) {
                if (!sale) return;
                Alpine.store('invoiceModal').open(sale);
                setTimeout(() => Alpine.store('invoiceModal').print(), 250);
            },

            // Customer Return Modal Actions
            get selectedReturnItem() {
                const items = this.returnTargetSale?.items || [];
                return (
                    items.find((i) => i.batchNumber === this.returnForm.selectedBatchNumber) ||
                    items[0] ||
                    null
                );
            },

            get returnMaxQty() {
                return Math.max(1, Number(this.selectedReturnItem?.quantity) || 1);
            },

            openReturnModal(sale, specificItem = null) {
                if (!sale || !Array.isArray(sale.items) || sale.items.length === 0) return;
                this.returnTargetSale = sale;
                this.returnError = '';
                const target = specificItem || sale.items[0];
                this.returnForm = {
                    selectedBatchNumber: target.batchNumber || '',
                    medicineName: target.medicineName || '',
                    medicineId: target.medicineId || target.medicineCode || '',
                    batchId: target.batchId || target.batchCode || '',
                    quantity: Math.max(1, Number(target.quantity) || 1),
                    reason: 'Customer returned unused unopened medicine',
                };
                this.showReturnModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            onSelectReturnItem(batchNum) {
                const items = this.returnTargetSale?.items || [];
                const target = items.find((i) => i.batchNumber === batchNum);
                if (target) {
                    this.returnForm.medicineName = target.medicineName || '';
                    this.returnForm.medicineId = target.medicineId || target.medicineCode || '';
                    this.returnForm.batchId = target.batchId || target.batchCode || '';
                    this.returnForm.quantity = Math.max(1, Number(target.quantity) || 1);
                }
            },

            closeReturnModal() {
                this.showReturnModal = false;
                this.returnTargetSale = null;
                this.returnError = '';
            },

            async refreshSalesAndSummary() {
                try {
                    const [salesRes, summaryRes] = await Promise.all([
                        apiClient.get('/sales'),
                        apiClient.get('/sales/summary'),
                    ]);
                    if (Array.isArray(salesRes?.data)) {
                        this.sales = salesRes.data;
                    }
                    if (summaryRes?.data) {
                        this.summary = summaryRes.data;
                    }
                    this.$nextTick(() => window.refreshLucideIcons?.());
                } catch {
                    // Non-blocking refresh fallback
                }
            },

            async submitCustomerReturn() {
                if (!this.returnTargetSale || !this.selectedReturnItem) return;

                const qty = parseInt(this.returnForm.quantity, 10);
                if (isNaN(qty) || qty < 1 || qty > this.returnMaxQty) {
                    this.returnError = `Return quantity must be between 1 and ${this.returnMaxQty}.`;
                    return;
                }
                if (!this.returnForm.reason || this.returnForm.reason.trim() === '') {
                    this.returnError = 'Return reason is required for audit logging.';
                    return;
                }

                this.isReturning = true;
                this.returnError = '';

                try {
                    const res = await apiClient.post('/sales/return-item', {
                        invoiceNumber: this.returnTargetSale.invoiceNumber,
                        batchNumber: this.selectedReturnItem.batchNumber,
                        batchId: this.selectedReturnItem.batchId || this.selectedReturnItem.batchCode,
                        medicineId: this.selectedReturnItem.medicineId || this.selectedReturnItem.medicineCode,
                        medicineName: this.selectedReturnItem.medicineName,
                        quantity: qty,
                        reason: this.returnForm.reason.trim(),
                    });

                    alert.toast(res?.message || 'Customer return processed successfully!', 'success');
                    this.closeReturnModal();
                    await this.refreshSalesAndSummary();
                    window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
                } catch (err) {
                    this.returnError = err.message || 'Failed to process customer return.';
                } finally {
                    this.isReturning = false;
                }
            },
        })
    );
}
