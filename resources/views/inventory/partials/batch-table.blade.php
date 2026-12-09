{{-- =========================================================================
     BATCH INVENTORY TABLE & INTEGRATED PAGINATION FOOTER (Reference 8-Column Design)
     ========================================================================= --}}
<div class="w-full bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden font-sans">
    {{-- Responsive Table (Horizontal scroll on mobile < lg, fits 100% cleanly on desktop >= lg with zero scrollbar) --}}
    <div class="w-full overflow-x-auto lg:overflow-x-hidden">
        <table class="w-full min-w-[740px] lg:min-w-0 lg:w-full text-left border-collapse table-auto">
            <thead>
                <tr class="bg-slate-50/90 border-b border-slate-200 text-[10.5px] xl:text-[11px] font-bold text-black uppercase tracking-wider">
                    {{-- 1. MEDICINE --}}
                    <th class="py-2.5 pl-3 pr-1.5 xl:pl-4 xl:pr-2.5 whitespace-nowrap">
                        <button type="button" @click="toggleSort('medicineName')" class="inline-flex items-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                            <span>Medicine</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3" :class="sortField === 'medicineName' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </button>
                    </th>

                    {{-- 2. BATCH --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap">
                        <button type="button" @click="toggleSort('batchNumber')" class="inline-flex items-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                            <span>Batch</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3" :class="sortField === 'batchNumber' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </button>
                    </th>

                    {{-- 3. STOCK --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap">
                        <button type="button" @click="toggleSort('quantity')" class="inline-flex items-center justify-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                            <span>Stock</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3" :class="sortField === 'quantity' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </button>
                    </th>

                    {{-- 4. SELLING --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap">
                        <button type="button" @click="toggleSort('sellingPrice')" class="inline-flex items-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                            <span>Selling</span>
                        </button>
                    </th>

                    {{-- 5. RACK / SHELF --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap">
                        <span>Rack / Shelf</span>
                    </th>

                    {{-- 6. EXPIRY --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap">
                        <button type="button" @click="toggleSort('expiryDate')" class="inline-flex items-center gap-1 hover:text-[#1C9A58] cursor-pointer uppercase">
                            <span>Expiry</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3" :class="sortField === 'expiryDate' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </button>
                    </th>

                    {{-- 7. STATUS --}}
                    <th class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap">
                        <span>Status</span>
                    </th>

                    {{-- 8. ACTIONS --}}
                    <th class="py-2.5 pl-1.5 pr-3 xl:pl-2.5 xl:pr-4 text-right whitespace-nowrap">
                        <span>Actions</span>
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 bg-white">
                {{-- Empty State Row --}}
                <template x-if="paginatedBatches.length === 0">
                    <tr>
                        <td colspan="8" class="py-12 text-center text-black">
                            <div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mx-auto mb-2.5">
                                <i data-lucide="layers" class="w-5 h-5 text-black"></i>
                            </div>
                            <p class="font-bold text-black text-sm">No stock batches found</p>
                            <p class="text-xs text-black font-medium mt-0.5">
                                <span x-show="hasActiveFilters">Try clearing active search or status filters.</span>
                                <span x-show="!hasActiveFilters">Register a new batch to allocate stock to your medicine catalog.</span>
                            </p>
                        </td>
                    </tr>
                </template>

                {{-- Batch Rows --}}
                <template x-for="batch in paginatedBatches" :key="batch.batchId || batch.id">
                    <tr
                        :class="batch.status === 'Expired'
                            ? 'bg-rose-50/35 hover:bg-rose-50/60'
                            : (batch.status === 'Near Expiry' ? 'bg-amber-50/25 hover:bg-amber-50/50' : 'hover:bg-slate-50/80')"
                        class="transition-colors"
                    >
                        {{-- 1. MEDICINE (Name + Strength / Code • Category) --}}
                        <td class="py-2.5 pl-3 pr-1.5 xl:pl-4 xl:pr-2.5 align-middle">
                            <div class="min-w-0 max-w-[160px] xl:max-w-[205px]">
                                <div class="font-bold text-black text-xs xl:text-[12.5px] leading-tight truncate" x-text="batchMedicineHeading(batch)"></div>
                                <div
                                    class="text-[10px] xl:text-[10.5px] font-medium text-black mt-0.5 truncate"
                                    x-text="`${batch.medicineCode || batch.medicineId} • ${batch.category || 'General'}`"
                                ></div>
                            </div>
                        </td>

                        {{-- 2. BATCH --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap align-middle">
                            <div class="flex items-center gap-1">
                                <span
                                    class="inline-block font-mono text-[10.5px] xl:text-[11px] font-bold text-black bg-slate-50 border border-slate-200 rounded-md px-1.5 xl:px-2 py-0.5"
                                    x-text="batch.batchNumber"
                                ></span>
                                <template x-if="batch.status === 'Expired'">
                                    <span
                                        title="EXPIRED BATCH: Blocked from dispensing"
                                        class="inline-flex items-center text-rose-800 bg-rose-100 border border-rose-300 px-1 py-0.5 rounded text-[9px] font-extrabold"
                                    >BLOCKED</span>
                                </template>
                            </div>
                        </td>

                        {{-- 3. STOCK --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap align-middle">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] xl:text-[11px] font-bold border tabular-nums"
                                :class="quantityPillClass(batch)"
                            >
                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="quantityDotClass(batch)"></span>
                                <span :class="batch.status === 'Expired' && batch.quantity > 0 ? 'line-through' : ''" x-text="`${batch.quantity} units`"></span>
                            </span>
                        </td>

                        {{-- 4. SELLING (Selling Price + Cost) --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap align-middle">
                            <div class="leading-tight">
                                <p class="text-xs xl:text-[12.5px] font-bold text-[#1C9A58] tabular-nums" x-text="formatPrice(batch.sellingPrice)"></p>
                                <p class="text-[10px] xl:text-[10.5px] text-black font-medium tabular-nums mt-0.5" x-text="`Cost: ${formatPrice(batch.purchasePrice)}`"></p>
                            </div>
                        </td>

                        {{-- 5. RACK / SHELF --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap align-middle">
                            <span class="text-[11.5px] xl:text-[12px] font-bold text-black tabular-nums" x-text="shortRackShelf(batch)"></span>
                        </td>

                        {{-- 6. EXPIRY (Formatted Date + Days Remaining) --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 whitespace-nowrap align-middle">
                            <div class="leading-tight">
                                <p
                                    class="text-[11.5px] xl:text-[12px] font-bold"
                                    :class="batch.status === 'Expired'
                                        ? 'text-rose-600'
                                        : (batch.status === 'Near Expiry' ? 'text-amber-700' : 'text-black')"
                                    x-text="formatDateLabel(batch.expiryDate)"
                                ></p>
                                <p
                                    class="text-[10px] xl:text-[10.5px] font-medium mt-0.5"
                                    :class="batch.daysUntilExpiry < 0
                                        ? 'text-rose-600 font-semibold'
                                        : (batch.daysUntilExpiry <= nearExpiryDays ? 'text-amber-700 font-semibold' : 'text-black')"
                                    x-text="daysRemainingLabel(batch)"
                                ></p>
                            </div>
                        </td>

                        {{-- 7. STATUS --}}
                        <td class="py-2.5 px-1.5 xl:px-2.5 text-center whitespace-nowrap align-middle">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] xl:text-[11px] font-bold border"
                                :class="statusBadgeClass(batch.status)"
                            >
                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="statusDotClass(batch.status)"></span>
                                <span x-text="statusDisplayText(batch)"></span>
                            </span>
                        </td>

                        {{-- 8. ACTIONS (Adjust Stock, Edit Batch, @admin Delete Batch) --}}
                        <td class="py-2.5 pl-1.5 pr-3 xl:pl-2.5 xl:pr-4 text-right whitespace-nowrap align-middle">
                            <div class="inline-flex items-center justify-end gap-0.5 xl:gap-1">
                                @permission('inventory', 'edit')
                                    <button
                                        type="button"
                                        @click="openAdjustModal(batch)"
                                        title="Adjust Physical Stock"
                                        class="w-6 h-6 xl:w-7 xl:h-7 flex items-center justify-center text-[#1C9A58] bg-emerald-50 hover:bg-[#1C9A58] hover:text-white border border-emerald-200 rounded-lg transition-colors cursor-pointer"
                                    >
                                        <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endpermission

                                @permission('inventory', 'edit')
                                    <button
                                        type="button"
                                        @click="openEditBatchModal(batch)"
                                        title="Edit Batch"
                                        class="w-6 h-6 xl:w-7 xl:h-7 flex items-center justify-center text-black hover:text-[#1C9A58] hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endpermission

                                @admin
                                    <button
                                        type="button"
                                        @click="confirmDeleteBatch(batch)"
                                        title="Delete Batch"
                                        class="w-6 h-6 xl:w-7 xl:h-7 flex items-center justify-center text-black hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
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

    {{-- Integrated Pagination Footer (Matches Reference 1-to-1) --}}
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2.5 px-4 py-2.5 bg-white border-t border-slate-100 text-xs text-black font-semibold">
        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
            <span x-text="`Showing ${paginationStart} to ${paginationEnd} of ${filteredBatches.length} batches`"></span>

            <div class="flex items-center gap-1.5">
                <span class="text-black font-semibold">Show</span>
                <select
                    x-model.number="itemsPerPage"
                    @change="currentPage = 1"
                    class="h-7 px-2 bg-white border border-slate-200 rounded-md text-xs text-black font-bold focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                >
                    <option :value="10">10</option>
                    <option :value="20">20</option>
                    <option :value="30">30</option>
                    <option :value="50">50</option>
                </select>
                <span class="text-black font-semibold">per page</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="if (currentPage > 1) currentPage--"
                :disabled="currentPage <= 1"
                class="px-2.5 py-1 rounded-md border border-slate-200 bg-white text-black hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold cursor-pointer inline-flex items-center gap-1"
            >
                <span>&lsaquo;</span>
                <span>Prev</span>
            </button>

            <span class="px-1 font-bold text-black tabular-nums" x-text="`Page ${currentPage} of ${totalPages}`"></span>

            <button
                type="button"
                @click="if (currentPage < totalPages) currentPage++"
                :disabled="currentPage >= totalPages"
                class="px-2.5 py-1 rounded-md border border-slate-200 bg-white text-black hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold cursor-pointer inline-flex items-center gap-1"
            >
                <span>Next</span>
                <span>&rsaquo;</span>
            </button>
        </div>
    </div>
</div>
