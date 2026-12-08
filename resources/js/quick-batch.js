import apiClient, { alert, formatters } from './api';

export function registerQuickBatchModalStore(Alpine) {
    const defaultForm = () => ({
        batchId: '',
        medicineId: '',
        batchNumber: '',
        quantity: '50',
        supplier: 'Official Pharma Agency',
        purchasePrice: '25.00',
        sellingPrice: '35.00',
        manufacturingDate: new Date().toISOString().slice(0, 10),
        expiryDate: `${new Date().getFullYear() + 2}-12-31`,
        rack: 'Rack A-1',
        shelf: 'Shelf 1',
        reason: 'New stock shipment delivery',
    });

    Alpine.store('quickBatchModal', {
        open: false,
        isEditing: false,
        editingId: null,
        saving: false,
        medicine: null,
        errors: {},
        form: defaultForm(),

        get subtitle() {
            if (!this.medicine) {
                return 'Define batch-specific stock, storage rack, shelf, and expiry date.';
            }
            const name = formatters.getCleanMedicineName(this.medicine);
            const strength = this.medicine.strength ? ` ${this.medicine.strength}` : '';
            const code = this.medicine.medicineId ? ` (${this.medicine.medicineId})` : '';
            return `Medicine: ${name}${strength}${code}`;
        },

        openAdd(medicine) {
            if (!medicine) return;
            this.medicine = medicine;
            this.isEditing = false;
            this.editingId = null;
            this.errors = {};
            this.saving = false;

            const year = new Date().getFullYear();
            const randomSuffix = Math.floor(100 + Math.random() * 900);
            const pPrice = Number(medicine.purchasePrice) > 0 ? Number(medicine.purchasePrice).toFixed(2) : '25.00';
            const sPrice = Number(medicine.sellingPrice) > 0 ? Number(medicine.sellingPrice).toFixed(2) : '35.00';

            this.form = {
                batchId: `BAT-${Math.floor(1000 + Math.random() * 9000)}`,
                medicineId: medicine.medicineId || String(medicine.id || ''),
                batchNumber: `BAT-${year}-${randomSuffix}`,
                quantity: '50',
                supplier: medicine.brand || 'Official Pharma Agency',
                purchasePrice: pPrice,
                sellingPrice: sPrice,
                manufacturingDate: new Date().toISOString().slice(0, 10),
                expiryDate: `${year + 2}-12-31`,
                rack: medicine.rack || 'Rack A-1',
                shelf: medicine.shelf || 'Shelf 1',
                reason: 'New stock shipment delivery',
            };

            this.open = true;
            window.refreshLucideIcons?.();
        },

        openEdit(medicine, batch) {
            if (!medicine || !batch) return;
            this.medicine = medicine;
            this.isEditing = true;
            this.editingId = batch.id || batch.batchId;
            this.errors = {};
            this.saving = false;

            this.form = {
                batchId: batch.batchId || '',
                medicineId: medicine.medicineId || String(medicine.id || ''),
                batchNumber: batch.batchNumber || '',
                quantity: String(batch.availableQuantity ?? batch.quantity ?? 0),
                supplier: batch.supplier || medicine.brand || 'Direct Supplier',
                purchasePrice: String(Number(batch.purchasePrice ?? medicine.purchasePrice ?? 0)),
                sellingPrice: String(Number(batch.sellingPrice ?? medicine.sellingPrice ?? 0)),
                manufacturingDate: (batch.manufacturingDate || new Date().toISOString().slice(0, 10)).slice(0, 10),
                expiryDate: (batch.expiryDate || `${new Date().getFullYear() + 2}-12-31`).slice(0, 10),
                rack: batch.rack || medicine.rack || 'Rack A-1',
                shelf: batch.shelf || medicine.shelf || 'Shelf 1',
                reason: 'Batch record update',
            };

            this.open = true;
            window.refreshLucideIcons?.();
        },

        close() {
            if (this.saving) return;
            this.open = false;
            this.errors = {};
        },

        validate() {
            const errs = {};
            const f = this.form;

            if (!String(f.batchNumber || '').trim()) {
                errs.batchNumber = 'Batch number is required.';
            }
            if (f.quantity === '' || isNaN(Number(f.quantity)) || Number(f.quantity) < 0) {
                errs.quantity = 'Enter a valid quantity (0 or more).';
            }
            if (f.purchasePrice === '' || isNaN(Number(f.purchasePrice)) || Number(f.purchasePrice) < 0) {
                errs.purchasePrice = 'Enter a valid cost price.';
            }
            if (f.sellingPrice === '' || isNaN(Number(f.sellingPrice)) || Number(f.sellingPrice) < 0) {
                errs.sellingPrice = 'Enter a valid retail price.';
            }
            if (!f.manufacturingDate) {
                errs.manufacturingDate = 'Manufacturing date is required.';
            }
            if (!f.expiryDate) {
                errs.expiryDate = 'Expiry date is required.';
            }
            if (f.manufacturingDate && f.expiryDate && f.manufacturingDate > f.expiryDate) {
                errs.expiryDate = 'Expiry date must be after Mfg date.';
            }
            if (!String(f.rack || '').trim()) {
                errs.rack = 'Storage rack is required.';
            }
            if (!String(f.shelf || '').trim()) {
                errs.shelf = 'Shelf / Bin is required.';
            }

            this.errors = errs;
            return Object.keys(errs).length === 0;
        },

        async submit() {
            if (this.saving) return;
            if (!this.validate()) {
                alert.validationError(
                    this.errors,
                    this.isEditing ? 'Cannot Update Batch' : 'Cannot Register Batch'
                );
                return;
            }

            this.saving = true;
            try {
                const f = this.form;
                const payload = {
                    medicineId: this.medicine?.medicineId || this.medicine?.id || f.medicineId,
                    medicineCode: this.medicine?.medicineId || '',
                    batchNumber: String(f.batchNumber).trim().toUpperCase(),
                    quantity: Math.max(0, parseInt(f.quantity, 10) || 0),
                    supplier: String(f.supplier || '').trim() || 'Official Pharma Agency',
                    purchasePrice: Math.max(0, Number(f.purchasePrice) || 0),
                    sellingPrice: Math.max(0, Number(f.sellingPrice) || 0),
                    manufacturingDate: f.manufacturingDate,
                    expiryDate: f.expiryDate,
                    rack: String(f.rack).trim(),
                    shelf: String(f.shelf).trim(),
                    reason: String(f.reason || '').trim() || (this.isEditing ? 'Batch record update' : 'New stock shipment delivery'),
                };

                let res;
                if (this.isEditing && this.editingId) {
                    res = await apiClient.put(`/batches/${this.editingId}`, payload);
                } else {
                    res = await apiClient.post('/batches', payload);
                }

                alert.toast(
                    res?.message || (this.isEditing ? 'Batch updated successfully' : 'New batch stock registered successfully'),
                    'success'
                );

                const savedMedicine = this.medicine;
                this.saving = false;
                this.open = false;

                window.dispatchEvent(
                    new CustomEvent('abm:batch-saved', {
                        detail: { medicine: savedMedicine, batch: res?.data || null },
                    })
                );
            } catch (err) {
                this.saving = false;
                alert.error('Batch Save Failed', err?.message || 'Unable to register batch stock.');
            }
        },
    });
}

