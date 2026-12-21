{{-- =========================================================================
     80MM THERMAL RECEIPT PREVIEW & DIRECT PRINT MODAL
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

        {{-- Compact 80mm Thermal Modal Dialog --}}
        <div class="invoice-modal-dialog relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all my-2 sm:my-8 w-full max-w-[calc(100vw-24px)] sm:max-w-md max-h-[86dvh] sm:max-h-none print:max-h-none flex flex-col border border-gray-200">
            {{-- Top Controls Bar (hidden on print) --}}
            <div class="bg-[#0F3A2C] px-3.5 sm:px-5 py-2.5 sm:py-3 text-white flex flex-wrap items-center justify-between gap-2 no-print border-b border-emerald-900 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-300 font-black shrink-0">
                        &#8478;
                    </span>
                    <div class="min-w-0">
                        <span
                            class="font-bold text-sm tracking-wide block leading-tight truncate"
                            x-text="`Invoice #${$store.invoiceModal.invoice?.invoiceNumber || ''}`"
                        ></span>
                        <span class="text-[11px] text-emerald-300/80">80mm Thermal Receipt</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <span class="px-2.5 py-1 rounded-md bg-emerald-950/70 border border-emerald-700/50 text-[11px] font-semibold text-emerald-200 whitespace-nowrap">
                        80mm Thermal
                    </span>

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

            {{-- Scrollable 80mm Thermal Receipt Preview --}}
            <div class="overflow-y-auto overflow-x-hidden flex-1 print:overflow-visible">
                <div class="printable-invoice-container format-thermal p-4 bg-white text-gray-900 font-mono text-[11px] max-w-sm mx-auto">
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
                            <span>ADJUSTMENT / DISC:</span>
                            <span x-text="`-${$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.totalDiscount ?? $store.invoiceModal.invoice?.discountAmount)}`"></span>
                        </div>
                        <div class="flex justify-between text-sm font-black pt-1 border-t border-gray-400">
                            <span>NET TOTAL:</span>
                            <span x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.grandTotal ?? $store.invoiceModal.invoice?.finalAmount)"></span>
                        </div>
                        <template x-if="(Number($store.invoiceModal.invoice?.amountReceived) || 0) > 0">
                            <div class="pt-1 border-t border-dashed border-gray-300 space-y-0.5 text-[10px]">
                                <div class="flex justify-between">
                                    <span>CASH RECEIVED:</span>
                                    <span x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.amountReceived)"></span>
                                </div>
                                <div
                                    x-show="(Number($store.invoiceModal.invoice?.changeReturned) || 0) > 0"
                                    class="flex justify-between font-bold"
                                >
                                    <span>CHANGE:</span>
                                    <span x-text="$store.invoiceModal.formatPrice($store.invoiceModal.invoice?.changeReturned)"></span>
                                </div>
                            </div>
                        </template>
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
            <div class="bg-gray-50 px-3.5 sm:px-5 py-2.5 sm:py-3 border-t border-gray-200 flex items-center justify-between gap-2 no-print shrink-0">
                <a
                    href="{{ route('sales.index') }}"
                    class="px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-black font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap"
                >
                    <i data-lucide="history" class="w-3.5 h-3.5"></i>
                    <span>Sales History</span>
                </a>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="$store.invoiceModal.print()"
                        class="px-3.5 py-2 rounded-lg bg-[#1C9A58] hover:bg-[#0F3A2C] text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                    >
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Print 80mm</span>
                    </button>
                    <button
                        type="button"
                        @click="$store.invoiceModal.close()"
                        class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 font-bold text-xs inline-flex items-center cursor-pointer whitespace-nowrap"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
