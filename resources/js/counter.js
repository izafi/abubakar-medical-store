import apiClient, { formatters, alert } from './api';

export function registerPosCartStore(Alpine) {
    let syncTimer = null;
    let resolveReady = null;
    const readyPromise = new Promise((resolve) => {
        resolveReady = resolve;
    });

    Alpine.store('posCart', {
        items: [],
        hydrated: false,

        whenReady() {
            return this.hydrated ? Promise.resolve(this.items) : readyPromise;
        },

        async init() {
            if (!window.ABM_CONFIG?.isAuthenticated) {
                this.hydrated = true;
                resolveReady?.(this.items);
                return;
            }
            try {
                const res = await apiClient.get('/pos/cart');
                const serverItems = res?.data?.items;
                if (Array.isArray(serverItems)) {
                    this.items = serverItems;
                }
            } catch {
                // Keep empty cart if session is not active
            } finally {
                this.hydrated = true;
                resolveReady?.(this.items);
                window.dispatchEvent(new CustomEvent('abm:pos-cart-hydrated', { detail: { items: this.items } }));
            }
        },

        save(immediate = false) {
            if (!window.ABM_CONFIG?.isAuthenticated) return;
            clearTimeout(syncTimer);
            const snapshot = this.items.map((item) => ({ ...item }));
            const persist = () => {
                apiClient.put('/pos/cart', { items: snapshot }).catch(() => {});
            };
            if (immediate) {
                persist();
            } else {
                syncTimer = setTimeout(persist, 120);
            }
        },

        get totalItems() {
            return this.items.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
        },

        get grandTotal() {
            return this.items.reduce((sum, item) => {
                const line = (Number(item.unitPrice) || 0) * (Number(item.quantity) || 0);
                const disc = Number(item.discount) || 0;
                return sum + Math.max(0, line - disc);
            }, 0);
        },

        addItem(medicine, batch, quantity = 1) {
            if (!medicine || !batch) {
                throw new Error('No sellable FEFO batch available for this medicine.');
            }

            const qty = Math.max(1, parseInt(quantity, 10) || 1);
            const maxAvail = Math.max(0, Number(batch.availableQuantity ?? batch.quantity) || 0);

            if (maxAvail <= 0) {
                throw new Error(`Batch ${batch.batchNumber} has 0 units available.`);
            }

            const existingIdx = this.items.findIndex(
                (i) => i.medicineId === medicine.medicineId && i.batchId === batch.batchId
            );

            if (existingIdx !== -1) {
                const nextQty = this.items[existingIdx].quantity + qty;
                if (nextQty > maxAvail) {
                    throw new Error(
                        `Cannot exceed available batch stock (${maxAvail} units) for ${batch.batchNumber}.`
                    );
                }
                this.items[existingIdx].quantity = nextQty;
                this.items[existingIdx].maxAvailable = maxAvail;
            } else {
                if (qty > maxAvail) {
                    throw new Error(`Only ${maxAvail} units available in batch ${batch.batchNumber}.`);
                }

                this.items.push({
                    medicineDbId: medicine.id,
                    medicineId: medicine.medicineId,
                    medicineName: medicine.name,
                    genericName: medicine.genericName || '',
                    strength: medicine.strength || '',
                    type: medicine.type || 'Tablet',
                    batchDbId: batch.id,
                    batchId: batch.batchId,
                    batchNumber: batch.batchNumber,
                    expiryDate: batch.expiryDate || '',
                    rack: batch.rack || medicine.rack || 'Rack A-1',
                    shelf: batch.shelf || medicine.shelf || 'Shelf 1',
                    unitPrice: Number(batch.sellingPrice ?? medicine.sellingPrice) || 0,
                    purchasePrice: Number(batch.purchasePrice) || 0,
                    quantity: qty,
                    maxAvailable: maxAvail,
                    discount: 0,
                });
            }

            this.save(true);
        },

        clear() {
            clearTimeout(syncTimer);
            this.items = [];
            if (window.ABM_CONFIG?.isAuthenticated) {
                apiClient.delete('/pos/cart').catch(() => {});
            }
        },
    });
}

