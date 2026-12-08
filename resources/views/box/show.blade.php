@extends('layouts.app')
@section('title', 'Box de collecte')
@section('content')
@if (! $box)
    <div class="card" style="text-align:center;color:var(--rp-muted)"><span class="ms" style="font-size:40px">recycling</span><p>Aucune box n'est encore installée dans votre officine. RapidPharma vous contactera pour l'installation.</p></div>
@else
@php($pct = $box->fillPercent())
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <div class="actions" style="justify-content:space-between"><b style="font-size:18px">{{ $box->code }}</b>@include('partials.status', ['status' => $box->status])</div>
        <div><b>Niveau de remplissage</b> · {{ $pct }} % ({{ $box->fill }} / {{ $box->capacity }} dépôts)<div class="gauge {{ $pct >= 100 ? 'full' : ($pct >= 85 ? 'warn' : '') }}" style="margin-top:6px;height:12px"><span style="width:{{ $pct }}%"></span></div>@if ($pct >= 85)<small style="color:var(--rp-amber)">La box doit être vidée.</small>@endif</div>
        <div><small>Adresse (celle de l'officine)</small><br>{{ $box->address() }}</div>
        <div><small>Description</small><br>{{ $box->description }}</div>
        <div><small>Dernière collecte</small><br>{{ $box->last_collected_at?->format('d/m/Y H:i') ?? '—' }}</div>
        <form method="POST" action="{{ route('box.collect') }}" onsubmit="return confirm('Confirmez-vous que la box a été vidée ?')">@csrf<button class="btn btn-primary"><span class="ms">recycling</span>Collecter</button></form>
        <small style="color:var(--rp-muted)">« Collecter » remet le niveau à 0 % après avoir vidé la box.</small>
    </div>
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center">
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(200)->generate($box->qr_payload) !!}
        <b style="letter-spacing:1px">{{ $box->code }}</b>
        <small style="color:var(--rp-muted)">Les patients scannent ce QR code avec l'application avant de déposer leurs médicaments.</small>
        <button class="btn btn-outline" onclick="window.print()"><span class="ms">print</span>Imprimer l'étiquette</button>
        @if ($box->photo_path)<img src="{{ asset('storage/'.$box->photo_path) }}" alt="Photo de la box" style="width:100%;border-radius:14px">@endif
    </div>
</div>
<div class="card"><b>Dépôts depuis l'installation</b>
    <table class="table"><thead><tr><th>Date</th><th>Patient</th><th>Médicaments</th></tr></thead>
    <tbody>@forelse ($deposits as $d)<tr><td>{{ $d->scanned_at->format('d/m H:i') }}</td><td>{{ $d->client->public_id }}</td><td>{{ $d->items->map(fn ($i) => $i->product.' ('.$i->quantity.')')->join(', ') }}</td></tr>@empty<tr><td colspan="3" style="color:var(--rp-muted)">Aucun dépôt.</td></tr>@endforelse</tbody></table>{{ $deposits->links() }}
</div>
<div class="card"><b>Historique des collectes</b><table class="table">@foreach ($collections as $c)<tr><td>{{ $c->collected_at->format('d/m/Y H:i') }}</td><td>{{ $c->items }} dépôts</td><td>{{ $c->collected_by_type === 'pharmacy' ? 'Officine' : 'RapidPharma' }}</td></tr>@endforeach</table></div>
@endif
@endsection
