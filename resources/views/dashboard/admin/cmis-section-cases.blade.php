@extends('dashboard.layouts.admin-layout')

@section('title', 'CMIS Case List')

@push('styles')
<style>
    .cmis-case-id { color: #28634d; text-decoration: underline; text-underline-offset: 3px; }
    .cmis-case-id:hover { color: #173f31; }
</style>
@endpush

@section('content')
    <section class="border rounded-2 bg-white">
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 border-bottom">
            <h1 class="h5 mb-0">{{ $heading ?? "Section {$section}: Pending Cases Aged 5+ Years" }}</h1>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('case-summaries.dashboard', ['district_id' => $districtId]) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> CMIS Dashboard</a>
        </header>
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle">
                    <thead><tr><th scope="col">Central ID</th><th scope="col">Case Number</th><th scope="col">District / Court</th><th scope="col">Filed</th><th scope="col">Current stage</th><th scope="col">Section Classification</th><th scope="col" class="text-end">Time since filing</th>@can('View Case Summary Details')<th scope="col">Actions</th>@endcan</tr></thead>
                    <tbody>
                        @forelse ($cases as $case)
                            <tr>
                                <td class="text-nowrap">
                                    @can('View Case Summary Details')
                                        <a class="cmis-case-id" href="{{ route('case-summaries.show', $case) }}">{{ $case->central_id }}</a>
                                    @else
                                        {{ $case->central_id }}
                                    @endcan
                                </td>
                                <td>{{ $case->case_number ?: 'Not recorded' }}</td>
                                <td><strong>{{ $case->district?->name ?? 'Not recorded' }}</strong><small class="d-block text-muted">{{ $case->court?->name ?? 'Not recorded' }}</small></td>
                                <td class="text-nowrap">{{ $case->case_filing_date?->format('j M Y') ?? 'Not recorded' }}</td>
                                <td>{{ $case->current_case_status ?: 'Not recorded' }}</td>
                                <td>@include('dashboard.admin.cmis-section-classification')</td>
                                <td class="text-end text-nowrap">
                                    @if ($case->case_filing_date && $case->case_filing_date <= $today)
                                        @include('dashboard.admin.cmis-filing-age', ['filed' => $case->case_filing_date])
                                    @else
                                        <span class="text-muted">{{ $case->case_filing_date ? 'Future filing date' : 'Not recorded' }}</span>
                                    @endif
                                </td>
                                @can('View Case Summary Details')
                                    <td><a class="btn btn-outline-success btn-sm text-nowrap" href="{{ route('case-summaries.show', $case) }}"><i class="fas fa-eye" aria-hidden="true"></i> Review</a></td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('View Case Summary Details') ? 8 : 7 }}" class="text-muted">No matching cases in scope.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $cases->links('pagination::simple-bootstrap-5') }}
        </div>
    </section>
@endsection
