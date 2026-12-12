@extends('layouts.app')
@section('title', 'Tableau de bord')
@push('head')<meta http-equiv="refresh" content="60">@endpush
@section('content')
@php($t = $d['today'])
<div class="grid-kpi">
    <div class="kpi"><span class="l"><span class="ms">pin</span>Codes remis aujourd'hui</span><span class="v">{{ $t['codes'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms">inbox</span>Requêtes reçues aujourd'hui</span><span class="v">{{ $t['requests'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms">timer</span>Délai moyen de réponse</span><span class="v">@duree($t['answer_seconds'])</span></div>
    @if ($d['box'])<a class="kpi" href="{{ route('box.show') }}" style="color:inherit"><span class="l"><span class="ms">recycling</span>Box de collecte</span><span class="v">{{ $d['box']['fill_percent'] }} %</span>@if ($d['box']['alert'])<small style="color:var(--rp-amber)">À vider</small>@endif</a>@endif
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    @if ($requests !== null)
    <div class="card"><div class="actions" style="justify-content:space-between;margin-bottom:10px"><b>Requêtes à traiter ({{ $d['requests'] }})</b><a href="{{ route('requests.index') }}">Tout voir</a></div>
        <table class="table">@forelse ($requests as $r)<tr><td><a href="{{ route('requests.show', $r['id']) }}">{{ $r['zone'] ?: 'Requête' }}</a></td><td>{{ count($r['products']) ?: ucfirst($r['mode']) }}@if (count($r['products'])) produit(s)@endif · {{ $r['distance_km'] }} km</td><td style="text-align:right" data-deadline="{{ $r['closes_at'] }}"></td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune requête en attente.</td></tr>@endforelse</table>
    </div>
    @endif
    @if ($reservations !== null)
    <div class="card"><div class="actions" style="justify-content:space-between;margin-bottom:10px"><b>Mises de côté à confirmer ({{ $d['reservations']['to_confirm'] }}) · à retirer ({{ $d['reservations']['to_pickup'] }})</b><a href="{{ route('reservations.index') }}">Tout voir</a></div>
        <table class="table">@forelse ($reservations as $r)<tr><td><a href="{{ route('reservations.show', $r['id']) }}">{{ $r['pickup_code'] }}</a></td><td>{{ $r['patient'] }}</td><td>@money($r['total_counter'])</td><td style="text-align:right" data-deadline="{{ $r['expires_at'] }}"></td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune mise de côté à confirmer.</td></tr>@endforelse</table>
    </div>
    @endif
    @if ($d['conversations'])
    <a class="card" href="{{ route('conversations.index') }}" style="color:inherit;display:flex;flex-direction:column;gap:6px"><b><span class="ms" style="color:var(--rp-green-700)">forum</span> Discussions</b><span>{{ $d['conversations']['open'] }} ouverte(s) · {{ $d['conversations']['unread'] }} message(s) non lu(s)</span></a>
    @endif
</div>
@if (auth('officine')->user()->can('retrait'))
<form class="card actions" method="POST" action="{{ route('reservations.lookup') }}" style="align-items:end">@csrf
    <div class="field" style="flex:1;min-width:220px"><label for="pickup">Retrait rapide · code présenté par le patient</label><input class="input" id="pickup" name="code" data-uppercase placeholder="Ex. R4K 7PQ" required style="text-transform:uppercase"></div>
    <button class="btn btn-primary"><span class="ms">qr_code_scanner</span>Vérifier le code</button>
</form>
@endif
@endsection
