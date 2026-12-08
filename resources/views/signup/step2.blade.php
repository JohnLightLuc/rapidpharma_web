@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
<div style="display:flex;flex-direction:column;gap:6px"><span style="color:var(--rp-muted);font-size:13px">Étape 2 sur 3</span><div class="steps"><div class="on"></div><div class="on"></div><div class=""></div></div></div>
<form class="card" method="POST" action="{{ route('signup.store', 2) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">@csrf
    <h2 style="grid-column:1/-1;margin:0;font-size:18px">Le pharmacien titulaire</h2>
    @foreach (['titulaire' => 'Nom complet', 'ordre' => 'N° d\'inscription à l\'Ordre', 'tel_titulaire' => 'Téléphone (identifiant de connexion)', 'email_titulaire' => 'E-mail (facultatif)'] as $k => $l)
        <div class="field"><label>{{ $l }}</label><input class="input" name="{{ $k }}" value="{{ old($k, $data[$k] ?? '') }}" @if ($k !== 'email_titulaire') required @endif></div>
    @endforeach
    <div class="actions" style="grid-column:1/-1"><a class="btn btn-outline" href="{{ route('signup.show', 1) }}">Retour</a><button class="btn btn-primary">Continuer</button></div>
</form>
@endsection
