@extends('layouts.app')
@section('title', 'Mise de côté '.$r->pickup_code)
@section('content')
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
    <div><small>Statut</small><br>@include('partials.status', ['status' => $r->status])</div>
    <div><small>Patient</small><br>{{ $r->client->prenoms }} {{ $r->client->nom }} · {{ $r->client->public_id }}</div>
    <div><small>Montant à encaisser au comptoir</small><br><b style="font-size:20px">{{ number_format($r->total_counter, 0, ',', ' ') }} F</b></div>
    <div><small>Frais de service payé en ligne</small><br>{{ $r->fee }} F, non remboursable · {{ $r->fee_pharmacy }} F reversés à l'officine</div>
    <div><small>Retrait avant</small><br>{{ $r->expires_at->format('d/m/Y H:i') }} · <b data-deadline="{{ $r->expires_at->toIso8601String() }}"></b></div>
</div>
<div class="card"><b>Produits</b><table class="table">@foreach (optional($r->search->responses()->find($r->search_response_id))->lines ?? [] as $l)@if ($l['available'])<tr><td>{{ $l['n'] }} × {{ $l['q'] }}</td><td style="text-align:right">{{ number_format($l['unit_price'] * $l['q'], 0, ',', ' ') }} F</td></tr>@endif @endforeach</table></div>
@if ($r->status === 'to_confirm')
<div class="actions">
    <form method="POST" action="{{ route('reservations.confirm', $r) }}">@csrf<button class="btn btn-primary"><span class="ms">inventory_2</span>Produits mis de côté</button></form>
    <form method="POST" action="{{ route('reservations.refuse', $r) }}" class="actions">@csrf<input class="input" name="reason" placeholder="Motif du refus" required style="width:240px"><button class="btn btn-danger">Refuser</button></form>
</div>
@endif
@endsection
