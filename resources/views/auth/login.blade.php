@extends('layouts.guest')
@section('split', true)
@section('content')
<div>
    <h1>Connexion à votre officine</h1>
    <p>Titulaire ou assistant habilité. Un code à usage unique vous est envoyé par {{ ($otp['mode'] ?? $mode) === 'email' ? 'e-mail' : 'SMS' }}.</p>
</div>
@if (! $otp)
    <div class="seg">
        <a href="?mode=tel" @class(['on' => $mode === 'tel'])><span class="ms">smartphone</span>Téléphone</a>
        <a href="?mode=email" @class(['on' => $mode === 'email'])><span class="ms">mail</span>E-mail</a>
    </div>
    <form method="POST" action="{{ route('login.send') }}" class="col" style="gap:20px">@csrf
        <input type="hidden" name="mode" value="{{ $mode }}">
        @if ($mode === 'tel')
            <div class="tel xl"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input xl" name="login" value="{{ old('login') }}" inputmode="tel" placeholder="07 00 00 00 00" autocomplete="tel" required aria-label="Numéro de téléphone"></div>
        @else
            <input class="input xl" type="email" name="login" value="{{ old('login') }}" placeholder="contact@pharmacie.ci" autocomplete="email" required aria-label="E-mail">
        @endif
        <button class="btn xl">Recevoir le code</button>
    </form>
@else
    <form method="POST" action="{{ route('login.verify') }}" class="col" style="gap:14px">@csrf
        <span style="font:400 14px var(--font)">Code envoyé à <b>{{ $otp['login'] }}</b></span>
        <input class="otp-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="······" required autofocus data-otp aria-label="Code reçu (6 chiffres)">
        <button class="btn xl">Se connecter</button>
    </form>
    <div class="row" style="flex-wrap:wrap">
        <form method="POST" action="{{ route('login.send') }}">@csrf<input type="hidden" name="mode" value="{{ $otp['mode'] }}"><input type="hidden" name="login" value="{{ $otp['login'] }}"><button class="link" data-resend @disabled($resend > 0)>Renvoyer le code</button></form>
        <span class="muted small grow" data-resend-in="{{ $resend }}">@if ($resend) · renvoi possible dans {{ $resend }} s @endif</span>
        <form method="POST" action="{{ route('login.change') }}">@csrf<button class="link" style="color:var(--mut)">Changer de {{ $otp['mode'] === 'email' ? 'e-mail' : 'numéro' }}</button></form>
    </div>
@endif
<div class="or-line">Nouvelle officine ?</div>
<a class="btn line lg" href="{{ route('signup.show') }}">Inscrire mon officine</a>
@endsection
