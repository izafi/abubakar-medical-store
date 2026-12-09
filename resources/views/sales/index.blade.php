@extends('layouts.app')

@section('title', 'Sales History & Audit Logs')
@section('page_title', 'Sales History & Audit Logs')

@section('content')
    <div
        x-data="salesHistoryManager(
            @js($sales),
            @js($summary),
            @js($employees),
            @js($currentUserProfile)
        )"
        class="space-y-4 font-sans select-none"
    >
        {{-- =========================================================================
             1. PAGE HEADER & NEW DISPENSING SALE LINK
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="text-lg sm:text-xl font-bold text-black tracking-tight leading-snug flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="receipt" class="w-4 h-4 text-[#1C9A58]"></i>
                    </span>
                    <span>Sales History &amp; Audit Logs</span>
                </h1>
                <p class="text-[13px] sm:text-sm text-black font-normal leading-normal mt-0.5">
                    Immutable financial records of all completed counter dispensing, prescription sales, and verified customer returns.
                </p>
            </div>

            @permission('sales', 'add')
                <a
                    href="{{ route('pos.index') }}"
                    class="bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-[13px] px-3.5 py-2 rounded-xl shadow-xs transition-colors inline-flex items-center gap-1.5 shrink-0 whitespace-nowrap self-start sm:self-auto"
                >
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>New Dispensing Sale</span>
                </a>
            @endpermission
        </div>

        {{-- =========================================================================
             2. SALES KPI SUMMARY STRIP (5 Responsive Cards)
             ========================================================================= --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-2.5 sm:gap-3">
            {{-- 1. Total Sales & Net Revenue --}}
            <div
                @click="resetFilters()"
                class="p-3 rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/70 via-white to-teal-50/30 hover:border-emerald-400 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-950 truncate">Total Sales</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center justify-center shrink-0">
                        <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-base sm:text-lg font-extrabold text-black tabular-nums" x-text="summary.totalSalesCount">{{ $summary['totalSalesCount'] }}</p>
                    <p class="text-[10px] sm:text-[11px] text-[#1C9A58] font-bold truncate mt-0.5" x-text="formatPrice(summary.totalRevenue)"></p>
                </div>
            </div>

            {{-- 2. Today's Sales & Revenue --}}
            <div
                @click="dateRangeFilter = 'today'; currentPage = 1"
                :class="dateRangeFilter === 'today' ? 'border-teal-500 ring-2 ring-teal-200' : 'border-teal-200/90 hover:border-teal-400'"
                class="p-3 rounded-xl border bg-gradient-to-br from-teal-50/70 via-white to-emerald-50/30 shadow-2xs transition-all cursor-pointer flex flex-col justify-between gap-1.5"
            >
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-teal-950 truncate">Today's Revenue</span>
                    <div class="w-7 h-7 rounded-lg bg-teal-100 text-teal-800 border border-teal-300 flex items-center justify-center shrink-0">
                        <i data-lucide="banknote" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-base sm:text-lg font-extrabold text-[#1C9A58] tabular-nums truncate" x-text="formatPrice(summary.todayRevenue)"></p>
                    <p class="text-[10px] sm:text-[11px] text-black font-semibold truncate mt-0.5" x-text="`${summary.todaySalesCount} invoice${summary.todaySalesCount === 1 ? '' : 's'} today`"></p>
                </div>
            </div>

            {{-- 3. Total Discounts Given --}}
            <div class="p-3 rounded-xl border border-amber-200/90 bg-gradient-to-br from-amber-50/70 via-white to-yellow-50/30 shadow-2xs flex flex-col justify-between gap-1.5">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-950 truncate">Total Discounts</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 border border-amber-300 flex items-center justify-center shrink-0">
                        <i data-lucide="percent" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-base sm:text-lg font-extrabold text-amber-950 tabular-nums truncate" x-text="formatPrice(summary.totalDiscountGiven)"></p>
                    <p class="text-[10px] sm:text-[11px] text-slate-700 font-semibold truncate mt-0.5">Customer savings granted</p>
                </div>
            </div>

            {{-- 4. Average Order Value --}}
            <div class="p-3 rounded-xl border border-blue-200/90 bg-gradient-to-br from-blue-50/70 via-white to-cyan-50/30 shadow-2xs flex flex-col justify-between gap-1.5">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-blue-950 truncate">Avg. Order Value</span>
                    <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-800 border border-blue-300 flex items-center justify-center shrink-0">
                        <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div>
                    <p class="text-base sm:text-lg font-extrabold text-black tabular-nums truncate" x-text="formatPrice(summary.averageOrderValue)"></p>
                    <p class="text-[10px] sm:text-[11px] text-slate-700 font-semibold truncate mt-0.5">Per completed invoice</p>
                </div>
            </div>

            {{-- 5. Payment Methods Breakdown --}}
            <div class="p-3 rounded-xl border border-indigo-200/90 bg-gradient-to-br from-indigo-50/70 via-white to-purple-50/30 shadow-2xs flex flex-col justify-between gap-1.5 col-span-2 md:col-span-1">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-950 truncate">Payment Methods</span>
                    <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800 border border-indigo-300 flex items-center justify-center shrink-0">
                        <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                    </div>
                </div>
                <div class="flex items-center flex-wrap gap-1 text-[10.5px] font-extrabold">
                    <button
                        type="button"
                        @click="paymentFilter = 'Cash'; currentPage = 1"
                        class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-900 border border-emerald-300 cursor-pointer"
                        x-text="`Cash: ${summary.paymentMethods?.cash ?? 0}`"
                    ></button>
                    <button
                        type="button"
                        @click="paymentFilter = 'Card'; currentPage = 1"
                        class="px-1.5 py-0.5 rounded-md bg-blue-100 text-blue-900 border border-blue-300 cursor-pointer"
                        x-text="`Card: ${summary.paymentMethods?.card ?? 0}`"
                    ></button>
                    <button
                        type="button"
                        @click="paymentFilter = 'EasyPaisa'; currentPage = 1"
                        class="px-1.5 py-0.5 rounded-md bg-teal-100 text-teal-900 border border-teal-300 cursor-pointer"
                        x-text="`EP: ${summary.paymentMethods?.easypaisa ?? 0}`"
                        title="EasyPaisa"
                    ></button>
                    <button
                        type="button"
                        @click="paymentFilter = 'JazzCash'; currentPage = 1"
                        class="px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-900 border border-rose-300 cursor-pointer"
                        x-text="`JC: ${summary.paymentMethods?.jazzcash ?? 0}`"
                        title="JazzCash"
                    ></button>
                    <button
                        type="button"
                        @click="paymentFilter = 'Bank Transfer'; currentPage = 1"
                        class="px-1.5 py-0.5 rounded-md bg-indigo-100 text-indigo-900 border border-indigo-300 cursor-pointer"
                        x-text="`Bank: ${summary.paymentMethods?.bankTransfer ?? 0}`"
                        title="Bank Transfer"
                    ></button>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             3. SEARCH & FILTER TOOLBAR
             ========================================================================= --}}
        <div class="bg-white rounded-xl border border-slate-300 shadow-xs p-3 space-y-2.5">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                {{-- Search Input --}}
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="text"
                        x-model="searchQuery"
                        @input="currentPage = 1"
                        placeholder="Search by invoice #, patient, doctor, medicine name, or batch #..."
                        class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 focus:border-[#1C9A58] text-black font-semibold"
                    />
                    <button
                        x-cloak
                        x-show="searchQuery.length > 0"
                        type="button"
                        @click="searchQuery = ''; currentPage = 1"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-black cursor-pointer"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                {{-- Filter Dropdowns --}}
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                    {{-- Date Range --}}
                    <select
                        x-model="dateRangeFilter"
                        @change="currentPage = 1"
                        aria-label="Filter by Date Range"
                        class="w-full min-w-0 sm:w-auto h-9 px-2.5 text-xs bg-slate-50 hover:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                    >
                        <option value="all">All Time</option>
                        <option value="today">Today</option>
                        <option value="week">Last 7 Days</option>
                        <option value="month">This Month</option>
                    </select>

                    {{-- Pharmacist Filter --}}
                    <select
                        x-model="employeeFilter"
                        @change="currentPage = 1"
                        aria-label="Filter by Pharmacist"
                        class="w-full min-w-0 sm:w-auto h-9 px-2.5 text-xs bg-slate-50 hover:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                    >
                        <option value="all">All Pharmacists</option>
                        <template x-for="emp in employees" :key="emp.id || emp.employeeId">
                            <option :value="emp.name" x-text="`${emp.name} (${emp.role})`"></option>
                        </template>
                    </select>

                    {{-- Payment Method --}}
                    <select
                        x-model="paymentFilter"
                        @change="currentPage = 1"
                        aria-label="Filter by Payment Method"
                        class="w-full min-w-0 sm:w-auto h-9 px-2.5 text-xs bg-slate-50 hover:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                    >
                        <option value="all">All Payments</option>
                        <option value="Cash">Cash Only</option>
                        <option value="Card">Card Only</option>
                        <option value="JazzCash">JazzCash</option>
                        <option value="EasyPaisa">EasyPaisa</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>

                    {{-- Sort Order Toggle --}}
                    <button
                        type="button"
                        @click="sortOrder = sortOrder === 'desc' ? 'asc' : 'desc'"
                        class="h-9 px-3 text-xs border border-slate-300 rounded-lg bg-slate-50 hover:bg-slate-100 flex items-center justify-center gap-1.5 font-bold text-black cursor-pointer"
                    >
                        <i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i>
                        <span x-text="sortOrder === 'desc' ? 'Newest' : 'Oldest'"></span>
                    </button>
                </div>
            </div>

            {{-- Quick Chips & Reset --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-[10px] font-bold text-black uppercase tracking-wider">Quick:</span>
                    <button
                        type="button"
                        @click="resetFilters()"
                        :class="!hasActiveFilters ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        All Invoices
                    </button>
                    <button
                        type="button"
                        @click="dateRangeFilter = 'today'; currentPage = 1"
                        :class="dateRangeFilter === 'today' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        Today's Sales
                    </button>
                    <button
                        type="button"
                        @click="paymentFilter = 'Cash'; currentPage = 1"
                        :class="paymentFilter === 'Cash' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        Cash Payments
                    </button>
                    <button
                        type="button"
                        @click="paymentFilter = 'Card'; currentPage = 1"
                        :class="paymentFilter === 'Card' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        Card Payments
                    </button>
                    <button
                        type="button"
                        @click="paymentFilter = 'EasyPaisa'; currentPage = 1"
                        :class="paymentFilter === 'EasyPaisa' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        EasyPaisa
                    </button>
                    <button
                        type="button"
                        @click="paymentFilter = 'JazzCash'; currentPage = 1"
                        :class="paymentFilter === 'JazzCash' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        JazzCash
                    </button>
                    <button
                        type="button"
                        @click="paymentFilter = 'Bank Transfer'; currentPage = 1"
                        :class="paymentFilter === 'Bank Transfer' ? 'bg-black text-white border-black' : 'bg-slate-50 text-black border-slate-300 hover:bg-slate-100'"
                        class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border cursor-pointer"
                    >
                        Bank Transfer
                    </button>
                </div>

                <button
                    x-cloak
                    x-show="hasActiveFilters"
                    type="button"
                    @click="resetFilters()"
                    class="text-xs text-rose-600 hover:underline font-bold flex items-center gap-1 cursor-pointer"
                >
                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                    <span>Reset Filters</span>
                </button>
            </div>
        </div>

        {{-- =========================================================================
             4. EXPANDABLE INVOICES TABLE
             ========================================================================= --}}
        <div class="w-full bg-white rounded-xl border border-slate-300 shadow-xs overflow-hidden">
            {{-- Responsive Table (Horizontal scroll on mobile < lg) --}}
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[840px] text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/90 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider">
                            <th class="py-2.5 px-3 w-8"></th>
                            <th class="py-2.5 px-3 whitespace-nowrap">
                                <button type="button" @click="toggleSort('invoiceNumber')" class="inline-flex items-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                                    <span>Invoice &amp; Time</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3"></i>
                                </button>
                            </th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Patient &amp; Doctor</th>
                            <th class="py-2.5 px-3">Medicines Dispensed</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">
                                <button type="button" @click="toggleSort('finalAmount')" class="inline-flex items-center justify-end gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                                    <span>Net Total</span>
                                    <i data-lucide="arrow-up-down" class="w-3 h-3"></i>
                                </button>
                            </th>
                            <th class="py-2.5 px-2.5 text-center whitespace-nowrap">Payment</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Pharmacist</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>

                    <tbody x-show="paginatedSales.length === 0" class="bg-white">
                        <tr>
                            <td colspan="8" class="py-12 text-center text-black">
                                <i data-lucide="receipt" class="w-8 h-8 mx-auto mb-2 text-slate-400"></i>
                                <p class="font-bold text-sm">No sales invoices found</p>
                                <p class="text-xs text-slate-600 mt-0.5">Try clearing active filters or complete a new POS checkout.</p>
                            </td>
                        </tr>
                    </tbody>

                    <template x-for="sale in paginatedSales" :key="sale.id || sale.invoiceNumber">
                        <tbody class="divide-y divide-slate-100 bg-white border-t border-slate-200">
                            <tr class="hover:bg-slate-50 transition-colors">
                                    {{-- Expand Toggle --}}
                                    <td class="py-2.5 px-2.5 text-center">
                                        <button
                                            type="button"
                                            @click="toggleExpand(sale.invoiceNumber)"
                                            class="w-6 h-6 rounded-md border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-300 text-black flex items-center justify-center cursor-pointer"
                                            title="Expand invoice line items"
                                        >
                                            <span class="font-mono font-black text-xs" x-text="expandedInvoice === sale.invoiceNumber ? '−' : '+'"></span>
                                        </button>
                                    </td>

                                    {{-- Invoice & Timestamp --}}
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="viewInvoice(sale)"
                                            class="font-mono font-bold text-[#1C9A58] hover:underline text-xs cursor-pointer block"
                                            x-text="sale.invoiceNumber"
                                        ></button>
                                        <span class="text-[11px] text-slate-500 font-medium" x-text="formatDateTimeLabel(sale.saleDateTime || sale.date)"></span>
                                    </td>

                                    {{-- Patient & Doctor --}}
                                    <td class="py-2.5 px-3">
                                        <p class="font-bold text-black truncate max-w-[160px]" x-text="sale.patientName || 'Walk-in Customer'"></p>
                                        <p class="text-[11px] text-slate-600 font-semibold truncate max-w-[160px]" x-text="sale.doctorName || 'Self / Counter'"></p>
                                    </td>

                                    {{-- Medicines Summary --}}
                                    <td class="py-2.5 px-3">
                                        <p class="font-bold text-black truncate max-w-[220px]" x-text="saleItemsSummary(sale)"></p>
                                        <p class="text-[11px] text-slate-500 font-medium" x-text="`${(sale.items || []).length} item${(sale.items || []).length === 1 ? '' : 's'} • ${saleTotalUnits(sale)} units`"></p>
                                    </td>

                                    {{-- Total Amount --}}
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        <span class="font-mono font-black text-sm text-black block" x-text="formatPrice(sale.finalAmount ?? sale.grandTotal)"></span>
                                        <span
                                            x-show="Number(sale.totalDiscount ?? sale.discountAmount) > 0"
                                            class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200 inline-block"
                                            x-text="`Saved ${formatPrice(sale.totalDiscount ?? sale.discountAmount)}`"
                                        ></span>
                                    </td>

                                    {{-- Payment Badge --}}
                                    <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                            :class="sale.paymentMethod === 'Card'
                                                ? 'bg-blue-100 text-blue-950 border-blue-300'
                                                : sale.paymentMethod === 'JazzCash'
                                                    ? 'bg-rose-100 text-rose-950 border-rose-300'
                                                    : sale.paymentMethod === 'EasyPaisa'
                                                        ? 'bg-teal-100 text-teal-950 border-teal-300'
                                                        : sale.paymentMethod === 'Bank Transfer'
                                                            ? 'bg-indigo-100 text-indigo-950 border-indigo-300'
                                                            : 'bg-emerald-100 text-emerald-950 border-emerald-300'"
                                            x-text="sale.paymentMethod || 'Cash'"
                                        ></span>
                                    </td>

                                    {{-- Pharmacist --}}
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <p class="font-bold text-black" x-text="sale.employeeName || 'Staff'"></p>
                                        <p class="text-[10px] text-slate-500 font-mono" x-text="sale.employeeId || ''"></p>
                                    </td>

                                    {{-- Actions: View, Print, Customer Return --}}
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <button
                                                type="button"
                                                @click="viewInvoice(sale)"
                                                class="h-7 px-2 rounded-md border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50 text-slate-700 hover:text-[#1C9A58] font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer"
                                                title="View Invoice"
                                            >
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                <span>View</span>
                                            </button>

                                            <button
                                                type="button"
                                                @click="printInvoice(sale)"
                                                class="w-7 h-7 rounded-md border border-slate-200 hover:border-slate-400 hover:bg-slate-100 text-slate-700 flex items-center justify-center cursor-pointer"
                                                title="Print Receipt"
                                            >
                                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                            </button>

                                            @permission('sales', 'add')
                                                <button
                                                    type="button"
                                                    @click="openReturnModal(sale)"
                                                    class="h-7 px-2 rounded-md border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer"
                                                    title="Process Customer Return"
                                                >
                                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                                    <span>Return</span>
                                                </button>
                                            @endpermission
                                        </div>
                                    </td>
                                </tr>

                                {{-- Expandable Itemized Details Row --}}
                                <tr x-cloak x-show="expandedInvoice === sale.invoiceNumber" class="bg-slate-50/80">
                                    <td colspan="8" class="px-4 py-3">
                                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                            <div class="px-3 py-2 bg-slate-100/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-1.5 text-[11px]">
                                                <span class="font-extrabold text-black uppercase tracking-wider">
                                                    Line Items for <span class="font-mono text-[#1C9A58]" x-text="sale.invoiceNumber"></span>
                                                </span>
                                                <span class="text-slate-600 font-semibold" x-text="`Rx Ref: ${sale.prescriptionRef || 'N/A'} • ${sale.prescription || 'Counter dispensing'}`"></span>
                                            </div>
                                            <table class="w-full text-left text-xs">
                                                <thead>
                                                    <tr class="border-b border-slate-200 text-[10px] font-bold text-slate-600 uppercase">
                                                        <th class="py-1.5 px-3">Medicine</th>
                                                        <th class="py-1.5 px-3">Batch #</th>
                                                        <th class="py-1.5 px-3 text-center">Qty</th>
                                                        <th class="py-1.5 px-3 text-right">Unit Price</th>
                                                        <th class="py-1.5 px-3 text-right">Discount</th>
                                                        <th class="py-1.5 px-3 text-right">Total</th>
                                                        @permission('sales', 'add')
                                                            <th class="py-1.5 px-3 text-right">Return</th>
                                                        @endpermission
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <template x-for="(it, idx) in (sale.items || [])" :key="idx">
                                                        <tr>
                                                            <td class="py-1.5 px-3 font-bold text-black">
                                                                <span x-text="it.medicineName"></span>
                                                                <span class="text-[10px] text-slate-500 ml-1" x-text="it.strength"></span>
                                                            </td>
                                                            <td class="py-1.5 px-3 font-mono text-slate-700" x-text="it.batchNumber"></td>
                                                            <td class="py-1.5 px-3 text-center font-bold text-black" x-text="it.quantity"></td>
                                                            <td class="py-1.5 px-3 text-right font-mono" x-text="formatPrice(it.unitPrice)"></td>
                                                            <td class="py-1.5 px-3 text-right font-mono text-emerald-700" x-text="Number(it.discountAmount) > 0 ? `-${formatPrice(it.discountAmount)}` : '-'"></td>
                                                            <td class="py-1.5 px-3 text-right font-mono font-bold text-black" x-text="formatPrice(it.total ?? it.finalTotal)"></td>
                                                            @permission('sales', 'add')
                                                                <td class="py-1.5 px-3 text-right">
                                                                    <button
                                                                        type="button"
                                                                        @click="openReturnModal(sale, it)"
                                                                        class="px-2 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-[10px] cursor-pointer"
                                                                    >
                                                                        Return Item
                                                                    </button>
                                                                </td>
                                                            @endpermission
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </template>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <div class="px-4 py-2.5 border-t border-slate-300 bg-slate-50 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs font-semibold text-black">
                <span x-text="`Showing ${paginationStart} to ${paginationEnd} of ${filteredSales.length} invoices`"></span>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <select
                        x-model.number="pageSize"
                        @change="currentPage = 1"
                        class="h-7 px-2 bg-white border border-slate-300 rounded text-xs font-bold text-black cursor-pointer"
                    >
                        <option :value="10">10 / page</option>
                        <option :value="25">25 / page</option>
                        <option :value="50">50 / page</option>
                    </select>
                    <button
                        type="button"
                        @click="if (currentPage > 1) currentPage--"
                        :disabled="currentPage <= 1"
                        class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer font-bold"
                    >Prev</button>
                    <span class="font-bold" x-text="`Page ${currentPage} of ${totalPages}`"></span>
                    <button
                        type="button"
                        @click="if (currentPage < totalPages) currentPage++"
                        :disabled="currentPage >= totalPages"
                        class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer font-bold"
                    >Next</button>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             5. CUSTOMER RETURN MODAL (POST /api/v1/sales/return-item)
             ========================================================================= --}}
        <div
            x-cloak
            x-show="showReturnModal && returnTargetSale"
            @keydown.escape.window="if (showReturnModal && !isReturning) closeReturnModal()"
            class="fixed inset-0 z-50 flex items-center justify-center p-3 bg-black/55 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                @click.outside="if (!isReturning) closeReturnModal()"
                class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-lg max-h-[88dvh] flex flex-col overflow-hidden"
            >
                <div class="bg-[#0F3A2C] px-3.5 sm:px-5 py-3 sm:py-3.5 text-white flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <i data-lucide="rotate-ccw" class="w-4 h-4 text-amber-300 shrink-0"></i>
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold truncate">Process Customer Item Return</h3>
                            <p class="text-[11px] text-emerald-200 truncate" x-text="`Invoice #${returnTargetSale?.invoiceNumber || ''} • Restores batch stock & logs audit`"></p>
                        </div>
                    </div>
                    <button type="button" @click="closeReturnModal()" :disabled="isReturning" class="p-1 rounded-lg text-white/70 hover:text-white cursor-pointer shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form @submit.prevent="submitCustomerReturn()" class="p-3.5 sm:p-5 overflow-y-auto overflow-x-hidden flex-1 space-y-3.5 text-xs">
                    {{-- Select Line Item --}}
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1">
                            Select Medicine Item to Return <span class="text-rose-600">*</span>
                        </label>
                        <select
                            x-model="returnForm.selectedBatchNumber"
                            @change="onSelectReturnItem($event.target.value)"
                            class="w-full h-9 px-3 bg-white border border-slate-300 rounded-lg font-bold text-black focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                        >
                            <template x-for="it in (returnTargetSale?.items || [])" :key="it.batchNumber + '-' + it.medicineName">
                                <option
                                    :value="it.batchNumber"
                                    x-text="`${it.medicineName} (Batch: ${it.batchNumber}) — Sold: ${it.quantity} units`"
                                ></option>
                            </template>
                        </select>
                    </div>

                    {{-- Return Quantity --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1">
                                Return Quantity <span class="text-rose-600">*</span>
                            </label>
                            <input
                                type="number"
                                min="1"
                                :max="returnMaxQty"
                                x-model.number="returnForm.quantity"
                                class="w-full h-9 px-3 bg-white border border-slate-300 rounded-lg font-extrabold text-black focus:outline-none focus:border-[#1C9A58]"
                            />
                            <p class="text-[10px] text-slate-500 font-semibold mt-0.5" x-text="`Max returnable: ${returnMaxQty} unit(s)`"></p>
                        </div>

                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-col justify-center">
                            <span class="text-[10px] font-bold uppercase text-amber-900">Return Scope</span>
                            <span
                                class="text-xs font-extrabold text-black mt-0.5"
                                x-text="Number(returnForm.quantity) >= returnMaxQty ? 'Full Item Return' : 'Partial Return'"
                            ></span>
                        </div>
                    </div>

                    {{-- Return Reason --}}
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1">
                            Return Reason (Audit Trail) <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="returnForm.reason"
                            required
                            placeholder="e.g., Customer returned unused unopened strips"
                            class="w-full h-9 px-3 bg-white border border-slate-300 rounded-lg font-semibold text-black focus:outline-none focus:border-[#1C9A58]"
                        />
                    </div>

                    <div x-cloak x-show="returnError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-semibold" x-text="returnError"></div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            @click="closeReturnModal()"
                            :disabled="isReturning"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isReturning"
                            class="px-4 py-2 rounded-xl bg-[#1C9A58] hover:bg-[#0F3A2C] text-white font-bold disabled:opacity-60 cursor-pointer"
                        >
                            <span x-text="isReturning ? 'Processing Return...' : 'Confirm Return to Stock'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Reusable Printable Invoice Modal --}}
        @push('modals')
            @include('partials.invoice-modal')
        @endpush
    </div>
@endsection
