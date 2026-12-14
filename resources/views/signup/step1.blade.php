@extends('layouts.guest')
@section('title', 'Inscription')
@include('signup._steps')
@section('content')
<form class="sign-card" method="POST" action="{{ route('signup.store', 1) }}">@csrf
    <h2>L'officine</h2>
    <div class="form-grid">
        <label class="field">Nom de l'officine<input class="input lg" name="name" value="{{ old('name', $data['name'] ?? '') }}" placeholder="Pharmacie …" required></label>
        <label class="field">N° d'autorisation d'ouverture<input class="input lg" name="agrement" value="{{ old('agrement', $data['agrement'] ?? '') }}" placeholder="ex. 2019-0457/MSHP" required></label>
        <label class="field">Ville<select class="input lg" name="ville" required data-ville><option value="">Choisir</option>@foreach ($options['villes'] as $v)<option @selected(old('ville', $data['ville'] ?? '') === $v)>{{ $v }}</option>@endforeach</select></label>
        <label class="field" data-commune>Commune<select class="input lg" name="commune"><option value="">Choisir</option>@foreach ($options['communes'] as $c)<option @selected(old('commune', $data['commune'] ?? '') === $c)>{{ $c }}</option>@endforeach</select></label>
        <label class="field">Quartier<input class="input lg" name="quartier" value="{{ old('quartier', $data['quartier'] ?? '') }}" placeholder="ex. Selmer" required></label>
        <label class="field">Adresse et repères<input class="input lg" name="address" value="{{ old('address', $data['address'] ?? '') }}" placeholder="Carrefour, bâtiment…"></label>
        <label class="field">Téléphone de l'officine<div class="tel lg"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input lg" name="phone" inputmode="tel" value="{{ old('phone', $data['phone'] ?? '') }}" placeholder="27 23 45 12 08" required></div></label>
        <label class="field">E-mail de l'officine<input class="input lg" type="email" name="email" value="{{ old('email', $data['email'] ?? '') }}" placeholder="contact@officine.ci" required></label>
    </div>
    <div class="field">Localisation de l'officine
        <input type="hidden" name="lat" value="{{ old('lat', $data['lat'] ?? '') }}"><input type="hidden" name="lng" value="{{ old('lng', $data['lng'] ?? '') }}">
        <div class="form-grid" style="gap:10px">
            <button type="button" @class(['loc-btn', 'ok' => old('lat', $data['lat'] ?? null)]) data-locate><span class="ms">my_location</span><span>{{ old('lat', $data['lat'] ?? null) ? 'Position enregistrée · '.old('lat', $data['lat'] ?? '').', '.old('lng', $data['lng'] ?? '') : 'Partager la position de l\'officine' }}</span></button>
            <input class="input lg" placeholder="ou coller un lien Google Maps" data-maps-link aria-label="Lien Google Maps">
        </div>
        <span class="muted tiny" style="font-weight:400">Remplissez ce formulaire depuis l'officine pour partager sa position, ou collez le lien Google Maps de l'officine.</span>
    </div>
    <div class="row" style="justify-content:flex-end"><button class="btn xl" style="padding:0 28px">Continuer</button></div>
</form>
@endsection
