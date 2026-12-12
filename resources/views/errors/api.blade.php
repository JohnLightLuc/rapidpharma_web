@extends('layouts.guest')
@section('title', 'Page indisponible')
@section('content')
<div class="card" style="display:flex;flex-direction:column;gap:16px;max-width:440px">
    <h1 style="margin:0;font-size:22px;color:var(--rp-green-900)">{{ $status === 404 ? 'Page introuvable' : 'Page indisponible' }}</h1>
    <p style="margin:0;color:var(--rp-muted)">{{ $message }}</p>
    <a class="btn btn-primary" style="align-self:flex-start" href="{{ $status === 404 ? url('/') : url()->full() }}">{{ $status === 404 ? 'Accueil' : 'Réessayer' }}</a>
</div>
@endsection
