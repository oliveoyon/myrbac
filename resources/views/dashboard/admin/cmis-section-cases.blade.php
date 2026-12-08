@extends('dashboard.layouts.admin-layout')

@section('title', 'CMIS Section Cases')

@section('content')
    <section class="border rounded-2 bg-white">
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 border-bottom">
            <h1 class="h5 mb-0">Section {{ $section }}: Pending Cases Aged 5+ Years</h1>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('case-summaries.dashboard', ['district_id' => $districtId]) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> CMIS Dashboard</a>
        </header>
        <div class="p-3">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle">
                    <thead><tr><th scope="col">Central ID</th><th scope="col">Filed</th><th scope="col">Current stage</th><th scope="col" class="text-end">Time since filing</th></tr></thead>
                    <tbody>
                        @forelse ($cases as $case)
                            <tr>
                                <td class="text-nowrap">
                                    @can('View Case Summary Details')
                                        <a href="{{ route('case-summaries.show', $case) }}">{{ $case->central_id }}</a>
                                    @else
                                        {{ $case->central_id }}
                                    @endcan
                                </td>
                                <td class="text-nowrap">{{ $case->case_filing_date->format('j M Y') }}</td>
                                <td>{{ $case->current_case_status ?: 'Not recorded' }}</td>
                                <td class="text-end text-nowrap"><strong>{{ $case->case_filing_date->diff($today)->format('%yY-%mM-%dD') }}</strong><small class="d-block text-muted">{{ number_format((int) $case->case_filing_date->diffInDays($today)) }} days</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No matching cases in scope.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $cases->links('pagination::simple-bootstrap-5') }}
        </div>
    </section>
@endsection
