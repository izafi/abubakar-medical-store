@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'System Settings')

@section('content')
    <div
        x-data="settingsManager(@js($settingsData), @js($currentAdmin), @js($dbInfo))"
        class="space-y-4 font-sans select-none max-w-6xl mx-auto pb-10"
    >
        {{-- =========================================================================
             1. PAGE HEADER
             ========================================================================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="text-lg sm:text-xl font-bold text-black tracking-tight leading-snug flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="sliders" class="w-4 h-4 text-[#1C9A58]"></i>
                    </span>
                    <span>System Settings</span>
                </h1>
                <div class="flex items-center gap-2 flex-wrap mt-0.5 text-[13px] sm:text-sm text-black font-normal leading-normal">
                    <span>Configure store profile, inventory thresholds, and admin security</span>
                </div>
            </div>

            <button
                type="button"
                @click="saveAllSettings()"
                :disabled="isSaving"
                :class="justSaved ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-[#1C9A58] hover:bg-[#158046]'"
                class="justify-center px-3.5 py-2 rounded-xl text-[13px] font-bold text-white shadow-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap self-start sm:self-auto disabled:opacity-50"
            >
                <template x-if="isSaving">
                    <span class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span>Saving...</span>
                    </span>
                </template>
                <template x-if="!isSaving && justSaved">
                    <span class="flex items-center gap-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Saved Successfully</span>
                    </span>
                </template>
                <template x-if="!isSaving && !justSaved">
                    <span class="flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Save Changes</span>
                    </span>
                </template>
            </button>
        </div>

        {{-- =========================================================================
             2. NAVIGATION TABS (2x2 Grid on Mobile < sm, Single Row on Desktop >= sm)
             ========================================================================= --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-1.5 grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <template x-for="tab in tabs" :key="tab.id">
                <button
                    type="button"
                    @click="switchTab(tab.id)"
                    :class="activeTab === tab.id
                        ? 'bg-[#1C9A58] text-white shadow-xs'
                        : 'bg-slate-50 hover:bg-slate-100 text-black border border-slate-200'"
                    class="min-w-0 flex items-center justify-center sm:justify-start gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all cursor-pointer"
                >
                    <i :data-lucide="tab.icon" class="w-3.5 h-3.5 shrink-0"></i>
                    <span class="truncate" x-text="tab.label"></span>
                </button>
            </template>
        </div>

        {{-- =========================================================================
             TAB 1: STORE PROFILE & PHARMACY LICENSE
             ========================================================================= --}}
        <form x-show="activeTab === 'profile'" @submit.prevent="saveStoreProfile()" class="space-y-4">
            {{-- Section 1: Store Identity --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="store" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Store Profile &amp; Branding</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Details displayed on invoices, billing receipts, and application headers
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Store Name <span class="text-rose-600">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                required
                                x-model="formData.storeName"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="Abubakar Medical Store"
                            />
                            <i data-lucide="store" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Branch Name <span class="text-rose-600">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                required
                                x-model="formData.branchName"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="Main Branch"
                            />
                            <i data-lucide="building" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Drug Sales License #
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                x-model="formData.licenseNumber"
                                class="w-full h-9 pl-9 pr-3 text-xs font-mono bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="PB-LHR-2026-99042"
                            />
                            <i data-lucide="file-text" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-bold text-black mb-1">
                            System Tagline / Header Slogan
                        </label>
                        <input
                            type="text"
                            x-model="formData.tagline"
                            class="w-full h-9 px-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                            placeholder="PHARMACY INVENTORY SYSTEM"
                        />
                    </div>
                </div>
            </div>

            {{-- Section 2: Contact & Official Location --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Contact &amp; Location Information</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Official contact details printed on receipts and customer invoices
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Contact Phone
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                x-model="formData.phone"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="+92 300 1234567"
                            />
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Official Email
                        </label>
                        <div class="relative">
                            <input
                                type="email"
                                x-model="formData.email"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="info@abubakarmedical.pk"
                            />
                            <i data-lucide="mail" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-black mb-1">
                            Physical Address
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                x-model="formData.address"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="Main Bazar, Medical Market, Pakistan"
                            />
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Currency & Localization --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="coins" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Currency &amp; Display Formats</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Default currency code and prefix symbol used across all tables and invoices
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Currency Code <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            x-model="formData.currency"
                            class="w-full h-9 px-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                            placeholder="Rs"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Display Currency Prefix
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                x-model="formData.currencySymbol"
                                class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                                placeholder="Rs."
                            />
                            <i data-lucide="coins" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 4: Thermal Receipt Printer (Auto Single-Slip Height) --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="printer" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Thermal Receipt Printer</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Automatically measures exact single-slip height so the printer stops right after each receipt
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Thermal Roll Width
                        </label>
                        <select
                            x-model.number="formData.thermalPaperWidthMm"
                            class="w-full h-9 px-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all cursor-pointer"
                        >
                            <option :value="80">80mm Thermal Roll (Standard)</option>
                            <option :value="58">58mm Thermal Roll (Compact)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">
                            Bottom Cut Margin (mm)
                        </label>
                        <input
                            type="number"
                            min="0"
                            max="40"
                            x-model.number="formData.thermalBottomFeedMm"
                            class="w-full h-9 px-3 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                            placeholder="8"
                        />
                        <p class="text-[11px] text-slate-500 font-medium mt-1">
                            Extra space (0–40 mm) below the last line so the cutter does not clip text. Default: 8 mm.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-1">
                <button
                    type="submit"
                    :disabled="isSaving"
                    class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-lg text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors shadow-xs flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                >
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Save Store Profile</span>
                </button>
            </div>
        </form>

        {{-- =========================================================================
             TAB 2: INVENTORY & EXPIRY ALERT THRESHOLDS
             ========================================================================= --}}
        <form x-cloak x-show="activeTab === 'inventory'" @submit.prevent="saveInventoryRules()" class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center shrink-0">
                        <i data-lucide="sliders" class="w-3.5 h-3.5 text-amber-700"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Inventory Warning Thresholds</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Set trigger values for low-stock badges and near-expiry shelf warnings
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    {{-- Low Stock Threshold --}}
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-black">
                                Low Stock Threshold (Units)
                            </label>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                Warning Trigger
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 font-medium leading-relaxed">
                            When batch quantity drops at or below this value, an amber warning badge is shown in inventory tables.
                        </p>
                        <input
                            type="number"
                            min="1"
                            max="1000"
                            x-model.number="formData.lowStockThreshold"
                            class="w-full h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                        />
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-600 pt-0.5">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                            <span>Rule: Stock &le; <strong x-text="formData.lowStockThreshold"></strong> units flags Low Stock</span>
                        </div>
                    </div>

                    {{-- Near-Expiry Horizon --}}
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-black">
                                Near-Expiry Horizon (Days)
                            </label>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-200">
                                FEFO Priority
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 font-medium leading-relaxed">
                            Batches expiring within this number of days will be highlighted for early dispensing under FEFO rules.
                        </p>
                        <input
                            type="number"
                            min="1"
                            max="365"
                            x-model.number="formData.nearExpiryDays"
                            class="w-full h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 transition-all"
                        />
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-600 pt-0.5">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                            <span>Rule: Expiry within <strong x-text="formData.nearExpiryDays"></strong> days flags Near Expiry</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Safety & Dispensing Policies --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Safety &amp; Dispensing Policies</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Standard operational safety controls enforced across POS billing counters
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <label class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/50 cursor-pointer">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-black">Block Expired Medicine Sales</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                Strictly prevents staff from adding expired medicine batches to invoices
                            </div>
                        </div>
                        <input type="checkbox" x-model="policies.blockExpiredSales" class="w-4 h-4 shrink-0 accent-[#1C9A58] rounded border-slate-300 cursor-pointer" />
                    </label>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/50 cursor-pointer">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-black">Near-Expiry Warning Prompt</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                Displays operational warning when dispensing a batch expiring within the warning horizon
                            </div>
                        </div>
                        <input type="checkbox" x-model="policies.warnNearExpiryPOS" class="w-4 h-4 shrink-0 accent-[#1C9A58] rounded border-slate-300 cursor-pointer" />
                    </label>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/50 cursor-pointer">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-black">Mandatory Batch Selection</div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                Requires selecting a specific verified batch for accurate FEFO/FIFO deduction
                            </div>
                        </div>
                        <input type="checkbox" x-model="policies.requireBatchSelection" class="w-4 h-4 shrink-0 accent-[#1C9A58] rounded border-slate-300 cursor-pointer" />
                    </label>
                </div>
            </div>

            <div class="flex justify-end pt-1">
                <button
                    type="submit"
                    :disabled="isSaving"
                    class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-lg text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors shadow-xs flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                >
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Save Inventory Rules</span>
                </button>
            </div>
        </form>

        {{-- =========================================================================
             TAB 3: SECURITY & ACCESS
             ========================================================================= --}}
        <div x-cloak x-show="activeTab === 'security'" class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Administrator Profile</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Primary system administrator holding full pharmacy privileges
                        </p>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-10 h-10 rounded-xl bg-[#1C9A58] text-white flex items-center justify-center font-bold text-sm shadow-xs shrink-0"
                            x-text="(currentAdmin.name || 'H').charAt(0).toUpperCase()"
                        ></div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-black truncate" x-text="currentAdmin.name || 'Huzaifa Zafi'"></div>
                            <div class="text-xs font-semibold text-slate-600 mt-0.5 truncate" x-text="currentAdmin.email || 'huzaifazafi156@gmail.com'"></div>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-900 border border-purple-200">
                                    Administrator
                                </span>
                                <span class="text-[11px] font-semibold text-slate-500" x-text="`ID: ${currentAdmin.employeeId || 'EMP-001'}`"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="key-round" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">Update Administrator Password</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Secure your administrator account credentials with a strong password
                        </p>
                    </div>
                </div>

                <form @submit.prevent="changeAdminPassword()" class="space-y-3 max-w-lg">
                    <div>
                        <label class="block text-xs font-bold text-black mb-1">Current Password</label>
                        <div class="relative">
                            <input
                                :type="showCurrentPass ? 'text' : 'password'"
                                x-model="passwordForm.currentPassword"
                                placeholder="Enter current password"
                                class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58]"
                            />
                            <i data-lucide="lock" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <button type="button" @click="showCurrentPass = !showCurrentPass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-black cursor-pointer">
                                <span x-show="!showCurrentPass"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                                <span x-cloak x-show="showCurrentPass"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">New Password <span class="text-rose-600">*</span></label>
                        <div class="relative">
                            <input
                                :type="showNewPass ? 'text' : 'password'"
                                required
                                x-model="passwordForm.newPassword"
                                placeholder="Enter new password (min 4 characters)"
                                class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58]"
                            />
                            <i data-lucide="key-round" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <button type="button" @click="showNewPass = !showNewPass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-black cursor-pointer">
                                <span x-show="!showNewPass"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                                <span x-cloak x-show="showNewPass"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-black mb-1">Confirm New Password <span class="text-rose-600">*</span></label>
                        <div class="relative">
                            <input
                                :type="showConfirmPass ? 'text' : 'password'"
                                required
                                x-model="passwordForm.confirmPassword"
                                placeholder="Re-enter new password to verify"
                                class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-lg text-black font-bold focus:outline-none focus:border-[#1C9A58]"
                            />
                            <i data-lucide="key-round" class="w-3.5 h-3.5 text-black absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <button type="button" @click="showConfirmPass = !showConfirmPass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-black cursor-pointer">
                                <span x-show="!showConfirmPass"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                                <span x-cloak x-show="showConfirmPass"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                            </button>
                        </div>
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            :disabled="isChangingPassword"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-lg text-xs font-bold text-white bg-[#1C9A58] hover:bg-[#0F3A2C] transition-colors shadow-xs flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                        >
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span x-text="isChangingPassword ? 'Updating...' : 'Update Password'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- =========================================================================
             TAB 4: SYSTEM, MYSQL HEALTH & DANGER ZONE
             ========================================================================= --}}
        <div x-cloak x-show="activeTab === 'system'" class="space-y-4">
            {{-- Health Status Cards --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="activity" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">System Health &amp; Operations</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Live status of your pharmacy store operations, storage, and real-time alerts
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3">
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 min-w-0">
                        <div class="text-[11px] font-bold text-black uppercase tracking-wider">STORE STATUS</div>
                        <div class="text-xs sm:text-sm font-bold text-black mt-1 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#1C9A58] shrink-0"></span>
                            <span>Online &amp; Active</span>
                        </div>
                        <div class="text-[10px] text-slate-500 mt-0.5 truncate">All stations synced</div>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 min-w-0">
                        <div class="text-[11px] font-bold text-black uppercase tracking-wider">DATA STORAGE</div>
                        <div class="text-xs sm:text-sm font-bold text-black mt-1 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#1C9A58] shrink-0"></span>
                            <span>Connected</span>
                        </div>
                        <div class="text-[10px] text-slate-500 mt-0.5 truncate">Secure store records</div>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 min-w-0">
                        <div class="text-[11px] font-bold text-black uppercase tracking-wider">STOCK MONITORING</div>
                        <div class="text-xs sm:text-sm font-bold text-black mt-1 flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#1C9A58] shrink-0"></i>
                            <span>Live Tracking</span>
                        </div>
                        <div class="text-[10px] text-slate-500 mt-0.5 truncate">Low stock &amp; expiry alerts</div>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 min-w-0">
                        <div class="text-[11px] font-bold text-black uppercase tracking-wider">PHARMACY SUITE</div>
                        <div class="text-xs sm:text-sm font-bold text-black mt-1 truncate" x-text="formData.branchName || 'Main Branch'">Main Branch</div>
                        <div class="text-[10px] text-slate-500 mt-0.5 truncate">Active production edition</div>
                    </div>
                </div>
            </div>

            {{-- Utilities & Export --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <i data-lucide="database" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-black">System Utilities &amp; Backup</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">
                            Export system preferences or refresh application state
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <button
                        type="button"
                        @click="exportConfig()"
                        class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-black text-xs font-bold shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer"
                    >
                        <i data-lucide="download" class="w-3.5 h-3.5 text-black"></i>
                        <span>Export Store Settings</span>
                    </button>

                    <button
                        type="button"
                        @click="refreshSystemState()"
                        class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-black text-xs font-bold shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer"
                    >
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-black"></i>
                        <span>Refresh System Data</span>
                    </button>
                </div>
            </div>

            {{-- Danger Zone: Reset Pharmacy Catalog & Sales Data --}}
            <div class="bg-white rounded-xl border border-rose-200 shadow-xs p-4 sm:p-5 space-y-3">
                <div class="flex items-center gap-2 pb-2.5 border-b border-rose-100">
                    <div class="w-7 h-7 rounded-lg bg-rose-50 border border-rose-200 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-rose-600"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-rose-950">Danger Zone: Reset Pharmacy Catalog &amp; Sales Data</h2>
                        <p class="text-xs text-rose-600 font-semibold mt-0.5">
                            High-security maintenance action for resetting transactional pharmacy tables
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-3 rounded-lg border border-rose-200 bg-rose-50/50">
                    <div>
                        <div class="text-xs font-bold text-rose-950">
                            Reset Catalog, Inventory Batches &amp; Sales History
                        </div>
                        <div class="text-[11px] text-rose-800 font-medium mt-0.5 leading-relaxed">
                            Safely clears medicines, batches, stock histories, sales, and invoices while preserving staff accounts, permissions, and store settings.
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="resetSystemData()"
                        :disabled="isSaving"
                        class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer shrink-0 disabled:opacity-50"
                    >
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Reset Pharmacy Data</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
