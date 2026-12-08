@extends('layouts.app')
@section('title', 'Équipe')
@section('content')
<small style="color:var(--rp-muted)">Chaque membre se connecte avec son numéro, sur le web comme sur l'application mobile. Les droits s'appliquent aux deux.</small>
@foreach ($members as $m)
<form class="card" method="POST" action="{{ route('team.update', $m) }}" style="display:flex;flex-direction:column;gap:12px">@csrf @method('PUT')
    <div class="actions" style="align-items:center">
        <span class="ms" style="font-size:30px;color:var(--rp-green-700)">account_circle</span>
        <span style="flex:1"><b>{{ $m->name }}</b> · {{ ucfirst($m->role) }}<br><small>{{ $m->phone }} · dernière connexion {{ $m->last_login_at?->diffForHumans() ?? 'jamais' }} ({{ $m->last_device ?? '—' }})</small></span>
        @unless ($m->isTitulaire())<label><input type="checkbox" name="active" value="1" @checked($m->active)> Actif</label>@endunless
    </div>
    <input type="hidden" name="name" value="{{ $m->name }}"><input type="hidden" name="phone" value="{{ $m->phone }}">
    <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach ($rights as $k => [$l, $i])
            <label class="chip" style="padding-right:12px;opacity:{{ $m->isTitulaire() ? .7 : 1 }}"><input type="checkbox" name="rights[]" value="{{ $k }}" @checked($m->can($k)) @disabled($m->isTitulaire())><span class="ms" style="font-size:16px">{{ $i }}</span>{{ $l }}</label>
        @endforeach
    </div>
    @unless ($m->isTitulaire())<div class="actions"><button class="btn btn-primary">Enregistrer</button></div>@endunless
</form>
@unless ($m->isTitulaire())<form method="POST" action="{{ route('team.destroy', $m) }}" style="margin-top:-10px">@csrf @method('DELETE')<button class="btn btn-danger" onclick="return confirm('Retirer {{ $m->name }} ?')">Retirer de l'équipe</button></form>@endunless
@endforeach
<form class="card" method="POST" action="{{ route('team.store') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
    <b>Ajouter un membre</b>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div class="field"><label>Nom</label><input class="input" name="name" required></div>
        <div class="field"><label>Téléphone (identifiant)</label><input class="input" name="phone" required></div>
        <div class="field"><label>E-mail (facultatif)</label><input class="input" name="email" type="email"></div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px">@foreach ($rights as $k => [$l, $i])<label class="chip" style="padding-right:12px"><input type="checkbox" name="rights[]" value="{{ $k }}" @checked(in_array($k, ['home', 'reply', 'codes', 'retrait']))><span class="ms" style="font-size:16px">{{ $i }}</span>{{ $l }}</label>@endforeach</div>
    <div class="actions"><button class="btn btn-primary"><span class="ms">person_add</span>Ajouter</button></div>
</form>
@endsection
