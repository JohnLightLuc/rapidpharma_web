@extends('layouts.app')
@section('title', 'Requête '.$s->ref)
@section('content')
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <div class="card">
        @if ($response)
            <b>Réponse envoyée</b> · {{ ['all' => 'Tout disponible', 'partial' => 'Partiel', 'none' => 'Indisponible'][$response->kind] }} · total {{ number_format($response->total, 0, ',', ' ') }} F
            <table class="table">@foreach ($response->lines as $l)<tr><td>{{ $l['n'] }} × {{ $l['q'] }}</td><td>{{ $l['available'] ? number_format($l['unit_price'], 0, ',', ' ').' F' : 'Indisponible' }}</td><td>{{ $l['equivalent'] ?? '' }}</td></tr>@endforeach</table>
        @elseif (in_array($d->state, ['new', 'seen']))
        <form method="POST" action="{{ route('requests.respond', $d) }}" data-response-form style="display:flex;flex-direction:column;gap:12px">@csrf
            <b>Disponibilité et prix</b>
            @foreach ($s->products ?? [] as $i => $p)
                <div data-line data-q="{{ $p['q'] }}" style="display:grid;grid-template-columns:minmax(0,1fr) 110px 130px;gap:10px;align-items:center;padding:10px;border:1px solid var(--rp-line);border-radius:12px">
                    <input type="hidden" name="lines[{{ $i }}][n]" value="{{ $p['n'] }}"><input type="hidden" name="lines[{{ $i }}][q]" value="{{ $p['q'] }}">
                    <span><b>{{ $p['n'] }}</b> × {{ $p['q'] }}</span>
                    <label><input type="hidden" name="lines[{{ $i }}][available]" value="0"><input type="checkbox" data-avail name="lines[{{ $i }}][available]" value="1" checked> Disponible</label>
                    <input class="input" data-price type="number" min="0" name="lines[{{ $i }}][unit_price]" placeholder="Prix unitaire F">
                    <input class="input" style="grid-column:1/-1" name="lines[{{ $i }}][equivalent]" placeholder="Équivalent proposé si indisponible (facultatif)">
                </div>
            @endforeach
            <div class="actions" style="justify-content:space-between;align-items:center"><span>Total patient : <b data-total>0 F</b></span><button class="btn btn-primary"><span class="ms">send</span>Envoyer la réponse</button></div>
        </form>
        <form method="POST" action="{{ route('requests.ignore', $d) }}" style="margin-top:10px">@csrf<button class="btn btn-outline">Ignorer cette requête</button></form>
        @else
            <p style="color:var(--rp-muted)">Requête {{ $d->state === 'expired' ? 'expirée' : 'ignorée' }}.</p>
        @endif
    </div>
    <aside class="card" style="display:flex;flex-direction:column;gap:10px">
        <div><small>Mode</small><br>{{ ucfirst($s->mode) }}</div>
        @if ($s->media_path)<img src="{{ asset('storage/'.$s->media_path) }}" alt="Ordonnance ou photo" style="width:100%;border-radius:12px">@endif
        <div><small>Distance</small><br>{{ $d->distance_km }} km</div>
        <div><small>Temps restant</small><br><b>{{ $d->remaining() }} min</b></div>
        @if ($s->with_coverage)<div><small>Prise en charge demandée</small><br><b>{{ $coverage?->name }}</b> <span class="pill pill-{{ $accepted ? 'ok' : 'warn' }}">{{ $accepted ? 'Acceptée' : 'Non acceptée' }}</span></div>@endif
    </aside>
</div>
@endsection
