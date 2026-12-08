@extends('layouts.app')
@section('title', 'Discussions')
@section('content')
<div style="display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:start">
    <div class="card" style="padding:8px">
        @forelse ($conversations as $c)
            <a href="{{ route('conversations.show', $c) }}" style="display:flex;gap:10px;padding:10px;border-radius:12px;color:inherit;background:{{ $current?->id === $c->id ? 'var(--rp-green-50)' : 'transparent' }}">
                <span class="ms" style="font-size:28px;color:var(--rp-green-700)">account_circle</span>
                <span style="flex:1;min-width:0"><b>{{ $c->client->prenoms }} {{ mb_substr($c->client->nom, 0, 1) }}.</b><br><small>{{ $c->last_message_at?->diffForHumans() }}</small></span>
                @if ($c->unread_pharmacy)<span class="nav-badge">{{ $c->unread_pharmacy }}</span>@endif
            </a>
        @empty<p style="padding:10px;color:var(--rp-muted)">Aucune discussion.</p>@endforelse
    </div>
    <div class="card">
        @if ($current)
            <div class="thread">@foreach ($current->messages as $m)<div style="display:flex;flex-direction:column;gap:3px;align-items:{{ $m->from === 'client' ? 'flex-start' : 'flex-end' }}"><span class="msg-meta">{{ $m->from === 'client' ? $current->client->prenoms : ($m->author->name ?? 'Officine') }} · {{ $m->created_at->format('d/m H:i') }}</span><div class="msg {{ $m->from === 'pharmacy' ? 'admin' : '' }}">{{ $m->body }}</div></div>@endforeach</div>
            <form method="POST" action="{{ route('conversations.send', $current) }}" class="actions" style="margin-top:12px">@csrf<input class="input" name="body" required placeholder="Votre message…" style="flex:1"><button class="btn btn-primary"><span class="ms">send</span></button></form>
        @else<p style="color:var(--rp-muted);text-align:center">Sélectionnez une discussion.</p>@endif
    </div>
</div>
@endsection
