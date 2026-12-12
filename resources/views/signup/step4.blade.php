@extends('layouts.guest')
@section('title', 'Inscription')
@section('content')
@include('signup._steps')
<form class="card" method="POST" action="{{ route('signup.store', 4) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px">@csrf
    <h2 style="margin:0;font-size:18px">Documents justificatifs</h2>
    @foreach ($documents as $k => $l)
        <div class="field"><label for="{{ $k }}">{{ $l }} <small style="color:var(--rp-muted)">({{ $k === 'facade' ? 'JPG ou PNG' : 'PDF, JPG ou PNG' }}, 5 Mo au plus)</small></label><input class="input" type="file" id="{{ $k }}" name="{{ $k }}" accept="{{ $k === 'facade' ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' }}" required style="padding-top:10px"></div>
    @endforeach
    <label style="display:flex;gap:8px"><input type="checkbox" name="terms" value="1" required> J'atteste l'exactitude de ces informations et j'accepte les conditions d'utilisation et la charte des pharmacies partenaires.</label>
    <div class="actions"><a class="btn btn-outline" href="{{ route('signup.show', 2) }}">Retour</a><button class="btn btn-primary">Envoyer le dossier</button></div>
</form>
@endsection
