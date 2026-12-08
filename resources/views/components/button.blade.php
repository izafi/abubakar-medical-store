@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'fullWidth' => false,
    'iconLeft' => null,
    'iconRight' => null,
])

@php
    $baseStyles = 'inline-flex items-center justify-center font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-1 select-none disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer rounded-lg';

    $variants = [
        'primary' => 'bg-[#1C9A58] hover:bg-[#158046] active:bg-[#0E6033] text-white shadow-sm focus:ring-[#1C9A58]/50',
        'secondary' => 'bg-gray-100 hover:bg-gray-200 active:bg-gray-300 text-gray-800 focus:ring-gray-300',
        'outline' => 'border border-gray-300 bg-white hover:bg-gray-50 active:bg-gray-100 text-gray-700 shadow-xs focus:ring-[#1C9A58]/30',
        'danger' => 'bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white shadow-sm focus:ring-rose-500/50',
        'ghost' => 'bg-transparent hover:bg-gray-100 text-gray-600 hover:text-gray-900 focus:ring-gray-200',
        'dark' => 'bg-[#0F3A2C] hover:bg-[#164E3C] text-white shadow-sm focus:ring-[#0F3A2C]/50',
    ];

    $sizes = [
        'sm' => 'text-xs px-3 py-1.5 gap-1.5',
        'md' => 'text-[13px] px-3.5 py-2 gap-1.5',
        'lg' => 'text-sm px-4 py-2.5 gap-2',
    ];

    $classes = implode(' ', array_filter([
        $baseStyles,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $fullWidth ? 'w-full' : '',
    ]));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($iconLeft)
            <i data-lucide="{{ $iconLeft }}" class="w-4 h-4 shrink-0"></i>
        @endif
        {{ $slot }}
        @if ($iconRight)
            <i data-lucide="{{ $iconRight }}" class="w-4 h-4 shrink-0"></i>
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($disabled || $loading)
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
            <span>Processing...</span>
        @else
            @if ($iconLeft)
                <i data-lucide="{{ $iconLeft }}" class="w-4 h-4 shrink-0"></i>
            @endif
            {{ $slot }}
            @if ($iconRight)
                <i data-lucide="{{ $iconRight }}" class="w-4 h-4 shrink-0"></i>
            @endif
        @endif
    </button>
@endif
