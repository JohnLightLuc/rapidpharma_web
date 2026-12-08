@extends('layouts.app')
@section('title', 'Mises de côté')
@section('content')
<div class="actions">@foreach (['to_confirm' => 'À confirmer', 'to_pickup' => 'À retirer', 'picked' => 'Retirées', 'expired' => 'Expirées'] as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }} <span class="pill pill-mute">{{ $counts[$k] ?? 0 }}</span></a>@endforeach</div>
<div class="card"><table class="table">
    <thead><tr><th>Code retrait</th><th>Patient</th><th>À encaisser</th><th>Frais de service</th><th>Retrait avant</th><th>Temps restant</th></tr></thead>
    <tbody>@forelse ($reservations as $r)<tr>
        <td><a href="{{ route('reservations.show', $r) }}"><b>{{ $r->pickup_code }}</b></a></td><td>{{ $r->client->prenoms }} {{ mb_substr($r->client->nom, 0, 1) }}.</td>
        <td>{{ number_format($r->total_counter, 0, ',', ' ') }} F</td><td>{{ $r->fee }} F <small>(dont {{ $r->fee_pharmacy }} F pour vous)</small></td>
        <td>{{ $r->expires_at->format('d/m H:i') }}</td><td data-deadline="{{ $r->expires_at->toIso8601String() }}"></td>
    </tr>@empty<tr><td colspan="6" style="color:var(--rp-muted)">Aucune mise de côté ici.</td></tr>@endforelse</tbody>
</table>{{ $reservations->links() }}</div>
@endsection
