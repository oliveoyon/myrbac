@php
    $age = $filed->diff($today);
    $tone = match (true) {
        $age->y >= 15 => 'background:#a62732;color:#fff;border-color:#a62732',
        $age->y >= 10 => 'background:#fff0d1;color:#744510;border-color:#edd29b',
        $age->y >= 5 => 'background:#f3eaf3;color:#64385f;border-color:#e5cfe3',
        default => '',
    };
@endphp
<strong @class(['rounded px-2 d-inline-block' => $tone !== '']) @if ($tone !== '') style="padding-block:3px;border:1px solid;{{ $tone }}" @endif>{{ $age->format('%yY-%mM-%dD') }}</strong>
<small class="d-block text-muted">{{ number_format((int) $filed->diffInDays($today)) }} days</small>
