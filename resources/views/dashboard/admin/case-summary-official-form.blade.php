@extends('dashboard.layouts.admin-layout')

@section('title', 'Case Summary Form View')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h5 mb-1">Case Summary Form</h1>
        <div class="text-muted small">{{ $caseSummary->central_id }} | {{ $caseSummary->case_number }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('case-summaries.show', $caseSummary) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Review</a>
        <a href="{{ route('case-summaries.pdf', $caseSummary) }}" target="_blank" class="btn btn-success btn-sm"><i class="fas fa-file-pdf"></i> Open PDF</a>
    </div>
</div>

@php($pdfMode = false)
@include('dashboard.admin.case-summary-official-document')
@endsection
