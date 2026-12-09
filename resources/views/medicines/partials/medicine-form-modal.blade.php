{{-- =========================================================================
     ADD / EDIT MEDICINE MODAL (Mirrors admin/src/components/medicines/MedicineForm.jsx)
     ========================================================================= --}}
<div
    x-cloak
    x-show="showFormModal"
    @keydown.escape.window="if (showFormModal && !isSubmitting) closeFormModal()"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="if (!isSubmitting) closeFormModal()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-24px)] sm:max-w-3xl max-h-[88dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- Modal Header --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-3.5 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 border border-emerald-200 flex items-center justify-center shrink-0">
                    <i data-lucide="pill" class="w-4 h-4 text-[#1C9A58]"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h2
                        class="text-base font-extrabold text-black tracking-tight"
                        x-text="isEditing ? 'Edit Medicine Details' : 'Add New Medicine'"
                    ></h2>
                    <p
                        class="text-[11px] font-semibold text-gray-600"
                        x-text="isEditing
                            ? 'Update catalog identity, formula, dosage type, category, pricing, and shelf location'
                            : 'Register a new medicine in the pharmacy catalog with optional initial batch stock'"
                    ></p>
                </div>
            </div>

            <button
                type="button"
                @click="closeFormModal()"
                :disabled="isSubmitting"
                class="p-1.5 rounded-lg text-gray-500 hover:text-black hover:bg-gray-200/70 transition-colors cursor-pointer"
                aria-label="Close modal"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- Scrollable Form Body --}}
        <form id="medicineCatalogForm" novalidate @submit.prevent="submitForm()" class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-3 sm:space-y-3.5 flex-1">
            {{-- =================================================================
                 CARD 1: MEDICINE IDENTITY & DISTRIBUTOR (Emerald Theme)
                 ================================================================= --}}
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/35 p-3.5 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="bg-[#1C9A58] text-white p-1 rounded-md shadow-2xs">
                            <i data-lucide="pill" class="w-3.5 h-3.5"></i>
                        </span>
                        <div>
                            <h4 class="text-xs font-extrabold text-black uppercase tracking-wider">Medicine Identity &amp; Manufacturer</h4>
                            <p class="text-[11px] text-neutral-700 font-medium">Registered brand label, generic salt formula, and pharmaceutical company</p>
                        </div>
                    </div>

                    {{-- Live Display Preview Pill --}}
                    <template x-if="formData.name.trim() !== ''">
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-[#0F3A2C] border border-emerald-300 shadow-2xs"
                            x-text="`${formData.name.trim()} ${formData.strength.trim()} (${formData.type})`"
                        ></span>
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- Brand / Product Name --}}
                    <div>
                        <label class="flex items-center gap-1 text-[11px] font-bold text-black mb-1">
                            <span>Brand / Medicine Name</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="formData.name"
                            @input="delete formErrors.name"
                            placeholder="e.g., Panadol Extend"
                            :class="formErrors.name ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-[#1C9A58] focus:ring-1 focus:ring-[#1C9A58]/30"
                        />
                        <p x-show="formErrors.name" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.name"></p>
                    </div>

                    {{-- Generic Name --}}
                    <div>
                        <label class="flex items-center gap-1 text-[11px] font-bold text-black mb-1">
                            <span>Generic Name</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="formData.genericName"
                            @input="delete formErrors.genericName"
                            placeholder="e.g., Paracetamol"
                            :class="formErrors.genericName ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-[#1C9A58] focus:ring-1 focus:ring-[#1C9A58]/30"
                        />
                        <p x-show="formErrors.genericName" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.genericName"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- Distributor --}}
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Distributor (Optional)</label>
                        <input
                            type="text"
                            x-model="formData.brand"
                            placeholder="e.g., Ali Brothers, Muller & Phipps"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-[#1C9A58]"
                        />
                    </div>

                    {{-- Manufacturer --}}
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Manufacturer / Pharma Co.</label>
                        <input
                            type="text"
                            x-model="formData.manufacturer"
                            placeholder="e.g., Haleon / GSK"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-[#1C9A58]"
                        />
                    </div>
                </div>
            </div>

            {{-- =================================================================
                 CARD 2: FORMULATION, DOSAGE TYPE & THERAPEUTIC CATEGORY (Blue Theme)
                 ================================================================= --}}
            <div class="rounded-xl border border-blue-200 bg-blue-50/35 p-3.5 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="bg-blue-600 text-white p-1 rounded-md shadow-2xs">
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-extrabold text-black uppercase tracking-wider">Formulation, Type &amp; Therapeutic Category</h4>
                        <p class="text-[11px] text-neutral-700 font-medium">Potency strength, dosage form, and therapeutic classification</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    {{-- Strength / Potency --}}
                    <div>
                        <label class="flex items-center gap-1 text-[11px] font-bold text-black mb-1">
                            <span>Strength / Potency</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="formData.strength"
                            @input="delete formErrors.strength"
                            placeholder="e.g., 500mg or 120ml"
                            :class="formErrors.strength ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-blue-600"
                        />
                        <p x-show="formErrors.strength" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.strength"></p>
                    </div>

                    {{-- Therapeutic Category (Select or Custom Category Input) --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="flex items-center gap-1 text-[11px] font-bold text-black">
                                <span>Therapeutic Category</span>
                                <span class="text-rose-600">*</span>
                            </label>
                            <button
                                x-show="isCustomCategory"
                                type="button"
                                @click="isCustomCategory = false; formData.category = categories[0] || 'General'"
                                class="text-[10px] font-bold text-blue-700 hover:underline cursor-pointer"
                            >
                                Select List
                            </button>
                        </div>

                        <template x-if="!isCustomCategory">
                            <select
                                x-model="formData.category"
                                @change="handleCategorySelect($event.target.value)"
                                class="w-full h-8 px-2 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-blue-600 cursor-pointer"
                            >
                                <template x-for="cat in categories" :key="cat">
                                    <option :value="cat" x-text="cat"></option>
                                </template>
                                <option value="__CUSTOM__">+ Custom Category...</option>
                            </select>
                        </template>

                        <template x-if="isCustomCategory">
                            <input
                                type="text"
                                x-model="formData.customCategory"
                                @input="delete formErrors.category"
                                placeholder="Enter new therapeutic category..."
                                :class="formErrors.category ? 'border-red-500 bg-red-50/20' : 'border-blue-400'"
                                class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-blue-600"
                            />
                        </template>
                        <p x-show="formErrors.category" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.category"></p>
                    </div>

                    {{-- Low Stock Alert Threshold --}}
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Min Stock Alert (Units)</label>
                        <input
                            type="number"
                            min="1"
                            x-model="formData.minStockAlert"
                            @input="delete formErrors.minStockAlert"
                            placeholder="15"
                            :class="formErrors.minStockAlert ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-blue-600"
                        />
                        <p x-show="formErrors.minStockAlert" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.minStockAlert"></p>
                    </div>
                </div>

                {{-- Dosage Type Quick-Select Pills --}}
                <div>
                    <label class="block text-[11px] font-bold text-black mb-1.5">Dosage Type <span class="text-rose-600">*</span></label>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="dosage in medicineTypes" :key="dosage">
                            <button
                                type="button"
                                @click="formData.type = dosage"
                                :class="formData.type === dosage
                                    ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                                    : 'bg-white text-black border-slate-300 hover:border-blue-400'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-all cursor-pointer"
                                x-text="dosage"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- In Edit Mode: Allow updating Catalog Unit Prices & Default Rack/Shelf --}}
                <div x-show="isEditing" class="pt-2.5 border-t border-blue-200/80 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Cost Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }})</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="formData.purchasePrice"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-blue-600"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Selling Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }}) *</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="formData.sellingPrice"
                            class="w-full h-8 px-2.5 text-xs font-bold text-emerald-800 bg-emerald-50/70 border border-emerald-300 rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Storage Rack</label>
                        <input
                            type="text"
                            x-model="formData.rack"
                            placeholder="Rack A-1"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-blue-600"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Storage Shelf</label>
                        <input
                            type="text"
                            x-model="formData.shelf"
                            placeholder="Shelf 1"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-blue-600"
                        />
                    </div>
                </div>
            </div>

            {{-- =================================================================
                 CARD 3: CLINICAL NOTES & USAGE INSTRUCTIONS (Purple Theme)
                 ================================================================= --}}
            <div class="rounded-xl border border-purple-200 bg-purple-50/30 p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="bg-purple-600 text-white p-1 rounded-md shadow-2xs">
                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    </span>
                    <div>
                        <h4 class="text-xs font-extrabold text-black uppercase tracking-wider">Clinical Notes &amp; Usage</h4>
                        <p class="text-[11px] text-neutral-700 font-medium">Indications, pharmacist dispensing notes, or dosage guidance</p>
                    </div>
                </div>

                <textarea
                    rows="2"
                    x-model="formData.usage"
                    placeholder="e.g., Relief of mild-to-moderate pain and fever. Adults: 1–2 tablets every 6 hours..."
                    class="w-full p-2.5 text-xs font-semibold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-purple-600 resize-none"
                ></textarea>
            </div>

            {{-- =================================================================
                 CARD 4: INITIAL STOCK & PRICING (Amber Theme — Add Mode Only)
                 ================================================================= --}}
            <div x-show="!isEditing" class="rounded-xl border border-amber-200 bg-amber-50/40 p-3.5 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="bg-amber-500 text-white p-1 rounded-md shadow-2xs">
                            <i data-lucide="package-plus" class="w-3.5 h-3.5"></i>
                        </span>
                        <div>
                            <h4 class="text-xs font-extrabold text-black uppercase tracking-wider">Catalog Pricing, Shelf &amp; Initial Batch</h4>
                            <p class="text-[11px] text-neutral-700 font-medium">Set unit prices, physical rack/shelf, and optional opening batch stock</p>
                        </div>
                    </div>
                </div>

                {{-- Row 1: Batch No, Initial Qty, Cost Price, Selling Price --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Batch Number (Optional)</label>
                        <input
                            type="text"
                            x-model="formData.batchNumber"
                            placeholder="e.g., BN-2026-01"
                            class="w-full h-8 px-2.5 text-xs font-bold font-mono bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Initial Quantity</label>
                        <input
                            type="number"
                            min="0"
                            x-model="formData.quantity"
                            placeholder="50"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border border-amber-300 rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Cost Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }}) *</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="formData.purchasePrice"
                            @input="delete formErrors.purchasePrice"
                            placeholder="20.00"
                            :class="formErrors.purchasePrice ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                        <p x-show="formErrors.purchasePrice" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.purchasePrice"></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Selling Price ({{ $storeSettings->currency_symbol ?? 'Rs.' }}) *</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="formData.sellingPrice"
                            @input="delete formErrors.sellingPrice"
                            placeholder="30.00"
                            :class="formErrors.sellingPrice ? 'border-red-500 bg-red-50/20' : 'border-emerald-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold text-emerald-800 bg-emerald-50/70 border rounded-lg focus:outline-none focus:border-emerald-600"
                        />
                        <p x-show="formErrors.sellingPrice" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.sellingPrice"></p>
                    </div>
                </div>

                {{-- Row 2: Dates, Rack, Shelf, Supplier --}}
                <div class="pt-2.5 border-t border-amber-200/80 grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Mfg Date</label>
                        <input
                            type="date"
                            x-model="formData.manufacturingDate"
                            class="w-full h-8 px-2 text-xs font-bold bg-white border border-slate-300 rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Expiry Date</label>
                        <input
                            type="date"
                            x-model="formData.expiryDate"
                            @input="delete formErrors.expiryDate"
                            :class="formErrors.expiryDate ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                        <p x-show="formErrors.expiryDate" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.expiryDate"></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Storage Rack *</label>
                        <input
                            type="text"
                            x-model="formData.rack"
                            @input="delete formErrors.rack"
                            placeholder="Rack A-1"
                            :class="formErrors.rack ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                        <p x-show="formErrors.rack" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.rack"></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-black mb-1">Storage Shelf / Bin *</label>
                        <input
                            type="text"
                            x-model="formData.shelf"
                            @input="delete formErrors.shelf"
                            placeholder="Shelf 1"
                            :class="formErrors.shelf ? 'border-red-500 bg-red-50/20' : 'border-slate-300'"
                            class="w-full h-8 px-2.5 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:border-amber-600"
                        />
                        <p x-show="formErrors.shelf" class="text-[10px] text-red-600 font-semibold mt-0.5" x-text="formErrors.shelf"></p>
                    </div>
                </div>
            </div>
        </form>

        {{-- Sticky Modal Footer --}}
        <div class="px-3.5 sm:px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2.5 shrink-0">
            <button
                type="button"
                @click="closeFormModal()"
                :disabled="isSubmitting"
                class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition-colors cursor-pointer"
            >
                Cancel
            </button>
            <button
                type="submit"
                form="medicineCatalogForm"
                :disabled="isSubmitting"
                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#0F3A2C] shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-60"
            >
                <span x-show="!isSubmitting" x-text="isEditing ? 'Update Medicine' : 'Save Medicine'"></span>
                <span x-show="isSubmitting">Saving...</span>
            </button>
        </div>
    </div>
</div>