export function registerMedicineCounterManager(Alpine) {
    Alpine.data(
        'medicineCounterManager',
        (
            initialMedicines = [],
            initialPagination = { total: 0, page: 1, limit: 30, pages: 1, hasNextPage: false, hasPrevPage: false },
            initialCategories = [],
            initialTypes = [],
            currentUser = null,
            initialRecentSales = []
        ) => ({
            medicines: Array.isArray(initialMedicines) ? initialMedicines : [],
            pagination: initialPagination,
            categories: Array.isArray(initialCategories) ? initialCategories : [],
            medicineTypes: Array.isArray(initialTypes) ? initialTypes : [],
            currentUser,
            recentSales: Array.isArray(initialRecentSales) ? initialRecentSales : [],

            searchQuery: '',
            selectedCategory: 'All',
            selectedType: 'All',
            sortBy: 'name',
            sortOrder: 'asc',
            viewMode: 'table',
            isLoading: false,
            debounceTimer: null,
            fetchSeq: 0,

            lowStockThreshold: Number(window.ABM_CONFIG?.lowStockThreshold) || 15,

            // Per-medicine selected FEFO batchId & quantity stepper maps
            selectedBatchMap: {},
            qtyMap: {},

            // Details Modal State
            showDetailsModal: false,
            detailMedicine: null,

            init() {
                this.syncBatchDefaults();
                this.$nextTick(() => window.refreshLucideIcons?.());

                window.addEventListener('abm:batch-saved', async () => {
                    await this.fetchCatalog(this.pagination?.page || 1);
                    if (this.showDetailsModal && this.detailMedicine) {
                        try {
                            const res = await apiClient.get(
                                `/medicines/${this.detailMedicine.medicineId || this.detailMedicine.id}/details`
                            );
                            if (res?.data && this.showDetailsModal) {
                                this.detailMedicine = res.data;
                                this.$nextTick(() => window.refreshLucideIcons?.());
                            }
                        } catch {
                            // Ignore refresh error
                        }
                    }
                });
            },

            syncBatchDefaults() {
                for (const med of this.medicines) {
                    const key = med.medicineId || String(med.id);
                    const batches = Array.isArray(med.availableBatches) ? med.availableBatches : [];
                    if (batches.length > 0) {
                        const current = this.selectedBatchMap[key];
                        const stillValid = batches.some((b) => b.batchId === current);
                        if (!stillValid) {
                            this.selectedBatchMap[key] = batches[0].batchId;
                        }
                    }
                    if (!this.qtyMap[key] || this.qtyMap[key] < 1) {
                        this.qtyMap[key] = 1;
                    }
                }
            },

            get hasActiveFilters() {
                return (
                    this.searchQuery.trim() !== '' ||
                    this.selectedCategory !== 'All' ||
                    this.selectedType !== 'All'
                );
            },

            get showingFrom() {
                const total = Number(this.pagination?.total || 0);
                if (total <= 0) return 0;
                const page = Number(this.pagination?.page || 1);
                const limit = Number(this.pagination?.limit || 30);
                return (page - 1) * limit + 1;
            },

            get showingTo() {
                const total = Number(this.pagination?.total || 0);
                if (total <= 0) return 0;
                const page = Number(this.pagination?.page || 1);
                const limit = Number(this.pagination?.limit || 30);
                return Math.min(total, page * limit);
            },

            toggleSort(field) {
                if (this.sortBy === field) {
                    this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortBy = field;
                    this.sortOrder = 'asc';
                }
                this.fetchCatalog(1);
            },

            changeLimit(newLimit) {
                const parsed = Math.max(5, Math.min(100, parseInt(newLimit, 10) || 30));
                this.pagination = { ...this.pagination, limit: parsed };
                this.fetchCatalog(1);
            },

            onSearchInput() {
                if (this.debounceTimer) {
                    clearTimeout(this.debounceTimer);
                }
                this.debounceTimer = setTimeout(() => {
                    this.fetchCatalog(1);
                }, 180);
            },

            selectCategory(cat) {
                this.selectedCategory = cat;
                this.fetchCatalog(1);
            },

            resetFilters() {
                this.searchQuery = '';
                this.selectedCategory = 'All';
                this.selectedType = 'All';
                this.fetchCatalog(1);
            },

            async fetchCatalog(page = 1) {
                if (this.debounceTimer) {
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = null;
                }
                const seq = ++this.fetchSeq;
                this.isLoading = true;
                try {
                    const params = {
                        page,
                        limit: this.pagination?.limit || 30,
                        sortBy: this.sortBy || 'name',
                        sortOrder: this.sortOrder || 'asc',
                    };
                    if (this.searchQuery.trim() !== '') {
                        params.q = this.searchQuery.trim();
                    }
                    if (this.selectedCategory !== 'All') {
                        params.category = this.selectedCategory;
                    }
                    if (this.selectedType !== 'All') {
                        params.type = this.selectedType;
                    }

                    const res = await apiClient.get('/medicines/counter/catalog', params);
                    if (seq !== this.fetchSeq) return;
                    if (res?.data?.medicines) {
                        this.medicines = res.data.medicines;
                        this.pagination = res.data.pagination || this.pagination;
                        this.syncBatchDefaults();
                        this.$nextTick(() => window.refreshLucideIcons?.());
                    }
                } catch (err) {
                    if (seq === this.fetchSeq) {
                        alert.error('Catalog Lookup Failed', err.message || 'Could not load counter catalog.');
                    }
                } finally {
                    if (seq === this.fetchSeq) {
                        this.isLoading = false;
                    }
                }
            },

            // Batch & Quantity Stepper Helpers
            selectedBatchIdFor(med) {
                const key = med?.medicineId || String(med?.id || '');
                const batches = Array.isArray(med?.availableBatches) ? med.availableBatches : [];
                return this.selectedBatchMap[key] || batches[0]?.batchId || '';
            },

            activeBatchFor(med) {
                const batches = Array.isArray(med?.availableBatches) ? med.availableBatches : [];
                if (batches.length === 0) return null;
                const chosenId = this.selectedBatchIdFor(med);
                return batches.find((b) => b.batchId === chosenId) || batches[0];
            },

            selectBatchFor(med, batchId) {
                const key = med?.medicineId || String(med?.id || '');
                this.selectedBatchMap[key] = batchId;
                const max = this.maxBatchQty(med);
                if (this.qtyFor(med) > max && max > 0) {
                    this.qtyMap[key] = max;
                }
            },

            maxBatchQty(med) {
                const batch = this.activeBatchFor(med);
                return batch ? Math.max(0, Number(batch.availableQuantity) || 0) : 0;
            },

            qtyFor(med) {
                const key = med?.medicineId || String(med?.id || '');
                return Math.max(1, parseInt(this.qtyMap[key], 10) || 1);
            },

            setQtyFor(med, val) {
                const key = med?.medicineId || String(med?.id || '');
                const max = Math.max(1, this.maxBatchQty(med));
                const num = Math.max(1, Math.min(max, parseInt(val, 10) || 1));
                this.qtyMap[key] = num;
            },

            incrementQty(med) {
                const max = this.maxBatchQty(med);
                const cur = this.qtyFor(med);
                if (cur < max) {
                    this.qtyMap[med.medicineId || String(med.id)] = cur + 1;
                }
            },

            decrementQty(med) {
                const cur = this.qtyFor(med);
                if (cur > 1) {
                    this.qtyMap[med.medicineId || String(med.id)] = cur - 1;
                }
            },

            // Display Helpers
            cleanName(med) {
                return med ? formatters.getCleanMedicineName(med) : '';
            },

            formatPrice(val) {
                return formatters.formatCurrency(val);
            },

            formatDateLabel(val) {
                return formatters.formatDate(val);
            },

            activeBatchPrice(med) {
                const b = this.activeBatchFor(med);
                return b ? b.sellingPrice : (med?.sellingPrice || 0);
            },

            activeBatchRack(med) {
                const b = this.activeBatchFor(med);
                return b?.rack || med?.rack || 'Rack A-1';
            },

            activeBatchShelf(med) {
                const b = this.activeBatchFor(med);
                return b?.shelf || med?.shelf || 'Shelf 1';
            },

            hasSellableStock(med) {
                return (Number(med?.availableQuantity) || 0) > 0 && Boolean(this.activeBatchFor(med));
            },

            stockBadgeClass(med) {
                const qty = Number(med?.availableQuantity) || 0;
                const min = Number(med?.minStockAlert) || this.lowStockThreshold;
                if (qty <= 0) return 'bg-rose-50 text-rose-800 border-rose-300';
                if (qty <= min) return 'bg-amber-50 text-amber-900 border-amber-300';
                return 'bg-emerald-50 text-emerald-900 border-emerald-300';
            },

            stockDotClass(med) {
                const qty = Number(med?.availableQuantity) || 0;
                const min = Number(med?.minStockAlert) || this.lowStockThreshold;
                if (qty <= 0) return 'bg-rose-600';
                if (qty <= min) return 'bg-amber-600';
                return 'bg-emerald-600';
            },

            stockBadgeText(med) {
                const qty = Number(med?.availableQuantity) || 0;
                const min = Number(med?.minStockAlert) || this.lowStockThreshold;
                if (qty <= 0) return 'Out of Stock';
                if (qty <= min) return `Low (${qty})`;
                return `${qty} units`;
            },

            // Add to POS Cart
            addToPosCart(med) {
                if (!med) return;
                const batch = this.activeBatchFor(med);
                if (!batch || Number(batch.availableQuantity) <= 0) {
                    alert.error('Out of Stock', `"${med.name}" has no valid non-expired sellable batch.`);
                    return;
                }

                const qty = this.qtyFor(med);
                try {
                    Alpine.store('posCart').addItem(med, batch, qty);
                    alert.toast(
                        `Added ${qty}x ${this.cleanName(med)} (${batch.batchNumber}) to POS Cart`,
                        'success'
                    );
                    this.qtyMap[med.medicineId || String(med.id)] = 1;
                } catch (err) {
                    alert.error('Cannot Add to Cart', err.message || 'Quantity exceeds available batch stock.');
                }
            },

            // Clinical Usage & FEFO Details Modal
            async openDetailsModal(med) {
                if (!med) return;
                this.detailMedicine = med;
                this.showDetailsModal = true;
                this.$nextTick(() => window.refreshLucideIcons?.());

                try {
                    const res = await apiClient.get(`/medicines/${med.medicineId || med.id}/details`);
                    if (res?.data && this.showDetailsModal) {
                        this.detailMedicine = res.data;
                        this.$nextTick(() => window.refreshLucideIcons?.());
                    }
                } catch {
                    // Keep initial catalog data
                }
            },

            closeDetailsModal() {
                this.showDetailsModal = false;
                this.detailMedicine = null;
            },

            openDetails(med) {
                return this.openDetailsModal(med);
            },

            closeDetails() {
                return this.closeDetailsModal();
            },

            quickAddToCart(med) {
                if (!med) return;
                const batch = this.activeBatchFor(med);
                if (!batch || Number(batch.availableQuantity) <= 0) {
                    alert.error('Out of Stock', `"${med.name}" has no valid non-expired sellable batch.`);
                    return;
                }
                try {
                    Alpine.store('posCart').addItem(med, batch, 1);
                    alert.toast(`Added 1x ${this.cleanName(med)} (${batch.batchNumber}) to POS Bill`, 'success');
                } catch (err) {
                    alert.error('Cannot Add to Bill', err.message || 'Quantity exceeds available batch stock.');
                }
            },

            async deleteMedicine(med) {
                if (!med) return;
                const confirmed = await alert.confirm({
                    title: 'Delete Medicine?',
                    text: `Are you sure you want to delete "${med.name}" from the pharmacy catalog?`,
                    confirmButtonText: 'Yes, Delete',
                    cancelButtonText: 'Cancel',
                    isDanger: true,
                });
                if (!confirmed) return;

                try {
                    await apiClient.delete(`/medicines/${med.id || med.medicineId}`);
                    alert.toast(`Deleted "${med.name}"`, 'success');
                    await this.fetchCatalog(this.pagination?.page || 1);
                } catch (err) {
                    alert.error('Delete Failed', err.message || 'Unable to delete medicine.');
                }
            },

            openInvoice(sale) {
                if (!sale) return;
                const store = Alpine.store('invoiceModal');
                if (store && typeof store.open === 'function') {
                    store.open(sale);
                }
            },

            summarizeDispensedItems(sale) {
                const items = Array.isArray(sale?.items) ? sale.items : [];
                if (items.length === 0) return '—';
                const first = items[0];
                const label = [first.medicineName || first.name, first.strength].filter(Boolean).join(' ').trim();
                return items.length > 1 ? `${label} (+${items.length - 1} more)` : label;
            },

            stockPillClass(med) {
                const qty = Number(med?.availableQuantity) || 0;
                const min = Number(med?.minStockAlert) || this.lowStockThreshold;
                if (qty <= 0) return 'bg-rose-50 text-rose-700 border-rose-200';
                if (qty <= min) return 'bg-amber-50 text-amber-800 border-amber-200';
                return 'bg-emerald-50 text-[#1C9A58] border-emerald-200';
            },

            shortRack(val) {
                if (!val) return '—';
                return String(val).replace(/^Rack\s*/i, '').trim() || '—';
            },

            shortShelf(val) {
                if (!val) return '—';
                return String(val).replace(/^Shelf\s*/i, '').trim() || '—';
            },

            formatAmountOnly(val) {
                return Number(val || 0).toLocaleString('en-PK', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
            },

            formatDate(val) {
                return formatters.formatDate(val);
            },

            formatDateTime(val) {
                return formatters.formatDateTime(val);
            },

            detailBatches(med) {
                if (!med) return [];
                if (Array.isArray(med.availableBatches)) return med.availableBatches;
                if (Array.isArray(med.batches)) return med.batches;
                return [];
            },

            detailStockQty(med) {
                if (!med) return 0;
                return Number(med.availableQuantity ?? med.availableStock ?? 0);
            },

            detailLocation(med) {
                if (!med) return '—';
                const r = this.shortRack(med.rack);
                const s = this.shortShelf(med.shelf);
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
                const nearDays = Number(window.ABM_CONFIG?.nearExpiryDays) || 60;
                if (days <= nearDays) return `Expires in ${days}d`;
                return `Valid (${days}d)`;
            },

            batchValidityClass(b) {
                const days = this.batchDaysLeft(b);
                if (days < 0) return 'bg-rose-100 text-rose-800 border-rose-300';
                const nearDays = Number(window.ABM_CONFIG?.nearExpiryDays) || 60;
                if (days <= nearDays) return 'bg-amber-100 text-amber-800 border-amber-300';
                return 'bg-emerald-100 text-emerald-800 border-emerald-300';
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
        })
    );
}
