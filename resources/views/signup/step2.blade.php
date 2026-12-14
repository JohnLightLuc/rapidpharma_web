@extends('layouts.guest')
@section('title', 'Inscription')
@include('signup._steps')
@section('content')
<form class="sign-card" method="POST" action="{{ route('signup.store', 2) }}">@csrf
    <h2>Le pharmacien titulaire</h2>
    <div class="form-grid">
        <label class="field">Nom et prénoms<input class="input lg" name="titulaire" value="{{ old('titulaire', $data['titulaire'] ?? '') }}" placeholder="Dr …" required></label>
        <label class="field">N° d'inscription à l'Ordre<input class="input lg" name="titulaire_ordre" value="{{ old('titulaire_ordre', $data['titulaire_ordre'] ?? '') }}" required></label>
        <label class="field">Mobile du titulaire<div class="tel lg"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input lg" name="titulaire_phone" inputmode="tel" value="{{ old('titulaire_phone', $data['titulaire_phone'] ?? '') }}" placeholder="07 00 00 00 00" required></div></label>
        <label class="field">E-mail du titulaire · facultatif<input class="input lg" type="email" name="titulaire_email" value="{{ old('titulaire_email', $data['titulaire_email'] ?? '') }}"></label>
    </div>
    <span class="muted small">Ce numéro sert à vous connecter. Un code va lui être envoyé pour le vérifier.</span>
    <div class="row" style="justify-content:flex-end"><button class="btn xl" style="padding:0 28px">Recevoir le code</button></div>
</form>
@endsection
