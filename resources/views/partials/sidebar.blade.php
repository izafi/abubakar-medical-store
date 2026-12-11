@php
    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'Huzaifa Zafi';
    $userRole = $currentUser->role ?? 'Admin';
    $userInitial = strtoupper(substr(trim($userName), 0, 1) ?: 'H');
    $lowStockCount = (int) ($inventoryAnalytics->lowStockCount ?? 0);
    $expiringSoonCount = (int) ($inventoryAnalytics->expiringSoonCount ?? 0);
    $expiredCount = (int) ($inventoryAnalytics->expiredCount ?? 0);
    $totalInventoryAlerts = $lowStockCount + $expiringSoonCount + $expiredCount;
    $activeAlertKinds = ($lowStockCount > 0 ? 1 : 0) + ($expiringSoonCount > 0 ? 1 : 0) + ($expiredCount > 0 ? 1 : 0);
    $initialInventoryBadge = null;
    if ($totalInventoryAlerts > 0) {
        if ($activeAlertKinds > 1) {
            $initialInventoryBadge = "{$totalInventoryAlerts} alerts";
        } elseif ($expiredCount > 0) {
            $initialInventoryBadge = "{$expiredCount} exp";
        } elseif ($expiringSoonCount > 0) {
            $initialInventoryBadge = "{$expiringSoonCount} soon";
        } else {
            $initialInventoryBadge = "{$lowStockCount} low";
        }
    }

    $counterHref = ($userRole === 'Admin') ? url('/') : route('counter');
    $isCounterActive = request()->is('/') || request()->routeIs('counter');
    $initialCollapsed = (bool) ($currentUser?->sidebar_collapsed ?? false);
@endphp

{{-- Reusable Sidebar Inner Markup Macro via Blade Capture --}}
@php
    $navLinks = [
        [
            'label' => 'Dashboard Overview',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'icon' => 'layout-dashboard',
            'module' => null,
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Medicine Counter',
            'href' => $counterHref,
            'active' => $isCounterActive,
            'icon' => 'store',
            'module' => 'sales',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Medicines Catalog',
            'href' => route('medicines.index'),
            'active' => request()->routeIs('medicines.*'),
            'icon' => 'pill',
            'module' => 'medicines',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Stock Inventory',
            'href' => route('inventory.index'),
            'active' => request()->routeIs('inventory.*'),
            'icon' => 'boxes',
            'module' => 'inventory',
            'adminOnly' => false,
            'badge' => $initialInventoryBadge,
            'badgeColor' => $expiredCount > 0 ? 'bg-red-500 text-white' : 'bg-amber-500 text-white',
            'reactiveInventoryBadge' => true,
        ],
        [
            'label' => 'Billing & POS',
            'href' => route('pos.index'),
            'active' => request()->routeIs('pos.*'),
            'icon' => 'shopping-cart',
            'module' => 'sales',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Sales & Invoices',
            'href' => route('sales.index'),
            'active' => request()->routeIs('sales.*'),
            'icon' => 'receipt',
            'module' => 'sales',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Staff & Roles',
            'href' => route('employees.index'),
            'active' => request()->routeIs('employees.*'),
            'icon' => 'users',
            'module' => 'employees',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'Financial Reports',
            'href' => route('reports.index'),
            'active' => request()->routeIs('reports.*'),
            'icon' => 'file-bar-chart-2',
            'module' => 'reports',
            'adminOnly' => false,
            'badge' => null,
        ],
        [
            'label' => 'System Settings',
            'href' => route('settings.index'),
            'active' => request()->routeIs('settings.*'),
            'icon' => 'settings',
            'module' => null,
            'adminOnly' => true,
            'badge' => null,
        ],
    ];
@endphp

