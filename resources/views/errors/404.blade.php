@extends('layouts.app')

@section('title', '404 — Page Not Found')
@section('page_title', 'Page Not Found')

@section('content')
    <div class="min-h-[60vh] flex flex-col items-center justify-center text-center p-6">
        <div class="w-16 h-16 rounded-3xl bg-[#E8F6EF] text-[#1C9A58] flex items-center justify-center mb-4 border border-[#BDE8D2] shadow-sm">
            <span class="text-xl font-black">404</span>
        </div>

        <h2 class="text-2xl font-black text-gray-900 tracking-tight">
            Page Not Found
        </h2>

        <p class="text-xs text-gray-500 max-w-md mt-2 leading-relaxed">
            The pharmacy page or record you requested does not exist or may have been moved.
        </p>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <x-button :href="url('/')" variant="primary" icon-left="arrow-left">
                Return to Counter
            </x-button>
        </div>
    </div>
@endsection
