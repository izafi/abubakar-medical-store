import apiClient, { formatters, alert } from './api';

const REPORT_TYPES = [
    { id: 'daily_sales', name: '1. Daily Sales Report', category: 'sales', badge: 'Financial Audit' },
    { id: 'weekly_sales', name: '2. Weekly Sales Report', category: 'sales', badge: 'Financial Audit' },
    { id: 'monthly_sales', name: '3. Monthly Sales Report', category: 'sales', badge: 'Financial Audit' },
    { id: 'revenue', name: '4. Revenue Report', category: 'sales', badge: 'Financial Audit' },
    { id: 'best_selling', name: '5. Best Selling Medicines', category: 'sales', badge: 'Financial Audit' },
    { id: 'total_inventory', name: '6. Total Inventory Report', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'low_stock', name: '7. Low Stock Report', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'out_of_stock', name: '8. Out of Stock Report', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'expired', name: '9. Expired Medicines Report', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'near_expiry', name: '10. Near Expiry Report', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'medicine_sales', name: '11. Medicine-wise Sales', category: 'sales', badge: 'Financial Audit' },
    { id: 'category_stock', name: '12. Category-wise Stock', category: 'inventory', badge: 'Inventory Audit' },
    { id: 'batch_stock', name: '13. Batch-wise Stock', category: 'inventory', badge: 'Inventory Audit' },
];

const DATE_PRESETS = [
    { value: 'all', label: 'All Available Records', shortLabel: 'All' },
    { value: 'today', label: 'Today Only', shortLabel: 'Today' },
    { value: 'yesterday', label: 'Yesterday', shortLabel: 'Yesterday' },
    { value: '7days', label: 'Last 7 Days', shortLabel: 'Last 7 Days' },
    { value: 'this_month', label: 'This Month', shortLabel: 'This Month' },
    { value: 'this_year', label: 'This Year', shortLabel: 'This Year' },
];

