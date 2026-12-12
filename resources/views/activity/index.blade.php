@extends('layouts.app')
@section('title', 'Activité')
@section('content')
@php($f = $a['figures'])
@php($tiles = [
    ['codes', 'Codes remis', 'pin', $f['codes']],
    ['requests', 'Requêtes reçues', 'inbox', $f['requests']],
    ['response_rate', 'Taux de réponse', 'percent', $f['response_rate'] === null ? '—' : $f['response_rate'].' %'],
    ['answer_seconds', 'Délai moyen de réponse', 'timer', \App\Api\ApiServiceProvider::duration($f['answer_seconds'])],
    ['responses_all', 'Réponses « tout disponible »', 'task_alt', $f['responses_all'].' / '.$f['responses']],
    ['reservations', 'Patients orientés vers vous', 'directions_walk', $f['reservations']],
    ['pickups', 'Mises de côté retirées', 'inventory_2', $f['pickups']],
    ['fees', 'Part des frais de réservation', 'payments', \App\Api\ApiServiceProvider::money($f['fees'])],
])
<div class="actions">@foreach (\App\Http\Controllers\Officine\ActivityController::PERIODS as $k => $l)<a class="btn {{ $period === $k ? 'btn-primary' : 'btn-outline' }}" href="?period={{ $k }}">{{ $l }}</a>@endforeach</div>
<div class="grid-kpi">@foreach ($tiles as [$key, $label, $icon, $value])
    @php($change = $a['changes'][$key] ?? null)
    <div class="kpi"><span class="l"><span class="ms">{{ $icon }}</span>{{ $label }}</span><span class="v">{{ $value }}</span>
        @if ($change !== null)<small style="color:{{ ($key === 'answer_seconds' ? -$change : $change) >= 0 ? 'var(--rp-green-700)' : '#A8322A' }}">{{ $change > 0 ? '+' : '' }}{{ $change }} % par rapport à la période précédente</small>@endif
    </div>
@endforeach</div>
@php($max = max(1, ...array_column($a['chart'], 'value')))
<div class="card"><b>Requêtes reçues</b>
    <div style="display:flex;align-items:flex-end;gap:4px;height:180px;margin-top:14px" role="img" aria-label="Requêtes reçues sur la période">
        @foreach ($a['chart'] as $point)
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end" title="{{ $point['label'] }} : {{ $point['value'] }}">
                <small>{{ $point['value'] ?: '' }}</small>
                <div style="width:100%;max-width:36px;height:{{ round($point['value'] / $max * 140) }}px;min-height:2px;background:var(--rp-green-700);border-radius:6px 6px 0 0"></div>
                <small style="color:var(--rp-muted);font-size:10.5px;white-space:nowrap">{{ $point['label'] }}</small>
            </div>
        @endforeach
    </div>
</div>
@endsection
