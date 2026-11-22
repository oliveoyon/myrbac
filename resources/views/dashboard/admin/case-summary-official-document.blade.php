@php
    $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('j M, Y') : '-';
    $value = fn ($item) => filled($item) ? $item : '-';
    $list = fn ($item) => collect(is_array($item) ? $item : (json_decode($item ?: '[]', true) ?: []))->filter()->implode(', ') ?: '-';
    $mark = fn ($active) => $active ? '<span class="box checked">X</span>' : '<span class="box"></span>';
    $status = function ($item) {
        if (! filled($item)) return '-';
        if ($item === 'Other') return 'Other';
        return \Illuminate\Support\Str::of($item)->replace('_', ' ')->title();
    };
    $filing = $caseSummary->case_filing_date ? \Carbon\Carbon::parse($caseSummary->case_filing_date)->startOfDay() : null;
    $lastHearing = $caseSummary->last_hearing_date ? \Carbon\Carbon::parse($caseSummary->last_hearing_date)->startOfDay() : null;
    $duration = null;
    if ($filing && $lastHearing && $filing->lte($lastHearing)) {
        $diff = $filing->diff($lastHearing);
        $duration = "{$diff->y} year(s), {$diff->m} month(s), {$diff->d} day(s)";
    }
    $headerPath = public_path('reportHeader.png');
    $headerImage = file_exists($headerPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($headerPath)) : null;
    $barriers = [
        ['4.1', 'নথিপত্রের ঘাটতি', 'Missing Documents', $caseSummary->missing_documents, $list($caseSummary->missing_document_types), $caseSummary->missing_documents_other, $caseSummary->missing_documents_remarks],
        ['4.2', 'সাক্ষীর অনুপস্থিতি', 'Absence of Witness', $caseSummary->absent_witnesses, $list($caseSummary->absent_witnesses_type), collect([$caseSummary->government_witness_type, $caseSummary->government_witness_other, $caseSummary->absent_witness_information])->filter()->implode(' | '), $caseSummary->absent_witnesses_remarks],
        ['4.3', 'পদ্ধতিগত বিলম্ব', 'Procedural Delays', $caseSummary->procedural_delays, $caseSummary->procedural_delays_type, $caseSummary->procedural_delays_other, $caseSummary->procedural_delays_remarks],
        ['4.4', 'পক্ষগণ কর্তৃক মুলতবি (৩+)', 'Adjournment by Parties (3+)', $caseSummary->adjournment_by_parties, null, null, $caseSummary->adjournment_by_parties_remarks],
        ['4.5', 'আদালত কর্তৃক মুলতবি (৩+)', 'Adjournment by Court (3+)', $caseSummary->adjournment_by_court, null, null, $caseSummary->adjournment_by_court_remarks],
        ['4.6', 'আইনজীবীর অনুপস্থিতি', 'Lack of Lawyer', $caseSummary->lack_of_lawyer, null, null, $caseSummary->lack_of_lawyer_remarks],
        ['4.7', 'প্রসিকিউটরের অনুপস্থিতি', 'Lack of Prosecutor', $caseSummary->lack_of_prosecutor, null, null, $caseSummary->lack_of_prosecutor_remarks],
        ['4.8', 'আদালতের বাইরে নিষ্পত্তি হয়েছে কিন্তু জানানো হয়নি', 'Settled Outside Court and Not Reported', $caseSummary->settled_outside_court, null, null, $caseSummary->settled_outside_court_remarks],
        ['4.9', 'আসামির মৃত্যু', 'Death of Accused', $caseSummary->death_of_accused, null, null, $caseSummary->death_of_accused_remarks],
        ['4.10', 'সাক্ষীর মৃত্যু', 'Death of Witness', $caseSummary->death_of_witness, null, null, $caseSummary->death_of_witness_remarks],
        ['4.11', 'যুক্তিতর্কের জন্য অপেক্ষমাণ', 'Pending for Argument', $caseSummary->pending_for_argument, null, null, $caseSummary->pending_for_argument_remarks],
        ['4.12', 'রায়ের জন্য অপেক্ষমাণ', 'Pending for Judgment', $caseSummary->pending_for_judgment, null, null, $caseSummary->pending_for_judgment_remarks],
        ['4.13', 'খারিজের আদেশ হলেও মামলা এখনো বিচারাধীন', 'Ordered Dismissed but Still Pending', $caseSummary->dismissed_but_pending, null, null, $caseSummary->dismissed_but_pending_remarks],
        ['4.14', 'অন্যান্য প্রশাসনিক বিষয়', 'Other Administrative Issues', $caseSummary->administrative_issues, null, $caseSummary->administrative_issues_specify, $caseSummary->administrative_issues_remarks],
    ];
    $solutions = [
        ['5.1', 'অগ্রাধিকার ভিত্তিক শুনানি', 'Priority Hearing', $caseSummary->priority_hearing],
        ['5.2', 'মধ্যস্থতা/মীমাংসার জন্য রেফার', 'Referred to Mediation / Settlement', $caseSummary->mediation_settlement],
        ['5.3', 'প্রবেশনে ডাইভারশন', 'Diversion to Probation', $caseSummary->diversion_to_probation],
        ['5.4', 'প্রত্যাহার', 'Withdrawal', $caseSummary->withdrawal],
        ['5.5', 'প্রশাসনিক ফলোআপ', 'Administrative Follow-up', $caseSummary->administrative_followup],
        ['5.6', 'মামলার সময়সূচি নির্ধারণ', 'Scheduling of Cases', $caseSummary->case_scheduling],
        ['5.7', 'অন্যান্য', 'Other', $caseSummary->other_solution],
    ];
    $paralegalActions = [
        ['6.1', 'মামলার নথিপত্র সংগ্রহ', 'Collect Case Documents', $caseSummary->collect_case_documents_date, null],
        ['6.2', 'সাক্ষীর সাথে যোগাযোগ', 'Communicate with Witness', $caseSummary->communicate_witness_date, null],
        ['6.3', 'পক্ষসমূহের সাথে যোগাযোগ', 'Communicate with Parties', $caseSummary->communicate_parties_date, null],
        ['6.4', 'মেডিয়েশনের জন্য রেফার করতে সহায়তা', 'Support to Refer to Mediation', $caseSummary->refer_mediation_date, collect([$caseSummary->refer_mediation_destination, $caseSummary->refer_mediation_destination_details])->filter()->implode(' - ')],
        ['6.5', 'বিচারকের সামনে উপস্থাপন', 'Present to Judge', $caseSummary->present_judge_date, null],
        ['6.6', 'জুডিসিয়াল কনফারেন্সে উপস্থাপন', 'Present to Judicial Conference', $caseSummary->present_judicial_conference_date, null],
        ['6.7', 'অন্যান্য', 'Other', $caseSummary->other_paralegal_intervention_date, $caseSummary->other_paralegal_intervention_details],
    ];
    $judicialActions = [
        ['7.1', 'মেডিয়েশনের জন্য রেফার', 'Refer to Mediation', $caseSummary->judicial_mediation_date, collect([$caseSummary->judicial_mediation_destination, $caseSummary->judicial_mediation_details])->filter()->implode(' - ')],
        ['7.2', 'অগ্রাধিকার ভিত্তিক শুনানি', 'Priority Hearing', $caseSummary->judiciary_priority_hearing_date, null],
        ['7.3', 'প্রবেশনে ডাইভারশন', 'Diversion to Probation', $caseSummary->judiciary_diversion_to_probation_date, null],
        ['7.4', 'প্রত্যাহার', 'Withdrawal', $caseSummary->judiciary_withdrawal_date, null],
        ['7.5', 'প্রশাসনিক ফলোআপ', 'Administrative Follow-up', $caseSummary->judiciary_administrative_followup_date, null],
        ['7.6', 'মামলার সময়সূচি নির্ধারণ', 'Scheduling of Cases', $caseSummary->judiciary_case_scheduling_date, null],
        ['7.7', 'অন্যান্য পদক্ষেপ', 'Other Action', $caseSummary->judiciary_other_action_date, $caseSummary->judiciary_other_action_details],
    ];
