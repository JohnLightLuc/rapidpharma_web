@extends('layouts.app')
@section('title', 'Remise d\'un code')
@section('content')
@php($states = ['unused' => ['Valide', 'info'], 'searching' => ['Recherche en cours', 'warn'], 'used' => ['Utilisé', 'ok'], 'expired' => ['Expiré', 'mute']])
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;align-items:start">
    @if ($code)
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:14px;text-align:center">
        <span style="color:var(--rp-muted)">Dictez ou montrez ce code au patient</span>
        <div class="code-big">{{ $code['code'] }}</div>
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(150)->generate($code['code']) !!}
        <span class="pill pill-ok">Valable jusqu'au @jourheure($code['expires_at']) · un seul patient</span>
        <form method="POST" action="{{ route('codes.store') }}">@csrf<button class="btn btn-primary"><span class="ms">refresh</span>Code remis · nouveau code</button></form>
    </div>
    @endif
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <b><span class="ms" style="color:var(--rp-green-700)">notifications</span> Envoyer dans l'application du patient</b>
        <small style="color:var(--rp-muted)">Le code arrive dans l'application RapidPharma du patient, prêt à être utilisé.</small>
        <form method="POST" action="{{ route('codes.lookup') }}" class="actions" style="align-items:end">@csrf
            <div class="field" style="flex:1"><label for="client">N° de téléphone ou ID RapidPharma</label><input class="input" id="client" name="client" value="{{ old('client') }}" placeholder="07 •• •• •• •• ou RP-48213" required></div>
            <button class="btn btn-outline"><span class="ms">person_search</span>Rechercher</button>
        </form>
        @if ($found)
            <div style="display:flex;align-items:center;gap:10px;padding:12px;border-radius:12px;background:var(--rp-green-50)">
                <span class="ms" style="font-size:30px;color:var(--rp-green-700)">account_circle</span>
                <span style="flex:1"><b>{{ $found['name'] }}</b><br><small>{{ $found['id'] }} · {{ $found['phone'] }}</small></span>
                <form method="POST" action="{{ route('codes.notify') }}">@csrf<input type="hidden" name="client" value="{{ $found['id'] }}"><button class="btn btn-primary"><span class="ms">send</span>Envoyer le code</button></form>
            </div>
            <small style="color:var(--rp-muted)">Vérifiez l'identité avec le patient avant l'envoi.</small>
        @endif
    </div>
</div>
<div class="card"><b>Codes remis</b>
    <table class="table"><thead><tr><th>Code</th><th>Canal</th><th>Remis par</th><th>Remis le</th><th>Expire</th><th>Statut</th></tr></thead>
    <tbody>@forelse ($history as $c)<tr><td><b>{{ $c['code'] }}</b></td><td>{{ $c['channel'] === 'notification' ? 'Application' : 'Comptoir' }}</td><td>{{ $c['issued_by'] ?? '—' }}</td><td>@heure($c['issued_at'])</td><td>@heure($c['expires_at'])</td><td><span class="pill pill-{{ $states[$c['state']][1] }}">{{ $states[$c['state']][0] }}</span></td></tr>@empty<tr><td colspan="6" style="color:var(--rp-muted)">Aucun code remis.</td></tr>@endforelse</tbody></table>
    @include('partials.pager', ['meta' => $meta])
</div>
@endsection
