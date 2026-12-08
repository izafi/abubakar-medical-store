import apiClient, { formatters, alert } from './api';

const CATEGORY_COLORS = [
    'bg-[#1C9A58]',
    'bg-[#0F3A2C]',
    'bg-blue-600',
    'bg-indigo-600',
    'bg-purple-600',
    'bg-amber-500',
    'bg-rose-500',
    'bg-teal-500',
];

export function registerDashboardManager(Alpine) {
    Alpine.data(
        'dashboardManager',
        (
            initialSummary = {},
            initialSales14 = [],
            initialPurchases14 = [],
            initialCategoryStock = { totalUnits: 0, categories: [] },
            initialAlerts = { expired: [], nearExpiry: [], lowStock: [], reorderAlerts: [] },
            initialRecentSales = [],
            initialRecentActivities = []
        ) => ({
            summary: initialSummary || {},
            sales14: Array.isArray(initialSales14) ? initialSales14 : [],
            purchases14: Array.isArray(initialPurchases14) ? initialPurchases14 : [],
            categoryStock: initialCategoryStock || { totalUnits: 0, categories: [] },
            alerts: initialAlerts || { expired: [], nearExpiry: [], lowStock: [], reorderAlerts: [] },
            recentSales: Array.isArray(initialRecentSales) ? initialRecentSales : [],
            recentActivities: Array.isArray(initialRecentActivities) ? initialRecentActivities : [],

            hoveredSalesIdx: null,
            hoveredPurchaseIdx: null,
            refreshing: false,

            init() {
                window.addEventListener('abm:batch-saved', () => {
                    this.refreshDashboard(true);
                });
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            get activeSalesPoint() {
                if (this.hoveredSalesIdx === null) return null;
                return this.sales14[this.hoveredSalesIdx] || null;
            },

            get peak14DayRevenue() {
                return Math.max(...this.sales14.map((item) => Number(item.revenue || 0)), 0);
            },

            get total14DayRevenue() {
                return this.sales14.reduce((sum, item) => sum + Number(item.revenue || 0), 0);
            },

            get salesPoints() {
                const list = this.sales14;
                if (!list.length) return [];

                const left = 12;
                const right = 388;
                const top = 16;
                const bottom = 148;
                const maxVal = Math.max(...list.map((d) => Number(d.revenue || 0)), 1);
                const step = list.length > 1 ? (right - left) / (list.length - 1) : 0;

                return list.map((d, i) => {
                    const val = Number(d.revenue || 0);
                    const x = Number((left + i * step).toFixed(2));
                    const y = Number((bottom - (val / maxVal) * (bottom - top)).toFixed(2));
                    return { ...d, x, y };
                });
            },

            get salesLinePath() {
                const pts = this.salesPoints;
                if (!pts.length) return '';
                if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;

                let d = `M ${pts[0].x} ${pts[0].y}`;
                for (let i = 0; i < pts.length - 1; i++) {
                    const p0 = pts[i];
                    const p1 = pts[i + 1];
                    const cx = ((p0.x + p1.x) / 2).toFixed(2);
                    d += ` C ${cx} ${p0.y}, ${cx} ${p1.y}, ${p1.x} ${p1.y}`;
                }
                return d;
            },

            get salesAreaPath() {
                const pts = this.salesPoints;
                if (!pts.length) return '';
                const line = this.salesLinePath;
                const last = pts[pts.length - 1];
                const first = pts[0];
                return `${line} L ${last.x} 148 L ${first.x} 148 Z`;
            },

            get activePurchasePoint() {
                if (this.hoveredPurchaseIdx === null) return null;
                return this.purchases14[this.hoveredPurchaseIdx] || null;
            },

            get peak14DayPurchaseUnits() {
                return Math.max(...this.purchases14.map((d) => Number(d.units || 0)), 0);
            },

            get maxPurchaseUnits() {
                return Math.max(this.peak14DayPurchaseUnits, 1);
            },

            purchaseBarHeight(units) {
                const val = Number(units || 0);
                if (val <= 0) return 5;
                return Math.max(14, Math.round((val / this.maxPurchaseUnits) * 94));
            },

            categoryBarColor(idx) {
                return CATEGORY_COLORS[idx % CATEGORY_COLORS.length];
            },

            get lowStockList() {
                return Array.isArray(this.alerts?.lowStock) ? this.alerts.lowStock : [];
            },

            get expiringSoonList() {
                const near = Array.isArray(this.alerts?.nearExpiry) ? this.alerts.nearExpiry : [];
                const exp = Array.isArray(this.alerts?.expired) ? this.alerts.expired : [];
                return [...exp, ...near];
            },

            get reorderList() {
                return Array.isArray(this.alerts?.reorderAlerts) ? this.alerts.reorderAlerts : [];
            },

            batchTitle(batch) {
                const name = String(batch?.medicine?.name || batch?.medicineName || 'Medicine').trim();
                const strength = String(batch?.medicine?.strength || batch?.strength || '').trim();
                if (!strength || name.toLowerCase().includes(strength.toLowerCase())) return name;
                return `${name} ${strength}`;
            },

            shortRackShelf(batch) {
                const r = String(batch?.rack || '').replace(/^rack\s*/i, '').trim();
                const s = String(batch?.shelf || '').replace(/^shelf\s*/i, '').trim();
                if (!r && !s) return '';
                return [r, s].filter(Boolean).join(', ');
            },

            openRestock(batch) {
                if (!batch) return;
                const store = Alpine.store('quickAdjustModal');
                if (store && typeof store.openAdjust === 'function') {
                    store.openAdjust(batch.medicine || { name: batch.medicineName, strength: batch.strength }, batch);
                } else {
                    window.location.href = '/inventory?status=Low+Stock';
                }
            },

            async refreshDashboard(silent = false) {
                if (this.refreshing) return;
                this.refreshing = true;
                try {
                    const res = await apiClient.get('/dashboard');
                    const payload = res?.data || {};
                    if (payload.cards) this.summary = payload.cards;
                    if (Array.isArray(payload.charts?.sales14Days)) this.sales14 = payload.charts.sales14Days;
                    if (Array.isArray(payload.charts?.purchases14Days)) this.purchases14 = payload.charts.purchases14Days;
                    if (payload.charts?.categoryStock) this.categoryStock = payload.charts.categoryStock;
                    if (payload.alerts) this.alerts = payload.alerts;
                    if (Array.isArray(payload.tables?.recentSales)) this.recentSales = payload.tables.recentSales;
                    if (Array.isArray(payload.tables?.recentActivities)) this.recentActivities = payload.tables.recentActivities;
                    if (!silent) {
                        alert.toast('Dashboard metrics refreshed', 'success');
                    }
                    this.$nextTick(() => window.refreshLucideIcons?.());
                } catch (err) {
                    if (!silent) {
                        alert.toast(err?.message || 'Failed to refresh dashboard', 'error');
                    }
                } finally {
                    this.refreshing = false;
                }
            },

            viewInvoice(sale) {
                if (!sale) return;
                const store = Alpine.store('invoiceModal');
                if (store && typeof store.open === 'function') {
                    store.open(sale);
                }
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
        })
    );
}
