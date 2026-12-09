@extends('layouts.app')

@section('title', 'Medicines Management')
@section('page_title', 'Medicines Management')

@section('content')
    <div
        x-data="medicinesManager(@js($medicines), @js($categories), @js($medicineTypes), @js($currentUserProfile))"
        class="space-y-3.5 font-sans pb-10"
    >
        {{-- =========================================================================
             1. COMPACT PAGE HEADER (Matches Medicine Counter)
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="min-w-0 flex-1">
                <h1 class="text-base sm:text-[17px] font-bold text-black tracking-tight leading-tight">
                    Medicines Management
                </h1>
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-1.5 sm:gap-2 mt-0.5 text-[11.5px] sm:text-xs text-black font-normal leading-snug">
                    <span class="sm:truncate">Catalog of registered brands, generic formulas, and stock levels</span>
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-[#1C9A58] border border-emerald-200 shrink-0"
                        x-text="`${medicines.length} Listed`"
                    >{{ count($medicines) }} Listed</span>
                </div>
            </div>

            @permission('medicines', 'add')
                <button
                    type="button"
                    @click="openAddModal()"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#1C9A58] hover:bg-[#158046] active:bg-[#0E6033] text-white font-bold text-xs shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap self-start sm:self-auto"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Add New Medicine</span>
                </button>
            @endpermission
        </div>

        {{-- =========================================================================
             2. COMPACT SINGLE-ROW SUMMARY KPI STRIP
             ========================================================================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-2.5">
            {{-- Total Medicines --}}
            <button
                type="button"
                @click="toggleStockFilter('all')"
                :class="stockFilter === 'all' ? 'border-emerald-400 ring-2 ring-emerald-200/80' : 'border-emerald-200 hover:border-emerald-300'"
                class="w-full text-left bg-gradient-to-br from-emerald-50 via-white to-teal-50/80 rounded-xl border px-3 py-2 shadow-xs flex items-center justify-between gap-2 transition-all cursor-pointer"
            >
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider truncate">Total Medicines</p>
                    <p class="text-base sm:text-lg font-extrabold text-black leading-tight tabular-nums" x-text="medicines.length">{{ count($medicines) }}</p>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-[#1C9A58] text-white shadow-xs flex items-center justify-center shrink-0">
                    <i data-lucide="pill" class="w-4 h-4 text-white"></i>
                </div>
            </button>

            {{-- Out of Stock --}}
            <button
                type="button"
                @click="toggleStockFilter('out_of_stock')"
                :class="stockFilter === 'out_of_stock' ? 'border-rose-400 ring-2 ring-rose-200/80' : 'border-rose-200 hover:border-rose-300'"
                class="w-full text-left bg-gradient-to-br from-rose-50 via-white to-red-50/80 rounded-xl border px-3 py-2 shadow-xs flex items-center justify-between gap-2 transition-all cursor-pointer"
            >
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-rose-800 uppercase tracking-wider truncate">Out of Stock</p>
                    <p
                        class="text-base sm:text-lg font-extrabold leading-tight tabular-nums"
                        :class="outOfStockCount > 0 ? 'text-rose-700' : 'text-black'"
                        x-text="outOfStockCount"
                    >0</p>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-rose-500 text-white shadow-xs flex items-center justify-center shrink-0">
                    <i data-lucide="package-x" class="w-4 h-4 text-white"></i>
                </div>
            </button>

            {{-- Expired / Near Expiry --}}
            <button
                type="button"
                @click="toggleStockFilter('expiring_or_expired')"
                :class="stockFilter === 'expiring_or_expired' ? 'border-amber-400 ring-2 ring-amber-200/80' : 'border-amber-200 hover:border-amber-300'"
                class="w-full text-left bg-gradient-to-br from-amber-50 via-white to-orange-50/80 rounded-xl border px-3 py-2 shadow-xs flex items-center justify-between gap-2 transition-all cursor-pointer"
            >
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider truncate">Expired / Near Expiry</p>
                    <p
                        class="text-base sm:text-lg font-extrabold leading-tight tabular-nums"
                        :class="expiredCount > 0 ? 'text-amber-700' : 'text-black'"
                        x-text="expiredCount"
                    >0</p>
                </div>
                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-amber-500 text-white shadow-xs flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-4 h-4 text-white"></i>
                </div>
            </button>
        </div>

        {{-- =========================================================================
             3. SINGLE-ROW CLEAN FILTER BAR (Matches Medicine Counter)
             ========================================================================= --}}
        <div class="bg-white rounded-xl border border-slate-300 shadow-xs p-2.5 sm:p-3">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2">
                {{-- Instant Search Input --}}
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        x-model="searchQuery"
                        @input="currentPage = 1"
                        placeholder="Search by medicine name, distributor, formula, or Medicine ID..."
                        class="w-full h-9 pl-9 pr-9 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 focus:border-[#1C9A58] text-black placeholder:text-slate-500 transition-all"
                    />
                    <button
                        x-cloak
                        x-show="searchQuery.length > 0"
                        type="button"
                        @click="searchQuery = ''; currentPage = 1"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-black hover:text-rose-600 cursor-pointer"
                        title="Clear search"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                {{-- Category Dropdown, Type Dropdown & View Switcher --}}
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                    <select
                        x-model="selectedCategory"
                        @change="currentPage = 1"
                        aria-label="Filter by Therapeutic Category"
                        class="w-full min-w-0 h-9 px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer sm:w-44"
                    >
                        <option value="All" x-text="'All Categories (' + categories.length + ')'">All Categories</option>
                        <template x-for="cat in categories" :key="cat">
                            <option :value="cat" x-text="cat"></option>
                        </template>
                    </select>

                    <select
                        x-model="selectedType"
                        @change="currentPage = 1"
                        aria-label="Filter by Dosage Type"
                        class="w-full min-w-0 h-9 px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer sm:w-36"
                    >
                        <option value="All">All Types</option>
                        <template x-for="dosageType in medicineTypes" :key="dosageType">
                            <option :value="dosageType" x-text="dosageType"></option>
                        </template>
                    </select>

                    {{-- View Mode Toggle (Table vs Cards) --}}
                    <div class="col-span-2 sm:col-span-1 flex items-center justify-end sm:justify-start">
                        <div class="inline-flex items-center bg-gray-100 p-0.5 rounded-lg border border-gray-200 shrink-0">
                            <button
                                type="button"
                                @click="viewMode = 'table'"
                                :class="viewMode === 'table' ? 'bg-white text-[#1C9A58] shadow-xs' : 'text-gray-500 hover:text-black'"
                                class="p-1.5 rounded-md transition-all cursor-pointer"
                                title="Table View"
                            >
                                <i data-lucide="list" class="w-4 h-4"></i>
                            </button>
                            <button
                                type="button"
                                @click="viewMode = 'cards'"
                                :class="viewMode === 'cards' ? 'bg-white text-[#1C9A58] shadow-xs' : 'text-gray-500 hover:text-black'"
                                class="p-1.5 rounded-md transition-all cursor-pointer"
                                title="Card Grid View"
                            >
                                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Active Filter Badges --}}
            <div
                x-cloak
                x-show="hasActiveFilters"
                class="flex items-center justify-between flex-wrap gap-2 mt-3 pt-3 border-t border-gray-100"
            >
                <div class="flex items-center gap-2 flex-wrap text-xs text-black font-semibold">
                    <span>Active Filters:</span>

                    <template x-if="searchQuery.trim() !== ''">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            <span>Search:</span>
                            <span x-text="`&quot;${searchQuery.trim()}&quot;`"></span>
                        </span>
                    </template>

                    <template x-if="selectedCategory !== 'All'">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-[#1C9A58] border border-emerald-200">
                            <span>Category:</span>
                            <span x-text="selectedCategory"></span>
                        </span>
                    </template>

                    <template x-if="selectedType !== 'All'">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            <span>Type:</span>
                            <span x-text="selectedType"></span>
                        </span>
                    </template>

                    <template x-if="stockFilter !== 'all'">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            <span>Status:</span>
                            <span x-text="stockFilter === 'out_of_stock' ? 'Out of Stock' : 'Expired / Near Expiry'"></span>
                        </span>
                    </template>

                    <span class="text-slate-400 text-[11px]" x-text="`(${filteredMedicines.length} matched)`"></span>
                </div>

                <button
                    type="button"
                    @click="clearFilters()"
                    class="text-xs font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 cursor-pointer"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    <span>Clear All</span>
                </button>
            </div>
        </div>

        {{-- =========================================================================
             4. MEDICINE TABLE & CARD GRID PARTIAL
             ========================================================================= --}}
        @include('medicines.partials.medicine-table')

        {{-- =========================================================================
             5. ADD / EDIT MEDICINE MODAL PARTIAL
             ========================================================================= --}}
        @include('medicines.partials.medicine-form-modal')

        {{-- =========================================================================
             6. MEDICINE DETAILS MODAL PARTIAL
             ========================================================================= --}}
        @include('medicines.partials.medicine-details-modal')
    </div>
@endsection
