@extends('layouts.app')

@section('title', 'Store Dashboard')
@section('page_title', 'Store Dashboard')

@section('content')
<div
    x-data="dashboardManager(
        @js($summary),
        @js($sales14),
        @js($purchases14),
        @js($categoryStock),
        @js($alerts),
        @js($recentSales),
        @js($recentActivities)
    )"
    class="space-y-3.5 font-sans select-none pb-6"
>
    {{-- =========================================================================
         1. COMPACT DASHBOARD HEADER (Matches Reference 1-to-1)
         ========================================================================= --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#1C9A58] text-white flex items-center justify-center shadow-xs shrink-0">
                <i data-lucide="activity" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-extrabold text-black tracking-tight leading-snug sm:truncate">
                    Pharmacy Operations Dashboard
                </h1>
                <p class="text-xs text-black font-medium leading-snug sm:truncate">
                    Live multi-batch inventory intelligence, counter revenue analytics, and stock health.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0 w-full sm:w-auto">
            <a
                href="{{ route('inventory.index') }}"
                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-black text-xs font-bold shadow-2xs transition whitespace-nowrap"
            >
                <i data-lucide="boxes" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                <span>Inventory Control</span>
            </a>

            <a
                href="{{ route('pos.index') }}"
                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-[#1C9A58] hover:bg-[#158046] text-white text-xs font-bold shadow-xs transition whitespace-nowrap"
            >
                <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                <span>Open POS Counter</span>
            </a>
        </div>
    </div>

    {{-- =========================================================================
         2. 6-COLUMN SINGLE-ROW PASTEL KPI STRIP
         ========================================================================= --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2.5">
        {{-- 1. Total Medicines --}}
        <a
            href="{{ route('medicines.index') }}"
            class="px-3 py-2.5 rounded-xl border border-emerald-200/80 bg-emerald-50/35 hover:border-emerald-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Total Medicines</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-100/80 text-[#1C9A58] border border-emerald-200 flex items-center justify-center shrink-0">
                    <i data-lucide="pill" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums" x-text="formatNumber(summary.totalMedicines)">
                    {{ number_format((int) ($summary['totalMedicines'] ?? 0)) }}
                </p>
                <p class="text-[10px] text-black font-semibold truncate mt-0.5" x-text="`${formatNumber(summary.totalStockUnits)} units in catalog`">
                    {{ number_format((int) ($summary['totalStockUnits'] ?? 0)) }} units in catalog
                </p>
            </div>
        </a>

        {{-- 2. Total Stock Units --}}
        <a
            href="{{ route('inventory.index') }}"
            class="px-3 py-2.5 rounded-xl border border-blue-200/80 bg-blue-50/35 hover:border-blue-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Total Stock Units</span>
                <div class="w-7 h-7 rounded-lg bg-blue-100/80 text-blue-600 border border-blue-200 flex items-center justify-center shrink-0">
                    <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums" x-text="formatNumber(summary.totalStockUnits)">
                    {{ number_format((int) ($summary['totalStockUnits'] ?? 0)) }}
                </p>
                <p class="text-[10px] text-black font-semibold truncate mt-0.5" x-text="`${formatNumber(summary.totalBatches ?? 0)} physical batches`">
                    Physical batches
                </p>
            </div>
        </a>

        {{-- 3. Today's Sales --}}
        <a
            href="{{ route('sales.index') }}"
            class="px-3 py-2.5 rounded-xl border border-indigo-200/80 bg-indigo-50/35 hover:border-indigo-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Today's Sales</span>
                <div class="w-7 h-7 rounded-lg bg-indigo-100/80 text-indigo-600 border border-indigo-200 flex items-center justify-center shrink-0">
                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-base sm:text-lg font-extrabold text-black leading-tight tabular-nums truncate" x-text="formatCurrency(summary.todayRevenue)">
                    Rs. {{ number_format((float) ($summary['todayRevenue'] ?? 0), 2) }}
                </p>
                <p class="text-[10px] text-black font-semibold truncate mt-0.5" x-text="`${summary.todaySalesCount ?? 0} counter receipts today`">
                    {{ (int) ($summary['todaySalesCount'] ?? 0) }} counter receipts today
                </p>
            </div>
        </a>

        {{-- 4. Monthly Revenue --}}
        <a
            href="{{ route('reports.index') }}"
            class="px-3 py-2.5 rounded-xl border border-teal-200/80 bg-teal-50/40 hover:border-teal-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Monthly Revenue</span>
                <div class="w-7 h-7 rounded-lg bg-teal-100/80 text-[#1C9A58] border border-teal-200 flex items-center justify-center shrink-0">
                    <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-base sm:text-lg font-extrabold text-[#1C9A58] leading-tight tabular-nums truncate" x-text="formatCurrency(summary.monthlyRevenue)">
                    Rs. {{ number_format((float) ($summary['monthlyRevenue'] ?? 0), 2) }}
                </p>
                <p class="text-[10px] text-black font-semibold truncate mt-0.5">
                    Recorded in {{ now()->format('F Y') }}
                </p>
            </div>
        </a>

        {{-- 5. Low Stock Batches --}}
        <a
            href="{{ route('inventory.index', ['status' => 'Low Stock']) }}"
            class="px-3 py-2.5 rounded-xl border border-amber-200/80 bg-amber-50/45 hover:border-amber-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Low Stock Batches</span>
                <div class="w-7 h-7 rounded-lg bg-amber-100/80 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums" x-text="summary.lowStockCount ?? 0">
                    {{ (int) ($summary['lowStockCount'] ?? 0) }}
                </p>
                <p class="text-[10px] text-black font-semibold truncate mt-0.5">
                    At/below <span x-text="summary.thresholds?.lowStockThreshold ?? 15">{{ (int) ($summary['thresholds']['lowStockThreshold'] ?? 15) }}</span> units limit
                </p>
            </div>
        </a>

        {{-- 6. Expired Medicines --}}
        <a
            href="{{ route('inventory.index', ['status' => 'Expired']) }}"
            class="px-3 py-2.5 rounded-xl border border-rose-200/80 bg-rose-50/45 hover:border-rose-300 shadow-2xs transition flex flex-col justify-between gap-1.5"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-black truncate">Expired Medicines</span>
                <div class="w-7 h-7 rounded-lg bg-rose-100/80 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                    <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div>
                <p class="text-lg sm:text-xl font-extrabold text-black leading-tight tabular-nums" x-text="summary.expiredCount ?? 0">
                    {{ (int) ($summary['expiredCount'] ?? 0) }}
                </p>
                <p
                    class="text-[10px] text-black font-semibold truncate mt-0.5"
                    x-text="Number(summary.expiredCount) > 0 ? `${summary.expiredCount} expired batch${summary.expiredCount === 1 ? '' : 'es'}` : 'Zero expired medicines'"
                >
                    Zero expired medicines
                </p>
            </div>
        </a>
    </div>

    {{-- =========================================================================
         3. 3-COLUMN CHARTS ROW (Revenue Curve, Stock Purchases, Stock by Category)
         ========================================================================= --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        {{-- Chart 1: Revenue Curve (14 Days) --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0 overflow-hidden">
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-[#1C9A58] text-white flex items-center justify-center shrink-0">
                        <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Revenue Curve (14 Days)</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Daily counter revenue trend graph</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-[#1C9A58] border border-emerald-200 shrink-0">
                    Graph
                </span>
            </div>

            <div class="flex items-center justify-between text-[11px] mb-1.5">
                <span class="font-semibold text-black" x-text="activeSalesPoint ? activeSalesPoint.label : '14-Day Sales Curve'">14-Day Sales Curve</span>
                <span class="font-bold text-black tabular-nums" x-text="activeSalesPoint ? formatCurrency(activeSalesPoint.revenue) : ('Peak: ' + formatCurrency(peak14DayRevenue))"></span>
            </div>

            <div class="relative w-full h-36 select-none mt-auto" @mouseleave="hoveredSalesIdx = null">
                <svg viewBox="0 0 400 160" class="w-full h-full overflow-visible" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="abmSalesAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#1C9A58" stop-opacity="0.28" />
                            <stop offset="100%" stop-color="#1C9A58" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>

                    <line x1="8" y1="52" x2="392" y2="52" stroke="#f1f5f9" stroke-width="1" />
                    <line x1="8" y1="100" x2="392" y2="100" stroke="#f1f5f9" stroke-width="1" />
                    <line x1="8" y1="148" x2="392" y2="148" stroke="#e2e8f0" stroke-width="1" />

                    <path :d="salesAreaPath" fill="url(#abmSalesAreaGrad)" />
                    <path :d="salesLinePath" fill="none" stroke="#1C9A58" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />

                    <template x-for="(pt, idx) in salesPoints" :key="pt.date">
                        <g class="cursor-pointer" @mouseenter="hoveredSalesIdx = idx">
                            <rect :x="pt.x - 14" y="8" width="28" height="145" fill="transparent" />
                            <circle
                                x-show="hoveredSalesIdx === idx"
                                :cx="pt.x"
                                :cy="pt.y"
                                r="4.5"
                                fill="#1C9A58"
                                stroke="#ffffff"
                                stroke-width="2"
                            />
                        </g>
                    </template>
                </svg>
            </div>

            <div class="flex items-center justify-between text-[10px] font-semibold text-black mt-1 px-1">
                <span x-text="sales14[0]?.label || ''"></span>
                <span x-text="sales14[Math.floor(sales14.length / 2)]?.label || ''"></span>
                <span x-text="sales14[sales14.length - 1]?.label || ''"></span>
            </div>
        </div>

        {{-- Chart 2: Stock Purchases (14 Days) --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0 overflow-hidden">
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Stock Purchases (14 Days)</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Inbound shipment units received</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-600 border border-blue-200 shrink-0">
                    Bar Chart
                </span>
            </div>

            <div class="flex items-center justify-between text-[11px] mb-1.5">
                <span class="font-semibold text-black" x-text="activePurchasePoint ? activePurchasePoint.label : 'Daily Stock Purchases'">Daily Stock Purchases</span>
                <span class="font-bold text-black tabular-nums" x-text="activePurchasePoint ? (formatNumber(activePurchasePoint.units) + ' units') : ('Peak: ' + formatNumber(peak14DayPurchaseUnits) + ' units')"></span>
            </div>

            <div class="h-36 flex items-end justify-between gap-1.5 border-b border-slate-100 pb-1.5 pt-2 mt-auto select-none" @mouseleave="hoveredPurchaseIdx = null">
                <template x-for="(bar, idx) in purchases14" :key="bar.date">
                    <div
                        class="flex-1 h-full flex flex-col items-center justify-end cursor-pointer"
                        @mouseenter="hoveredPurchaseIdx = idx"
                    >
                        <div
                            class="w-full rounded-t-md transition-all duration-200"
                            :class="hoveredPurchaseIdx === idx
                                ? 'bg-blue-700'
                                : (bar.units > 0 ? 'bg-blue-600' : 'bg-blue-100')"
                            :style="'height: ' + purchaseBarHeight(bar.units) + '%'"
                        ></div>
                    </div>
                </template>
            </div>

            <div class="flex items-center justify-between text-[10px] font-semibold text-black mt-1 px-1">
                <span x-text="purchases14[0]?.label || ''"></span>
                <span x-text="purchases14[Math.floor(purchases14.length / 2)]?.label || ''"></span>
                <span x-text="purchases14[purchases14.length - 1]?.label || ''"></span>
            </div>
        </div>

        {{-- Chart 3: Stock by Category --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0 overflow-hidden md:col-span-2 lg:col-span-1">
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-purple-600 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Stock by Category</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Therapeutic class inventory share</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
                    Distribution
                </span>
            </div>

            <div class="space-y-3 flex-1">
                <template x-if="!categoryStock.categories || categoryStock.categories.length === 0">
                    <div class="h-36 flex items-center justify-center text-xs text-black font-medium">
                        No inventory stock recorded yet.
                    </div>
                </template>

                <template x-for="(cat, idx) in (categoryStock.categories || []).slice(0, 6)" :key="cat.category">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-black truncate pr-2" x-text="cat.category"></span>
                            <span class="text-[11px] font-bold text-black shrink-0 tabular-nums">
                                <span x-text="`${formatNumber(cat.count)} units`"></span>
                                <span class="ml-1.5 font-semibold" x-text="`${cat.percentage}%`"></span>
                            </span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="categoryBarColor(idx)"
                                :style="'width: ' + Math.max(cat.percentage, cat.count > 0 ? 4 : 0) + '%'"
                            ></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         4. 2-COLUMN ALERTS ROW (Low Stock Medicines Alert + Expiring Soon Batches)
         ========================================================================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
        {{-- Left: Low Stock Medicines Alert --}}
        <div class="bg-amber-50/20 rounded-xl border border-amber-200 shadow-xs p-4 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-amber-500 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Low Stock Medicines Alert</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Batches requiring restock shipments</p>
                    </div>
                </div>
                <a
                    href="{{ route('inventory.index', ['status' => 'Low Stock']) }}"
                    class="text-xs font-bold text-[#1C9A58] hover:underline shrink-0 inline-flex items-center gap-1"
                >
                    <span>View All</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="flex-1 divide-y divide-amber-100">
                <template x-if="lowStockList.length === 0">
                    <div class="py-10 text-center text-xs text-black font-medium">
                        All batches are currently above their low-stock alert limit.
                    </div>
                </template>

                <template x-for="batch in lowStockList.slice(0, 5)" :key="batch.id || batch.batchId">
                    <div class="py-2.5 first:pt-1 last:pb-0 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-black truncate" x-text="batchTitle(batch)"></p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[10.5px] text-black font-medium">
                                <span class="font-mono font-bold bg-white border border-slate-200 rounded px-1.5 py-0.2" x-text="batch.batchNumber"></span>
                                <template x-if="shortRackShelf(batch)">
                                    <span x-text="`• ${shortRackShelf(batch)}`"></span>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100/90 text-amber-800 border border-amber-200 tabular-nums" x-text="`${batch.quantity} left`"></span>
                            <button
                                type="button"
                                @click="openRestock(batch)"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 hover:bg-[#1C9A58] text-[#1C9A58] hover:text-white border border-emerald-200 transition-colors cursor-pointer whitespace-nowrap"
                            >
                                + Restock
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Right: Expiring Soon Batches --}}
        <div class="bg-rose-50/20 rounded-xl border border-rose-200 shadow-xs p-4 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Expiring Soon Batches</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Batches nearing shelf life expiry limit</p>
                    </div>
                </div>
                <a
                    href="{{ route('inventory.index', ['status' => 'Near Expiry']) }}"
                    class="text-xs font-bold text-[#1C9A58] hover:underline shrink-0 inline-flex items-center gap-1"
                >
                    <span>View All</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="flex-1 divide-y divide-rose-100">
                <template x-if="expiringSoonList.length === 0">
                    <div class="h-full min-h-[120px] flex items-center justify-center text-center text-xs text-black font-medium">
                        No near-expiry medicines requiring quarantine attention.
                    </div>
                </template>

                <template x-for="batch in expiringSoonList.slice(0, 5)" :key="batch.id || batch.batchId">
                    <div class="py-2.5 first:pt-1 last:pb-0 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-black truncate" x-text="batchTitle(batch)"></p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[10.5px] text-black font-medium">
                                <span class="font-mono font-bold bg-white border border-slate-200 rounded px-1.5 py-0.2" x-text="batch.batchNumber"></span>
                                <span x-text="`• Exp: ${formatDate(batch.expiryDate)}`"></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold border tabular-nums"
                                :class="batch.status === 'Expired'
                                    ? 'bg-rose-100 text-rose-800 border-rose-200'
                                    : 'bg-orange-100 text-orange-800 border-orange-200'"
                                x-text="batch.status === 'Expired' ? 'Expired' : `${batch.quantity} units`"
                            ></span>
                            <a
                                href="{{ route('inventory.index', ['status' => 'Near Expiry']) }}"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 transition-colors whitespace-nowrap"
                            >
                                Inspect
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         5. 3-COLUMN BOTTOM WIDGETS (Recent Invoices, Stock Audit Feed, Reorder Alerts)
         ========================================================================= --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        {{-- Column 1: Recent Invoices --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-[#1C9A58] text-white flex items-center justify-center shrink-0">
                        <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Recent Invoices</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Latest counter customer bills</p>
                    </div>
                </div>
                <a href="{{ route('sales.index') }}" class="text-xs font-bold text-[#1C9A58] hover:underline shrink-0 inline-flex items-center gap-1">
                    <span>All Sales</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="flex-1 divide-y divide-slate-100">
                <template x-if="!recentSales || recentSales.length === 0">
                    <div class="py-10 text-center text-xs text-black font-medium">
                        No completed counter sales yet.
                    </div>
                </template>

                <template x-for="sale in (recentSales || []).slice(0, 5)" :key="sale.id || sale.invoiceNumber">
                    <div class="py-2.5 first:pt-1 last:pb-0 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-bold text-black truncate" x-text="sale.invoiceNumber"></p>
                            <p class="text-[10.5px] text-black font-medium truncate mt-0.5">
                                <span x-text="sale.patientName || 'Walk-in Customer'"></span>
                                <span> &bull; </span>
                                <span x-text="formatDate(sale.saleDateTime || sale.createdAt)"></span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="font-mono text-xs font-bold text-black tabular-nums" x-text="formatCurrency(sale.finalAmount)"></span>
                            <button
                                type="button"
                                @click="viewInvoice(sale)"
                                title="Preview Invoice"
                                class="w-6 h-6 flex items-center justify-center rounded-md text-black hover:text-[#1C9A58] hover:bg-emerald-50 transition cursor-pointer"
                            >
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Column 2: Stock Audit Feed --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="activity" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Stock Audit Feed</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Verified warehouse movements</p>
                    </div>
                </div>
                <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-[#1C9A58] hover:underline shrink-0 inline-flex items-center gap-1">
                    <span>History</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="flex-1 divide-y divide-slate-100">
                <template x-if="!recentActivities || recentActivities.length === 0">
                    <div class="py-10 text-center text-xs text-black font-medium">
                        No recent stock movements recorded.
                    </div>
                </template>

                <template x-for="act in (recentActivities || []).slice(0, 5)" :key="act.id || (act.batchId + act.dateTime)">
                    <div class="py-2.5 first:pt-1 last:pb-0 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-black truncate" x-text="act.reason || act.medicineName || act.medicineId"></p>
                            <p class="text-[10.5px] text-black font-medium truncate mt-0.5">
                                <span x-text="act.employeeName || act.performedBy || 'System'"></span>
                                <span> &bull; </span>
                                <span x-text="formatDate(act.dateTime || act.createdAt)"></span>
                            </p>
                        </div>

                        <span
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold border shrink-0 tabular-nums"
                            :class="Number(act.changedQuantity) >= 0
                                ? 'bg-emerald-50 text-[#1C9A58] border-emerald-200'
                                : 'bg-rose-50 text-rose-600 border-rose-200'"
                            x-text="(Number(act.changedQuantity) >= 0 ? '+' : '') + act.changedQuantity"
                        ></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Column 3: Reorder Alerts --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col min-w-0 md:col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-purple-600 text-white flex items-center justify-center shrink-0">
                        <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-extrabold text-black uppercase tracking-wider truncate">Reorder Alerts</h2>
                        <p class="text-[10.5px] text-black font-medium truncate">Smart restock recommendations</p>
                    </div>
                </div>
                <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-[#1C9A58] hover:underline shrink-0 inline-flex items-center gap-1">
                    <span>Inventory</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <div class="flex-1 divide-y divide-slate-100">
                <template x-if="reorderList.length === 0">
                    <div class="h-full min-h-[120px] flex items-center justify-center text-center text-xs text-black font-medium">
                        Inventory levels are optimal across all catalog medicines.
                    </div>
                </template>

                <template x-for="item in reorderList.slice(0, 5)" :key="item.medicineId || item.id">
                    <div class="py-2.5 first:pt-1 last:pb-0 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-black truncate" x-text="item.name || item.medicineName"></p>
                            <p class="text-[10.5px] text-black font-medium truncate mt-0.5" x-text="`${item.medicineId || ''} • Min: ${item.minStockAlert ?? 15} units`"></p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200 shrink-0 tabular-nums" x-text="`${item.availableStock ?? item.quantity ?? 0} left`"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

@push('modals')
    @include('partials.invoice-modal')
@endpush
