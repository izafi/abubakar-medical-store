<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}</title>

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <script>
        window.ABM_CONFIG = {
            storeName: @js($storeSettings->store_name ?? 'Abubakar Medical Store'),
            tagline: @js($storeSettings->tagline ?? 'PHARMACY INVENTORY SYSTEM'),
            address: @js($storeSettings->address ?? 'Main Bazar, Medical Market, Pakistan'),
            phone: @js($storeSettings->phone ?? '+92 300 1234567'),
            licenseNumber: @js($storeSettings->license_number ?? 'PB-LHR-2026-99042'),
            logoUrl: @js(asset('images/logo-mark.png') . '?v=3'),
            currency: @js($storeSettings->currency ?? 'Rs'),
            currencySymbol: @js($storeSettings->currency_symbol ?? 'Rs.'),
            lowStockThreshold: @js($storeSettings->low_stock_threshold ?? 15),
            nearExpiryDays: @js($storeSettings->near_expiry_days ?? 60),
            thermalPaperWidthMm: @js((int) ($storeSettings->thermal_paper_width_mm ?? 80)),
            thermalBottomFeedMm: @js((int) ($storeSettings->thermal_bottom_feed_mm ?? 8)),
            isAuthenticated: @js(auth()->check()),
            sidebarCollapsed: @js((bool) (auth()->user()?->sidebar_collapsed ?? false)),
            alerts: {
                lowStockCount: @js((int) ($inventoryAnalytics->lowStockCount ?? 0)),
                expiringSoonCount: @js((int) ($inventoryAnalytics->expiringSoonCount ?? 0)),
                expiredCount: @js((int) ($inventoryAnalytics->expiredCount ?? 0)),
                totalAlerts: @js((int) ($inventoryAnalytics->totalAlerts ?? 0)),
            },
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#F4F7F5] text-gray-900 antialiased selection:bg-[#1C9A58] selection:text-white overflow-x-clip">
    <div id="app-shell" x-data="appLayout" class="min-h-screen bg-[#F4F7F5] flex flex-row font-sans text-gray-900 overflow-x-clip">
        {{-- Collapsible Desktop & Mobile Drawer Sidebar --}}
        @include('partials.sidebar')

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300">
            @include('partials.header')

            <main class="flex-1 min-w-0 p-3 sm:p-5 lg:p-6 xl:p-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Global Station Lock Screen / Account Switcher & Password Modals --}}
    @include('partials.login-modal')

    {{-- Global Register / Edit Batch, Adjust Stock & Edit Medicine Popups --}}
    @include('partials.quick-batch-modal')
    @include('partials.quick-adjust-modal')
    @include('partials.quick-medicine-modal')

    {{-- Modals & Printable Portals (outside #app-shell for clean @media print isolation) --}}
    @stack('modals')

    @stack('scripts')
</body>
</html>
