/**
 * Alpine.js Controller for System Settings Blade Page (resources/views/settings/index.blade.php)
 * Mirrors admin/src/pages/Settings.jsx across Store Profile, Inventory & Alerts, Security, and System tabs.
 */
export function registerSettingsManager(Alpine) {
    Alpine.data('settingsManager', (initialSettings = {}, currentAdmin = {}, dbInfo = {}) => ({
        activeTab: 'profile',
        isSaving: false,
        justSaved: false,
        isChangingPassword: false,

        currentAdmin: currentAdmin || {},
        dbInfo: dbInfo || {},

        formData: {
            storeName: initialSettings?.storeName || 'Abubakar Medical Store',
            branchName: initialSettings?.branchName || 'Main Branch',
            tagline: initialSettings?.tagline || 'PHARMACY INVENTORY SYSTEM',
            currency: initialSettings?.currency || 'Rs',
            currencySymbol: initialSettings?.currencySymbol || 'Rs.',
            phone: initialSettings?.phone || initialSettings?.contactNumber || '+92 300 1234567',
            email: initialSettings?.email || 'info@abubakarmedical.pk',
            address: initialSettings?.address || 'Main Bazar, Medical Market, Pakistan',
            licenseNumber: initialSettings?.licenseNumber || 'PB-LHR-2026-99042',
            lowStockThreshold: Number(initialSettings?.lowStockThreshold ?? 15),
            nearExpiryDays: Number(initialSettings?.nearExpiryDays ?? 60),
            thermalPaperWidthMm: Number(initialSettings?.thermalPaperWidthMm ?? 80) === 58 ? 58 : 80,
            thermalBottomFeedMm: Number(initialSettings?.thermalBottomFeedMm ?? 8),
        },

        policies: {
            blockExpiredSales: true,
            warnNearExpiryPOS: true,
            requireBatchSelection: true,
        },

        passwordForm: {
            currentPassword: '',
            newPassword: '',
            confirmPassword: '',
        },
        showCurrentPass: false,
        showNewPass: false,
        showConfirmPass: false,

        tabs: [
            { id: 'profile', label: 'Store Profile', icon: 'store' },
            { id: 'inventory', label: 'Inventory & Alerts', icon: 'sliders' },
            { id: 'security', label: 'Security & Access', icon: 'shield-check' },
            { id: 'system', label: 'System & Maintenance', icon: 'settings' },
        ],

        switchTab(tabId) {
            this.activeTab = tabId;
            this.$nextTick(() => window.refreshLucideIcons?.());
        },

        applyUpdatedSettings(updated) {
            if (!updated || typeof updated !== 'object') return;
            this.formData = {
                ...this.formData,
                storeName: updated.storeName ?? this.formData.storeName,
                branchName: updated.branchName ?? this.formData.branchName,
                tagline: updated.tagline ?? this.formData.tagline,
                currency: updated.currency ?? this.formData.currency,
                currencySymbol: updated.currencySymbol ?? this.formData.currencySymbol,
                phone: updated.phone ?? updated.contactNumber ?? this.formData.phone,
                email: updated.email ?? this.formData.email,
                address: updated.address ?? this.formData.address,
                licenseNumber: updated.licenseNumber ?? this.formData.licenseNumber,
                lowStockThreshold: Number(updated.lowStockThreshold ?? this.formData.lowStockThreshold),
                nearExpiryDays: Number(updated.nearExpiryDays ?? this.formData.nearExpiryDays),
                thermalPaperWidthMm: Number(updated.thermalPaperWidthMm ?? this.formData.thermalPaperWidthMm) === 58 ? 58 : 80,
                thermalBottomFeedMm: Number(updated.thermalBottomFeedMm ?? this.formData.thermalBottomFeedMm),
            };

            // Live-update global ABM_CONFIG & Sidebar/Header branding nodes immediately
            window.ABM_CONFIG = {
                ...(window.ABM_CONFIG || {}),
                storeName: this.formData.storeName,
                tagline: this.formData.tagline,
                currency: this.formData.currency,
                currencySymbol: this.formData.currencySymbol,
                lowStockThreshold: this.formData.lowStockThreshold,
                nearExpiryDays: this.formData.nearExpiryDays,
                thermalPaperWidthMm: this.formData.thermalPaperWidthMm,
                thermalBottomFeedMm: this.formData.thermalBottomFeedMm,
            };

            document.querySelectorAll('[data-store-name]').forEach((el) => {
                el.textContent = this.formData.storeName;
                el.setAttribute('title', this.formData.storeName);
            });
            document.querySelectorAll('[data-store-tagline]').forEach((el) => {
                el.textContent = this.formData.tagline;
                el.setAttribute('title', this.formData.tagline);
            });
            document.querySelectorAll('[data-currency-symbol]').forEach((el) => {
                el.textContent = this.formData.currencySymbol;
            });
        },

        markSaved() {
            this.justSaved = true;
            setTimeout(() => {
                this.justSaved = false;
            }, 2500);
        },

        validateStoreProfile() {
            const errs = [];
            if (!String(this.formData.storeName || '').trim()) {
                errs.push('Store name is required.');
            }
            if (!String(this.formData.currency || '').trim()) {
                errs.push('Currency code (e.g., PKR) is required.');
            }
            if (!String(this.formData.currencySymbol || '').trim()) {
                errs.push('Currency symbol (e.g., Rs.) is required.');
            }
            const email = String(this.formData.email || '').trim();
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errs.push('Enter a valid store email address.');
            }
            return errs;
        },

        validateInventoryRules() {
            const errs = [];
            const low = Number(this.formData.lowStockThreshold);
            const exp = Number(this.formData.nearExpiryDays);
            if (this.formData.lowStockThreshold === '' || isNaN(low) || low < 1) {
                errs.push('Low stock threshold must be at least 1 unit.');
            }
            if (this.formData.nearExpiryDays === '' || isNaN(exp) || exp < 1) {
                errs.push('Near-expiry alert horizon must be at least 1 day.');
            }
            return errs;
        },

        async saveAllSettings() {
            const errs = [...this.validateStoreProfile(), ...this.validateInventoryRules()];
            if (errs.length > 0) {
                window.abmAlert.validationError(errs, 'Cannot Save Settings');
                return;
            }
            try {
                this.isSaving = true;
                const res = await window.apiClient.put('/settings', this.formData);
                this.applyUpdatedSettings(res?.data);
                this.markSaved();
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
                window.abmAlert.success(
                    'Settings Saved',
                    'Store profile and inventory thresholds have been saved and applied across the workspace.'
                );
            } catch (err) {
                window.abmAlert.error('Failed to Save', err?.data?.message || err?.message || 'Could not update settings.');
            } finally {
                this.isSaving = false;
            }
        },

        async saveStoreProfile() {
            const errs = this.validateStoreProfile();
            if (errs.length > 0) {
                window.abmAlert.validationError(errs, 'Cannot Save Store Profile');
                return;
            }
            try {
                this.isSaving = true;
                const res = await window.apiClient.patch('/settings/store', {
                    storeName: this.formData.storeName,
                    branchName: this.formData.branchName,
                    tagline: this.formData.tagline,
                    currency: this.formData.currency,
                    currencySymbol: this.formData.currencySymbol,
                    phone: this.formData.phone,
                    email: this.formData.email,
                    address: this.formData.address,
                    licenseNumber: this.formData.licenseNumber,
                    thermalPaperWidthMm: Number(this.formData.thermalPaperWidthMm) === 58 ? 58 : 80,
                    thermalBottomFeedMm: Math.max(0, Math.min(40, parseInt(this.formData.thermalBottomFeedMm, 10) || 0)),
                });
                this.applyUpdatedSettings(res?.data);
                this.markSaved();
                window.abmAlert.success('Store Profile Updated', 'Branding, license, and currency details have been saved.');
            } catch (err) {
                window.abmAlert.error('Update Failed', err?.data?.message || err?.message || 'Could not update store profile.');
            } finally {
                this.isSaving = false;
            }
        },

        async saveInventoryRules() {
            const errs = this.validateInventoryRules();
            if (errs.length > 0) {
                window.abmAlert.validationError(errs, 'Cannot Save Inventory Rules');
                return;
            }
            try {
                this.isSaving = true;
                const res = await window.apiClient.patch('/settings/inventory', {
                    lowStockThreshold: Math.max(1, parseInt(this.formData.lowStockThreshold, 10) || 1),
                    nearExpiryDays: Math.max(1, parseInt(this.formData.nearExpiryDays, 10) || 1),
                });
                this.applyUpdatedSettings(res?.data);
                this.markSaved();
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
                window.abmAlert.success('Inventory Thresholds Saved', 'Low-stock and near-expiry alert horizons updated.');
            } catch (err) {
                window.abmAlert.error('Update Failed', err?.data?.message || err?.message || 'Could not update inventory rules.');
            } finally {
                this.isSaving = false;
            }
        },

        async changeAdminPassword() {
            const errs = [];
            if (!this.passwordForm.newPassword) {
                errs.push('Please enter a new password.');
            } else if (this.passwordForm.newPassword.length < 4) {
                errs.push('New password must be at least 4 characters.');
            }
            if (this.passwordForm.newPassword !== this.passwordForm.confirmPassword) {
                errs.push('New password and confirmation do not match.');
            }
            if (errs.length > 0) {
                window.abmAlert.validationError(errs, 'Password Validation Error');
                return;
            }

            try {
                this.isChangingPassword = true;
                await window.apiClient.post('/auth/change-password', {
                    currentPassword: this.passwordForm.currentPassword || undefined,
                    newPassword: this.passwordForm.newPassword,
                });
                this.passwordForm = { currentPassword: '', newPassword: '', confirmPassword: '' };
                window.abmAlert.success('Password Updated', 'Administrator credentials updated successfully.');
            } catch (err) {
                window.abmAlert.error('Password Update Failed', err?.data?.message || err?.message || 'Could not change password.');
            } finally {
                this.isChangingPassword = false;
            }
        },

        exportConfig() {
            const payload = {
                system: `${this.formData.storeName || 'Abubakar Medical Store'} - Pharmacy Inventory System`,
                exportedAt: new Date().toISOString(),
                settings: this.formData,
                policies: this.policies,
            };
            const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `store-settings-${new Date().toISOString().split('T')[0]}.json`;
            a.click();
            URL.revokeObjectURL(url);
            window.abmAlert.toast('Store settings backup exported!', 'success');
        },

        async refreshSystemState() {
            try {
                this.isSaving = true;
                const res = await window.apiClient.get('/settings');
                if (res?.data) {
                    this.applyUpdatedSettings(res.data);
                }
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
                window.abmAlert.toast('System data refreshed successfully!', 'success');
            } catch {
                window.location.reload();
            } finally {
                this.isSaving = false;
            }
        },

        async resetSystemData() {
            const confirmed = await window.abmAlert.confirm({
                title: 'Reset Pharmacy Catalog & Sales Data?',
                text: 'This will permanently clear medicines, stock batches, stock history, sales, and invoices while keeping your staff accounts, permissions, and store settings intact.',
                confirmButtonText: 'Yes, Reset Data',
                cancelButtonText: 'Cancel',
                isDanger: true,
            });
            if (!confirmed) return;

            try {
                this.isSaving = true;
                const res = await window.apiClient.post('/settings/reset-demo-data');
                window.dispatchEvent(new CustomEvent('abm:inventory-changed'));
                window.abmAlert.success(
                    'Reset Complete',
                    res?.message || 'Pharmacy catalog and sales records have been cleared cleanly.'
                );
            } catch (err) {
                window.abmAlert.error('Reset Failed', err?.data?.message || err?.message || 'Could not reset pharmacy data.');
            } finally {
                this.isSaving = false;
            }
        },
    }));
}
