{{-- =========================================================================
     GLOBAL EDIT MEDICINE MODAL (Matches Reference "Edit: <Medicine> [Editing Catalog]")
     Triggered from the Medicine Counter table pencil icon & Medicine Details popup
     ========================================================================= --}}
<div
    x-data
    x-cloak
    x-show="$store.quickMedicineModal.open"
    x-transition.opacity
    @keydown.escape.window="if ($store.quickMedicineModal.open) $store.quickMedicineModal.close()"
    class="fixed inset-0 z-[60] flex items-center justify-center p-3.5 sm:p-4 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="$store.quickMedicineModal.close()"
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-[calc(100vw-28px)] sm:max-w-3xl max-h-[84dvh] sm:max-h-[92vh] flex flex-col overflow-hidden"
    >
        {{-- =================================================================
             1. MODAL HEADER
             ================================================================= --}}
        <div class="px-3.5 sm:px-5 py-3 sm:py-4 bg-white border-b border-slate-200 flex items-start justify-between gap-2.5 sm:gap-3 shrink-0">
            <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 via-[#1C9A58] to-teal-400 text-white shadow-xs flex items-center justify-center shrink-0">
                    <i data-lucide="pill" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="text-base sm:text-lg font-bold text-black tracking-tight leading-tight"
                            x-text="'Edit: ' + $store.quickMedicineModal.headerTitle"
                        ></h3>
                        <span class="bg-amber-100 text-amber-900 border border-amber-300 px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-2xs">
                            Editing Catalog
                        </span>
                    </div>
                    <p class="text-xs text-black font-medium mt-0.5">
                        Update pharmaceutical specifications, distributor, formula, and clinical notes.
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.quickMedicineModal.close()"
                class="p-1.5 rounded-lg text-black hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                aria-label="Close edit medicine modal"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- =================================================================
             2. SCROLLABLE FORM BODY
             ================================================================= --}}
        <form
            novalidate
            @submit.prevent="$store.quickMedicineModal.submit()"
            class="p-3 sm:p-5 overflow-y-auto overflow-x-hidden space-y-2.5 sm:space-y-3.5 flex-1 bg-white"
        >
            {{-- CARD 1: MEDICINE IDENTITY & DISTRIBUTOR --}}
            <div class="p-3.5 rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/35 via-white to-teal-50/20 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-emerald-100">
                    <div class="flex items-center gap-2">
                        <span class="bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-1.5 rounded-lg shadow-2xs shrink-0">
                            <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                            Medicine Identity &amp; Distributor
                        </h4>
                    </div>
                    <span
                        class="font-mono text-[11px] font-bold text-emerald-900 bg-emerald-100/80 border border-emerald-300 px-2 py-0.5 rounded-md whitespace-nowrap shrink-0"
                        x-text="$store.quickMedicineModal.form.medicineId"
                    ></span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
                    {{-- Medicine ID --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="hash" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Medicine ID</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.medicineId"
                            readonly
                            class="w-full h-9 px-3 text-xs font-mono font-bold bg-emerald-50/50 border border-emerald-200 rounded-lg text-black cursor-not-allowed"
                        >
                    </div>

                    {{-- Product Name --}}
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="pill" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Product Name</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.name"
                            @input="delete $store.quickMedicineModal.errors.name"
                            placeholder="e.g. Brufen 100mg/5ml"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickMedicineModal.errors.name
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickMedicineModal.errors.name"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickMedicineModal.errors.name"
                        ></p>
                    </div>

                    {{-- Distributor Name --}}
                    <div class="col-span-2 sm:col-span-1">
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="truck" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Distributor Name</span>
                            <span class="text-[10px] font-medium text-slate-500">(Optional)</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.brand"
                            placeholder="e.g. Ali Brothers, Muller & Phipps"
                            class="w-full h-9 px-3 text-xs font-semibold bg-white border border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                        >
                    </div>
                </div>

                {{-- Generic Formulation --}}
                <div>
                    <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                        <i data-lucide="flask-conical" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                        <span>Generic Formulation (INN Active Substance)</span>
                        <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="text"
                        x-model="$store.quickMedicineModal.form.genericName"
                        @input="delete $store.quickMedicineModal.errors.genericName"
                        placeholder="e.g. Ibuprofen"
                        class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                        :class="$store.quickMedicineModal.errors.genericName
                            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                            : 'border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20'"
                    >
                    <p
                        x-cloak
                        x-show="$store.quickMedicineModal.errors.genericName"
                        class="text-[11px] text-rose-600 font-semibold mt-1"
                        x-text="$store.quickMedicineModal.errors.genericName"
                    ></p>
                </div>
            </div>

            {{-- CARD 2: FORMULATION, TYPE & CLASSIFICATION --}}
            <div class="p-3.5 rounded-xl border border-blue-200/90 bg-gradient-to-br from-blue-50/40 via-white to-indigo-50/20 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-blue-100">
                    <div class="flex items-center gap-2">
                        <span class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-1.5 rounded-lg shadow-2xs shrink-0">
                            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-bold text-black uppercase tracking-wider">
                            Formulation, Type &amp; Classification
                        </h4>
                    </div>
                    <span
                        class="text-[11px] font-bold text-blue-900 bg-blue-100/80 border border-blue-200 px-2.5 py-0.5 rounded-md"
                        x-text="$store.quickMedicineModal.form.type || 'Tablet'"
                    ></span>
                </div>

                {{-- Select Dosage Form / Type Pills --}}
                <div>
                    <label class="block text-xs font-bold text-black mb-1.5">
                        Select Dosage Form / Type <span class="text-rose-600">*</span>
                    </label>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="dosage in $store.quickMedicineModal.dosageTypes" :key="dosage">
                            <button
                                type="button"
                                @click="$store.quickMedicineModal.form.type = dosage"
                                class="px-3 py-1 rounded-lg text-xs font-bold border transition-all cursor-pointer"
                                :class="$store.quickMedicineModal.form.type === dosage
                                    ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                    : 'bg-white text-black border-slate-200 hover:border-blue-300 hover:bg-blue-50/40'"
                                x-text="dosage"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Strength, Category, Manufacturer --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <span>Dosage Strength</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.strength"
                            @input="delete $store.quickMedicineModal.errors.strength"
                            placeholder="e.g. 500mg, 100mg/5ml"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickMedicineModal.errors.strength
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:ring-blue-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickMedicineModal.errors.strength"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickMedicineModal.errors.strength"
                        ></p>
                    </div>

                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <span>Therapeutic Category</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <select
                            x-model="$store.quickMedicineModal.form.category"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 rounded-lg text-black cursor-pointer"
                        >
                            <template x-for="cat in $store.quickMedicineModal.categories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="building-2" class="w-3 h-3 text-blue-600 shrink-0"></i>
                            <span>Manufacturer</span>
                            <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.manufacturer"
                            @input="delete $store.quickMedicineModal.errors.manufacturer"
                            placeholder="e.g. Abbott, GSK"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border rounded-lg text-black focus:outline-none focus:ring-2 transition-all"
                            :class="$store.quickMedicineModal.errors.manufacturer
                                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                                : 'border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:ring-blue-600/20'"
                        >
                        <p
                            x-cloak
                            x-show="$store.quickMedicineModal.errors.manufacturer"
                            class="text-[11px] text-rose-600 font-semibold mt-1"
                            x-text="$store.quickMedicineModal.errors.manufacturer"
                        ></p>
                    </div>
                </div>

                {{-- Chemical Formula (2 cols) & Low Stock Alert (1 col) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="stethoscope" class="w-3 h-3 text-purple-600 shrink-0"></i>
                            <span>Chemical Formula / Composition</span>
                            <span class="text-[10px] font-medium text-slate-500">(Optional)</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.formula"
                            placeholder="e.g. Ibuprofen"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-blue-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 rounded-lg text-black transition-all"
                        >
                    </div>

                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="alert-triangle" class="w-3 h-3 text-amber-500 shrink-0"></i>
                            <span>Low Stock Alert</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="1"
                            x-model="$store.quickMedicineModal.form.minStockAlert"
                            placeholder="15"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-amber-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 rounded-lg text-black transition-all"
                        >
                    </div>
                </div>

                {{-- Storage Rack & Shelf / Bin --}}
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="map-pin" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Storage Rack</span>
                            <span class="hidden sm:inline text-[10px] font-medium text-slate-500">(e.g. Rack A-1, 4)</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.rack"
                            placeholder="Rack A-1"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                        >
                    </div>

                    <div>
                        <label class="flex items-center gap-1 text-xs font-bold text-black mb-1">
                            <i data-lucide="map-pin" class="w-3 h-3 text-[#1C9A58] shrink-0"></i>
                            <span>Shelf / Bin</span>
                            <span class="hidden sm:inline text-[10px] font-medium text-slate-500">(e.g. Shelf 1, 2)</span>
                        </label>
                        <input
                            type="text"
                            x-model="$store.quickMedicineModal.form.shelf"
                            placeholder="Shelf 1"
                            class="w-full h-9 px-3 text-xs font-bold bg-white border border-slate-300 hover:border-emerald-400 focus:border-[#1C9A58] focus:outline-none focus:ring-2 focus:ring-[#1C9A58]/20 rounded-lg text-black transition-all"
                        >
                    </div>
                </div>
            </div>

            {{-- CARD 3: THERAPEUTIC INDICATIONS & CLINICAL NOTES --}}
            <div class="p-3.5 rounded-xl border border-slate-200 bg-white shadow-2xs space-y-1.5">
                <label class="flex items-center gap-1.5 text-xs font-bold text-black">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-purple-600 shrink-0"></i>
                    <span>Therapeutic Indications &amp; Clinical Notes</span>
                    <span class="text-[10px] font-medium text-slate-500">(Optional)</span>
                </label>
                <input
                    type="text"
                    x-model="$store.quickMedicineModal.form.usage"
                    placeholder="General pharmaceutical treatment"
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
                    @click="$store.quickMedicineModal.close()"
                    class="flex-1 sm:flex-none text-xs font-bold px-3 sm:px-4 py-2 rounded-lg border border-slate-300 bg-white text-black hover:bg-slate-100 cursor-pointer transition-all text-center whitespace-nowrap"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="$store.quickMedicineModal.submit()"
                    :disabled="$store.quickMedicineModal.saving"
                    class="flex-1 sm:flex-none bg-[#1C9A58] hover:bg-[#158046] disabled:opacity-60 text-white font-bold text-xs px-3 sm:px-4 py-2 rounded-lg shadow-2xs cursor-pointer transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                >
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span x-text="$store.quickMedicineModal.saving ? 'Saving...' : 'Save Changes'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
