<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCaseSummaryRequest;
use App\Http\Requests\UpdateCaseSummaryRequest;
use App\Models\Act;
use App\Models\CaseSummary;
use App\Models\CaseSummaryAttachment;
use App\Models\Court;
use App\Models\District;
use App\Models\Pngo;
use App\Services\CaseSummaryCentralIdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class CaseSummaryController extends Controller
{
    private const BOOLEAN_FIELDS = [
        'missing_documents', 'absent_witnesses', 'procedural_delays', 'adjournment_by_parties',
        'adjournment_by_court', 'lack_of_lawyer', 'lack_of_prosecutor', 'settled_outside_court',
        'death_of_accused', 'death_of_witness', 'pending_for_argument', 'pending_for_judgment',
        'dismissed_but_pending', 'administrative_issues', 'priority_hearing', 'mediation_settlement',
        'diversion_to_probation', 'withdrawal', 'administrative_followup', 'case_scheduling',
        'other_solution', 'disposed_through_mediation', 'disposed_by_judgment',
        'judgment_written_delivered', 'decree_pronounced', 'case_dismissed', 'acquitted',
    ];

    private const MAIN_FIELDS = [
        'summary_type', 'summary_date', 'court_id', 'case_nature', 'case_number',
        'compoundable_sections', 'non_compoundable_section', 'case_section_comments', 'case_filing_date',
        'offence_subject', 'current_case_status', 'current_case_status_other', 'hearing_count',
        'trial_hearing_count', 'last_hearing_date', 'next_hearing_date', 'accused_status',
        'accused_status_other', 'number_of_witnesses', 'witnesses_examined',
        'missing_documents_other', 'missing_documents_remarks', 'absent_witnesses_type',
        'government_witness_type', 'government_witness_other', 'absent_witness_information',
        'absent_witnesses_remarks', 'procedural_delays_type', 'procedural_delays_other',
        'procedural_delays_remarks', 'adjournment_by_parties_remarks', 'adjournment_by_court_remarks',
        'lack_of_lawyer_remarks', 'lack_of_prosecutor_remarks', 'settled_outside_court_remarks',
        'death_of_accused_remarks', 'death_of_witness_remarks', 'pending_for_argument_remarks',
        'pending_for_judgment_remarks', 'dismissed_but_pending_remarks', 'administrative_issues_specify',
        'administrative_issues_remarks', 'other_solution_specify', 'solution_remarks',
        'collect_case_documents_date', 'communicate_witness_date', 'communicate_parties_date',
        'refer_mediation_date', 'refer_mediation_destination', 'refer_mediation_destination_details',
        'present_judge_date', 'present_judicial_conference_date', 'other_paralegal_intervention_details',
        'other_paralegal_intervention_date', 'judicial_mediation_destination', 'judicial_mediation_details',
        'judicial_mediation_date', 'judiciary_priority_hearing_date', 'judiciary_diversion_to_probation_date',
        'judiciary_withdrawal_date', 'judiciary_administrative_followup_date',
        'judiciary_case_scheduling_date', 'judiciary_other_action_details', 'judiciary_other_action_date',
        'mediation_disposal_date', 'judgment_details', 'judgment_disposal_date', 'case_dismissed_date',
        'acquittal_reason', 'acquittal_date',
    ];

    public function create(): View
    {
        return $this->formView();
    }

    public function dashboard(Request $request): View
    {
        $today = today();
        [$query, $districtId, $districtScope] = $this->cmisScope($request);
        $districts = District::query()
            ->whereIn('id', $districtScope->select('case_summaries.district_id')->distinct())
            ->orderBy('name')->pluck('name', 'id');
        $counts = ['Pending' => 0, 'Pending 5+ years' => 0, 'Disposed' => 0, 'Awaiting DPO verification' => 0];
        $barriers = $this->cmisBarriers();
        $barrierCounts = array_fill_keys(array_values($barriers), 0);
        $stages = [];
        $oldest = [];
        $sections = [];
        $sectionMix = ['Compoundable only' => 0, 'Non-compoundable only' => 0, 'Both' => 0, 'Not recorded' => 0];
        $ageBands = ['Under 1 year' => 0, '1 to under 3 years' => 0, '3 to under 5 years' => 0, '5+ years' => 0, 'Missing or future filing date' => 0];
        $cutoff = $today->copy()->subYearsNoOverflow(5);
        $oneYear = $today->copy()->subYearsNoOverflow(1);
        $threeYears = $today->copy()->subYearsNoOverflow(3);
        $courtBacklog = $this->cmisPending(clone $query)
            ->leftJoin('courts', 'courts.id', '=', 'case_summaries.court_id')
            ->selectRaw('case_summaries.district_id, case_summaries.court_id, courts.name as court_name, COUNT(*) as pending')
            ->selectRaw('SUM(CASE WHEN case_filing_date <= ? THEN 1 ELSE 0 END) as long_pending', [$cutoff->toDateString()])
            ->groupBy('case_summaries.district_id', 'case_summaries.court_id', 'courts.name')
            ->orderByDesc('long_pending')->orderByDesc('pending')->orderBy('case_summaries.district_id')->orderBy('case_summaries.court_id')
            ->simplePaginate(15, ['*'], 'court_page')->withQueryString();

        $columns = array_merge([
            'id', 'central_id', 'case_number', 'district_id', 'court_id', 'status', 'current_case_status', 'last_hearing_date', 'case_filing_date',
            'disposed_through_mediation', 'disposed_by_judgment', 'case_dismissed', 'acquitted', 'compoundable_sections', 'non_compoundable_section',
        ], array_keys($barriers));

        foreach ((clone $query)->select($columns)->lazyById() as $case) {
            $compoundable = !empty($case->compoundable_sections);
            $nonCompoundable = filled($case->non_compoundable_section);
            $sectionClassification = match (true) {
                $compoundable && $nonCompoundable => 'Both',
                $compoundable => 'Compoundable only',
                $nonCompoundable => 'Non-compoundable only',
                default => 'Not recorded',
            };
            $sectionMix[$sectionClassification]++;
            $counts['Awaiting DPO verification'] += (int) ($case->status === CaseSummary::STATUS_SUBMITTED);
            if ($case->disposed_through_mediation || $case->disposed_by_judgment || $case->case_dismissed || $case->acquitted) {
                $counts['Disposed']++;
                continue;
            }
            $counts['Pending']++;
            $filed = $case->case_filing_date;
            $ageBands[match (true) {
                !$filed || $filed > $today => 'Missing or future filing date',
                $filed <= $cutoff => '5+ years',
                $filed <= $threeYears => '3 to under 5 years',
                $filed <= $oneYear => '1 to under 3 years',
                default => 'Under 1 year',
            }]++;
            foreach ($barriers as $field => $label) {
                $barrierCounts[$label] += (int) $case->$field;
            }
            $stage = trim((string) $case->current_case_status) ?: 'Not recorded';
            $stages[$stage] ??= ['cases' => 0, 'dated' => 0, 'days' => 0];
            $stages[$stage]['cases']++;
            if ($case->last_hearing_date && $case->last_hearing_date <= $today) {
                $stages[$stage]['dated']++;
                $stages[$stage]['days'] += (int) $case->last_hearing_date->diffInDays($today);
            }
            if ($case->case_filing_date && $case->case_filing_date <= $cutoff) {
                $counts['Pending 5+ years']++;
                $oldest[] = $case;
                if (count($oldest) > 10) {
                    usort($oldest, fn ($a, $b) => $a->case_filing_date <=> $b->case_filing_date ?: $a->id <=> $b->id);
                    array_pop($oldest);
                }
                foreach (array_unique($case->compoundable_sections ?? []) as $section) {
                    $sections[$section] ??= ['count' => 0, 'oldest' => $case];
                    $sections[$section]['count']++;
                    if ($case->case_filing_date < $sections[$section]['oldest']->case_filing_date) {
                        $sections[$section]['oldest'] = $case;
                    }
                }
            }
        }

        uasort($stages, fn ($a, $b) => $b['cases'] <=> $a['cases']);
        arsort($barrierCounts);
        $oldest = collect($oldest)->sortBy('case_filing_date')->take(10);

        uasort($sections, fn ($a, $b) => $a['oldest']->case_filing_date <=> $b['oldest']->case_filing_date
            ?: $b['count'] <=> $a['count']);
        $sectionCases = new \Illuminate\Database\Eloquent\Collection(array_column($sections, 'oldest'));
        $sectionCases->load('acts');
        (new \Illuminate\Database\Eloquent\Collection($oldest->concat($sectionCases)->all()))->load(['district:id,name', 'court:id,name']);

        $historyVisuals = $this->cmisHistoryVisuals($query, $today, $counts['Pending']);

        return view('dashboard.admin.cmis-dashboard', compact('today', 'counts', 'stages', 'barrierCounts', 'oldest', 'sections', 'sectionMix', 'ageBands', 'districts', 'districtId', 'courtBacklog', 'historyVisuals'));
    }

    private function cmisHistoryVisuals($scope, $today, int $pending): array
    {
        $start = $today->copy()->startOfMonth()->subMonthsNoOverflow(5);
        $scopedIds = (clone $scope)->select('case_summaries.id');
        $events = DB::table('case_summary_events')->whereIn('case_summary_id', $scopedIds)
            ->whereBetween('event_date', [$start->toDateString(), $today->toDateString()]);
        $reasons = (clone $events)->where('type', 'Adjournment')
            ->selectRaw('TRIM(detail) as reason, COUNT(*) as total')->groupByRaw('TRIM(detail)')
            ->orderByDesc('total')->orderBy('reason')->limit(8)->pluck('total', 'reason')->all();
        $hearingDays = (clone $events)->whereIn('type', ['Hearing', 'Adjournment'])
            ->selectRaw("case_summary_id, event_date, MAX(CASE WHEN type = 'Adjournment' THEN 1 ELSE 0 END) as adjourned")
            ->groupBy('case_summary_id', 'event_date');
        $monthly = DB::query()->fromSub($hearingDays, 'hearing_days')
            ->selectRaw("DATE_FORMAT(event_date, '%Y-%m') as month_key, SUM(adjourned) as adjourned, SUM(1 - adjourned) as hearings")
            ->groupBy('month_key')->get()->keyBy('month_key');
        $hearings = $adjournments = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonthsNoOverflow($i);
            $row = $monthly->get($month->format('Y-m'));
            $hearings[$month->format('M Y')] = (int) ($row->hearings ?? 0);
            $adjournments[$month->format('M Y')] = (int) ($row->adjourned ?? 0);
        }

        $latestStage = DB::table('case_summary_events as event')->select('event.id')
            ->whereColumn('event.case_summary_id', 'case_summaries.id')->where('event.type', 'Stage change')
            ->orderByDesc('event.event_date')->orderByDesc('event.id')->limit(1);
        $durations = $this->cmisPending(clone $scope)
            ->select([])
            ->join('case_summary_events as latest', fn ($join) => $join->where('latest.id', '=', $latestStage))
            ->where('latest.event_date', '<=', $today->toDateString())
            ->whereRaw("BINARY TRIM(latest.detail) = BINARY TRIM(CASE WHEN current_case_status = 'Other' THEN COALESCE(NULLIF(current_case_status_other, ''), 'Other') ELSE current_case_status END)")
            ->selectRaw('latest.detail as stage, DATEDIFF(?, latest.event_date) as days, COUNT(*) as total', [$today->toDateString()])
            ->groupBy('latest.detail', 'days')->orderBy('days')->get()->groupBy('stage');
        $medians = [];
        $covered = 0;
        foreach ($durations as $stage => $bins) {
            $total = (int) $bins->sum('total');
            $covered += $total;
            $seen = 0;
            $lower = null;
            foreach ($bins as $bin) {
                $seen += $bin->total;
                if ($seen >= intdiv($total + 1, 2)) {
                    $lower ??= $bin->days;
                }
                if ($seen >= intdiv($total + 2, 2)) {
                    $medians[$stage.' ('.$total.' cases)'] = ($lower + $bin->days) / 2;
                    break;
                }
            }
        }
        arsort($medians);

        return compact('reasons', 'hearings', 'adjournments', 'covered')
            + ['medians' => array_slice($medians, 0, 8, true), 'missing' => $pending - $covered];
    }

    public function dashboardChartCases(Request $request): View
    {
        $filter = $request->validate([
            'chart' => ['required', Rule::in(['mix', 'age', 'barriers'])],
            'category' => ['required', 'string', 'max:80'],
        ]);
        [$query, $districtId] = $this->cmisScope($request);
        $today = today();
        $category = $filter['category'];
        if ($filter['chart'] === 'mix') {
            $flags = [
                'Compoundable only' => [1, 0], 'Non-compoundable only' => [0, 1],
                'Both' => [1, 1], 'Not recorded' => [0, 0],
            ];
            abort_unless(isset($flags[$category]), 404);
            $query->whereRaw("COALESCE(JSON_LENGTH(compoundable_sections) > 0 AND JSON_TYPE(compoundable_sections) = 'ARRAY', 0) = ?", [$flags[$category][0]])
                ->whereRaw("(TRIM(COALESCE(non_compoundable_section, '')) <> '') = ?", [$flags[$category][1]]);
            $heading = 'Recorded Section Mix: '.$category;
        } elseif ($filter['chart'] === 'age') {
            $query = $this->cmisPending($query);
            $date = $today->toDateString();
            $one = $today->copy()->subYearsNoOverflow(1)->toDateString();
            $three = $today->copy()->subYearsNoOverflow(3)->toDateString();
            $five = $today->copy()->subYearsNoOverflow(5)->toDateString();
            match ($category) {
                'Under 1 year' => $query->where('case_filing_date', '>', $one)->where('case_filing_date', '<=', $date),
                '1 to under 3 years' => $query->where('case_filing_date', '>', $three)->where('case_filing_date', '<=', $one),
                '3 to under 5 years' => $query->where('case_filing_date', '>', $five)->where('case_filing_date', '<=', $three),
                '5+ years' => $query->where('case_filing_date', '<=', $five),
                'Missing or future filing date' => $query->where(fn ($q) => $q->whereNull('case_filing_date')->orWhere('case_filing_date', '>', $date)),
                default => abort(404),
            };
            $heading = 'Pending Cases by Age: '.$category;
        } else {
            $field = array_search($category, $this->cmisBarriers(), true);
            abort_if($field === false, 404);
            $query = $this->cmisPending($query)->where($field, true);
            $heading = 'Pending Cases: '.$category;
        }

        $cases = $query->with(['district:id,name', 'court:id,name'])->select('id', 'central_id', 'case_number', 'district_id', 'court_id', 'case_filing_date', 'current_case_status', 'compoundable_sections', 'non_compoundable_section')
            ->orderBy('id')->cursorPaginate(20)->withQueryString();

        return view('dashboard.admin.cmis-section-cases', compact('cases', 'heading', 'today', 'districtId'));
    }

    public function dashboardCourtCases(Request $request): View
    {
        $filters = $request->validate([
            'court_id' => ['required', 'integer', 'min:1'],
            'court_district_id' => ['required', 'integer', 'min:1'],
            'aged' => ['sometimes', 'boolean'],
        ]);
        [$query, $districtId] = $this->cmisScope($request);
        $today = today();
        $query = $this->cmisPending($query)
            ->where('case_summaries.district_id', $filters['court_district_id'])
            ->where('case_summaries.court_id', $filters['court_id']);
        abort_unless((clone $query)->exists(), 404);

        $aged = $request->boolean('aged');
        if ($aged) {
            $query->where('case_filing_date', '<=', $today->copy()->subYearsNoOverflow(5)->toDateString());
        }
        $courtName = DB::table('courts')->where('id', $filters['court_id'])->value('name') ?? 'Court not recorded';
        $heading = $courtName.': '.($aged ? 'Pending Cases Aged 5+ Years' : 'Pending Cases');
        $cases = $query->with(['district:id,name', 'court:id,name'])->select('id', 'central_id', 'case_number', 'district_id', 'court_id', 'case_filing_date', 'current_case_status', 'compoundable_sections', 'non_compoundable_section')
            ->orderBy('case_filing_date')->orderBy('id')->paginate(20)->withQueryString();

        return view('dashboard.admin.cmis-section-cases', compact('cases', 'heading', 'today', 'districtId'));
    }

    public function dashboardSectionCases(Request $request): View
    {
        $section = $request->validate(['section' => ['required', 'string', 'max:20']])['section'];
        $today = today();
        [$query, $districtId] = $this->cmisScope($request);
        $query->where('case_filing_date', '<=', $today->copy()->subYearsNoOverflow(5)->toDateString())
            ->where(function ($query) use ($section) {
                $query->whereJsonContains('compoundable_sections', $section);
                if (ctype_digit($section) && (string) (int) $section === $section) {
                    $query->orWhereJsonContains('compoundable_sections', (int) $section);
                }
            });

        $cases = $this->cmisPending($query)->with(['district:id,name', 'court:id,name'])
            ->select('id', 'central_id', 'case_number', 'district_id', 'court_id', 'case_filing_date', 'current_case_status', 'compoundable_sections', 'non_compoundable_section')
            ->orderBy('case_filing_date')->orderBy('id')->cursorPaginate(20)->withQueryString();

        return view('dashboard.admin.cmis-section-cases', compact('cases', 'section', 'today', 'districtId'));
    }

    private function cmisScope(Request $request): array
    {
        $district = $request->validate(['district_id' => ['nullable', 'integer', 'min:1']])['district_id'] ?? null;
        $user = $request->user();
        $allowed = $user->accessibleDistrictIds();
        abort_if($district !== null && $allowed !== null && !in_array((int) $district, array_map('intval', $allowed), true), 403);

        $query = $user->applyDistrictPngoScope(CaseSummary::query(), 'case_summaries.district_id', 'case_summaries.pngo_id');
        $districtScope = clone $query;
        if ($district !== null) {
            $query->where('case_summaries.district_id', $district);
        }

        return [$query, $district, $districtScope];
    }

    private function cmisBarriers(): array
    {
        return [
            'missing_documents' => 'Missing documents',
            'absent_witnesses' => 'Absent witnesses',
            'procedural_delays' => 'Procedural delays',
            'adjournment_by_parties' => 'Adjournment by parties',
            'adjournment_by_court' => 'Adjournment by court',
            'lack_of_lawyer' => 'Lack of lawyer',
            'lack_of_prosecutor' => 'Lack of prosecutor',
            'pending_for_argument' => 'Pending for argument',
            'pending_for_judgment' => 'Pending for judgment',
            'administrative_issues' => 'Other administrative issues',
        ];
    }

    private function cmisPending($query)
    {
        foreach (['disposed_through_mediation', 'disposed_by_judgment', 'case_dismissed', 'acquitted'] as $field) {
            $query->where(fn ($query) => $query->where($field, false)->orWhereNull($field));
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:125'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'pngo_id' => ['nullable', 'integer', 'exists:pngos,id'],
            'status' => ['nullable', Rule::in([CaseSummary::STATUS_SUBMITTED, CaseSummary::STATUS_DPO_VERIFIED])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $user = $request->user();
        $query = $user->applyDistrictPngoScope(
            CaseSummary::query(),
            'case_summaries.district_id',
            'case_summaries.pngo_id'
        );

        $query->with(['district:id,name', 'pngo:id,name', 'court:id,name', 'creator:id,name,full_name'])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $prefix = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(function ($nested) use ($search, $prefix) {
                    $nested->where('central_id', $search)
                        ->orWhereRaw("case_number LIKE ? ESCAPE '!'", [$prefix]);
                });
            })
            ->when($validated['district_id'] ?? null, fn ($query, $districtId) => $query->where('district_id', $districtId))
            ->when($validated['pngo_id'] ?? null, fn ($query, $pngoId) => $query->where('pngo_id', $pngoId))
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when($validated['from_date'] ?? null, fn ($query, $date) => $query->where('summary_date', '>=', \Illuminate\Support\Carbon::parse($date)->toDateString()))
            ->when($validated['to_date'] ?? null, fn ($query, $date) => $query->where('summary_date', '<=', \Illuminate\Support\Carbon::parse($date)->toDateString()));

        $caseSummaries = $query->latest('summary_date')->latest('id')->cursorPaginate(20)->withQueryString();
        $scope = $this->entryScopeOptions();

        return view('dashboard.admin.case-summary-management', [
            'caseSummaries' => $caseSummaries,
            'districts' => $scope['districts'],
            'pngos' => $scope['pngos'],
        ]);
    }

    public function store(StoreCaseSummaryRequest $request, CaseSummaryCentralIdService $centralIds): RedirectResponse
    {
        $validated = $request->validated();
        $this->authorizeEntryScope((int) $validated['district_id'], (int) $validated['pngo_id']);

        $storedPaths = [];

        try {
            $caseSummary = DB::transaction(function () use ($request, $validated, $centralIds, &$storedPaths) {
                $district = District::findOrFail($validated['district_id']);
                $caseSummary = CaseSummary::create(array_merge(
                    $this->mainPayload($validated),
                    [
                        'central_id' => $centralIds->nextForDistrict($district),
                        'district_id' => $district->id,
                        'pngo_id' => $validated['pngo_id'],
                        'status' => CaseSummary::STATUS_SUBMITTED,
                        'created_by' => $request->user()->id,
                        'submitted_at' => now(),
                    ]
                ));

                $this->replaceParties($caseSummary, $validated);
                $caseSummary->acts()->sync($validated['act_ids']);
                $this->appendFollowUp($caseSummary, $validated, $request->user()->id);
                $this->storeAttachments($request, $caseSummary, $storedPaths);

                return $caseSummary;
            }, 3);
        } catch (\Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            report($exception);

            return back()->withInput()->with('error', 'The case summary could not be saved. Please try again.');
        }

        return redirect()
            ->route('case-summaries.create')
            ->with('success', "Case summary saved successfully. Central ID: {$caseSummary->central_id}");
    }

    public function edit(CaseSummary $caseSummary): View
    {
        $this->authorizeCaseScope($caseSummary);
        $this->authorizeVerifiedEdit($caseSummary);
        $caseSummary->load(['parties', 'acts:id', 'attachments']);

        return $this->formView($caseSummary);
    }

    public function update(
        UpdateCaseSummaryRequest $request,
        CaseSummary $caseSummary
    ): RedirectResponse {
        $this->authorizeCaseScope($caseSummary);
        $this->authorizeVerifiedEdit($caseSummary);
        $validated = $request->validated();
        $stageDate = $request->validate([
            'stage_effective_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ])['stage_effective_date'] ?? null;
        $this->authorizeEntryScope((int) $validated['district_id'], (int) $validated['pngo_id']);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $caseSummary, $validated, $stageDate, &$storedPaths) {
                $caseSummary = CaseSummary::query()->lockForUpdate()->findOrFail($caseSummary->id);
                $this->authorizeCaseScope($caseSummary);
                $this->authorizeVerifiedEdit($caseSummary);
                $caseSummary->fill(array_merge($this->mainPayload($validated), [
                    'district_id' => $validated['district_id'],
                    'pngo_id' => $validated['pngo_id'],
                    'updated_by' => $request->user()->id,
                ]));
                $stageChanged = $caseSummary->isDirty('current_case_status')
                    || ($caseSummary->current_case_status === 'Other' && $caseSummary->isDirty('current_case_status_other'));
                if ($stageChanged && ! $stageDate) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'stage_effective_date' => 'Enter the effective date of the status change.',
                    ]);
                }
                $caseSummary->save();
                if ($stageChanged) {
                    DB::table('case_summary_events')->insert([
                        'case_summary_id' => $caseSummary->id,
                        'type' => 'Stage change',
                        'event_date' => $stageDate,
                        'detail' => $this->historyStage($caseSummary),
                        'recorded_by' => $request->user()->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->replaceParties($caseSummary, $validated);
                $caseSummary->acts()->sync($validated['act_ids']);
                $this->appendFollowUp($caseSummary, $validated, $request->user()->id);
                $this->storeAttachments($request, $caseSummary, $storedPaths);
            }, 3);
        } catch (\Illuminate\Validation\ValidationException | \Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            report($exception);

            return back()->withInput()->with('error', 'The case summary could not be updated. Please try again.');
        }

        return redirect()
            ->route('case-summaries.edit', $caseSummary)
            ->with('success', "Case summary {$caseSummary->central_id} updated successfully.");
    }

    public function verifyByDpo(Request $request, CaseSummary $caseSummary): RedirectResponse
    {
        $this->authorizeCaseScope($caseSummary);

        if ((int) $caseSummary->status !== CaseSummary::STATUS_SUBMITTED) {
            return back()->with('error', 'Only submitted case summaries can be verified by the DPO.');
        }

        $validated = $request->validate([
            'dpo_verification_remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $caseSummary->update([
            'status' => CaseSummary::STATUS_DPO_VERIFIED,
            'dpo_verified_by' => $request->user()->id,
            'dpo_verified_at' => now(),
            'dpo_verification_remarks' => $validated['dpo_verification_remarks'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', "Case summary {$caseSummary->central_id} verified successfully.");
    }

    public function show(CaseSummary $caseSummary): View
    {
        $this->authorizeCaseScope($caseSummary);
        $this->loadCaseSummaryDetails($caseSummary);

        $events = DB::table('case_summary_events')->where('case_summary_id', $caseSummary->id);
        $latestStage = (clone $events)->where('type', 'Stage change')->orderByDesc('event_date')->orderByDesc('id')->first();
        $stageDays = $latestStage && trim($latestStage->detail) === $this->historyStage($caseSummary)
            ? (int) today()->diffInDays(\Illuminate\Support\Carbon::parse($latestStage->event_date), true)
            : null;
        $history = $events->orderByDesc('event_date')->orderByDesc('id')->cursorPaginate(15, ['*'], 'history');

        return view('dashboard.admin.case-summary-view', compact('caseSummary', 'history', 'stageDays'));
    }

    private function historyStage(CaseSummary $caseSummary): string
    {
        return trim((string) ($caseSummary->current_case_status === 'Other'
            ? ($caseSummary->current_case_status_other ?: 'Other')
            : $caseSummary->current_case_status));
    }

    public function recordEvent(Request $request, CaseSummary $caseSummary): RedirectResponse
    {
        $this->authorizeCaseScope($caseSummary);
        $event = $request->validateWithBag('hearingHistory', [
            'type' => ['required', Rule::in(['Stage change', 'Hearing', 'Adjournment'])],
            'event_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'detail' => ['required', 'string', 'max:255'],
            'next_hearing_date' => ['nullable', 'prohibited_if:type,Stage change', 'date_format:Y-m-d', 'after_or_equal:event_date'],
        ]);
        DB::table('case_summary_events')->insert($event + [
            'case_summary_id' => $caseSummary->id,
            'recorded_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('case-summaries.show', $caseSummary)->withFragment('hearing-history')
            ->with('success', 'History event recorded.');
    }

    public function officialForm(CaseSummary $caseSummary): View
    {
        $this->authorizeCaseScope($caseSummary);
        $this->loadCaseSummaryDetails($caseSummary);

        return view('dashboard.admin.case-summary-official-form', compact('caseSummary'));
    }

    public function officialFormPdf(CaseSummary $caseSummary)
    {
        $this->authorizeCaseScope($caseSummary);
        $this->loadCaseSummaryDetails($caseSummary);

        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_top' => 8,
            'margin_bottom' => 9,
            'margin_left' => 8,
            'margin_right' => 8,
            'fontDir' => array_merge($fontDirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'solaimanlipi' => ['R' => 'SolaimanLipi.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'solaimanlipi',
            'tempDir' => $tempDir,
        ]);
        $mpdf->SetTitle('Case Summary - '.$caseSummary->central_id);
        $mpdf->SetAuthor('A2J4W MIS');
        $mpdf->SetAutoPageBreak(true, 9);
        $mpdf->WriteHTML(view('dashboard.admin.case-summary-official-pdf', compact('caseSummary'))->render());

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="case-summary-'.$caseSummary->central_id.'.pdf"',
        ]);
    }

    private function loadCaseSummaryDetails(CaseSummary $caseSummary): void
    {
        $caseSummary->load([
            'district:id,name', 'pngo:id,name', 'court:id,name',
            'creator:id,name,full_name', 'updater:id,name,full_name',
            'dpoVerifier:id,name,full_name', 'acts:id,title,act_number,year',
            'parties', 'followUps.creator:id,name,full_name', 'attachments.uploader:id,name,full_name',
        ]);
    }

    public function addFollowUp(Request $request, CaseSummary $caseSummary): RedirectResponse
    {
        $this->authorizeCaseScope($caseSummary);
        $validated = $request->validate([
            'follow_up_date' => ['nullable', 'date'],
            'follow_up_action' => ['nullable', 'required_with:follow_up_date', 'string'],
            'intervention_to_be_taken_date' => ['nullable', 'date'],
            'interventions_to_be_taken' => ['nullable', 'required_with:intervention_to_be_taken_date', 'string'],
        ]);

        if (! collect($validated)->contains(fn ($value) => filled($value))) {
            return back()->withErrors(['follow_up_date' => 'Please enter progress or an intervention to be taken.']);
        }

        $caseSummary->followUps()->create(array_merge($validated, ['created_by' => $request->user()->id]));

        return back()->with('success', 'Follow-up added successfully without changing earlier records.');
    }

    public function viewAttachment(CaseSummaryAttachment $attachment)
    {
        $attachment->loadMissing('caseSummary');
        $this->authorizeCaseScope($attachment->caseSummary);
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        return Storage::disk('public')->response(
            $attachment->file_path,
            $attachment->original_file_name,
            ['Content-Type' => $attachment->mime_type]
        );
    }

    public function downloadAttachment(CaseSummaryAttachment $attachment)
    {
        $attachment->loadMissing('caseSummary');
        $this->authorizeCaseScope($attachment->caseSummary);
        abort_unless(Storage::disk('public')->exists($attachment->file_path), 404);

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_file_name);
    }

    public function deleteAttachment(CaseSummaryAttachment $attachment): RedirectResponse
    {
        $attachment->loadMissing('caseSummary');
        $this->authorizeCaseScope($attachment->caseSummary);
        $path = $attachment->file_path;
        $attachment->delete();
        Storage::disk('public')->delete($path);

        return back()->with('success', 'Attachment deleted successfully.');
    }

    private function formView(?CaseSummary $caseSummary = null): View
    {
        $scope = $this->entryScopeOptions();
        $districts = $scope['districts'];
        $pngos = $scope['pngos'];
        $courts = Court::with('district:id,name')
            ->whereIn('district_id', $districts->pluck('id'))
            ->orderBy('district_id')
            ->orderBy('name')
            ->get();
        $acts = Act::orderBy('title')->get(['id', 'title', 'act_number', 'year']);
        $initialFormData = $caseSummary ? $this->initialFormData($caseSummary) : [];

        return view('dashboard.admin.case-summary-demo', compact(
            'districts', 'pngos', 'courts', 'acts', 'caseSummary', 'initialFormData'
        ));
    }

    private function entryScopeOptions(): array
    {
        $user = auth()->user();

        if ($user->district_id && $user->pngo_id) {
            $pngos = Pngo::with('district')->whereKey($user->pngo_id)->get();
        } elseif ($user->hasPngoScopes()) {
            $scopePairs = $user->pngoScopes()->get(['district_id', 'pngo_id']);
            $pngos = Pngo::with('district')
                ->whereIn('id', $scopePairs->pluck('pngo_id'))
                ->get()
                ->filter(fn (Pngo $pngo) => $scopePairs->contains(
                    fn ($scope) => (int) $scope->district_id === (int) $pngo->district_id
                        && (int) $scope->pngo_id === (int) $pngo->id
                ))
                ->values();
        } elseif ($user->can('Create Case Summary')) {
            $pngos = Pngo::with('district')->orderBy('name')->get();
        } else {
            abort(403, 'Your account has no district and PNGO scope for case summary entry.');
        }

        abort_if($pngos->isEmpty(), 403, 'No district and PNGO scope is available for your account.');

        return [
            'pngos' => $pngos,
            'districts' => District::whereIn('id', $pngos->pluck('district_id')->unique())
                ->orderBy('name')
                ->get(),
        ];
    }

    private function authorizeEntryScope(int $districtId, int $pngoId): void
    {
        $user = auth()->user();
        $pngo = Pngo::find($pngoId);

        abort_if(! $pngo || (int) $pngo->district_id !== $districtId, 422, 'The selected PNGO is not mapped to the selected district.');

        $allowed = $user->hasPngoScopes()
            ? $user->pngoScopes()->where('district_id', $districtId)->where('pngo_id', $pngoId)->exists()
            : ($user->can('Create Case Summary')
                || ((int) $user->district_id === $districtId && (int) $user->pngo_id === $pngoId));

        abort_unless($allowed, 403);
    }

    private function authorizeCaseScope(CaseSummary $caseSummary): void
    {
        abort_unless(auth()->user()->canAccessDistrictPngo($caseSummary->district_id, $caseSummary->pngo_id), 403);
    }

    private function authorizeVerifiedEdit(CaseSummary $caseSummary): void
    {
        if ((int) $caseSummary->status === CaseSummary::STATUS_DPO_VERIFIED) {
            abort_unless(auth()->user()->hasAnyRole(['Admin', 'Super Admin']), 403, 'Verified case summaries can only be edited by an administrator.');
        }
    }

    private function mainPayload(array $validated): array
    {
        $payload = Arr::only($validated, array_merge(self::MAIN_FIELDS, self::BOOLEAN_FIELDS));
        $payload['missing_document_types'] = $validated['missing_documents_type'] ?? null;

        foreach (self::BOOLEAN_FIELDS as $field) {
            $payload[$field] = ($validated[$field] ?? 'No') === 'Yes';
        }

        return $payload;
    }

    private function replaceParties(CaseSummary $caseSummary, array $validated): void
    {
        $caseSummary->parties()->delete();

        foreach (['complainant', 'defendant'] as $partyType) {
            foreach (array_values($validated[$partyType] ?? []) as $index => $party) {
                $caseSummary->parties()->create(array_merge($party, [
                    'party_type' => $partyType,
                    'sort_order' => $index + 1,
                ]));
            }
        }
    }

    private function appendFollowUp(CaseSummary $caseSummary, array $validated, int $userId): void
    {
        $followUp = Arr::only($validated, [
            'follow_up_date', 'follow_up_action',
            'intervention_to_be_taken_date', 'interventions_to_be_taken',
        ]);

        if (collect($followUp)->contains(fn ($value) => filled($value))) {
            $caseSummary->followUps()->create(array_merge($followUp, ['created_by' => $userId]));
        }
    }

    private function storeAttachments($request, CaseSummary $caseSummary, array &$storedPaths): void
    {
        foreach ($request->file('summary_attachments', []) as $index => $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $directory = 'uploads/case_summaries/' . $caseSummary->district_id . '/' . now()->format('Y/m');
            $fileName = sprintf(
                '%s_%s_%02d_%s.%s',
                Str::slug($caseSummary->central_id),
                now()->format('YmdHisv'),
                $index + 1,
                Str::lower(Str::random(6)),
                $extension
            );
            $path = $file->storeAs($directory, $fileName, 'public');
            $storedPaths[] = $path;

            $caseSummary->attachments()->create([
                'original_file_name' => $file->getClientOriginalName(),
                'stored_file_name' => $fileName,
                'file_path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    private function initialFormData(CaseSummary $caseSummary): array
    {
        $data = $caseSummary->toArray();

        foreach (self::BOOLEAN_FIELDS as $field) {
            $data[$field] = $caseSummary->{$field} ? 'Yes' : 'No';
        }

        $data['missing_documents_type'] = $caseSummary->missing_document_types ?? [];
        $data['act_ids'] = $caseSummary->acts->pluck('id')->all();
        $data['complainant'] = $caseSummary->parties->where('party_type', 'complainant')->values()->all();
        $data['defendant'] = $caseSummary->parties->where('party_type', 'defendant')->values()->all();

        return $data;
    }
}
