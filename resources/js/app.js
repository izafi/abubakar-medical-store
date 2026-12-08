import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import apiClient, { formatters, alert, ABMSwal } from './api';
import { registerMedicineCounterManager, registerPosCartStore } from './counter';
import { registerDashboardManager } from './dashboard';
import { initGlobalDatePicker } from './datepicker';
import { registerEmployeesManager } from './employees';
import { registerInventoryManager } from './inventory';
import { registerMedicinesManager } from './medicines';
import { initMobileSelectEnhancer } from './mobile-select';
import { registerInvoiceModalStore, registerPosManager } from './pos';
import { registerQuickAdjustModalStore, registerQuickBatchModalStore, registerQuickMedicineModalStore } from './quick-batch';
import { registerReportsManager } from './reports';
import { registerSalesHistoryManager } from './sales-history';
import { registerSettingsManager } from './settings';

// Expose global utilities for Blade inline Alpine / @stack('scripts') usage
window.Alpine = Alpine;
window.api = apiClient;
window.apiClient = apiClient;
window.formatters = formatters;
window.abmAlert = alert;
window.ABMSwal = ABMSwal;

let iconObserver = null;
let iconRafId = null;

const hasUnrenderedLucide = (root = document) =>
    Boolean(root?.querySelector?.(':not(svg)[data-lucide]'));

export function refreshLucideIcons() {
    if (!hasUnrenderedLucide(document)) {
        return;
    }

    if (iconObserver) {
        iconObserver.disconnect();
    }

    try {
        createIcons({
            icons,
            attrs: {
                'stroke-width': '2',
            },
            nameAttr: 'data-lucide',
        });
    } finally {
        if (iconObserver && document.body) {
            iconObserver.observe(document.body, { childList: true, subtree: true });
        }
    }
}

const scheduleLucideRefresh = () => {
    if (iconRafId !== null) return;
    iconRafId = window.requestAnimationFrame(() => {
        iconRafId = null;
        refreshLucideIcons();
    });
};

window.refreshLucideIcons = scheduleLucideRefresh;

// Initialize Alpine shell state store & module controllers
document.addEventListener('alpine:init', () => {
    const initialAlerts = window.ABM_CONFIG?.alerts || {};
    Alpine.store('inventoryAlerts', {
        lowStockCount: Number(initialAlerts.lowStockCount || 0),
        expiringSoonCount: Number(initialAlerts.expiringSoonCount || 0),
        expiredCount: Number(initialAlerts.expiredCount || 0),
        totalAlerts: Number(initialAlerts.totalAlerts || 0),
        loading: false,

        get hasAlerts() {
            return this.totalAlerts > 0;
        },

        get sidebarBadgeText() {
            if (this.totalAlerts <= 0) return '';
            const activeKinds =
                (this.lowStockCount > 0 ? 1 : 0) +
                (this.expiringSoonCount > 0 ? 1 : 0) +
                (this.expiredCount > 0 ? 1 : 0);
            if (activeKinds > 1) {
                return `${this.totalAlerts} alerts`;
            }
            if (this.expiredCount > 0) {
                return `${this.expiredCount} exp`;
            }
            if (this.expiringSoonCount > 0) {
                return `${this.expiringSoonCount} soon`;
            }
            return `${this.lowStockCount} low`;
        },

        get sidebarBadgeClass() {
            return this.expiredCount > 0 ? 'bg-red-500 text-white' : 'bg-amber-500 text-white';
        },

        get sidebarDotClass() {
            return this.expiredCount > 0 ? 'bg-red-400' : 'bg-amber-400';
        },

        syncFromSummary(summary) {
            if (!summary || typeof summary !== 'object') return;
            this.lowStockCount = Number(summary.lowStockCount ?? 0);
            this.expiringSoonCount = Number(summary.nearExpiryCount ?? summary.expiringSoonCount ?? 0);
            this.expiredCount = Number(summary.expiredStockCount ?? summary.expiredCount ?? 0);
            this.totalAlerts = this.lowStockCount + this.expiringSoonCount + this.expiredCount;
        },

        async refresh() {
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await apiClient.get('/inventory/summary');
                if (res?.data) {
                    this.syncFromSummary(res.data);
                }
            } catch {
                // Keep previous counts silently if request fails
            } finally {
                this.loading = false;
            }
        },
    });

    const triggerAlertsRefresh = () => {
        Alpine.store('inventoryAlerts')?.refresh();
    };
    window.addEventListener('abm:inventory-changed', triggerAlertsRefresh);
    window.addEventListener('abm:batch-saved', triggerAlertsRefresh);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            triggerAlertsRefresh();
        }
    });

    initGlobalDatePicker();
    initMobileSelectEnhancer();
    registerPosCartStore(Alpine);
    registerInvoiceModalStore(Alpine);
    registerQuickBatchModalStore(Alpine);
    registerQuickAdjustModalStore(Alpine);
    registerQuickMedicineModalStore(Alpine);
    registerMedicineCounterManager(Alpine);
    registerDashboardManager(Alpine);
    registerPosManager(Alpine);
    registerReportsManager(Alpine);
    registerSalesHistoryManager(Alpine);
    registerEmployeesManager(Alpine);
    registerInventoryManager(Alpine);
    registerMedicinesManager(Alpine);
    registerSettingsManager(Alpine);

    Alpine.data('appLayout', () => ({
        mobileMenuOpen: false,
        sidebarCollapsed: Boolean(window.ABM_CONFIG?.sidebarCollapsed),
        showNotifications: false,
        showUserDropdown: false,

        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            if (window.ABM_CONFIG?.isAuthenticated) {
                apiClient
                    .put('/auth/preferences', { sidebarCollapsed: this.sidebarCollapsed })
                    .catch(() => {});
            }
        },

        async confirmSignOut() {
            this.showUserDropdown = false;
            const confirmed = await alert.confirm({
                title: 'Sign Out Session?',
                text: 'Are you sure you want to lock this station and sign out?',
                confirmButtonText: 'Yes, Sign Out',
                cancelButtonText: 'Cancel',
                isDanger: true,
            });
            if (!confirmed) return;

            try {
                await apiClient.post('/auth/logout');
                alert.toast('Station locked. Please sign in to resume.', 'info');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 500);
            } catch (err) {
                alert.toast(err?.message || 'Unable to sign out. Please try again.', 'error');
            }
        },
    }));
});

Alpine.start();

// Render Lucide icons on initial DOM load and whenever unrendered [data-lucide] placeholders appear
const bootIcons = () => {
    refreshLucideIcons();

    if (!document.body) return;

    iconObserver = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType !== 1) continue;
                const tag = node.tagName ? node.tagName.toUpperCase() : '';
                if (
                    (tag !== 'SVG' && node.hasAttribute?.('data-lucide')) ||
                    (tag !== 'SVG' && node.querySelector?.(':not(svg)[data-lucide]'))
                ) {
                    scheduleLucideRefresh();
                    return;
                }
            }
        }
    });

    iconObserver.observe(document.body, { childList: true, subtree: true });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootIcons);
} else {
    bootIcons();
}
