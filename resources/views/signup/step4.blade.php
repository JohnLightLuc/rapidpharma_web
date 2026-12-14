@extends('layouts.guest')
@section('title', 'Inscription')
@include('signup._steps')
@section('content')
<form class="sign-card" method="POST" action="{{ route('signup.store', 4) }}" enctype="multipart/form-data">@csrf
    <h2>Pièces justificatives</h2>
    <div class="form-grid">
        @foreach ($documents as $k => $l)
            <label class="doc"><input type="file" name="{{ $k }}" accept="{{ $k === 'facade' ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' }}" required>
                <span class="ms">{{ $k === 'facade' ? 'add_a_photo' : 'upload_file' }}</span><b>{{ $l }}</b><span>{{ $k === 'facade' ? 'JPG ou PNG' : 'PDF, JPG ou PNG' }} · 5 Mo au plus</span></label>
        @endforeach
    </div>
    <label class="check-line"><input type="checkbox" name="terms" value="1" required><span class="box-check sm"><span class="ms">check</span></span><span style="font-weight:400">J'atteste l'exactitude de ces informations et j'accepte les conditions d'utilisation et la charte des pharmacies partenaires.</span></label>
    <div class="row" style="justify-content:flex-end"><button class="btn xl" style="padding:0 28px">Envoyer le dossier</button></div>
</form>
@endsection
