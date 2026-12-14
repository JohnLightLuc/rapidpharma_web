@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
@use('App\Api\Ui')
@php($me = auth('officine')->user())
<div data-autorefresh="60" hidden></div>
@include('partials.phead', ['icon' => 'space_dashboard', 'title' => "Vue d'ensemble de la journée", 'text' => "Traitez d'abord les requêtes en attente, puis les mises de côté à confirmer.",
    'steps' => ['Répondre aux requêtes', 'Confirmer les mises de côté', 'Remettre des codes'], 'cta' => $me->can('reply') ? ['Voir les requêtes', route('requests.index')] : null])
<div class="kpis">
    <a class="kpi" href="{{ route('requests.index') }}"><span class="ico or"><span class="ms">inbox</span></span><div><b>{{ $d['requests'] }}</b><span>Requêtes en attente</span></div></a>
    <a class="kpi" href="{{ route('codes.create') }}"><span class="ico gr"><span class="ms">pin</span></span><div><b>{{ $d['today']['codes'] }}</b><span>Codes remis</span></div></a>
    <a class="kpi" href="{{ route('reservations.index') }}"><span class="ico gr"><span class="ms">inventory</span></span><div><b>{{ $d['reservations']['to_confirm'] + $d['reservations']['to_pickup'] }}</b><span>Mises de côté actives</span></div></a>
    <a class="kpi" href="{{ route('activity.index') }}"><span class="ico gy"><span class="ms">timer</span></span><div><b>{{ Ui::duration($d['today']['answer_seconds']) }}</b><span>Délai moyen de réponse</span></div></a>
</div>
<div class="home">
    <div class="card">
        <div class="row"><span class="card-title">Requêtes en attente</span><span class="count-o">{{ $d['requests'] }}</span><span class="grow"></span><a class="link" href="{{ route('requests.index') }}">Tout voir →</a></div>
        @if ($requests === null)
            <div class="note lock"><span class="ms">lock</span>Votre accès ne comprend pas la réponse aux requêtes.</div>
        @else
            @forelse ($requests as $r)
                @php($el = -Ui::seconds($r['received_at']))
                @php($win = max(1, \Carbon\Carbon::parse($r['received_at'])->diffInSeconds(\Carbon\Carbon::parse($r['closes_at']))))
                @php($hot = Ui::seconds($r['closes_at']) < 600)
                <a class="pend" href="{{ route('requests.index', ['id' => $r['id']]) }}">
                    <span class="thumb" @if ($r['photo_url']) style="background-image:url('{{ $r['photo_url'] }}')" @endif>@unless ($r['photo_url'])<span class="ms">{{ $r['mode'] === 'ordonnance' ? 'description' : 'medication' }}</span>@endunless</span>
                    <div class="grow" style="display:flex;flex-direction:column;gap:2px">
                        <span class="ellipsis" style="font:600 14px var(--font)">{{ Ui::requestTitle($r) }}</span>
                        <span class="muted small">{{ Ui::coverage($r['coverage']) }} · {{ Ui::distance($r['distance_km']) }} · reçue {{ Ui::ago($r['received_at']) }}</span>
                        <div @class(['bar', 'hot' => $hot])><i style="width:{{ min(100, round($el / $win * 100)) }}%"></i></div>
                    </div>
                    <span class="btn sm">Répondre</span>
                </a>
            @empty
                <div class="empty">Aucune requête en attente. Une sonnerie vous préviendra.</div>
            @endforelse
        @endif
    </div>
    <div class="col" style="gap:20px">
        @if ($me->can('codes'))
        <div class="cta-dark">
            <b>Ordonnance non servie en totalité ?</b>
            <span>Remettez un code de recherche au patient. Usage unique, valable 24 h.</span>
            <a class="btn white lg" href="{{ route('codes.create') }}">Générer un code</a>
        </div>
        @endif
        <div class="card" style="gap:10px">
            <div class="row"><span class="card-title grow">Mises de côté actives</span><a class="link" href="{{ route('reservations.index') }}">Gérer →</a></div>
            @if ($reservations === null)
                <div class="note lock"><span class="ms">lock</span>Votre accès ne comprend pas les mises de côté.</div>
            @else
                @forelse ($reservations as $m)
                    <a class="hot-resa" href="{{ route('reservations.index', ['tab' => $m['status'], 'id' => $m['id']]) }}">
                        <span class="cd" data-left-to="{{ $m['expires_at'] }}">{{ Ui::left($m['expires_at']) ?? 'Délai dépassé' }}</span>
                        <div class="grow" style="display:flex;flex-direction:column">
                            <span class="ellipsis" style="font:600 13px var(--font)">{{ Ui::items($m['items']) }}</span>
                            <span class="muted tiny">{{ Ui::RESERVATIONS[$m['status']][0] }} · {{ $m['pickup_code'] }}</span>
                        </div>
                    </a>
                @empty
                    <div class="empty">Aucune mise de côté en cours.</div>
                @endforelse
            @endif
        </div>
    </div>
</div>
@endsection