{{-- Desktop Collapsible Sidebar --}}
<aside
    x-data="{ tooltipLabel: '', tooltipBadge: '', tooltipY: 0 }"
    :class="{ 'w-[76px]': sidebarCollapsed, 'w-[264px]': !sidebarCollapsed }"
    :style="sidebarCollapsed ? 'width: 76px;' : 'width: 264px;'"
    class="hidden lg:block shrink-0 h-screen sticky top-0 border-r border-[#18523E] transition-[width] duration-250 ease-in-out z-30 {{ $initialCollapsed ? 'w-[76px]' : 'w-[264px]' }}"
>
    <div class="flex flex-col h-full bg-[#0F3A2C] text-white select-none relative">
        {{-- Official Branding Header --}}
        <div
            :class="{
                'px-2 py-3.5 justify-center': sidebarCollapsed,
                'px-3.5 py-3.5 justify-between': !sidebarCollapsed
            }"
            class="border-b border-[#18523E] shrink-0 flex items-center transition-all duration-200 {{ $initialCollapsed ? 'px-2 py-3.5 justify-center' : 'px-3.5 py-3.5 justify-between' }}"
        >
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white p-1 shrink-0 flex items-center justify-center shadow-md shadow-emerald-950/50 ring-1 ring-emerald-300/40 overflow-hidden">
                    <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-full h-full object-contain">
                </div>
                <div @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                    <h1 data-store-name class="font-extrabold text-[12.5px] sm:text-[13px] tracking-tight text-white whitespace-nowrap leading-none truncate" title="{{ $storeSettings->store_name }}">
                        {{ $storeSettings->store_name }}
                    </h1>
                    <p data-store-tagline class="text-[9.5px] text-[#A3D9BE] font-bold tracking-wider uppercase truncate mt-1" title="{{ $storeSettings->tagline }}">
                        {{ $storeSettings->tagline }}
                    </p>
                </div>
            </a>
        </div>

        {{-- Scrollable Nav + Staff Session --}}
        <div class="flex-1 overflow-y-auto overflow-x-hidden p-2.5 space-y-4 no-scrollbar">
            <nav class="space-y-1.5">
                <div @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" class="px-2.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-[#79B79B]">
                    Pharmacy Navigation
                </div>

                @foreach ($navLinks as $item)
                    @if ($item['adminOnly'])
                        @admin
                            @include('partials.sidebar-item', ['item' => $item, 'isMobile' => false, 'initialCollapsed' => $initialCollapsed])
                        @endadmin
                    @elseif ($item['module'])
                        @permission($item['module'], 'view')
                            @include('partials.sidebar-item', ['item' => $item, 'isMobile' => false, 'initialCollapsed' => $initialCollapsed])
                        @endpermission
                    @else
                        @include('partials.sidebar-item', ['item' => $item, 'isMobile' => false, 'initialCollapsed' => $initialCollapsed])
                    @endif
                @endforeach
            </nav>

            {{-- Staff Session Box --}}
            <div class="pt-2 border-t border-[#18523E]">
                <div @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" class="p-2.5 rounded-xl bg-[#0A291F] border border-[#18523E] space-y-2">
                    <div class="flex items-center justify-between text-[10px] text-[#8EBFA9] font-bold uppercase tracking-wider">
                        <span>Staff Session</span>
                        <span class="flex items-center gap-1 text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Online
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-[#1C9A58] text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-sm border border-emerald-400/30">
                                {{ $userInitial }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-white truncate leading-tight">
                                    {{ $userName }}
                                </p>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                                    {{ $userRole }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="confirmSignOut()"
                        class="w-full mt-2 py-1.5 px-2.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-200 hover:text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer border border-rose-500/25 shadow-xs"
                    >
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        <span>Sign Out</span>
                    </button>
                </div>

                {{-- Collapsed Avatar & Sign Out --}}
                <div @if(! $initialCollapsed) x-cloak @endif x-show="sidebarCollapsed" class="flex flex-col items-center gap-2">
                    <div
                        title="{{ $userName }} ({{ $userRole }})"
                        class="w-9 h-9 rounded-full bg-[#1C9A58] text-white font-bold flex items-center justify-center text-xs cursor-pointer shadow-md"
                    >
                        {{ $userInitial }}
                    </div>
                    <button
                        type="button"
                        @click="confirmSignOut()"
                        title="Sign Out / Lock Station"
                        class="p-2 rounded-lg text-rose-300 hover:text-white hover:bg-rose-900/40 transition-colors cursor-pointer"
                    >
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Desktop Collapse Toggle --}}
        <div class="p-2 border-t border-[#18523E] shrink-0 bg-[#0A291F]">
            <button
                type="button"
                @click="toggleSidebar()"
                class="w-full py-1.5 flex items-center justify-center gap-2 text-xs text-[#8EBFA9] hover:text-white hover:bg-[#164E3C] rounded-lg transition-colors cursor-pointer"
                :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'"
            >
                <span @if(! $initialCollapsed) x-cloak @endif x-show="sidebarCollapsed">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </span>
                <span @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" class="flex items-center gap-2">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    <span class="text-[11px] font-semibold">Collapse Sidebar</span>
                </span>
            </button>
        </div>
    </div>

    {{-- Floating Unclipped Hover Tooltip for Collapsed Mode --}}
    <div
        x-cloak
        x-show="sidebarCollapsed && tooltipLabel"
        x-transition.opacity.duration.100ms
        :style="'top: ' + tooltipY + 'px; left: 84px;'"
        class="fixed -translate-y-1/2 px-3 py-1.5 bg-[#0A291F] border border-emerald-500/30 text-white text-xs font-bold rounded-lg shadow-xl pointer-events-none z-50 whitespace-nowrap flex items-center gap-2"
    >
        <span x-text="tooltipLabel"></span>
        <template x-if="tooltipBadge">
            <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-500 text-white" x-text="tooltipBadge"></span>
        </template>
    </div>
</aside>

{{-- Mobile Drawer Backdrop & Sidebar --}}
<div x-cloak x-show="mobileMenuOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
    <div
        x-show="mobileMenuOpen"
        x-transition.opacity
        class="fixed inset-0 bg-black/60 backdrop-blur-xs"
        @click="mobileMenuOpen = false"
        aria-hidden="true"
    ></div>

    <div
        x-show="mobileMenuOpen"
        x-transition:enter="transition ease-out duration-200 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 w-72 max-w-[85vw] z-50 shadow-2xl bg-[#0F3A2C] text-white flex flex-col"
    >
        <div class="px-3 py-3.5 border-b border-[#18523E] flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white p-1 shrink-0 flex items-center justify-center shadow-md shadow-emerald-950/50 ring-1 ring-emerald-300/40 overflow-hidden">
                    <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <h1 data-store-name class="font-extrabold text-[13px] tracking-tight text-white truncate">{{ $storeSettings->store_name }}</h1>
                    <p data-store-tagline class="text-[9.5px] text-[#A3D9BE] font-bold tracking-wider uppercase truncate mt-0.5">{{ $storeSettings->tagline }}</p>
                </div>
            </div>
            <button type="button" @click="mobileMenuOpen = false" class="p-1.5 rounded-lg text-[#8EBFA9] hover:text-white hover:bg-[#164E3C]">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-2.5 space-y-4 no-scrollbar">
            <nav class="space-y-1">
                <div class="px-2.5 pb-2 text-[10px] font-bold uppercase tracking-wider text-[#79B79B]">
                    Pharmacy Navigation
                </div>

                @foreach ($navLinks as $item)
                    @if ($item['adminOnly'])
                        @admin
                            @include('partials.sidebar-item', ['item' => $item, 'isMobile' => true])
                        @endadmin
                    @elseif ($item['module'])
                        @permission($item['module'], 'view')
                            @include('partials.sidebar-item', ['item' => $item, 'isMobile' => true])
                        @endpermission
                    @else
                        @include('partials.sidebar-item', ['item' => $item, 'isMobile' => true])
                    @endif
                @endforeach
            </nav>
        </div>
    </div>
</div>
