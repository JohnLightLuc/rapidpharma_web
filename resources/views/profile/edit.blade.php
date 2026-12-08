@extends('layouts.app')
@section('title', 'Profil de l\'officine')
@section('content')
<div class="actions">@foreach (['agr' => 'Prises en charge', 'infos' => 'Horaires & services', 'contact' => 'Contacts & carte', 'garde' => 'Calendrier de garde'] as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }}</a>@endforeach</div>
@if ($readonly)<div class="flash err"><span class="ms" style="font-size:16px">lock</span> Lecture seule : droit « Profil & garde » non accordé.</div>@endif

@if ($tab === 'agr')
<div class="card" style="display:flex;flex-direction:column;gap:14px">
    <b>Assurances, mutuelles et bons acceptés ({{ $p->organismes->count() }})</b>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
        @foreach ($p->organismes as $o)
            <span class="chip">{{ $o->name }}@if ($o->status === 'new')<span class="pill pill-ok" style="height:18px;font-size:9.5px">NOUVEAU</span>@endif
                @unless ($readonly)<form method="POST" action="{{ route('profile.organismes.remove', $o) }}">@csrf @method('DELETE')<button class="btn" style="height:24px;padding:0 4px;background:none" title="Retirer"><span class="ms" style="font-size:16px">close</span></button></form>@endunless
            </span>
        @endforeach
    </div>
    @unless ($readonly)
    <form method="POST" action="{{ route('profile.organismes.add') }}" class="actions" style="align-items:end">@csrf
        <div class="field" style="flex:1;min-width:240px"><label>Rechercher ou ajouter (enregistré en MAJUSCULES)</label>
            <input class="input" name="name" list="catalog" data-uppercase required style="text-transform:uppercase" autocomplete="off">
            <datalist id="catalog">@foreach ($catalog as $o)<option value="{{ $o->name }}">@endforeach</datalist>
        </div>
        <div class="field"><label>Type (si nouveau)</label><select class="input" name="type"><option value="assurance">Assurance</option><option value="mutuelle">Mutuelle</option><option value="gestionnaire">Gestionnaire</option><option value="bon">Bon</option></select></div>
        <button class="btn btn-primary"><span class="ms">add</span>Ajouter</button>
    </form>
    <small style="color:var(--rp-muted)">Un organisme absent de la liste rejoint le référentiel commun RapidPharma. Chaque modification s'applique aussitôt aux recherches des patients.</small>
    @endunless
</div>
@elseif ($tab === 'infos' || $tab === 'contact')
<form class="card" method="POST" action="{{ route('profile.update') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">@csrf @method('PUT')
    @if ($tab === 'infos')
        @foreach (['lun' => 'Lundi', 'mar' => 'Mardi', 'mer' => 'Mercredi', 'jeu' => 'Jeudi', 'ven' => 'Vendredi', 'sam' => 'Samedi', 'dim' => 'Dimanche'] as $k => $l)
            <div class="field"><label>{{ $l }}</label><input class="input" name="hours[{{ $k }}]" value="{{ $p->hours[$k] ?? '08:00 – 20:00' }}" @disabled($readonly)></div>
        @endforeach
        <div class="field" style="grid-column:1/-1"><label>Services</label><div style="display:flex;flex-wrap:wrap;gap:8px">@foreach (['Parapharmacie', 'Orthopédie', 'Prise de tension', 'Test de glycémie', 'Vaccination', 'Livraison'] as $s)<label class="chip" style="padding-right:12px"><input type="checkbox" name="services[]" value="{{ $s }}" @checked(in_array($s, $p->services ?? [])) @disabled($readonly)>{{ $s }}</label>@endforeach</div></div>
    @else
        <div class="field"><label>Téléphone</label><input class="input" name="phone" value="{{ $p->phone }}" @disabled($readonly)></div>
        <div class="field"><label>E-mail</label><input class="input" name="email" value="{{ $p->email }}" @disabled($readonly)></div>
        <div class="field" style="grid-column:1/-1"><label>Adresse / repère</label><input class="input" name="address" value="{{ $p->address }}" @disabled($readonly)></div>
        <div class="field"><label>Latitude</label><input class="input" name="lat" value="{{ $p->lat }}" @disabled($readonly)></div>
        <div class="field"><label>Longitude</label><input class="input" name="lng" value="{{ $p->lng }}" @disabled($readonly)></div>
    @endif
    @unless ($readonly)<button class="btn btn-primary" style="grid-column:1/-1;justify-self:start">Enregistrer</button>@endunless
</form>
@else
<div class="card"><b>Gardes publiées par RapidPharma</b>
    <table class="table">@forelse ($garde as $g)@foreach ($g->weeks as $w => $ids)@if (in_array($p->id, $ids))<tr><td>{{ \Carbon\Carbon::parse($g->month.'-01')->translatedFormat('F Y') }}</td><td>Semaine {{ $w + 1 }}</td><td><span class="pill pill-info">De garde</span></td></tr>@endif @endforeach @empty<tr><td style="color:var(--rp-muted)">Aucune garde planifiée.</td></tr>@endforelse</table>
    <small style="color:var(--rp-muted)">Le planning est établi par RapidPharma ; contactez le support pour tout échange.</small>
</div>
@endif
@endsection
