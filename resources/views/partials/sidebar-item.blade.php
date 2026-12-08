@php
    $isActive = (bool) ($item['active'] ?? false);
    $initialCollapsed = (bool) ($initialCollapsed ?? false);
    $isReactiveInventoryBadge = (bool) ($item['reactiveInventoryBadge'] ?? false);
@endphp

<a
    href="{{ $item['href'] }}"
    @if ($isMobile)
        @click="mobileMenuOpen = false"
    @else
        :class="{
            'w-11 h-11 mx-auto justify-center p-0': sidebarCollapsed,
            'w-full justify-between px-3 py-2.5 text-xs sm:text-sm': !sidebarCollapsed
        }"
        @mouseenter="if (sidebarCollapsed) { const r = $el.getBoundingClientRect(); tooltipLabel = @js($item['label']); tooltipBadge = {{ $isReactiveInventoryBadge ? '$store.inventoryAlerts.sidebarBadgeText' : \Illuminate\Support\Js::from($item['badge'] ?? '') }}; tooltipY = Math.round(r.top + r.height / 2); }"
        @mouseleave="tooltipLabel = ''; tooltipBadge = ''"
    @endif
    class="group relative flex items-center rounded-xl font-medium transition-all duration-150 cursor-pointer {{ $isMobile ? 'w-full justify-between px-3 py-2.5 text-sm' : ($initialCollapsed ? 'w-11 h-11 mx-auto justify-center p-0' : 'w-full justify-between px-3 py-2.5 text-xs sm:text-sm') }} {{ $isActive ? 'bg-[#1C9A58] text-white font-bold shadow-md shadow-emerald-950/30' : 'text-[#D1E7DD] hover:bg-[#164E3C] hover:text-white' }}"
>
    <div
        @if (! $isMobile)
            :class="sidebarCollapsed ? 'justify-center' : 'gap-3 min-w-0'"
        @endif
        class="flex items-center {{ $isMobile || ! $initialCollapsed ? 'gap-3 min-w-0' : 'justify-center' }}"
    >
        <i
            data-lucide="{{ $item['icon'] }}"
            class="w-4 h-4 shrink-0 transition-transform duration-150 {{ $isActive ? 'text-white' : 'text-[#8EBFA9] group-hover:text-white' }}"
        ></i>
        <span @if (! $isMobile) @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" @endif class="truncate">
            {{ $item['label'] }}
        </span>
    </div>

    @if ($isReactiveInventoryBadge)
        <span
            @if (empty($item['badge']) || (! $isMobile && $initialCollapsed)) x-cloak @endif
            x-show="{{ $isMobile ? '$store.inventoryAlerts.hasAlerts' : '!sidebarCollapsed && $store.inventoryAlerts.hasAlerts' }}"
            :class="$store.inventoryAlerts.sidebarBadgeClass"
            x-text="$store.inventoryAlerts.sidebarBadgeText"
            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $item['badgeColor'] ?? 'bg-amber-500 text-white' }}"
        >
            {{ $item['badge'] ?? '' }}
        </span>

        @if (! $isMobile)
            <span
                @if (empty($item['badge']) || ! $initialCollapsed) x-cloak @endif
                x-show="sidebarCollapsed && $store.inventoryAlerts.hasAlerts"
                :class="$store.inventoryAlerts.sidebarDotClass"
                class="w-2 h-2 rounded-full bg-amber-400 ring-2 ring-[#0F3A2C] absolute top-1.5 right-1.5"
            ></span>
        @endif
    @elseif (! empty($item['badge']))
        <span
            @if (! $isMobile) @if($initialCollapsed) x-cloak @endif x-show="!sidebarCollapsed" @endif
            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $item['badgeColor'] ?? 'bg-emerald-500 text-white' }}"
        >
            {{ $item['badge'] }}
        </span>

        @if (! $isMobile)
            <span
                @if(! $initialCollapsed) x-cloak @endif
                x-show="sidebarCollapsed"
                class="w-2 h-2 rounded-full bg-amber-400 ring-2 ring-[#0F3A2C] absolute top-1.5 right-1.5"
            ></span>
        @endif
    @endif
</a>
