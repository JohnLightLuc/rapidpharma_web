@extends('layouts.guest')
@section('title', 'Suivi de l\'inscription')
@section('content')
@php($steps = [['Dossier reçu', true], ['En vérification', in_array($p->status, ['pending', 'more'])], ['Validation', false]])
<div class="card" style="display:flex;flex-direction:column;gap:14px">
    <h1 style="margin:0;font-size:22px;color:var(--rp-green-900)">{{ $p->name }}</h1>
    <div>@include('partials.status', ['status' => $p->status])</div>
    @if ($p->status === 'more')<div class="flash err">RapidPharma demande un complément. Consultez l'e-mail reçu et renvoyez les documents concernés.</div>@endif
    @if ($p->status === 'rejected')<div class="flash err">Votre inscription a été refusée. Contactez le support RapidPharma.</div>@endif
    <table class="table">@foreach ($p->documents as $d)<tr><td>{{ ucfirst(str_replace('_', ' ', $d->type)) }}</td><td style="text-align:right"><span class="pill pill-{{ ['ok' => 'ok', 'ko' => 'ko', 'pending' => 'warn'][$d->check] }}">{{ ['ok' => 'Conforme', 'ko' => 'À reprendre', 'pending' => 'En vérification'][$d->check] }}</span></td></tr>@endforeach</table>
    <small style="color:var(--rp-muted)">Délai habituel : 48 h ouvrées. Vous serez notifié par SMS dès la validation.</small>
</div>
@endsection
