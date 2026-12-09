@extends('layouts.app')

@section('title', 'Employees & Permissions')
@section('page_title', 'Employees & Permissions')

@section('content')
    <div
        x-data="employeesManager(@js($employees), @js($permissionSchema), @js($currentUserProfile))"
        class="space-y-4 font-sans select-none"
    >
        {{-- =========================================================================
             1. PAGE HEADER
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="text-lg sm:text-xl font-bold text-black tracking-tight leading-snug flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="users" class="w-4 h-4 text-[#1C9A58]"></i>
                    </span>
                    <span>Staff &amp; Permissions</span>
                </h1>
                <div class="flex items-center gap-2 flex-wrap mt-0.5 text-[13px] sm:text-sm text-black font-normal leading-normal">
                    <span>Manage team credentials, roles, and granular module access</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1 font-bold text-[#1C9A58]">
                        <span class="w-2 h-2 rounded-full bg-[#1C9A58] animate-pulse"></span>
                        <span x-text="`${metrics.totalStaff} Member${metrics.totalStaff === 1 ? '' : 's'} (${metrics.activeStaff} Active)`"></span>
                    </span>
                </div>
            </div>

            @admin
                <button
                    type="button"
                    @click="openAddModal()"
                    class="bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-[13px] px-3.5 py-2 rounded-xl shadow-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap self-start sm:self-auto"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Add Team Member</span>
                </button>
            @endadmin
        </div>

        {{-- =========================================================================
             2. SLIM & CLEAN TOOLBAR (Search + Role/Status Quick Filter Tabs)
             ========================================================================= --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="relative flex-1 w-full sm:max-w-md">
                <i data-lucide="search" class="w-4 h-4 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="Search by name, ID, username, email, phone..."
                    class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 focus:border-[#1C9A58] text-black font-bold transition-all placeholder:text-slate-400 placeholder:font-normal"
                />
                <button
                    x-cloak
                    x-show="searchQuery.length > 0"
                    type="button"
                    @click="searchQuery = ''"
                    class="w-5 h-5 rounded-full hover:bg-slate-200 text-slate-500 hover:text-black absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center justify-center cursor-pointer transition-colors"
                    title="Clear search"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                <button
                    type="button"
                    @click="resetFilters()"
                    :class="roleFilter === 'ALL' && statusFilter === 'ALL'
                        ? 'bg-black text-white shadow-xs'
                        : 'bg-slate-100 hover:bg-slate-200 text-black border border-slate-200'"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
                >
                    All Staff (<span x-text="metrics.totalStaff"></span>)
                </button>
                <button
                    type="button"
                    @click="roleFilter = 'Admin'; statusFilter = 'ALL'"
                    :class="roleFilter === 'Admin'
                        ? 'bg-purple-700 text-white shadow-xs'
                        : 'bg-purple-50 hover:bg-purple-100 text-purple-950 border border-purple-200'"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
                >
                    Admins (<span x-text="metrics.adminCount"></span>)
                </button>
                <button
                    type="button"
                    @click="roleFilter = 'Employee'; statusFilter = 'ALL'"
                    :class="roleFilter === 'Employee'
                        ? 'bg-blue-600 text-white shadow-xs'
                        : 'bg-blue-50 hover:bg-blue-100 text-blue-950 border border-blue-200'"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
                >
                    Staff (<span x-text="metrics.employeeCount"></span>)
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'Active'; roleFilter = 'ALL'"
                    :class="statusFilter === 'Active' && roleFilter === 'ALL'
                        ? 'bg-[#1C9A58] text-white shadow-xs'
                        : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-950 border border-emerald-200'"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
                >
                    Active (<span x-text="metrics.activeStaff"></span>)
                </button>
            </div>
        </div>

        {{-- =========================================================================
             3. STREAMLINED STAFF DIRECTORY TABLE
             ========================================================================= --}}
        <div class="w-full bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            {{-- Responsive Table (Horizontal scroll on mobile < lg) --}}
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[700px] lg:min-w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/90 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider">
                            <th class="py-3 px-4 text-black font-bold whitespace-nowrap">Staff Member</th>
                            <th class="py-3 px-3 text-black font-bold whitespace-nowrap">Role</th>
                            <th class="py-3 px-3 text-black font-bold whitespace-nowrap">Status</th>
                            <th class="py-3 px-4 text-black font-bold whitespace-nowrap">Contact</th>
                            <th class="py-3 px-4 text-right text-black font-bold whitespace-nowrap min-w-[160px]">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-xs bg-white">
                        <template x-if="filteredUsers.length === 0">
                            <tr>
                                <td colspan="5" class="py-12 text-center text-black">
                                    <i data-lucide="users" class="w-9 h-9 mx-auto mb-2 text-slate-400"></i>
                                    <p class="font-bold text-black text-sm">No team members found</p>
                                    <p class="text-xs text-slate-500 font-semibold mt-0.5">
                                        Try adjusting your search query or filter selection.
                                    </p>
                                    <button
                                        type="button"
                                        @click="resetFilters()"
                                        class="mt-3 px-3.5 py-1.5 text-xs font-bold bg-black text-white rounded-lg hover:bg-neutral-800 transition-colors cursor-pointer"
                                    >
                                        Reset Filters
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <template x-for="u in filteredUsers" :key="u.id">
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                {{-- 1. Avatar, Name, Code & Username --}}
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            :class="u.role === 'Admin'
                                                ? 'bg-purple-100 text-purple-900 border-purple-200'
                                                : 'bg-emerald-100 text-emerald-900 border-emerald-200'"
                                            class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 shadow-xs border"
                                            x-text="(u.name || 'U').charAt(0).toUpperCase()"
                                        ></div>
                                        <div>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openViewModal(u)"
                                                    class="font-bold text-black text-xs sm:text-sm hover:text-[#1C9A58] transition-colors cursor-pointer leading-tight text-left"
                                                    title="Click to view full profile & permissions"
                                                    x-text="u.name"
                                                ></button>
                                                <template x-if="isCurrentRow(u)">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-[#1C9A58] border border-emerald-200">
                                                        You
                                                    </span>
                                                </template>
                                            </div>
                                            <p class="text-[11px] font-mono text-slate-500 mt-0.5">
                                                <span x-text="u.employeeId"></span> &bull; <span x-text="'@' + u.username"></span>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- 2. Role Badge --}}
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <template x-if="u.role === 'Admin'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-100 text-purple-950 border border-purple-300">
                                            <i data-lucide="shield" class="w-3 h-3 text-purple-700"></i>
                                            <span>Admin</span>
                                        </span>
                                    </template>
                                    <template x-if="u.role !== 'Admin'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-950 border border-blue-300">
                                            <i data-lucide="user" class="w-3 h-3 text-blue-600"></i>
                                            <span>Employee</span>
                                        </span>
                                    </template>
                                </td>

                                {{-- 3. Status Badge --}}
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <template x-if="u.status === 'Active'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-950 border border-emerald-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse inline-block"></span>
                                            <span>Active</span>
                                        </span>
                                    </template>
                                    <template x-if="u.status !== 'Active'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-950 border border-rose-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600 inline-block"></span>
                                            <span>Inactive</span>
                                        </span>
                                    </template>
                                </td>

                                {{-- 4. Contact --}}
                                <td class="py-3 px-4">
                                    <div class="space-y-0.5">
                                        <p class="text-black font-bold text-xs flex items-center gap-1.5">
                                            <i data-lucide="mail" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                            <span x-text="u.email || 'N/A'"></span>
                                        </p>
                                        <p class="text-[11px] text-slate-600 font-semibold flex items-center gap-1.5">
                                            <i data-lucide="phone" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                            <span x-text="u.phone || 'N/A'"></span>
                                        </p>
                                    </div>
                                </td>

                                {{-- 5. Action Buttons --}}
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        {{-- View Profile & Permission Matrix --}}
                                        <button
                                            type="button"
                                            @click="openViewModal(u)"
                                            class="p-1.5 text-black hover:text-[#1C9A58] bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer transition-colors shadow-xs"
                                            title="View Profile & Permissions Matrix"
                                        >
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </button>

                                        {{-- Admin Actions: Edit, Change Password, Toggle Status, Delete --}}
                                        <template x-if="isAdmin">
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openEditModal(u)"
                                                    class="p-1.5 text-black hover:text-blue-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer transition-colors shadow-xs"
                                                    title="Edit Employee Credentials & Permissions"
                                                >
                                                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                                                </button>

                                                <button
                                                    type="button"
                                                    @click="openPasswordModal(u)"
                                                    class="p-1.5 text-black hover:text-amber-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer transition-colors shadow-xs"
                                                    title="Change Password"
                                                >
                                                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                                </button>

                                                <template x-if="!isCurrentRow(u)">
                                                    <button
                                                        type="button"
                                                        @click="toggleStatus(u)"
                                                        :class="u.status === 'Active'
                                                            ? 'text-black hover:text-rose-600 bg-white hover:bg-rose-50'
                                                            : 'text-black hover:text-emerald-700 bg-white hover:bg-emerald-50'"
                                                        class="p-1.5 rounded-lg border border-slate-300 cursor-pointer transition-colors shadow-xs"
                                                        :title="u.status === 'Active' ? 'Deactivate Account' : 'Activate Account'"
                                                    >
                                                        <i :data-lucide="u.status === 'Active' ? 'user-x' : 'user-check'" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </template>

                                                <template x-if="!isCurrentRow(u)">
                                                    <button
                                                        type="button"
                                                        @click="deleteEmployee(u)"
                                                        class="p-1.5 text-rose-600 hover:text-rose-700 bg-white hover:bg-rose-50 border border-rose-300 rounded-lg cursor-pointer transition-colors shadow-xs"
                                                        title="Delete Account"
                                                    >
                                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- =========================================================================
             4. ADD / EDIT EMPLOYEE + MODULE PERMISSION MATRIX MODAL
             ========================================================================= --}}
        <div
            x-cloak
            x-show="isFormOpen"
            @keydown.escape.window="if (isFormOpen) isFormOpen = false"
            class="fixed inset-0 z-50 flex items-start justify-center p-2.5 sm:py-6 sm:px-4 overflow-y-auto"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="isFormOpen = false"></div>

            <div class="relative w-full max-w-[calc(100vw-24px)] sm:max-w-4xl bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-10 flex flex-col max-h-[86dvh] sm:max-h-[calc(100vh-3.5rem)] overflow-hidden">
                {{-- Header --}}
                <div class="flex items-start justify-between gap-2 p-3.5 sm:p-5 border-b border-slate-200/80 shrink-0 bg-white">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 via-[#1C9A58] to-teal-400 text-white shadow-xs flex items-center justify-center shrink-0">
                            <i :data-lucide="editingEmployee ? 'user-cog' : 'user-plus'" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-base sm:text-lg font-bold text-black tracking-tight leading-tight truncate" x-text="editingEmployee ? `Edit Employee: ${editingEmployee.name}` : 'Register New Employee'"></h2>
                            <p class="text-xs text-slate-600 font-semibold mt-0.5" x-text="editingEmployee ? `Updating credentials and permissions for ID: ${editingEmployee.employeeId}` : 'Manage credentials and customize module-by-module permission access.'"></p>
                        </div>
                    </div>
                    <button type="button" @click="isFormOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer shrink-0">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                {{-- Body --}}
                <form @submit.prevent="saveEmployee()" autocomplete="off" class="p-3.5 sm:p-5 overflow-y-auto overflow-x-hidden flex-1 space-y-4">
                    {{-- Row 1: Employee ID, Full Name, Username --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="text-[11px] font-bold uppercase tracking-wider text-black mb-1.5 flex items-center justify-between">
                                <span>Employee ID <span class="text-rose-600">*</span></span>
                                <span class="text-[10px] text-neutral-500 font-semibold normal-case">Unique store code</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-emerald-700">
                                    <i data-lucide="hash" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="text"
                                    :disabled="Boolean(editingEmployee)"
                                    x-model="formData.employeeId"
                                    placeholder="e.g. EMP-002"
                                    class="w-full h-10 pl-9 pr-3 text-xs font-mono font-bold text-black bg-slate-100 disabled:bg-slate-100 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                                Full Name <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-emerald-700">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="text"
                                    :value="formData.name"
                                    @input="handleNameInput($event)"
                                    placeholder="e.g. Tariq Mehmood"
                                    :class="formErrors.name ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300'"
                                    class="w-full h-10 pl-9 pr-3 text-xs font-bold text-black bg-slate-50 focus:bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                />
                            </div>
                            <p x-cloak x-show="formErrors.name" class="text-[11px] text-rose-600 font-bold mt-1" x-text="formErrors.name"></p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                                System Username <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-blue-700">
                                    <i data-lucide="at-sign" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="text"
                                    name="staff_login_handle"
                                    autocomplete="off"
                                    readonly
                                    onfocus="this.removeAttribute('readonly')"
                                    x-model="formData.username"
                                    placeholder="e.g. tariqpharma"
                                    :class="formErrors.username ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300'"
                                    class="w-full h-10 pl-9 pr-3 text-xs font-mono font-bold text-black bg-slate-50 focus:bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                />
                            </div>
                            <p x-cloak x-show="formErrors.username" class="text-[11px] text-rose-600 font-bold mt-1" x-text="formErrors.username"></p>
                        </div>
                    </div>

                    {{-- Row 2: Password (create only), Role, Status, Phone --}}
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <template x-if="!editingEmployee">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                                    Password <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-amber-700">
                                        <i data-lucide="lock" class="w-4 h-4"></i>
                                    </div>
                                    <input
                                        :type="showFormPassword ? 'text' : 'password'"
                                        name="staff_new_passcode"
                                        autocomplete="new-password"
                                        readonly
                                        onfocus="this.removeAttribute('readonly')"
                                        x-model="formData.password"
                                        placeholder="Min 4 chars"
                                        :class="formErrors.password ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300'"
                                        class="w-full h-10 pl-9 pr-9 text-xs font-bold text-black bg-slate-50 focus:bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                    />
                                    <button type="button" @click="showFormPassword = !showFormPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-black cursor-pointer">
                                        <span x-show="!showFormPassword"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                        <span x-cloak x-show="showFormPassword"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                                    </button>
                                </div>
                                <p x-cloak x-show="formErrors.password" class="text-[11px] text-rose-600 font-bold mt-1" x-text="formErrors.password"></p>
                            </div>
                        </template>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">Role</label>
                            <select
                                :value="formData.role"
                                @change="handleRoleChange($event.target.value)"
                                class="w-full h-10 px-3 text-xs font-bold text-black bg-slate-50 focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                            >
                                <option value="Employee">Employee</option>
                                <option value="Admin">Admin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">Account Status</label>
                            <select
                                x-model="formData.status"
                                class="w-full h-10 px-3 text-xs font-bold text-black bg-slate-50 focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                            >
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div :class="editingEmployee ? 'sm:col-span-2' : ''">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-black">
                                    Phone Contact
                                </label>
                                <span
                                    :class="(formData.phone || '').length === 13 ? 'text-emerald-700' : 'text-slate-500'"
                                    class="text-[10px] font-mono font-bold"
                                    x-text="`${(formData.phone || '').length}/13 chars`"
                                ></span>
                            </div>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-teal-700">
                                    <i data-lucide="phone" class="w-4 h-4"></i>
                                </div>
                                <input
                                    type="text"
                                    :value="formData.phone"
                                    @input="handlePhoneInput($event)"
                                    placeholder="+923001234567"
                                    maxlength="13"
                                    :class="formErrors.phone ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300'"
                                    class="w-full h-10 pl-9 pr-3 text-xs font-bold font-mono text-black bg-slate-50 focus:bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                />
                            </div>
                            <p x-cloak x-show="formErrors.phone" class="text-[11px] text-rose-600 font-bold mt-1" x-text="formErrors.phone"></p>
                            <p x-show="!formErrors.phone" class="text-[10px] text-slate-500 font-semibold mt-1">
                                Format: +92 followed by 10 digits (13 characters)
                            </p>
                        </div>
                    </div>

                    {{-- Row 3: Email --}}
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                            Email Address <span class="text-rose-600">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-blue-700">
                                <i data-lucide="mail" class="w-4 h-4"></i>
                            </div>
                            <input
                                type="email"
                                name="staff_contact_email"
                                autocomplete="off"
                                x-model="formData.email"
                                placeholder="employee@abubakarpharmacy.com"
                                :class="formErrors.email ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300'"
                                class="w-full h-10 pl-9 pr-3 text-xs font-bold text-black bg-slate-50 focus:bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                            />
                        </div>
                        <p x-cloak x-show="formErrors.email" class="text-[11px] text-rose-600 font-bold mt-1" x-text="formErrors.email"></p>
                    </div>

                    {{-- Row 4: Individual Module Permissions Matrix --}}
                    <div class="p-3.5 sm:p-4 rounded-xl bg-slate-50 border border-slate-300 shadow-2xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-black flex items-center gap-1.5">
                                    <i data-lucide="shield-check" class="w-4 h-4 text-[#1C9A58]"></i>
                                    <span>Individual Module Permissions Matrix</span>
                                </h4>
                                <p class="text-[11px] text-slate-700 font-semibold mt-0.5" x-text="formData.role === 'Admin' ? 'Admin automatically holds universal permission across all operations.' : 'Toggle authorization for each specific operational action.'"></p>
                            </div>

                            <template x-if="formData.role === 'Admin'">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-purple-100 text-purple-950 border border-purple-300 flex items-center gap-1 self-start sm:self-auto">
                                    <i data-lucide="shield" class="w-3.5 h-3.5 text-purple-700"></i>
                                    <span>Full Override Enabled</span>
                                </span>
                            </template>

                            <template x-if="formData.role !== 'Admin'">
                                <div class="flex items-center gap-1.5 flex-wrap self-start sm:self-auto">
                                    <button type="button" @click="grantAllPermissions()" class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-950 hover:bg-emerald-200 border border-emerald-300 cursor-pointer">
                                        Grant All
                                    </button>
                                    <button type="button" @click="setViewOnlyPermissions()" class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-950 hover:bg-blue-200 border border-blue-300 cursor-pointer">
                                        View Only
                                    </button>
                                    <button type="button" @click="clearAllPermissions()" class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-200 text-black hover:bg-slate-300 border border-slate-300 cursor-pointer">
                                        Clear All
                                    </button>
                                </div>
                            </template>
                        </div>

                        <div class="overflow-x-auto rounded-lg border border-slate-300 bg-white">
                            <table class="w-full min-w-[460px] text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-100/90 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider">
                                        <th class="py-2.5 px-3">Pharmacy Module</th>
                                        <th class="py-2.5 px-3 text-center text-emerald-950">View</th>
                                        <th class="py-2.5 px-3 text-center text-blue-950">Add</th>
                                        <th class="py-2.5 px-3 text-center text-amber-950">Edit</th>
                                        <th class="py-2.5 px-3 text-center text-rose-950">Delete</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <template x-for="mod in moduleList" :key="mod.key">
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center gap-2">
                                                    <span :class="mod.badgeClass" class="w-6 h-6 rounded-md border flex items-center justify-center shrink-0">
                                                        <i :data-lucide="mod.icon" class="w-3.5 h-3.5"></i>
                                                    </span>
                                                    <span class="font-bold text-black text-xs" x-text="mod.label"></span>
                                                </div>
                                            </td>
                                            <template x-for="act in actionList" :key="act.key">
                                                <td class="py-2.5 px-3 text-center">
                                                    <label class="inline-flex items-center justify-center cursor-pointer p-1">
                                                        <input
                                                            type="checkbox"
                                                            :disabled="formData.role === 'Admin'"
                                                            :checked="formData.role === 'Admin' || Boolean(formData.permissions?.[mod.key]?.[act.key])"
                                                            @change="toggleFormPermission(mod.key, act.key)"
                                                            class="w-4 h-4 text-[#1C9A58] rounded border-slate-300 focus:ring-[#1C9A58] cursor-pointer disabled:opacity-50 accent-[#1C9A58]"
                                                        />
                                                    </label>
                                                </td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>

                {{-- Footer --}}
                <div class="p-3 sm:px-5 sm:py-3.5 bg-slate-50 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-2 text-xs font-bold text-black">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-700 shrink-0"></i>
                        <span>Role-based access control with live MySQL session enforcement</span>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                        <button
                            type="button"
                            @click="isFormOpen = false"
                            class="flex-1 sm:flex-initial text-xs font-bold border border-slate-300 hover:border-black text-black px-4 py-2 rounded-lg cursor-pointer bg-white hover:bg-slate-100"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="saveEmployee()"
                            :disabled="isSubmitting"
                            class="flex-1 sm:flex-initial text-xs font-bold bg-[#1C9A58] hover:bg-[#158046] text-white px-5 py-2 rounded-lg cursor-pointer shadow-xs flex items-center justify-center gap-1.5 disabled:opacity-50"
                        >
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            <span x-text="isSubmitting ? 'Saving...' : (editingEmployee ? 'Save Changes' : 'Create Employee')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             5. VIEW PROFILE & LIVE PERMISSION MATRIX MODAL (PUT /api/v1/permissions/{id})
             ========================================================================= --}}
        <template x-if="viewingEmployee">
            <div
                @keydown.escape.window="viewingEmployee = null"
                class="fixed inset-0 z-50 flex items-start justify-center p-2.5 sm:py-6 sm:px-4 overflow-y-auto"
            >
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="viewingEmployee = null"></div>

                <div class="relative w-full max-w-[calc(100vw-24px)] sm:max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-10 flex flex-col max-h-[88dvh] sm:max-h-[calc(100vh-3rem)] overflow-hidden">
                    <div class="flex items-start justify-between gap-2 p-3.5 sm:p-5 border-b border-slate-200/80 bg-white shrink-0">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 via-[#1C9A58] to-teal-400 text-white flex items-center justify-center shrink-0">
                                <i data-lucide="user" class="w-5 h-5"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-base sm:text-lg font-bold text-black leading-tight truncate" x-text="`Employee Profile: ${viewingEmployee.name}`"></h2>
                                <p class="text-xs text-slate-600 font-semibold mt-0.5 truncate" x-text="`Employee ID: ${viewingEmployee.employeeId} • Role: ${viewingEmployee.role}`"></p>
                            </div>
                        </div>
                        <button type="button" @click="viewingEmployee = null" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer shrink-0">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <div class="p-3.5 sm:p-4 overflow-y-auto overflow-x-hidden flex-1 space-y-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-300 flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-11 h-11 rounded-lg bg-emerald-100 text-[#1C9A58] border border-emerald-300 flex items-center justify-center font-black text-base shrink-0"
                                    x-text="(viewingEmployee.name || 'U').charAt(0).toUpperCase()"
                                ></div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-black text-sm truncate" x-text="viewingEmployee.name"></h4>
                                    <p class="text-slate-600 font-semibold font-mono text-xs mt-0.5 truncate" x-text="'@' + viewingEmployee.username"></p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span
                                    :class="viewingEmployee.role === 'Admin' ? 'bg-purple-100 text-purple-950 border-purple-300' : 'bg-blue-100 text-blue-950 border-blue-300'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                    x-text="viewingEmployee.role"
                                ></span>
                                <p class="text-[11px] text-black font-bold mt-1" x-text="`Status: ${viewingEmployee.status}`"></p>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl border border-slate-300 bg-white space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-black block pb-1 border-b border-slate-200">
                                Contact &amp; Account Details
                            </span>
                            <p class="text-black font-semibold">Email: <strong class="font-bold" x-text="viewingEmployee.email || 'N/A'"></strong></p>
                            <p class="text-black font-semibold">Phone: <strong class="font-bold" x-text="viewingEmployee.phone || 'N/A'"></strong></p>
                            <p class="text-black font-semibold">Registered: <strong class="font-bold" x-text="window.formatters.formatDate(viewingEmployee.createdAt)"></strong></p>
                        </div>

                        <div class="p-3 rounded-xl border border-slate-300 bg-white space-y-2">
                            <div class="flex items-center justify-between pb-1 border-b border-slate-200">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-black">
                                    Authorized Module Permissions
                                </span>
                                <template x-if="isAdmin && viewingEmployee.role !== 'Admin'">
                                    <span class="text-[10px] font-semibold text-[#1C9A58]">Click checkboxes to edit directly</span>
                                </template>
                            </div>

                            <div class="space-y-1.5 pt-1">
                                <template x-for="m in moduleList" :key="m.key">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 py-1.5 border-b border-slate-100 last:border-0">
                                        <span class="font-bold text-black text-xs" x-text="m.label"></span>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <template x-for="a in actionList" :key="a.key">
                                                <label
                                                    :class="(viewingEmployee.role === 'Admin' || viewPermissionsDraft?.[m.key]?.[a.key])
                                                        ? 'bg-emerald-100 text-emerald-950 border-emerald-300'
                                                        : 'bg-slate-100 text-neutral-500 border-slate-200'"
                                                    class="px-2 py-0.5 rounded border text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer select-none"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        :disabled="!isAdmin || viewingEmployee.role === 'Admin'"
                                                        :checked="viewingEmployee.role === 'Admin' || Boolean(viewPermissionsDraft?.[m.key]?.[a.key])"
                                                        @change="viewPermissionsDraft[m.key][a.key] = !viewPermissionsDraft[m.key][a.key]"
                                                        class="w-3 h-3 accent-[#1C9A58]"
                                                    />
                                                    <span x-text="a.label"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 sm:px-5 sm:py-3.5 bg-slate-50 border-t border-slate-200/80 flex items-center justify-end gap-2 shrink-0">
                        <button
                            type="button"
                            @click="viewingEmployee = null"
                            class="text-xs font-bold border border-slate-300 hover:border-black text-black px-4 py-2 rounded-lg cursor-pointer bg-white hover:bg-slate-100"
                        >
                            Close
                        </button>
                        <template x-if="isAdmin && viewingEmployee.role !== 'Admin'">
                            <button
                                type="button"
                                @click="saveViewingPermissions()"
                                :disabled="isSavingMatrix"
                                class="text-xs font-bold bg-[#1C9A58] hover:bg-[#158046] text-white px-4 py-2 rounded-lg cursor-pointer shadow-xs disabled:opacity-50"
                            >
                                <span x-text="isSavingMatrix ? 'Saving Matrix...' : 'Save Permissions'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        {{-- =========================================================================
             6. ADMIN CHANGE EMPLOYEE PASSWORD MODAL
             ========================================================================= --}}
        <template x-if="passwordTarget">
            <div
                @keydown.escape.window="passwordTarget = null"
                class="fixed inset-0 z-50 flex items-center justify-center p-3 overflow-y-auto"
            >
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="passwordTarget = null"></div>

                <div class="relative w-full max-w-[calc(100vw-24px)] sm:max-w-md max-h-[90dvh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-10">
                    <div class="flex items-start justify-between p-4 border-b border-slate-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-yellow-400 text-white flex items-center justify-center shrink-0">
                                <i data-lucide="lock" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-black leading-tight">Change Password</h2>
                                <p class="text-xs text-slate-600 font-semibold mt-0.5" x-text="`Set a new password for ${passwordTarget.name} (${passwordTarget.employeeId})`"></p>
                            </div>
                        </div>
                        <button type="button" @click="passwordTarget = null" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form @submit.prevent="submitPasswordReset()" autocomplete="off" class="p-4 space-y-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                                New Password <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    :type="showModalPassword ? 'text' : 'password'"
                                    name="staff_reset_passcode"
                                    autocomplete="new-password"
                                    readonly
                                    onfocus="this.removeAttribute('readonly')"
                                    x-model="newPasswordValue"
                                    placeholder="Minimum 4 characters"
                                    required
                                    class="w-full h-10 pl-3 pr-9 text-xs font-bold text-black bg-slate-50 focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                                />
                                <button type="button" @click="showModalPassword = !showModalPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-black cursor-pointer">
                                    <span x-show="!showModalPassword"><i data-lucide="eye" class="w-4 h-4"></i></span>
                                    <span x-cloak x-show="showModalPassword"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button type="button" @click="passwordTarget = null" class="text-xs font-bold border border-slate-300 text-black px-4 py-2 rounded-lg bg-white hover:bg-slate-100 cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" :disabled="isSubmitting" class="text-xs font-bold bg-[#1C9A58] hover:bg-[#158046] text-white px-4 py-2 rounded-lg cursor-pointer disabled:opacity-50">
                                <span x-text="isSubmitting ? 'Updating...' : 'Update Password'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
@endsection
