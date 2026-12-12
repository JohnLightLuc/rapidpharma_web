@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
@include('signup._steps')
<form class="card" method="POST" action="{{ route('signup.store', 1) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">@csrf
    <h2 style="grid-column:1/-1;margin:0;font-size:18px">La pharmacie</h2>
    <div class="field"><label for="name">Nom de la pharmacie</label><input class="input" id="name" name="name" value="{{ old('name', $data['name'] ?? '') }}" required></div>
    <div class="field"><label for="agrement">N° d'autorisation d'exploitation</label><input class="input" id="agrement" name="agrement" value="{{ old('agrement', $data['agrement'] ?? '') }}" required></div>
    <div class="field"><label for="ville">Ville</label><select class="input" id="ville" name="ville" required data-ville><option value="">Choisir</option>@foreach ($options['villes'] as $v)<option @selected(old('ville', $data['ville'] ?? '') === $v)>{{ $v }}</option>@endforeach</select></div>
    <div class="field" data-commune><label for="commune">Commune (Abidjan)</label><select class="input" id="commune" name="commune"><option value="">Choisir</option>@foreach ($options['communes'] as $c)<option @selected(old('commune', $data['commune'] ?? '') === $c)>{{ $c }}</option>@endforeach</select></div>
    <div class="field"><label for="quartier">Quartier</label><input class="input" id="quartier" name="quartier" value="{{ old('quartier', $data['quartier'] ?? '') }}" required></div>
    <div class="field"><label for="address">Adresse et repères (facultatif)</label><input class="input" id="address" name="address" value="{{ old('address', $data['address'] ?? '') }}"></div>
    <div class="field"><label for="phone">Téléphone de la pharmacie</label><input class="input" id="phone" name="phone" inputmode="tel" value="{{ old('phone', $data['phone'] ?? '') }}" required></div>
    <div class="field"><label for="email">E-mail de la pharmacie</label><input class="input" id="email" type="email" name="email" value="{{ old('email', $data['email'] ?? '') }}" required></div>
    <div class="field"><label for="lat">Latitude</label><input class="input" id="lat" name="lat" inputmode="decimal" value="{{ old('lat', $data['lat'] ?? '') }}" required placeholder="5.3964"></div>
    <div class="field"><label for="lng">Longitude</label><input class="input" id="lng" name="lng" inputmode="decimal" value="{{ old('lng', $data['lng'] ?? '') }}" required placeholder="-3.9892"></div>
    <button type="button" class="btn btn-outline" style="align-self:end" data-locate><span class="ms">my_location</span>Utiliser ma position</button>
    <small style="grid-column:1/-1;color:var(--rp-muted)">Remplissez ce formulaire depuis la pharmacie pour utiliser votre position, ou copiez les coordonnées depuis Google Maps.</small>
    <button class="btn btn-primary" style="grid-column:1/-1;justify-content:center">Continuer</button>
</form>
@endsection
