@extends('layouts.app')
@section('title', 'Conseils publiés')
@section('content')
@use('App\Api\Ui')
@php($me = auth('officine')->user())
@php($statuses = [
    'published' => ['Publié', 'var(--g7)', '#fff'], 'draft' => ['Brouillon', 'var(--amb-bg)', 'var(--amb)'],
    'review' => ['En relecture', 'var(--blue-bg)', 'var(--blue)'], 'removed' => ['Retiré', '#fff', 'var(--mut)'], 'reported' => ['Signalé', 'var(--red-bg)', 'var(--red)'],
])
@include('partials.phead', ['icon' => 'article', 'title' => 'Publier des conseils et astuces', 'text' => 'Vos articles sont visibles des patients avec votre nom et celui de l\'officine.',
    'steps' => ['Rédiger', 'Choisir type et thème', 'Publier'], 'cta' => ['Rédiger un article', route('articles.create', array_filter(['type' => $type]))]])
<div class="arts-bar">
    <div class="seg fit">
        <a href="{{ route('articles.index') }}" @class(['on' => ! $type])>Tout</a>
        <a href="{{ route('articles.index', ['type' => 'conseil']) }}" @class(['on' => $type === 'conseil'])>Conseils</a>
        <a href="{{ route('articles.index', ['type' => 'astuce']) }}" @class(['on' => $type === 'astuce'])>Astuces</a>
    </div>
    <span class="grow"></span>
    @php($tots = [
        ['visibility', Ui::count($totals['views'], true), 'Vues', 'gr'],
        ['forum', Ui::count($totals['conversations'], true), 'Discussions liées', 'bl'],
        ['favorite', Ui::count($totals['likes'], true), 'Cœurs', 'rd'],
        ['share', Ui::count(array_sum(array_column($articles, 'shares')), true), 'Partages', 'gy'],
    ])
    @foreach ($tots as [$icon, $value, $label, $tone])
        <div class="tot"><span class="ico {{ $tone }}"><span class="ms">{{ $icon }}</span></span><div><b>{{ $value }}</b><span>{{ $label }}</span></div></div>
    @endforeach
</div>
<div class="arts">
    @forelse ($articles as $a)
        @php($st = $statuses[$a['status']] ?? $statuses['draft'])
        <a class="art" href="{{ route('articles.edit', $a['id']) }}">
            <div class="art-img" @if ($a['cover_url']) style="background-image:url('{{ $a['cover_url'] }}')" @endif>
                @unless ($a['cover_url'])<span class="ms">image</span>@endunless
                <span class="tl" style="{{ $a['type'] === 'astuce' ? 'background:var(--or);color:var(--ink)' : 'background:var(--g9);color:#fff' }}">{{ $a['type'] === 'astuce' ? 'Astuce' : 'Conseil' }}</span>
                <span class="tr" style="background:{{ $st[1] }};color:{{ $st[2] }}">{{ $st[0] }}</span>
            </div>
            <div class="art-body">
                @if ($a['theme'])<em>{{ $a['theme'] }}</em>@endif
                <b>{{ $a['title'] }}</b>
                <small>{{ Ui::day($a['published_at'] ?? $a['updated_at'], true) }} · {{ $a['author'] }} · {{ $a['pharmacy']['name'] }}</small>
                <div class="art-stats">
                    <span><span class="ms">visibility</span>{{ $a['views'] }}</span>
                    <span><span class="ms">forum</span>{{ $a['conversations'] }}</span>
                    <span style="color:var(--red)"><span class="ms fill">favorite</span>{{ $a['likes'] }}</span>
                    <span><span class="ms">share</span>{{ $a['shares'] }}</span>
                </div>
            </div>
        </a>
    @empty
        <div class="empty" style="grid-column:1/-1">Aucun article pour l'instant. Rédigez votre premier conseil pour les patients.</div>
    @endforelse
</div>

@if ($editing)
@php($e = $editing)
@php($locked = in_array($e['status'], ['review'], true))
@push('modals')
<div class="modal-wrap" id="editor" data-modal data-back="{{ route('articles.index', array_filter(['type' => $type])) }}">
    <div class="modal-bg" data-close></div>
    <form class="modal" method="POST" action="{{ $e['id'] ? route('articles.update', $e['id']) : route('articles.store') }}" enctype="multipart/form-data">@csrf @if ($e['id']) @method('PUT') @endif
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>{{ $e['id'] ? 'Modifier l\'article' : 'Nouvel article' }}</h2>
        @if (in_array($e['status'], ['published', 'reported'], true))
            <div class="note" style="align-items:center"><span class="ms">info</span><span>Cet article est publié : une modification le renvoie en relecture, et les patients ne le voient plus en attendant.</span></div>
        @elseif ($locked)
            <div class="note" style="align-items:center"><span class="ms">hourglass_top</span><span>En relecture chez RapidPharma. Il paraîtra dès sa validation.</span></div>
        @endif
        <label class="cover-drop" @if ($e['cover_url']) style="background-image:url('{{ $e['cover_url'] }}')" @endif>
            <input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" hidden data-cover>
            <span data-cover-label class="row" style="gap:6px">@unless ($e['cover_url'])<span class="ms">add_photo_alternate</span>Ajouter une image de couverture @endunless</span>
        </label>
        <div class="row" style="gap:8px">
            <label class="choice"><input type="radio" name="type" value="conseil" @checked(old('type', $e['type']) === 'conseil')><span>Conseil</span></label>
            <label class="choice"><input type="radio" name="type" value="astuce" @checked(old('type', $e['type']) === 'astuce')><span>Astuce</span></label>
        </div>
        <div class="chips">
            @foreach ($themes as $t)
                <label class="choice pill"><input type="radio" name="theme" value="{{ $t }}" @checked(old('theme', $e['theme']) === $t)><span>{{ $t }}</span></label>
            @endforeach
        </div>
        <input class="input" name="title" maxlength="80" value="{{ old('title', $e['title']) }}" placeholder="Titre" required aria-label="Titre">
        <textarea class="input" name="body" rows="6" maxlength="1200" placeholder="Description du conseil…" aria-label="Description">{{ old('body', $e['body']) }}</textarea>
        <span class="muted small">Publié par {{ $e['author'] ?? $me->name }} · {{ $me->pharmacy['name'] }} · relu par RapidPharma avant parution.</span>
        <div class="row2">
            <button class="btn line lg" name="action" value="save">Brouillon</button>
            <button class="btn lg" name="action" value="submit">Publier</button>
        </div>
        @if ($e['id'])
            <div class="row" style="justify-content:center;gap:16px">
                @if ($e['status'] === 'published')<button class="link" style="color:var(--mut)" form="unpublish-form">Retirer de la publication</button>@endif
                <button class="link" style="color:var(--red)" form="delete-form" onclick="return confirm('Supprimer cet article ?')">Supprimer</button>
            </div>
        @endif
    </form>
    @if ($e['id'])
        <form id="unpublish-form" method="POST" action="{{ route('articles.unpublish', $e['id']) }}">@csrf</form>
        <form id="delete-form" method="POST" action="{{ route('articles.destroy', $e['id']) }}">@csrf @method('DELETE')</form>
    @endif
</div>
@endpush
@endif
@endsection
