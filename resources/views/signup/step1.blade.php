@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
<div style="display:flex;flex-direction:column;gap:6px"><span style="color:var(--rp-muted);font-size:13px">Étape 1 sur 3</span><div class="steps"><div class="on"></div><div class=""></div><div class=""></div></div></div>
<form class="card" method="POST" action="{{ route('signup.store', 1) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">@csrf
    <h2 style="grid-column:1/-1;margin:0;font-size:18px">L'officine</h2>
    @foreach (['nom' => 'Nom de l\'officine', 'agrement' => 'N° d\'agrément', 'commune' => 'Commune', 'quartier' => 'Quartier', 'adresse' => 'Adresse / repère', 'tel' => 'Téléphone de l\'officine', 'email' => 'E-mail (facultatif)'] as $k => $l)
        <div class="field"><label>{{ $l }}</label><input class="input" name="{{ $k }}" value="{{ old($k, $data[$k] ?? '') }}" @if ($k !== 'email') required @endif></div>
    @endforeach
    <input type="hidden" name="lat"><input type="hidden" name="lng">
    <button type="button" class="btn btn-outline" onclick="navigator.geolocation.getCurrentPosition(p=>{this.form.lat.value=p.coords.latitude;this.form.lng.value=p.coords.longitude;this.textContent='Position enregistrée'})"><span class="ms">my_location</span>Utiliser ma position</button>
    <button class="btn btn-primary" style="grid-column:1/-1;justify-content:center">Continuer</button>
</form>
@endsection
