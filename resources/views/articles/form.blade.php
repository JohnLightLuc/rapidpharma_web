@extends('layouts.app')
@section('title', $a['id'] ? 'Modifier le conseil' : 'Nouveau conseil')
@section('content')
@if ($a['id'] && in_array($a['status'], ['published', 'reported']))<div class="flash">Cet article est publié : une modification le renvoie en relecture, et les patients ne le voient plus en attendant.</div>@endif
<form class="card" method="POST" action="{{ $a['id'] ? route('articles.update', $a['id']) : route('articles.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;max-width:760px">@csrf @if ($a['id']) @method('PUT') @endif
    <div class="field"><label for="title">Titre (80 caractères au plus)</label><input class="input" id="title" name="title" maxlength="80" value="{{ old('title', $a['title']) }}" required></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        <div class="field"><label for="type">Type</label><select class="input" id="type" name="type"><option value="conseil" @selected(old('type', $a['type']) === 'conseil')>Conseil santé</option><option value="astuce" @selected(old('type', $a['type']) === 'astuce')>Astuce</option></select></div>
        <div class="field"><label for="theme">Thème</label><select class="input" id="theme" name="theme"><option value="">Choisir</option>@foreach ($themes as $t)<option @selected(old('theme', $a['theme']) === $t)>{{ $t }}</option>@endforeach</select></div>
    </div>
    <div class="field"><label for="cover">Image{{ $a['cover_url'] ? ' (remplacer)' : '' }}</label>@if ($a['cover_url'])<img src="{{ $a['cover_url'] }}" alt="Image actuelle" style="max-width:240px;border-radius:12px">@endif<input class="input" type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp" style="padding-top:10px"></div>
    <div class="field"><label for="body">Texte (1 200 caractères au plus)</label><textarea class="input" id="body" name="body" rows="12" maxlength="1200">{{ old('body', $a['body']) }}</textarea></div>
    <small style="color:var(--rp-muted)">Pour l'envoyer en relecture, un conseil a besoin d'une image, d'un thème et d'un texte d'au moins 20 caractères. RapidPharma le relit avant de le montrer aux patients.</small>
    <div class="actions">
        <a class="btn btn-outline" href="{{ route('articles.index') }}">Annuler</a>
        @if ($a['status'] === 'draft' || $a['status'] === 'removed')<button class="btn btn-outline" name="action" value="save">Enregistrer le brouillon</button>@endif
        <button class="btn btn-primary" name="action" value="submit">{{ in_array($a['status'], ['draft', 'removed']) ? 'Envoyer en relecture' : 'Enregistrer et renvoyer en relecture' }}</button>
    </div>
</form>
@endsection
