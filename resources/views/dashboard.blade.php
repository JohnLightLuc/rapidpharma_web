@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
<div class="grid-kpi">@foreach ($kpis as [$l, $v, $i])<div class="kpi"><span class="l"><span class="ms">{{ $i }}</span>{{ $l }}</span><span class="v">{{ $v }}</span></div>@endforeach</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    <div class="card"><div class="actions" style="justify-content:space-between;margin-bottom:10px"><b>Requêtes à traiter</b><a href="{{ route('requests.index') }}">Tout voir</a></div>
        <table class="table">@forelse ($pending as $d)<tr><td><a href="{{ route('requests.show', $d) }}">{{ $d->search->ref }}</a></td><td>{{ count($d->search->products ?? []) }} produit(s) · {{ $d->distance_km }} km</td><td style="text-align:right">{{ $d->remaining() }} min</td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune requête en attente.</td></tr>@endforelse</table>
    </div>
    <div class="card"><div class="actions" style="justify-content:space-between;margin-bottom:10px"><b>Mises de côté en cours</b><a href="{{ route('reservations.index') }}">Tout voir</a></div>
        <table class="table">@forelse ($toPickup as $r)<tr><td><a href="{{ route('reservations.show', $r) }}">{{ $r->pickup_code }}</a></td><td>{{ $r->client->prenoms }}</td><td>@include('partials.status', ['status' => $r->status])</td><td style="text-align:right" data-deadline="{{ $r->expires_at->toIso8601String() }}"></td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune mise de côté en cours.</td></tr>@endforelse</table>
    </div>
    @if ($box)
    @php($pct = $box->fillPercent())
    <a class="card" href="{{ route('box.show') }}" style="color:inherit;display:flex;flex-direction:column;gap:8px"><b><span class="ms" style="color:var(--rp-green-700)">recycling</span> Box de collecte {{ $box->code }}</b><div class="gauge {{ $pct >= 85 ? 'warn' : '' }}"><span style="width:{{ $pct }}%"></span></div><small>{{ $pct }} % rempli @if ($pct >= 85) · à vider @endif</small></a>
    @endif
</div>
<form class="card actions" method="POST" action="{{ route('reservations.pickup') }}" style="align-items:end">@csrf
    <div class="field" style="flex:1;min-width:220px"><label>Retrait rapide · code présenté par le patient</label><input class="input" name="pickup_code" data-uppercase placeholder="Ex. R4K 7PQ" style="text-transform:uppercase"></div>
    <button class="btn btn-primary"><span class="ms">qr_code_scanner</span>Valider le retrait</button>
</form>
@endsection
