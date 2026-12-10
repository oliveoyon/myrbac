@extends('dashboard.layouts.admin-layout')

@section('title', 'CMIS Dashboard')

@push('styles')
<style>
    .cmis-hero { padding: 18px 20px; border: 1px solid #d8e5df; border-inline-start: 5px solid #2f7d62; border-radius: 8px; background: #f7fbf8; }
    .cmis-stat { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; min-height: 96px; padding: 14px; border: 1px solid #e2e8f0; border-bottom: 4px solid var(--accent); border-radius: 8px; background: #fff; box-shadow: 0 8px 18px rgba(16, 24, 40, .05); overflow-wrap: anywhere; }
    .cmis-stat-icon { display: grid; place-items: center; flex: 0 0 34px; height: 34px; border-radius: 8px; color: var(--accent); background: var(--tint); }
    .cmis-panel { min-width: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 8px 18px rgba(16, 24, 40, .05); overflow: hidden; }
    .cmis-panel-title { padding: 14px 16px; margin: 0; border-bottom: 1px solid #e2e8f0; background: #f8faf9; font-weight: 700; }
    .cmis-panel .table-responsive { padding: 12px; }
    .cmis-panel .table { margin: 0; font-size: 13px; }
    .cmis-panel a:not(.btn):not(.page-link) { color: #28634d; text-decoration: underline; text-underline-offset: 3px; }
    .cmis-panel a:not(.btn):not(.page-link):hover { color: #173f31; }
    .cmis-panel .table thead th { background: #f8fafc; color: #374151; }
    @media (max-width: 380px) { .cmis-stat { padding: 10px; } .cmis-stat-icon { flex-basis: 26px; height: 26px; } }
    .cmis-section-number { display: inline-block; padding: 3px 8px; border-radius: 4px; background: #e7f3ed; color: #245744; font-weight: 700; white-space: nowrap; }
    .cmis-chart { display: grid; gap: 12px; padding: 14px; }
    .cmis-chart-row { display: grid; gap: 4px; min-width: 0; }
    .cmis-chart-label { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; font-size: .875rem; overflow-wrap: anywhere; }
    .cmis-track { height: 8px; overflow: hidden; border-radius: 4px; background: #edf1f0; }
    .cmis-fill { height: 100%; border-radius: inherit; background: #43836d; }
    .cmis-fill.section { background: #617fa5; }
    .cmis-canvas { position: relative; height: 220px; min-width: 0; }
    .cmis-chart-card .cmis-panel-title { background: #eaf4ef; border-bottom-color: #d7e7de; color: #234b3b; }
    .cmis-chart-column:nth-child(3n + 2) .cmis-panel-title { background: #edf2fa; border-bottom-color: #dce5f2; color: #304969; }
    .cmis-chart-column:nth-child(3n + 3) .cmis-panel-title { background: #faf2e3; border-bottom-color: #ede1c7; color: #624b26; }
    .cmis-table-tabs { gap: 6px; padding: 6px; background: #f1f5f3; border: 1px solid #dce7e1; border-radius: 8px; }
    .cmis-table-tabs .nav-link { margin: 0; border: 1px solid #dce7e1; border-radius: 5px; background: #fff; color: #34463e; }
    .cmis-table-tabs .nav-link:hover { background: #eaf4ef; color: #234b3b; }
    .cmis-table-tabs .nav-link.active { background: #d9eee3; border-color: #88b19d; color: #214b38; box-shadow: inset 0 -2px #43836d; font-weight: 700; }
</style>
@endpush

@section('content')
<section class="container-fluid px-0">
    <header class="cmis-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h4 mb-1">CMIS Dashboard</h1>
            <p class="text-muted mb-0">Case Summary records as of {{ $today->format('j M Y') }} · All verification statuses</p>
        </div>
        @can('View Case Summary Management')
            <a class="btn btn-sm btn-outline-success" href="{{ route('case-summaries.index') }}">Case Summary Management</a>
        @endcan
    </header>
    @if ($districts->count() > 1)
        <form class="d-flex flex-wrap align-items-end gap-2 mb-3" method="get" action="{{ route('case-summaries.dashboard') }}">
            <div>
                <label class="form-label small mb-1" for="cmis-district">District</label>
                <select class="form-select form-select-sm" id="cmis-district" name="district_id">
                    <option value="">All districts in scope</option>
                    @foreach ($districts as $id => $name)
                        <option value="{{ $id }}" @selected((string) $districtId === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-sm btn-success" type="submit">Apply</button>
        </form>
    @elseif ($districts->count() === 1)
        <p class="small text-muted">District: <strong>{{ $districts->first() }}</strong></p>
    @endif
    <div class="row g-2 mb-4">
        @foreach (array_keys($counts) as $index => $label)
            <div class="col-6 col-lg-3">
                <div class="cmis-stat h-100" style="{{ ['--accent:#2f7d62;--tint:#e8f5ee', '--accent:#94681d;--tint:#fff7e5', '--accent:#315cae;--tint:#edf3ff', '--accent:#8b4c77;--tint:#fbf0f7'][$index] }}">
                    <div>
                        <div class="small fw-semibold text-muted">{{ $label }}</div>
                        <strong class="fs-4">{{ number_format($counts[$label]) }}</strong>
                    </div>
                    <span class="cmis-stat-icon" aria-hidden="true"><i class="fas {{ ['fa-briefcase', 'fa-clock', 'fa-check', 'fa-clipboard-check'][$index] }}"></i></span>
                </div>
            </div>
        @endforeach
    </div>
    @php
        $stageChart = array_slice($stages, 0, 6, true);
        $sectionChart = $sections;
        uasort($sectionChart, fn ($a, $b) => $b['count'] <=> $a['count']);
        $sectionChart = array_slice($sectionChart, 0, 6, true);
        $charts = [
            ['Top Court Stages by Pending Cases', array_column($stageChart, 'cases', null), array_keys($stageChart), ''],
            ['Top Sections by Pending Cases Aged 5+ Years', array_column($sectionChart, 'count', null), array_map(fn ($number) => 'Section '.$number, array_keys($sectionChart)), 'section'],
        ];
    @endphp
    @php
        $courtLabel = fn ($row) => ($districts[$row->district_id] ?? 'District '.$row->district_id).' / '.($row->court_name ?? 'Court not recorded').' #'.$row->court_id;
        $courtUrl = fn ($row, $aged = false) => route('case-summaries.dashboard-court', [
            'court_id' => $row->court_id, 'court_district_id' => $row->district_id,
            'district_id' => $districtId, 'aged' => $aged ? 1 : null,
        ]);
        $courtChartLinks = $courtBacklog->getCollection()->take(6)->filter(fn ($row) => $row->court_id && $row->long_pending)
            ->mapWithKeys(fn ($row) => [$courtLabel($row) => $courtUrl($row, true)])->all();
        $courtChart = $courtBacklog->onFirstPage()
            ? $courtBacklog->getCollection()->take(6)->mapWithKeys(fn ($row) => [
                $courtLabel($row) => (int) $row->long_pending,
            ])->all() : [];
        $visuals = [
            ['cmis-section-mix', 'Recorded Section Mix · All Cases', 'doughnut', $sectionMix],
            ['cmis-pending-age', 'Pending Cases by Age', 'bar', $ageBands],
            ['cmis-barriers', 'Top Recorded Barriers · Pending Cases', 'bar', array_slice(array_filter($barrierCounts), 0, 6, true)],
        ];
        if (array_sum($courtChart)) {
            $visuals[] = ['cmis-court-backlog', 'Courts with the Most Pending Cases Aged 5+ Years', 'bar', $courtChart];
        }
        if ($historyVisuals['medians']) {
            $visuals[] = ['cmis-stage-days', 'Median Days in Current Stage', 'bar', $historyVisuals['medians']];
        }
        if (array_sum($historyVisuals['hearings'])) {
            $visuals[] = ['cmis-hearings', 'Recorded Hearings by Month', 'bar', $historyVisuals['hearings']];
        }
        if (array_sum($historyVisuals['adjournments'])) {
            $visuals[] = ['cmis-adjournments', 'Recorded Adjournments by Month', 'bar', $historyVisuals['adjournments']];
        }
        if ($historyVisuals['reasons'] && auth()->user()->can('View Case Summary Details')) {
            $visuals[] = ['cmis-reasons', 'Top Recorded Adjournment Reasons (Last 6 Calendar Months)', 'bar', $historyVisuals['reasons']];
        }
    @endphp
    @php
        $chartLinks = ['cmis-court-backlog' => $courtChartLinks];
        $chartFilters = ['cmis-section-mix' => 'mix', 'cmis-pending-age' => 'age', 'cmis-barriers' => 'barriers'];
        foreach ($visuals as [$chartId, , , $series]) {
            if (!isset($chartFilters[$chartId])) {
                continue;
            }
            foreach ($series as $category => $count) {
                if ($count > 0) {
                    $chartLinks[$chartId][$category] = route('case-summaries.dashboard-chart', [
                        'chart' => $chartFilters[$chartId], 'category' => $category, 'district_id' => $districtId,
                    ]);
                }
            }
        }
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($visuals as [$id, $title, $type, $series])
            <div class="col-md-6 col-xl-4 cmis-chart-column">
                <section class="cmis-panel cmis-chart-card h-100">
                    <h2 class="h6 cmis-panel-title">{{ $title }}</h2>
                    <div class="cmis-chart">
                        @if ($id === 'cmis-stage-days')
                            <p class="small text-muted mb-0">{{ number_format($historyVisuals['covered']) }} pending cases with a matching stage start; {{ number_format($historyVisuals['missing']) }} without one.</p>
                        @endif
                        @if (array_sum($series) || ($id === 'cmis-stage-days' && count($series)))
                            <div class="cmis-canvas" hidden><canvas id="{{ $id }}" aria-hidden="true"></canvas></div>
                            @foreach ($series as $label => $count)
                                <div class="cmis-chart-label">
                                    @if (isset($chartLinks[$id][$label]))
                                        <a href="{{ $chartLinks[$id][$label] }}">{{ $label }}</a>
                                    @else
                                        <span>{{ $label }}</span>
                                    @endif
                                    <strong>{{ number_format($count, $id === 'cmis-stage-days' ? 1 : 0) }}@if ($id === 'cmis-stage-days') days @endif @if ($type === 'doughnut') ({{ number_format(100 * $count / array_sum($series), 1) }}%)@endif</strong>
                                </div>
                            @endforeach
                        @else
                            <p class="text-muted small mb-0">No matching cases in scope.</p>
                        @endif
                    </div>
                </section>
            </div>
        @endforeach
    </div>
    <div class="row g-3 mb-4">
        @foreach ($charts as [$title, $values, $labels, $tone])
            <div class="col-lg-6 cmis-chart-column">
                <section class="cmis-panel cmis-chart-card h-100">
                    <h2 class="h6 cmis-panel-title">{{ $title }}</h2>
                    <div class="cmis-chart">
                        @php
                            $scale = max([1, ...$values]);
                        @endphp
                        @forelse ($values as $index => $value)
                            <div class="cmis-chart-row">
                                <div class="cmis-chart-label"><span>{{ $labels[$index] }}</span><strong>{{ number_format($value) }}</strong></div>
                                <div class="cmis-track" aria-hidden="true"><div class="cmis-fill {{ $tone }}" style="width: {{ 100 * $value / $scale }}%"></div></div>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No matching cases in scope.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endforeach
    </div>
    @php
        $activeTab = request()->has('court_page') ? 'courts' : 'stages';
        $tableTabs = ['stages' => 'Stages and Barriers', 'actions' => 'Possible Actions', 'courts' => 'Court Backlog', 'oldest' => 'Oldest Cases', 'sections' => 'Compoundable Sections'];
    @endphp
    <div class="nav nav-tabs cmis-table-tabs mb-3" role="tablist" aria-label="CMIS dashboard tables">
        @foreach ($tableTabs as $tab => $label)
            <button @class(['nav-link', 'active' => $activeTab === $tab]) id="cmis-tab-{{ $tab }}"
                type="button" role="tab" data-bs-toggle="tab" data-bs-target="#cmis-pane-{{ $tab }}"
                aria-controls="cmis-pane-{{ $tab }}" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="tab-content">
    <div @class(['tab-pane', 'show active' => $activeTab === 'stages']) id="cmis-pane-stages" role="tabpanel" aria-labelledby="cmis-tab-stages" tabindex="0">
    <div class="row g-4 mb-4">
        <div class="col-lg-7"><section class="cmis-panel h-100">
            <h2 class="h6 cmis-panel-title">Pending Cases by Court Stage</h2>
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle">
                    <thead><tr><th scope="col">Current stage</th><th scope="col" class="text-end">Cases</th><th scope="col" class="text-end">Average days since last hearing</th></tr></thead>
                    <tbody>
                        @forelse ($stages as $stage => $stats)
                            <tr><th scope="row" class="fw-normal">{{ $stage }}</th><td class="text-end">{{ number_format($stats['cases']) }}</td><td class="text-end">{{ $stats['dated'] ? number_format($stats['days'] / $stats['dated']) : 'Not recorded' }} <small class="text-muted">({{ $stats['dated'] }} dated)</small></td></tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">No pending cases in scope.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section></div>
        <div class="col-lg-5"><section class="cmis-panel h-100">
            <h2 class="h6 cmis-panel-title">Recorded Barriers in Pending Cases</h2>
            <div class="px-3 py-3">
            @forelse (array_filter($barrierCounts) as $label => $count)
                <div class="mb-2">
                    <div class="d-flex justify-content-between gap-2 small"><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></div>
                    <progress class="w-100" style="accent-color:#39735d" max="{{ $counts['Pending'] }}" value="{{ $count }}" aria-label="{{ $label }}"></progress>
                </div>
            @empty
                <p class="small text-muted">No barriers recorded in scope.</p>
            @endforelse
            </div>
        </section></div>
    </div>
    </div>
    <div class="tab-pane" id="cmis-pane-actions" role="tabpanel" aria-labelledby="cmis-tab-actions" tabindex="0">
    @php
        $reviewActions = [
            'Missing documents' => 'Confirm which documents are still needed for the next hearing and who can help locate them.',
            'Absent witnesses' => 'Check whether witness contact details and attendance arrangements are up to date.',
            'Procedural delays' => 'Confirm the recorded reason and identify who can follow up.',
            'Adjournment by parties' => 'Review recorded adjournment reasons and check whether any recurring issue can be addressed before the next hearing.',
            'Adjournment by court' => 'Check whether the recorded scheduling or administrative issue is still outstanding.',
        ];
    @endphp
    <section class="cmis-panel mb-4">
        <h2 class="h6 cmis-panel-title">Barriers and Possible Actions <small class="text-muted ms-2">For review</small></h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm align-middle">
                <thead><tr><th scope="col">Recorded barrier</th><th scope="col" class="text-end">Pending cases</th><th scope="col">Possible next check</th></tr></thead>
                <tbody>
                    @forelse (array_intersect_key(array_filter($barrierCounts), $reviewActions) as $barrier => $count)
                        <tr>
                            <th scope="row">{{ $barrier }}</th>
                            <td class="text-end">{{ number_format($count) }}</td>
                            <td>{{ $reviewActions[$barrier] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">No matching barriers recorded in pending cases in scope.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="small text-muted mt-2 mb-0">A case may appear under more than one barrier. These prompts are for operational review, not legal recommendations.</p>
        </div>
    </section>
    </div>
    <div @class(['tab-pane', 'show active' => $activeTab === 'courts']) id="cmis-pane-courts" role="tabpanel" aria-labelledby="cmis-tab-courts" tabindex="0">
    <section class="cmis-panel mb-4" id="court-backlog">
        <h2 class="h6 cmis-panel-title">Pending Caseload by District and Court</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm align-middle">
                <thead><tr><th scope="col">District</th><th scope="col">Court</th><th scope="col" class="text-end">Pending</th><th scope="col" class="text-end">Pending 5+ years</th><th scope="col" class="text-end">Share pending 5+ years</th></tr></thead>
                <tbody>
                    @forelse ($courtBacklog as $row)
                        <tr>
                            <td>{{ $districts[$row->district_id] ?? 'Not recorded' }}</td>
                            <td>
                                @if ($row->court_id)
                                    <a href="{{ $courtUrl($row) }}">{{ $row->court_name ?? 'Court not recorded' }}</a>
                                @else
                                    Not recorded
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($row->pending) }}</td>
                            <td class="text-end">
                                @if ($row->court_id && $row->long_pending)
                                    <a href="{{ $courtUrl($row, true) }}">{{ number_format($row->long_pending) }}</a>
                                @else
                                    {{ number_format($row->long_pending) }}
                                @endif
                            </td>
                            <td class="text-end">{{ number_format(100 * $row->long_pending / $row->pending, 1) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No pending cases in scope.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-3">{{ $courtBacklog->fragment('court-backlog')->links('pagination::simple-bootstrap-5') }}</div>
    </section>
    </div>
    <div class="tab-pane" id="cmis-pane-oldest" role="tabpanel" aria-labelledby="cmis-tab-oldest" tabindex="0">
    <section class="cmis-panel mb-4">
        <h2 class="h6 cmis-panel-title">Oldest Pending Cases (5+ Years)</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm align-middle">
                <thead><tr><th scope="col">Central ID</th><th scope="col">Case Number</th><th scope="col">District / Court</th><th scope="col">Filed</th><th scope="col">Current stage</th><th scope="col">Section Classification</th><th scope="col" class="text-end">Time since filing</th></tr></thead>
                <tbody>
                    @forelse ($oldest as $case)
                        <tr>
                            <td class="text-nowrap">
                                @can('View Case Summary Details')
                                    <a href="{{ route('case-summaries.show', $case) }}">{{ $case->central_id }}</a>
                                @else
                                    {{ $case->central_id }}
                                @endcan
                            </td>
                            <td>{{ $case->case_number ?: 'Not recorded' }}</td>
                            <td><strong>{{ $case->district?->name ?? 'Not recorded' }}</strong><small class="d-block text-muted">{{ $case->court?->name ?? 'Not recorded' }}</small></td>
                            <td class="text-nowrap">{{ $case->case_filing_date->format('j M Y') }}</td>
                            <td>{{ $case->current_case_status ?: 'Not recorded' }}</td>
                            <td>@include('dashboard.admin.cmis-section-classification')</td>
                            <td class="text-end text-nowrap">@include('dashboard.admin.cmis-filing-age', ['filed' => $case->case_filing_date])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">No pending cases filed five or more years ago.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </div>
    <div class="tab-pane" id="cmis-pane-sections" role="tabpanel" aria-labelledby="cmis-tab-sections" tabindex="0">
    <section class="cmis-panel mb-4">
        <header class="cmis-panel-title d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h6 mb-0"><i class="fas fa-scale-balanced text-success me-1" aria-hidden="true"></i> Oldest Pending Cases by Compoundable Section</h2>
            <span class="cmis-section-number">5+ years</span>
        </header>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm align-middle">
                <thead><tr><th scope="col">Section</th><th scope="col">Oldest Case Central ID</th><th scope="col">Case Number</th><th scope="col">District / Court</th><th scope="col">Acts on oldest case</th><th scope="col" class="text-end">Time since filing</th><th scope="col" class="text-end">Pending 5+ years</th></tr></thead>
                <tbody>
                    @forelse ($sections as $number => $stats)
                        @php
                            $case = $stats['oldest'];
                        @endphp
                        <tr>
                            <th scope="row"><span class="cmis-section-number">Section {{ $number }}</span></th>
                            <td class="text-nowrap">
                                @can('View Case Summary Details')
                                    <a href="{{ route('case-summaries.show', $case) }}">{{ $case->central_id }}</a>
                                @else
                                    {{ $case->central_id }}
                                @endcan
                                <small class="d-block text-muted">{{ $case->case_filing_date->format('j M Y') }}</small>
                            </td>
                            <td>{{ $case->case_number ?: 'Not recorded' }}</td>
                            <td><strong>{{ $case->district?->name ?? 'Not recorded' }}</strong><small class="d-block text-muted">{{ $case->court?->name ?? 'Not recorded' }}</small></td>
                            <td>{{ $case->acts->pluck('title')->implode('; ') ?: 'Not recorded' }}</td>
                            <td class="text-end text-nowrap">@include('dashboard.admin.cmis-filing-age', ['filed' => $case->case_filing_date])</td>
                            <td class="text-end fw-semibold"><a href="{{ route('case-summaries.dashboard-section', ['section' => $number, 'district_id' => $districtId]) }}" aria-label="View {{ $stats['count'] }} pending cases for section {{ $number }}">{{ number_format($stats['count']) }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">No pending cases aged 5+ years with a recorded compoundable section.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        if (typeof Chart === 'undefined') return;

        const colors = ['#43836d', '#617fa5', '#b38337', '#956581', '#8c9a9a', '#768b56'];
        const chartLinks = {{ Illuminate\Support\Js::from($chartLinks) }};
        for (const [id, , type, series] of {{ Illuminate\Support\Js::from($visuals) }}) {
            const canvas = document.getElementById(id);
            if (!canvas) continue;

            canvas.parentElement.hidden = false;
            new Chart(canvas, {
                type,
                data: {
                    labels: Object.keys(series),
                    datasets: [{data: Object.values(series), backgroundColor: colors, borderRadius: type === 'bar' ? 4 : 0}]
                },
                options: {
                    onClick: (_, elements) => {
                        if (!elements.length) return;
                        const url = chartLinks[id]?.[Object.keys(series)[elements[0].index]];
                        if (url) window.location.assign(url);
                    },
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: {legend: {display: false}},
                    ...(type === 'bar' ? {scales: {x: {beginAtZero: true, ticks: {precision: 0}}}} : {})
                }
            });
        }
    })();
</script>
@endpush
