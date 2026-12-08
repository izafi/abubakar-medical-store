@props([
    'id' => 'confirm-dialog',
    'title' => 'Confirm Action',
    'message' => 'Are you sure you want to proceed? This action cannot be undone.',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'variant' => 'danger',
])

@php
    $isDanger = $variant === 'danger';
    $iconStyle = match ($variant) {
        'warning' => 'bg-amber-100 text-amber-600',
        'primary' => 'bg-emerald-100 text-[#1C9A58]',
        default => 'bg-rose-100 text-rose-600',
    };
    $buttonVariant = $isDanger ? 'danger' : 'primary';
@endphp

<x-modal :id="$id" size="sm">
    <div class="flex items-start gap-4 pt-1">
        <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ $iconStyle }}">
            <i data-lucide="{{ $isDanger ? 'alert-triangle' : 'info' }}" class="w-5 h-5"></i>
        </div>
        <div>
            <h3 class="text-base font-semibold text-gray-900">{{ $title }}</h3>
            <p class="text-sm text-gray-500 mt-1 leading-relaxed">{{ $message }}</p>
        </div>
    </div>

    <x-slot:footer>
        <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2 w-full">
            <x-button variant="outline" size="md" @click="close()" class="w-full sm:w-auto">
                {{ $cancelText }}
            </x-button>
            <x-button :variant="$buttonVariant" size="md" {{ $attributes }} class="w-full sm:w-auto">
                {{ $confirmText }}
            </x-button>
        </div>
    </x-slot:footer>
</x-modal>
