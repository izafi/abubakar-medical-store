@extends('layouts.app')

@section('title', 'Sales & POS Billing')
@section('page_title', 'Sales & POS Billing')

@section('content')
    <div
        x-data="posManager(@js($medicines), @js($categories), @js($currentUserProfile))"
        @keydown.window="handleGlobalKeydown($event)"
        @click.outside="closeDropdown()"
        class="max-w-6xl mx-auto font-sans select-none pb-6"
    >
        {{-- =========================================================================
             MAIN SINGLE-SHEET POS BILLING CARD (Matches Reference 1-to-1)
             ========================================================================= --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-6 space-y-5">
            {{-- =================================================================
                 1. TOP 4-COLUMN BILL HEADER (Company, Buyer, Order taken by, Date)
                 ================================================================= --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                {{-- Company * --}}
                <div>
                    <label class="block text-xs font-bold text-black mb-1.5">
                        Company <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="text"
                        value="{{ $storeSettings->store_name ?? 'Abu Bakar Medical Store' }}"
                        readonly
                        class="w-full h-9 px-3 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl text-black cursor-default focus:outline-none"
                    />
                </div>

                {{-- Buyer * + Add buyer (Opens Add Buyer Modal Popup) --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-black">
                            Buyer <span class="text-rose-600">*</span>
                        </label>
                        <button
                            type="button"
                            @click="openAddBuyer()"
                            class="text-[11px] font-bold text-[#1C9A58] hover:underline cursor-pointer"
                        >
                            + Add buyer
                        </button>
                    </div>

                    <select
                        x-model="selectedBuyer"
                        data-pos-nav="buyer"
                        aria-label="Select Buyer"
                        class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer"
                    >
                        <template x-for="b in buyers" :key="b">
                            <option :value="b" x-text="b"></option>
                        </template>
                    </select>
                </div>

                {{-- Order taken by * --}}
                <div>
                    <label class="block text-xs font-bold text-black mb-1.5">
                        Order taken by <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="text"
                        value="{{ ($currentUserProfile['name'] ?? 'Staff') . ' (' . ($currentUserProfile['role'] ?? 'Admin') . ')' }}"
                        readonly
                        class="w-full h-9 px-3 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl text-black cursor-default focus:outline-none"
                    />
                </div>

                {{-- Date * (Custom Calendar Picker Popover) --}}
                <div>
                    <label class="block text-xs font-bold text-black mb-1.5">
                        Date <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="date"
                        x-model="billDate"
                        data-pos-nav="date"
                        class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-200 hover:border-[#1C9A58] rounded-xl text-black focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 cursor-pointer"
                    />
                </div>
            </div>

            {{-- =================================================================
                 2. PRODUCTS TABLE (Keyboard-First + Alphabet Search)
                 ================================================================= --}}
            <div class="space-y-2.5">
                <p class="text-[11px] font-extrabold text-black uppercase tracking-wider">Products</p>

                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    {{-- Responsive Products Table (Horizontal scroll on mobile < lg, zero scrollbar on desktop >= lg) --}}
                    <div class="w-full overflow-x-auto lg:overflow-x-hidden">
                        <table class="w-full min-w-[780px] lg:min-w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold text-black uppercase tracking-wider">
                                    <th class="py-2.5 pl-3.5 pr-2 w-[38%]">Product</th>
                                    <th class="py-2.5 px-2 w-[13%]">Pack</th>
                                    <th class="py-2.5 px-2 w-[7%] text-center">Pcs</th>
                                    <th class="py-2.5 px-2 w-[13%] text-center">Qty</th>
                                    <th class="py-2.5 px-2 w-[7%] text-center">Stock</th>
                                    <th class="py-2.5 px-2 w-[11%] text-right">Price</th>
                                    <th class="py-2.5 px-2 w-[8%] text-right">Amount</th>
                                    <th class="py-2.5 pl-1 pr-3 w-[3%]"></th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="(row, idx) in rows" :key="row.uid">
                                    <tr class="hover:bg-slate-50/40 transition-colors">
                                        {{-- PRODUCT SEARCH INPUT --}}
                                        <td class="py-2.5 pl-3.5 pr-2 align-middle">
                                            <input
                                                :id="'pos-search-' + row.uid"
                                                type="text"
                                                autocomplete="off"
                                                data-pos-nav="product"
                                                :data-pos-row="idx"
                                                data-pos-col="0"
                                                x-model="row.searchQuery"
                                                @focus="onSearchFocus(idx, $el)"
                                                @input="onSearchInput(idx, $el)"
                                                @keydown.arrow-down="onSearchArrowDown(idx, $event)"
                                                @keydown.arrow-up="onSearchArrowUp(idx, $event)"
                                                @keydown.enter.prevent="onSearchEnter(idx)"
                                                @keydown.escape.prevent="closeDropdown()"
                                                placeholder="Search product, code, or formula..."
                                                class="w-full h-9 px-3 text-xs font-semibold bg-white border border-slate-200 hover:border-slate-300 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 rounded-lg text-black placeholder:text-slate-400 focus:outline-none transition-all"
                                            />
                                        </td>

                                        {{-- PACK --}}
                                        <td class="py-2.5 px-2 align-middle">
                                            <select
                                                x-model="row.pack"
                                                data-pos-nav="pack"
                                                :data-pos-row="idx"
                                                data-pos-col="1"
                                                class="w-full h-9 px-2 text-xs font-bold bg-white border border-slate-200 rounded-lg text-black focus:outline-none focus:border-[#1C9A58] cursor-pointer"
                                            >
                                                <template x-for="p in packTypes" :key="p">
                                                    <option :value="p" x-text="p"></option>
                                                </template>
                                            </select>
                                        </td>

                                        {{-- PCS --}}
                                        <td class="py-2.5 px-2 align-middle">
                                            <input
                                                type="number"
                                                min="1"
                                                data-pos-nav="pcs"
                                                :data-pos-row="idx"
                                                data-pos-col="2"
                                                x-model.number="row.pcs"
                                                class="w-full h-9 px-2 text-xs font-bold text-center bg-white border border-slate-200 rounded-lg text-black focus:outline-none focus:border-[#1C9A58] tabular-nums"
                                            />
                                        </td>

                                        {{-- QTY STEPPER (- [1] +) --}}
                                        <td class="py-2.5 px-2 align-middle">
                                            <div class="inline-flex items-center h-9 rounded-lg border border-slate-200 bg-white overflow-hidden w-full justify-between">
                                                <button
                                                    type="button"
                                                    @click="stepQty(idx, -1)"
                                                    class="w-7 h-full flex items-center justify-center text-black hover:bg-slate-100 font-bold text-xs cursor-pointer"
                                                >&minus;</button>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    data-pos-nav="qty"
                                                    :data-pos-row="idx"
                                                    data-pos-col="3"
                                                    x-model.number="row.qty"
                                                    @change="onQtyInput(idx)"
                                                    @keydown.enter.prevent="onRowFieldEnter(idx)"
                                                    class="w-10 h-full text-center text-xs font-bold text-black focus:outline-none tabular-nums"
                                                />
                                                <button
                                                    type="button"
                                                    @click="stepQty(idx, 1)"
                                                    class="w-7 h-full flex items-center justify-center text-black hover:bg-slate-100 font-bold text-xs cursor-pointer"
                                                >+</button>
                                            </div>
                                        </td>

                                        {{-- STOCK --}}
                                        <td class="py-2.5 px-2 text-center align-middle">
                                            <span
                                                class="font-mono text-xs font-bold tabular-nums"
                                                :class="row.medicineId && row.stock <= 5 ? 'text-amber-600' : 'text-black'"
                                                x-text="row.stock"
                                            >0</span>
                                        </td>

                                        {{-- PRICE --}}
                                        <td class="py-2.5 px-2 align-middle">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                x-model.number="row.price"
                                                readonly
                                                class="w-full h-9 px-2.5 text-xs font-mono font-bold text-right bg-slate-50/70 border border-slate-200 rounded-lg text-black focus:outline-none tabular-nums"
                                            />
                                        </td>

                                        {{-- AMOUNT --}}
                                        <td class="py-2.5 px-2 text-right align-middle whitespace-nowrap">
                                            <span class="font-mono text-xs font-extrabold text-black tabular-nums" x-text="formatAmount(rowAmount(row))">0.00</span>
                                        </td>

                                        {{-- DELETE ROW --}}
                                        <td class="py-2.5 pl-1 pr-3 text-right align-middle">
                                            <button
                                                type="button"
                                                @click="removeRow(idx)"
                                                title="Remove row"
                                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 inline-flex items-center justify-center transition cursor-pointer"
                                            >
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Row Action Buttons (+ Add product, New Bill) --}}
                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                    <button
                        type="button"
                        @click="addRowAndFocus()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50/70 hover:bg-emerald-100 text-[#1C9A58] border border-emerald-200 text-xs font-bold transition cursor-pointer"
                    >
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Add product (Enter / F4)</span>
                    </button>

                    <button
                        type="button"
                        @click="newBill()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-black border border-slate-200 text-xs font-bold transition cursor-pointer"
                    >
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>New Bill (F8)</span>
                    </button>
                </div>
            </div>

            {{-- =================================================================
                 3. BOTTOM SECTION
                    - Mobile (< lg): Note -> Payment Box (center) -> Save & Print Buttons (bottom)
                    - Desktop (>= lg): Left (Note + Save Buttons), Right (Payment Box) — untouched
                 ================================================================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-x-5 lg:gap-y-4 pt-1 items-start">
                {{-- BLOCK 1: Note --}}
                <div class="order-1 lg:order-none lg:col-span-7 lg:col-start-1 lg:row-start-1">
                    <label class="block text-xs font-bold text-black mb-1.5">Note</label>
                    <textarea
                        rows="4"
                        x-model="note"
                        data-pos-nav="note"
                        placeholder="Optional prescription directions, doctor note, or comments..."
                        class="w-full p-3 text-xs font-medium bg-white border border-slate-200 hover:border-slate-300 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/15 rounded-xl text-black placeholder:text-slate-400 focus:outline-none resize-none"
                    ></textarea>
                </div>

                {{-- BLOCK 2: PAYMENT CARD + 3-STAT SUMMARY STRIP (Center on mobile, Right column on desktop) --}}
                <div class="order-2 lg:order-none lg:col-span-5 lg:col-start-8 lg:row-start-1 lg:row-span-2 space-y-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                        <h3 class="text-xs font-extrabold text-black uppercase tracking-wider">Payment</h3>

                        {{-- Products total --}}
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-black">Products total</span>
                            <span class="font-mono font-bold text-black tabular-nums" x-text="formatAmount(productsTotal)">0.00</span>
                        </div>

                        {{-- Discount --}}
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-black">Discount</span>
                            <div class="flex items-center gap-1.5">
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    x-model="discountValue"
                                    data-pos-nav="discount"
                                    :placeholder="discountMode === 'percent' ? '%' : '0.00'"
                                    class="w-16 h-8 px-2 text-xs font-mono font-bold text-right bg-white border border-slate-200 rounded-lg text-black focus:outline-none focus:border-[#1C9A58]"
                                />
                                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5">
                                    <button
                                        type="button"
                                        @click="discountMode = 'percent'"
                                        :class="discountMode === 'percent' ? 'bg-white text-black shadow-2xs' : 'text-slate-500'"
                                        class="px-2 py-0.5 rounded-md text-[11px] font-bold cursor-pointer transition"
                                    >%</button>
                                    <button
                                        type="button"
                                        @click="discountMode = 'amount'"
                                        :class="discountMode === 'amount' ? 'bg-white text-black shadow-2xs' : 'text-slate-500'"
                                        class="px-2 py-0.5 rounded-md text-[11px] font-bold cursor-pointer transition"
                                    >Amount</button>
                                </div>
                            </div>
                        </div>

                        {{-- Bill total --}}
                        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100">
                            <span class="text-xs font-extrabold text-black">Bill total</span>
                            <span class="font-mono text-base font-extrabold text-[#1C9A58] tabular-nums" x-text="formatAmount(billTotal)">0.00</span>
                        </div>

                        {{-- Payment Method & Amount Received --}}
                        <div class="space-y-2 pt-1">
                            <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-black whitespace-nowrap" x-text="paymentReceivedLabel">Cash received</span>
                                <div class="flex items-center gap-1.5 ml-auto">
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        x-model="cashReceived"
                                        data-pos-nav="received"
                                        placeholder="0.00"
                                        class="w-20 sm:w-24 h-8 px-2.5 text-xs font-mono font-bold text-right bg-white border border-slate-200 rounded-lg text-black focus:outline-none focus:border-[#1C9A58]"
                                    />
                                    <select
                                        x-model="paymentMethod"
                                        data-pos-nav="payment"
                                        aria-label="Payment method"
                                        class="h-8 pl-2.5 pr-6 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[#1C9A58] text-xs font-bold cursor-pointer focus:outline-none focus:border-[#1C9A58] transition"
                                    >
                                        <option value="Cash">Cash</option>
                                        <option value="Card">Card</option>
                                        <option value="JazzCash">JazzCash</option>
                                        <option value="EasyPaisa">EasyPaisa</option>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Quick Cash Denomination Buttons --}}
                            <div class="flex items-center justify-end flex-wrap gap-1">
                                <button
                                    type="button"
                                    @click="setExactCash()"
                                    class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[#1C9A58] text-[10.5px] font-bold cursor-pointer transition"
                                >Exact</button>
                                <template x-for="amt in [50, 100, 500, 1000, 5000]" :key="amt">
                                    <button
                                        type="button"
                                        @click="addQuickCash(amt)"
                                        class="px-2 py-0.5 rounded-md bg-white hover:bg-slate-50 border border-slate-200 text-black font-mono text-[10.5px] font-bold cursor-pointer transition"
                                        x-text="amt"
                                    ></button>
                                </template>
                            </div>
                        </div>

                        {{-- Total received & Balance due --}}
                        <div class="space-y-1.5 pt-2.5 border-t border-slate-100 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-black">Total received</span>
                                <span class="font-mono font-bold text-black tabular-nums" x-text="formatAmount(numericReceived)">0.00</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-black" x-text="changeToReturn > 0 ? 'Change to return' : 'Balance due'">Balance due</span>
                                <span
                                    class="font-mono font-extrabold tabular-nums"
                                    :class="changeToReturn > 0 ? 'text-[#1C9A58]' : 'text-black'"
                                    x-text="formatAmount(changeToReturn > 0 ? changeToReturn : balanceDue)"
                                >0.00</span>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom 3-Stat Strip (QTY TOTAL | PURCHASE PRICE | PROFIT) --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-2 sm:px-4 py-2.5 grid grid-cols-3 text-center divide-x divide-slate-200">
                        <div>
                            <p class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">Qty Total</p>
                            <p class="font-mono text-xs font-extrabold text-black mt-0.5 tabular-nums" x-text="totalQty > 0 ? totalQty : '—'">&mdash;</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">Purchase Price</p>
                            <p class="font-mono text-xs font-extrabold text-black mt-0.5 tabular-nums" x-text="formatAmount(totalPurchaseCost)">0.00</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">Profit</p>
                            <p class="font-mono text-xs font-extrabold text-[#1C9A58] mt-0.5 tabular-nums" x-text="formatAmount(estimatedProfit)">0.00</p>
                        </div>
                    </div>
                </div>

                {{-- BLOCK 3: Save & Print Buttons + Keyboard Shortcuts (Bottom on mobile, Left row 2 on desktop) --}}
                <div class="order-3 lg:order-none lg:col-span-7 lg:col-start-1 lg:row-start-2 space-y-3">
                    @permission('sales', 'add')
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="saveSale('save')"
                                :disabled="isSaving"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#1C9A58] hover:bg-[#158046] disabled:opacity-60 text-white text-xs font-bold shadow-xs transition cursor-pointer whitespace-nowrap"
                            >
                                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                                <span x-text="isSaving ? 'Saving...' : 'Save sale (F2)'">Save sale (F2)</span>
                            </button>

                            <button
                                type="button"
                                @click="saveSale('print')"
                                :disabled="isSaving"
                                class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-emerald-50 text-[#1C9A58] border border-[#1C9A58] disabled:opacity-60 text-xs font-bold transition cursor-pointer whitespace-nowrap"
                            >
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Save &amp; Print (F9)</span>
                            </button>

                            <button
                                type="button"
                                @click="saveSale('pdf')"
                                :disabled="isSaving"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-black border border-slate-200 disabled:opacity-60 text-xs font-bold transition cursor-pointer whitespace-nowrap"
                            >
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                <span>Save &amp; PDF</span>
                            </button>
                        </div>
                    @endpermission

                    {{-- Keyboard Shortcuts Legend --}}
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-black font-semibold pt-1">
                        <span class="inline-flex items-center gap-1 text-black mr-1">
                            <i data-lucide="keyboard" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                            <span>Shortcuts:</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">F2 Save</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">F9 Print</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">F4 Add Item</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">F8 New Bill</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">&uarr;&darr; Navigate</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10.5px] font-bold">Enter Select</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- =========================================================================
             VIEWPORT-CLAMPED FIXED AUTOCOMPLETE SUGGESTIONS POPOVER
             (Never overflows off the screen or gets clipped by table containers)
             ========================================================================= --}}
        <div
            x-cloak
            x-show="dropdownOpen && activeRowIdx !== null"
            :style="dropdownStyle"
            class="bg-white rounded-xl border border-slate-200 shadow-2xl overflow-y-auto py-1.5"
        >
            <template x-if="activeSuggestions.length === 0">
                <div class="px-3.5 py-4 text-center text-xs text-black font-semibold">
                    No matching medicines found.
                </div>
            </template>

            <template x-for="(med, sIdx) in activeSuggestions" :key="med.medicineId">
                <button
                    type="button"
                    :data-pos-sug-idx="sIdx"
                    @mousedown.prevent="selectSuggestion(activeRowIdx, med)"
                    @mouseenter="highlightedIdx = sIdx"
                    :class="highlightedIdx === sIdx ? 'bg-emerald-50 border-l-2 border-[#1C9A58]' : 'hover:bg-slate-50 border-l-2 border-transparent'"
                    class="w-full px-3 py-2 text-left flex items-center justify-between gap-2.5 transition-colors cursor-pointer"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-black truncate" x-text="formatMedicineLabel(med)"></span>
                            <span class="font-mono text-[10px] font-bold text-slate-600 bg-slate-100 px-1.5 py-0.2 rounded shrink-0" x-text="med.medicineId"></span>
                        </div>
                        <p class="text-[10.5px] font-medium text-slate-600 truncate mt-0.5" x-text="[med.genericName, med.type, med.rack].filter(Boolean).join(' • ')"></p>
                    </div>

                    <div class="text-right shrink-0">
                        <p class="font-mono text-xs font-extrabold text-[#1C9A58] tabular-nums" x-text="'Rs. ' + formatAmount(med.sellingPrice)"></p>
                        <p
                            class="text-[10px] font-bold tabular-nums"
                            :class="Number(med.availableQuantity) > 0 ? 'text-black' : 'text-rose-600'"
                            x-text="Number(med.availableQuantity) > 0 ? (med.availableQuantity + ' in stock') : 'Out of stock'"
                        ></p>
                    </div>
                </button>
            </template>
        </div>

        {{-- =========================================================================
             ADD NEW BUYER / CUSTOMER MODAL POPUP (Matches Reference Image 1)
             ========================================================================= --}}
        <div
            x-cloak
            x-show="addingBuyer"
            x-transition.opacity
            @keydown.escape.window="if (addingBuyer) closeAddBuyer()"
            class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
        >
            <div
                @click.outside="closeAddBuyer()"
                class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-32px)] sm:max-w-md max-h-[90dvh] overflow-y-auto"
            >
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h3 class="text-base font-extrabold text-black tracking-tight">Add New Buyer / Customer</h3>
                    <button
                        type="button"
                        @click="closeAddBuyer()"
                        class="p-1 rounded-lg text-slate-500 hover:text-black hover:bg-slate-100 transition cursor-pointer"
                        aria-label="Close add buyer popup"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form @submit.prevent="confirmAddBuyer()" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1.5">Buyer Name</label>
                        <input
                            id="pos-new-buyer-input"
                            type="text"
                            x-model="newBuyerName"
                            placeholder="e.g. Usman Medical / John Doe"
                            class="w-full h-10 px-3.5 text-sm font-medium bg-white border border-slate-300 hover:border-slate-400 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 rounded-xl text-black placeholder:text-slate-400 focus:outline-none transition"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="closeAddBuyer()"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-black text-xs font-bold transition cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-[#1C9A58] hover:bg-[#158046] text-white text-xs font-bold shadow-xs transition cursor-pointer"
                        >
                            Add Buyer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Printable Invoice Modal (Outside #app-shell for @media print isolation) --}}
        @push('modals')
            @include('partials.invoice-modal')
        @endpush
    </div>
@endsection
