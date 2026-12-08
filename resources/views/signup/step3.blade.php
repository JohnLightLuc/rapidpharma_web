@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
<div style="display:flex;flex-direction:column;gap:6px"><span style="color:var(--rp-muted);font-size:13px">Étape 3 sur 3</span><div class="steps"><div class="on"></div><div class="on"></div><div class="on"></div></div></div>
<form class="card" method="POST" action="{{ route('signup.store', 3) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px">@csrf
    <h2 style="margin:0;font-size:18px">Documents justificatifs</h2>
    @foreach (['autorisation' => 'Autorisation d\'exploitation', 'carte_ordre' => 'Carte de l\'Ordre du titulaire', 'facade' => 'Photo de la façade'] as $k => $l)
        <div class="field"><label>{{ $l }}</label><input class="input" type="file" name="{{ $k }}" required style="padding-top:10px"></div>
    @endforeach
    <label style="display:flex;gap:8px"><input type="checkbox" name="cgu" value="1" required> J'accepte les conditions d'utilisation et la charte des officines partenaires.</label>
    <div class="actions"><a class="btn btn-outline" href="{{ route('signup.show', 2) }}">Retour</a><button class="btn btn-primary">Envoyer le dossier</button></div>
</form>
@endsection
