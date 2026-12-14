@extends('layouts.app')
@section('title', 'Discussions')
@section('content')
@use('App\Api\Ui')
@php($short = fn ($masked) => preg_replace('/(•• ){3}/u', '•• •• ', $masked))
@php($ini = fn ($masked) => 'P'.substr(preg_replace('/\D/', '', $masked), -2))
@include('partials.phead', ['icon' => 'forum', 'title' => 'Conseiller les patients', 'text' => 'Répondez aux questions, partagez une photo ou une ordonnance. Pas de diagnostic.',
    'steps' => ['Choisir une conversation', 'Répondre', 'Clôturer']])
<div @class(['chat', 'has-current' => $current]) @if ($current && $current['status'] === 'open') data-autorefresh="20" @endif>
    <div class="chat-list">
        <div class="seg">
            <a href="{{ route('conversations.index') }}" @class(['on' => $status === 'open'])>En cours</a>
            <a href="{{ route('conversations.index', ['status' => 'closed']) }}" @class(['on' => $status === 'closed'])>Clôturées</a>
        </div>
        <div class="chat-scroll">
            @forelse ($conversations as $c)
                @php($last = $c['last_message'])
                <a href="{{ route('conversations.show', $c['id']) }}" @class(['conv', 'on' => ($current['id'] ?? null) === $c['id']])>
                    <span class="av a" style="width:40px;height:40px;font-size:12px">{{ $ini($c['with']['name']) }}</span>
                    <div class="tx">
                        <div class="row" style="gap:6px"><b>Patient · {{ $short($c['with']['name']) }}</b><span class="muted tiny">{{ \Carbon\Carbon::parse($c['last_message_at'])->timezone(config('app.timezone'))->format('H:i') }}</span>@if ($c['unread'])<span class="unread">{{ $c['unread'] }}</span>@endif</div>
                        <em>{{ $c['topic'] }}@if ($c['product']) · {{ $c['product'] }}@endif</em>
                        <span>@if ($last){{ $last['from'] === 'pharmacy' ? 'Vous : ' : '' }}{{ $last['body'] ?: ($last['attachment_kind'] === 'ordonnance' ? 'Ordonnance' : 'Photo') }}@endif</span>
                    </div>
                </a>
            @empty
                <div class="empty plain">Aucune discussion {{ $status === 'open' ? 'en cours' : 'clôturée' }}.</div>
            @endforelse
            @include('partials.pager', ['meta' => $meta])
        </div>
    </div>
    <div class="chat-pane">
        @if ($current)
            <div class="chat-head">
                <a class="round sm no-desk" href="{{ route('conversations.index', ['list' => 1, 'status' => $current['status'] === 'closed' ? 'closed' : null]) }}" aria-label="Retour à la liste"><span class="ms">arrow_back</span></a>
                <div class="grow"><b>Patient · {{ $short($current['with']['name']) }}</b><span>{{ $current['topic'] }}@if ($current['product']) · {{ $current['product'] }}@endif · {{ $current['status'] === 'open' ? 'en cours' : 'clôturée' }}</span></div>
                @if ($current['status'] === 'open')
                    <button type="button" class="btn sm soft" data-open="close-conv">Clôturer</button>
                @else
                    <form method="POST" action="{{ route('conversations.reopen', $current['id']) }}">@csrf<button class="btn sm soft">Rouvrir</button></form>
                @endif
            </div>
            <div class="thread" data-thread>
                @foreach ($current['messages'] as $m)
                    @if ($m['from'] === 'system')
                        <div class="bubble sys">{{ $m['body'] }}</div>
                    @else
                    <div @class(['msg', 'me' => $m['from'] === 'pharmacy'])>
                        <div class="bubble">
                            @if ($m['attachment_url'])<a class="img" href="{{ $m['attachment_url'] }}" target="_blank" rel="noopener" style="background-image:url('{{ $m['attachment_url'] }}')" aria-label="{{ $m['attachment_kind'] === 'ordonnance' ? 'Ordonnance' : 'Photo' }}"></a>@endif
                            @if ($m['body'])<p>{{ $m['body'] }}</p>@endif
                            <small>@if ($m['from'] === 'pharmacy' && $m['author']){{ $m['author'] }} · @endif{{ \Carbon\Carbon::parse($m['sent_at'])->timezone(config('app.timezone'))->format('H:i') }}</small>
                        </div>
                    </div>
                    @endif
                @endforeach
                @if ($current['status'] !== 'open')
                    <div class="bubble sys">Discussion clôturée @if ($current['closed_by'] ?? null) par {{ $current['closed_by'] }}@endif · {{ Ui::when($current['closed_at']) }}</div>
                @endif
            </div>
            @if ($current['status'] === 'open')
                <div class="quick">
                    @foreach (['Prenez-le après le repas', 'Passez avec l\'ordonnance', 'Consultez un médecin'] as $q)<button type="button" data-quick="{{ $q }}">{{ $q }}</button>@endforeach
                </div>
                <form class="composer" method="POST" action="{{ route('conversations.send', $current['id']) }}" enctype="multipart/form-data" data-composer>@csrf
                    <label class="attach" title="Joindre une photo ou une ordonnance"><span class="ms">attach_file</span><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" hidden></label>
                    <input type="text" name="body" maxlength="2000" placeholder="Votre conseil…" aria-label="Message" autocomplete="off">
                    <button class="send" aria-label="Envoyer"><span class="ms">send</span></button>
                </form>
            @endif
        @else
            <div class="empty plain" style="margin:auto">Sélectionnez une discussion.</div>
        @endif
    </div>
</div>
@if ($current && $current['status'] === 'open')
@push('modals')
<div class="modal-wrap" id="close-conv" hidden data-modal>
    <div class="modal-bg" data-close></div>
    <form class="modal" method="POST" action="{{ route('conversations.close', $current['id']) }}" style="width:min(440px,calc(100vw - 24px))">@csrf
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Clôturer la discussion ?</h2>
        <span class="muted" style="font-size:13px">Le patient ne pourra plus écrire dans cette discussion. Les ordonnances échangées sont supprimées.</span>
        <div class="row2"><button type="button" class="btn line" data-close>Annuler</button><button class="btn">Clôturer</button></div>
    </form>
</div>
@endpush
@endif
@endsection