export function registerQuickAdjustModalStore(Alpine) {
    const REASON_SUGGESTIONS = [
        'New shipment delivery intake',
        'Physical stock audit count verification',
        'Damaged / broken container disposal',
        'Customer return to stock',
        'Expired units removal from shelf',
        'Transfer between store racks',
    ];

    Alpine.store('quickAdjustModal', {
        open: false,
        saving: false,
        medicine: null,
        batch: null,
        operation: 'ADD', // 'ADD' | 'REMOVE' | 'SET'
        amount: '',
        reason: 'New shipment delivery intake',
        error: '',
        reasonSuggestions: REASON_SUGGESTIONS,

        get medicineLabel() {
            if (!this.medicine) return this.batch?.medicineName || 'Pharmaceutical';
            const name = formatters.getCleanMedicineName(this.medicine);
            const strength = this.medicine.strength ? ` ${this.medicine.strength}` : '';
            return `${name}${strength}`;
        },

        get currentQty() {
            return Math.max(0, Number(this.batch?.availableQuantity ?? this.batch?.quantity ?? 0));
        },

        get parsedAmount() {
            if (this.amount === '' || this.amount === null || this.amount === undefined) return NaN;
            return parseInt(this.amount, 10);
        },

        get delta() {
            const n = this.parsedAmount;
            if (isNaN(n)) return 0;
            if (this.operation === 'ADD') return Math.max(0, n);
            if (this.operation === 'REMOVE') return -Math.max(0, n);
            return n - this.currentQty;
        },

        get newCalculatedQty() {
            const n = this.parsedAmount;
            if (isNaN(n)) return this.currentQty;
            if (this.operation === 'ADD') return this.currentQty + Math.max(0, n);
            if (this.operation === 'REMOVE') return this.currentQty - Math.max(0, n);
            return n;
        },

        get canSubmit() {
            if (this.saving) return false;
            const n = this.parsedAmount;
            if (isNaN(n)) return false;
            if (this.operation !== 'SET' && n <= 0) return false;
            if (this.operation === 'SET' && n < 0) return false;
            if (this.newCalculatedQty < 0) return false;
            if (!String(this.reason || '').trim()) return false;
            return true;
        },

        openAdjust(medicine, batch) {
            if (!batch) return;
            this.medicine = medicine || null;
            this.batch = batch;
            this.operation = 'ADD';
            this.amount = '';
            this.reason = 'New shipment delivery intake';
            this.error = '';
            this.saving = false;
            this.open = true;
            window.refreshLucideIcons?.();
        },

        close() {
            if (this.saving) return;
            this.open = false;
            this.error = '';
        },

        setOperation(op) {
            this.operation = op;
            this.error = '';
            if (op === 'ADD') this.reason = 'New shipment delivery intake';
            else if (op === 'REMOVE') this.reason = 'Damaged / broken container disposal';
            else if (op === 'SET') this.reason = 'Physical stock audit count verification';
        },

        selectReason(sug) {
            this.reason = sug;
            this.error = '';
            if (sug === 'Customer return to stock' || sug === 'New shipment delivery intake') {
                this.operation = 'ADD';
            } else if (sug === 'Damaged / broken container disposal' || sug === 'Expired units removal from shelf') {
                this.operation = 'REMOVE';
            } else if (sug === 'Physical stock audit count verification') {
                this.operation = 'SET';
            }
        },

        async submit() {
            if (this.saving) return;
            const n = this.parsedAmount;
            const reasons = [];

            if (isNaN(n) || (this.operation !== 'SET' && n <= 0) || (this.operation === 'SET' && n < 0)) {
                reasons.push(
                    this.operation === 'SET'
                        ? 'Enter a valid non-negative shelf count (0 or more).'
                        : 'Please enter a valid positive integer units count.'
                );
            } else if (this.newCalculatedQty < 0) {
                reasons.push(`Cannot remove ${n} units. Current stock is only ${this.currentQty}!`);
            }

            if (!String(this.reason || '').trim()) {
                reasons.push('Audit reason is required for stock tracking.');
            }

            if (reasons.length > 0) {
                this.error = reasons[0];
                alert.validationError(reasons, 'Stock Adjustment Error');
                return;
            }

            this.saving = true;
            try {
                const batchRef = this.batch?.batchId || this.batch?.id;
                const cleanReason = String(this.reason).trim();
                let res;

                if (this.operation === 'ADD') {
                    res = await apiClient.post('/inventory/add-stock', {
                        batchId: batchRef,
                        quantity: n,
                        reason: cleanReason,
                    });
                } else if (this.operation === 'REMOVE') {
                    res = await apiClient.post('/inventory/remove-stock', {
                        batchId: batchRef,
                        quantity: n,
                        reason: cleanReason,
                    });
                } else {
                    res = await apiClient.put('/inventory/update-stock', {
                        batchId: batchRef,
                        newQuantity: n,
                        quantity: n,
                        reason: cleanReason,
                    });
                }

                alert.toast(res?.message || 'Stock quantity updated successfully', 'success');

                const savedMedicine = this.medicine;
                this.saving = false;
                this.open = false;

                window.dispatchEvent(
                    new CustomEvent('abm:batch-saved', {
                        detail: { medicine: savedMedicine, batch: res?.data?.batch || null },
                    })
                );
            } catch (err) {
                this.saving = false;
                this.error = err?.message || 'Failed to apply stock adjustment.';
                alert.error('Stock Update Failed', this.error);
            }
        },
    });
}

