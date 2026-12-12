@extends('layouts.app')
@section('title', 'Conseils publiés')
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l"><span class="ms">visibility</span>Lectures</span><span class="v">{{ $totals['views'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms">favorite</span>Cœurs</span><span class="v">{{ $totals['likes'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms">forum</span>Discussions ouvertes depuis un conseil</span><span class="v">{{ $totals['conversations'] }}</span></div>
</div>
<div class="actions" style="justify-content:space-between">
    <span class="actions">@foreach (['' => 'Tous', 'conseil' => 'Conseils', 'astuce' => 'Astuces'] as $k => $l)<a class="btn {{ ($type ?? '') === $k ? 'btn-primary' : 'btn-outline' }}" href="{{ route('articles.index', array_filter(['type' => $k])) }}">{{ $l }}</a>@endforeach</span>
    <a class="btn btn-primary" href="{{ route('articles.create') }}"><span class="ms">add</span>Nouveau conseil</a>
</div>
<div class="card"><table class="table"><thead><tr><th>Titre</th><th>Type</th><th>Thème</th><th>Lectures</th><th>Cœurs</th><th>Statut</th><th></th></tr></thead>
<tbody>@forelse ($articles as $a)<tr>
    <td>{{ $a['title'] }}<br><small style="color:var(--rp-muted)">{{ $a['author'] }} · @jour($a['published_at'] ?? $a['updated_at'])</small></td><td>{{ ucfirst($a['type']) }}</td><td>{{ $a['theme'] ?? '—' }}</td><td>{{ $a['views'] }}</td><td>{{ $a['likes'] }}</td>
    <td>@include('partials.status', ['status' => $a['status']])</td>
    <td class="actions">
        <a class="btn btn-outline" href="{{ route('articles.edit', $a['id']) }}">Modifier</a>
        @if ($a['status'] === 'draft')<form method="POST" action="{{ route('articles.submit', $a['id']) }}">@csrf<button class="btn btn-outline">Envoyer en relecture</button></form>@endif
        @if (in_array($a['status'], ['review', 'published', 'reported']))<form method="POST" action="{{ route('articles.unpublish', $a['id']) }}">@csrf<button class="btn btn-outline">Retirer</button></form>@endif
        <form method="POST" action="{{ route('articles.destroy', $a['id']) }}">@csrf @method('DELETE')<button class="btn btn-danger" onclick="return confirm('Supprimer ce conseil ?')">Supprimer</button></form>
    </td>
</tr>@empty<tr><td colspan="7" style="color:var(--rp-muted)">Aucun conseil.</td></tr>@endforelse</tbody></table></div>
@endsection
