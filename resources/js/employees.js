/**
 * Alpine.js Controller for Staff & Permissions Blade Page (resources/views/employees/index.blade.php)
 * Mirrors admin/src/pages/EmployeesPermissions.jsx 1-for-1 against Laravel /api/v1 endpoints.
 */
export function registerEmployeesManager(Alpine) {
    Alpine.data('employeesManager', (initialEmployees = [], permissionSchema = {}, currentUser = null) => {
        const clone = (obj) => JSON.parse(JSON.stringify(obj));

        const defaultAdminPerms = permissionSchema?.defaultAdmin || {
            medicines: { view: true, add: true, edit: true, delete: true },
            inventory: { view: true, add: true, edit: true, delete: true },
            sales: { view: true, add: true, edit: true, delete: true },
            employees: { view: true, add: true, edit: true, delete: true },
            reports: { view: true, add: true, edit: true, delete: true },
        };

        const defaultEmployeePerms = permissionSchema?.defaultEmployee || {
            medicines: { view: true, add: true, edit: true, delete: false },
            inventory: { view: true, add: true, edit: false, delete: false },
            sales: { view: true, add: true, edit: true, delete: false },
            employees: { view: false, add: false, edit: false, delete: false },
            reports: { view: true, add: false, edit: false, delete: false },
        };

        return {
            users: Array.isArray(initialEmployees) ? initialEmployees : [],
            currentUser: currentUser || null,

            // Search & Filter state
            searchQuery: '',
            roleFilter: 'ALL',
            statusFilter: 'ALL',

            // Modal states
            isFormOpen: false,
            editingEmployee: null,
            viewingEmployee: null,
            viewPermissionsDraft: {},
            isSavingMatrix: false,

            passwordTarget: null,
            newPasswordValue: '',
            showModalPassword: false,
            showFormPassword: false,
            isSubmitting: false,

            formData: {
                employeeId: '',
                name: '',
                username: '',
                password: '',
                role: 'Employee',
                status: 'Active',
                email: '',
                phone: '+92',
                permissions: clone(defaultEmployeePerms),
            },
            formErrors: {},

            moduleList: [
                { key: 'medicines', label: 'Medicines Management', icon: 'pill', badgeClass: 'text-emerald-700 bg-emerald-100 border-emerald-300' },
                { key: 'inventory', label: 'Inventory & Stock', icon: 'boxes', badgeClass: 'text-teal-700 bg-teal-100 border-teal-300' },
                { key: 'sales', label: 'Sales & POS Billing', icon: 'receipt', badgeClass: 'text-blue-700 bg-blue-100 border-blue-300' },
                { key: 'employees', label: 'Employees & Permissions', icon: 'users', badgeClass: 'text-purple-700 bg-purple-100 border-purple-300' },
                { key: 'reports', label: 'Financial Reports', icon: 'trending-up', badgeClass: 'text-indigo-700 bg-indigo-100 border-indigo-300' },
            ],

            actionList: [
                { key: 'view', label: 'View' },
                { key: 'add', label: 'Add' },
                { key: 'edit', label: 'Edit' },
                { key: 'delete', label: 'Delete' },
            ],

            get isAdmin() {
                return this.currentUser?.role === 'Admin';
            },

            can(action) {
                if (this.isAdmin) return true;
                return Boolean(this.currentUser?.permissions?.employees?.[action]);
            },

            isCurrentRow(emp) {
                if (!this.currentUser || !emp) return false;
                return (
                    this.currentUser.id === emp.id ||
                    this.currentUser.employeeId === emp.employeeId ||
                    this.currentUser.username === emp.username
                );
            },

            get metrics() {
                const totalStaff = this.users.length;
                const activeStaff = this.users.filter((u) => u.status === 'Active').length;
                const adminCount = this.users.filter((u) => u.role === 'Admin').length;
                const employeeCount = this.users.filter((u) => u.role === 'Employee').length;
                return { totalStaff, activeStaff, adminCount, employeeCount };
            },

            get filteredUsers() {
                const q = this.searchQuery.toLowerCase().trim();
                return this.users.filter((u) => {
                    const matchesSearch =
                        !q ||
                        (u.name || '').toLowerCase().includes(q) ||
                        (u.employeeId || '').toLowerCase().includes(q) ||
                        (u.username || '').toLowerCase().includes(q) ||
                        (u.email || '').toLowerCase().includes(q) ||
                        (u.phone || '').toLowerCase().includes(q);

                    const matchesRole = this.roleFilter === 'ALL' || u.role === this.roleFilter;
                    const matchesStatus = this.statusFilter === 'ALL' || u.status === this.statusFilter;
                    return matchesSearch && matchesRole && matchesStatus;
                });
            },

            resetFilters() {
                this.searchQuery = '';
                this.roleFilter = 'ALL';
                this.statusFilter = 'ALL';
            },

            nextSuggestedCode() {
                const nums = this.users
                    .map((u) => {
                        const match = String(u.employeeId || '').match(/(\d+)$/);
                        return match ? parseInt(match[1], 10) : 0;
                    })
                    .filter((n) => !isNaN(n));
                const next = (nums.length > 0 ? Math.max(...nums) : 0) + 1;
                return `EMP-${String(next).padStart(3, '0')}`;
            },

            handleNameInput(e) {
                const cleaned = e.target.value.replace(/[^a-zA-Z\s]/g, '');
                this.formData.name = cleaned;
                if (this.formErrors.name) delete this.formErrors.name;
            },

            handlePhoneInput(e) {
                let val = e.target.value || '';
                if (!val) {
                    this.formData.phone = '';
                    if (this.formErrors.phone) delete this.formErrors.phone;
                    return;
                }

                if (!val.startsWith('+92')) {
                    val = '+92' + val.replace(/\D/g, '');
                } else {
                    val = '+92' + val.slice(3).replace(/\D/g, '');
                }

                if (val.length > 13) {
                    val = val.slice(0, 13);
                }

                this.formData.phone = val;
                if (this.formErrors.phone) delete this.formErrors.phone;
            },

            handleRoleChange(newRole) {
                this.formData.role = newRole;
                this.formData.permissions = clone(
                    newRole === 'Admin' ? defaultAdminPerms : defaultEmployeePerms
                );
            },

            openAddModal() {
                this.editingEmployee = null;
                this.showFormPassword = false;
                this.formErrors = {};
                this.formData = {
                    employeeId: this.nextSuggestedCode(),
                    name: '',
                    username: '',
                    password: '',
                    role: 'Employee',
                    status: 'Active',
                    email: '',
                    phone: '+92',
                    permissions: clone(defaultEmployeePerms),
                };
                this.isFormOpen = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            openEditModal(emp) {
                this.editingEmployee = emp;
                this.showFormPassword = false;
                this.formErrors = {};
                this.formData = {
                    employeeId: emp.employeeId || '',
                    name: emp.name || '',
                    username: emp.username || '',
                    password: '',
                    role: emp.role || 'Employee',
                    status: emp.status || 'Active',
                    email: emp.email || '',
                    phone: emp.phone || '+92',
                    permissions: clone(
                        emp.permissions && Object.keys(emp.permissions).length > 0
                            ? emp.permissions
                            : emp.role === 'Admin'
                                ? defaultAdminPerms
                                : defaultEmployeePerms
                    ),
                };
                this.isFormOpen = true;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            openViewModal(emp) {
                this.viewingEmployee = emp;
                this.viewPermissionsDraft = clone(
                    emp.role === 'Admin'
                        ? defaultAdminPerms
                        : emp.permissions && Object.keys(emp.permissions).length > 0
                            ? emp.permissions
                            : defaultEmployeePerms
                );
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            toggleFormPermission(modKey, actKey) {
                if (this.formData.role === 'Admin') return;
                if (!this.formData.permissions[modKey]) {
                    this.formData.permissions[modKey] = { view: false, add: false, edit: false, delete: false };
                }
                this.formData.permissions[modKey][actKey] = !this.formData.permissions[modKey][actKey];
            },

            grantAllPermissions() {
                if (this.formData.role === 'Admin') return;
                this.formData.permissions = {
                    medicines: { view: true, add: true, edit: true, delete: true },
                    inventory: { view: true, add: true, edit: true, delete: true },
                    sales: { view: true, add: true, edit: true, delete: true },
                    employees: { view: false, add: false, edit: false, delete: false },
                    reports: { view: true, add: true, edit: true, delete: true },
                };
                window.abmAlert.toast('Granted operational access across modules', 'success');
            },

            setViewOnlyPermissions() {
                if (this.formData.role === 'Admin') return;
                this.formData.permissions = {
                    medicines: { view: true, add: false, edit: false, delete: false },
                    inventory: { view: true, add: false, edit: false, delete: false },
                    sales: { view: true, add: false, edit: false, delete: false },
                    employees: { view: false, add: false, edit: false, delete: false },
                    reports: { view: true, add: false, edit: false, delete: false },
                };
                window.abmAlert.toast('Permissions set to View Only', 'info');
            },

            clearAllPermissions() {
                if (this.formData.role === 'Admin') return;
                this.formData.permissions = {
                    medicines: { view: false, add: false, edit: false, delete: false },
                    inventory: { view: false, add: false, edit: false, delete: false },
                    sales: { view: false, add: false, edit: false, delete: false },
                    employees: { view: false, add: false, edit: false, delete: false },
                    reports: { view: false, add: false, edit: false, delete: false },
                };
                window.abmAlert.toast('All module permissions cleared', 'info');
            },

            validateForm() {
                const errors = {};
                const name = (this.formData.name || '').trim();
                const username = (this.formData.username || '').trim();
                const email = (this.formData.email || '').trim();
                const phone = (this.formData.phone || '').trim();

                if (!name) {
                    errors.name = 'Full name is required.';
                } else if (!/^[a-zA-Z\s]+$/.test(name)) {
                    errors.name = 'Alphabetic letters and spaces only.';
                }

                if (!username) {
                    errors.username = 'Username is required.';
                }

                if (!email) {
                    errors.email = 'Email address is required.';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    errors.email = 'Enter a valid email address.';
                }

                if (!this.editingEmployee && (!this.formData.password || this.formData.password.length < 4)) {
                    errors.password = 'Password must be at least 4 characters.';
                }

                if (phone && phone !== '+92') {
                    if (!/^\+92\d{10}$/.test(phone)) {
                        errors.phone = 'Must be +92 followed by 10 digits (13 characters).';
                    }
                }

                this.formErrors = errors;
                return Object.keys(errors).length === 0;
            },

            async refreshEmployees() {
                const res = await window.apiClient.get('/employees');
                if (Array.isArray(res?.data)) {
                    this.users = res.data;
                }
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            async saveEmployee() {
                if (!this.validateForm()) {
                    window.abmAlert.validationError(
                        this.formErrors,
                        this.editingEmployee ? 'Cannot Update Staff Member' : 'Cannot Add Staff Member'
                    );
                    return;
                }

                const cleanPhone = this.formData.phone === '+92' ? '' : this.formData.phone.trim();
                const payload = {
                    employeeId: this.formData.employeeId.trim(),
                    name: this.formData.name.trim(),
                    username: this.formData.username.trim().toLowerCase(),
                    email: this.formData.email.trim().toLowerCase(),
                    phone: cleanPhone,
                    role: this.formData.role,
                    status: this.formData.status,
                    permissions: this.formData.permissions,
                };

                if (!this.editingEmployee) {
                    payload.password = this.formData.password;
                }

                try {
                    this.isSubmitting = true;
                    if (this.editingEmployee) {
                        await window.apiClient.put(`/employees/${this.editingEmployee.id}`, payload);
                        window.abmAlert.toast(`Updated ${payload.name}'s profile & permissions`, 'success');
                    } else {
                        await window.apiClient.post('/employees', payload);
                        window.abmAlert.toast(`Created employee account for ${payload.name}`, 'success');
                    }
                    await this.refreshEmployees();
                    this.isFormOpen = false;
                    this.editingEmployee = null;
                } catch (err) {
                    window.abmAlert.error('Save Failed', err?.data?.message || err?.message || 'Could not save employee.');
                } finally {
                    this.isSubmitting = false;
                }
            },

            async saveViewingPermissions() {
                if (!this.viewingEmployee || this.viewingEmployee.role === 'Admin') return;
                try {
                    this.isSavingMatrix = true;
                    const res = await window.apiClient.put(`/permissions/${this.viewingEmployee.id}`, {
                        permissions: this.viewPermissionsDraft,
                    });
                    await this.refreshEmployees();
                    const refreshed = this.users.find((u) => u.id === this.viewingEmployee.id);
                    if (refreshed) {
                        this.viewingEmployee = refreshed;
                    }
                    window.abmAlert.toast(res?.message || 'Permissions updated successfully!', 'success');
                } catch (err) {
                    window.abmAlert.error('Permission Update Failed', err?.data?.message || err?.message);
                } finally {
                    this.isSavingMatrix = false;
                }
            },

            async toggleStatus(emp) {
                const targetStatus = emp.status === 'Active' ? 'Inactive' : 'Active';
                const confirmed = await window.abmAlert.confirm({
                    title: `${targetStatus === 'Inactive' ? 'Deactivate' : 'Activate'} ${emp.name}?`,
                    text:
                        targetStatus === 'Inactive'
                            ? `${emp.name} will be suspended from signing in or authorizing POS sales.`
                            : `${emp.name} will regain active pharmacy station access.`,
                    confirmButtonText: `Yes, Set ${targetStatus}`,
                    isDanger: targetStatus === 'Inactive',
                });
                if (!confirmed) return;

                try {
                    const res = await window.apiClient.patch(`/employees/${emp.id}/status`);
                    await this.refreshEmployees();
                    window.abmAlert.toast(res?.message || `${emp.name} is now ${targetStatus}`, 'success');
                } catch (err) {
                    window.abmAlert.error('Status Update Denied', err?.data?.message || err?.message);
                }
            },

            openPasswordModal(emp) {
                this.passwordTarget = emp;
                this.newPasswordValue = '';
                this.showModalPassword = false;
                this.$nextTick(() => window.refreshLucideIcons?.());
            },

            async submitPasswordReset() {
                if (!this.passwordTarget) return;
                if (!this.newPasswordValue || this.newPasswordValue.length < 4) {
                    window.abmAlert.error('Validation Error', 'Password must be at least 4 characters.');
                    return;
                }

                try {
                    this.isSubmitting = true;
                    if (this.isCurrentRow(this.passwordTarget)) {
                        await window.apiClient.post('/auth/change-password', {
                            newPassword: this.newPasswordValue,
                        });
                    } else {
                        await window.apiClient.put(`/employees/${this.passwordTarget.id}`, {
                            password: this.newPasswordValue,
                        });
                    }
                    window.abmAlert.toast(`Password updated for ${this.passwordTarget.name}`, 'success');
                    this.passwordTarget = null;
                    this.newPasswordValue = '';
                } catch (err) {
                    window.abmAlert.error('Password Update Failed', err?.data?.message || err?.message);
                } finally {
                    this.isSubmitting = false;
                }
            },

            async deleteEmployee(emp) {
                const confirmed = await window.abmAlert.confirm({
                    title: 'Remove Staff Account?',
                    text: `Are you sure you want to permanently delete "${emp.name}" (${emp.employeeId})? They will no longer be able to log in to this pharmacy store.`,
                    confirmButtonText: 'Confirm Delete',
                    cancelButtonText: 'Cancel',
                    isDanger: true,
                });
                if (!confirmed) return;

                try {
                    const res = await window.apiClient.delete(`/employees/${emp.id}`);
                    await this.refreshEmployees();
                    window.abmAlert.toast(res?.message || `Deleted ${emp.name}`, 'success');
                } catch (err) {
                    window.abmAlert.error('Delete Denied', err?.data?.message || err?.message);
                }
            },
        };
    });
}
