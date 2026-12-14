@extends('layouts.app')
@section('title', 'Équipe')
@section('content')
@use('App\Api\Ui')
@php($me = auth('officine')->user())
@php($boss = $me->isTitulaire())
@php($icons = collect(config('rights'))->map(fn ($r) => $r[1]))
@include('partials.phead', ['icon' => 'group', 'title' => 'Gérer l\'équipe', 'text' => 'Ajoutez des assistants et réglez leurs droits. Toutes les actions sont tracées.',
    'steps' => ['Ajouter', 'Régler les droits'], 'cta' => $boss ? ['Ajouter un assistant', null, 'data-open="add-member"'] : null])
@unless ($boss)
    <div class="note lock"><span class="ms">lock</span>Seul le titulaire peut modifier l'équipe.</div>
@endunless
@foreach ($members as $m)
    @php($tit = $m['role'] === 'titulaire')
    @php($editable = $boss && ! $tit)
    @php($on = $tit ? array_column($rights, 'key') : $m['rights'])
    <div @class(['member', 'off' => ! $m['active']])>
        <form method="POST" action="{{ route('team.update', $m['id']) }}" class="col" style="gap:12px" @if ($editable) data-member @endif>@csrf @method('PUT')
            <input type="hidden" name="name" value="{{ $m['name'] }}"><input type="hidden" name="phone" value="{{ $m['phone'] }}"><input type="hidden" name="email" value="{{ $m['email'] }}">
            <input type="hidden" name="active" value="{{ $m['active'] ? 1 : 0 }}">
            <div class="member-head">
                <span @class(['av', $tit ? 't' : ($m['active'] ? 'a' : 'off')]) style="width:44px;height:44px;font-size:15px">{{ Ui::initials($m['name']) }}</span>
                <div class="tx">
                    <b>{{ $m['name'] }}<span class="tag tiny {{ $m['active'] ? 'ok' : 'mute' }}">{{ $m['active'] ? 'Actif' : 'Désactivé' }}</span></b>
                    <span><span class="flag sm"><i></i></span>+225 {{ Ui::phone($m['phone']) }}@if ($m['last_login_at']) · connecté {{ Ui::ago($m['last_login_at']) }}@endif</span>
                </div>
                @if ($tit)
                    <span class="role-fixed">Titulaire</span>
                @elseif ($editable)
                    <select class="role-select" name="job_title" aria-label="Fonction">
                        @foreach (array_unique(array_filter([...$jobTitles, $m['job_title']])) as $title)
                            <option @selected(($m['job_title'] ?? 'Assistant') === $title)>{{ $title }}</option>
                        @endforeach
                    </select>
                    <button type="submit" form="toggle-{{ $m['id'] }}" @class(['pill-btn', 'go' => ! $m['active']])><span class="ms">{{ $m['active'] ? 'person_off' : 'person_check' }}</span>{{ $m['active'] ? 'Désactiver' : 'Réactiver' }}</button>
                    <button type="button" class="icon-btn" data-open="delete-{{ $m['id'] }}" title="Supprimer" aria-label="Supprimer {{ $m['name'] }}"><span class="ms">delete</span></button>
                @else
                    <span class="role-fixed">{{ Ui::role($m) }}</span>
                @endif
            </div>
            <div class="row"><span class="grow" style="font:600 13px var(--font)">Accès aux menus <span class="muted" style="font-weight:400" data-rcount>· {{ count($on) }} / {{ count($rights) }} menus</span></span>
                @if ($editable)<button type="button" class="link" data-all>Tout cocher</button>@endif</div>
            <div class="rights">
                @foreach ($rights as $r)
                    <label class="right"><input type="checkbox" name="rights[]" value="{{ $r['key'] }}" @checked(in_array($r['key'], $on, true)) @disabled(! $editable)>
                        <span><span class="ms ck">{{ in_array($r['key'], $on, true) ? 'check_box' : 'check_box_outline_blank' }}</span><span class="ms">{{ $icons[$r['key']] ?? 'apps' }}</span><em>{{ $r['label'] }}</em></span></label>
                @endforeach
            </div>
            @if ($editable)
                <div class="unsaved"><span class="ms" style="color:var(--amb)">edit_note</span><span class="grow" style="font:500 13px var(--font)">Modifications non enregistrées</span>
                    <button type="button" class="btn sm line" data-cancel>Annuler</button><button class="btn sm">Valider les modifications</button></div>
            @endif
        </form>
        @if ($editable)
            <form id="toggle-{{ $m['id'] }}" method="POST" action="{{ route('team.update', $m['id']) }}" hidden>@csrf @method('PUT')
                <input type="hidden" name="name" value="{{ $m['name'] }}"><input type="hidden" name="phone" value="{{ $m['phone'] }}"><input type="hidden" name="email" value="{{ $m['email'] }}">
                <input type="hidden" name="job_title" value="{{ $m['job_title'] }}"><input type="hidden" name="active" value="{{ $m['active'] ? 0 : 1 }}">
                @foreach ($m['rights'] as $key)<input type="hidden" name="rights[]" value="{{ $key }}">@endforeach
            </form>
            @push('modals')
            <div class="modal-wrap" id="delete-{{ $m['id'] }}" hidden data-modal>
                <div class="modal-bg" data-close></div>
                <form class="modal" method="POST" action="{{ route('team.destroy', $m['id']) }}" style="width:min(440px,calc(100vw - 24px))">@csrf @method('DELETE')
                    <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
                    <h2>Supprimer {{ $m['name'] }} ?</h2>
                    <span class="muted" style="font-size:13px">Son accès est retiré immédiatement. Son historique d'actions reste conservé et tracé (RG-11). Pour une absence temporaire, préférez « Désactiver ».</span>
                    <div class="row2"><button type="button" class="btn line" data-close>Annuler</button><button class="btn danger">Supprimer</button></div>
                </form>
            </div>
            @endpush
        @endif
    </div>
@endforeach

@if ($boss)
@push('modals')
<div class="modal-wrap" id="add-member" @unless ($errors->hasAny(['name', 'phone', 'email'])) hidden @endunless data-modal>
    <div class="modal-bg" data-close></div>
    <form class="modal" method="POST" action="{{ route('team.store') }}" style="width:min(480px,calc(100vw - 24px))">@csrf
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Nouvel assistant</h2>
        <input class="input" name="name" value="{{ old('name') }}" placeholder="Nom et prénoms" required aria-label="Nom et prénoms">
        <div class="tel"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input" name="phone" value="{{ old('phone') }}" inputmode="tel" placeholder="07 00 00 00 00" required aria-label="Téléphone"></div>
        <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="E-mail · facultatif" aria-label="E-mail">
        <select class="input" name="job_title" aria-label="Fonction">@foreach ($jobTitles as $title)<option @selected(old('job_title', 'Assistant') === $title)>{{ $title }}</option>@endforeach</select>
        <div class="chips">
            @foreach ($rights as $r)
                @php($pre = in_array($r['key'], old('rights', ['home', 'reply', 'codes']), true))
                <button type="button" @class(['chip', 'on' => $pre]) data-rights-pick><input type="checkbox" name="rights[]" value="{{ $r['key'] }}" @checked($pre) hidden>{{ $r['label'] }}</button>
            @endforeach
        </div>
        <span class="muted small">Il se connecte avec son numéro, sur le web et l'application mobile.</span>
        <button class="btn lg">Créer le compte</button>
    </form>
</div>
@endpush
@endif
@endsection
