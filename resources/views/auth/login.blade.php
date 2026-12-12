@extends('layouts.guest')
@section('content')
<div class="card" style="display:flex;flex-direction:column;gap:16px;max-width:440px">
    <div><h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">Espace pharmacie</h1><p style="margin:4px 0 0;color:var(--rp-muted)">Utilisez le même compte que sur l'application mobile RapidPharma Pharmacie.</p></div>
    @if (! $otp)
    <div class="actions">
        <a class="btn {{ $mode === 'tel' ? 'btn-primary' : 'btn-outline' }}" href="?mode=tel"><span class="ms">smartphone</span>Téléphone</a>
        <a class="btn {{ $mode === 'email' ? 'btn-primary' : 'btn-outline' }}" href="?mode=email"><span class="ms">mail</span>E-mail</a>
    </div>
    <form method="POST" action="{{ route('login.send') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
        <input type="hidden" name="mode" value="{{ $mode }}">
        <div class="field"><label for="login">{{ $mode === 'tel' ? 'Numéro de téléphone' : 'E-mail' }}</label><input class="input" id="login" name="login" value="{{ old('login') }}" required @if ($mode === 'tel') inputmode="tel" placeholder="07 00 00 00 00" @else type="email" placeholder="contact@pharmacie.ci" @endif></div>
        <button class="btn btn-primary">Recevoir un code</button>
    </form>
    @else
    <p style="margin:0">Code envoyé à <b>{{ $otp['login'] }}</b>.</p>
    <form method="POST" action="{{ route('login.verify') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
        <label style="font-size:12.5px;color:var(--rp-muted)">Code reçu (6 chiffres)</label>
        <div class="otp">@for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="1" aria-label="Chiffre {{ $i + 1 }}">@endfor</div>
        <input type="hidden" name="code">
        <button class="btn btn-primary">Se connecter</button>
    </form>
    <div class="actions" style="align-items:center">
        <form method="POST" action="{{ route('login.send') }}">@csrf<input type="hidden" name="mode" value="{{ $otp['mode'] }}"><input type="hidden" name="login" value="{{ $otp['login'] }}"><button class="btn btn-outline" data-resend @disabled($resend > 0)>Renvoyer le code</button></form>
        <small data-countdown="{{ $resend }}" style="color:var(--rp-muted)">@if ($resend) Renvoyer dans {{ $resend }} s @endif</small>
        <form method="POST" action="{{ route('login.change') }}" style="margin-left:auto">@csrf<button class="btn btn-outline">Changer de numéro</button></form>
    </div>
    @endif
    <small style="color:var(--rp-muted)">Nouvelle pharmacie ? <a href="{{ route('signup.show') }}">Inscrire ma pharmacie</a></small>
</div>
@endsection
