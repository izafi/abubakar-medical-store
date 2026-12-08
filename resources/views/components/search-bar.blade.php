@props([
    'name' => 'search',
    'value' => '',
    'placeholder' => 'Search medicines, formulas, batch numbers...',
    'autoFocus' => false,
    'shortcutHint' => null,
    'wrapperClass' => '',
])

<div
    x-data="{ query: @js((string) $value) }"
    class="relative flex items-center w-full {{ $wrapperClass }}"
>
    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-black">
        <i data-lucide="search" class="w-4 h-4 text-black"></i>
    </div>

    <input
        x-ref="searchInput"
        x-model="query"
        type="text"
        name="{{ $name }}"
        @if ($autoFocus) autofocus @endif
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge([
            'class' => 'w-full h-10 pl-10 pr-10 text-sm bg-white border border-slate-300 rounded-lg text-black font-medium placeholder-neutral-500 transition-colors focus:outline-none focus:border-black focus:ring-1 focus:ring-black shadow-2xs',
        ]) }}
    />

    <button
        x-cloak
        x-show="query.length > 0"
        type="button"
        @click="query = ''; $refs.searchInput.value = ''; $refs.searchInput.dispatchEvent(new Event('input', { bubbles: true })); $refs.searchInput.focus()"
        aria-label="Clear search"
        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors cursor-pointer"
    >
        <i data-lucide="x" class="w-4 h-4"></i>
    </button>

    @if ($shortcutHint)
        <div x-show="query.length === 0" class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
            <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] font-semibold text-gray-400 bg-gray-100 border border-gray-200 rounded">
                {{ $shortcutHint }}
            </kbd>
        </div>
    @endif
</div>
