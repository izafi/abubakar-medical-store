@extends('layouts.app')

@section('title', 'Inventory & Batch Management')
@section('page_title', 'Inventory & Stock Control')

@section('content')
    <div
        x-data="inventoryManager(
            @js($batches),
            @js($medicines),
            @js($categories),
            @js($stockHistory),
            @js($summary),
            @js($initialStatusFilter),
            @js($currentUserProfile)
        )"
        class="space-y-3.5 font-sans select-none"
    >
        {{-- =========================================================================
             1. COMPACT PAGE HEADER & PRIMARY ACTIONS
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="min-w-0 flex-1">
                <h1 class="text-lg sm:text-xl font-extrabold text-black tracking-tight leading-snug flex items-center gap-2">
                    <i data-lucide="boxes" class="w-5 h-5 text-[#1C9A58] shrink-0"></i>
                    <span>Inventory &amp; Batch Management</span>
                </h1>
                <p class="text-xs text-black font-medium leading-snug mt-0.5 sm:truncate">
                    Real-time batch-wise stock tracking, expiry safeguards, storage locations, and audit logs.
                </p>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0 w-full sm:w-auto">
                <button
                    type="button"
                    @click="openHistoryModal(null)"
                    class="flex-1 sm:flex-initial justify-center bg-white hover:bg-slate-50 text-black font-bold text-xs px-3 sm:px-3.5 py-2 rounded-xl border border-slate-200 shadow-2xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                >
                    <i data-lucide="history" class="w-3.5 h-3.5 text-black"></i>
                    <span x-text="`Stock Movement History (${stockHistory.length})`">Stock Movement History ({{ count($stockHistory) }})</span>
                </button>

                @permission('inventory', 'add')
                    <button
                        type="button"
                        @click="openAddBatchModal()"
                        class="flex-1 sm:flex-initial justify-center bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-xs px-3.5 sm:px-4 py-2 rounded-xl shadow-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Add New Batch</span>
                    </button>
                @endpermission
            </div>
        </div>

        {{-- =========================================================================
             2. TOP KPI SUMMARY STRIP (6 Single-Row Pastel Interactive Cards)
             ========================================================================= --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2.5">
            {{-- 1. Total Stock --}}
            <div
                @click="statusFilter = 'ALL'; expiryFilter = 'ALL'; currentPage = 1"
                :class="statusFilter === 'ALL' && expiryFilter === 'ALL' ? 'border-emerald-300 ring-1 ring-emerald-200' : 'border-emerald-200/80 hover:border-emerald-300'"
                class="px-3 py-2.5 rounded-xl border bg-emerald-50/40 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Total Stock</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-100/80 text-[#1C9A58] border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums" x-text="Number(summary.totalStock || 0).toLocaleString()">{{ number_format($summary['totalStock'] ?? 0) }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5" x-text="`Across ${summary.totalBatches} batch${summary.totalBatches === 1 ? '' : 'es'}`">Across {{ $summary['totalBatches'] ?? 0 }} batches</p>
                </div>
            </div>

            {{-- 2. Available Stock --}}
            <div
                @click="statusFilter = 'In Stock'; currentPage = 1"
                :class="statusFilter === 'In Stock' ? 'border-teal-400 ring-1 ring-teal-200' : 'border-teal-200/80 hover:border-teal-300'"
                class="px-3 py-2.5 rounded-xl border bg-teal-50/40 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Available Stock</span>
                    <div class="w-7 h-7 rounded-lg bg-teal-100/80 text-teal-600 border border-teal-200 flex items-center justify-center shrink-0">
                        <i data-lucide="package-check" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-lg sm:text-xl font-extrabold text-[#1C9A58] leading-tight tabular-nums" x-text="Number(summary.availableStock || 0).toLocaleString()">{{ number_format($summary['availableStock'] ?? 0) }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5">Sellable active units</p>
                </div>
            </div>

            {{-- 3. Low Stock --}}
            <div
                @click="statusFilter = 'Low Stock'; currentPage = 1"
                :class="statusFilter === 'Low Stock' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-amber-200/80 hover:border-amber-300'"
                class="px-3 py-2.5 rounded-xl border bg-amber-50/45 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Low Stock</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-100/80 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p
                        class="text-lg sm:text-xl font-extrabold leading-tight tabular-nums"
                        :class="Number(summary.lowStockCount) > 0 ? 'text-amber-700' : 'text-black'"
                        x-text="summary.lowStockCount"
                    >{{ $summary['lowStockCount'] ?? 0 }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5">Batches under limit</p>
                </div>
            </div>

            {{-- 4. Out of Stock --}}
            <div
                @click="statusFilter = 'Out of Stock'; currentPage = 1"
                :class="statusFilter === 'Out of Stock' ? 'border-slate-400 ring-1 ring-slate-200' : 'border-slate-200 hover:border-slate-300'"
                class="px-3 py-2.5 rounded-xl border bg-slate-50/70 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Out of Stock</span>
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center shrink-0">
                        <i data-lucide="package-x" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p
                        class="text-lg sm:text-xl font-extrabold leading-tight tabular-nums"
                        :class="Number(summary.outOfStockCount) > 0 ? 'text-rose-600' : 'text-black'"
                        x-text="summary.outOfStockCount"
                    >{{ $summary['outOfStockCount'] ?? 0 }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5">Depleted batches (0 qty)</p>
                </div>
            </div>

            {{-- 5. Near Expiry --}}
            <div
                @click="statusFilter = 'Near Expiry'; currentPage = 1"
                :class="statusFilter === 'Near Expiry' ? 'border-orange-400 ring-1 ring-orange-200' : 'border-orange-200/80 hover:border-orange-300'"
                class="px-3 py-2.5 rounded-xl border bg-orange-50/45 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Near Expiry</span>
                    <div class="w-7 h-7 rounded-lg bg-orange-100/80 text-orange-600 border border-orange-200 flex items-center justify-center shrink-0">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p
                        class="text-lg sm:text-xl font-extrabold leading-tight tabular-nums"
                        :class="Number(summary.nearExpiryCount) > 0 ? 'text-orange-700' : 'text-black'"
                        x-text="summary.nearExpiryCount"
                    >{{ $summary['nearExpiryCount'] ?? 0 }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5">Within {{ $storeSettings->near_expiry_days ?? 90 }} days</p>
                </div>
            </div>

            {{-- 6. Expired Stock --}}
            <div
                @click="statusFilter = 'Expired'; currentPage = 1"
                :class="statusFilter === 'Expired' ? 'border-rose-400 ring-1 ring-rose-200' : 'border-rose-200/80 hover:border-rose-300'"
                class="px-3 py-2.5 rounded-xl border bg-rose-50/45 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Expired Stock</span>
                    <div class="w-7 h-7 rounded-lg bg-rose-100/80 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p
                        class="text-lg sm:text-xl font-extrabold leading-tight tabular-nums"
                        :class="Number(summary.expiredStockCount) > 0 ? 'text-rose-600' : 'text-black'"
                        x-text="summary.expiredStockCount"
                    >{{ $summary['expiredStockCount'] ?? 0 }}</p>
                    <p class="text-[10px] text-black font-semibold truncate mt-0.5" x-text="`${summary.expiredUnits || 0} units blocked`">{{ $summary['expiredUnits'] ?? 0 }} units blocked</p>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             3. CRITICAL EXPIRY & NEAR-EXPIRY ALERT BANNERS (Only shown when > 0)
             ========================================================================= --}}
        <div
            x-cloak
            x-show="Number(summary.expiredStockCount) > 0"
            class="p-3 rounded-xl bg-rose-50/90 border border-rose-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-rose-950 shadow-2xs"
        >
            <div class="flex items-center gap-2.5">
                <span class="p-1.5 rounded-lg bg-rose-100 text-rose-800 border border-rose-200 shrink-0">
                    <i data-lucide="shield-alert" class="w-4 h-4"></i>
                </span>
                <div>
                    <h4
                        class="font-bold text-xs text-black"
                        x-text="`Expired Stock Warning (${summary.expiredStockCount} batch${summary.expiredStockCount === 1 ? '' : 'es'} • ${summary.expiredUnits} units)`"
                    ></h4>
                    <p class="text-[11px] text-black font-medium mt-0.5">
                        Expired medicines are strictly blocked from sale in the POS system. Quarantine and discard immediately.
                    </p>
                </div>
            </div>
            <button
                type="button"
                @click="statusFilter = 'Expired'; currentPage = 1"
                class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition-colors cursor-pointer shrink-0 self-start sm:self-auto"
            >
                Review Expired
            </button>
        </div>

        <div
            x-cloak
            x-show="Number(summary.nearExpiryCount) > 0 && statusFilter !== 'Near Expiry'"
            class="p-2.5 rounded-xl bg-amber-50/90 border border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3 text-amber-950 shadow-2xs"
        >
            <div class="flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-amber-700 shrink-0"></i>
                <p class="text-xs text-black font-medium">
                    <strong class="font-bold text-black">Near-Expiry Alert:</strong>
                    <span x-text="`${summary.nearExpiryCount} batch${summary.nearExpiryCount === 1 ? '' : 'es'} will expire soon. Dispense first via FEFO counter station.`"></span>
                </p>
            </div>
            <button
                type="button"
                @click="statusFilter = 'Near Expiry'; currentPage = 1"
                class="text-xs font-bold text-amber-900 underline shrink-0 hover:text-black cursor-pointer"
            >
                Filter Near-Expiry
            </button>
        </div>

        {{-- =========================================================================
             4. SINGLE-ROW CLEAN FILTER BAR (Matches Reference)
             ========================================================================= --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-2.5 sm:p-3">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                {{-- Search Bar --}}
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        x-model="searchQuery"
                        @input="currentPage = 1"
                        placeholder="Search by batch number, medicine name, generic formula, rack, or supplier..."
                        class="w-full h-9 pl-9 pr-8 text-xs bg-white hover:bg-slate-50/50 focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 focus:border-[#1C9A58] text-black placeholder:text-slate-500 font-medium transition-all"
                    />
                    <button
                        x-cloak
                        x-show="searchQuery.length > 0"
                        type="button"
                        @click="searchQuery = ''; currentPage = 1"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-black hover:text-rose-600 cursor-pointer"
                        aria-label="Clear search"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                {{-- Stock Status Dropdown --}}
                <select
                    x-model="statusFilter"
                    @change="currentPage = 1"
                    aria-label="Filter by Stock Status"
                    class="w-full h-9 px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer lg:w-56"
                >
                    <option value="ALL" x-text="`All Stock Statuses (${batches.length})`">All Stock Statuses ({{ count($batches) }})</option>
                    <option value="In Stock" x-text="`In Stock (${statusTabCount('In Stock')})`">In Stock</option>
                    <option value="Low Stock" x-text="`Low Stock (${statusTabCount('Low Stock')})`">Low Stock</option>
                    <option value="Out of Stock" x-text="`Out of Stock (${statusTabCount('Out of Stock')})`">Out of Stock</option>
                    <option value="Near Expiry" x-text="`Near Expiry (${statusTabCount('Near Expiry')})`">Near Expiry</option>
                    <option value="Expired" x-text="`Expired (${statusTabCount('Expired')})`">Expired</option>
                </select>

                {{-- Expiry Window Dropdown --}}
                <select
                    x-model="expiryFilter"
                    @change="currentPage = 1"
                    aria-label="Filter by Expiry Window"
                    class="w-full h-9 px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer lg:w-52"
                >
                    <option value="ALL">All Expiry Windows</option>
                    <option value="NEXT_30_DAYS">Expires in next 30 days</option>
                    <option value="NEXT_90_DAYS">Expires in next 90 days</option>
                    <option value="HEALTHY">Valid (over 90 days)</option>
                    <option value="EXPIRED">Already Expired</option>
                </select>

                {{-- Reset Filters Button --}}
                <button
                    x-cloak
                    x-show="hasActiveFilters"
                    type="button"
                    @click="resetFilters()"
                    class="h-9 px-3 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs flex items-center justify-center gap-1 cursor-pointer shrink-0"
                >
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
            </div>
        </div>

        {{-- =========================================================================
             5. BATCH TABLE PARTIAL (Exact 8-Column Reference Design)
             ========================================================================= --}}
        @include('inventory.partials.batch-table')

        {{-- =========================================================================
             6. MODALS: BATCH FORM, STOCK ADJUST & STOCK AUDIT HISTORY
             ========================================================================= --}}
        @include('inventory.partials.batch-form-modal')
        @include('inventory.partials.stock-adjust-modal')
        @include('inventory.partials.stock-history-modal')
    </div>
@endsection
