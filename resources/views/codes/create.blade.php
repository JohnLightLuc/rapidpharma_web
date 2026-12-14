@extends('layouts.app')
@section('title', 'Remise d\'un code de recherche')
@section('content')
@use('App\Api\Ui')
@php($states = [
    'searching' => ['Recherche en cours', 'ok', null],
    'used' => ['Utilisé · périmé', 'mute', 'Une officine a répondu'],
    'expired' => ['Expiré', 'mute', '24 h dépassées'],
    'unused' => ['Valide', 'warn', null],
])
@include('partials.phead', ['icon' => 'pin', 'title' => 'Remettre un code au patient', 'text' => 'Le code est à usage unique et valable 24 h. Votre officine n\'est pas sollicitée.',
    'steps' => ['Dicter ou montrer le code', 'SMS facultatif', 'Cliquer « Code remis »']])
<div class="code-grid">
    <div class="code-card">
        @if ($last)
            <div class="note ok" style="align-self:stretch;justify-content:center"><span class="ms fill">check_circle</span><span>Code {{ $last['code'] }} remis ({{ $last['via'] }}) · expire dans <span data-left-to="{{ $last['expires_at'] }}">{{ Ui::left($last['expires_at']) }}</span></span></div>
        @endif
        <span class="muted">Dictez ou montrez ce code au patient</span>
        <div class="code-big">{{ $draft }}</div>
        <span class="timer-chip"><span class="ms">timer</span>{{ $last ? 'Nouveau code prêt · valable 24 h dès la remise' : 'Valable 24 h dès la remise' }}</span>
        <div class="rules">
            <span>• Usage unique : une seule recherche, périmé dès qu'une officine a répondu.</span>
            <span>• Valable 24 h une seule fois, à partir de la remise. Relance possible sans réponse dans ce délai.</span>
            <span>• Votre officine n'est pas sollicitée par cette recherche.</span>
        </div>
        <div class="code-form">
            <span style="font:500 13px var(--font)">Mode de remise</span>
            <div class="seg">
                <a href="{{ route('codes.create') }}" @class(['on' => $mode === 'comptoir'])><span class="ms" style="font-size:18px">storefront</span>Au comptoir</a>
                <a href="{{ route('codes.create', ['mode' => 'notif']) }}" @class(['on' => $mode === 'notif'])><span class="ms" style="font-size:18px">notifications</span>Notification</a>
            </div>
            @if ($mode === 'notif')
                <div class="col" style="gap:10px">
                    <span style="font:500 13px var(--font)">Compte RapidPharma du patient</span>
                    <div class="seg sm fit self">
                        <a href="{{ route('codes.create', ['mode' => 'notif']) }}" @class(['on' => $by === 'tel'])>Téléphone</a>
                        <a href="{{ route('codes.create', ['mode' => 'notif', 'by' => 'id']) }}" @class(['on' => $by === 'id'])>ID RapidPharma</a>
                    </div>
                    <form method="POST" action="{{ route('codes.lookup') }}" class="row" style="gap:8px">@csrf
                        <div class="tel grow">
                            @if ($by === 'tel')<span class="tel-pre"><span class="flag"><i></i></span>+225</span>@endif
                            <input class="input" name="client" value="{{ old('client') }}" inputmode="{{ $by === 'tel' ? 'numeric' : 'text' }}" placeholder="{{ $by === 'tel' ? '07 08 12 34 56' : 'RP-48213' }}" @if ($by === 'id') data-uppercase @endif required
                                style="{{ $found ? 'border-color:var(--g7)' : ($notFound ? 'border-color:var(--or)' : '') }}">
                        </div>
                        <button class="btn line" style="height:46px"><span class="ms">person_search</span>Rechercher</button>
                    </form>
                    @if ($found)
                        <div class="hit">
                            <span class="av t" style="width:40px;height:40px;font-size:14px">{{ Ui::initials($found['name']) }}</span>
                            <span class="grow" style="display:flex;flex-direction:column"><b style="font:600 14px var(--font)">{{ $found['name'] }}</b><span class="muted small">{{ $found['id'] }} · {{ $found['phone'] }}</span></span>
                            <span class="ms fill" style="color:var(--g7)">verified</span>
                        </div>
                    @elseif ($notFound)
                        <div class="note" style="align-items:center"><span class="ms">person_off</span><span>{{ $notFound }}</span></div>
                    @endif
                    <span class="muted small">Le patient reçoit le code directement dans son application et peut lancer sa recherche en un geste.</span>
                </div>
            @endif
        </div>
        <div class="row" style="flex-wrap:wrap;justify-content:center">
            <form method="POST" action="{{ route('codes.fresh', array_filter(['mode' => $mode === 'notif' ? 'notif' : null, 'by' => $by === 'id' ? 'id' : null])) }}">@csrf<button class="btn line xl"><span class="ms">refresh</span>Nouveau code</button></form>
            @if ($mode === 'notif')
                <form method="POST" action="{{ route('codes.notify') }}">@csrf
                    <input type="hidden" name="client" value="{{ $found['id'] ?? '' }}">
                    <button class="btn xl" @disabled(! $found)><span class="ms">notifications_active</span>Envoyer la notification</button>
                </form>
            @else
                <form method="POST" action="{{ route('codes.store') }}">@csrf<button class="btn xl"><span class="ms">check</span>Code remis au patient</button></form>
            @endif
        </div>
    </div>
    <div class="card">
        <span class="card-title">Codes remis récemment</span>
        <div class="md-scroll" style="max-height:560px;gap:0">
            @forelse ($history as $c)
                @php($st = $states[$c['state']] ?? $states['expired'])
                <div class="code-row">
                    <div class="grow" style="display:flex;flex-direction:column;gap:2px">
                        <b @class(['done' => in_array($c['state'], ['used', 'expired'], true)])>{{ $c['code'] }}</b>
                        <span class="muted tiny">{{ Ui::when($c['issued_at']) }} · {{ $c['channel'] === 'comptoir' ? 'Comptoir' : 'Notification' }}@if ($c['issued_by']) · {{ $c['issued_by'] }}@endif</span>
                    </div>
                    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px">
                        <span class="tag {{ $st[1] }}">{{ $st[0] }}</span>
                        <span class="muted" style="font-size:10.5px">{!! $st[2] ?? 'Expire dans <span data-left-to="'.e($c['expires_at']).'" data-late="24 h dépassées">'.e(Ui::left($c['expires_at'])).'</span>' !!}</span>
                    </div>
                </div>
            @empty
                <div class="empty plain">Aucun code remis pour l'instant.</div>
            @endforelse
        </div>
        @include('partials.pager', ['meta' => $meta])
    </div>
</div>
@endsection
