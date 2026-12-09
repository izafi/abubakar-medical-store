{{-- =========================================================================
     GLOBAL ADJUST STOCK MODAL (Mirrors admin/src/components/inventory/StockAdjustModal.jsx)
     Triggered from the Medicine Details Popup on any page via $store.quickAdjustModal
     ========================================================================= --}}
<div
    x-data
    x-cloak
    x-show="$store.quickAdjustModal.open"
    x-transition.opacity
    @keydown.escape.window="if ($store.quickAdjustModal.open) $store.quickAdjustModal.close()"
    class="fixed inset-0 z-[60] flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="$store.quickAdjustModal.close()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-2xl max-h-[86dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- =================================================================
             1. MODAL HEADER
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-4 bg-white border-b border-slate-200 flex items-start justify-between gap-2.5 sm:gap-3 shrink-0">
            <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 via-[#1C9A58] to-teal-400 text-white shadow-xs flex items-center justify-center shrink-0">
                    <i data-lucide="boxes" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base sm:text-lg font-bold text-black tracking-tight leading-tight">
                            Adjust Stock: <span x-text="$store.quickAdjustModal.batch?.batchNumber || ''"></span>
                        </h3>
                        <span class="bg-blue-100 text-blue-900 border border-blue-300 px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-2xs">
                            Physical Inventory
                        </span>
                    </div>
                    <p class="text-[11px] sm:text-xs text-black font-medium mt-0.5 sm:truncate">
                        Medicine: <strong class="font-bold text-black" x-text="$store.quickAdjustModal.medicineLabel"></strong>
                        &bull; Stock: <strong class="font-bold text-black" x-text="$store.quickAdjustModal.currentQty + ' units'"></strong>
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.quickAdjustModal.close()"
                class="p-1.5 rounded-lg text-black hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                aria-label="Close adjust stock modal"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- =================================================================
             2. SCROLLABLE BODY
             ================================================================= --}}
        <form
            novalidate
            @submit.prevent="$store.quickAdjustModal.submit()"
            class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-2.5 sm:space-y-3.5 flex-1 bg-white"
        >
            {{-- CARD 1: 1. ADJUSTMENT OPERATION --}}
            <div class="p-3.5 rounded-xl border border-slate-200/90 bg-gradient-to-br from-slate-50/50 via-white to-emerald-50/20 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-1.5 rounded-lg shadow-2xs shrink-0">
                            <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
                        </span>
                        <div>
                            <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                                1. Adjustment Operation
                            </h4>
                            <p class="text-[11px] text-black font-medium hidden sm:block">
                                Select whether you are adding incoming stock, removing units, or resetting the shelf count
                            </p>
                        </div>
                    </div>

                    <span
                        class="text-[11px] font-bold text-black bg-slate-100 px-2.5 py-0.5 rounded-md border border-slate-300 shadow-2xs shrink-0"
                        x-text="$store.quickAdjustModal.operation === 'ADD' ? 'Adding (+)' : ($store.quickAdjustModal.operation === 'REMOVE' ? 'Removing (-)' : 'Recount (=)')"
                    ></span>
                </div>

                <div class="grid grid-cols-3 gap-1.5 sm:gap-2.5">
                    {{-- Add (+) --}}
                    <button
                        type="button"
                        @click="$store.quickAdjustModal.setOperation('ADD')"
                        class="p-2 sm:p-3 rounded-xl text-left transition-all cursor-pointer flex flex-col justify-between gap-1.5 sm:gap-2 min-w-0 overflow-hidden"
                        :class="$store.quickAdjustModal.operation === 'ADD'
                            ? 'border-2 border-emerald-500 bg-gradient-to-br from-emerald-50 via-white to-teal-50/30 shadow-xs ring-1 ring-emerald-400'
                            : 'border border-slate-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/30'"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="p-1 sm:p-1.5 rounded-lg bg-emerald-100 text-emerald-700 shrink-0">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            </span>
                            <span class="hidden sm:inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Inbound
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-bold text-black leading-tight">Add (+)</p>
                            <p class="text-[10px] text-black font-medium hidden sm:block">New shipment delivery</p>
                        </div>
                    </button>

                    {{-- Remove (-) --}}
                    <button
                        type="button"
                        @click="$store.quickAdjustModal.setOperation('REMOVE')"
                        class="p-2 sm:p-3 rounded-xl text-left transition-all cursor-pointer flex flex-col justify-between gap-1.5 sm:gap-2 min-w-0 overflow-hidden"
                        :class="$store.quickAdjustModal.operation === 'REMOVE'
                            ? 'border-2 border-rose-500 bg-gradient-to-br from-rose-50 via-white to-red-50/30 shadow-xs ring-1 ring-rose-400'
                            : 'border border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50/30'"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="p-1 sm:p-1.5 rounded-lg bg-rose-100 text-rose-700 shrink-0">
                                <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                            </span>
                            <span class="hidden sm:inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200">
                                Outbound
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-bold text-black leading-tight">Remove (&minus;)</p>
                            <p class="text-[10px] text-black font-medium hidden sm:block">Damage / write-off</p>
                        </div>
                    </button>

                    {{-- Set Count (=) --}}
                    <button
                        type="button"
                        @click="$store.quickAdjustModal.setOperation('SET')"
                        class="p-2 sm:p-3 rounded-xl text-left transition-all cursor-pointer flex flex-col justify-between gap-1.5 sm:gap-2 min-w-0 overflow-hidden"
                        :class="$store.quickAdjustModal.operation === 'SET'
                            ? 'border-2 border-blue-500 bg-gradient-to-br from-blue-50 via-white to-indigo-50/30 shadow-xs ring-1 ring-blue-400'
                            : 'border border-slate-200 bg-white hover:border-blue-300 hover:bg-blue-50/30'"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="p-1 sm:p-1.5 rounded-lg bg-blue-100 text-blue-700 shrink-0">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            </span>
                            <span class="hidden sm:inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200">
                                Audit
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-bold text-black leading-tight">Set (=)</p>
                            <p class="text-[10px] text-black font-medium hidden sm:block">Shelf recount</p>
                        </div>
                    </button>
                </div>
            </div>

            {{-- CARD 2: 2. UNITS QUANTITY & SHELF PREVIEW --}}
            <div class="p-3.5 rounded-xl border border-blue-200/90 bg-gradient-to-br from-blue-50/50 via-white to-indigo-50/20 shadow-2xs space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-blue-100">
                    <span class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-1.5 rounded-lg shadow-2xs shrink-0">
                        <i data-lucide="package-check" class="w-3.5 h-3.5"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                            2. Units Quantity &amp; Shelf Preview
                        </h4>
                        <p class="text-[11px] text-black font-medium hidden sm:block">
                            Enter quantity and review computed final shelf count
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                    {{-- Quantity Input --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1.5">
                            <span x-text="$store.quickAdjustModal.operation === 'ADD'
                                ? 'Units to Add (+)'
                                : ($store.quickAdjustModal.operation === 'REMOVE'
                                    ? 'Units to Remove (-)'
                                    : 'Exact Units Count on Shelf (=)')"></span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="1"
                            x-model="$store.quickAdjustModal.amount"
                            @input="$store.quickAdjustModal.error = ''"
                            placeholder="e.g. 20"
                            class="w-full h-10 px-3.5 text-sm font-bold bg-white border rounded-xl text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickAdjustModal.error
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200 bg-rose-50/20'
                                : 'border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:ring-blue-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickAdjustModal.error"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickAdjustModal.error"
                        ></p>
                        <p
                            x-show="!$store.quickAdjustModal.error"
                            class="text-[11px] text-black font-medium mt-1"
                        >
                            Positive integer units count
                        </p>
                    </div>

                    {{-- Calculation Preview Card --}}
                    <div class="p-3 bg-white rounded-xl border border-blue-200/90 shadow-2xs text-xs space-y-1.5">
                        <div class="flex items-center justify-between pb-1.5 border-b border-slate-100">
                            <span class="text-[11px] font-bold text-black uppercase tracking-wider">Calculation Preview</span>
                            <span class="text-[10px] text-black font-medium">Live Audit</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-black font-medium">Current Shelf Stock:</span>
                            <span class="font-bold text-black tabular-nums" x-text="$store.quickAdjustModal.currentQty + ' units'"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-black font-medium">Adjustment Delta:</span>
                            <span
                                class="font-bold tabular-nums"
                                :class="$store.quickAdjustModal.delta > 0
                                    ? 'text-[#1C9A58]'
                                    : ($store.quickAdjustModal.delta < 0 ? 'text-rose-600' : 'text-black')"
                                x-text="($store.quickAdjustModal.delta > 0 ? '+' : '') + $store.quickAdjustModal.delta + ' units'"
                            ></span>
                        </div>
                        <div class="flex justify-between items-center pt-1.5 border-t border-slate-100">
                            <span class="font-bold text-black">New Shelf Stock:</span>
                            <span
                                class="font-extrabold text-sm tabular-nums"
                                :class="$store.quickAdjustModal.newCalculatedQty < 0 ? 'text-rose-600' : 'text-[#1C9A58]'"
                                x-text="$store.quickAdjustModal.newCalculatedQty + ' units'"
                            ></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Negative Stock Guard Banner --}}
            <div
                x-cloak
                x-show="$store.quickAdjustModal.newCalculatedQty < 0"
                class="p-3 bg-rose-50 border border-rose-200 rounded-xl flex items-center gap-2 text-rose-800 text-xs font-semibold"
            >
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-600"></i>
                <span>
                    Negative stock violation! You cannot reduce stock by more than currently available units (<span x-text="$store.quickAdjustModal.currentQty"></span>).
                </span>
            </div>

            {{-- CARD 3: AUDIT REASON & QUICK SELECT REASONS --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-2.5">
                <label class="flex items-center gap-1.5 text-xs font-bold text-black">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-black shrink-0"></i>
                    <span>Audit Reason (Recorded in Stock History)</span>
                    <span class="text-rose-600">*</span>
                </label>

                <input
                    type="text"
                    x-model="$store.quickAdjustModal.reason"
                    @input="$store.quickAdjustModal.error = ''"
                    placeholder="State the reason for this physical count adjustment"
                    class="w-full h-9 px-3 text-xs font-semibold bg-white border border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                >

                <div>
                    <span class="text-[11px] font-bold text-black block mb-1.5">Quick Select Reasons:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="sug in $store.quickAdjustModal.reasonSuggestions" :key="sug">
                            <button
                                type="button"
                                @click="$store.quickAdjustModal.selectReason(sug)"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-all cursor-pointer"
                                :class="$store.quickAdjustModal.reason === sug
                                    ? 'bg-[#1C9A58] text-white border-[#1C9A58] shadow-2xs'
                                    : 'bg-slate-50 text-black border-slate-200 hover:bg-slate-100 hover:border-slate-300'"
                                x-text="'+ ' + sug"
                            ></button>
                        </template>
                    </div>
                </div>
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
                    @click="$store.quickAdjustModal.close()"
                    class="flex-1 sm:flex-none text-xs font-bold px-3 sm:px-4 py-2 rounded-lg border border-slate-300 bg-white text-black hover:bg-slate-100 cursor-pointer transition-all text-center whitespace-nowrap"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="$store.quickAdjustModal.submit()"
                    :disabled="$store.quickAdjustModal.saving"
                    class="flex-1 sm:flex-none bg-[#1C9A58] hover:bg-[#158046] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs px-3 sm:px-4 py-2 rounded-lg shadow-2xs cursor-pointer transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span x-text="$store.quickAdjustModal.saving ? 'Applying...' : 'Apply Stock Update'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
