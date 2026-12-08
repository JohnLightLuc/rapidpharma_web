@extends('layouts.app')
@section('title', 'Remise d\'un code')
@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:14px;text-align:center">
        <span style="color:var(--rp-muted)">Dictez ou montrez ce code au patient</span>
        <div class="code-big">{{ $code->code }}</div>
        <span class="pill pill-ok">Valable jusqu'au {{ $code->expires_at->format('d/m à H:i') }} · usage unique</span>
        <form method="POST" action="{{ route('codes.store') }}">@csrf<button class="btn btn-primary"><span class="ms">refresh</span>Code remis · nouveau code</button></form>
    </div>
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <b><span class="ms" style="color:var(--rp-green-700)">notifications</span> Envoyer par notification</b>
        <small style="color:var(--rp-muted)">Le code arrive directement dans l'application du client ; en touchant la notification, l'écran « Entrez votre code de recherche » s'ouvre avec le code pré-rempli.</small>
        <form method="POST" action="{{ route('codes.lookup') }}" class="actions" style="align-items:end">@csrf
            <div class="field" style="flex:1"><label>N° de téléphone ou ID RapidPharma</label><input class="input" name="client" value="{{ old('client') }}" placeholder="07 •• •• •• •• ou RP-48213" required></div>
            <button class="btn btn-outline"><span class="ms">person_search</span>Rechercher</button>
        </form>
        @if ($found)
            <div style="display:flex;align-items:center;gap:10px;padding:12px;border-radius:12px;background:var(--rp-green-50)">
                <span class="ms" style="font-size:30px;color:var(--rp-green-700)">account_circle</span>
                <span style="flex:1"><b>{{ $found['name'] }}</b><br><small>{{ $found['public_id'] }} · {{ $found['phone'] }}</small></span>
                <form method="POST" action="{{ route('codes.notify') }}">@csrf<input type="hidden" name="client_id" value="{{ $found['id'] }}"><button class="btn btn-primary"><span class="ms">send</span>Envoyer le code</button></form>
            </div>
        @endif
    </div>
</div>
<div class="card"><b>Historique des codes</b>
    <table class="table"><thead><tr><th>Code</th><th>Canal</th><th>Remis à</th><th>Expire</th><th>Statut</th></tr></thead>
    <tbody>@foreach ($history as $c)<tr><td><b>{{ $c->code }}</b></td><td>{{ $c->channel === 'notification' ? 'Notification' : 'Comptoir' }}</td><td>{{ $c->issued_at->format('d/m H:i') }}</td><td>{{ $c->expires_at->format('d/m H:i') }}</td><td><span class="pill pill-{{ $c->used_at ? 'ok' : ($c->expires_at->isPast() ? 'mute' : 'info') }}">{{ $c->used_at ? 'Utilisé' : ($c->expires_at->isPast() ? 'Expiré' : 'Valide') }}</span></td></tr>@endforeach</tbody></table>
</div>
@endsection
