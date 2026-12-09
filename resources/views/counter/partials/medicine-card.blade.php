{{-- =========================================================================
     MEDICINE COUNTER CARD (Mirrors MedicineCard.jsx + FEFO Batch & Stepper)
     ========================================================================= --}}
<div class="flex flex-col justify-between h-full min-w-0 bg-white rounded-xl border border-slate-300 hover:border-[#1C9A58] p-4 shadow-xs hover:shadow-md transition-all">
    <div>
        {{-- Top Header: IDs, Type, Category & Selling Price --}}
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-1 flex-wrap mb-1.5">
                    <span
                        class="font-mono text-[10px] font-bold text-black bg-slate-100 px-1.5 py-0.5 rounded border border-slate-300"
                        x-text="med.medicineId"
                    ></span>
                    <span
                        class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200"
                        x-text="med.type"
                    ></span>
                    <span
                        class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-[#0F3A2C] border border-emerald-200 truncate max-w-[110px]"
                        x-text="med.category"
                    ></span>
                </div>

                <h3
                    @click="openDetailsModal(med)"
                    class="font-extrabold text-sm text-black leading-snug hover:text-[#1C9A58] cursor-pointer transition-colors"
                    x-text="cleanName(med)"
                ></h3>
                <p class="text-[11px] text-slate-600 font-semibold mt-0.5 truncate" x-text="`${med.genericName || ''} • ${med.strength || ''}`"></p>
            </div>

            <div class="text-right shrink-0">
                <span
                    class="font-black text-sm sm:text-base text-[#1C9A58] tabular-nums"
                    x-text="formatPrice(activeBatchPrice(med))"
                ></span>
                <span class="block text-[9px] font-bold text-slate-500 uppercase">Per Unit</span>
            </div>
        </div>

        {{-- Rack / Shelf Location & Stock Availability Badge --}}
        <div class="mt-3 pt-2.5 border-t border-slate-200 space-y-2 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1 text-black font-bold text-[11px] min-w-0 truncate">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-purple-600 shrink-0"></i>
                    <span class="truncate" x-text="`${activeBatchRack(med)}, ${activeBatchShelf(med)}`"></span>
                </span>

                <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border"
                    :class="stockBadgeClass(med)"
                >
                    <span class="w-1.5 h-1.5 rounded-full" :class="stockDotClass(med)"></span>
                    <span x-text="stockBadgeText(med)"></span>
                </span>
            </div>

            {{-- FEFO Batch Selector Dropdown --}}
            <div>
                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                    FEFO Sellable Batch (Earliest Expiry First)
                </label>
                <template x-if="med.availableBatches && med.availableBatches.length > 0">
                    <select
                        :value="selectedBatchIdFor(med)"
                        @change="selectBatchFor(med, $event.target.value)"
                        class="w-full h-8 px-2 rounded-lg border border-slate-300 bg-slate-50 hover:bg-white text-[11px] font-mono font-bold text-black focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                    >
                        <template x-for="b in med.availableBatches" :key="b.batchId">
                            <option
                                :value="b.batchId"
                                x-text="`${b.batchNumber} • Exp ${formatDateLabel(b.expiryDate)} (${b.availableQuantity} left)`"
                            ></option>
                        </template>
                    </select>
                </template>
                <template x-if="!med.availableBatches || med.availableBatches.length === 0">
                    <div class="h-8 px-2.5 rounded-lg border border-rose-200 bg-rose-50/70 flex items-center text-[11px] font-bold text-rose-700">
                        No non-expired sellable batch available
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Card Footer: Clinical Usage Details + Quantity Stepper + Add to POS Cart --}}
    <div class="mt-3.5 pt-3 border-t border-slate-200 space-y-2">
        <div class="flex items-center justify-between gap-2">
            {{-- Clinical Usage Details Trigger --}}
            <button
                type="button"
                @click="openDetailsModal(med)"
                class="px-2.5 h-8 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-black font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer transition-colors"
                title="View Clinical Usage & Batch Details"
            >
                <i data-lucide="eye" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                <span>Usage</span>
            </button>

            {{-- Quantity Stepper --}}
            <div class="inline-flex items-center rounded-lg border border-slate-300 bg-slate-50 overflow-hidden h-8">
                <button
                    type="button"
                    @click="decrementQty(med)"
                    :disabled="!hasSellableStock(med) || qtyFor(med) <= 1"
                    class="w-7 h-full flex items-center justify-center text-black hover:bg-slate-200 disabled:opacity-40 font-bold cursor-pointer"
                >
                    -
                </button>
                <input
                    type="number"
                    min="1"
                    :max="maxBatchQty(med)"
                    :value="qtyFor(med)"
                    @input="setQtyFor(med, $event.target.value)"
                    :disabled="!hasSellableStock(med)"
                    class="w-10 h-full text-center text-xs font-extrabold text-black bg-white border-x border-slate-300 focus:outline-none"
                />
                <button
                    type="button"
                    @click="incrementQty(med)"
                    :disabled="!hasSellableStock(med) || qtyFor(med) >= maxBatchQty(med)"
                    class="w-7 h-full flex items-center justify-center text-black hover:bg-slate-200 disabled:opacity-40 font-bold cursor-pointer"
                >
                    +
                </button>
            </div>
        </div>

        @permission('sales', 'add')
            <button
                type="button"
                @click="addToPosCart(med)"
                :disabled="!hasSellableStock(med)"
                class="w-full h-9 rounded-xl font-bold text-xs text-white bg-[#1C9A58] hover:bg-[#0F3A2C] disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs"
            >
                <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                <span x-text="hasSellableStock(med) ? 'Add to POS Cart' : 'Out of Stock'"></span>
            </button>
        @endpermission
    </div>
</div>
