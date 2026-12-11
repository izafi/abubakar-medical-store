{{-- =========================================================================
     REUSABLE PRINTABLE INVOICE MODAL (Mirrors InvoiceModal.jsx — A4 & 80mm Thermal)
     Driven by Alpine.store('invoiceModal')
     ========================================================================= --}}
<div
    x-data
    x-cloak
    x-show="$store.invoiceModal.isOpen && $store.invoiceModal.invoice"
    @keydown.escape.window="if ($store.invoiceModal.isOpen) $store.invoiceModal.close()"
    class="invoice-portal-root fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div class="flex min-h-screen items-center justify-center p-3 sm:p-4 text-center">
        {{-- Backdrop (hidden on print) --}}
        <div
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity no-print"
            @click="$store.invoiceModal.close()"
            aria-hidden="true"
        ></div>

        {{-- Modal Dialog --}}
        <div class="invoice-modal-dialog relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all my-2 sm:my-8 w-full max-w-[calc(100vw-24px)] sm:max-w-3xl max-h-[86dvh] sm:max-h-none print:max-h-none flex flex-col border border-gray-200">
            {{-- Top Controls Bar (hidden on print) --}}
            <div class="bg-[#0F3A2C] px-3.5 sm:px-6 py-2.5 sm:py-3 text-white flex flex-wrap items-center justify-between gap-2 sm:gap-3 no-print border-b border-emerald-900 shrink-0">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-300 font-black">
                        &#8478;
                    </span>
                    <div>
                        <span
                            class="font-bold text-sm tracking-wide block leading-tight"
                            x-text="`Invoice #${$store.invoiceModal.invoice?.invoiceNumber || ''}`"
                        ></span>
                        <span class="text-[11px] text-emerald-300/80">Ready for A4 &amp; 80mm Thermal Printing</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <div class="bg-emerald-950/70 p-0.5 rounded-lg border border-emerald-700/50 flex items-center text-[11px] sm:text-xs">
                        <button
                            type="button"
                            @click="$store.invoiceModal.printFormat = 'a4'"
                            :class="$store.invoiceModal.printFormat === 'a4' ? 'bg-[#1C9A58] text-white shadow-xs' : 'text-emerald-200 hover:text-white'"
                            class="px-2 sm:px-2.5 py-1 rounded-md font-semibold transition-all cursor-pointer whitespace-nowrap"
                        >
                            A4 / Standard
                        </button>
                        <button
                            type="button"
                            @click="$store.invoiceModal.printFormat = 'thermal'"
                            :class="$store.invoiceModal.printFormat === 'thermal' ? 'bg-[#1C9A58] text-white shadow-xs' : 'text-emerald-200 hover:text-white'"
                            class="px-2 sm:px-2.5 py-1 rounded-md font-semibold transition-all cursor-pointer whitespace-nowrap"
                        >
                            80mm Thermal
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="$store.invoiceModal.print()"
                        class="px-3 py-1.5 rounded-lg bg-[#1C9A58] hover:bg-emerald-600 text-white font-bold text-xs flex items-center gap-1.5 transition-colors cursor-pointer"
                    >
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span>Print</span>
                    </button>

                    <button
                        type="button"
                        @click="$store.invoiceModal.close()"
                        class="p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                        aria-label="Close invoice"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            {{-- Scrollable Invoice Content Wrapper (Pinned Header on Mobile, Full Height on Print) --}}
            <div class="overflow-y-auto overflow-x-hidden flex-1 print:overflow-visible">
            {{-- =================================================================
                 MODE 1: STANDARD A4 PHARMACY TAX INVOICE
                 ================================================================= --}}
            <div
                x-show="$store.invoiceModal.printFormat === 'a4'"
                class="printable-invoice-container format-a4 p-3.5 sm:p-8 bg-white text-gray-900 font-sans"
            >
                {{-- Pharmacy Branding Header --}}
                <div class="border-b-2 border-[#0F3A2C] pb-4">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-12 h-12 rounded-xl bg-white p-1 flex items-center justify-center shrink-0 border border-[#0F3A2C]/20 overflow-hidden">
                                <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-full h-full object-contain">
                            </div>
                            <div>
                                <h1 class="text-xl sm:text-2xl font-black text-[#0F3A2C] tracking-tight uppercase leading-tight">
                                    {{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}
                                </h1>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#1C9A58]">
                                    {{ $storeSettings->tagline ?? 'PHARMACY INVENTORY SYSTEM' }}
                                </p>
                                <p class="text-xs text-gray-600 mt-1">
                                    {{ $storeSettings->address ?? 'Main Bazar, Medical Market, Pakistan' }} &bull;
                                    Ph: <strong class="text-gray-800">{{ $storeSettings->phone ?? '+92 300 1234567' }}</strong>
                                </p>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    Govt. Drug License:
                                    <strong class="font-mono text-gray-800">{{ $storeSettings->license_number ?? 'PB-LHR-2026-99042' }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="text-left sm:text-right shrink-0">
                            <span class="inline-block px-3 py-1 rounded bg-[#0F3A2C] text-white text-[11px] font-mono font-bold tracking-wider">
                                CASH MEMO / TAX INVOICE
                            </span>
                            <div class="mt-2">
                                <span class="text-lg font-mono font-bold text-gray-900" x-text="`#${$store.invoiceModal.invoice?.invoiceNumber || ''}`"></span>
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5" x-text="$store.invoiceModal.formatDateTime($store.invoiceModal.invoice?.date || $store.invoiceModal.invoice?.invoiceDate || $store.invoiceModal.invoice?.saleDateTime)"></div>
                        </div>
                    </div>
                </div>

                {{-- Patient, Doctor, Prescription & Pharmacist Details --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 py-3.5 border-b border-gray-200 text-xs">
                    <div class="space-y-1">
                        <div>
                            <span class="font-semibold text-gray-600">Patient / Customer:</span>
                            <strong class="text-gray-900 ml-1" x-text="$store.invoiceModal.invoice?.patientName || 'Walk-in Customer'"></strong>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-600">Prescribing Doctor:</span>
                            <span class="font-semibold text-gray-900 ml-1" x-text="$store.invoiceModal.invoice?.doctorName || 'Self / Counter'"></span>
                        </div>
                        <div x-show="$store.invoiceModal.invoice?.prescriptionRef && $store.invoiceModal.invoice.prescriptionRef !== 'N/A'">
                            <span class="font-semibold text-gray-600">Rx Ref #:</span>
                            <span class="font-mono font-bold text-gray-900 ml-1" x-text="$store.invoiceModal.invoice?.prescriptionRef"></span>
                        </div>
                        <div x-show="$store.invoiceModal.invoice?.prescription && $store.invoiceModal.invoice.prescription.toLowerCase() !== 'counter dispensing'">
                            <span class="font-semibold text-gray-600">Directions:</span>
                            <span class="italic text-gray-800 ml-1" x-text="$store.invoiceModal.invoice?.prescription"></span>
                        </div>
                    </div>

                    <div class="space-y-1 sm:text-right">
                        <div>
                            <span class="font-semibold text-gray-600">Salesman:</span>
                            <strong class="text-gray-900 ml-1" x-text="$store.invoiceModal.invoice?.employeeName || 'Salesman'"></strong>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-600">Payment Mode:</span>
                            <span class="font-bold text-gray-900 ml-1" x-text="$store.invoiceModal.invoice?.paymentMethod || 'Cash'"></span>
                        </div>
                    </div>
                </div>

                {{-- Itemized Batch Table --}}
                <div class="py-3 sm:py-4 overflow-x-auto">
                    <table class="w-full min-w-[460px] sm:min-w-full text-left text-[11px] sm:text-xs border-collapse">
                        <thead>
                            <tr class="border-b-2 border-[#0F3A2C] bg-slate-50 text-gray-700 uppercase text-[9.5px] sm:text-[10px] tracking-wider font-bold">
                                <th class="py-2 px-1 sm:px-2">#</th>
                                <th class="py-2 px-1.5 sm:px-2">Medicine &amp; Strength</th>
                                <th class="py-2 px-1 sm:px-2">Batch #</th>
                                <th class="py-2 px-1 sm:px-2 text-center">Qty</th>
                                <th class="py-2 px-1 sm:px-2 text-right">Price</th>
                                <th class="py-2 px-1 sm:px-2 text-right">Disc</th>
                                <th class="py-2 px-1 sm:px-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <template x-for="(item, idx) in ($store.invoiceModal.invoice?.items || [])" :key="idx">
                                <tr>
                                    <td class="py-2 px-1 sm:px-2 text-gray-500 font-mono" x-text="idx + 1"></td>
                                    <td class="py-2 px-1.5 sm:px-2">
                                        <p class="font-bold text-gray-900" x-text="item.medicineName || item.name"></p>
                                        <p class="text-[10px] sm:text-[11px] text-gray-500" x-text="`${item.genericName || ''} ${item.strength ? '(' + item.strength + ')' : ''}`"></p>
                                    </td>
                                    <td class="py-2 px-1 sm:px-2 font-mono text-gray-700 whitespace-nowrap" x-text="item.batchNumber || 'N/A'"></td>
                                    <td class="py-2 px-1 sm:px-2 text-center font-bold text-gray-900" x-text="item.quantity"></td>
                                    <td class="py-2 px-1 sm:px-2 text-right font-mono text-gray-700 whitespace-nowrap" x-text="$store.invoiceModal.formatPrice(item.unitPrice)"></td>
                                    <td
                                        class="py-2 px-1 sm:px-2 text-right font-mono text-emerald-700 font-semibold whitespace-nowrap"
                                        x-text="(Number(item.discountPercent || item.discountPercentage) || 0) > 0 ? `${item.discountPercent || item.discountPercentage}%` : '-'"
                                    ></td>
                                    <td class="py-2 px-1 sm:px-2 text-right font-mono font-bold text-gray-900 whitespace-nowrap" x-text="$store.invoiceModal.formatPrice(item.total ?? item.finalTotal)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Totals Box --}}
                <div class="pt-3 border-t-2 border-gray-200 flex justify-end">
                    <div class="w-full sm:w-72 space-y-1.5 text-xs bg-slate-50 p-3.5 rounded-xl border border-gray-200">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal:</span>
                            <span class="font-mono font-medium text-gray-900" x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.subtotal)"></span>
                        </div>
                        <div
                            x-show="(Number($store.invoiceModal.invoice?.totalDiscount ?? $store.invoiceModal.invoice?.discountAmount) || 0) > 0"
                            class="flex justify-between text-emerald-700 font-semibold"
                        >
                            <span>Total Discount:</span>
                            <span class="font-mono" x-text="`-${$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.totalDiscount ?? $store.invoiceModal.invoice?.discountAmount)}`"></span>
                        </div>
                        <div class="flex justify-between text-sm font-black text-[#0F3A2C] pt-2 border-t border-gray-300">
                            <span>Net Total:</span>
                            <span class="font-mono text-base" x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.grandTotal ?? $store.invoiceModal.invoice?.finalAmount)"></span>
                        </div>
                        <template x-if="(Number($store.invoiceModal.invoice?.amountReceived) || 0) > 0">
                            <div class="pt-1.5 border-t border-gray-200 space-y-1 text-[11px] text-gray-600">
                                <div class="flex justify-between">
                                    <span>Amount Received:</span>
                                    <span class="font-mono font-semibold text-gray-800" x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.amountReceived)"></span>
                                </div>
                                <div
                                    x-show="(Number($store.invoiceModal.invoice?.changeReturned) || 0) > 0"
                                    class="flex justify-between text-emerald-800 font-bold"
                                >
                                    <span>Change Returned:</span>
                                    <span class="font-mono" x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.changeReturned)"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Urdu Return Policy Terms (A4) --}}
                <div dir="rtl" lang="ur" class="mt-4 pt-3 border-t border-dashed border-gray-300 text-right text-xs leading-relaxed text-gray-800 space-y-0.5 font-sans">
                    <p>1- ادویات کی واپسی سات یوم کے اندر ہوگی۔</p>
                    <p>2- فریج آئٹم واپسی / تبدیل نہیں ہوں گے۔</p>
                    <p>3- سرجیکل آئٹم واپسی / تبدیل نہیں ہوں گے۔</p>
                </div>

                {{-- Signatures --}}
                <div class="mt-5 sm:mt-6 pt-4 sm:pt-5 border-t border-gray-200 grid grid-cols-2 gap-4 sm:gap-8 text-[10.5px] sm:text-[11px] text-gray-600">
                    <div>
                        <div class="border-b border-gray-400 w-full max-w-[140px] sm:w-40 mb-1"></div>
                        <span>Customer's Signature</span>
                    </div>
                    <div class="text-right flex flex-col items-end">
                        <div class="border-b border-gray-400 w-full max-w-[160px] sm:w-44 mb-1"></div>
                        <span class="font-bold text-gray-800">Authorized Pharmacist Signature / Stamp</span>
                    </div>
                </div>
            </div>

            {{-- =================================================================
                 MODE 2: 80MM THERMAL RECEIPT
                 ================================================================= --}}
            <div
                x-cloak
                x-show="$store.invoiceModal.printFormat === 'thermal'"
                class="printable-invoice-container format-thermal p-4 bg-white text-gray-900 font-mono text-[11px] max-w-sm mx-auto"
            >
                <div class="text-center pb-2">
                    <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-12 h-12 mx-auto mb-1 object-contain">
                    <h2 class="text-base font-black uppercase">{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}</h2>
                    <p class="text-[10px] font-semibold">{{ $storeSettings->tagline ?? 'PHARMACY INVENTORY SYSTEM' }}</p>
                    <p class="text-[9px] text-gray-600">{{ $storeSettings->address ?? 'Main Bazar, Medical Market, Pakistan' }}</p>
                    <p class="text-[9px] text-gray-600">Ph: {{ $storeSettings->phone ?? '+92 300 1234567' }} | Lic: {{ $storeSettings->license_number ?? 'PB-LHR-2026-99042' }}</p>
                </div>

                <div class="border-t border-dashed border-gray-400 my-2"></div>

                <div class="space-y-0.5 text-[10px]">
                    <div class="flex justify-between"><span>INVOICE:</span><strong x-text="$store.invoiceModal.invoice?.invoiceNumber"></strong></div>
                    <div class="flex justify-between"><span>DATE:</span><span x-text="$store.invoiceModal.formatDateTime($store.invoiceModal.invoice?.date || $store.invoiceModal.invoice?.invoiceDate || $store.invoiceModal.invoice?.saleDateTime)"></span></div>
                    <div class="flex justify-between"><span>PATIENT:</span><strong x-text="$store.invoiceModal.invoice?.patientName || 'Walk-in Customer'"></strong></div>
                    <div class="flex justify-between"><span>SALESMAN:</span><span x-text="$store.invoiceModal.invoice?.employeeName || 'Salesman'"></span></div>
                    <div class="flex justify-between"><span>PAYMENT:</span><strong x-text="$store.invoiceModal.invoice?.paymentMethod || 'Cash'"></strong></div>
                </div>

                <div class="border-t border-dashed border-gray-400 my-2"></div>

                <table class="w-full text-left text-[10px] border-collapse">
                    <thead>
                        <tr class="border-b border-gray-400 uppercase text-[9px] font-bold">
                            <th class="py-1">ITEM</th>
                            <th class="py-1 text-center">QTY</th>
                            <th class="py-1 text-right">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dotted divide-gray-300">
                        <template x-for="(item, idx) in ($store.invoiceModal.invoice?.items || [])" :key="idx">
                            <tr>
                                <td class="py-1 pr-1">
                                    <span class="font-bold block" x-text="item.medicineName || item.name"></span>
                                    <span class="text-[9px] text-gray-500" x-text="`B:${item.batchNumber || 'N/A'}`"></span>
                                </td>
                                <td class="py-1 text-center font-bold" x-text="item.quantity"></td>
                                <td class="py-1 text-right font-bold" x-text="$store.invoiceModal.formatPrice(item.total ?? item.finalTotal)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div class="border-t border-dashed border-gray-400 my-2"></div>

                <div class="space-y-1 text-[11px]">
                    <div class="flex justify-between"><span>SUBTOTAL:</span><span x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.subtotal)"></span></div>
                    <div
                        x-show="(Number($store.invoiceModal.invoice?.totalDiscount ?? $store.invoiceModal.invoice?.discountAmount) || 0) > 0"
                        class="flex justify-between"
                    >
                        <span>DISCOUNT:</span>
                        <span x-text="`-${$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.totalDiscount ?? $store.invoiceModal.invoice?.discountAmount)}`"></span>
                    </div>
                    <div class="flex justify-between text-sm font-black pt-1 border-t border-gray-400">
                        <span>NET TOTAL:</span>
                        <span x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.grandTotal ?? $store.invoiceModal.invoice?.finalAmount)"></span>
                    </div>
                </div>

                {{-- Urdu Return Policy Terms (80mm Thermal) --}}
                <div dir="rtl" lang="ur" class="mt-2.5 pt-2 border-t border-dashed border-gray-400 text-right text-[10.5px] leading-relaxed text-gray-900 space-y-0.5 font-sans">
                    <p>1- ادویات کی واپسی سات یوم کے اندر ہوگی۔</p>
                    <p>2- فریج آئٹم واپسی / تبدیل نہیں ہوں گے۔</p>
                    <p>3- سرجیکل آئٹم واپسی / تبدیل نہیں ہوں گے۔</p>
                </div>

                <div class="mt-2.5 pt-2 border-t border-dashed border-gray-400 text-center text-[9px] text-gray-600">
                    Thank you for visiting! Get well soon.
                </div>
            </div>
            </div>

            {{-- Bottom Action Bar (hidden on print) --}}
            <div class="bg-gray-50 px-3.5 sm:px-6 py-2.5 sm:py-3 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 no-print shrink-0">
                <a
                    href="{{ route('sales.index') }}"
                    class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-black font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap"
                >
                    <i data-lucide="history" class="w-3.5 h-3.5"></i>
                    <span>View Sales History</span>
                </a>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button
                        type="button"
                        @click="$store.invoiceModal.print()"
                        class="flex-1 sm:flex-none justify-center px-4 py-2 rounded-lg bg-[#1C9A58] hover:bg-[#0F3A2C] text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                    >
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Print Invoice</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.invoiceModal.close()"
                        class="flex-1 sm:flex-none justify-center px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 font-bold text-xs inline-flex items-center cursor-pointer whitespace-nowrap"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
