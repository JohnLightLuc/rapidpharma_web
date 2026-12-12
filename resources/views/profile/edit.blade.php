@extends('layouts.app')
@section('title', 'Profil de la pharmacie')
@section('content')
@php($C = \App\Http\Controllers\Officine\ProfileController::class)
<div class="actions">@foreach ($C::TABS as $k => $l)<a class="btn {{ $tab === $k ? 'btn-primary' : 'btn-outline' }}" href="?tab={{ $k }}">{{ $l }}</a>@endforeach</div>
@if ($readonly && $tab !== 'garde')<div class="flash err"><span class="ms" style="font-size:16px">lock</span> Lecture seule : droit « Profil & garde » non accordé.</div>@endif
@if ($tab === 'agr')
<div class="card" style="display:flex;flex-direction:column;gap:14px">
    @if ($p['organismes_to_confirm'] && ! $readonly)
        <div class="flash actions" style="justify-content:space-between;align-items:center">Confirmez vos agréments ce trimestre.<form method="POST" action="{{ route('profile.organismes.confirm') }}">@csrf<button class="btn btn-primary">Confirmer la liste</button></form></div>
    @endif
    <b>Assurances, mutuelles et bons acceptés ({{ count($p['organismes']) }})</b>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
        @forelse ($p['organismes'] as $o)
            <span class="chip">{{ $o['name'] }}@if ($o['is_new'])<span class="pill pill-ok" style="height:18px;font-size:9.5px">NOUVEAU</span>@endif
                @unless ($readonly)<form method="POST" action="{{ route('profile.organismes.remove', $o['id']) }}">@csrf @method('DELETE')<button class="btn" style="height:24px;padding:0 4px;background:none" title="Retirer {{ $o['name'] }}" aria-label="Retirer {{ $o['name'] }}"><span class="ms" style="font-size:16px">close</span></button></form>@endunless
            </span>
        @empty<span style="color:var(--rp-muted)">Aucune prise en charge.</span>@endforelse
    </div>
    @if ($p['organismes_updated_at'])<small style="color:var(--rp-muted)">Dernière modification le @jourheure($p['organismes_updated_at'])@if ($p['organismes_updated_by']) par {{ $p['organismes_updated_by'] }}@endif</small>@endif
    @unless ($readonly)
    <form method="POST" action="{{ route('profile.organismes.add') }}" class="actions" style="align-items:end">@csrf
        <div class="field" style="flex:1;min-width:240px"><label for="org">Rechercher ou ajouter</label>
            <input class="input" id="org" name="name" list="catalog" required autocomplete="off">
            <datalist id="catalog">@foreach ($catalog as $o)<option value="{{ $o['name'] }}">@endforeach</datalist>
        </div>
        <div class="field"><label for="org-type">Type (si absent de la liste)</label><select class="input" id="org-type" name="type"><option value="assurance">Assurance</option><option value="mutuelle">Mutuelle</option><option value="gestionnaire">Gestionnaire</option><option value="bon">Bon</option></select></div>
        <button class="btn btn-primary"><span class="ms">add</span>Ajouter</button>
    </form>
    <small style="color:var(--rp-muted)">Un organisme absent de la liste la rejoint aussitôt. Chaque modification s'applique tout de suite aux recherches des patients.</small>
    @endunless
</div>
@elseif ($tab === 'infos')
<form class="card" method="POST" action="{{ route('profile.update') }}" style="display:flex;flex-direction:column;gap:14px">@csrf @method('PUT')<input type="hidden" name="section" value="infos">
    <b>Horaires d'ouverture</b>
    <table class="table">@foreach ($C::DAYS as $k => $l)@php($h = $p['hours'][$k] ?? null)
        <tr><td>{{ $l }}</td>
            <td><input class="input" type="time" name="hours[{{ $k }}][open]" value="{{ $h['open'] ?? '08:00' }}" @disabled($readonly) aria-label="{{ $l }} : ouverture"></td>
            <td><input class="input" type="time" name="hours[{{ $k }}][close]" value="{{ $h['close'] ?? '20:00' }}" @disabled($readonly) aria-label="{{ $l }} : fermeture"></td>
            <td><label><input type="checkbox" name="hours[{{ $k }}][closed]" value="1" @checked($h === null) @disabled($readonly)> Fermé</label></td></tr>
    @endforeach</table>
    <b>Services</b>
    <div style="display:flex;flex-wrap:wrap;gap:8px">@foreach ($p['services'] as $s)<label class="chip" style="padding-right:12px"><input type="checkbox" name="services[]" value="{{ $s['key'] }}" @checked($s['active']) @disabled($readonly)>{{ $s['label'] }}</label>@endforeach</div>
    @unless ($readonly)<button class="btn btn-primary" style="align-self:flex-start">Enregistrer</button>@endunless
