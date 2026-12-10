@php
    $compoundable = !empty($case->compoundable_sections);
    $nonCompoundable = filled($case->non_compoundable_section);
    [$label, $tone] = match (true) {
        $compoundable && $nonCompoundable => ['Both', 'background:#e0f2e8;color:#205640'],
        $compoundable => ['Compoundable', 'background:#287052;color:#fff'],
        $nonCompoundable => ['Non-compoundable', 'background:#fff0d1;color:#744510'],
        default => ['Not recorded', 'background:#eff1f3;color:#4b5563'],
    };
@endphp
<span class="d-inline-block rounded px-2 fw-semibold" style="padding-block:3px;{{ $tone }}">{{ $label }}</span>
