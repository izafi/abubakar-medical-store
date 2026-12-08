@props([
    'variant' => null,
    'status' => null,
    'size' => 'md',
    'dot' => false,
])

@php
    // Map the 5 official Pharmacy Batch Stock Statuses automatically when `status` is passed (or via `variant`)
    $statusMap = [
        'in stock' => 'in_stock',
        'low stock' => 'low_stock',
        'near expiry' => 'near_expiry',
        'out of stock' => 'out_of_stock',
        'expired' => 'expired',
    ];

    $lookup = strtolower(trim((string) ($status ?? $variant ?? 'default')));
    $resolvedKey = $statusMap[$lookup] ?? ($variant ?? 'default');

    $variantStyles = [
        'default' => 'bg-gray-100 text-gray-700 border-gray-200',
        'primary' => 'bg-[#E8F6EF] text-[#1C9A58] border-[#BDE8D2]',
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
        'info' => 'bg-blue-50 text-blue-700 border-blue-200',
        'dark' => 'bg-[#0F3A2C]/10 text-[#0F3A2C] border-[#0F3A2C]/20',
        // Official 5 Batch Stock Status palettes
        'in_stock' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'low_stock' => 'bg-amber-50 text-amber-700 border-amber-200',
        'near_expiry' => 'bg-orange-50 text-orange-700 border-orange-200',
        'out_of_stock' => 'bg-slate-100 text-slate-600 border-slate-200',
        'expired' => 'bg-rose-50 text-rose-700 border-rose-200',
    ];

    $dotColors = [
        'default' => 'bg-gray-400',
        'primary' => 'bg-[#1C9A58]',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-blue-500',
        'dark' => 'bg-[#0F3A2C]',
        'in_stock' => 'bg-emerald-500',
        'low_stock' => 'bg-amber-500',
        'near_expiry' => 'bg-orange-500',
        'out_of_stock' => 'bg-slate-400',
        'expired' => 'bg-rose-500',
    ];

    $sizeStyles = [
        'sm' => 'text-xs px-2 py-0.5',
        'md' => 'text-xs px-2.5 py-1',
        'lg' => 'text-sm px-3 py-1.5',
    ];

    $classes = implode(' ', [
        'inline-flex items-center font-medium rounded-full border transition-colors',
        $variantStyles[$resolvedKey] ?? $variantStyles['default'],
        $sizeStyles[$size] ?? $sizeStyles['md'],
    ]);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $dotColors[$resolvedKey] ?? $dotColors['default'] }}"></span>
    @endif
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
