@extends('layouts.guest')
@section('title', 'Suivi de l\'inscription')
@section('content')
<div class="card" style="display:flex;flex-direction:column;gap:14px">
    <div class="actions" style="justify-content:space-between;align-items:center">
        <h1 style="margin:0;font-size:22px;color:var(--rp-green-900)">{{ $p['name'] }}</h1>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline"><span class="ms">logout</span>Déconnexion</button></form>
    </div>
    <div>@include('partials.status', ['status' => $p['status']]) <small style="color:var(--rp-muted)">Dossier {{ $p['code'] }} · envoyé le @jour($p['submitted_at'])</small></div>
    @if ($p['status'] === 'more')<div class="flash err">RapidPharma demande un complément.@if ($p['review_note']) Motif : {{ $p['review_note'] }}@endif</div>@endif
    @if ($p['status'] === 'rejected')<div class="flash err">Votre inscription a été refusée.@if ($p['review_note']) Motif : {{ $p['review_note'] }}@endif Contactez le support RapidPharma.</div>@endif
    <table class="table">@foreach ($p['documents'] as $d)<tr><td>{{ $documents[$d['type']] ?? $d['type'] }}</td><td style="text-align:right"><span class="pill pill-{{ ['ok' => 'ok', 'ko' => 'ko', 'pending' => 'warn'][$d['check']] }}">{{ ['ok' => 'Conforme', 'ko' => 'À reprendre', 'pending' => 'En vérification'][$d['check']] }}</span></td></tr>@endforeach</table>
    @if ($p['status'] === 'more' && auth('officine')->user()->isTitulaire())
    <form method="POST" action="{{ route('signup.complete') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px">@csrf
        <b>Envoyer les pièces corrigées</b>
        @foreach ($p['documents'] as $d)@if ($d['check'] === 'ko')
            <div class="field"><label for="{{ $d['type'] }}">{{ $documents[$d['type']] ?? $d['type'] }}</label><input class="input" type="file" id="{{ $d['type'] }}" name="{{ $d['type'] }}" accept=".pdf,.jpg,.jpeg,.png" style="padding-top:10px"></div>
        @endif @endforeach
        <button class="btn btn-primary" style="align-self:flex-start">Envoyer le complément</button>
    </form>
    @endif
    @if ($p['status'] === 'pending')<small style="color:var(--rp-muted)">Délai habituel : 48 h ouvrées. Vous serez prévenu dès la validation.</small>@endif
</div>
@endsection
