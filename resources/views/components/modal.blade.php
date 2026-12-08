@props([
    'id' => 'modal',
    'title' => '',
    'subtitle' => null,
    'size' => 'md',
    'open' => false,
    'closeOnEsc' => true,
    'closeOnBackdrop' => true,
])

@php
    $sizeClasses = [
        'sm' => 'max-w-md',
        'md' => 'max-w-lg',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        'full' => 'max-w-5xl',
    ];
    $widthClass = $sizeClasses[$size] ?? $sizeClasses['md'];
@endphp

<div
    x-data="{
        open: @js((bool) $open),
        close() {
            this.open = false;
            document.body.style.overflow = '';
        },
        show() {
            this.open = true;
            document.body.style.overflow = 'hidden';
        }
    }"
    x-on:open-modal.window="if ($event.detail === @js($id) || $event.detail?.id === @js($id)) show()"
    x-on:close-modal.window="if (!$event.detail || $event.detail === @js($id) || $event.detail?.id === @js($id)) close()"
    @if ($closeOnEsc)
        x-on:keydown.escape.window="if (open) close()"
    @endif
    x-cloak
    x-show="open"
    class="fixed inset-0 z-50 flex items-start justify-center p-2.5 sm:py-6 sm:px-4 overflow-y-auto"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs cursor-pointer"
        @if ($closeOnBackdrop)
            @click="close()"
        @endif
        aria-hidden="true"
    ></div>

    {{-- Modal Dialog Card --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        role="dialog"
        aria-modal="true"
        {{ $attributes->merge([
            'class' => "relative w-full {$widthClass} bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-10 flex flex-col max-h-[calc(100dvh-1.25rem)] sm:max-h-[calc(100vh-3.5rem)] overflow-hidden",
        ]) }}
    >
        @if ($title || isset($header))
            <div class="flex items-start justify-between p-3.5 sm:p-5 border-b border-slate-200/80 shrink-0 bg-white">
                <div class="flex-1 pr-3">
                    @isset($header)
                        {{ $header }}
                    @else
                        <h2 class="text-lg font-bold text-slate-900 leading-tight">{{ $title }}</h2>
                        @if ($subtitle)
                            <div class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</div>
                        @endif
                    @endisset
                </div>
                <button
                    type="button"
                    @click="close()"
                    aria-label="Close dialog"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        @endif

        <div class="p-3.5 sm:p-4 overflow-y-auto overscroll-contain touch-pan-y min-h-0 space-y-3">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="p-2.5 sm:px-5 sm:py-3.5 bg-slate-50 border-t border-slate-200/80 rounded-b-2xl flex items-center justify-end gap-3 mt-auto shrink-0">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
