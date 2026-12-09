import apiClient, { formatters, alert, BATCH_STOCK_STATUS } from './api';

const defaultFormState = (defaultCategory = 'General', lowStockThreshold = 15) => {
    const today = new Date();
    const todayIso = today.toISOString().slice(0, 10);
    const twoYearsLater = new Date(today.getFullYear() + 2, today.getMonth(), today.getDate())
        .toISOString()
        .slice(0, 10);

    return {
        name: '',
        genericName: '',
        formula: '',
        brand: '',
        manufacturer: '',
        strength: '',
        type: 'Tablet',
        category: defaultCategory || 'General',
        customCategory: '',
        minStockAlert: lowStockThreshold,
        usage: '',
        batchNumber: '',
        quantity: '',
        purchasePrice: '',
        sellingPrice: '',
        manufacturingDate: todayIso,
        expiryDate: twoYearsLater,
        rack: 'Rack A-1',
        shelf: 'Shelf 1',
    };
};

export function registerMedicinesManager(Alpine) {
    Alpine.data('medicinesManager', (initialMedicines = [], initialCategories = [], initialTypes = [], currentUser = null) => ({
        medicines: Array.isArray(initialMedicines) ? initialMedicines : [],
        categories: Array.isArray(initialCategories) && initialCategories.length > 0
            ? initialCategories
            : ['General', 'Analgesics', 'Antibiotics', 'Other'],
        medicineTypes: Array.isArray(initialTypes) && initialTypes.length > 0
            ? initialTypes
            : ['Tablet', 'Capsule', 'Syrup', 'Liquid', 'Injection', 'Cream', 'Drops', 'Inhaler', 'Ointment', 'Gel', 'Other'],
        currentUser,

        // Toolbar & Table State
        searchQuery: '',
        selectedCategory: 'All',
        selectedType: 'All',
        stockFilter: 'all', // 'all' | 'out_of_stock' | 'expiring_or_expired'
        viewMode: 'table',
        sortBy: 'name',
        sortOrder: 'asc',
        rowsPerPage: 30,
        currentPage: 1,

        lowStockThreshold: Number(window.ABM_CONFIG?.lowStockThreshold) || 15,
        nearExpiryDays: Number(window.ABM_CONFIG?.nearExpiryDays) || 60,

        // Add / Edit Form Modal State
        showFormModal: false,
        isEditing: false,
        editingMedicineId: null,
        isCustomCategory: false,
        isSubmitting: false,
        formData: defaultFormState('General', Number(window.ABM_CONFIG?.lowStockThreshold) || 15),
        formErrors: {},

        // Details Modal State
        showDetailsModal: false,
        selectedMedicine: null,

        init() {
            this.$nextTick(() => window.refreshLucideIcons?.());

            window.addEventListener('abm:batch-saved', async () => {
                await this.refreshCatalog();
                if (this.showDetailsModal && this.selectedMedicine) {
                    try {
                        const res = await apiClient.get(
                            `/medicines/${this.selectedMedicine.id || this.selectedMedicine.medicineId}`
                        );
                        if (res?.data && this.showDetailsModal) {
                            this.selectedMedicine = res.data;
                            this.$nextTick(() => window.refreshLucideIcons?.());
                        }
                    } catch {
                        // Ignore refresh error
                    }
                }
            });
        },

        get hasActiveFilters() {
            return (
                this.searchQuery.trim() !== '' ||
                this.selectedCategory !== 'All' ||
                this.selectedType !== 'All' ||
                this.stockFilter !== 'all'
            );
        },

        isMedicineOutOfStock(m) {
            return this.detailStockQty(m) <= 0;
        },

        isMedicineExpiringOrExpired(m) {
            const batches = this.detailBatches(m);
            if (batches.length === 0) return false;
            return batches.some((b) => {
                if (b.status === BATCH_STOCK_STATUS.EXPIRED || b.status === BATCH_STOCK_STATUS.NEAR_EXPIRY) {
                    return true;
                }
                const days = this.batchDaysLeft(b);
                if (days < 0) return true;
                const qty = Number(b.availableQuantity ?? b.quantity ?? 0);
                return qty > 0 && days <= this.nearExpiryDays;
            });
        },

        get outOfStockCount() {
            return this.medicines.filter((m) => this.isMedicineOutOfStock(m)).length;
        },

        get expiredCount() {
            return this.medicines.filter((m) => this.isMedicineExpiringOrExpired(m)).length;
        },

        toggleStockFilter(filterKey) {
            if (filterKey === 'all') {
                this.stockFilter = 'all';
            } else {
                this.stockFilter = this.stockFilter === filterKey ? 'all' : filterKey;
            }
            this.currentPage = 1;
        },

        get filteredMedicines() {
            const q = this.searchQuery.trim().toLowerCase();
            const cat = this.selectedCategory;
            const type = this.selectedType;
            const st = this.stockFilter;

            const list = this.medicines.filter((med) => {
                if (st === 'out_of_stock' && !this.isMedicineOutOfStock(med)) {
                    return false;
                }
                if (st === 'expiring_or_expired' && !this.isMedicineExpiringOrExpired(med)) {
                    return false;
                }
                if (cat !== 'All' && (med.category || '').toLowerCase() !== cat.toLowerCase()) {
                    return false;
                }
                if (type !== 'All' && (med.type || '') !== type) {
                    return false;
                }
                if (q !== '') {
                    const batchMatch = Array.isArray(med.batches)
                        ? med.batches.some((b) =>
                            String(b.batchNumber || b.batch_number || '').toLowerCase().includes(q)
                        )
                        : false;

                    const haystacks = [
                        med.medicineId,
                        med.name,
                        med.genericName,
                        med.brand,
                        med.formula,
                        med.strength,
                        med.category,
                        med.type,
                        med.manufacturer,
                        med.rack,
                        med.shelf,
                    ];

                    const textMatch = haystacks.some((val) =>
                        String(val || '').toLowerCase().includes(q)
                    );

                    if (!textMatch && !batchMatch) {
                        return false;
                    }
                }
                return true;
            });

            const dir = this.sortOrder === 'desc' ? -1 : 1;
            const col = this.sortBy;

            return [...list].sort((a, b) => {
                if (col === 'sellingPrice' || col === 'availableStock') {
                    const numA = Number(a[col]) || 0;
                    const numB = Number(b[col]) || 0;
                    return (numA - numB) * dir;
                }
                const strA = String(a[col] || '').toLowerCase();
                const strB = String(b[col] || '').toLowerCase();
                return strA.localeCompare(strB, undefined, { numeric: true }) * dir;
            });
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredMedicines.length / this.rowsPerPage));
        },

        get paginatedMedicines() {
            const safePage = Math.min(this.currentPage, this.totalPages);
            const start = (safePage - 1) * this.rowsPerPage;
            return this.filteredMedicines.slice(start, start + this.rowsPerPage);
        },

        get paginationStart() {
            if (this.filteredMedicines.length === 0) return 0;
            const safePage = Math.min(this.currentPage, this.totalPages);
            return (safePage - 1) * this.rowsPerPage + 1;
        },

        get paginationEnd() {
            const safePage = Math.min(this.currentPage, this.totalPages);
            return Math.min(safePage * this.rowsPerPage, this.filteredMedicines.length);
        },

        clearFilters() {
            this.searchQuery = '';
            this.selectedCategory = 'All';
            this.selectedType = 'All';
            this.stockFilter = 'all';
            this.currentPage = 1;
        },

        toggleSort(column) {
            if (this.sortBy === column) {
                this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortOrder = 'asc';
            }
        },

        cleanName(med) {
            if (!med) return '';
            return formatters.getCleanMedicineName(med);
        },

        formatPrice(val) {
            return formatters.formatCurrency(val);
        },

        formatAmountOnly(val) {
            return Number(val || 0).toLocaleString('en-PK', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },

        shortRack(val) {
            if (!val) return '—';
            return String(val).replace(/^Rack\s*/i, '').trim() || '—';
        },

        shortShelf(val) {
            if (!val) return '—';
            return String(val).replace(/^Shelf\s*/i, '').trim() || '—';
        },

        stockBadgeClass(med) {
            const qty = this.detailStockQty(med);
            const min = Number(med?.minStockAlert) || this.lowStockThreshold;
            if (qty <= 0) return 'bg-rose-50 text-rose-800 border-rose-300';
            if (qty <= min) return 'bg-amber-50 text-amber-900 border-amber-300';
            return 'bg-emerald-50 text-emerald-900 border-emerald-300';
        },

        stockDotClass(med) {
            const qty = this.detailStockQty(med);
            const min = Number(med?.minStockAlert) || this.lowStockThreshold;
            if (qty <= 0) return 'bg-rose-600';
            if (qty <= min) return 'bg-amber-600';
            return 'bg-emerald-600';
        },

        formatBatchDate(val) {
            return formatters.formatDate(val);
        },

        formatDate(val) {
            return formatters.formatDate(val);
        },

        detailBatches(med) {
            if (!med) return [];
            if (Array.isArray(med.batches)) return med.batches;
            if (Array.isArray(med.availableBatches)) return med.availableBatches;
            return [];
        },

        detailStockQty(med) {
            if (!med) return 0;
            return Number(med.availableStock ?? med.availableQuantity ?? 0);
        },

        detailLocation(med) {
            if (!med) return '—';
            const r = String(med.rack || '').replace(/^Rack\s*/i, '').trim() || '—';
            const s = String(med.shelf || '').replace(/^Shelf\s*/i, '').trim() || '—';
            return `${r}, ${s}`;
        },

        batchDaysLeft(b) {
            if (!b) return 0;
            if (b.daysUntilExpiry !== undefined && b.daysUntilExpiry !== null) {
                return Number(b.daysUntilExpiry);
            }
            if (!b.expiryDate) return 0;
            const exp = new Date(b.expiryDate);
            const now = new Date();
            now.setHours(0, 0, 0, 0);
            return Math.ceil((exp.getTime() - now.getTime()) / (1000 * 60 * 60 * 24));
        },

        batchValidityLabel(b) {
            const days = this.batchDaysLeft(b);
            if (days < 0) return 'Expired';
            if (days <= this.nearExpiryDays) return `Expires in ${days}d`;
            return `Valid (${days}d)`;
        },

        batchValidityClass(b) {
            const days = this.batchDaysLeft(b);
            if (days < 0) return 'bg-rose-100 text-rose-800 border-rose-300';
            if (days <= this.nearExpiryDays) return 'bg-amber-100 text-amber-800 border-amber-300';
            return 'bg-emerald-100 text-emerald-800 border-emerald-300';
        },

        batchStatusLabel(batch) {
            return formatters.getBatchStockStatus(batch, this.lowStockThreshold, this.nearExpiryDays);
        },

        batchStatusBadgeClass(batch) {
            const status = this.batchStatusLabel(batch);
            if (status === BATCH_STOCK_STATUS.EXPIRED || status === BATCH_STOCK_STATUS.OUT_OF_STOCK) {
                return 'bg-rose-50 text-rose-700 border-rose-200';
            }
            if (status === BATCH_STOCK_STATUS.NEAR_EXPIRY || status === BATCH_STOCK_STATUS.LOW_STOCK) {
                return 'bg-amber-50 text-amber-800 border-amber-200';
            }
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        },

        handleCategorySelect(value) {
            if (value === '__CUSTOM__') {
                this.isCustomCategory = true;
                this.formData.customCategory = '';
            } else {
                this.isCustomCategory = false;
                this.formData.category = value;
            }
        },

        openAddModal() {
            this.isEditing = false;
            this.editingMedicineId = null;
            this.isCustomCategory = false;
            this.formErrors = {};
            const defaultCat = this.categories.includes('General')
                ? 'General'
                : (this.categories[0] || 'General');
            this.formData = defaultFormState(defaultCat, this.lowStockThreshold);
            this.showFormModal = true;
            this.$nextTick(() => window.refreshLucideIcons?.());
        },

        openEditModal(med) {
            if (!med) return;
            this.isEditing = true;
            this.editingMedicineId = med.id || med.medicineId;
            this.formErrors = {};

            const medCat = med.category || 'General';
            const existsInList = this.categories.some(
                (c) => c.toLowerCase() === medCat.toLowerCase()
            );

            this.isCustomCategory = !existsInList;
            this.formData = {
                ...defaultFormState(existsInList ? medCat : 'General', this.lowStockThreshold),
                name: med.name || '',
                genericName: med.genericName || '',
                formula: med.formula || '',
                brand: med.brand || '',
                manufacturer: med.manufacturer || '',
                strength: med.strength || '',
                type: med.type || 'Tablet',
                category: existsInList ? medCat : '__CUSTOM__',
                customCategory: existsInList ? '' : medCat,
                minStockAlert: Number(med.minStockAlert) || this.lowStockThreshold,
                usage: med.usage || '',
                purchasePrice: med.purchasePrice ?? 0,
                sellingPrice: med.sellingPrice ?? 0,
                rack: med.rack || 'Rack A-1',
                shelf: med.shelf || 'Shelf 1',
            };

            this.showFormModal = true;
            this.$nextTick(() => window.refreshLucideIcons?.());
        },

        closeFormModal() {
            this.showFormModal = false;
            this.formErrors = {};
        },

        validateForm() {
            const errs = {};

            if (!this.formData.name || this.formData.name.trim() === '') {
                errs.name = 'Medicine / brand name is required.';
            }
            if (!this.formData.genericName || this.formData.genericName.trim() === '') {
                errs.genericName = 'Generic name is required.';
            }
            if (!this.formData.strength || this.formData.strength.trim() === '') {
                errs.strength = 'Potency / strength (e.g., 500mg) is required.';
            }

            const resolvedCategory = this.isCustomCategory
                ? (this.formData.customCategory || '').trim()
                : (this.formData.category || '').trim();

            if (!resolvedCategory || resolvedCategory === '__CUSTOM__') {
                errs.category = 'Please enter or select a therapeutic category.';
            }

            if (this.formData.minStockAlert !== '' && (isNaN(Number(this.formData.minStockAlert)) || Number(this.formData.minStockAlert) < 1)) {
                errs.minStockAlert = 'Min stock alert must be at least 1 unit.';
            }

            const purchaseNum = Number(this.formData.purchasePrice);
            const sellingNum = Number(this.formData.sellingPrice);

            if (this.formData.purchasePrice === '' || isNaN(purchaseNum) || purchaseNum < 0) {
                errs.purchasePrice = 'Enter a valid cost price (0 or more).';
            }
            if (this.formData.sellingPrice === '' || isNaN(sellingNum) || sellingNum < 0) {
                errs.sellingPrice = 'Enter a valid selling price (0 or more).';
            }

            if (!this.isEditing) {
                if (!String(this.formData.rack || '').trim()) {
                    errs.rack = 'Storage rack is required.';
                }
                if (!String(this.formData.shelf || '').trim()) {
                    errs.shelf = 'Storage shelf / bin is required.';
                }
                if (this.formData.quantity !== '' && (isNaN(Number(this.formData.quantity)) || Number(this.formData.quantity) < 0)) {
                    errs.quantity = 'Initial quantity must be 0 or more.';
                }
                if (String(this.formData.batchNumber || '').trim() !== '') {
                    if (!this.formData.expiryDate) {
                        errs.expiryDate = 'Expiry date is required when registering an initial batch.';
                    } else if (this.formData.manufacturingDate && this.formData.manufacturingDate > this.formData.expiryDate) {
                        errs.expiryDate = 'Expiry date must be after manufacturing date.';
                    }
                }
            }

            this.formErrors = errs;
            return Object.keys(errs).length === 0;
        },

        async refreshCatalog() {
            try {
                const [medsRes, catsRes] = await Promise.all([
                    apiClient.get('/medicines'),
                    apiClient.get('/medicines/categories'),
                ]);

                if (Array.isArray(medsRes?.data)) {
                    this.medicines = medsRes.data;
                }
                if (Array.isArray(catsRes?.data)) {
                    this.categories = catsRes.data;
                }

                if (this.selectedMedicine) {
                    const updated = this.medicines.find(
                        (m) => m.id === this.selectedMedicine.id || m.medicineId === this.selectedMedicine.medicineId
                    );
                    if (updated) {
                        this.selectedMedicine = updated;
                    }
                }

                this.$nextTick(() => window.refreshLucideIcons?.());
            } catch {
                // Non-blocking refresh fallback
            }
        },

        async submitForm() {
            if (!this.validateForm()) {
                alert.validationError(
                    this.formErrors,
                    this.isEditing ? 'Cannot Update Medicine' : 'Cannot Save Medicine'
                );
                return;
            }

            this.isSubmitting = true;
            const resolvedCategory = this.isCustomCategory
                ? this.formData.customCategory.trim()
                : this.formData.category.trim();

            const payload = {
                name: this.formData.name.trim(),
                genericName: this.formData.genericName.trim(),
                formula: (this.formData.formula || '').trim() || this.formData.genericName.trim(),
                brand: (this.formData.brand || '').trim(),
                manufacturer: (this.formData.manufacturer || '').trim(),
                strength: this.formData.strength.trim(),
                type: this.formData.type,
                category: resolvedCategory,
                minStockAlert: Math.max(1, Number(this.formData.minStockAlert) || this.lowStockThreshold),
                usage: (this.formData.usage || '').trim(),
                purchasePrice: Math.max(0, Number(this.formData.purchasePrice) || 0),
                sellingPrice: Math.max(0, Number(this.formData.sellingPrice) || 0),
                rack: (this.formData.rack || '').trim() || 'Rack A-1',
                shelf: (this.formData.shelf || '').trim() || 'Shelf 1',
            };

            if (!this.isEditing && String(this.formData.batchNumber || '').trim() !== '') {
                payload.batchNumber = this.formData.batchNumber.trim();
                payload.quantity = Math.max(0, Number(this.formData.quantity) || 0);
                payload.manufacturingDate = this.formData.manufacturingDate || null;
                payload.expiryDate = this.formData.expiryDate || null;
            }

            try {
                if (this.isEditing && this.editingMedicineId) {
                    const res = await apiClient.put(`/medicines/${this.editingMedicineId}`, payload);
                    alert.toast(res?.message || 'Medicine updated successfully!', 'success');
                } else {
                    const res = await apiClient.post('/medicines', payload);
                    alert.toast(res?.message || 'Medicine added to catalog!', 'success');
                }

                this.closeFormModal();
                await this.refreshCatalog();
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
            } catch (err) {
                alert.error('Unable to Save Medicine', err.message || 'Please check your input fields and try again.');
            } finally {
                this.isSubmitting = false;
            }
        },

        async openDetailsModal(med) {
            if (!med) return;
            this.selectedMedicine = med;
            this.showDetailsModal = true;
            this.$nextTick(() => window.refreshLucideIcons?.());

            // Refresh single medicine record in background for latest batch breakdown
            try {
                const res = await apiClient.get(`/medicines/${med.id || med.medicineId}`);
                if (res?.data && this.showDetailsModal) {
                    this.selectedMedicine = res.data;
                    this.$nextTick(() => window.refreshLucideIcons?.());
                }
            } catch {
                // Keep initial row data
            }
        },

        closeDetailsModal() {
            this.showDetailsModal = false;
            this.selectedMedicine = null;
        },

        switchToEditFromDetails() {
            const target = this.selectedMedicine;
            this.closeDetailsModal();
            if (target) {
                this.openEditModal(target);
            }
        },

        async copyToClipboard(text, label = 'Value') {
            if (!text) return;
            try {
                await navigator.clipboard.writeText(String(text));
                alert.toast(`${label} copied to clipboard`, 'success');
            } catch {
                alert.toast(`Copied: ${text}`, 'info');
            }
        },

        async confirmDelete(med) {
            if (!med) return;
            const confirmed = await alert.confirm({
                title: `Delete "${this.cleanName(med)}"?`,
                text: `This will remove ${med.medicineId} and its linked stock batches (or safely archive it if referenced on historical sales invoices).`,
                confirmButtonText: 'Yes, Delete Medicine',
                cancelButtonText: 'Cancel',
                isDanger: true,
            });

            if (!confirmed) return;

            try {
                const res = await apiClient.delete(`/medicines/${med.id || med.medicineId}`);
                alert.toast(res?.message || 'Medicine removed successfully.', 'success');
                if (this.selectedMedicine && (this.selectedMedicine.id === med.id || this.selectedMedicine.medicineId === med.medicineId)) {
                    this.closeDetailsModal();
                }
                await this.refreshCatalog();
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
            } catch (err) {
                alert.error('Delete Failed', err.message || 'Only Administrators can delete medicines.');
            }
        },
    }));
}
