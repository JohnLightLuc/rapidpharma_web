@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
@include('signup._steps')
<form class="card" method="POST" action="{{ route('signup.store', 2) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">@csrf
    <h2 style="grid-column:1/-1;margin:0;font-size:18px">Le pharmacien titulaire</h2>
    <div class="field"><label for="titulaire">Nom complet</label><input class="input" id="titulaire" name="titulaire" value="{{ old('titulaire', $data['titulaire'] ?? '') }}" required></div>
    <div class="field"><label for="titulaire_ordre">N° d'inscription à l'Ordre</label><input class="input" id="titulaire_ordre" name="titulaire_ordre" value="{{ old('titulaire_ordre', $data['titulaire_ordre'] ?? '') }}" required></div>
    <div class="field"><label for="titulaire_phone">Mobile du titulaire (identifiant de connexion)</label><input class="input" id="titulaire_phone" name="titulaire_phone" inputmode="tel" value="{{ old('titulaire_phone', $data['titulaire_phone'] ?? '') }}" required placeholder="07 00 00 00 00"></div>
    <div class="field"><label for="titulaire_email">E-mail du titulaire (facultatif)</label><input class="input" id="titulaire_email" type="email" name="titulaire_email" value="{{ old('titulaire_email', $data['titulaire_email'] ?? '') }}"></div>
    <small style="grid-column:1/-1;color:var(--rp-muted)">Un code va être envoyé à ce numéro pour le vérifier.</small>
    <div class="actions" style="grid-column:1/-1"><a class="btn btn-outline" href="{{ route('signup.show', 1) }}">Retour</a><button class="btn btn-primary">Recevoir le code</button></div>
</form>
@endsection
