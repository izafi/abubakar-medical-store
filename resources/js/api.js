import Swal from 'sweetalert2';

/**
 * Global Pharmacy Constants (client-side mirror of App\Constants\PharmacyConstants)
 */
export const APP_INFO = {
    NAME: 'Abu Bakar Medical Store',
    TAGLINE: 'PHARMACY INVENTORY SYSTEM',
    SHORT_NAME: 'ABM Pharmacy',
    VERSION: '2.0.0',
    DEFAULT_CURRENCY: 'Rs.',
    CURRENCY_CODE: 'PKR',
};

export const BATCH_STOCK_STATUS = {
    IN_STOCK: 'In Stock',
    LOW_STOCK: 'Low Stock',
    OUT_OF_STOCK: 'Out of Stock',
    NEAR_EXPIRY: 'Near Expiry',
    EXPIRED: 'Expired',
};

/* =========================================================================
   1. CSRF-AWARE API CLIENT (/api/v1/...)
   ========================================================================= */
const API_BASE_URL = '/api/v1';

export function getCsrfToken() {
    if (typeof document === 'undefined') return '';
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function request(endpoint, options = {}) {
    const cleanEndpoint = endpoint.startsWith('http')
        ? endpoint
        : `${API_BASE_URL}${endpoint.startsWith('/') ? endpoint : `/${endpoint}`}`;

    const csrfToken = getCsrfToken();
    const headers = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...(options.headers || {}),
    };

    const config = {
        ...options,
        headers,
        credentials: 'same-origin',
    };

    const res = await fetch(cleanEndpoint, config);
    let data = null;

    const contentType = res.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
        data = await res.json();
    } else {
        const text = await res.text();
        data = { message: text };
    }

    if (!res.ok) {
        const errorMsg =
            data?.message ||
            (Array.isArray(data?.errors)
                ? data.errors.map((e) => (typeof e === 'object' ? e.message : e)).join(', ')
                : null) ||
            `Request failed with status ${res.status}`;
        const err = new Error(errorMsg);
        err.status = res.status;
        err.data = data;
        throw err;
    }

    return data;
}

export const apiClient = {
    get: (endpoint, params = null) => {
        let url = endpoint;
        if (params && typeof params === 'object') {
            const query = new URLSearchParams();
            Object.entries(params).forEach(([key, val]) => {
                if (val !== undefined && val !== null && val !== '') {
                    query.append(key, val);
                }
            });
            const qs = query.toString();
            if (qs) {
                url += (url.includes('?') ? '&' : '?') + qs;
            }
        }
        return request(url, { method: 'GET' });
    },
    post: (endpoint, body = {}) =>
        request(endpoint, { method: 'POST', body: JSON.stringify(body) }),
    put: (endpoint, body = {}) =>
        request(endpoint, { method: 'PUT', body: JSON.stringify(body) }),
    patch: (endpoint, body = {}) =>
        request(endpoint, { method: 'PATCH', body: JSON.stringify(body) }),
    delete: (endpoint) => request(endpoint, { method: 'DELETE' }),
};

/* =========================================================================
   2. CURRENCY, DATE & STOCK FORMATTERS (Mirrors admin/src/utils/formatters.js)
   ========================================================================= */
