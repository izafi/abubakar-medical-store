@extends('layouts.app')

@section('title', 'Access Restricted')
@section('page_title', 'Access Restricted')

@section('content')
    <x-access-denied
        :module-name="$moduleName ?? 'this section'"
        :message="$message ?? null"
    />
@endsection
