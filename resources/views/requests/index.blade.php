@extends('layouts.app')
@section('title', 'Requêtes')
@if ($tab === 'pending')@push('head')<meta http-equiv="refresh" content="30">@endpush @endif
@section('content')
<div class="actions">@foreach (\App\Http\Controllers\Officine\RequestController::TABS as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }}@if ($k === 'pending') <span class="pill pill-mute">{{ $pending }}</span>@endif</a>@endforeach</div>
<div class="card"><table class="table">
    <thead><tr><th>Reçue</th><th>Zone</th><th>Mode</th><th>Produits</th><th>Distance</th><th>Prise en charge</th><th>Statut</th><th>Temps restant</th></tr></thead>
    <tbody>@forelse ($requests as $r)<tr>
        <td><a href="{{ route('requests.show', $r['id']) }}">@heure($r['received_at'])</a></td><td>{{ $r['zone'] ?: '—' }}</td><td>{{ ucfirst($r['mode']) }}</td>
        <td>{{ count($r['products']) ?: '—' }}</td><td>{{ $r['distance_km'] }} km</td><td>{{ $r['coverage']['organisme'] ?? '—' }}</td>
        <td>@include('partials.status', ['status' => $r['state']])</td><td>@if (in_array($r['state'], ['new', 'seen']))<span data-deadline="{{ $r['closes_at'] }}"></span>@else — @endif</td>
    </tr>@empty<tr><td colspan="8" style="color:var(--rp-muted)">Aucune requête.</td></tr>@endforelse</tbody>
</table>@include('partials.pager', ['meta' => $meta])</div>
@endsection
