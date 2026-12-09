{{-- =========================================================================
     MEDICINES CATALOG: EXACT MEDICINE COUNTER TABLE DESIGN + RESPONSIVE CARDS
     ========================================================================= --}}

{{-- Empty State --}}
<div
    x-cloak
    x-show="filteredMedicines.length === 0"
    class="bg-white rounded-xl border border-slate-300 shadow-xs py-12 px-4 text-center"
>
    <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-center mx-auto mb-3">
        <i data-lucide="pill" class="w-6 h-6 text-[#1C9A58]"></i>
    </div>
    <h3 class="text-sm font-bold text-black">No Medicines Found</h3>
    <p class="text-xs text-black font-medium mt-1 max-w-md mx-auto">
        <span x-show="hasActiveFilters">No medicines match your current search or filter criteria.</span>
        <span x-show="!hasActiveFilters">Your pharmacy catalog is currently empty. Add your first medicine to start tracking stock and batches.</span>
    </p>
    <div class="mt-4 flex items-center justify-center gap-2">
        <button
            x-show="hasActiveFilters"
            type="button"
            @click="clearFilters()"
            class="px-3 py-1.5 rounded-lg text-xs font-bold text-black bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-colors cursor-pointer"
        >
            Clear All Filters
        </button>
        @permission('medicines', 'add')
            <button
                x-show="!hasActiveFilters"
                type="button"
                @click="openAddModal()"
                class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#158046] transition-colors inline-flex items-center gap-1.5 cursor-pointer"
            >
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Add First Medicine</span>
            </button>
        @endpermission
    </div>
</div>

{{-- =========================================================================
     A. TABLE VIEW (1-to-1 Match with Medicine Counter Table, Zero Scrollbar)
     ========================================================================= --}}
<div
    x-show="filteredMedicines.length > 0 && viewMode === 'table'"
    class="w-full bg-white rounded-xl border border-slate-300 shadow-xs overflow-hidden"
>
    {{-- Responsive Table (Horizontal scroll on mobile < lg, zero scrollbar on desktop >= lg) --}}
    <div class="w-full overflow-x-auto lg:overflow-x-hidden">
        <table class="w-full min-w-[820px] lg:min-w-full text-left border-collapse table-auto">
            <thead>
                <tr class="bg-slate-100/90 border-b border-slate-300 text-[11px] font-bold text-black uppercase tracking-wider select-none">
                    <th @click="toggleSort('name')" class="py-2 px-2.5 cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                        <div class="flex items-center gap-1 text-black font-bold">
                            <span>Name</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'name' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </div>
                    </th>
                    <th @click="toggleSort('genericName')" class="py-2 px-2 cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                        <div class="flex items-center gap-1 text-black font-bold">
                            <span>Generic / Formula</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'genericName' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </div>
                    </th>
                    <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">Strength</th>
                    <th @click="toggleSort('type')" class="py-2 px-1 text-center cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1 text-black font-bold">
                            <span>Type</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'type' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </div>
                    </th>
                    <th @click="toggleSort('sellingPrice')" class="py-2 px-2 text-right cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1 text-black font-bold">
                            <span>Price</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'sellingPrice' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </div>
                    </th>
                    <th @click="toggleSort('availableStock')" class="py-2 px-1.5 text-center cursor-pointer hover:bg-slate-200/60 select-none whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1 text-black font-bold">
                            <span>Stock</span>
                            <i data-lucide="arrow-up-down" class="w-3 h-3 shrink-0" :class="sortBy === 'availableStock' ? 'text-[#1C9A58]' : 'text-black'"></i>
                        </div>
                    </th>
                    <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">Rack</th>
                    <th class="py-2 px-1 text-center text-black font-bold whitespace-nowrap">Shelf</th>
                    <th class="py-2 px-2 text-right text-black font-bold whitespace-nowrap">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-200 text-xs bg-white">
                <template x-for="med in paginatedMedicines" :key="med.id || med.medicineId">
                    <tr class="hover:bg-slate-50 transition-colors">
                        {{-- 1. Name --}}
                        <td class="py-2 px-2.5">
                            <div>
                                <p
                                    @click="openDetailsModal(med)"
                                    class="font-bold text-black text-xs leading-tight hover:text-[#1C9A58] transition-colors cursor-pointer"
                                    title="Click to view details"
                                    x-text="cleanName(med)"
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

                        {{-- 6. Price --}}
                        <td class="py-2 px-2 text-right font-extrabold text-[#1C9A58] text-xs whitespace-nowrap tabular-nums" x-text="formatAmountOnly(med.sellingPrice)"></td>

                        {{-- 7. Available Stock --}}
                        <td class="py-2 px-1.5 text-center whitespace-nowrap">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold border"
                                :class="stockBadgeClass(med)"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="stockDotClass(med)"></span>
                                <span x-text="detailStockQty(med) > 0 ? (detailStockQty(med) + ' units') : 'Out of Stock'"></span>
                            </span>
                        </td>

                        {{-- 8. Rack --}}
                        <td class="py-2 px-1 text-center font-mono text-xs font-bold text-black whitespace-nowrap" x-text="shortRack(med.rack)"></td>

                        {{-- 9. Shelf --}}
                        <td class="py-2 px-1 text-center font-mono text-xs font-bold text-black whitespace-nowrap" x-text="shortShelf(med.shelf)"></td>

                        {{-- 10. Actions --}}
                        <td class="py-2 px-2 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1">
                                <button
                                    type="button"
                                    @click="openDetailsModal(med)"
                                    class="w-7 h-7 flex items-center justify-center text-black hover:text-[#1C9A58] hover:bg-emerald-50 rounded-md transition-colors cursor-pointer shrink-0"
                                    title="View Details"
                                >
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </button>

                                @permission('medicines', 'edit')
                                    <button
                                        type="button"
                                        @click="$store.quickMedicineModal.openEdit(med, categories)"
                                        class="w-7 h-7 flex items-center justify-center text-black hover:text-blue-700 hover:bg-blue-50 rounded-md transition-colors cursor-pointer shrink-0"
                                        title="Edit Medicine"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endpermission

                                @admin
                                    <button
                                        type="button"
                                        @click="confirmDelete(med)"
                                        class="w-7 h-7 flex items-center justify-center text-black hover:text-rose-700 hover:bg-rose-50 rounded-md transition-colors cursor-pointer shrink-0"
                                        title="Delete Medicine"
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

    {{-- Integrated Pagination Footer (Matches Medicine Counter) --}}
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-3 sm:px-4 py-2.5 bg-slate-50 border-t border-slate-300 text-xs text-black font-semibold">
        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 sm:gap-3">
            <span>
                Showing <strong class="font-bold text-black" x-text="paginationStart"></strong>
                to <strong class="font-bold text-black" x-text="paginationEnd"></strong>
                of <strong class="font-bold text-black" x-text="filteredMedicines.length"></strong> items
            </span>

            <div class="flex items-center gap-1.5">
                <span class="text-black font-bold text-xs">Show</span>
                <select
                    x-model.number="rowsPerPage"
                    @change="currentPage = 1"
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

        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="if (currentPage > 1) currentPage--"
                :disabled="currentPage <= 1"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-black disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
            >
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                <span>Prev</span>
            </button>

            <span class="px-1.5 font-bold text-black">
                Page <strong x-text="Math.min(currentPage, totalPages)"></strong> of <strong x-text="totalPages"></strong>
            </span>

            <button
                type="button"
                @click="if (currentPage < totalPages) currentPage++"
                :disabled="currentPage >= totalPages"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-black disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
            >
                <span>Next</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
