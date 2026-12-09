{{-- =========================================================================
     STOCK MOVEMENT & AUDIT HISTORY MODAL (Mirrors StockHistoryModal.jsx)
     ========================================================================= --}}
<div
    x-cloak
    x-show="showHistoryModal"
    @keydown.escape.window="if (showHistoryModal) closeHistoryModal()"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="closeHistoryModal()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-5xl max-h-[88dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- Modal Header --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-3.5 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between gap-2.5 sm:gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-9 h-9 rounded-xl bg-purple-100 border border-purple-200 text-purple-800 flex items-center justify-center shrink-0">
                    <i data-lucide="history" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-extrabold text-black tracking-tight">Stock Movement &amp; Audit History</h2>
                    <p class="text-[11px] font-semibold text-slate-600">
                        Complete chronological audit trail of inventory additions, adjustments, sales deductions, and returns
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="closeHistoryModal()"
                class="p-1.5 rounded-lg text-slate-500 hover:text-black hover:bg-slate-200/70 transition-colors cursor-pointer"
                aria-label="Close audit log"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- Body --}}
        <div class="p-4 sm:p-5 overflow-y-auto space-y-3.5 flex-1">
            {{-- 3 KPI Summary Tiles --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div
                    @click="historyActionFilter = 'ADD'; historyPage = 1"
                    class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/60 hover:border-emerald-400 cursor-pointer flex items-center justify-between"
                >
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-950 block">Total Inbound</span>
                        <span class="text-[10px] text-black font-semibold">Units added / received</span>
                    </div>
                    <span class="text-lg font-black text-emerald-900 font-mono" x-text="`+${historyMetrics.totalAdded.toLocaleString()}`"></span>
                </div>

                <div
                    @click="historyActionFilter = 'REMOVE'; historyPage = 1"
                    class="p-3 rounded-xl border border-rose-200 bg-rose-50/60 hover:border-rose-400 cursor-pointer flex items-center justify-between"
                >
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-950 block">Total Outflow</span>
                        <span class="text-[10px] text-black font-semibold">Units removed / dispensed</span>
                    </div>
                    <span class="text-lg font-black text-rose-900 font-mono" x-text="`-${historyMetrics.totalDeducted.toLocaleString()}`"></span>
                </div>

                <div
                    @click="historyActionFilter = 'ALL'; historyBatchFilter = ''; historySearch = ''; historyPage = 1"
                    class="p-3 rounded-xl border border-purple-200 bg-purple-50/60 hover:border-purple-400 cursor-pointer flex items-center justify-between"
                >
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-purple-950 block">Audit History Logs</span>
                        <span class="text-[10px] text-black font-semibold">Total logged events</span>
                    </div>
                    <span class="text-lg font-black text-black font-mono" x-text="historyMetrics.totalEvents"></span>
                </div>
            </div>

            {{-- Search + Action Type Filter Bar --}}
            <div class="bg-white rounded-xl border border-slate-300 p-2.5 space-y-2">
                <div class="flex flex-col sm:flex-row gap-2 items-center justify-between">
                    <div class="relative flex-1 w-full">
                        <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            type="text"
                            x-model="historySearch"
                            @input="historyPage = 1"
                            placeholder="Search by medicine, batch #, staff name, or reason..."
                            class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#1C9A58] text-black font-semibold"
                        />
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select
                            x-model="historyActionFilter"
                            @change="historyPage = 1"
                            class="flex-1 sm:flex-initial h-9 px-3 text-xs bg-slate-50 border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-black cursor-pointer"
                        >
                            <option value="ALL">All Actions</option>
                            <option value="ADD">ADD (Inbound)</option>
                            <option value="UPDATE">UPDATE (Audit Recount)</option>
                            <option value="REMOVE">REMOVE (Disposal / Write-Off)</option>
                            <option value="SALE">SALE (POS Dispense)</option>
                            <option value="RETURN">RETURN (Customer Return)</option>
                        </select>

                        <button
                            x-show="historySearch !== '' || historyActionFilter !== 'ALL' || historyBatchFilter !== ''"
                            type="button"
                            @click="historySearch = ''; historyActionFilter = 'ALL'; historyBatchFilter = ''; historyPage = 1"
                            class="h-9 px-2.5 text-xs text-rose-600 hover:bg-rose-50 border border-rose-300 rounded-lg font-bold cursor-pointer shrink-0"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                {{-- Active Batch Filter Chip --}}
                <div x-show="historyBatchFilter !== ''" class="flex items-center gap-2 pt-1 border-t border-slate-100 text-xs">
                    <span class="font-bold text-slate-600">Filtered by Batch:</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-100 text-purple-900 border border-purple-300 font-mono text-[11px] font-bold">
                        <span x-text="historyBatchFilterLabel"></span>
                        <button type="button" @click="historyBatchFilter = ''; historyPage = 1" class="hover:text-rose-600 cursor-pointer">&times;</button>
                    </span>
                </div>
            </div>

            {{-- Chronological Audit Table --}}
            <div class="w-full bg-white rounded-xl border border-slate-300 overflow-hidden">
                <div class="max-h-[380px] overflow-y-auto overflow-x-auto">
                    <table class="w-full min-w-[740px] text-left border-collapse text-xs">
                        <thead class="bg-slate-100 sticky top-0 z-10 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider">
                            <tr>
                                <th class="py-2.5 px-3 whitespace-nowrap">Date &amp; Time</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Medicine &amp; Batch</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Action Type</th>
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">Movement (Prev &rarr; Delta &rarr; New)</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Verified By</th>
                                <th class="py-2.5 px-3">Audit Reason &amp; Notes</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-200 bg-white">
                            <template x-if="paginatedHistory.length === 0">
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-600 font-semibold">
                                        No stock history records match your current filter.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="item in paginatedHistory" :key="item.stockHistoryId || item.id">
                                <tr class="hover:bg-slate-50 transition-colors">
                                    {{-- 1. Date & Time --}}
                                    <td class="py-2.5 px-3 whitespace-nowrap font-bold text-black" x-text="formatDateTimeLabel(item.dateTime)"></td>

                                    {{-- 2. Medicine & Batch --}}
                                    <td class="py-2.5 px-3">
                                        <p class="font-bold text-black leading-tight" x-text="item.medicineName || item.medicineId"></p>
                                        <span
                                            class="inline-block mt-0.5 font-mono text-[10px] font-bold text-black bg-slate-100 px-1.5 py-0.2 rounded border border-slate-300"
                                            x-text="item.batchNumber || item.batchId"
                                        ></span>
                                    </td>

                                    {{-- 3. Action Type --}}
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                            :class="historyActionBadgeClass(item.actionType)"
                                            x-text="item.actionType"
                                        ></span>
                                    </td>

                                    {{-- 4. Movement (Prev -> Delta -> New) --}}
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5 font-mono text-xs">
                                            <span class="font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200" x-text="item.previousQuantity"></span>
                                            <span
                                                class="font-black px-2 py-0.5 rounded-full border"
                                                :class="item.changedQuantity > 0
                                                    ? 'text-emerald-950 bg-emerald-100 border-emerald-300'
                                                    : (item.changedQuantity < 0 ? 'text-rose-950 bg-rose-100 border-rose-300' : 'text-black bg-slate-100 border-slate-300')"
                                                x-text="item.changedQuantity > 0 ? `+${item.changedQuantity}` : item.changedQuantity"
                                            ></span>
                                            <span>&rarr;</span>
                                            <span class="font-black text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300" x-text="item.newQuantity"></span>
                                        </div>
                                    </td>

                                    {{-- 5. Verified By --}}
                                    <td class="py-2.5 px-3 whitespace-nowrap font-bold text-black" x-text="item.employeeName || item.employeeId || 'Staff'"></td>

                                    {{-- 6. Audit Reason --}}
                                    <td class="py-2.5 px-3 font-semibold text-black" x-text="item.reason || 'Inventory adjustment'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- History Pagination --}}
                <div
                    x-show="historyTotalPages > 1"
                    class="flex items-center justify-between px-4 py-2 bg-slate-50 border-t border-slate-300 text-xs font-semibold text-black"
                >
                    <span x-text="`Page ${historyPage} of ${historyTotalPages} (${filteredHistory.length} logs)`"></span>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            @click="if (historyPage > 1) historyPage--"
                            :disabled="historyPage <= 1"
                            class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer"
                        >
                            Prev
                        </button>
                        <button
                            type="button"
                            @click="if (historyPage < historyTotalPages) historyPage++"
                            :disabled="historyPage >= historyTotalPages"
                            class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-3.5 sm:px-5 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-1.5 text-xs font-bold text-black">
                <i data-lucide="shield-check" class="w-4 h-4 text-[#1C9A58]"></i>
                <span>Tamper-evident verified warehouse audit trail</span>
            </div>
            <button
                type="button"
                @click="closeHistoryModal()"
                class="px-4 py-2 rounded-xl text-xs font-bold text-black bg-white border border-slate-300 hover:bg-slate-100 cursor-pointer"
            >
                Close Audit Log
            </button>
        </div>
    </div>
</div>