export function registerReportsManager(Alpine) {
    Alpine.data('reportsManager', (initialSales = {}, employees = [], categories = []) => ({
        reportTypes: REPORT_TYPES,
        datePresets: DATE_PRESETS,
        employees: Array.isArray(employees) ? employees : [],
        categories: Array.isArray(categories) ? categories : [],

        activeReportId: 'daily_sales',
        categoryFilter: 'all', // 'all' | 'sales' | 'inventory'
        dateRange: 'all',
        searchQuery: '',
        loading: false,

        // Lifetime KPIs (captured from initial all-time sales report)
        lifetimeSummary: initialSales?.summary || {
            totalRevenue: 0,
            totalInvoices: 0,
            totalUnitsSold: 0,
            totalDiscount: 0,
        },

        // Real API datasets
        salesData: initialSales || { summary: {}, timeline: [], sales: [] },
        revenueData: { summary: {}, monthlyBreakdown: [] },
        bestSellingData: { count: 0, ranking: [] },
        inventoryData: { summary: {}, batches: [] },
        categoryData: [],

        loadedEndpoints: {
            sales: true,
            revenue: false,
            best_selling: false,
            inventory: false,
            category: false,
        },

        init() {
            this.$nextTick(() => window.refreshLucideIcons?.());
        },

        get salesReportsCount() {
            return this.reportTypes.filter((r) => r.category === 'sales').length;
        },

        get inventoryReportsCount() {
            return this.reportTypes.filter((r) => r.category === 'inventory').length;
        },

        get filteredReportTypes() {
            if (this.categoryFilter === 'all') return this.reportTypes;
            return this.reportTypes.filter((r) => r.category === this.categoryFilter);
        },

        get activeReport() {
            return this.reportTypes.find((r) => r.id === this.activeReportId) || this.reportTypes[0];
        },

        get activeDateShortLabel() {
            const preset = this.datePresets.find((p) => p.value === this.dateRange);
            return preset ? preset.shortLabel : 'All';
        },

        get activeDateLabel() {
            const preset = this.datePresets.find((p) => p.value === this.dateRange);
            return preset ? preset.label : 'All Available Records';
        },

        setCategoryFilter(cat) {
            this.categoryFilter = cat;
            const list = this.filteredReportTypes;
            if (list.length > 0 && !list.some((r) => r.id === this.activeReportId)) {
                this.activeReportId = list[0].id;
                this.fetchActiveReport();
            }
        },

        onReportChange() {
            this.fetchActiveReport();
        },

        onDateRangeChange() {
            this.loadedEndpoints.sales = false;
            this.loadedEndpoints.revenue = false;
            this.loadedEndpoints.best_selling = false;
            this.loadedEndpoints.category = false;
            this.fetchActiveReport();
        },

        endpointKeyForReport(reportId) {
            if (reportId === 'daily_sales' || reportId === 'weekly_sales') return 'sales';
            if (reportId === 'monthly_sales' || reportId === 'revenue') return 'revenue';
            if (reportId === 'best_selling' || reportId === 'medicine_sales') return 'best_selling';
            if (reportId === 'category_stock') return 'category';
            return 'inventory';
        },

        async fetchActiveReport(force = false) {
            const key = this.endpointKeyForReport(this.activeReportId);
            if (!force && this.loadedEndpoints[key]) {
                this.$nextTick(() => window.refreshLucideIcons?.());
                return;
            }

            const endpointMap = {
                sales: '/reports/sales',
                revenue: '/reports/revenue',
                best_selling: '/reports/best-selling-medicines',
                inventory: '/reports/inventory',
                category: '/reports/category',
            };

            const params = new URLSearchParams();
            if (this.dateRange && this.dateRange !== 'all' && key !== 'inventory') {
                params.set('dateRange', this.dateRange);
            }
            const qs = params.toString();
            const url = qs ? `${endpointMap[key]}?${qs}` : endpointMap[key];

            this.loading = true;
            try {
                const res = await apiClient.get(url);
                const payload = res?.data;

                if (key === 'sales') {
                    this.salesData = payload || { summary: {}, timeline: [], sales: [] };
                    if (this.dateRange === 'all' && payload?.summary) {
                        this.lifetimeSummary = payload.summary;
                    }
                } else if (key === 'revenue') {
                    this.revenueData = payload || { summary: {}, monthlyBreakdown: [] };
                } else if (key === 'best_selling') {
                    this.bestSellingData = payload || { count: 0, ranking: [] };
                } else if (key === 'inventory') {
                    this.inventoryData = payload || { summary: {}, batches: [] };
                } else if (key === 'category') {
                    this.categoryData = Array.isArray(payload) ? payload : [];
                }

                this.loadedEndpoints[key] = true;
            } catch (err) {
                alert.toast(err?.message || 'Failed to load report data', 'error');
            } finally {
                this.loading = false;
                this.$nextTick(() => window.refreshLucideIcons?.());
            }
        },

        matchesSearch(...fields) {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return true;
            return fields.some((f) => String(f ?? '').toLowerCase().includes(q));
        },

        // 1. Daily Sales Rows
        get dailySalesRows() {
            const list = Array.isArray(this.salesData?.timeline) ? this.salesData.timeline : [];
            return [...list]
                .sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime())
                .filter((r) => this.matchesSearch(r.date, this.formatDate(r.date), r.revenue, r.invoicesCount));
        },

        // 2. Weekly Sales Rows (aggregated from real daily timeline)
        get weeklySalesRows() {
            const list = Array.isArray(this.salesData?.timeline) ? this.salesData.timeline : [];
            const weekMap = new Map();

            list.forEach((row) => {
                const d = new Date(row.date);
                if (isNaN(d.getTime())) return;
                const day = d.getDay();
                const diff = d.getDate() - day + (day === 0 ? -6 : 1);
                const monday = new Date(d.getFullYear(), d.getMonth(), diff);
                const key = monday.toISOString().slice(0, 10);

                if (!weekMap.has(key)) {
                    weekMap.set(key, {
                        weekStart: key,
                        invoicesCount: 0,
                        unitsSold: 0,
                        subtotal: 0,
                        discount: 0,
                        revenue: 0,
                    });
                }
                const entry = weekMap.get(key);
                entry.invoicesCount += Number(row.invoicesCount || 0);
                entry.unitsSold += Number(row.unitsSold || 0);
                entry.subtotal += Number(row.subtotal || 0);
                entry.discount += Number(row.discount || 0);
                entry.revenue += Number(row.revenue || 0);
            });

            return Array.from(weekMap.values())
                .sort((a, b) => new Date(b.weekStart).getTime() - new Date(a.weekStart).getTime())
                .filter((r) => this.matchesSearch(r.weekStart, this.formatDate(r.weekStart), r.revenue));
        },

        // 3 & 4. Monthly Sales / Revenue Rows
        get monthlyRevenueRows() {
            const list = Array.isArray(this.revenueData?.monthlyBreakdown) ? this.revenueData.monthlyBreakdown : [];
            return [...list]
                .sort((a, b) => String(b.month).localeCompare(String(a.month)))
                .filter((m) => this.matchesSearch(m.month, m.netRevenue, m.count));
        },

        // 5 & 11. Best-Selling & Medicine-wise Sales Rows
        get bestSellingRows() {
            const list = Array.isArray(this.bestSellingData?.ranking) ? this.bestSellingData.ranking : [];
            return list.filter((i) =>
                this.matchesSearch(i.medicineName, i.genericName, i.strength, i.category, i.medicineCode)
            );
        },

        // 6, 7, 8, 9, 10, 13. Inventory / Batch Audit Rows
        get inventoryBatchRows() {
            const batches = Array.isArray(this.inventoryData?.batches) ? this.inventoryData.batches : [];
            let filtered = batches;

            if (this.activeReportId === 'low_stock') {
                filtered = batches.filter((b) => b.status === 'Low Stock');
            } else if (this.activeReportId === 'out_of_stock') {
                filtered = batches.filter((b) => b.status === 'Out of Stock' || Number(b.quantity) <= 0);
            } else if (this.activeReportId === 'expired') {
                filtered = batches.filter((b) => b.status === 'Expired');
            } else if (this.activeReportId === 'near_expiry') {
                filtered = batches.filter((b) => b.status === 'Near Expiry');
            }

            return filtered.filter((b) =>
                this.matchesSearch(
                    b.medicineName,
                    b.medicineCode,
                    b.batchNumber,
                    b.category,
                    b.supplier,
                    b.rack,
                    b.shelf,
                    b.status
                )
            );
        },

        // 12. Category-wise Stock Rows
        get categoryStockRows() {
            const list = Array.isArray(this.categoryData) ? this.categoryData : [];
            return list.filter((c) => this.matchesSearch(c.category, c.totalStockUnits, c.revenue));
        },

        shortRackShelf(b) {
            const r = String(b?.rack || '').replace(/^rack\s*/i, '').trim() || '-';
            const s = String(b?.shelf || '').replace(/^shelf\s*/i, '').trim() || '-';
            return `${r}, ${s}`;
        },

        statusBadgeClass(status) {
            if (status === 'Expired') return 'bg-rose-50 text-rose-700 border-rose-200';
            if (status === 'Near Expiry') return 'bg-orange-50 text-orange-700 border-orange-200';
            if (status === 'Low Stock') return 'bg-amber-50 text-amber-700 border-amber-200';
            if (status === 'Out of Stock') return 'bg-slate-100 text-slate-700 border-slate-200';
            return 'bg-emerald-50 text-[#1C9A58] border-emerald-200';
        },

        printReport() {
            window.print();
        },

        formatCurrency(val) {
            return formatters.formatCurrency(val);
        },

        formatNumber(val) {
            return Number(val || 0).toLocaleString('en-PK');
        },

        formatDate(val) {
            return formatters.formatDate(val);
        },

        formatDateTime(val) {
            return formatters.formatDateTime(val);
        },
    }));
}