@endphp

<style>
    .official-sheet { max-width: 920px; margin: 0 auto; padding: {{ $pdfMode ? '0' : '18px' }}; color: #111; background: #fff; font-family: SolaimanLipi, Arial, sans-serif; font-size: 12px; line-height: 1.35; }
    .official-sheet * { box-sizing: border-box; }
    .official-header { text-align: center; margin-bottom: 10px; }
    .official-header img { width: 100%; max-width: 690px; height: auto; margin-bottom: 5px; }
    .official-header h1 { margin: 2px 0; font-size: 20px; font-weight: 700; }
    .official-header p { margin: 1px 0; font-size: 11px; }
    .doc-meta, .doc-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0 0 9px; }
    .doc-meta td, .doc-table th, .doc-table td { border: 1px solid #7b7b7b; padding: 5px 6px; vertical-align: top; overflow-wrap: anywhere; }
    .doc-meta .label, .doc-table .label { color: #333; font-weight: 700; }
    .doc-table thead { display: table-header-group; }
    .doc-table tr { page-break-inside: avoid; }
    .section-title { padding: 6px 8px; border: 1px solid #7b7b7b; border-bottom: 0; background: #eaf2ee; color: #173f31; font-size: 14px; font-weight: 700; }
    .no { width: 8%; text-align: center; font-weight: 700; }
    .field { width: 36%; }
    .answer { width: 56%; font-weight: 600; white-space: pre-line; }
    .sub { display: block; color: #444; font-family: Arial, sans-serif; font-size: 10px; font-weight: 400; }
    .box { display: inline-block; width: 13px; height: 13px; margin-right: 4px; border: 1px solid #333; line-height: 12px; text-align: center; font-family: Arial, sans-serif; font-size: 10px; font-weight: 700; vertical-align: middle; }
    .checked { color: #111; }
    .choice { display: inline-block; margin: 1px 12px 1px 0; white-space: nowrap; }
    .compact td { padding-top: 4px; padding-bottom: 4px; }
    .party-head { background: #f4f6f5; font-weight: 700; }
    .signature { margin-top: 18px; width: 100%; border-collapse: collapse; }
    .signature td { width: 33.33%; padding: 22px 8px 0; text-align: center; vertical-align: bottom; }
    .signature-line { padding-top: 3px; border-top: 1px solid #333; }
    .page-break { page-break-before: always; }
    @media print { .official-sheet { max-width: none; padding: 0; } }
    @media (max-width: 767px) { .official-sheet { padding: 10px; font-size: 11px; } .doc-table .no { width: 10%; } .doc-table .field { width: 40%; } .doc-table .answer { width: 50%; } }
</style>

<article class="official-sheet">
    <header class="official-header">
        @if ($headerImage)<img src="{{ $headerImage }}" alt="A2J4W report header">@endif
        <h1>মামলার সারসংক্ষেপ ফরম (Case Summary Form)</h1>
        <p><strong>Central ID:</strong> {{ $caseSummary->central_id }} &nbsp; | &nbsp; <strong>Status:</strong> {{ $caseSummary->status === 2 ? 'DPO Verified' : 'Submitted' }}</p>
    </header>

    <table class="doc-meta">
        <tr><td><span class="label">সামারির ধরণ (Summary Type)</span><br>{{ $value($caseSummary->summary_type) }}</td><td><span class="label">জেলা (District)</span><br>{{ $caseSummary->district?->name ?? '-' }}</td><td><span class="label">PNGO</span><br>{{ $caseSummary->pngo?->name ?? '-' }}</td></tr>
        <tr><td><span class="label">তারিখ (Date)</span><br>{{ $date($caseSummary->summary_date) }}</td><td colspan="2"><span class="label">Duration of Case Pending in Court</span><br>{{ $duration ?? '-' }}</td></tr>
    </table>

    <div class="section-title">১. কেস চিহ্নিত করা (Case Identification)</div>
    <table class="doc-table compact"><tbody>
        <tr><td class="no">1.1</td><td class="field">আদালতের নাম <span class="sub">Court Name</span></td><td class="answer">{{ $caseSummary->court?->name ?? '-' }}</td></tr>
        <tr><td class="no">1.1A</td><td class="field">মামলার প্রকৃতি <span class="sub">Nature of Case</span></td><td class="answer">{{ $value($caseSummary->case_nature) }}</td></tr>
        <tr><td class="no">1.2</td><td class="field">মামলা নম্বর <span class="sub">Case Number</span></td><td class="answer">{{ $value($caseSummary->case_number) }}</td></tr>
        <tr><td class="no">1.3</td><td class="field">আপসযোগ্য ধারা <span class="sub">Compoundable Section</span></td><td class="answer">{{ $list($caseSummary->compoundable_sections) }}</td></tr>
        <tr><td class="no">1.3</td><td class="field">অন্যান্য আপস অযোগ্য ধারা <span class="sub">Non-Compoundable Section</span></td><td class="answer">{{ $value($caseSummary->non_compoundable_section) }}</td></tr>
        <tr><td class="no">1.3</td><td class="field">মন্তব্য <span class="sub">Comments</span></td><td class="answer">{{ $value($caseSummary->case_section_comments) }}</td></tr>
        <tr><td class="no">1.4</td><td class="field">আইন <span class="sub">Act</span></td><td class="answer">{{ $caseSummary->acts->map(fn ($act) => $act->title.($act->act_number ? ' (Act '.$act->act_number.')' : ''))->implode(', ') ?: '-' }}</td></tr>
        <tr><td class="no">1.7</td><td class="field">মামলা দায়েরের তারিখ <span class="sub">Date of Filing</span></td><td class="answer">{{ $date($caseSummary->case_filing_date) }}</td></tr>
    </tbody></table>

    <div class="section-title">২. কেস প্রোফাইল (Case Profile)</div>
    <table class="doc-table compact"><tbody>
        <tr><td class="no">2.2</td><td class="field">অপরাধের বিবরণ <span class="sub">Description of Offence</span></td><td class="answer">{{ $value($caseSummary->offence_subject) }}</td></tr>
        <tr><td class="no">2.3</td><td class="field">মামলার বর্তমান অবস্থা <span class="sub">Current Case Status</span></td><td class="answer">{{ $value($caseSummary->current_case_status_other ?: $status($caseSummary->current_case_status)) }}</td></tr>
        <tr><td class="no">2.4</td><td class="field">বিচার-পূর্ব শুনানির সংখ্যা <span class="sub">Number of Hearings in Pre-trial</span></td><td class="answer">{{ $value($caseSummary->hearing_count) }}</td></tr>
        <tr><td class="no">2.4</td><td class="field">বিচার পর্যায়ে শুনানির সংখ্যা <span class="sub">Number of Hearings in Trial</span></td><td class="answer">{{ $value($caseSummary->trial_hearing_count) }}</td></tr>
        <tr><td class="no">2.5</td><td class="field">শেষ শুনানির তারিখ <span class="sub">Last Hearing Date</span></td><td class="answer">{{ $date($caseSummary->last_hearing_date) }}</td></tr>
        <tr><td class="no">2.6</td><td class="field">পরবর্তী শুনানির তারিখ <span class="sub">Next Hearing Date</span></td><td class="answer">{{ $date($caseSummary->next_hearing_date) }}</td></tr>
        <tr><td class="no">2.7</td><td class="field">আসামির অবস্থা <span class="sub">Status of Accused</span></td><td class="answer">{{ $value($caseSummary->accused_status_other ?: $caseSummary->accused_status) }}</td></tr>
        <tr><td class="no">2.8</td><td class="field">সাক্ষীর সংখ্যা <span class="sub">Number of Witnesses</span></td><td class="answer">{{ $value($caseSummary->number_of_witnesses) }}</td></tr>
        <tr><td class="no">2.9</td><td class="field">পরীক্ষিত সাক্ষী <span class="sub">Witnesses Examined</span></td><td class="answer">{{ $value($caseSummary->witnesses_examined) }}</td></tr>
    </tbody></table>

    <div class="section-title">৩. পক্ষগণের প্রাথমিক তথ্য (Basic Information of the Parties)</div>
    <table class="doc-table">
        <thead><tr class="party-head"><th class="no">No.</th><th style="width:15%">Party</th><th>Name</th><th style="width:10%">Sex</th><th style="width:7%">Age</th><th style="width:10%">Disability</th><th style="width:16%">Phone</th></tr></thead>
        <tbody>
        @forelse ($caseSummary->parties as $party)
            @php($partyNumber = $party->party_type === 'complainant' ? '3.1' : '3.2')
            <tr><td class="no">{{ $partyNumber }}.{{ $party->sort_order }}</td><td>{{ $party->party_type === 'complainant' ? 'Complainant / Plaintiff' : 'Accused / Respondent' }}</td><td>{{ $party->name }}</td><td>{{ $party->sex }}</td><td>{{ $value($party->age) }}</td><td>{{ $value($party->disability) }}</td><td>{{ $value($party->phone) }}</td></tr>
            <tr><td></td><td colspan="2"><strong>{{ $partyNumber }}.6 Representation:</strong> {{ $value($party->representation_other ?: $party->representation) }}</td><td colspan="4"><strong>{{ $partyNumber }}.7 Lawyer:</strong> {{ collect([$party->lawyer_name, $party->lawyer_phone])->filter()->implode(' | ') ?: '-' }}</td></tr>
        @empty
            <tr><td colspan="7" style="text-align:center">No party information applicable.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="section-title">৪. মামলার অগ্রগতির ক্ষেত্রে প্রতিবন্ধকতা (Barriers Preventing Progress)</div>
    <table class="doc-table compact"><thead><tr><th class="no">No.</th><th class="field">Barrier</th><th style="width:12%">Status</th><th>Selected details and remarks</th></tr></thead><tbody>
        @foreach ($barriers as $barrier)
            <tr><td class="no">{{ $barrier[0] }}</td><td>{{ $barrier[1] }} <span class="sub">{{ $barrier[2] }}</span></td><td>{!! $mark($barrier[3]) !!} {{ $barrier[3] ? 'Yes' : 'No' }}</td><td>{{ collect([$barrier[4], $barrier[5], $barrier[6]])->filter(fn ($item) => filled($item) && $item !== '-')->implode(' | ') ?: '-' }}</td></tr>
        @endforeach
    </tbody></table>

    <div class="section-title">৫. বিকল্প ব্যবস্থা (Alternative Options)</div>
    <table class="doc-table compact"><tbody>
        @foreach ($solutions as $solution)
            <tr><td class="no">{{ $solution[0] }}</td><td class="field">{{ $solution[1] }} <span class="sub">{{ $solution[2] }}</span></td><td class="answer">{!! $mark($solution[3]) !!} {{ $solution[3] ? 'Selected' : 'Not selected' }} @if ($solution[0] === '5.7' && $solution[3]) | {{ $value($caseSummary->other_solution_specify) }} @endif</td></tr>
        @endforeach
        <tr><td></td><td class="field">মন্তব্য <span class="sub">Remarks</span></td><td class="answer">{{ $value($caseSummary->solution_remarks) }}</td></tr>
    </tbody></table>

    <div class="section-title">৬. প্যারালিগ্যাল কর্তৃক গৃহীত পদক্ষেপ (Intervention Taken by Paralegal)</div>
    <table class="doc-table compact"><thead><tr><th class="no">No.</th><th>Intervention</th><th style="width:24%">Details / Destination</th><th style="width:16%">Date</th></tr></thead><tbody>
        @foreach ($paralegalActions as $action)<tr><td class="no">{{ $action[0] }}</td><td>{{ $action[1] }} <span class="sub">{{ $action[2] }}</span></td><td>{{ $value($action[4]) }}</td><td>{{ $date($action[3]) }}</td></tr>@endforeach
    </tbody></table>

    <div class="section-title">৭. জুডিসিয়ারি কর্তৃক গৃহীত পদক্ষেপ (Intervention Taken by Judiciary)</div>
    <table class="doc-table compact"><thead><tr><th class="no">No.</th><th>Intervention</th><th style="width:24%">Details / Destination</th><th style="width:16%">Date</th></tr></thead><tbody>
        @foreach ($judicialActions as $action)<tr><td class="no">{{ $action[0] }}</td><td>{{ $action[1] }} <span class="sub">{{ $action[2] }}</span></td><td>{{ $value($action[4]) }}</td><td>{{ $date($action[3]) }}</td></tr>@endforeach
    </tbody></table>

    <div class="section-title">৮. মামলা নিষ্পত্তি (Case Disposed)</div>
    <table class="doc-table compact"><tbody>
        <tr><td class="no">8.1</td><td class="field">মেডিয়েশনের মাধ্যমে নিষ্পত্তি <span class="sub">Disposed through Mediation</span></td><td class="answer">{!! $mark($caseSummary->disposed_through_mediation) !!} {{ $caseSummary->disposed_through_mediation ? $date($caseSummary->mediation_disposal_date) : 'No' }}</td></tr>
        <tr><td class="no">8.2</td><td class="field">রায়ের মাধ্যমে নিষ্পত্তি <span class="sub">Disposed off by Judgment</span></td><td class="answer">{!! $mark($caseSummary->disposed_by_judgment) !!} {{ $caseSummary->disposed_by_judgment ? $date($caseSummary->judgment_disposal_date) : 'No' }}<br>{{ $value($caseSummary->judgment_details) }}<br>{!! $mark($caseSummary->judgment_written_delivered) !!} Judgment Written and Delivered &nbsp; {!! $mark($caseSummary->decree_pronounced) !!} Decree Pronounced</td></tr>
        <tr><td class="no">8.3</td><td class="field">মামলা খারিজ <span class="sub">Case Dismissed</span></td><td class="answer">{!! $mark($caseSummary->case_dismissed) !!} {{ $caseSummary->case_dismissed ? $date($caseSummary->case_dismissed_date) : 'No' }}</td></tr>
        <tr><td class="no">8.4</td><td class="field">খালাস <span class="sub">Acquittal</span></td><td class="answer">{!! $mark($caseSummary->acquitted) !!} {{ $caseSummary->acquitted ? $date($caseSummary->acquittal_date).' | '.$value($caseSummary->acquittal_reason) : 'No' }}</td></tr>
    </tbody></table>

    <div class="section-title">৯. ফলোআপ (Follow-up)</div>
    <table class="doc-table compact"><thead><tr><th style="width:6%">SL</th><th style="width:15%">Date</th><th>Progress / Action Taken</th><th style="width:15%">Next Date</th><th>Interventions to be Taken</th></tr></thead><tbody>
        @forelse ($caseSummary->followUps as $index => $followUp)
            <tr><td style="text-align:center">{{ $index + 1 }}</td><td>{{ $date($followUp->follow_up_date) }}</td><td>{{ $value($followUp->follow_up_action) }}</td><td>{{ $date($followUp->intervention_to_be_taken_date) }}</td><td>{{ $value($followUp->interventions_to_be_taken) }}</td></tr>
        @empty<tr><td colspan="5" style="text-align:center">No follow-up record.</td></tr>@endforelse
    </tbody></table>

    <div class="section-title">১০. প্রমাণ/সহায়ক নথি (Evidence Attachments)</div>
    <table class="doc-table compact"><thead><tr><th style="width:8%">SL</th><th>File Name</th><th style="width:22%">Uploaded By</th></tr></thead><tbody>
        @forelse ($caseSummary->attachments as $index => $attachment)
            <tr><td style="text-align:center">{{ $index + 1 }}</td><td>{{ $attachment->original_file_name }}</td><td>{{ $attachment->uploader?->full_name ?: ($attachment->uploader?->name ?? '-') }}</td></tr>
        @empty<tr><td colspan="3" style="text-align:center">No evidence attachment.</td></tr>@endforelse
    </tbody></table>

    <table class="signature">
        <tr>
            <td><div class="signature-line">Prepared by<br>{{ $caseSummary->creator?->full_name ?: ($caseSummary->creator?->name ?? '-') }}</div></td>
            <td><div class="signature-line">DPO Verification<br>{{ $caseSummary->dpoVerifier?->full_name ?: ($caseSummary->dpoVerifier?->name ?? 'Pending') }}</div></td>
            <td><div class="signature-line">Date<br>{{ $caseSummary->dpo_verified_at?->format('j M, Y') ?? '-' }}</div></td>
        </tr>
    </table>
</article>