export function registerQuickMedicineModalStore(Alpine) {
    const DOSAGE_TYPES = [
        'Tablet',
        'Capsule',
        'Syrup',
        'Injection',
        'Ointment',
        'Cream',
        'Gel',
        'Drops',
        'Inhaler',
        'Other',
    ];

    Alpine.store('quickMedicineModal', {
        open: false,
        saving: false,
        medicine: null,
        dosageTypes: DOSAGE_TYPES,
        categories: ['Analgesics / Antipyretics', 'Antibiotics', 'General', 'Other'],
        errors: {},
        form: {
            id: null,
            medicineId: '',
            name: '',
            brand: '',
            genericName: '',
            type: 'Tablet',
            strength: '',
            category: 'General',
            manufacturer: '',
            formula: '',
            minStockAlert: '15',
            rack: '',
            shelf: '',
            usage: '',
        },

        get headerTitle() {
            const name = String(this.form.name || '').trim();
            const strength = String(this.form.strength || '').trim();
            if (!name) return 'Medicine';
            if (strength && !name.toLowerCase().includes(strength.toLowerCase())) {
                return `${name} ${strength}`;
            }
            return name;
        },

        openEdit(medicine, availableCategories = []) {
            if (!medicine) return;
            this.medicine = medicine;
            this.errors = {};
            this.saving = false;

            const currentCat = medicine.category || 'General';
            const mergedCats = Array.from(
                new Set([
                    ...(Array.isArray(availableCategories) ? availableCategories : []),
                    currentCat,
                    'General',
                ])
            ).filter(Boolean);
            this.categories = mergedCats;

            this.form = {
                id: medicine.id || medicine._id || null,
                medicineId: medicine.medicineId || '',
                name: medicine.name || '',
                brand: medicine.brand || '',
                genericName: medicine.genericName || '',
                type: DOSAGE_TYPES.includes(medicine.type) ? medicine.type : 'Tablet',
                strength: medicine.strength || '',
                category: currentCat,
                manufacturer: medicine.manufacturer || '',
                formula: medicine.formula || medicine.genericName || '',
                minStockAlert: String(medicine.minStockAlert ?? window.ABM_CONFIG?.lowStockThreshold ?? 15),
                rack: medicine.rack || '',
                shelf: medicine.shelf || '',
                usage: medicine.usage || '',
            };

            this.open = true;
            window.refreshLucideIcons?.();
        },

        close() {
            if (this.saving) return;
            this.open = false;
            this.errors = {};
        },

        validate() {
            const errs = {};
            if (!String(this.form.name || '').trim()) {
                errs.name = 'Product name is required.';
            }
            if (!String(this.form.genericName || '').trim()) {
                errs.genericName = 'Generic formulation is required.';
            }
            if (!String(this.form.strength || '').trim()) {
                errs.strength = 'Dosage strength is required.';
            }
            if (!String(this.form.category || '').trim()) {
                errs.category = 'Therapeutic category is required.';
            }
            if (!String(this.form.manufacturer || '').trim()) {
                errs.manufacturer = 'Manufacturer is required.';
            }
            if (this.form.minStockAlert !== '' && (isNaN(Number(this.form.minStockAlert)) || Number(this.form.minStockAlert) < 0)) {
                errs.minStockAlert = 'Low stock alert must be 0 or more.';
            }
            this.errors = errs;
            return Object.keys(errs).length === 0;
        },

        async submit() {
            if (this.saving) return;
            if (!this.validate()) {
                alert.validationError(this.errors, 'Cannot Update Medicine');
                return;
            }

            this.saving = true;
            try {
                const targetId = this.form.id || this.form.medicineId;
                const payload = {
                    name: String(this.form.name).trim(),
                    brand: String(this.form.brand || '').trim(),
                    genericName: String(this.form.genericName).trim(),
                    type: this.form.type || 'Tablet',
                    strength: String(this.form.strength).trim(),
                    category: this.form.category || 'General',
                    manufacturer: String(this.form.manufacturer || '').trim(),
                    formula: String(this.form.formula || '').trim(),
                    minStockAlert: Math.max(0, parseInt(this.form.minStockAlert, 10) || 15),
                    rack: String(this.form.rack || '').trim() || 'Rack A-1',
                    shelf: String(this.form.shelf || '').trim() || 'Shelf 1',
                    usage: String(this.form.usage || '').trim(),
                };

                const res = await apiClient.put(`/medicines/${targetId}`, payload);
                alert.toast(res?.message || 'Medicine updated successfully', 'success');

                const savedMed = res?.data || this.medicine;
                this.saving = false;
                this.open = false;

                window.dispatchEvent(
                    new CustomEvent('abm:batch-saved', {
                        detail: { medicine: savedMed },
                    })
                );
            } catch (err) {
                this.saving = false;
                alert.error('Update Failed', err?.message || 'Unable to save medicine changes.');
            }
        },
    });
}
