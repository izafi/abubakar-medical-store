@props([
    'headers' => [],
    'emptyMessage' => 'No records found',
    'isEmpty' => false,
    'isLoading' => false,
])

@php
    $colSpan = max(1, count($headers));
@endphp

<div {{ $attributes->merge(['class' => 'w-full bg-white rounded-xl border border-gray-100 overflow-hidden shadow-2xs']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            @if (! empty($headers))
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        @foreach ($headers as $col)
                            @php
                                $headerLabel = is_array($col) ? ($col['label'] ?? $col['header'] ?? '') : $col;
                                $align = is_array($col) ? ($col['align'] ?? 'left') : 'left';
                                $alignClass = match ($align) {
                                    'right' => 'text-right',
                                    'center' => 'text-center',
                                    default => 'text-left',
                                };
                            @endphp
                            <th class="py-3.5 px-4 {{ $alignClass }}">
                                {{ $headerLabel }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @elseif (isset($head))
                <thead>
                    {{ $head }}
                </thead>
            @endif

            <tbody class="divide-y divide-gray-100 text-sm">
                @if ($isLoading)
                    <tr>
                        <td colspan="{{ $colSpan }}" class="py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <div class="w-6 h-6 border-2 border-[#1C9A58] border-t-transparent rounded-full animate-spin"></div>
                                <span class="text-xs text-gray-400">Loading data...</span>
                            </div>
                        </td>
                    </tr>
                @elseif ($isEmpty)
                    <tr>
                        <td colspan="{{ $colSpan }}" class="py-12 text-center text-gray-400">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <i data-lucide="inbox" class="w-8 h-8 text-gray-300"></i>
                                <span class="text-sm font-medium text-gray-500">{{ $emptyMessage }}</span>
                            </div>
                        </td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>

    @isset($pagination)
        <div class="px-4 py-3 bg-gray-50/50 border-t border-gray-100 text-xs text-gray-600">
            {{ $pagination }}
        </div>
    @endisset
</div>
