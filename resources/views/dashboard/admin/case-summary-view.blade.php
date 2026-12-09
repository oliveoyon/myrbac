@extends('dashboard.layouts.admin-layout')

@section('title', 'Case Summary Review')

@push('styles')
<style>
    .summary-review { display: grid; gap: 14px; min-width: 0; color: #344054; }
    .review-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; padding: 18px 20px; border: 1px solid #dfe5e2; border-radius: 8px; background: #fff; }
    .review-head h1 { margin: 0 0 5px; color: #1d2939; font-size: 22px; font-weight: 800; }
    .review-head p { margin: 0; color: #667085; font-size: 13px; }
    .review-head-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 7px; }
    .review-status { display: inline-flex; margin-top: 8px; padding: 4px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; }
    .review-status.submitted { color: #8a4b08; background: #fff3dc; }
    .review-status.verified { color: #17643a; background: #e9f6ee; }
    .review-meta { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); border: 1px solid #dfe5e2; border-radius: 8px; background: #fff; overflow: hidden; }
    .review-meta-item { padding: 12px 14px; border-right: 1px solid #eaecf0; }
    .review-meta-item:last-child { border-right: 0; }
    .review-meta-item span { display: block; margin-bottom: 3px; color: #667085; font-size: 11px; font-weight: 700; }
    .review-meta-item strong { color: #1d2939; font-size: 13px; overflow-wrap: anywhere; }
    .review-section { border: 1px solid #dfe5e2; border-radius: 8px; background: #fff; overflow: hidden; }
    .review-section-head { padding: 11px 14px; border-bottom: 1px solid #e4e9e6; background: #f7f9f8; }
    .review-section-head h2 { margin: 0; color: #253b33; font-size: 15px; font-weight: 800; }
    .review-section-body { padding: 14px; }
    .review-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .review-field { min-width: 0; }
    .review-field.wide { grid-column: span 2; }
    .review-field.full { grid-column: 1 / -1; }
    .review-field span { display: block; margin-bottom: 3px; color: #667085; font-size: 11px; font-weight: 700; }
    .review-field strong, .review-field p { margin: 0; color: #1d2939; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; white-space: pre-line; }
    .review-table { margin: 0; font-size: 12px; }
    .review-table th { color: #344054; background: #f7f9f8; white-space: nowrap; }
    .review-table td { vertical-align: middle; }
    .review-tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .review-tag { display: inline-flex; padding: 4px 8px; border: 1px solid #d5e3dc; border-radius: 5px; color: #315c4b; background: #f2f8f5; font-size: 11px; font-weight: 700; }
    .duration-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .duration-part { padding: 9px 10px; border: 1px solid #dbe6e0; border-radius: 6px; background: #f7faf8; text-align: center; }
    .duration-part strong { display: block; color: #17643a; font-size: 19px; line-height: 1.1; }
    .duration-part span { margin-top: 3px; color: #667085; font-size: 10px; font-weight: 700; }
    .detail-list { display: grid; gap: 9px; }
    .detail-item { padding: 11px 12px; border: 1px solid #e1e7e4; border-radius: 7px; background: #fcfdfc; }
    .detail-item h3 { margin: 0 0 7px; color: #253b33; font-size: 13px; font-weight: 800; }
    .detail-row { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 10px; padding-top: 5px; font-size: 12px; }
    .detail-row span { color: #667085; font-weight: 700; }
    .detail-row strong { color: #1d2939; font-weight: 600; white-space: pre-line; overflow-wrap: anywhere; }
    .review-empty { padding: 12px; color: #667085; text-align: center; border: 1px dashed #d0d5dd; border-radius: 6px; background: #fcfcfd; }
    .attachment-list { display: grid; gap: 7px; }
    .attachment-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 9px 10px; border: 1px solid #e4e7ec; border-radius: 6px; }
    .attachment-name { min-width: 0; overflow-wrap: anywhere; font-size: 12px; font-weight: 700; }
    .attachment-actions { display: flex; flex: 0 0 auto; gap: 5px; }
    .follow-up-entry { padding: 12px 0; border-bottom: 1px solid #eaecf0; }
    .follow-up-entry:first-child { padding-top: 0; }
    .follow-up-entry:last-child { padding-bottom: 0; border-bottom: 0; }
    .verify-panel { padding: 14px; border: 1px solid #b8d6c5; border-radius: 8px; background: #f2f8f5; }
    @media (max-width: 992px) { .review-meta { grid-template-columns: repeat(3, minmax(0, 1fr)); } .review-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767px) {
        .review-head { flex-direction: column; padding: 15px; }
        .review-head-actions { width: 100%; justify-content: flex-start; }
        .review-meta { grid-template-columns: 1fr 1fr; }
        .review-meta-item { border-bottom: 1px solid #eaecf0; }
        .review-grid { grid-template-columns: 1fr; }
        .review-field.wide { grid-column: auto; }
        .duration-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .detail-row { grid-template-columns: 1fr; gap: 2px; }
        .attachment-row { align-items: flex-start; flex-direction: column; }
        .attachment-actions { width: 100%; }
    }
</style>
@endpush

@section('content')
@php
    $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d M, Y') : 'N/A';
    $display = fn ($value) => filled($value) ? $value : 'N/A';
    $list = fn ($value) => collect(is_array($value) ? $value : (json_decode($value ?: '[]', true) ?: []))->filter()->implode(', ');
    $filingDate = $caseSummary->case_filing_date ? \Carbon\Carbon::parse($caseSummary->case_filing_date)->startOfDay() : null;
    $lastHearingDate = $caseSummary->last_hearing_date ? \Carbon\Carbon::parse($caseSummary->last_hearing_date)->startOfDay() : null;
    $duration = null;
    if ($filingDate && $lastHearingDate && $filingDate->lte($lastHearingDate)) {
        $calendarDifference = $filingDate->diff($lastHearingDate);
        $duration = [
            'years' => $calendarDifference->y,
            'months' => $calendarDifference->m,
            'days' => $calendarDifference->d,
            'total_days' => (int) $filingDate->diffInDays($lastHearingDate),
        ];
    }
    $barriers = collect([
        ['active' => $caseSummary->missing_documents, 'label' => 'Missing Documents', 'selection' => $list($caseSummary->missing_document_types), 'details' => $caseSummary->missing_documents_other, 'remarks' => $caseSummary->missing_documents_remarks],
        ['active' => $caseSummary->absent_witnesses, 'label' => 'Absence of Witness', 'selection' => $list($caseSummary->absent_witnesses_type), 'details' => collect([$caseSummary->government_witness_type, $caseSummary->government_witness_other, $caseSummary->absent_witness_information])->filter()->implode(' | '), 'remarks' => $caseSummary->absent_witnesses_remarks],
        ['active' => $caseSummary->procedural_delays, 'label' => 'Procedural Delays', 'selection' => $caseSummary->procedural_delays_type, 'details' => $caseSummary->procedural_delays_other, 'remarks' => $caseSummary->procedural_delays_remarks],
        ['active' => $caseSummary->adjournment_by_parties, 'label' => 'Adjournment by Parties (3+)', 'remarks' => $caseSummary->adjournment_by_parties_remarks],
        ['active' => $caseSummary->adjournment_by_court, 'label' => 'Adjournment by Court (3+)', 'remarks' => $caseSummary->adjournment_by_court_remarks],
        ['active' => $caseSummary->lack_of_lawyer, 'label' => 'Lack of Lawyer', 'remarks' => $caseSummary->lack_of_lawyer_remarks],
        ['active' => $caseSummary->lack_of_prosecutor, 'label' => 'Lack of Prosecutor', 'remarks' => $caseSummary->lack_of_prosecutor_remarks],
        ['active' => $caseSummary->settled_outside_court, 'label' => 'Settled Outside Court and Not Reported', 'remarks' => $caseSummary->settled_outside_court_remarks],
        ['active' => $caseSummary->death_of_accused, 'label' => 'Death of Accused', 'remarks' => $caseSummary->death_of_accused_remarks],
        ['active' => $caseSummary->death_of_witness, 'label' => 'Death of Witness', 'remarks' => $caseSummary->death_of_witness_remarks],
        ['active' => $caseSummary->pending_for_argument, 'label' => 'Pending for Argument', 'remarks' => $caseSummary->pending_for_argument_remarks],
        ['active' => $caseSummary->pending_for_judgment, 'label' => 'Pending for Judgment', 'remarks' => $caseSummary->pending_for_judgment_remarks],
        ['active' => $caseSummary->dismissed_but_pending, 'label' => 'Case Ordered to Be Dismissed but Still Pending', 'remarks' => $caseSummary->dismissed_but_pending_remarks],
        ['active' => $caseSummary->administrative_issues, 'label' => 'Other Administrative Issues', 'details' => $caseSummary->administrative_issues_specify, 'remarks' => $caseSummary->administrative_issues_remarks],
    ])->filter(fn ($barrier) => $barrier['active']);
    $solutions = collect([
        'Priority Hearing' => $caseSummary->priority_hearing,
        'Mediation / Settlement' => $caseSummary->mediation_settlement,
        'Diversion to Probation' => $caseSummary->diversion_to_probation,
        'Withdrawal' => $caseSummary->withdrawal,
        'Administrative Follow-up' => $caseSummary->administrative_followup,
        'Case Scheduling' => $caseSummary->case_scheduling,
        'Other Solution' => $caseSummary->other_solution,
    ])->filter();
    $interventions = collect([
        ['Collect Case Documents', $caseSummary->collect_case_documents_date, null],
        ['Communicate with Witness', $caseSummary->communicate_witness_date, null],
        ['Communicate with Parties', $caseSummary->communicate_parties_date, null],
        ['Support to Refer to Mediation', $caseSummary->refer_mediation_date, collect([$caseSummary->refer_mediation_destination, $caseSummary->refer_mediation_destination_details])->filter()->implode(' - ')],
        ['Present to Judge', $caseSummary->present_judge_date, null],
        ['Present to Judicial Conference', $caseSummary->present_judicial_conference_date, null],
        ['Other Paralegal Intervention', $caseSummary->other_paralegal_intervention_date, $caseSummary->other_paralegal_intervention_details],
        ['Judicial Mediation Referral', $caseSummary->judicial_mediation_date, collect([$caseSummary->judicial_mediation_destination, $caseSummary->judicial_mediation_details])->filter()->implode(' - ')],
        ['Judiciary Priority Hearing', $caseSummary->judiciary_priority_hearing_date],
        ['Judiciary Diversion to Probation', $caseSummary->judiciary_diversion_to_probation_date],
        ['Judiciary Withdrawal', $caseSummary->judiciary_withdrawal_date],
        ['Judiciary Administrative Follow-up', $caseSummary->judiciary_administrative_followup_date],
        ['Judiciary Case Scheduling', $caseSummary->judiciary_case_scheduling_date],
        ['Other Judiciary Action', $caseSummary->judiciary_other_action_date, $caseSummary->judiciary_other_action_details],
    ])->filter(fn ($item) => filled($item[1]));
@endphp

<section class="summary-review">
    <div class="review-head">
        <div>
            <h1>{{ $caseSummary->central_id }}</h1>
            <p>{{ $caseSummary->case_number }} · {{ $caseSummary->summary_type }}</p>
            <span class="review-status {{ $caseSummary->status === 2 ? 'verified' : 'submitted' }}">{{ $caseSummary->status === 2 ? 'DPO Verified' : 'Submitted' }}</span>
        </div>
        <div class="review-head-actions">
            <a href="{{ route('case-summaries.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
            <a href="{{ route('case-summaries.form-view', $caseSummary) }}" class="btn btn-outline-success btn-sm"><i class="fas fa-file-lines"></i> Form View</a>
            <a href="{{ route('case-summaries.pdf', $caseSummary) }}" target="_blank" class="btn btn-success btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
            @can('Edit Case Summary')
                @if ($caseSummary->status === 1 || auth()->user()->hasAnyRole(['Admin', 'Super Admin']))
                    <a href="{{ route('case-summaries.edit', $caseSummary) }}" class="btn btn-outline-success btn-sm"><i class="fas fa-pen"></i> Edit</a>
                @endif
            @endcan
        </div>
    </div>

    @if (session('success'))<div class="alert alert-success mb-0">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-danger mb-0">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger mb-0"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="review-meta">
        <div class="review-meta-item"><span>District</span><strong>{{ $caseSummary->district?->name ?? 'N/A' }}</strong></div>
        <div class="review-meta-item"><span>PNGO</span><strong>{{ $caseSummary->pngo?->name ?? 'N/A' }}</strong></div>
        <div class="review-meta-item"><span>Court</span><strong>{{ $caseSummary->court?->name ?? 'N/A' }}</strong></div>
        <div class="review-meta-item"><span>Summary Date</span><strong>{{ $date($caseSummary->summary_date) }}</strong></div>
        <div class="review-meta-item"><span>Created By</span><strong>{{ $caseSummary->creator?->full_name ?: ($caseSummary->creator?->name ?? 'N/A') }}</strong></div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Case Identification and Profile</h2></div>
        <div class="review-section-body review-grid">
            <div class="review-field"><span>Nature of Case</span><strong>{{ $display($caseSummary->case_nature) }}</strong></div>
            <div class="review-field"><span>Case Number</span><strong>{{ $display($caseSummary->case_number) }}</strong></div>
            <div class="review-field"><span>Date of Filing</span><strong>{{ $date($caseSummary->case_filing_date) }}</strong></div>
            <div class="review-field"><span>Current Status</span><strong>{{ $display($caseSummary->current_case_status_other ?: $caseSummary->current_case_status) }}</strong></div>
            <div class="review-field full">
                <span>Duration of Case Pending in Court (Date of Filing to Last Hearing)</span>
                @if ($duration)
                    <div class="duration-summary">
                        <div class="duration-part"><strong>{{ $duration['years'] }}</strong><span>Years</span></div>
                        <div class="duration-part"><strong>{{ $duration['months'] }}</strong><span>Months</span></div>
                        <div class="duration-part"><strong>{{ $duration['days'] }}</strong><span>Days</span></div>
                        <div class="duration-part"><strong>{{ $duration['total_days'] }}</strong><span>Total Days</span></div>
                    </div>
                @else
                    <strong>N/A</strong>
                @endif
            </div>
            <div class="review-field wide"><span>Compoundable Sections</span><strong>{{ collect($caseSummary->compoundable_sections)->implode(', ') ?: 'N/A' }}</strong></div>
            <div class="review-field wide"><span>Non-Compoundable Section</span><strong>{{ $display($caseSummary->non_compoundable_section) }}</strong></div>
            <div class="review-field full"><span>Case Section Comments</span><p>{{ $display($caseSummary->case_section_comments) }}</p></div>
            <div class="review-field full"><span>Acts</span><div class="review-tags">@foreach($caseSummary->acts as $act)<span class="review-tag">{{ $act->title }}</span>@endforeach</div></div>
            <div class="review-field full"><span>Description of Offence</span><p>{{ $display($caseSummary->offence_subject) }}</p></div>
            <div class="review-field"><span>Pre-trial Hearings</span><strong>{{ $caseSummary->hearing_count }}</strong></div>
            <div class="review-field"><span>Trial Hearings</span><strong>{{ $caseSummary->trial_hearing_count }}</strong></div>
            <div class="review-field"><span>Last Hearing</span><strong>{{ $date($caseSummary->last_hearing_date) }}</strong></div>
            <div class="review-field"><span>Next Hearing</span><strong>{{ $date($caseSummary->next_hearing_date) }}</strong></div>
            <div class="review-field"><span>Accused Status</span><strong>{{ $display($caseSummary->accused_status_other ?: $caseSummary->accused_status) }}</strong></div>
            <div class="review-field"><span>Number of Witnesses</span><strong>{{ $display($caseSummary->number_of_witnesses) }}</strong></div>
            <div class="review-field"><span>Witnesses Examined</span><strong>{{ $display($caseSummary->witnesses_examined) }}</strong></div>
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Parties</h2></div>
        <div class="review-section-body table-responsive">
            @if ($caseSummary->parties->isEmpty())
                <div class="review-empty">No party information is applicable to this summary type.</div>
            @else
                <table class="table table-bordered review-table"><thead><tr><th>Type</th><th>Name</th><th>Sex</th><th>Age</th><th>Disability</th><th>Phone</th><th>Representation</th><th>Lawyer</th></tr></thead><tbody>
                    @foreach ($caseSummary->parties as $party)
                        <tr><td>{{ $party->party_type === 'complainant' ? 'Complainant / Plaintiff' : 'Accused / Respondent' }}</td><td>{{ $party->name }}</td><td>{{ $party->sex }}</td><td>{{ $display($party->age) }}</td><td>{{ $display($party->disability) }}</td><td>{{ $display($party->phone) }}</td><td>{{ $display($party->representation_other ?: $party->representation) }}</td><td>{{ collect([$party->lawyer_name, $party->lawyer_phone])->filter()->implode(' | ') ?: 'N/A' }}</td></tr>
                    @endforeach
                </tbody></table>
            @endif
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Barriers Preventing Progress</h2></div>
        <div class="review-section-body">
            <div class="detail-list">
                @forelse($barriers as $barrier)
                    <div class="detail-item">
                        <h3>{{ $barrier['label'] }}</h3>
                        @if (filled($barrier['selection'] ?? null))<div class="detail-row"><span>Selected option(s)</span><strong>{{ $barrier['selection'] }}</strong></div>@endif
                        @if (filled($barrier['details'] ?? null))<div class="detail-row"><span>Details</span><strong>{{ $barrier['details'] }}</strong></div>@endif
                        @if (filled($barrier['remarks'] ?? null))<div class="detail-row"><span>Remarks</span><strong>{{ $barrier['remarks'] }}</strong></div>@endif
                    </div>
                @empty
                    <div class="review-empty">No barriers were identified.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Proposed Solutions</h2></div>
        <div class="review-section-body review-grid">
            <div class="review-field full"><span>Selected Solutions</span><div class="review-tags">@forelse($solutions->keys() as $label)<span class="review-tag">{{ $label }}</span>@empty<span>N/A</span>@endforelse</div></div>
            @if ($caseSummary->other_solution)<div class="review-field full"><span>Other Solution Details</span><p>{{ $display($caseSummary->other_solution_specify) }}</p></div>@endif
            <div class="review-field full"><span>Remarks</span><p>{{ $display($caseSummary->solution_remarks) }}</p></div>
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Interventions and Disposal</h2></div>
        <div class="review-section-body">
            <div class="table-responsive mb-3"><table class="table table-bordered review-table"><thead><tr><th>Intervention</th><th>Details / Destination</th><th>Date</th></tr></thead><tbody>
                @forelse($interventions as $item)<tr><td>{{ $item[0] }}</td><td>{{ $display($item[2] ?? null) }}</td><td>{{ $date($item[1]) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">No intervention dates recorded.</td></tr>@endforelse
            </tbody></table></div>
            <div class="review-grid">
                <div class="review-field"><span>Disposed through Mediation</span><strong>{{ $caseSummary->disposed_through_mediation ? $date($caseSummary->mediation_disposal_date) : 'No' }}</strong></div>
                <div class="review-field"><span>Disposed by Judgment</span><strong>{{ $caseSummary->disposed_by_judgment ? $date($caseSummary->judgment_disposal_date) : 'No' }}</strong></div>
                <div class="review-field"><span>Case Dismissed</span><strong>{{ $caseSummary->case_dismissed ? $date($caseSummary->case_dismissed_date) : 'No' }}</strong></div>
                <div class="review-field"><span>Acquitted</span><strong>{{ $caseSummary->acquitted ? $date($caseSummary->acquittal_date) : 'No' }}</strong></div>
                @if ($caseSummary->acquitted)<div class="review-field"><span>Acquittal Reason</span><strong>{{ $display($caseSummary->acquittal_reason) }}</strong></div>@endif
                @if ($caseSummary->disposed_by_judgment)
                    <div class="review-field"><span>Judgment Written and Delivered</span><strong>{{ $caseSummary->judgment_written_delivered ? 'Yes' : 'No' }}</strong></div>
                    <div class="review-field"><span>Decree Pronounced</span><strong>{{ $caseSummary->decree_pronounced ? 'Yes' : 'No' }}</strong></div>
                @endif
                <div class="review-field full"><span>Judgment Details</span><p>{{ $display($caseSummary->judgment_details) }}</p></div>
            </div>
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Follow-up History</h2></div>
        <div class="review-section-body">
            @forelse ($caseSummary->followUps as $followUp)
                <div class="follow-up-entry review-grid">
                    <div class="review-field"><span>Progress Date</span><strong>{{ $date($followUp->follow_up_date) }}</strong></div>
                    <div class="review-field wide"><span>Progress / Action Taken</span><p>{{ $display($followUp->follow_up_action) }}</p></div>
                    <div class="review-field"><span>Next Action Date</span><strong>{{ $date($followUp->intervention_to_be_taken_date) }}</strong></div>
                    <div class="review-field wide"><span>Intervention to be Taken</span><p>{{ $display($followUp->interventions_to_be_taken) }}</p></div>
                    <div class="review-field"><span>Recorded By</span><strong>{{ $followUp->creator?->full_name ?: ($followUp->creator?->name ?? 'N/A') }}</strong></div>
                </div>
            @empty
                <div class="review-empty">No follow-up records have been added.</div>
            @endforelse

            @can('Add Case Summary Follow-up')
                <form method="POST" action="{{ route('case-summaries.follow-ups.store', $caseSummary) }}" class="mt-3 pt-3 border-top">
                    @csrf
                    <div class="review-grid">
                        <div><label class="form-label" for="follow_up_date">Progress Date</label><input type="date" id="follow_up_date" name="follow_up_date" class="form-control"></div>
                        <div class="review-field wide"><label class="form-label" for="follow_up_action">Progress / Action Taken</label><textarea id="follow_up_action" name="follow_up_action" class="form-control" rows="2"></textarea></div>
                        <div><label class="form-label" for="intervention_to_be_taken_date">Next Action Date</label><input type="date" id="intervention_to_be_taken_date" name="intervention_to_be_taken_date" class="form-control"></div>
                        <div class="review-field wide"><label class="form-label" for="interventions_to_be_taken">Intervention to be Taken</label><textarea id="interventions_to_be_taken" name="interventions_to_be_taken" class="form-control" rows="2"></textarea></div>
                        <div class="review-field full"><button class="btn btn-success btn-sm" type="submit"><i class="fas fa-plus"></i> Add Follow-up</button></div>
                    </div>
                </form>
            @endcan
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Evidence Attachments</h2></div>
        <div class="review-section-body attachment-list">
            @forelse ($caseSummary->attachments as $attachment)
                <div class="attachment-row">
                    <div class="attachment-name"><i class="fas fa-paperclip"></i> {{ $attachment->original_file_name }} <small class="text-muted">({{ number_format($attachment->file_size / 1024, 1) }} KB)</small></div>
                    <div class="attachment-actions">
                        @can('Download Case Summary Attachment')
                            <a target="_blank" href="{{ route('case-summaries.attachments.view', $attachment) }}" class="btn btn-outline-secondary btn-sm" title="View"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('case-summaries.attachments.download', $attachment) }}" class="btn btn-outline-success btn-sm" title="Download"><i class="fas fa-download"></i></a>
                        @endcan
                        @can('Delete Case Summary Attachment')
                            <form method="POST" action="{{ route('case-summaries.attachments.delete', $attachment) }}" class="attachment-delete-form">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" title="Delete"><i class="fas fa-trash"></i></button></form>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="review-empty">No evidence attachments were uploaded.</div>
            @endforelse
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head" id="hearing-history"><h2>Hearing and Stage History</h2></div>
        <div class="review-section-body">
            <p class="small text-muted">{{ $stageDays === null ? 'Stage start not recorded' : number_format($stageDays).' days since the latest recorded change to the current stage' }}</p>
            @can('Add Case Summary Follow-up')
                <details @if ($errors->hearingHistory->any()) open @endif class="mb-3">
                    <summary class="fw-semibold">Record hearing, adjournment, or past stage change</summary>
                    @foreach ($errors->hearingHistory->all() as $error)
                        <p class="small text-danger mb-1">{{ $error }}</p>
                    @endforeach
                    <form class="row g-2 mt-1" method="post" action="{{ route('case-summaries.events.store', $caseSummary) }}">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label" for="history-type">Event</label>
                            <select class="form-select" id="history-type" name="type" required>
                                @foreach (['Stage change', 'Hearing', 'Adjournment'] as $type)
                                    <option @selected(old('type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label" for="history-date">Event date</label><input class="form-control" id="history-date" type="date" name="event_date" max="{{ today()->toDateString() }}" value="{{ old('event_date') }}" required></div>
                        <div class="col-md-4"><label class="form-label" for="history-next">Next hearing (hearing or adjournment only)</label><input class="form-control" id="history-next" type="date" name="next_hearing_date" value="{{ old('next_hearing_date') }}"></div>
                        <div class="col-12"><label class="form-label" for="history-detail">New stage, hearing outcome, or adjournment reason</label><input class="form-control" id="history-detail" name="detail" maxlength="255" value="{{ old('detail') }}" required></div>
                        <div class="col-12"><button class="btn btn-success btn-sm" type="submit">Record event</button></div>
                    </form>
                </details>
            @endcan
            @if ($history->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle">
                    <thead><tr><th scope="col">Date</th><th scope="col">Event</th><th scope="col">Detail</th><th scope="col">Next hearing</th></tr></thead>
                    <tbody>
                        @forelse ($history as $event)
                            <tr>
                                <td class="text-nowrap"><i class="fas fa-circle text-success me-2" aria-hidden="true"></i><time datetime="{{ $event->event_date }}">{{ $event->event_date }}</time></td>
                                <td><strong>{{ $event->type }}</strong></td>
                                <td style="overflow-wrap:anywhere">{{ $event->detail }}</td>
                                <td>{{ $event->next_hearing_date ?? 'Not recorded' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No hearing or stage history recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $history->fragment('hearing-history')->links('pagination::simple-bootstrap-5') }}
            @endif
        </div>
    </div>

    <div class="review-section">
        <div class="review-section-head"><h2>Verification History</h2></div>
        <div class="review-section-body review-grid">
            <div class="review-field"><span>Submitted By</span><strong>{{ $caseSummary->creator?->full_name ?: ($caseSummary->creator?->name ?? 'N/A') }}</strong></div>
            <div class="review-field"><span>Submitted At</span><strong>{{ $caseSummary->submitted_at?->format('d M, Y h:i A') ?? 'N/A' }}</strong></div>
            <div class="review-field"><span>DPO Verified By</span><strong>{{ $caseSummary->dpoVerifier?->full_name ?: ($caseSummary->dpoVerifier?->name ?? 'Pending') }}</strong></div>
            <div class="review-field"><span>DPO Verified At</span><strong>{{ $caseSummary->dpo_verified_at?->format('d M, Y h:i A') ?? 'Pending' }}</strong></div>
            <div class="review-field full"><span>Verification Remarks</span><p>{{ $display($caseSummary->dpo_verification_remarks) }}</p></div>
        </div>
    </div>

    @can('Verify Case Summary by DPO')
        @if ($caseSummary->status === 1)
            <form method="POST" action="{{ route('case-summaries.verify', $caseSummary) }}" class="verify-panel" id="dpoVerifyForm">
                @csrf @method('PATCH')
                <label class="form-label fw-bold" for="dpo_verification_remarks">DPO Verification Remarks, if any</label>
                <textarea id="dpo_verification_remarks" name="dpo_verification_remarks" class="form-control mb-3" rows="3" maxlength="2000"></textarea>
                <button class="btn btn-success" type="submit"><i class="fas fa-check"></i> Verify Case Summary</button>
            </form>
        @endif
    @endcan
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.attachment-delete-form').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!window.Swal) return;
            event.preventDefault();
            Swal.fire({
                icon: 'warning', title: 'Delete attachment?',
                text: 'This evidence file will be permanently removed.',
                showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#b42318'
            }).then(function(result) { if (result.isConfirmed) form.submit(); });
        });
    });
    const verifyForm = document.getElementById('dpoVerifyForm');
    verifyForm?.addEventListener('submit', function(event) {
        if (!window.Swal) return;
        event.preventDefault();
        Swal.fire({
            icon: 'question', title: 'Verify this case summary?',
            text: 'The verification will be recorded with your name and time.',
            showCancelButton: true, confirmButtonText: 'Verify', confirmButtonColor: '#198754'
        }).then(function(result) { if (result.isConfirmed) verifyForm.submit(); });
    });
});
</script>
@endpush
