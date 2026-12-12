@extends('layouts.app')
@section('title', 'Équipe')
@section('content')
@php($titulaire = auth('officine')->user()->isTitulaire())
@php($icons = config('rights'))
<small style="color:var(--rp-muted)">Chaque membre se connecte avec son numéro, sur le web comme sur l'application mobile. Les droits s'appliquent aux deux.@unless ($titulaire) Seul le titulaire peut modifier l'équipe.@endunless</small>
@foreach ($members as $m)
@php($locked = ! $titulaire || $m['role'] === 'titulaire')
<form class="card" method="POST" action="{{ route('team.update', $m['id']) }}" style="display:flex;flex-direction:column;gap:12px">@csrf @method('PUT')
    <div class="actions" style="align-items:center">
        <span class="ms" style="font-size:30px;color:var(--rp-green-700)">account_circle</span>
        <span style="flex:1"><b>{{ $m['name'] }}</b> · {{ $m['role'] === 'titulaire' ? 'Titulaire' : 'Assistant' }}@unless ($m['active']) <span class="pill pill-ko">Désactivé</span>@endunless<br><small>{{ $m['phone'] }}@if ($m['email']) · {{ $m['email'] }}@endif · dernière connexion @jourheure($m['last_login_at'])@if ($m['last_device']) ({{ $m['last_device'] }})@endif</small></span>
        @unless ($locked)<label><input type="checkbox" name="active" value="1" @checked($m['active'])> Actif</label>@endunless
    </div>
    @unless ($locked)
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div class="field"><label>Nom</label><input class="input" name="name" value="{{ $m['name'] }}" required></div>
        <div class="field"><label>Téléphone (identifiant)</label><input class="input" name="phone" value="{{ $m['phone'] }}" required></div>
        <div class="field"><label>E-mail (facultatif)</label><input class="input" type="email" name="email" value="{{ $m['email'] }}"></div>
    </div>
    @endunless
    <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach ($rights as $r)
            <label class="chip" style="padding-right:12px;opacity:{{ $locked ? .7 : 1 }}"><input type="checkbox" name="rights[]" value="{{ $r['key'] }}" @checked(in_array($r['key'], $m['rights'])) @disabled($locked)><span class="ms" style="font-size:16px">{{ $icons[$r['key']][1] ?? 'check' }}</span>{{ $r['label'] }}</label>
        @endforeach
    </div>
    @unless ($locked)<div class="actions"><button class="btn btn-primary">Enregistrer</button></div>@endunless
</form>
@unless ($locked)<form method="POST" action="{{ route('team.destroy', $m['id']) }}" style="margin-top:-10px">@csrf @method('DELETE')<button class="btn btn-danger" onclick="return confirm('Retirer {{ addslashes($m['name']) }} de l\'équipe ?')">Retirer de l'équipe</button></form>@endunless
@endforeach
@if ($titulaire)
<form class="card" method="POST" action="{{ route('team.store') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
    <b>Ajouter un membre</b>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div class="field"><label for="new-name">Nom</label><input class="input" id="new-name" name="name" value="{{ old('name') }}" required></div>
        <div class="field"><label for="new-phone">Mobile (identifiant de connexion)</label><input class="input" id="new-phone" name="phone" inputmode="tel" value="{{ old('phone') }}" required></div>
        <div class="field"><label for="new-email">E-mail (facultatif)</label><input class="input" id="new-email" name="email" type="email" value="{{ old('email') }}"></div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px">@foreach ($rights as $r)<label class="chip" style="padding-right:12px"><input type="checkbox" name="rights[]" value="{{ $r['key'] }}" @checked(in_array($r['key'], old('rights', ['home', 'reply', 'codes', 'retrait'])))><span class="ms" style="font-size:16px">{{ $icons[$r['key']][1] ?? 'check' }}</span>{{ $r['label'] }}</label>@endforeach</div>
    <div class="actions"><button class="btn btn-primary"><span class="ms">person_add</span>Ajouter</button></div>
</form>
@endif
@endsection