</form>
@elseif ($tab === 'contact')
<form class="card" method="POST" action="{{ route('profile.update') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">@csrf @method('PUT')<input type="hidden" name="section" value="contact">
    <div class="field" style="grid-column:1/-1"><small>{{ $p['name'] }} · {{ collect([$p['quartier'], $p['commune'], $p['ville']])->filter()->join(', ') }}. Le nom et la localité se changent auprès du support RapidPharma.</small></div>
    <div class="field"><label for="phone">Téléphone</label><input class="input" id="phone" name="phone" value="{{ old('phone', $p['phone']) }}" @disabled($readonly)></div>
    <div class="field"><label for="mobile">Mobile (facultatif)</label><input class="input" id="mobile" name="mobile" value="{{ old('mobile', $p['mobile']) }}" @disabled($readonly)></div>
    <div class="field"><label for="email">E-mail</label><input class="input" id="email" type="email" name="email" value="{{ old('email', $p['email']) }}" @disabled($readonly)></div>
    <div class="field" style="grid-column:1/-1"><label for="address">Adresse</label><input class="input" id="address" name="address" value="{{ old('address', $p['address']) }}" @disabled($readonly)></div>
    <div class="field" style="grid-column:1/-1"><label for="landmark">Repères</label><input class="input" id="landmark" name="landmark" value="{{ old('landmark', $p['landmark']) }}" @disabled($readonly)></div>
    <div class="field"><label for="lat">Latitude</label><input class="input" id="lat" name="lat" value="{{ old('lat', $p['lat']) }}" @disabled($readonly)></div>
    <div class="field"><label for="lng">Longitude</label><input class="input" id="lng" name="lng" value="{{ old('lng', $p['lng']) }}" @disabled($readonly)></div>
    @if ($p['lat'])<a class="btn btn-outline" style="align-self:end" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $p['lat'] }},{{ $p['lng'] }}"><span class="ms">map</span>Voir sur la carte</a>@endif
    @unless ($readonly)<button class="btn btn-primary" style="grid-column:1/-1;justify-self:start">Enregistrer</button>@endunless
</form>
@else
@php($m = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $garde['month']))
<div class="card" style="display:flex;flex-direction:column;gap:12px">
    <div class="actions" style="justify-content:space-between;align-items:center">
        <a class="btn btn-outline" href="?tab=garde&month={{ $m->copy()->subMonth()->format('Y-m') }}"><span class="ms">chevron_left</span></a>
        <b>Gardes de {{ $m->translatedFormat('F Y') }}</b>
        <a class="btn btn-outline" href="?tab=garde&month={{ $m->copy()->addMonth()->format('Y-m') }}"><span class="ms">chevron_right</span></a>
    </div>
    @if ($garde['current'])<div class="flash">De garde en ce moment, jusqu'au @jourheure($garde['current']['ends_at']).</div>
    @elseif ($garde['next'])<div class="flash">Prochaine garde : du @jourheure($garde['next']['starts_at']) au @jourheure($garde['next']['ends_at']).</div>@endif
    @if (! $garde['published_at'])<p style="color:var(--rp-muted)">Le planning de ce mois n'est pas encore publié.</p>@endif
    <table class="table">@forelse ($garde['shifts'] as $s)<tr><td>Du @jourheure($s['starts_at'])</td><td>au @jourheure($s['ends_at'])</td><td><span class="pill pill-info">De garde</span></td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune garde ce mois-ci.</td></tr>@endforelse</table>
    <small style="color:var(--rp-muted)">Le planning est établi par RapidPharma ; contactez le support pour tout échange.</small>
</div>
@endif
@endsection
