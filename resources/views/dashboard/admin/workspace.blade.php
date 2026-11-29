@extends('dashboard.layouts.admin-layout')

@section('title', 'Workspace')

@section('content')
    <section class="border rounded-2 bg-white p-3 p-md-4">
        <h1 class="h4 mb-1">Workspace</h1>
        <p class="text-muted mb-0">{{ auth()->user()->full_name ?: auth()->user()->name }}</p>
    </section>
@endsection
