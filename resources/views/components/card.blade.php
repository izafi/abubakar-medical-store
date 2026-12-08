@props([
    'title' => null,
    'subtitle' => null,
    'hoverEffect' => false,
    'padding' => true,
])

<div {{ $attributes->merge([
    'class' => implode(' ', array_filter([
        'bg-white rounded-xl border border-gray-100 shadow-xs',
        $hoverEffect ? 'hover:shadow-md hover:border-gray-200 transition-all duration-200' : '',
        $padding ? 'p-5' : '',
    ])),
]) }}>
    @if ($title || isset($headerAction))
        <div class="flex items-start justify-between pb-4 mb-4 border-b border-gray-100">
            <div>
                @if ($title)
                    <h3 class="text-base font-semibold text-gray-900">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-gray-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($headerAction)
                <div class="shrink-0 ml-4">
                    {{ $headerAction }}
                </div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</div>
