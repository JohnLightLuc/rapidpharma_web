@extends('layouts.guest')
@section('title', 'Suivi de l\'inscription')
@section('center', true)
@section('content')
@use('App\Api\Ui')
@php($st = $p['status'])
@php($steps = [
    ['send', 'Dossier envoyé', 'Le '.Ui::day($p['submitted_at'], true), 'done'],
    ['fact_check', 'Vérification des pièces', match ($st) { 'more' => 'Complément demandé', 'rejected' => 'Inscription refusée', 'active' => 'Pièces conformes', default => 'Sous 48 h ouvrées' }, in_array($st, ['active'], true) ? 'done' : 'cur'],
    ['storefront', 'Officine activée', $st === 'active' ? 'Visible des patients' : 'Après validation par RapidPharma', $st === 'active' ? 'done' : ''],
])
<div class="sign-card">
    <div class="row"><div class="grow"><h2>Suivi de l'inscription</h2><span class="muted small">{{ $p['name'] }} · dossier {{ $p['code'] }}</span></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sm line"><span class="ms">logout</span>Déconnexion</button></form></div>
    @foreach ($steps as [$icon, $label, $sub, $state])
        <div class="suivi"><span @class(['dotc', $state])><span class="ms">{{ $state === 'cur' ? 'hourglass_top' : ($state === 'done' ? 'check' : $icon) }}</span></span><div><b>{{ $label }}</b><span>{{ $sub }}</span></div></div>
    @endforeach
    @if ($st === 'more')<div class="note"><span class="ms">info</span><span>RapidPharma demande un complément.@if ($p['review_note']) Motif : {{ $p['review_note'] }}@endif</span></div>@endif
    @if ($st === 'rejected')<div class="note"><span class="ms">block</span><span>Votre inscription a été refusée.@if ($p['review_note']) Motif : {{ $p['review_note'] }}@endif Contactez le support RapidPharma.</span></div>@endif
    <div>
        @foreach ($p['documents'] as $d)
            @php($c = ['ok' => ['Conforme', 'ok'], 'ko' => ['À reprendre', 'warn'], 'pending' => ['En vérification', 'mute']][$d['check']])
            <div class="row" style="padding:10px 0;border-bottom:1px solid var(--line2)"><span class="grow" style="font-size:13px">{{ $documents[$d['type']] ?? $d['type'] }}</span><span class="tag {{ $c[1] }}">{{ $c[0] }}</span></div>
        @endforeach
    </div>
    @if ($st === 'more' && auth('officine')->user()->isTitulaire())
        <form method="POST" action="{{ route('signup.complete') }}" enctype="multipart/form-data" class="col" style="gap:12px">@csrf
            <b style="font:600 14px var(--font)">Envoyer les pièces corrigées</b>
            <div class="form-grid">
                @foreach ($p['documents'] as $d)@if ($d['check'] === 'ko')
                    <label class="doc"><input type="file" name="{{ $d['type'] }}" accept=".pdf,.jpg,.jpeg,.png"><span class="ms">upload_file</span><b>{{ $documents[$d['type']] ?? $d['type'] }}</b><span>PDF, JPG ou PNG</span></label>
                @endif @endforeach
            </div>
            <button class="btn lg" style="align-self:flex-start">Envoyer le complément</button>
        </form>
    @endif
    @if ($st === 'active')<a class="btn xl" href="{{ route('dashboard') }}">Accéder à mon espace</a>@endif
</div>
@endsection
