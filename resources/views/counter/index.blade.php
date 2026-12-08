@extends('layouts.app')

@section('title', 'Medicine Counter')
@section('page_title', 'Medicine Counter')

@section('content')
    <div
        x-data="medicineCounterManager(
            @js($initialMedicines),
            @js($initialPagination),
            @js($categories),
            @js($medicineTypes),
            @js($currentUserProfile),
            @js($recentSales)
        )"
        class="space-y-3.5 font-sans pb-10"
    >
        {{-- =========================================================================
             1. CLEAN PAGE HEADER & PRIMARY ACTIONS
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="min-w-0 flex-1">
                <h1 class="text-base sm:text-[17px] font-bold text-black tracking-tight leading-tight">
                    Medicine Counter
                </h1>
                <p class="text-[11.5px] sm:text-xs text-black font-normal leading-snug mt-0.5 sm:whitespace-nowrap sm:truncate">
                    Fast pharmacy dispensing counter, stock availability, active customer bill, and instant checkout.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                {{-- Active POS Bill Pill (100% API-synced via /api/v1/pos/cart) --}}
                <a
                    href="{{ route('pos.index') }}"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-300/90 text-[#0F3A2C] font-bold text-xs shadow-2xs transition-colors whitespace-nowrap"
                >
                    <span class="relative flex items-center">
                        <i data-lucide="shopping-cart" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                        <span
                            x-cloak
                            x-show="$store.posCart.totalItems > 0"
                            class="absolute -top-2 -right-2 min-w-[15px] h-3.5 px-1 rounded-full bg-[#1C9A58] text-white text-[9px] font-black flex items-center justify-center"
                            x-text="$store.posCart.totalItems"
                        ></span>
                    </span>
                    <span>
                        Active Bill:
                        <strong class="font-mono" x-text="formatPrice($store.posCart.grandTotal)"></strong>
                    </span>
                    <i data-lucide="arrow-right" class="w-3 h-3 text-[#1C9A58]"></i>
                </a>

                @permission('medicines', 'add')
                    <a
                        href="{{ route('medicines.index') }}"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#1C9A58] hover:bg-[#158046] active:bg-[#0E6033] text-white font-bold text-xs shadow-xs transition-colors whitespace-nowrap"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Add New Medicine</span>
                    </a>
                @endpermission
            </div>
        </div>

        {{-- =========================================================================
             2. SINGLE-ROW CLEAN FILTER BAR CARD
             ========================================================================= --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-2.5 sm:p-3">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2">
                {{-- Smart Search Input --}}
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        x-model="searchQuery"
                        @input="onSearchInput()"
                        @keydown.enter.prevent="fetchCatalog(1)"
                        placeholder="Search by medicine name, distributor, formula, or Medicine ID..."
                        class="w-full h-9 pl-9 pr-10 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 focus:border-[#1C9A58] text-black placeholder:text-slate-500 transition-all"
                    />
                    <span
                        x-cloak
                        x-show="isLoading"
                        class="absolute right-9 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-[#1C9A58]"
                    >
                        Loading...
                    </span>
                    <button
                        x-cloak
                        x-show="searchQuery.length > 0"
                        type="button"
                        @click="searchQuery = ''; fetchCatalog(1)"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-black hover:text-rose-600 cursor-pointer"
                        title="Clear search"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{-- Category Dropdown, Type Dropdown & View Toggle --}}
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                    <select
                        x-model="selectedCategory"
                        @change="fetchCatalog(1)"
                        aria-label="Filter by Category"
                        class="w-full min-w-0 h-9 px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer sm:w-44"
                    >
                        <option value="All" x-text="'All Categories (' + categories.length + ')'">All Categories</option>
                        <template x-for="cat in categories" :key="cat">
                            <option :value="cat" x-text="cat"></option>
                        </template>
                    </select>

                    <select
                        x-model="selectedType"
                        @change="fetchCatalog(1)"
                        aria-label="Filter by Dosage Type"
                        class="w-full min-w-0 h-9 px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer sm:w-36"
                    >
                        <option value="All">All Types</option>
                        <template x-for="dosageType in medicineTypes" :key="dosageType">
                            <option :value="dosageType" x-text="dosageType"></option>
                        </template>
                    </select>

                    {{-- View Mode Toggle (List Table vs Cards Grid - Desktop/Tablet Only) --}}
                    <div class="hidden sm:flex items-center justify-start">
                        <div class="inline-flex items-center p-0.5 bg-slate-100 rounded-xl border border-slate-200">
                            <button
                                type="button"
                                @click="viewMode = 'table'"
                                :class="viewMode === 'table' ? 'bg-white text-[#1C9A58] shadow-2xs' : 'text-black hover:text-[#1C9A58]'"
                                class="p-2 rounded-lg transition-colors cursor-pointer"
                                title="Table View"
                            >
                                <i data-lucide="list" class="w-4 h-4"></i>
                            </button>
                            <button
                                type="button"
                                @click="viewMode = 'cards'"
                                :class="viewMode === 'cards' ? 'bg-white text-[#1C9A58] shadow-2xs' : 'text-black hover:text-[#1C9A58]'"
                                class="p-2 rounded-lg transition-colors cursor-pointer"
                                title="Card Grid View"
                            >
                                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             3. MEDICINE COUNTER CATALOG (TABLE VIEW DEFAULT + RESPONSIVE CARDS)
             ========================================================================= --}}
        {{-- Empty State --}}
        <div
            x-cloak
            x-show="medicines.length === 0 && !isLoading"
            class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-12 text-center"
        >
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-[#1C9A58] flex items-center justify-center mx-auto mb-3">
                <i data-lucide="inbox" class="w-6 h-6"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">No Medicines Found</h3>
            <p class="text-xs text-slate-500 mt-1">
                No active medicines match your current search or filter selection.
            </p>
            <button
                x-show="hasActiveFilters"
                type="button"
                @click="resetFilters()"
                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer"
            >
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                Reset Filters
            </button>
        </div>

        {{-- TABLE VIEW (Exact 1-to-1 Match with Reference Table Design, Zero Horizontal Scrollbar) --}}
        <div
            x-show="viewMode === 'table' && medicines.length > 0"
            class="w-full bg-white rounded-xl border border-slate-300 shadow-xs overflow-hidden"
        >
            {{-- Responsive Table (Horizontal scroll on mobile < lg, zero scrollbar on desktop >= lg) --}}
            <div class="w-full overflow-x-auto lg:overflow-x-hidden">
                <table class="w-full min-w-[820px] lg:min-w-full text-left border-collapse table-auto">
                    <thead>
                        <tr class="bg-slate-100/90 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider select-none">
                            {{-- 1. Name --}}
                            <th @click="toggleSort('name')" class="py-2 px-2.5 cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                                <div class="flex items-center gap-1 text-black font-bold">
                                    <span>Name</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'name' ? 'text-[#1C9A58]' : 'text-black'"></i>
                                </div>
                            </th>

                            {{-- 2. Generic / Formula (Combined Single Column) --}}
                            <th @click="toggleSort('generic_name')" class="py-2 px-2 cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                                <div class="flex items-center gap-1 text-black font-bold">
                                    <span>Generic / Formula</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'generic_name' ? 'text-[#1C9A58]' : 'text-black'"></i>
                                </div>
                            </th>

                            {{-- 4. Strength --}}
                            <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">
                                <span>Strength</span>
                            </th>

                            {{-- 5. Type --}}
                            <th @click="toggleSort('type')" class="py-2 px-1 text-center cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1 text-black font-bold">
                                    <span>Type</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'type' ? 'text-[#1C9A58]' : 'text-black'"></i>
                                </div>
                            </th>

                            {{-- 6. Price --}}
                            <th @click="toggleSort('selling_price')" class="py-2 px-2 text-right cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1 text-black font-bold">
                                    <span>Price</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'selling_price' ? 'text-[#1C9A58]' : 'text-black'"></i>
                                </div>
                            </th>

                            {{-- 7. Available Stock --}}
                            <th @click="toggleSort('stock')" class="py-2 px-1.5 text-center cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1 text-black font-bold">
                                    <span>Stock</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'stock' ? 'text-[#1C9A58]' : 'text-black'"></i>
                                </div>
                            </th>

                            {{-- 8. Rack --}}
                            <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">
                                <span>Rack</span>
                            </th>

                            {{-- 9. Shelf --}}
                            <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">
                                <span>Shelf</span>
                            </th>

                            {{-- 10. Actions --}}
                            <th class="py-2 px-2 text-right text-black font-bold whitespace-nowrap">
                                <span>Actions</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 text-xs bg-white">
                        <template x-for="med in medicines" :key="med.medicineId || med.id">
                            <tr class="hover:bg-slate-50 transition-colors">
                                {{-- 1. Name --}}
                                <td class="py-2 px-2.5">
                                    <div>
                                        <p
                                            @click="openDetails(med)"
                                            class="font-bold text-black text-xs leading-tight hover:text-[#1C9A58] transition-colors cursor-pointer"
                                            title="Click to view details"
                                            x-text="med.name"
                                        ></p>
                                        <p
                                            class="text-[11px] text-black font-semibold leading-tight mt-0.5 truncate max-w-[130px]"
                                            :title="med.brand || 'Standard'"
                                            x-text="med.brand || 'Standard'"
                                        ></p>
                                    </div>
                                </td>

                                {{-- 2. Generic / Formula (Combined Single Column) --}}
                                <td class="py-2 px-2 max-w-[170px]">
                                    <div class="text-[11px] font-bold text-black truncate" :title="med.genericName || med.formula || '—'" x-text="med.genericName || med.formula || '—'"></div>
                                    <template x-if="med.formula && med.genericName && med.formula.trim().toLowerCase() !== med.genericName.trim().toLowerCase()">
                                        <div class="text-[10px] font-medium text-slate-600 truncate" :title="med.formula" x-text="med.formula"></div>
                                    </template>
                                </td>

                                {{-- 4. Strength --}}
                                <td class="py-2 px-1 text-center whitespace-nowrap">
                                    <span
                                        class="text-[10px] font-mono font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300"
                                        x-text="med.strength || 'N/A'"
                                    ></span>
                                </td>

                                {{-- 5. Type --}}
                                <td class="py-2 px-1 text-center whitespace-nowrap">
                                    <span
                                        class="text-[10px] font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300"
                                        x-text="med.type || 'Tablet'"
                                    ></span>
                                </td>

                                {{-- 6. Price (Without Rs.) --}}
                                <td class="py-2 px-2 text-right font-extrabold text-[#1C9A58] text-xs whitespace-nowrap tabular-nums" x-text="formatAmountOnly(activeBatchFor(med)?.sellingPrice ?? med.sellingPrice)"></td>

                                {{-- 7. Available Stock --}}
                                <td class="py-2 px-1.5 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                        :class="stockBadgeClass(med)"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="stockDotClass(med)"></span>
                                        <span x-text="med.availableQuantity > 0 ? (med.availableQuantity + ' units') : 'Out of Stock'"></span>
                                    </span>
                                </td>

                                {{-- 8. Rack --}}
                                <td class="py-2 px-1 text-center font-mono text-xs font-bold text-black whitespace-nowrap" x-text="shortRack(activeBatchFor(med)?.rack || med.rack)"></td>

                                {{-- 9. Shelf --}}
                                <td class="py-2 px-1 text-center font-mono text-xs font-bold text-black whitespace-nowrap" x-text="shortShelf(activeBatchFor(med)?.shelf || med.shelf)"></td>

                                {{-- 10. Actions --}}
                                <td class="py-2 px-2 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1">
                                        {{-- Primary Add to Sale Cart Button - Icon Only --}}
                                        <button
                                            type="button"
                                            @click="quickAddToCart(med)"
                                            :disabled="med.availableQuantity <= 0"
                                            :title="med.availableQuantity > 0 ? 'Add to Active Sale Bill' : 'Out of Stock'"
                                            class="w-7 h-7 flex items-center justify-center rounded-md shadow-2xs transition-colors cursor-pointer shrink-0 bg-[#1C9A58] hover:bg-[#158046] disabled:bg-slate-200 disabled:text-black text-white border border-emerald-600 disabled:border-slate-300 disabled:cursor-not-allowed"
                                        >
                                            <i data-lucide="plus" class="w-4 h-4"></i>
                                        </button>

                                        {{-- View Details --}}
                                        <button
                                            type="button"
                                            @click="openDetails(med)"
                                            title="View Details"
                                            class="w-7 h-7 flex items-center justify-center text-black hover:text-[#1C9A58] hover:bg-emerald-50 rounded-md transition-colors cursor-pointer shrink-0"
                                        >
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </button>

                                        {{-- Edit Medicine --}}
                                        @permission('medicines', 'edit')
                                            <button
                                                type="button"
                                                @click="$store.quickMedicineModal.openEdit(med, categories)"
                                                title="Edit Medicine"
                                                class="w-7 h-7 flex items-center justify-center text-black hover:text-blue-700 hover:bg-blue-50 rounded-md transition-colors cursor-pointer shrink-0"
                                            >
                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endpermission

                                        {{-- Delete Medicine --}}
                                        @admin
                                            <button
                                                type="button"
                                                @click="deleteMedicine(med)"
                                                title="Delete Medicine"
                                                class="w-7 h-7 flex items-center justify-center text-black hover:text-rose-700 hover:bg-rose-50 rounded-md transition-colors cursor-pointer shrink-0"
                                            >
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endadmin
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Table Footer: Showing X to Y of Z + Per Page + Prev/Next --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-3 sm:px-4 py-2.5 bg-slate-50 border-t border-slate-300 text-xs text-black font-semibold">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 sm:gap-3 text-center sm:text-left">
                    <span>
                        Showing <strong class="font-bold text-black" x-text="showingFrom"></strong>
                        to <strong class="font-bold text-black" x-text="showingTo"></strong>
                        of <strong class="font-bold text-black" x-text="pagination.total || 0"></strong> items
                    </span>

                    <div class="flex items-center gap-1.5">
                        <span class="text-black font-bold text-xs">Show</span>
                        <select
                            :value="pagination.limit || 30"
                            @change="changeLimit($event.target.value)"
                            class="bg-white border border-slate-300 rounded px-2 py-0.5 text-xs text-black font-bold focus:outline-none focus:border-black cursor-pointer"
                        >
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="50">50</option>
                        </select>
                        <span class="text-black font-bold text-xs">per page</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-auto">
                    <button
                        type="button"
                        @click="fetchCatalog(pagination.page - 1)"
                        :disabled="!pagination.hasPrevPage || isLoading"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-black disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                        <span>Prev</span>
                    </button>

                    <span class="px-1.5 font-bold text-black">
                        Page <strong x-text="pagination.page || 1"></strong> of <strong x-text="pagination.pages || 1"></strong>
                    </span>

                    <button
                        type="button"
                        @click="fetchCatalog(pagination.page + 1)"
                        :disabled="!pagination.hasNextPage || isLoading"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-black disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span>Next</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- CARD GRID VIEW (Optional Toggle) --}}
        <div
            x-cloak
            x-show="viewMode === 'cards' && medicines.length > 0"
            class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"
        >
            <template x-for="med in medicines" :key="'card-' + (med.medicineId || med.id)">
                @include('counter.partials.medicine-card')
            </template>
        </div>

        {{-- =========================================================================
             4. RECENT COUNTER MEDICINE SALES CARD
             ========================================================================= --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200/80 text-[#1C9A58] flex items-center justify-center shrink-0">
                        <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                    </span>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                        Recent Counter Medicine Sales
                    </h2>
                </div>

                <a
                    href="{{ route('sales.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-bold text-[#1C9A58] hover:text-[#158046] whitespace-nowrap"
                >
                    <span>View All Sales Invoices</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            {{-- Empty State --}}
            <template x-if="!recentSales || recentSales.length === 0">
                <div class="py-8 text-center text-xs text-slate-400">
                    No recent counter sales recorded yet.
                </div>
            </template>

            {{-- Responsive Table (Horizontal scroll on mobile < lg, zero scrollbar on desktop >= lg) --}}
            <div class="w-full overflow-x-auto lg:overflow-x-hidden">
                <template x-if="recentSales && recentSales.length > 0">
                    <table class="w-full min-w-[740px] lg:min-w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 pl-5 pr-3">Invoice #</th>
                                <th class="py-3 px-3">Date &amp; Time</th>
                                <th class="py-3 px-3">Customer</th>
                                <th class="py-3 px-3">Medicines Dispensed</th>
                                <th class="py-3 px-3 text-center">Payment</th>
                                <th class="py-3 px-3 text-right">Total Amount</th>
                                <th class="py-3 pl-3 pr-5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <template x-for="sale in recentSales" :key="sale.id || sale.invoiceNumber">
                                <tr
                                    @click="openInvoice(sale)"
                                    class="hover:bg-emerald-50/30 transition-colors cursor-pointer"
                                    title="Click to preview & print invoice"
                                >
                                    <td class="py-3.5 pl-5 pr-3 font-mono font-bold text-slate-900 whitespace-nowrap" x-text="sale.invoiceNumber"></td>
                                    <td class="py-3.5 px-3 text-slate-600 whitespace-nowrap" x-text="formatDateTime(sale.saleDateTime || sale.createdAt)"></td>
                                    <td class="py-3.5 px-3 font-bold text-slate-800 whitespace-nowrap" x-text="sale.patientName || 'Walk-in Customer'"></td>
                                    <td class="py-3.5 px-3 text-slate-700 max-w-xs truncate" x-text="summarizeDispensedItems(sale)"></td>
                                    <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-md border border-slate-200 bg-white font-semibold text-[11px] text-slate-700"
                                            x-text="sale.paymentMethod || 'Cash'"
                                        ></span>
                                    </td>
                                    <td class="py-3.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap" x-text="formatPrice(sale.finalAmount)"></td>
                                    <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-[#1C9A58] border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#1C9A58]"></span>
                                            <span x-text="sale.status || 'Completed'"></span>
                                        </span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </template>
            </div>
        </div>

        {{-- =========================================================================
             5. MEDICINE DETAILS POPUP (Unified Reference Design)
             ========================================================================= --}}
        @include('partials.medicine-details-popup', [
            'medVar' => 'detailMedicine',
            'closeFn' => 'closeDetails()',
            'editMode' => 'link',
        ])
    </div>
@endsection

@push('modals')
    @include('partials.invoice-modal')
@endpush
