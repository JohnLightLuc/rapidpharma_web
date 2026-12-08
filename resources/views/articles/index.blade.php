@extends('layouts.app')
@section('title', 'Conseils publiés')
@section('content')
<div class="actions" style="justify-content:flex-end"><a class="btn btn-primary" href="{{ route('articles.create') }}"><span class="ms">add</span>Nouveau conseil</a></div>
<div class="card"><table class="table"><thead><tr><th>Titre</th><th>Type</th><th>Partages</th><th>Statut</th><th></th></tr></thead>
<tbody>@forelse ($articles as $a)<tr><td>{{ $a->title }}</td><td>{{ ucfirst($a->type) }}</td><td>{{ $a->shares }}</td><td>@include('partials.status', ['status' => $a->status])</td><td class="actions"><a class="btn btn-outline" href="{{ route('articles.edit', $a) }}">Modifier</a><form method="POST" action="{{ route('articles.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-danger" onclick="return confirm('Supprimer ?')">Supprimer</button></form></td></tr>@empty<tr><td colspan="5" style="color:var(--rp-muted)">Aucun conseil publié.</td></tr>@endforelse</tbody></table></div>
@endsection
