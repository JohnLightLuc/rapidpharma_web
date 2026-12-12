@extends('layouts.app')
@section('title', 'Discussions')
@section('content')
<div class="actions">
    <a class="btn {{ $status === 'open' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('conversations.index') }}">Ouvertes @if ($unread)<span class="pill pill-mute">{{ $unread }} non lu(s)</span>@endif</a>
    <a class="btn {{ $status === 'closed' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('conversations.index', ['status' => 'closed']) }}">Clôturées</a>
</div>
<div style="display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:start" @if ($current && $current['status'] === 'open') data-autorefresh="15" @endif>
    <div class="card" style="padding:8px">
        @forelse ($conversations as $c)
            <a href="{{ route('conversations.show', $c['id']) }}" style="display:flex;gap:10px;padding:10px;border-radius:12px;color:inherit;background:{{ ($current['id'] ?? null) === $c['id'] ? 'var(--rp-green-50)' : 'transparent' }}">
                <span class="ms" style="font-size:28px;color:var(--rp-green-700)">account_circle</span>
                <span style="flex:1;min-width:0"><b>{{ $c['with']['name'] }}</b> · <small>{{ $c['topic'] }}</small><br><small style="color:var(--rp-muted)">{{ \Illuminate\Support\Str::limit($c['last_message']['body'] ?? ($c['last_message'] ? 'Photo' : ''), 40) }} · @heure($c['last_message_at'])</small></span>
                @if ($c['unread'])<span class="nav-badge">{{ $c['unread'] }}</span>@endif
            </a>
        @empty<p style="padding:10px;color:var(--rp-muted)">Aucune discussion.</p>@endforelse
        @include('partials.pager', ['meta' => $meta])
    </div>
    <div class="card">
        @if ($current)
            <div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:10px">
                <span><b>{{ $current['with']['name'] }}</b> · {{ $current['topic'] }}@if ($current['product']) · {{ $current['product'] }}@endif</span>
                @if ($current['status'] === 'open')
                    <form method="POST" action="{{ route('conversations.close', $current['id']) }}">@csrf<button class="btn btn-outline" onclick="return confirm('Clôturer la discussion ? Les ordonnances échangées seront supprimées.')">Clôturer</button></form>
                @else
                    <form method="POST" action="{{ route('conversations.reopen', $current['id']) }}">@csrf<button class="btn btn-outline">Rouvrir</button></form>
                @endif
            </div>
            <div class="thread">@foreach ($current['messages'] as $m)
                <div style="display:flex;flex-direction:column;gap:3px;align-items:{{ $m['from'] === 'client' ? 'flex-start' : 'flex-end' }}">
                    <span class="msg-meta">{{ $m['from'] === 'client' ? 'Patient' : ($m['author'] ?? 'Pharmacie') }} · @heure($m['sent_at'])</span>
                    <div class="msg {{ $m['from'] === 'pharmacy' ? 'admin' : '' }}">
                        @if ($m['attachment_url'])<a href="{{ $m['attachment_url'] }}" target="_blank" rel="noopener"><img src="{{ $m['attachment_url'] }}" alt="{{ $m['attachment_kind'] === 'ordonnance' ? 'Ordonnance' : 'Photo' }}" style="max-width:220px;border-radius:10px;display:block"></a>@endif
                        {{ $m['body'] }}
                    </div>
                </div>
            @endforeach</div>
            @if ($current['status'] === 'open')
            <form method="POST" action="{{ route('conversations.send', $current['id']) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;margin-top:12px">@csrf
                <div class="actions"><input class="input" name="body" maxlength="2000" placeholder="Votre message…" style="flex:1" aria-label="Message"><button class="btn btn-primary" aria-label="Envoyer"><span class="ms">send</span></button></div>
                <div class="actions" style="align-items:center"><input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" aria-label="Photo"><select class="input" name="kind" style="width:auto" aria-label="Type de photo"><option value="photo">Photo</option><option value="ordonnance">Ordonnance</option></select></div>
            </form>
            @else
            <p style="color:var(--rp-muted);margin-top:12px">Discussion clôturée @if ($current['closed_by'] ?? null) par {{ $current['closed_by'] }}@endif le @jourheure($current['closed_at']).</p>
            @endif
        @else<p style="color:var(--rp-muted);text-align:center">Sélectionnez une discussion.</p>@endif
    </div>
</div>
@endsection
