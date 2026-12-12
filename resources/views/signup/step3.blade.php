@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
@include('signup._steps')
<div class="card" style="display:flex;flex-direction:column;gap:14px;max-width:440px">
    <h2 style="margin:0;font-size:18px">Code envoyé au {{ $data['titulaire_phone'] }}</h2>
    <form method="POST" action="{{ route('signup.store', 3) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
        <div class="otp">@for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="1" aria-label="Chiffre {{ $i + 1 }}">@endfor</div>
        <input type="hidden" name="code">
        <button class="btn btn-primary">Vérifier</button>
    </form>
    <div class="actions">
        <a class="btn btn-outline" href="{{ route('signup.show', 2) }}">Changer de numéro</a>
        <form method="POST" action="{{ route('signup.resend') }}">@csrf<button class="btn btn-outline">Renvoyer le code</button></form>
    </div>
</div>
@endsection
