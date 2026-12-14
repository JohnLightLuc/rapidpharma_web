@extends('layouts.guest')
@section('title', 'Page indisponible')
@section('center', true)
@section('content')
<div class="sign-card" style="max-width:460px">
    <span class="ico or" style="width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center"><span class="ms" style="font-size:24px">{{ $status === 404 ? 'search_off' : 'cloud_off' }}</span></span>
    <h2>{{ $status === 404 ? 'Page introuvable' : 'Page indisponible' }}</h2>
    <span class="muted" style="font-size:14px">{{ $message }}</span>
    <a class="btn lg" style="align-self:flex-start" href="{{ $status === 404 ? url('/') : url()->full() }}">{{ $status === 404 ? 'Accueil' : 'Réessayer' }}</a>
</div>
@endsection
