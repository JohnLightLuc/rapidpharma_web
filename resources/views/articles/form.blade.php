@extends('layouts.app')
@section('title', $a->exists ? 'Modifier le conseil' : 'Nouveau conseil')
@section('content')
<form class="card" method="POST" action="{{ $a->exists ? route('articles.update', $a) : route('articles.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;max-width:760px">@csrf @if ($a->exists) @method('PUT') @endif
    <div class="field"><label>Titre</label><input class="input" name="title" value="{{ old('title', $a->title) }}" required></div>
    <div class="field"><label>Type</label><select class="input" name="type"><option value="conseil" @selected($a->type === 'conseil')>Conseil santé</option><option value="astuce" @selected($a->type === 'astuce')>Astuce</option></select></div>
    <div class="field"><label>Image de couverture (facultatif)</label><input class="input" type="file" name="cover" accept="image/*" style="padding-top:10px"></div>
    <div class="field"><label>Contenu</label><textarea class="input" name="body" rows="12" required>{{ old('body', $a->body) }}</textarea></div>
    <small style="color:var(--rp-muted)">Chaque publication est relue par RapidPharma avant d'être visible des patients.</small>
    <div class="actions"><a class="btn btn-outline" href="{{ route('articles.index') }}">Annuler</a><button class="btn btn-primary">Envoyer en relecture</button></div>
</form>
@endsection
