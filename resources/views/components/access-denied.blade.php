@props([
    'moduleName' => 'this section',
    'message' => null,
])

@php
    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'Employee';
    $userRole = $currentUser->role ?? 'Employee';
@endphp

<div class="min-h-[60vh] flex flex-col items-center justify-center text-center p-6">
    <div class="w-16 h-16 rounded-3xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4 border border-rose-100 shadow-sm">
        <i data-lucide="shield-alert" class="w-8 h-8"></i>
    </div>

    <h2 class="text-2xl font-black text-gray-900 tracking-tight">
        Access Restricted
    </h2>

    <p class="text-sm font-semibold text-gray-600 mt-1">
        Permission Denied for {{ $moduleName }}
    </p>

    <p class="text-xs text-gray-500 max-w-md mt-2 leading-relaxed">
        @if ($message)
            {{ $message }}
        @else
            Your current session as <strong>{{ $userName }}</strong> ({{ $userRole }}) does not have authorization to view or manage {{ $moduleName }}.
            Please contact an Administrator to update your role permissions.
        @endif
    </p>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        <x-button :href="url('/')" variant="primary" icon-left="arrow-left">
            Return to Counter
        </x-button>
    </div>
</div>