</div>

{{-- =========================================================================
     B. CARD GRID VIEW (Optional Toggle)
     ========================================================================= --}}
<div
    x-cloak
    x-show="filteredMedicines.length > 0 && viewMode === 'cards'"
    class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5"
>
    <template x-for="med in paginatedMedicines" :key="'card-' + (med.id || med.medicineId)">
        <div class="bg-white rounded-xl border border-slate-300 shadow-xs p-4 flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-black text-sm truncate" x-text="cleanName(med)"></p>
                    <p class="text-xs text-black font-medium truncate mt-0.5" x-text="med.genericName || '—'"></p>
                </div>
                <span class="font-mono text-xs font-extrabold text-[#1C9A58] shrink-0" x-text="formatPrice(med.sellingPrice)"></span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-mono font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300" x-text="med.strength || 'N/A'"></span>
                <span class="text-[10px] font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300" x-text="med.type || 'Tablet'"></span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold border" :class="stockBadgeClass(med)">
                    <span class="w-1.5 h-1.5 rounded-full" :class="stockDotClass(med)"></span>
                    <span x-text="detailStockQty(med) > 0 ? (detailStockQty(med) + ' units') : 'Out of Stock'"></span>
                </span>
            </div>

            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="font-mono font-bold text-black" x-text="'Rack ' + shortRack(med.rack) + ' • Shelf ' + shortShelf(med.shelf)"></span>
                <div class="flex items-center gap-1">
                    <button type="button" @click="openDetailsModal(med)" class="w-7 h-7 flex items-center justify-center rounded-md text-black hover:bg-emerald-50 hover:text-[#1C9A58] cursor-pointer" title="View Details">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    </button>
                    @permission('medicines', 'edit')
                        <button type="button" @click="$store.quickMedicineModal.openEdit(med, categories)" class="w-7 h-7 flex items-center justify-center rounded-md text-black hover:bg-blue-50 hover:text-blue-700 cursor-pointer" title="Edit Medicine">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                    @endpermission
                    @admin
                        <button type="button" @click="confirmDelete(med)" class="w-7 h-7 flex items-center justify-center rounded-md text-black hover:bg-rose-50 hover:text-rose-700 cursor-pointer" title="Delete Medicine">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    @endadmin
                </div>
            </div>
        </div>
    </template>
</div>
