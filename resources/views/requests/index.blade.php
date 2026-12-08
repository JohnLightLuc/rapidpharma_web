@extends('layouts.app')
@section('title', 'Requêtes')
@section('content')
<div class="actions">@foreach (['todo' => 'À traiter', 'answered' => 'Répondues', 'all' => 'Toutes'] as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }}</a>@endforeach</div>
<div class="card"><table class="table">
    <thead><tr><th>Réf.</th><th>Reçue</th><th>Mode</th><th>Produits</th><th>Distance</th><th>Prise en charge</th><th>Statut</th><th>Temps restant</th></tr></thead>
    <tbody>@forelse ($dispatches as $d)<tr>
        <td><a href="{{ route('requests.show', $d) }}">{{ $d->search->ref }}</a></td><td>{{ $d->created_at->format('H:i') }}</td><td>{{ ucfirst($d->search->mode) }}</td>
        <td>{{ count($d->search->products ?? []) ?: '—' }}</td><td>{{ $d->distance_km }} km</td><td>{{ $d->search->with_coverage ? 'Oui' : '—' }}</td>
        <td>@include('partials.status', ['status' => $d->state])</td><td>{{ in_array($d->state, ['new', 'seen']) ? $d->remaining().' min' : '—' }}</td>
    </tr>@empty<tr><td colspan="8" style="color:var(--rp-muted)">Aucune requête.</td></tr>@endforelse</tbody>
</table>{{ $dispatches->links() }}</div>
@endsection
