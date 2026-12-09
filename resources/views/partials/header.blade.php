@php
    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'Huzaifa Zafi';
    $userUsername = $currentUser->username ?? 'huzaifazafi';
    $userRole = $currentUser->role ?? 'Admin';
    $userInitial = strtoupper(substr(trim($userName), 0, 1) ?: 'H');
    $roleVariant = $userRole === 'Admin' ? 'primary' : 'default';
    $initialCollapsed = (bool) ($currentUser?->sidebar_collapsed ?? false);

    $lowStockCount = (int) ($inventoryAnalytics->lowStockCount ?? 0);
    $expiringSoonCount = (int) ($inventoryAnalytics->expiringSoonCount ?? 0);
    $expiredCount = (int) ($inventoryAnalytics->expiredCount ?? 0);
    $totalAlerts = (int) ($inventoryAnalytics->totalAlerts ?? ($lowStockCount + $expiringSoonCount + $expiredCount));

    $resolvedTitle = html_entity_decode(trim($__env->yieldContent('page_title')), ENT_QUOTES, 'UTF-8');
    if ($resolvedTitle === '') {
        $resolvedTitle = match (true) {
            request()->is('/') || request()->routeIs('counter') => 'Medicine Counter',
            request()->routeIs('medicines.*') => 'Medicines Management',
            request()->routeIs('inventory.*') => 'Inventory & Stock Control',
            request()->routeIs('pos.*') => 'Sales & POS Billing',
            request()->routeIs('sales.*') => 'Sales & Invoice History',
            request()->routeIs('dashboard') => 'Store Dashboard',
            request()->routeIs('employees.*') => 'Employees & Permissions',
            request()->routeIs('reports.*') => 'Financial Reports',
            request()->routeIs('settings.*') => 'System Settings',
            default => $storeSettings->store_name ?? 'Abu Bakar Medical Store',
        };
    }
@endphp

