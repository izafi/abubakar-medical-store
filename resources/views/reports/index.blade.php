@extends('layouts.app')

@section('title', 'Financial Reports')
@section('page_title', 'Financial Reports')

@section('content')
<div
    x-data="reportsManager(@js($initialSalesReport), @js($employees), @js($categories))"
    class="space-y-3.5 font-sans select-none pb-8"
>
    {{-- =========================================================================
         PRINT-ONLY OFFICIAL REPORT HEADER
         ========================================================================= --}}
    <div class="hidden print:block border-b-2 border-slate-800 pb-4 mb-6">
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-12 h-12 object-contain shrink-0">
                <div>
                    <h1 class="text-2xl font-bold text-black">{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}</h1>
                    <p class="text-xs text-black mt-0.5">{{ $storeSettings->address ?? '' }} • {{ $storeSettings->phone ?? '' }}</p>
                    @if(!empty($storeSettings->license_number))
                        <p class="text-xs text-black">License #: {{ $storeSettings->license_number }}</p>
                    @endif
                </div>
            </div>
            <div class="text-right">
                <p class="text-lg font-bold text-black" x-text="activeReport.name"></p>
                <p class="text-xs text-black">Filter: <span x-text="activeDateLabel"></span></p>
                <p class="text-xs text-black">Generated: {{ now()->format('M j, Y, h:i A') }}</p>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         1. COMPACT PAGE HEADER (Matches Reference 1-to-1)
         ========================================================================= --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 no-print">
        <div class="min-w-0 flex-1">
            <h1 class="text-lg sm:text-xl font-extrabold text-black tracking-tight leading-snug flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 text-[#1C9A58] flex items-center justify-center shrink-0">
                    <i data-lucide="file-bar-chart-2" class="w-4 h-4"></i>
                </span>
                <span>Pharmacy Reports &amp; Analytics</span>
            </h1>
            <p class="text-xs text-black font-medium leading-snug mt-0.5 sm:truncate">
                13 operational, financial, and inventory audit reports calculated in real time.
            </p>
        </div>

        <button
            type="button"
            @click="printReport()"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-black text-xs font-bold shadow-2xs transition cursor-pointer whitespace-nowrap self-start sm:self-auto"
        >
            <i data-lucide="printer" class="w-3.5 h-3.5 text-black"></i>
            <span>Print Active Report</span>
        </button>
    </div>

    {{-- =========================================================================
         2. 4-COLUMN PASTEL KPI STRIP (Matches Reference 1-to-1)
         ========================================================================= --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 no-print">
        {{-- 1. Gross Revenue --}}
        <div class="px-3 sm:px-4 py-3 rounded-xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/55 via-white to-teal-50/35 shadow-2xs flex flex-col justify-between gap-1.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Gross Revenue</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-100/75 text-[#1C9A58] border border-emerald-200 flex items-center justify-center shrink-0">
                    <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="font-mono text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums truncate" x-text="formatCurrency(lifetimeSummary.totalRevenue)">
                    Rs. {{ number_format((float) ($initialSalesReport['summary']['totalRevenue'] ?? 0), 2) }}
                </p>
                <p class="text-[10.5px] text-black font-medium mt-0.5">Lifetime sales revenue</p>
            </div>
        </div>

        {{-- 2. Invoices Audited --}}
        <div class="px-3 sm:px-4 py-3 rounded-xl border border-teal-200/80 bg-gradient-to-br from-teal-50/55 via-white to-emerald-50/30 shadow-2xs flex flex-col justify-between gap-1.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Invoices Audited</span>
                <div class="w-7 h-7 rounded-lg bg-teal-100/75 text-teal-600 border border-teal-200 flex items-center justify-center shrink-0">
                    <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums">
                    <span class="font-mono" x-text="formatNumber(lifetimeSummary.totalInvoices)">{{ number_format((int) ($initialSalesReport['summary']['totalInvoices'] ?? 0)) }}</span>
                    <span class="text-xs font-bold text-black ml-1">Invoices</span>
                </p>
                <p class="text-[10.5px] text-black font-medium mt-0.5">Billed transactions</p>
            </div>
        </div>

        {{-- 3. Units Dispensed --}}
        <div class="px-3 sm:px-4 py-3 rounded-xl border border-blue-200/80 bg-gradient-to-br from-blue-50/55 via-white to-sky-50/35 shadow-2xs flex flex-col justify-between gap-1.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Units Dispensed</span>
                <div class="w-7 h-7 rounded-lg bg-blue-100/75 text-blue-600 border border-blue-200 flex items-center justify-center shrink-0">
                    <i data-lucide="pill" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums">
                    <span class="font-mono" x-text="formatNumber(lifetimeSummary.totalUnitsSold)">{{ number_format((int) ($initialSalesReport['summary']['totalUnitsSold'] ?? 0)) }}</span>
                    <span class="text-xs font-bold text-black ml-1">Units</span>
                </p>
                <p class="text-[10.5px] text-black font-medium mt-0.5">Across sold batches</p>
            </div>
        </div>

        {{-- 4. Audit Registry --}}
        <div class="px-3 sm:px-4 py-3 rounded-xl border border-purple-200/80 bg-gradient-to-br from-purple-50/55 via-white to-violet-50/35 shadow-2xs flex flex-col justify-between gap-1.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Audit Registry</span>
                <div class="w-7 h-7 rounded-lg bg-purple-100/75 text-purple-600 border border-purple-200 flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums">
                    <span class="font-mono">13</span>
                    <span class="text-xs font-bold text-black ml-1">Reports</span>
                </p>
                <p class="text-[10.5px] text-black font-medium mt-0.5">Live automated queries</p>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         3. REPORT SELECTOR, TIME FILTER, SEARCH & CATEGORY PILLS
         ========================================================================= --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-3.5 sm:p-4 space-y-3 no-print">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-3">
            {{-- Select Pharmacy Report --}}
            <div class="md:col-span-2 lg:col-span-6">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-black mb-1">Select Pharmacy Report</label>
                <select
                    x-model="activeReportId"
                    @change="onReportChange()"
                    aria-label="Select Pharmacy Report"
                    class="w-full h-9 px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer"
                >
                    <template x-for="rep in filteredReportTypes" :key="rep.id">
                        <option :value="rep.id" x-text="rep.name"></option>
                    </template>
                </select>
            </div>

            {{-- Time Period Filter --}}
            <div class="lg:col-span-3">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-black mb-1">Time Period Filter</label>
                <select
                    x-model="dateRange"
                    @change="onDateRangeChange()"
                    aria-label="Time Period Filter"
                    class="w-full h-9 px-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer"
                >
                    <template x-for="preset in datePresets" :key="preset.value">
                        <option :value="preset.value" x-text="preset.label"></option>
                    </template>
                </select>
            </div>

            {{-- Search Within Report --}}
            <div class="lg:col-span-3">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-black mb-1">Search Within Report</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        x-model="searchQuery"
                        placeholder="Search rows..."
                        class="w-full h-9 pl-8 pr-7 bg-white hover:bg-slate-50/50 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-black placeholder:text-slate-500 focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15"
                    />
                    <button
                        x-cloak
                        x-show="searchQuery.length > 0"
                        type="button"
                        @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-black hover:text-rose-600 cursor-pointer"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Category Filter Pills --}}
        <div class="flex items-center gap-2 flex-wrap pt-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-black mr-0.5">Category:</span>

            <button
                type="button"
                @click="setCategoryFilter('all')"
                class="px-3 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer"
                :class="categoryFilter === 'all'
                    ? 'bg-black text-white border-black shadow-2xs'
                    : 'bg-slate-50 text-black border-slate-200 hover:bg-slate-100'"
                x-text="`All Reports (${reportTypes.length})`"
            >All Reports (13)</button>

            <button
                type="button"
                @click="setCategoryFilter('sales')"
                class="px-3 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer"
                :class="categoryFilter === 'sales'
                    ? 'bg-[#1C9A58] text-white border-[#1C9A58] shadow-2xs'
                    : 'bg-emerald-50/80 text-[#1C9A58] border-emerald-200 hover:bg-emerald-100/70'"
                x-text="`Sales & Financial (${salesReportsCount})`"
            >Sales &amp; Financial (6)</button>

            <button
                type="button"
                @click="setCategoryFilter('inventory')"
                class="px-3 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer"
                :class="categoryFilter === 'inventory'
                    ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                    : 'bg-blue-50/80 text-blue-700 border-blue-200 hover:bg-blue-100/70'"
                x-text="`Inventory & Stock (${inventoryReportsCount})`"
            >Inventory &amp; Stock (7)</button>
        </div>
    </div>

    {{-- =========================================================================
         4. ACTIVE REPORT OFFICIAL AUDIT HEADER CARD
         ========================================================================= --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs px-3.5 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-[10px] font-mono font-bold uppercase tracking-wider text-emerald-800">
                <span class="w-1.5 h-1.5 rounded-full bg-[#1C9A58] shrink-0"></span>
                <span>{{ strtoupper($storeSettings->store_name ?? 'ABUBAKAR MEDICAL STORE') }} &bull; OFFICIAL AUDIT</span>
            </div>
            <h2 class="text-base sm:text-lg font-extrabold text-black tracking-tight mt-0.5 truncate" x-text="activeReport.name">
                1. Daily Sales Report
            </h2>
            <p class="text-[11px] font-semibold text-black mt-0.5">
                Generated on {{ now()->format('M j, Y, h:i A') }} &bull; Filter:
                <span class="font-bold text-[#1C9A58]" x-text="activeDateShortLabel">All</span>
            </p>
        </div>

        <span
            class="px-3 py-1 rounded-lg text-[11px] font-bold border shrink-0 self-start sm:self-center"
            :class="activeReport.category === 'sales'
                ? 'bg-emerald-50 text-[#1C9A58] border-emerald-200'
                : 'bg-blue-50 text-blue-700 border-blue-200'"
            x-text="activeReport.badge"
        >Financial Audit</span>
    </div>

    {{-- =========================================================================
         5. LOADING STATE
         ========================================================================= --}}
    <div x-show="loading" x-cloak class="bg-white rounded-xl border border-slate-200 p-10 text-center text-black">
        <div class="w-7 h-7 border-2 border-[#1C9A58] border-t-transparent rounded-full animate-spin mx-auto mb-2.5"></div>
        <p class="text-xs font-bold">Calculating real-time audit report...</p>
    </div>

    {{-- =========================================================================
         6. REPORT DATA TABLES (ALL 13 REAL-DATA REPORTS)
         ========================================================================= --}}
    <div x-show="!loading" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        {{-- REPORT 1: DAILY SALES REPORT --}}
        <div x-show="activeReportId === 'daily_sales'" class="w-full overflow-x-auto lg:overflow-x-hidden">
            <table class="w-full min-w-[620px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-3 whitespace-nowrap">Date</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Invoices Count</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Units Dispensed</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Gross Subtotal</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Discounts</th>
                        <th class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Net Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="dailySalesRows.length === 0">
                        <tr>
                            <td colspan="6" class="py-10 text-center text-black font-medium">No daily sales records match the current filter.</td>
                        </tr>
                    </template>
                    <template x-for="row in dailySalesRows" :key="row.date">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-3 font-bold text-black whitespace-nowrap" x-text="formatDate(row.date)"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="row.invoicesCount"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="row.unitsSold"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(row.subtotal)"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="'-' + formatCurrency(row.discount)"></td>
                            <td class="py-3 pl-3 pr-5 text-right font-mono font-extrabold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(row.revenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- REPORT 2: WEEKLY SALES REPORT --}}
        <div x-show="activeReportId === 'weekly_sales'" x-cloak class="w-full overflow-x-auto lg:overflow-x-hidden">
            <table class="w-full min-w-[620px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-3 whitespace-nowrap">Week Starting</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Invoices Count</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Units Dispensed</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Gross Subtotal</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Discounts</th>
                        <th class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Net Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="weeklySalesRows.length === 0">
                        <tr>
                            <td colspan="6" class="py-10 text-center text-black font-medium">No weekly sales records match the current filter.</td>
                        </tr>
                    </template>
                    <template x-for="row in weeklySalesRows" :key="row.weekStart">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-3 font-bold text-black whitespace-nowrap" x-text="'Week of ' + formatDate(row.weekStart)"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="row.invoicesCount"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="row.unitsSold"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(row.subtotal)"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="'-' + formatCurrency(row.discount)"></td>
                            <td class="py-3 pl-3 pr-5 text-right font-mono font-extrabold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(row.revenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- REPORTS 3 & 4: MONTHLY SALES & REVENUE REPORT --}}
        <div x-show="activeReportId === 'monthly_sales' || activeReportId === 'revenue'" x-cloak class="w-full overflow-x-auto lg:overflow-x-hidden">
            <table class="w-full min-w-[560px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-3 whitespace-nowrap">Month</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Invoices Count</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Gross Revenue</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Discounts</th>
                        <th class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Net Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="monthlyRevenueRows.length === 0">
                        <tr>
                            <td colspan="5" class="py-10 text-center text-black font-medium">No monthly revenue records match the current filter.</td>
                        </tr>
                    </template>
                    <template x-for="m in monthlyRevenueRows" :key="m.month">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-3 font-mono font-bold text-black whitespace-nowrap" x-text="m.month"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="m.count"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(m.grossRevenue)"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="'-' + formatCurrency(m.discounts)"></td>
                            <td class="py-3 pl-3 pr-5 text-right font-mono font-extrabold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="formatCurrency(m.netRevenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- REPORTS 5 & 11: BEST SELLING & MEDICINE-WISE SALES --}}
        <div x-show="activeReportId === 'best_selling' || activeReportId === 'medicine_sales'" x-cloak class="w-full overflow-x-auto lg:overflow-x-hidden">
            <table class="w-full min-w-[640px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-2 whitespace-nowrap">Rank</th>
                        <th class="py-3 px-3 whitespace-nowrap">Medicine</th>
                        <th class="py-3 px-3 whitespace-nowrap">Category</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Units Dispensed</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Remaining Stock</th>
                        <th class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Net Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="bestSellingRows.length === 0">
                        <tr>
                            <td colspan="6" class="py-10 text-center text-black font-medium">No medicine sales records match the current filter.</td>
                        </tr>
                    </template>
                    <template x-for="(item, idx) in bestSellingRows" :key="item.medicineCode || item.medicineName || idx">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-2 font-mono font-bold text-black whitespace-nowrap" x-text="'#' + (idx + 1)"></td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <p class="font-bold text-black" x-text="item.medicineName"></p>
                                <p class="text-[10.5px] font-medium text-black" x-text="[item.genericName, item.strength].filter(Boolean).join(' • ')"></p>
                            </td>
                            <td class="py-3 px-3 font-semibold text-black whitespace-nowrap" x-text="item.category || 'General'"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="formatNumber(item.unitsSold) + ' units'"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="formatNumber(item.currentStock) + ' units'"></td>
                            <td class="py-3 pl-3 pr-5 text-right font-mono font-extrabold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="formatCurrency(item.totalRevenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- REPORT 12: CATEGORY-WISE STOCK --}}
        <div x-show="activeReportId === 'category_stock'" x-cloak class="w-full overflow-x-auto lg:overflow-x-hidden">
            <table class="w-full min-w-[660px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-3 whitespace-nowrap">Therapeutic Category</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Catalog SKUs</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Stock Units</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Cost Valuation</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Retail Valuation</th>
                        <th class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Sales Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="categoryStockRows.length === 0">
                        <tr>
                            <td colspan="6" class="py-10 text-center text-black font-medium">No category stock records match the current filter.</td>
                        </tr>
                    </template>
                    <template x-for="cat in categoryStockRows" :key="cat.category">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-3 font-bold text-black whitespace-nowrap" x-text="cat.category"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="cat.medicinesCount"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="formatNumber(cat.totalStockUnits) + ' units'"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(cat.purchaseValuation)"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-black tabular-nums whitespace-nowrap" x-text="formatCurrency(cat.sellingValuation)"></td>
                            <td class="py-3 pl-3 pr-5 text-right font-mono font-extrabold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="formatCurrency(cat.revenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- REPORTS 6, 7, 8, 9, 10, 13: INVENTORY & BATCH AUDIT REPORTS --}}
        <div
            x-show="['total_inventory', 'low_stock', 'out_of_stock', 'expired', 'near_expiry', 'batch_stock'].includes(activeReportId)"
            x-cloak
            class="w-full overflow-x-auto lg:overflow-x-hidden"
        >
            <table class="w-full min-w-[700px] lg:min-w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-black uppercase tracking-wider">
                        <th class="py-3 pl-5 pr-3 whitespace-nowrap">Medicine</th>
                        <th class="py-3 px-3 whitespace-nowrap">Batch #</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Rack / Shelf</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Stock Qty</th>
                        <th class="py-3 px-3 whitespace-nowrap">Expiry Date</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Retail Valuation</th>
                        <th class="py-3 pl-3 pr-5 text-center whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <template x-if="inventoryBatchRows.length === 0">
                        <tr>
                            <td colspan="7" class="py-10 text-center text-black font-medium">No inventory batches match this audit report.</td>
                        </tr>
                    </template>
                    <template x-for="b in inventoryBatchRows" :key="b.batchId || b.id">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 pl-5 pr-3 whitespace-nowrap">
                                <p class="font-bold text-black" x-text="b.medicineName"></p>
                                <p class="text-[10.5px] font-medium text-black" x-text="b.category || 'General'"></p>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="inline-block font-mono text-[11px] font-bold text-black bg-slate-50 border border-slate-200 rounded-md px-2 py-0.5" x-text="b.batchNumber"></span>
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="shortRackShelf(b)"></td>
                            <td class="py-3 px-3 text-center font-bold text-black tabular-nums whitespace-nowrap" x-text="formatNumber(b.quantity) + ' units'"></td>
                            <td class="py-3 px-3 font-bold text-black whitespace-nowrap" x-text="formatDate(b.expiryDate)"></td>
                            <td class="py-3 px-3 text-right font-mono font-bold text-[#1C9A58] tabular-nums whitespace-nowrap" x-text="formatCurrency(b.sellingValuation)"></td>
                            <td class="py-3 pl-3 pr-5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border" :class="statusBadgeClass(b.status)" x-text="b.status"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
