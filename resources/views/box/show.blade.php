@extends('layouts.app')
@section('title', 'Box de collecte')
@section('content')
@if (! $box)
    <div class="card" style="text-align:center;color:var(--rp-muted)"><span class="ms" style="font-size:40px">recycling</span><p>Aucune box n'est encore installée dans votre pharmacie. RapidPharma vous contactera pour l'installation.</p></div>
@else
@php($pct = $box['fill_percent'])
@php($ph = $box['pharmacy'])
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <div class="actions" style="justify-content:space-between"><b style="font-size:18px">{{ $box['code'] }}</b>@include('partials.status', ['status' => $box['status']])</div>
        <div><b>Niveau de remplissage</b> · {{ $pct }} % ({{ $box['fill'] }} / {{ $box['capacity'] }} produits)<div class="gauge {{ $pct >= 100 ? 'full' : ($box['to_empty'] ? 'warn' : '') }}" style="margin-top:6px;height:12px"><span style="width:{{ min(100, $pct) }}%"></span></div>@if ($box['to_empty'])<small style="color:var(--rp-amber)">La box doit être vidée.</small>@endif</div>
        <div><small>Adresse (celle de la pharmacie)</small><br>{{ collect([$ph['address'], $ph['quartier'], $ph['commune'], $ph['ville']])->filter()->join(', ') }}</div>
        @if ($box['description'])<div><small>Description</small><br>{{ $box['description'] }}</div>@endif
        <div><small>Installée le</small><br>@jour($box['installed_at']) · dernière collecte : @jourheure($box['last_collected_at'])</div>
        <form method="POST" action="{{ route('box.collect') }}" onsubmit="return confirm('Confirmez-vous que la box a été vidée ?')">@csrf<button class="btn btn-primary"><span class="ms">recycling</span>Collecter</button></form>
        <small style="color:var(--rp-muted)">« Collecter » remet le niveau à 0 % une fois la box vidée.</small>
    </div>
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center">
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(200)->generate($box['qr']) !!}
        <b style="letter-spacing:1px">{{ $box['code'] }}</b>
        <small style="color:var(--rp-muted)">Les patients scannent ce QR code avec l'application avant de déposer leurs médicaments.</small>
        <button class="btn btn-outline" onclick="window.print()"><span class="ms">print</span>Imprimer l'étiquette</button>
        @if ($box['photo_url'])<img src="{{ $box['photo_url'] }}" alt="Photo de la box" style="width:100%;border-radius:14px">@endif
    </div>
</div>
<div class="card"><b>Dépôts</b>
    <table class="table"><thead><tr><th>Date</th><th>Patient</th><th>Médicaments</th></tr></thead>
    <tbody>@forelse ($deposits as $d)<tr><td>@jourheure($d['deposited_at'])</td><td>{{ $d['patient'] ?? '—' }}</td><td>{{ collect($d['items'])->map(fn ($i) => $i['product'].' ('.$i['quantity'].')')->join(', ') }}</td></tr>@empty<tr><td colspan="3" style="color:var(--rp-muted)">Aucun dépôt.</td></tr>@endforelse</tbody></table>
    @include('partials.pager', ['meta' => $meta])
</div>
<div class="card"><b>Dernières collectes</b><table class="table">@forelse ($collections as $c)<tr><td>@jourheure($c['collected_at'])</td><td>{{ $c['items'] }} produit(s)</td><td>{{ $c['by'] ?? '—' }}</td></tr>@empty<tr><td style="color:var(--rp-muted)">Aucune collecte.</td></tr>@endforelse</table></div>
@endif
@endsection
