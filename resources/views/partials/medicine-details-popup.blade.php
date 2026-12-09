@php
    $medVar = $medVar ?? 'selectedMedicine';
    $closeFn = $closeFn ?? 'closeDetailsModal()';
    $editMode = $editMode ?? 'modal'; // 'modal' (on /medicines) or 'link' (on /counter)
@endphp

<div
    x-cloak
    x-show="showDetailsModal && {{ $medVar }}"
    x-transition.opacity
    @keydown.escape.window="if (showDetailsModal && !$store.quickBatchModal.open && !$store.quickAdjustModal.open && !$store.quickMedicineModal.open) {{ $closeFn }}"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/55 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="if (!$store.quickBatchModal.open && !$store.quickAdjustModal.open && !$store.quickMedicineModal.open) {{ $closeFn }}"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-3xl max-h-[88dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- =================================================================
             1. CLEAN WHITE IDENTITY HEADER
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-4 bg-white border-b border-slate-200 flex items-start justify-between gap-2.5 sm:gap-3 shrink-0">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-[#1C9A58] flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <i data-lucide="pill" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <h2
                            class="text-base sm:text-lg font-bold text-black tracking-tight leading-snug"
                            x-text="cleanName({{ $medVar }})"
                        ></h2>
                        <span
                            x-show="{{ $medVar }}?.type"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
                            x-text="{{ $medVar }}?.type"
                        ></span>
                        <span
                            x-show="{{ $medVar }}?.strength"
                            class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200"
                            x-text="{{ $medVar }}?.strength"
                        ></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-black mt-1">
                        <span
                            @click="copyToClipboard({{ $medVar }}?.medicineId, 'Medicine ID')"
                            class="font-mono text-[11px] font-bold text-black bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 rounded border border-slate-200 cursor-pointer transition-colors"
                            title="Click to copy Medicine ID"
                            x-text="{{ $medVar }}?.medicineId"
                        ></span>

                        <span
                            x-show="{{ $medVar }}?.genericName"
                            @click="copyToClipboard({{ $medVar }}?.genericName, 'Generic Formula')"
                            class="inline-flex items-center gap-1 text-[11px] text-black cursor-pointer hover:underline"
                            title="Click to copy Generic Formulation"
                        >
                            <i data-lucide="flask-conical" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Generic:</span>
                            <strong class="font-bold text-black" x-text="{{ $medVar }}?.genericName"></strong>
                        </span>
                    </div>
                </div>
            </div>

            <button
                type="button"
                @click="{{ $closeFn }}"
                class="p-1.5 rounded-lg text-black hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                aria-label="Close details"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- =================================================================
             2. SCROLLABLE MODAL BODY
             ================================================================= --}}
        <div class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-2.5 sm:space-y-3.5 flex-1 bg-white">
            {{-- 4 Key Metric Cards (Price, Stock, Category, Shelf Rack) --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-2.5">
                {{-- PRICE --}}
                <div
                    @click="copyToClipboard({{ $medVar }}?.sellingPrice, 'Selling Price')"
                    class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50/70 transition-colors cursor-pointer"
                    title="Click to copy selling price"
                >
                    <div class="flex items-center gap-1 text-[11px] font-bold text-emerald-800 uppercase tracking-wider">
                        <i data-lucide="dollar-sign" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                        <span>Price</span>
                    </div>
                    <p
                        class="text-base sm:text-lg font-extrabold text-[#1C9A58] mt-1 tabular-nums"
                        x-text="formatPrice({{ $medVar }}?.sellingPrice)"
                    ></p>
                </div>

                {{-- STOCK --}}
                <div
                    class="p-3 rounded-xl border transition-colors"
                    :class="detailStockQty({{ $medVar }}) <= 0
                        ? 'border-rose-200 bg-rose-50/40'
                        : (detailStockQty({{ $medVar }}) <= ({{ $medVar }}?.minStockAlert || lowStockThreshold)
                            ? 'border-amber-200 bg-amber-50/40'
                            : 'border-emerald-200 bg-emerald-50/40')"
                >
                    <div class="flex items-center justify-between gap-1 text-[11px] font-bold uppercase tracking-wider">
                        <span class="flex items-center gap-1 text-black">
                            <i data-lucide="boxes" class="w-3.5 h-3.5 text-black shrink-0"></i>
                            <span>Stock</span>
                        </span>
                        <span
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full border"
                            :class="detailStockQty({{ $medVar }}) <= 0
                                ? 'text-rose-700 bg-rose-100 border-rose-300'
                                : (detailStockQty({{ $medVar }}) <= ({{ $medVar }}?.minStockAlert || lowStockThreshold)
                                    ? 'text-amber-800 bg-amber-100 border-amber-300'
                                    : 'text-emerald-800 bg-emerald-100 border-emerald-300')"
                            x-text="detailStockQty({{ $medVar }}) <= 0 ? 'OUT' : (detailStockQty({{ $medVar }}) <= ({{ $medVar }}?.minStockAlert || lowStockThreshold) ? 'LOW' : 'IN STOCK')"
                        ></span>
                    </div>
                    <p class="text-base sm:text-lg font-extrabold text-black mt-1 tabular-nums">
                        <span x-text="detailStockQty({{ $medVar }})"></span>
                        <span class="text-xs font-semibold text-black">units</span>
                    </p>
                </div>

                {{-- CATEGORY --}}
                <div
                    @click="copyToClipboard({{ $medVar }}?.category, 'Category')"
                    class="p-3 rounded-xl border border-blue-200 bg-blue-50/40 hover:bg-blue-50/70 transition-colors cursor-pointer"
                    title="Click to copy category"
                >
                    <div class="flex items-center gap-1 text-[11px] font-bold text-blue-800 uppercase tracking-wider">
                        <i data-lucide="tag" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
                        <span>Category</span>
                    </div>
                    <p
                        class="text-xs sm:text-sm font-bold text-black mt-1 truncate"
                        :title="{{ $medVar }}?.category || 'General'"
                        x-text="{{ $medVar }}?.category || 'General'"
                    ></p>
                </div>

                {{-- SHELF RACK --}}
                <div
                    @click="copyToClipboard(detailLocation({{ $medVar }}), 'Shelf Location')"
                    class="p-3 rounded-xl border border-purple-200 bg-purple-50/40 hover:bg-purple-50/70 transition-colors cursor-pointer"
                    title="Click to copy shelf rack"
                >
                    <div class="flex items-center gap-1 text-[11px] font-bold text-purple-800 uppercase tracking-wider">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-purple-600 shrink-0"></i>
                        <span>Shelf Rack</span>
                    </div>
                    <p
                        class="text-xs sm:text-sm font-bold text-black font-mono mt-1 truncate"
                        x-text="detailLocation({{ $medVar }})"
                    ></p>
                </div>
            </div>

            {{-- ACTIVE BATCHES SECTION --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-[#1C9A58] border border-emerald-200 flex items-center justify-center shrink-0">
                            <i data-lucide="layers" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-black">
                                Active Batches (<span x-text="detailBatches({{ $medVar }}).length"></span>)
                            </h4>
                            <p class="text-[11px] text-black font-medium">
                                Batches in inventory with expiry dates &amp; rates
                            </p>
                        </div>
                    </div>

                    @permission('inventory', 'add')
                        <button
                            type="button"
                            @click.stop="$store.quickBatchModal.openAdd({{ $medVar }})"
                            class="inline-flex items-center gap-1 text-xs font-bold text-[#1C9A58] hover:text-white bg-emerald-50 hover:bg-[#1C9A58] border border-emerald-300 px-2.5 py-1 rounded-lg transition-colors whitespace-nowrap cursor-pointer"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Add Batch</span>
                        </button>
                    @endpermission
                </div>

                {{-- Empty Batches --}}
                <template x-if="detailBatches({{ $medVar }}).length === 0">
                    <div class="p-4 rounded-lg border border-dashed border-slate-200 text-center bg-slate-50/50">
                        <p class="text-xs font-bold text-black">No stock batches registered yet for this medicine.</p>
                        <p class="text-[11px] text-black mt-0.5">Register a batch in Inventory to start dispensing at the counter.</p>
                    </div>
                </template>

                {{-- Batches List --}}
                <div x-show="detailBatches({{ $medVar }}).length > 0" class="space-y-2 max-h-52 overflow-y-auto pr-0.5">
                    <template x-for="b in detailBatches({{ $medVar }})" :key="b.batchId || b.id || b.batchNumber">
                        <div class="p-2.5 sm:p-3 rounded-lg border border-slate-200 bg-slate-50/60 hover:bg-emerald-50/30 hover:border-emerald-300 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                            {{-- Left: Batch #, Validity Pill, Expiry --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    @click="copyToClipboard(b.batchNumber, 'Batch Number')"
                                    class="font-mono text-xs font-bold text-black bg-white px-2 py-0.5 rounded border border-slate-300 shadow-2xs cursor-pointer"
                                    title="Click to copy batch number"
                                    x-text="b.batchNumber"
                                ></span>

                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                    :class="batchValidityClass(b)"
                                    x-text="batchValidityLabel(b)"
                                ></span>

                                <span class="text-[11px] text-black font-medium">
                                    Exp: <strong class="font-bold text-black" x-text="formatDate(b.expiryDate)"></strong>
                                </span>
                            </div>

                            {{-- Right: Qty, Price, Adjust & Edit --}}
                            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2 sm:gap-3 pt-1 sm:pt-0 border-t sm:border-t-0 border-slate-200">
                                <div class="flex items-center gap-1">
                                    <span class="text-[10px] uppercase font-bold text-black">QTY:</span>
                                    <span class="text-black font-extrabold text-sm tabular-nums" x-text="b.availableQuantity ?? b.quantity ?? 0"></span>
                                    <span class="text-[11px] text-black">units</span>
                                </div>

                                <div class="text-[#1C9A58] font-bold text-sm tabular-nums whitespace-nowrap" x-text="formatPrice(b.sellingPrice)"></div>

                                @permission('inventory', 'edit')
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click.stop="$store.quickAdjustModal.openAdjust({{ $medVar }}, b)"
                                            class="text-[11px] font-bold text-black hover:text-[#1C9A58] bg-white hover:bg-emerald-50 border border-slate-300 hover:border-emerald-300 px-2 py-1 rounded transition-colors cursor-pointer"
                                            title="Adjust Stock Quantity"
                                        >
                                            Adjust
                                        </button>
                                        <button
                                            type="button"
                                            @click.stop="$store.quickBatchModal.openEdit({{ $medVar }}, b)"
                                            class="p-1 text-black hover:text-[#1C9A58] hover:bg-slate-200 rounded transition-colors cursor-pointer"
                                            title="Edit Batch"
                                        >
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                @endpermission
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- CLINICAL DETAILS & SPECIFICATIONS SECTION --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-md bg-slate-100 text-black flex items-center justify-center shrink-0">
                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    </div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-black">
                        Clinical Details &amp; Specifications
                    </h4>
                </div>

                <div
                    class="text-xs text-black bg-slate-50 p-2.5 rounded-lg border border-slate-200 leading-relaxed"
                    x-text="{{ $medVar }}?.usage || 'General pharmaceutical treatment'"
                ></div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs pt-0.5">
                    <div
                        @click="copyToClipboard({{ $medVar }}?.brand, 'Distributor')"
                        class="flex items-center gap-2 p-2 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 cursor-pointer transition-colors min-w-0"
                        title="Click to copy distributor"
                    >
                        <i data-lucide="truck" class="w-3.5 h-3.5 text-[#1C9A58] shrink-0"></i>
                        <span class="font-medium text-black">Distributor:</span>
                        <span class="font-bold text-black truncate" x-text="{{ $medVar }}?.brand || 'N/A'"></span>
                    </div>

                    <div
                        @click="copyToClipboard({{ $medVar }}?.manufacturer, 'Manufacturer')"
                        class="flex items-center gap-2 p-2 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 cursor-pointer transition-colors min-w-0"
                        title="Click to copy manufacturer"
                    >
                        <i data-lucide="building-2" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i>
                        <span class="font-medium text-black">Manufacturer:</span>
                        <span class="font-bold text-black truncate" x-text="{{ $medVar }}?.manufacturer || 'N/A'"></span>
                    </div>

                    <div
                        @click="copyToClipboard({{ $medVar }}?.formula || {{ $medVar }}?.genericName, 'Formula')"
                        class="flex items-center gap-2 p-2 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 cursor-pointer transition-colors min-w-0"
                        title="Click to copy chemical formula"
                    >
                        <i data-lucide="flask-conical" class="w-3.5 h-3.5 text-[#1C9A58] shrink-0"></i>
                        <span class="font-medium text-black shrink-0">Formula:</span>
                        <span class="font-mono font-bold text-[11px] text-black truncate" x-text="{{ $medVar }}?.formula || {{ $medVar }}?.genericName || 'N/A'"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- =================================================================
             3. FOOTER BAR
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 sm:gap-2.5 shrink-0">
            <div class="flex items-center gap-2 text-xs font-semibold text-black">
                <span
                    class="w-2 h-2 rounded-full shrink-0"
                    :class="detailStockQty({{ $medVar }}) <= 0 ? 'bg-rose-500' : (detailStockQty({{ $medVar }}) <= ({{ $medVar }}?.minStockAlert || lowStockThreshold) ? 'bg-amber-500' : 'bg-[#1C9A58]')"
                ></span>
                <span>
                    <strong class="font-bold text-black" x-text="detailStockQty({{ $medVar }})"></strong> units total in
                    <strong class="font-bold text-black" x-text="detailBatches({{ $medVar }}).length"></strong>
                    <span x-text="detailBatches({{ $medVar }}).length === 1 ? 'batch' : 'batches'"></span>
                </span>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="{{ $closeFn }}"
                    class="flex-1 sm:flex-none text-xs font-bold px-4 py-2 rounded-lg border border-slate-300 bg-white text-black hover:bg-slate-100 cursor-pointer transition-all text-center"
                >
                    Close
                </button>

                @permission('medicines', 'edit')
                    @if ($editMode === 'modal')
                        <button
                            type="button"
                            @click="switchToEditFromDetails()"
                            class="flex-1 sm:flex-none bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-xs px-4 py-2 rounded-lg shadow-2xs cursor-pointer transition-all inline-flex items-center justify-center gap-1.5"
                        >
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span>Edit Medicine</span>
                        </button>
                    @else
                        <button
                            type="button"
                            @click.stop="$store.quickMedicineModal.openEdit({{ $medVar }}, categories)"
                            class="flex-1 sm:flex-none bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-xs px-4 py-2 rounded-lg shadow-2xs cursor-pointer transition-all inline-flex items-center justify-center gap-1.5"
                        >
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span>Edit Medicine</span>
                        </button>
                    @endif
                @endpermission
            </div>
        </div>
    </div>
</div>
