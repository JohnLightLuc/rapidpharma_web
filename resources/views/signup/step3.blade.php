@extends('layouts.guest')
@section('title', 'Inscription')
@include('signup._steps')
@section('content')
<div class="sign-card">
    <h2>Vérification du numéro</h2>
    <span style="font:400 14px var(--font)">Code envoyé au <b>{{ $data['titulaire_phone'] }}</b></span>
    <form method="POST" action="{{ route('signup.store', 3) }}" class="col" style="gap:14px;max-width:420px">@csrf
        <input class="otp-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="······" required autofocus data-otp aria-label="Code reçu (6 chiffres)">
        <button class="btn xl">Vérifier</button>
    </form>
    <div class="row">
        <a class="link" href="{{ route('signup.show', 2) }}" style="color:var(--mut)">Changer de numéro</a>
        <form method="POST" action="{{ route('signup.resend') }}">@csrf<button class="link">Renvoyer le code</button></form>
    </div>
</div>
@endsection
