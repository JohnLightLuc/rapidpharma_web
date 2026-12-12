@extends('layouts.app')
@section('title', 'Mises de côté')
@section('content')
@unless ($enabled)<div class="flash err">Les nouvelles réservations sont suspendues par RapidPharma. Les mises de côté en cours continuent.</div>@endunless
<div class="actions">@foreach (\App\Http\Controllers\Officine\ReservationController::TABS as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }} <span class="pill pill-mute">{{ $counts[$k] ?? 0 }}</span></a>@endforeach</div>
<form class="card actions" method="POST" action="{{ route('reservations.lookup') }}" style="align-items:end">@csrf
    <div class="field" style="flex:1;min-width:220px"><label for="pickup">Retrait · code présenté par le patient</label><input class="input" id="pickup" name="code" data-uppercase placeholder="Ex. R4K 7PQ" required style="text-transform:uppercase"></div>
    <button class="btn btn-primary"><span class="ms">qr_code_scanner</span>Vérifier le code</button>
</form>
<div class="card"><table class="table">
    <thead><tr><th>Code retrait</th><th>Patient</th><th>À encaisser</th><th>Frais de service</th><th>Statut</th><th>{{ in_array($tab, ['to_confirm', 'to_pickup']) ? 'Temps restant' : 'Date' }}</th></tr></thead>
    <tbody>@forelse ($reservations as $r)<tr>
        <td><a href="{{ route('reservations.show', $r['id']) }}"><b>{{ $r['pickup_code'] }}</b></a></td><td>{{ $r['patient'] }}</td>
        <td>@money($r['total_counter'])</td><td>@money($r['fee']) <small>(dont @money($r['fee_pharmacy']) pour vous)</small></td>
        <td>@include('partials.status', ['status' => $r['status']])</td>
        <td>@if (in_array($r['status'], ['to_confirm', 'to_pickup']))<span data-deadline="{{ $r['expires_at'] }}"></span>@else @jourheure($r['pickup']['at'] ?? $r['refused_at'] ?? $r['expires_at']) @endif</td>
    </tr>@empty<tr><td colspan="6" style="color:var(--rp-muted)">Aucune mise de côté ici.</td></tr>@endforelse</tbody>
</table>@include('partials.pager', ['meta' => $meta])</div>
@endsection
