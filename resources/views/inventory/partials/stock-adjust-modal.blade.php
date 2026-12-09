{{-- =========================================================================
     STOCK ADJUST MODAL: ADD / REMOVE / SET STOCK (Mirrors StockAdjustModal.jsx)
     ========================================================================= --}}
<div
    x-cloak
    x-show="showAdjustModal && adjustingBatch"
    @keydown.escape.window="if (showAdjustModal && !isAdjustingStock) closeAdjustModal()"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="if (!isAdjustingStock) closeAdjustModal()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-xl max-h-[88dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- Modal Header --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-3.5 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-[#1C9A58] text-white flex items-center justify-center shrink-0">
                    <i data-lucide="boxes" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2
                            class="text-base font-extrabold text-black tracking-tight"
                            x-text="`Adjust Stock: ${adjustingBatch?.batchNumber || ''}`"
                        ></h2>
                        <span class="bg-blue-100 text-blue-900 border border-blue-300 px-2 py-0.5 rounded-full text-[10px] font-bold">
                            Physical Inventory
                        </span>
                    </div>
                    <p class="text-xs text-slate-700 font-medium truncate">
                        Medicine: <strong class="text-black" x-text="adjustingBatch?.medicineName"></strong> &bull;
                        Current Stock: <strong class="text-black" x-text="`${adjustCurrentQty} units`"></strong>
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="closeAdjustModal()"
                :disabled="isAdjustingStock"
                class="p-1.5 rounded-lg text-slate-500 hover:text-black hover:bg-slate-200/70 transition-colors cursor-pointer"
                aria-label="Close modal"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- Body --}}
        <form id="stockAdjustForm" @submit.prevent="submitStockAdjustment()" class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-3 sm:space-y-3.5 flex-1">
            {{-- 1. Choose Adjustment Operation (ADD | REMOVE | SET) --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold text-black uppercase tracking-wider">1. Adjustment Operation</h3>
                    <span
                        class="text-[11px] font-bold text-black bg-white px-2 py-0.5 rounded border border-slate-300"
                        x-text="adjustForm.operation === 'ADD' ? 'Adding (+)' : (adjustForm.operation === 'REMOVE' ? 'Removing (-)' : 'Recount (=)')"
                    ></span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    {{-- Add (+) --}}
                    <button
                        type="button"
                        @click="setAdjustOperation('ADD')"
                        :class="adjustForm.operation === 'ADD'
                            ? 'border-2 border-emerald-500 bg-emerald-50/80 ring-1 ring-emerald-400'
                            : 'border border-slate-200 bg-white hover:border-emerald-300'"
                        class="p-2.5 rounded-xl text-left transition-all cursor-pointer space-y-1"
                    >
                        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">Inbound</span>
                        <p class="text-xs font-extrabold text-black">Add (+)</p>
                        <p class="text-[10px] text-slate-600 font-medium hidden sm:block">New shipment</p>
                    </button>

                    {{-- Remove (-) --}}
                    <button
                        type="button"
                        @click="setAdjustOperation('REMOVE')"
                        :class="adjustForm.operation === 'REMOVE'
                            ? 'border-2 border-rose-500 bg-rose-50/80 ring-1 ring-rose-400'
                            : 'border border-slate-200 bg-white hover:border-rose-300'"
                        class="p-2.5 rounded-xl text-left transition-all cursor-pointer space-y-1"
                    >
                        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-800">Outbound</span>
                        <p class="text-xs font-extrabold text-black">Remove (-)</p>
                        <p class="text-[10px] text-slate-600 font-medium hidden sm:block">Damage / disposal</p>
                    </button>

                    {{-- Set Count (=) --}}
                    <button
                        type="button"
                        @click="setAdjustOperation('SET')"
                        :class="adjustForm.operation === 'SET'
                            ? 'border-2 border-blue-500 bg-blue-50/80 ring-1 ring-blue-400'
                            : 'border border-slate-200 bg-white hover:border-blue-300'"
                        class="p-2.5 rounded-xl text-left transition-all cursor-pointer space-y-1"
                    >
                        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-100 text-blue-800">Audit</span>
                        <p class="text-xs font-extrabold text-black">Set Count (=)</p>
                        <p class="text-[10px] text-slate-600 font-medium hidden sm:block">Shelf recount</p>
                    </button>
                </div>
            </div>

            {{-- 2. Units Quantity & Live Shelf Calculation Preview --}}
            <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50/40 space-y-2.5">
                <h3 class="text-xs font-extrabold text-black uppercase tracking-wider">2. Units Quantity &amp; Shelf Preview</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            <span x-text="adjustForm.operation === 'ADD'
                                ? 'Units to Add (+)'
                                : (adjustForm.operation === 'REMOVE' ? 'Units to Remove (-)' : 'Exact Units on Shelf (=)')"></span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            x-model="adjustForm.amount"
                            @input="adjustError = ''"
                            placeholder="e.g., 20"
                            class="w-full h-10 px-3 text-sm font-extrabold bg-white border border-slate-300 rounded-xl text-black focus:outline-none focus:border-blue-600"
                        />
                        <p x-show="adjustError" class="text-[11px] text-rose-600 font-semibold mt-1" x-text="adjustError"></p>
                    </div>

                    {{-- Live Calculation Card --}}
                    <div class="p-3 bg-white rounded-xl border border-blue-200 text-xs space-y-1.5">
                        <div class="flex justify-between items-center pb-1 border-b border-slate-100">
                            <span class="text-[10px] font-extrabold text-black uppercase">Calculation Preview</span>
                            <span class="text-[10px] text-slate-500 font-semibold">Live Audit</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Current Shelf Stock:</span>
                            <span class="font-bold text-black" x-text="`${adjustCurrentQty} units`"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Adjustment Delta:</span>
                            <span
                                class="font-bold"
                                :class="adjustDelta > 0 ? 'text-emerald-700' : (adjustDelta < 0 ? 'text-rose-600' : 'text-slate-500')"
                                x-text="`${adjustDelta > 0 ? '+' : ''}${adjustDelta} units`"
                            ></span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-slate-100">
                            <span class="font-bold text-black">New Shelf Stock:</span>
                            <span
                                class="font-black text-sm tabular-nums"
                                :class="adjustNewQty < 0 ? 'text-rose-600' : 'text-[#1C9A58]'"
                                x-text="`${adjustNewQty} units`"
                            ></span>
                        </div>
                    </div>
                </div>

                {{-- Negative Stock Warning --}}
                <div
                    x-show="adjustNewQty < 0"
                    class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs font-semibold"
                >
                    Negative stock violation! Cannot reduce stock below 0 units.
                </div>
            </div>

            {{-- 3. Mandatory Audit Reason & Quick Suggestions --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5">
                <label class="block text-xs font-bold text-black">
                    Audit Reason (Recorded in Stock History) <span class="text-rose-600">*</span>
                </label>
                <input
                    type="text"
                    x-model="adjustForm.reason"
                    @input="adjustError = ''"
                    required
                    placeholder="State the reason for this physical count adjustment..."
                    class="w-full h-9 px-3 text-xs font-semibold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-[#1C9A58]"
                />

                <div>
                    <span class="text-[10px] font-bold text-slate-600 block mb-1">Quick Select Reasons:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="sug in reasonSuggestions" :key="sug">
                            <button
                                type="button"
                                @click="adjustForm.reason = sug; adjustError = ''"
                                :class="adjustForm.reason === sug
                                    ? 'bg-[#1C9A58] text-white border-[#1C9A58]'
                                    : 'bg-slate-50 text-black border-slate-200 hover:border-[#1C9A58]'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold border transition-all cursor-pointer"
                                x-text="`+ ${sug}`"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>
        </form>

        {{-- Footer --}}
        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2.5 shrink-0">
            <button
                type="button"
                @click="closeAdjustModal()"
                :disabled="isAdjustingStock"
                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition-colors cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="submit"
                form="stockAdjustForm"
                :disabled="isAdjustingStock || adjustNewQty < 0"
                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <span x-show="!isAdjustingStock">Apply Stock Update</span>
                <span x-show="isAdjustingStock">Updating...</span>
            </button>
        </div>
    </div>
</div>
