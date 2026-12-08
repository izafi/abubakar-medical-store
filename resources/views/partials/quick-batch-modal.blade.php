{{-- =========================================================================
     GLOBAL REGISTER / EDIT BATCH MODAL (Mirrors admin/src/components/batches/BatchForm.jsx)
     Triggered from the Medicine Details Popup on any page via $store.quickBatchModal
     ========================================================================= --}}
<div
    x-data
    x-cloak
    x-show="$store.quickBatchModal.open"
    x-transition.opacity
    @keydown.escape.window="if ($store.quickBatchModal.open) $store.quickBatchModal.close()"
    class="fixed inset-0 z-[60] flex items-center justify-center p-3.5 sm:p-4 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="$store.quickBatchModal.close()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-28px)] sm:max-w-3xl max-h-[84dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- =================================================================
             1. MODAL HEADER
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-4 bg-white border-b border-slate-200 flex items-start justify-between gap-2.5 sm:gap-3 shrink-0">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-[#1C9A58] flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <i data-lucide="boxes" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="text-base sm:text-lg font-bold text-black tracking-tight leading-snug"
                            x-text="$store.quickBatchModal.isEditing ? ('Edit Batch: ' + ($store.quickBatchModal.form.batchNumber || '')) : 'Register New Batch'"
                        ></h3>
                        <span
                            class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border"
                            :class="$store.quickBatchModal.isEditing
                                ? 'bg-amber-100 text-amber-800 border-amber-300'
                                : 'bg-emerald-100 text-emerald-800 border-emerald-200'"
                            x-text="$store.quickBatchModal.isEditing ? 'Editing' : 'New Batch'"
                        ></span>
                    </div>
                    <p
                        class="text-xs text-black font-medium mt-0.5 truncate"
                        x-text="$store.quickBatchModal.subtitle"
                    ></p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.quickBatchModal.close()"
                class="p-1.5 rounded-lg text-black hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                aria-label="Close register batch modal"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- =================================================================
             2. SCROLLABLE FORM BODY
             ================================================================= --}}
        <form
            novalidate
            @submit.prevent="$store.quickBatchModal.submit()"
            class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-2.5 sm:space-y-3.5 flex-1 bg-white"
        >
            {{-- CARD 1: BATCH & STOCK DETAILS --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                    <div class="w-6 h-6 rounded-md bg-emerald-50 text-[#1C9A58] flex items-center justify-center shrink-0">
                        <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                    </div>
                    <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                        Batch &amp; Stock Details
                    </h4>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
                    {{-- Batch Number --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="hash" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Batch Number</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickBatchModal.form.batchNumber"
                            @input="delete $store.quickBatchModal.errors.batchNumber"
                            placeholder="e.g. BAT-2026-890"
                            class="w-full h-9 px-3 text-xs font-mono font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.batchNumber
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20'
                                : 'border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.batchNumber"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.batchNumber"
                        ></p>
                    </div>

                    {{-- Initial Quantity --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="package-check" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Initial Quantity</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="1"
                            x-model="$store.quickBatchModal.form.quantity"
                            @input="delete $store.quickBatchModal.errors.quantity"
                            placeholder="50"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.quantity
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20'
                                : 'border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.quantity"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.quantity"
                        ></p>
                    </div>

                    {{-- Distributor / Supplier --}}
                    <div class="col-span-2 sm:col-span-1">
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="building-2" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Distributor / Supplier</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickBatchModal.form.supplier"
                            placeholder="Official Pharma Agency"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                        >
                    </div>
                </div>
            </div>

            {{-- CARD 2: PRICING RATES (RS.) --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                    <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="dollar-sign" class="w-3.5 h-3.5"></i>
                    </div>
                    <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                        Pricing Rates ({{ $storeSettings->currency_symbol ?? 'Rs.' }})
                    </h4>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    {{-- Cost Price --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="dollar-sign" class="w-3 h-3 text-black shrink-0"></i>
                            <span>Cost Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }})</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="$store.quickBatchModal.form.purchasePrice"
                            @input="delete $store.quickBatchModal.errors.purchasePrice"
                            placeholder="25.00"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.purchasePrice
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20'
                                : 'border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:ring-blue-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.purchasePrice"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.purchasePrice"
                        ></p>
                    </div>

                    {{-- Retail Price --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="dollar-sign" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Retail Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }})</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="$store.quickBatchModal.form.sellingPrice"
                            @input="delete $store.quickBatchModal.errors.sellingPrice"
                            placeholder="35.00"
                            class="w-full h-9 px-3 text-xs font-bold bg-emerald-50/60 border rounded-lg text-emerald-950 focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.sellingPrice
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20'
                                : 'border-emerald-300 hover:border-emerald-500 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.sellingPrice"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.sellingPrice"
                        ></p>
                    </div>
                </div>
            </div>

            {{-- CARD 3: VALIDITY DATES & STORAGE --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                    <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    </div>
                    <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                        Validity Dates &amp; Storage
                    </h4>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    {{-- Mfg Date --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="calendar" class="w-3 h-3 text-amber-600 shrink-0"></i>
                            <span>Mfg Date</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="date"
                            x-model="$store.quickBatchModal.form.manufacturingDate"
                            @input="delete $store.quickBatchModal.errors.manufacturingDate"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.manufacturingDate
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-amber-400 focus:border-amber-500 focus:ring-amber-500/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.manufacturingDate"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.manufacturingDate"
                        ></p>
                    </div>

                    {{-- Expiry Date --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="calendar" class="w-3 h-3 text-amber-600 shrink-0"></i>
                            <span>Expiry Date</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="date"
                            x-model="$store.quickBatchModal.form.expiryDate"
                            @input="delete $store.quickBatchModal.errors.expiryDate"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.expiryDate
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-amber-400 focus:border-amber-500 focus:ring-amber-500/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.expiryDate"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.expiryDate"
                        ></p>
                    </div>

                    {{-- Storage Rack --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="map-pin" class="w-3 h-3 text-purple-600 shrink-0"></i>
                            <span>Storage Rack</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickBatchModal.form.rack"
                            placeholder="Rack A-1"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.rack
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-purple-400 focus:border-purple-600 focus:ring-purple-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.rack"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.rack"
                        ></p>
                    </div>

                    {{-- Shelf / Bin --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="map-pin" class="w-3 h-3 text-purple-600 shrink-0"></i>
                            <span>Shelf / Bin</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickBatchModal.form.shelf"
                            placeholder="Shelf 1"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickBatchModal.errors.shelf
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-purple-400 focus:border-purple-600 focus:ring-purple-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickBatchModal.errors.shelf"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickBatchModal.errors.shelf"
                        ></p>
                    </div>
                </div>
            </div>

            {{-- CARD 4: STOCK INTAKE REASON --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <label class="flex items-center gap-1.5 text-xs font-bold text-black">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-black shrink-0"></i>
                    <span>Stock Intake Reason</span>
                </label>
                <input
                    type="text"
                    x-model="$store.quickBatchModal.form.reason"
                    placeholder="New stock shipment delivery"
                    class="w-full h-9 px-3 text-xs font-semibold bg-white border border-slate-300 hover:border-slate-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                >
            </div>
        </form>

        {{-- =================================================================
             3. MODAL FOOTER
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 sm:gap-2.5 shrink-0">
            <div class="flex items-center gap-1.5 text-[11px] sm:text-xs text-black font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-[#1C9A58] shrink-0"></span>
                <span>Fields marked with <strong class="text-rose-600 font-bold">*</strong> are mandatory</span>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="$store.quickBatchModal.close()"
                    class="flex-1 sm:flex-none text-xs font-bold px-3 sm:px-4 py-2 rounded-lg border border-slate-300 bg-white text-black hover:bg-slate-100 cursor-pointer transition-all text-center whitespace-nowrap"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="$store.quickBatchModal.submit()"
                    :disabled="$store.quickBatchModal.saving"
                    class="flex-1 sm:flex-none bg-[#1C9A58] hover:bg-[#158046] disabled:opacity-60 text-white font-bold text-xs px-3 sm:px-4 py-2 rounded-lg shadow-2xs cursor-pointer transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span x-text="$store.quickBatchModal.saving ? 'Saving...' : ($store.quickBatchModal.isEditing ? 'Save Changes' : 'Register Batch Stock')"></span>
                </button>
            </div>
        </div>
    </div>
</div>