<header class="sticky top-0 z-20 bg-white/95 backdrop-blur-xs border-b border-gray-100 px-3 sm:px-6 py-2.5 sm:py-3">
    <div class="flex items-center justify-between gap-2 sm:gap-4">
        {{-- Left: Mobile hamburger, desktop collapse toggle & current view title --}}
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
            <button
                type="button"
                @click="mobileMenuOpen = true"
                class="lg:hidden p-1.5 sm:p-2 rounded-lg text-black hover:bg-gray-100 transition-colors cursor-pointer shrink-0"
                aria-label="Open mobile navigation"
            >
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>

            <button
                type="button"
                @click="toggleSidebar()"
                class="hidden lg:flex p-2 rounded-lg text-black hover:bg-gray-100 transition-colors cursor-pointer shrink-0"
                :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                aria-label="Toggle sidebar width"
            >
                <span @if(! $initialCollapsed) x-cloak @endif x-show="sidebarCollapsed">
                    <i data-lucide="panel-left-open" class="w-5 h-5 text-[#1C9A58]"></i>
                </span>
                <span @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed">
                    <i data-lucide="panel-left-close" class="w-5 h-5"></i>
                </span>
            </button>

            <div class="min-w-0 flex-1 flex flex-col justify-center gap-1">
                <h2 class="text-sm sm:text-base font-extrabold text-black tracking-tight leading-none truncate">
                    {{ $resolvedTitle }}
                </h2>
                <div class="flex items-center gap-1.5 overflow-hidden">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1C9A58] shrink-0"></span>
                    <span data-store-tagline class="text-[10px] sm:text-[11px] text-black font-medium leading-none truncate">
                        {{ $storeSettings->tagline ?? 'Pharmacy Inventory System' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Right: Quick POS action, Stock Alerts Bell & Single-Row Employee Profile --}}
        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
            @if (! request()->routeIs('pos.*'))
                @permission('sales', 'view')
                    <a
                        href="{{ route('pos.index') }}"
                        class="sm:hidden p-2 rounded-xl bg-[#1C9A58] hover:bg-[#158046] text-white shadow-xs transition-colors cursor-pointer"
                        title="Open Billing & POS Counter"
                    >
                        <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                    </a>
                    <div class="hidden sm:block">
                        <x-button href="{{ route('pos.index') }}" variant="primary" size="sm" icon-left="shopping-cart" class="text-xs font-bold">
                            POS Bill
                        </x-button>
                    </div>
                @endpermission
            @endif

            {{-- Notification Bell Dropdown (Live Reactive via $store.inventoryAlerts) --}}
            <div class="relative" @keydown.escape.window="showNotifications = false">
                <button
                    type="button"
                    @click="showNotifications = !showNotifications; showUserDropdown = false; if (showNotifications) { $store.inventoryAlerts.refresh(); }"
                    class="relative p-2 rounded-xl text-gray-600 hover:bg-gray-100 transition-colors cursor-pointer"
                    aria-label="Stock alerts notifications"
                >
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    <span
                        @if ($totalAlerts === 0) x-cloak @endif
                        x-show="$store.inventoryAlerts.totalAlerts > 0"
                        class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white animate-pulse"
                    ></span>
                </button>

                <div
                    x-cloak
                    x-show="showNotifications"
                    @click.outside="showNotifications = false"
                    x-transition
                    class="fixed sm:absolute right-3 sm:right-0 top-14 sm:top-auto sm:mt-2 w-[calc(100vw-24px)] max-w-[360px] sm:w-96 max-h-[calc(100dvh-76px)] flex flex-col bg-white rounded-2xl shadow-xl border border-gray-100 p-4 z-50"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-500"></i>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                Stock &amp; Expiry Alerts
                            </h4>
                        </div>
                        <span
                            :class="$store.inventoryAlerts.totalAlerts > 0 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border"
                            x-text="$store.inventoryAlerts.totalAlerts + ' Items'"
                        >
                            {{ $totalAlerts }} Items
                        </span>
                    </div>

                    <div class="py-2 space-y-2 max-h-72 overflow-y-auto text-xs">
                        <div
                            x-show="$store.inventoryAlerts.totalAlerts === 0"
                            class="py-6 text-center text-gray-400"
                        >
                            <i data-lucide="check-circle-2" class="w-8 h-8 text-[#1C9A58] mx-auto mb-2 opacity-80"></i>
                            <p>All medicines have adequate stock and valid expiry dates!</p>
                        </div>

                        <div
                            x-show="$store.inventoryAlerts.lowStockCount > 0"
                            class="p-2.5 rounded-lg bg-amber-50/70 border border-amber-100 text-amber-900"
                        >
                            <div class="font-bold flex items-center justify-between">
                                <span>Low Stock Medicines</span>
                                <span
                                    class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                    x-text="$store.inventoryAlerts.lowStockCount + ' items'"
                                >
                                    {{ $lowStockCount }} items
                                </span>
                            </div>
                            <p class="text-[11px] text-amber-700 mt-1">
                                Several pharmaceuticals are below their reorder threshold.
                            </p>
                        </div>

                        <div
                            x-show="$store.inventoryAlerts.expiringSoonCount > 0"
                            class="p-2.5 rounded-lg bg-orange-50/70 border border-orange-100 text-orange-900"
                        >
                            <div class="font-bold flex items-center justify-between">
                                <span>Expiring Within {{ $storeSettings->near_expiry_days ?? 60 }} Days</span>
                                <span
                                    class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                    x-text="$store.inventoryAlerts.expiringSoonCount + ' items'"
                                >
                                    {{ $expiringSoonCount }} items
                                </span>
                            </div>
                            <p class="text-[11px] text-orange-700 mt-1">
                                Inspect batch dates on shelves to rotate oldest stocks.
                            </p>
                        </div>

                        <div
                            x-show="$store.inventoryAlerts.expiredCount > 0"
                            class="p-2.5 rounded-lg bg-rose-50/70 border border-rose-100 text-rose-900"
                        >
                            <div class="font-bold flex items-center justify-between">
                                <span>Expired Batches</span>
                                <span
                                    class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200"
                                    x-text="$store.inventoryAlerts.expiredCount + ' items'"
                                >
                                    {{ $expiredCount }} items
                                </span>
                            </div>
                            <p class="text-[11px] text-rose-700 mt-1">
                                Discard expired stock immediately from dispensing racks.
                            </p>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-100">
                        <x-button href="{{ route('inventory.index') }}" variant="ghost" size="sm" :full-width="true" icon-right="external-link">
                            Inspect Inventory Center
                        </x-button>
                    </div>
                </div>
            </div>

            {{-- Single-Row Employee Profile Pill & Account Switcher Dropdown --}}
            <div class="relative" @keydown.escape.window="showUserDropdown = false">
                <button
                    type="button"
                    @click="showUserDropdown = !showUserDropdown; showNotifications = false"
                    class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-gray-100 transition-colors border border-gray-200/80 cursor-pointer"
                    aria-label="Employee profile menu"
                >
                    <div class="w-8 h-8 rounded-full bg-[#E8F6EF] text-[#1C9A58] border border-[#BDE8D2] flex items-center justify-center font-bold text-xs shrink-0">
                        {{ $userInitial }}
                    </div>
                    <div class="hidden md:flex items-center gap-2 text-left pr-1">
                        <span class="text-xs font-bold text-gray-900 whitespace-nowrap">
                            {{ $userName }}
                        </span>
                        <x-badge :variant="$roleVariant" size="sm">
                            {{ $userRole }}
                        </x-badge>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                </button>

                <div
                    x-cloak
                    x-show="showUserDropdown"
                    @click.outside="showUserDropdown = false"
                    x-transition
                    class="fixed sm:absolute right-3 sm:right-0 top-14 sm:top-auto sm:mt-2 w-[calc(100vw-24px)] max-w-[288px] sm:w-72 max-h-[calc(100dvh-76px)] overflow-y-auto bg-white rounded-2xl shadow-xl border border-gray-100 p-4 z-50"
                >
                    <div class="pb-3 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-[#1C9A58] text-white flex items-center justify-center font-bold text-sm shrink-0">
                                {{ $userInitial }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $userName }}</p>
                                <p class="text-xs text-gray-400 font-mono truncate">{{ '@' . $userUsername }}</p>
                                <div class="mt-1">
                                    <x-badge :variant="$roleVariant" size="sm">{{ $userRole }}</x-badge>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="py-2.5 border-b border-gray-100 space-y-1">
                        @permission('employees', 'view')
                            <a
                                href="{{ route('employees.index') }}"
                                class="w-full p-2 rounded-lg text-left text-xs font-bold text-gray-700 hover:bg-emerald-50 hover:text-[#1C9A58] flex items-center gap-2 transition-colors"
                            >
                                <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                                <span>Staff &amp; Roles Management</span>
                            </a>
                        @endpermission

                        @admin
                            <a
                                href="{{ route('settings.index') }}"
                                class="w-full p-2 rounded-lg text-left text-xs font-bold text-gray-700 hover:bg-emerald-50 hover:text-[#1C9A58] flex items-center gap-2 transition-colors"
                            >
                                <i data-lucide="settings" class="w-3.5 h-3.5 text-slate-400"></i>
                                <span>Pharmacy System Settings</span>
                            </a>
                        @endadmin

                        @auth
                            <button
                                type="button"
                                @click="showUserDropdown = false; $dispatch('open-modal', 'change-own-password-modal')"
                                class="w-full p-2 rounded-lg text-left text-xs font-bold text-gray-700 hover:bg-emerald-50 hover:text-[#1C9A58] flex items-center gap-2 transition-colors cursor-pointer"
                            >
                                <i data-lucide="key-round" class="w-3.5 h-3.5 text-slate-400"></i>
                                <span>Change My Password</span>
                            </button>
                        @endauth

                        <button
                            type="button"
                            @click="showUserDropdown = false; $dispatch('open-modal', 'login-modal')"
                            class="w-full p-2 rounded-lg text-left text-xs font-bold text-gray-700 hover:bg-emerald-50 hover:text-[#1C9A58] flex items-center gap-2 transition-colors cursor-pointer"
                        >
                            <i data-lucide="user-check" class="w-3.5 h-3.5 text-slate-400"></i>
                            <span>Switch Account / Login</span>
                        </button>
                    </div>

                    <div class="pt-2">
                        <button
                            type="button"
                            @click="confirmSignOut()"
                            class="w-full flex items-center justify-center gap-2 py-2 px-3 text-xs font-bold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
                        >
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                            <span>Sign Out / Lock Station</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
