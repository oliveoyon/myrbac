<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$records = App\Models\CaseSummary::with(['parties', 'acts', 'followUps'])->get();
$ranked = $records->sortByDesc(fn ($case) => count(array_filter($case->getAttributes())) + $case->parties->count() * 3 + $case->followUps->count() * 3);
$selected = $ranked->unique('summary_type')->concat($ranked)->unique('id')->take(3)->values();
$real = in_array('--real', $argv, true);
$samples = $selected->map(function ($case, $i) use ($real) {
    $data = $case->attributesToArray();
    if (! $real) {
        foreach ($data as $key => $value) {
            if (is_string($value) && !preg_match('/(_date|_type|_status|_nature|_destination)$/', $key)) {
                $data[$key] = 'Sample detail';
            }
        }
        $data['case_number'] = 'DEMO-'.($i + 1);
    }
    $data['act_ids'] = $case->acts->modelKeys();
    $data['missing_documents_type'] = $case->missing_document_types;
    $data['parties'] = $case->parties->map(fn ($party, $n) => $real
        ? ['side' => $party->party_type] + $party->attributesToArray()
        : [
        'side' => $party->party_type,
        'name' => 'Sample party '.($n + 1),
        'sex' => $party->sex,
        'representation' => $party->representation,
    ]);
    $data['followUps'] = $case->followUps->map(fn ($row) => [
        'follow_up_date' => $row->follow_up_date?->format('Y-m-d'),
        'follow_up_action' => $real ? $row->follow_up_action : ($row->follow_up_action ? 'Sample action taken' : null),
        'intervention_to_be_taken_date' => $row->intervention_to_be_taken_date?->format('Y-m-d'),
        'interventions_to_be_taken' => $real ? $row->interventions_to_be_taken : ($row->interventions_to_be_taken ? 'Sample planned action' : null),
    ]);
    return $data;
});
echo json_encode($samples, JSON_THROW_ON_ERROR);
