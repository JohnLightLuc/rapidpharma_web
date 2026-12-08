@extends('layouts.guest')
@section('content')
<div class="card" style="display:flex;flex-direction:column;gap:16px;max-width:440px">
    <div><h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">Espace officine</h1><p style="margin:4px 0 0;color:var(--rp-muted)">Utilisez le même compte que sur l'application mobile RapidPharma Pharmacie.</p></div>
    <div class="actions">
        <a class="btn {{ $mode === 'tel' ? 'btn-primary' : 'btn-outline' }}" href="?mode=tel"><span class="ms">smartphone</span>Téléphone</a>
        <a class="btn {{ $mode === 'email' ? 'btn-primary' : 'btn-outline' }}" href="?mode=email"><span class="ms">mail</span>E-mail</a>
    </div>
    <form method="POST" action="{{ route('login.send') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
        <input type="hidden" name="mode" value="{{ $mode }}">
        <div class="field"><label>{{ $mode === 'tel' ? 'Numéro de téléphone' : 'E-mail' }}</label><input class="input" name="login" value="{{ old('login') }}" required placeholder="{{ $mode === 'tel' ? '07 00 00 00 00' : 'contact@pharmacie.ci' }}"></div>
        <button class="btn {{ $sent ? 'btn-outline' : 'btn-primary' }}">{{ $sent ? 'Renvoyer le code' : 'Recevoir un code' }}</button>
    </form>
    @if ($sent)
    <form method="POST" action="{{ route('login.verify') }}" style="display:flex;flex-direction:column;gap:12px">@csrf
        <label style="font-size:12.5px;color:var(--rp-muted)">Code reçu (6 chiffres)</label>
        <div class="otp">@for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="1" aria-label="Chiffre {{ $i + 1 }}">@endfor</div>
        <input type="hidden" name="code">
        <button class="btn btn-primary">Se connecter</button>
    </form>
    @endif
    <small style="color:var(--rp-muted)">Nouvelle officine ? <a href="{{ route('signup.show') }}">Inscrire mon officine</a></small>
</div>
@endsection
