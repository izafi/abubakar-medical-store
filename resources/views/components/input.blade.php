@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'placeholder' => '',
    'value' => null,
    'error' => null,
    'helperText' => null,
    'required' => false,
    'disabled' => false,
    'iconLeft' => null,
    'iconRight' => null,
    'options' => [],
    'rows' => 3,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $resolvedError = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $isSelect = $type === 'select';
    $isTextarea = $type === 'textarea';

    $baseInputClasses = implode(' ', array_filter([
        'w-full rounded-lg border text-sm transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-gray-50 disabled:text-gray-500 disabled:cursor-not-allowed',
        $resolvedError
            ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-200 text-rose-900 bg-rose-50/20'
            : 'border-gray-200 focus:border-[#1C9A58] focus:ring-[#1C9A58]/20 text-gray-800 bg-white',
        $iconLeft ? 'pl-9' : 'pl-3',
        $iconRight ? 'pr-9' : 'pr-3',
        $isTextarea ? 'py-2.5' : 'h-10 py-2',
    ]));
@endphp

<div class="w-full {{ $wrapperClass }}">
    @if ($label)
        <label
            @if ($inputId) for="{{ $inputId }}" @endif
            class="block text-xs font-semibold uppercase tracking-wider text-gray-700 mb-1.5"
        >
            {{ $label }}
            @if ($required)
                <span class="text-rose-500 ml-1">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if ($iconLeft)
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                <i data-lucide="{{ $iconLeft }}" class="w-4 h-4"></i>
            </div>
        @endif

        @if ($isSelect)
            <select
                @if ($inputId) id="{{ $inputId }}" @endif
                @if ($name) name="{{ $name }}" @endif
                @disabled($disabled)
                @required($required)
                {{ $attributes->merge(['class' => $baseInputClasses]) }}
            >
                @if (! empty($options))
                    @foreach ($options as $optKey => $optItem)
                        @php
                            $optValue = is_array($optItem) ? ($optItem['value'] ?? '') : (is_int($optKey) ? $optItem : $optKey);
                            $optLabel = is_array($optItem) ? ($optItem['label'] ?? $optValue) : $optItem;
                        @endphp
                        <option value="{{ $optValue }}" @selected((string) old($name, $value) === (string) $optValue)>
                            {{ $optLabel }}
                        </option>
                    @endforeach
                @else
                    {{ $slot }}
                @endif
            </select>
        @elseif ($isTextarea)
            <textarea
                @if ($inputId) id="{{ $inputId }}" @endif
                @if ($name) name="{{ $name }}" @endif
                rows="{{ $rows }}"
                placeholder="{{ $placeholder }}"
                @disabled($disabled)
                @required($required)
                {{ $attributes->merge(['class' => $baseInputClasses]) }}
            >{{ old($name, $value) }}</textarea>
        @else
            <input
                type="{{ $type }}"
                @if ($inputId) id="{{ $inputId }}" @endif
                @if ($name) name="{{ $name }}" @endif
                @if ($value !== null || $name) value="{{ old($name, $value) }}" @endif
                placeholder="{{ $placeholder }}"
                @disabled($disabled)
                @required($required)
                {{ $attributes->merge(['class' => $baseInputClasses]) }}
            />
        @endif

        @if ($iconRight)
            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-400">
                <i data-lucide="{{ $iconRight }}" class="w-4 h-4"></i>
            </div>
        @endif
    </div>

    @if ($resolvedError)
        <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
            <span>{{ $resolvedError }}</span>
        </p>
    @elseif ($helperText)
        <p class="mt-1 text-xs text-gray-500">{{ $helperText }}</p>
    @endif
</div>
