@extends('layouts.app')
@section('title', 'Mise de côté '.$r['pickup_code'])
@section('content')
@php($payments = \App\Http\Controllers\Officine\ReservationController::PAYMENTS)
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
    <div><small>Statut</small><br>@include('partials.status', ['status' => $r['status']])</div>
    <div><small>Patient</small><br>{{ $r['patient'] }}</div>
    <div><small>Montant à encaisser au comptoir</small><br><b style="font-size:20px">@money($r['total_counter'])</b></div>
    <div><small>Frais de service payé en ligne</small><br>@money($r['fee']), ce n'est pas un acompte · @money($r['fee_pharmacy']) pour la pharmacie @if ($r['refunded']) · rendu au patient @endif</div>
    @if (in_array($r['status'], ['to_confirm', 'to_pickup']))<div><small>Retrait avant</small><br>@jourheure($r['expires_at']) · <b data-deadline="{{ $r['expires_at'] }}"></b></div>@endif
    @if ($r['refusal_reason'])<div><small>Motif du refus</small><br>{{ $r['refusal_reason'] }}</div>@endif
    @if ($r['pickup'])<div><small>Retrait</small><br>@jourheure($r['pickup']['at']) · {{ $r['pickup']['agent'] ?? '—' }} · {{ $payments[$r['pickup']['payment']] ?? $r['pickup']['payment'] }}</div>@endif
    @if ($r['request']['coverage'])<div><small>Prise en charge</small><br>{{ $r['request']['coverage']['organisme'] }}@if ($r['request']['coverage']['voucher_number']) · bon n° {{ $r['request']['coverage']['voucher_number'] }}@endif</div>@endif
</div>
<div class="card"><b>Produits</b><table class="table">@foreach ($r['items'] as $l)<tr><td>{{ $l['n'] }} × {{ $l['q'] }}</td><td style="text-align:right">@money($l['unit_price'] * $l['q'])</td></tr>@endforeach</table>
    @if ($r['request']['id'] && auth('officine')->user()->can('reply'))<small><a href="{{ route('requests.show', $r['request']['id']) }}">Voir la requête d'origine</a></small>@endif
</div>
@if ($r['status'] === 'to_confirm')
<div class="actions">
    <form method="POST" action="{{ route('reservations.confirm', $r['id']) }}">@csrf<button class="btn btn-primary"><span class="ms">inventory_2</span>Produits mis de côté</button></form>
    <form method="POST" action="{{ route('reservations.refuse', $r['id']) }}" class="actions">@csrf<input class="input" name="reason" placeholder="Motif du refus, transmis au patient" required maxlength="200" style="width:280px" aria-label="Motif du refus"><button class="btn btn-danger">Refuser</button></form>
</div>
@elseif ($r['status'] === 'to_pickup')
<form class="card" method="POST" action="{{ route('reservations.pickup') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
    <b>Remise des produits</b>
    <input type="hidden" name="code" value="{{ $r['pickup_code'] }}">
    <div class="field" style="max-width:320px"><label for="counter_payment">Paiement au comptoir</label><select class="input" id="counter_payment" name="counter_payment" required><option value="">Choisir</option>@foreach ($payments as $k => $l)<option value="{{ $k }}" @selected(old('counter_payment') === $k)>{{ $l }}</option>@endforeach</select></div>
    <label style="display:flex;gap:8px"><input type="checkbox" name="prescription_checked" value="1" required> J'ai vérifié l'ordonnance originale.</label>
    <button class="btn btn-primary" style="align-self:flex-start"><span class="ms">check_circle</span>Valider le retrait · @money($r['total_counter']) encaissés</button>
</form>
@endif
@endsection
