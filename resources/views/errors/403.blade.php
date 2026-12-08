@extends('layouts.app')

@section('title', '403 — Access Restricted')
@section('page_title', 'Access Restricted')

@section('content')
    <x-access-denied
        module-name="this module"
        :message="$exception?->getMessage() ?: null"
    />
@endsection
