@extends('layouts.app')
@section('title', 'Requête reçue à '.\App\Api\ApiServiceProvider::format($r['received_at'], 'H:i'))
@section('content')
@php($open = in_array($r['state'], ['new', 'seen']))
@php($kinds = ['all' => 'Tout disponible', 'partial' => 'Partiellement disponible', 'none' => 'Indisponible'])
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <div class="card">
        @if ($r['response'])
            <b>Réponse envoyée</b> · {{ $kinds[$r['response']['kind']] }} · total @money($r['response']['total'])@if ($r['handled_by']) · par {{ $r['handled_by'] }}@endif
            <table class="table">@foreach ($r['response']['lines'] as $l)<tr><td>{{ $l['n'] }} × {{ $l['q'] }}</td><td>{{ $l['available'] ? \App\Api\ApiServiceProvider::money($l['unit_price']) : 'Indisponible' }}</td><td>{{ $l['equivalent'] ?? '' }}</td></tr>@endforeach</table>
            @if ($r['reservation'])<p>Le patient a réservé : <a href="{{ route('reservations.show', $r['reservation']['id']) }}">mise de côté {{ $r['reservation']['pickup_code'] }}</a> @include('partials.status', ['status' => $r['reservation']['status']])</p>@endif
        @elseif ($open)
        <form method="POST" action="{{ route('requests.respond', $r['id']) }}" data-response-form style="display:flex;flex-direction:column;gap:12px">@csrf
            <b>Disponibilité et prix</b>
            @if ($r['products'])
                @foreach ($r['products'] as $i => $p)
                    <div data-line style="display:grid;grid-template-columns:minmax(0,1fr) 120px 140px;gap:10px;align-items:center;padding:10px;border:1px solid var(--rp-line);border-radius:12px">
                        <input type="hidden" name="lines[{{ $i }}][n]" value="{{ $p['n'] }}"><input type="hidden" name="lines[{{ $i }}][q]" value="{{ $p['q'] ?? 1 }}" data-q>
                        <span><b>{{ $p['n'] }}</b> × {{ $p['q'] ?? 1 }}</span>
                        <label><input type="checkbox" data-avail name="lines[{{ $i }}][available]" value="1" @checked(old("lines.$i.available", true))> Disponible</label>
                        <input class="input" data-price type="number" min="1" name="lines[{{ $i }}][unit_price]" value="{{ old("lines.$i.unit_price") }}" placeholder="Prix unitaire F" aria-label="Prix unitaire">
                        <input class="input" style="grid-column:1/-1" name="lines[{{ $i }}][equivalent]" value="{{ old("lines.$i.equivalent") }}" placeholder="Équivalent proposé si indisponible (facultatif)">
                    </div>
                @endforeach
            @else
                <small style="color:var(--rp-muted)">Lisez l'{{ $r['mode'] === 'ordonnance' ? 'ordonnance' : 'image' }} et saisissez les produits. Les lignes vides sont ignorées.</small>
                @for ($i = 0; $i < 8; $i++)
                    <div data-line style="display:grid;grid-template-columns:minmax(0,1fr) 70px 120px 140px;gap:10px;align-items:center">
                        <input class="input" name="lines[{{ $i }}][n]" value="{{ old("lines.$i.n") }}" placeholder="Produit {{ $i + 1 }}" aria-label="Produit {{ $i + 1 }}">
                        <input class="input" data-q type="number" min="1" max="99" name="lines[{{ $i }}][q]" value="{{ old("lines.$i.q", 1) }}" aria-label="Quantité">
                        <label><input type="checkbox" data-avail name="lines[{{ $i }}][available]" value="1" @checked(old("lines.$i.available", true))> Disponible</label>
                        <input class="input" data-price type="number" min="1" name="lines[{{ $i }}][unit_price]" value="{{ old("lines.$i.unit_price") }}" placeholder="Prix unitaire F" aria-label="Prix unitaire">
                    </div>
                @endfor
            @endif
            <div class="actions" style="justify-content:space-between;align-items:center"><span>Total patient : <b data-total>0 F</b></span><button class="btn btn-primary"><span class="ms">send</span>Envoyer la réponse</button></div>
        </form>
        <div class="actions" style="margin-top:10px">
            <form method="POST" action="{{ route('requests.respond', $r['id']) }}">@csrf<input type="hidden" name="none" value="1"><button class="btn btn-outline" onclick="return confirm('Répondre que rien n\'est disponible ?')">Rien n'est disponible</button></form>
            <form method="POST" action="{{ route('requests.ignore', $r['id']) }}">@csrf<button class="btn btn-outline">Ignorer cette requête</button></form>
        </div>
        @else
            <p style="color:var(--rp-muted)">Requête {{ $r['state'] === 'ignored' ? 'ignorée' : 'terminée sans réponse de votre part' }}.</p>
        @endif
    </div>
    <aside class="card" style="display:flex;flex-direction:column;gap:10px">
        <div><small>Statut</small><br>@include('partials.status', ['status' => $r['state']])</div>
        <div><small>Mode</small><br>{{ ucfirst($r['mode']) }}</div>
        @if ($r['photo_url'])<a href="{{ $r['photo_url'] }}" target="_blank" rel="noopener"><img src="{{ $r['photo_url'] }}" alt="Ordonnance ou photo envoyée par le patient" style="width:100%;border-radius:12px"></a>@endif
        <div><small>Zone</small><br>{{ $r['zone'] ?: '—' }} · {{ $r['distance_km'] }} km</div>
        @if ($open)<div><small>Temps restant</small><br><b data-deadline="{{ $r['closes_at'] }}"></b></div>@endif
        @if ($r['coverage'])
            <div><small>Prise en charge demandée</small><br><b>{{ $r['coverage']['organisme'] }}</b> ({{ $r['coverage']['kind'] === 'bon' ? 'bon' : 'assurance' }})</div>
            @if ($r['coverage']['voucher_number'])<div><small>Bon n°</small><br>{{ $r['coverage']['voucher_number'] }}@if ($r['coverage']['voucher_expires_on']) · valable jusqu'au @jour($r['coverage']['voucher_expires_on'])@endif</div>@endif
            @if ($r['coverage']['voucher_photo_url'])<a href="{{ $r['coverage']['voucher_photo_url'] }}" target="_blank" rel="noopener">Voir le bon</a>@endif
        @endif
        <small style="color:var(--rp-muted)">L'identité et la position du patient ne sont pas transmises.</small>
    </aside>
</div>
@endsection