export const formatCurrency = (amount, currency = window.ABM_CONFIG?.currencySymbol || APP_INFO.DEFAULT_CURRENCY) => {
    const num = Number(amount) || 0;
    return `${currency} ${num.toLocaleString('en-PK', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
};

export const formatDate = (dateInput) => {
    if (!dateInput) return 'N/A';
    const date = new Date(dateInput);
    if (isNaN(date.getTime())) return 'Invalid date';

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    }).format(date);
};

export const formatDateTime = (dateInput) => {
    if (!dateInput) return 'N/A';
    const date = new Date(dateInput);
    if (isNaN(date.getTime())) return 'Invalid date';

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

export const getDaysUntilExpiry = (expiryDate) => {
    if (!expiryDate) return 0;
    const target = new Date(expiryDate);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    target.setHours(0, 0, 0, 0);

    const diffTime = target.getTime() - today.getTime();
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
};

export const generateInvoiceNumber = () => {
    const dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    const randomSuffix = Math.floor(1000 + Math.random() * 9000);
    return `INV-${dateStr}-${randomSuffix}`;
};

export const getBatchStockStatus = (batch, minStockAlert = 15, nearExpiryDays = 60) => {
    if (!batch) return BATCH_STOCK_STATUS.OUT_OF_STOCK;

    const days = getDaysUntilExpiry(batch.expiryDate || batch.expiry_date);
    const qty = Number(batch.quantity) || 0;

    if (days < 0) return BATCH_STOCK_STATUS.EXPIRED;
    if (qty <= 0) return BATCH_STOCK_STATUS.OUT_OF_STOCK;
    if (days <= nearExpiryDays) return BATCH_STOCK_STATUS.NEAR_EXPIRY;
    if (qty <= minStockAlert) return BATCH_STOCK_STATUS.LOW_STOCK;
    return BATCH_STOCK_STATUS.IN_STOCK;
};

export const canSellBatch = (batch) => {
    if (!batch) return false;
    const days = getDaysUntilExpiry(batch.expiryDate || batch.expiry_date);
    const qty = Number(batch.quantity) || 0;
    return days >= 0 && qty > 0;
};

export const getCleanMedicineName = (med) => {
    if (!med) return '';
    let clean = med.name || '';
    const strength = (med.strength || '').trim();
    const type = (med.type || '').trim();

    if (strength) {
        const escapedStrength = strength.replace(/[-/\\^$*+?.()|[\]{}]/g, '\\$&');
        clean = clean.replace(new RegExp(`\\b${escapedStrength}\\b`, 'gi'), '');
        clean = clean.replace(new RegExp(escapedStrength, 'gi'), '');
    }

    if (type) {
        const escapedType = type.replace(/[-/\\^$*+?.()|[\]{}]/g, '\\$&');
        clean = clean.replace(new RegExp(`\\b${escapedType}\\b`, 'gi'), '');
        clean = clean.replace(new RegExp(escapedType, 'gi'), '');
    }

    clean = clean.replace(/\s+/g, ' ').replace(/[-,/]+$/, '').trim();
    return clean || med.name || '';
};

export const formatters = {
    formatCurrency,
    formatDate,
    formatDateTime,
    getDaysUntilExpiry,
    generateInvoiceNumber,
    getBatchStockStatus,
    canSellBatch,
    getCleanMedicineName,
};

/* =========================================================================
   3. SWEETALERT2 HELPERS (Mirrors admin/src/utils/sweetAlert.js)
   ========================================================================= */
export const ABMSwal = Swal.mixin({
    customClass: {
        popup: 'rounded-2xl border border-slate-200 shadow-2xl p-6 font-sans',
        title: 'text-lg font-extrabold text-black tracking-tight',
        htmlContainer: 'text-xs sm:text-sm text-slate-600 font-medium leading-relaxed',
        confirmButton:
            'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors cursor-pointer shadow-md mx-1 border-0 focus:outline-none focus:ring-2 focus:ring-[#1C9A58]',
        cancelButton:
            'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer shadow-xs mx-1 border-0 focus:outline-none focus:ring-2 focus:ring-slate-300',
        denyButton:
            'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-rose-600 hover:bg-rose-700 transition-colors cursor-pointer shadow-md mx-1 border-0 focus:outline-none focus:ring-2 focus:ring-rose-500',
        actions: 'mt-5 gap-2',
    },
    buttonsStyling: false,
});

export const alert = {
    success: (title = 'Success!', text = '') =>
        ABMSwal.fire({
            icon: 'success',
            iconColor: '#1C9A58',
            title,
            text,
            timer: 3000,
            timerProgressBar: true,
            confirmButtonText: 'Done',
        }),

    error: (title = 'Action Failed', text = '') =>
        ABMSwal.fire({
            icon: 'error',
            iconColor: '#E11D48',
            title,
            text,
            confirmButtonText: 'Understood',
        }),

    warning: (title = 'Warning', text = '') =>
        ABMSwal.fire({
            icon: 'warning',
            iconColor: '#D97706',
            title,
            text,
            confirmButtonText: 'Continue',
        }),

    info: (title = 'Information', text = '') =>
        ABMSwal.fire({
            icon: 'info',
            iconColor: '#2563EB',
            title,
            text,
            confirmButtonText: 'Close',
        }),

    confirm: async ({
        title = 'Are you sure?',
        text = 'This action cannot be undone.',
        confirmButtonText = 'Yes, Proceed',
        cancelButtonText = 'Cancel',
        isDanger = false,
    } = {}) => {
        const result = await ABMSwal.fire({
            title,
            text,
            icon: isDanger ? 'warning' : 'question',
            iconColor: isDanger ? '#E11D48' : '#1C9A58',
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText,
            customClass: {
                confirmButton: isDanger
                    ? 'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-rose-600 hover:bg-rose-700 transition-colors cursor-pointer shadow-md mx-1 border-0'
                    : 'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors cursor-pointer shadow-md mx-1 border-0',
                cancelButton:
                    'px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer shadow-xs mx-1 border-0',
            },
        });
        return result.isConfirmed;
    },

    toast: (title, icon = 'success') => {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toastEl) => {
                toastEl.addEventListener('mouseenter', Swal.stopTimer);
                toastEl.addEventListener('mouseleave', Swal.resumeTimer);
            },
            customClass: {
                popup: 'rounded-xl shadow-lg border border-slate-100 p-3 font-sans text-xs font-bold',
            },
        });

        return Toast.fire({
            icon,
            title,
            iconColor: icon === 'success' ? '#1C9A58' : icon === 'error' ? '#E11D48' : '#2563EB',
        });
    },

    validationError: (errors, title = 'Form Validation Error') => {
        const list = Array.isArray(errors)
            ? errors.filter(Boolean)
            : typeof errors === 'string'
                ? [errors]
                : Object.values(errors || {}).filter(Boolean);

        const safeEscape = (str) =>
            String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

        const itemsHtml =
            list.length > 0
                ? `<ul style="margin:4px 0 0 0;padding-left:16px;text-align:left;list-style:disc;font-size:12px;line-height:1.45;color:#881337;font-weight:600;">${list
                      .slice(0, 5)
                      .map((msg) => `<li>${safeEscape(msg)}</li>`)
                      .join('')}${
                      list.length > 5
                          ? `<li style="list-style:none;margin-top:2px;color:#be123c;">+${list.length - 5} more field(s) need attention.</li>`
                          : ''
                  }</ul>`
                : '<p style="margin:4px 0 0 0;font-size:12px;color:#881337;font-weight:600;">Please fill in all required fields before submitting.</p>';

        const ValidationToast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            showCloseButton: true,
            timer: 5000,
            timerProgressBar: true,
            didOpen: (toastEl) => {
                toastEl.addEventListener('mouseenter', Swal.stopTimer);
                toastEl.addEventListener('mouseleave', Swal.resumeTimer);
            },
            customClass: {
                popup: 'rounded-xl shadow-xl border border-rose-200 bg-rose-50/95 p-3.5 font-sans max-w-sm',
                title: 'text-xs font-extrabold text-rose-900 text-left',
            },
        });

        return ValidationToast.fire({
            icon: 'error',
            iconColor: '#E11D48',
            title,
            html: itemsHtml,
        });
    },
};

export default apiClient;
