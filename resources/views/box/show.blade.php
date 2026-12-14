@extends('layouts.app')
@section('title', 'Box de collecte des médicaments périmés')
@section('content')
@use('App\Api\Ui')
@include('partials.phead', ['icon' => 'recycling', 'title' => 'Suivre la box de collecte', 'text' => 'Les patients scannent le QR code de la box avant de déposer leurs médicaments périmés.', 'steps' => ['Statut', 'Remplissage', 'QR code']])
@if (! $box)
    <div class="card p20"><div class="empty plain">Votre officine n'a pas encore de box de collecte. RapidPharma l'installe et l'enregistre pour vous.</div></div>
@else
@php($warn = $box['fill_percent'] >= 75)
@php($p = $box['pharmacy'])
<div class="box-grid">
    <div class="card p20" style="gap:16px">
        <div class="row" style="gap:12px">
            <span class="ico gr" style="width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center"><span class="ms" style="font-size:24px">recycling</span></span>
            <div class="grow"><span class="muted tiny" style="font-weight:500">Box de l'officine</span><br><b style="font:600 22px var(--font);letter-spacing:.5px">{{ $box['code'] }}</b></div>
            <span @class(['status-dot', 'off' => $box['status'] !== 'active'])>{{ $box['status'] === 'active' ? 'Active' : 'Inactive' }}</span>
        </div>
        <div class="col" style="gap:8px">
            <div class="row"><span class="grow" style="font:600 14px var(--font)">Niveau de remplissage</span><b style="font:600 18px var(--font);color:{{ $warn ? '#D9822B' : 'var(--g7)' }}">{{ $box['fill_percent'] }}%</b></div>
            <div @class(['gauge', 'warn' => $warn])><i style="width:{{ min(100, $box['fill_percent']) }}%"></i></div>
            <span class="muted small">{{ $box['fill'] }} produits sur {{ $box['capacity'] }} · {{ $box['deposits_count'] }} dépôts depuis la dernière collecte</span>
        </div>
        @if ($warn || $box['to_empty'])
            <div class="note"><span class="ms">warning</span><span>La box est presque pleine. Videz-la et remettez les médicaments à votre grossiste répartiteur pour destruction, puis marquez la collecte.</span></div>
        @endif
        <button type="button" class="btn lg" data-open="collect"><span class="ms">local_shipping</span>Marquer la box comme collectée</button>
        <div class="facts">
            <div class="fact"><span class="ms">pin</span><div><small>Code</small><b>{{ $box['code'] }}</b></div></div>
            <div class="fact"><span class="ms">location_on</span><div><small>Adresse (celle de l'officine)</small><b>{{ $p['name'] }} · {{ collect([$p['commune'] ?? null, $p['quartier'] ?? null])->filter()->join(' ') }}, {{ $p['ville'] }}</b></div></div>
            <div class="fact"><span class="ms">event_available</span><div><small>Installée le</small><b>{{ Ui::day($box['installed_at'], true) }}</b></div></div>
            <div class="fact"><span class="ms">local_shipping</span><div><small>Dernière collecte (par l'officine)</small><b>{{ $box['last_collected_at'] ? Ui::day($box['last_collected_at'], true) : 'Aucune pour l\'instant' }}</b></div></div>
        </div>
    </div>
    <div class="col" style="gap:16px">
        <div class="card p20" style="align-items:center;text-align:center" id="qr-card">
            <span class="card-title" style="align-self:flex-start">QR code de la box</span>
            <div class="qr">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(176)->margin(0)->color(10, 74, 64)->generate($box['qr']) !!}</div>
            <b style="font:600 15px var(--font);letter-spacing:2px">{{ $box['code'] }}</b>
            <span class="muted small" style="max-width:340px">Les patients scannent ce code avec l'application avant chaque dépôt. Il doit rester visible sur la box.</span>
            <button type="button" class="btn green-line no-print" data-print-el="#qr-card"><span class="ms">print</span>Imprimer l'étiquette</button>
        </div>
        <div class="card p20">
            <span class="card-title">Photo et description</span>
            <div @class(['photo-slot', 'empty-slot' => ! $box['photo_url']]) @if ($box['photo_url']) style="background-image:url('{{ $box['photo_url'] }}')" @endif>
                @unless ($box['photo_url'])<span class="ms" style="font-size:30px">image</span>Photo de la box (ajoutée par l'administration) @endunless
            </div>
            @if ($box['description'])<span style="font:400 14px/1.5 var(--font)">{{ $box['description'] }}</span>@endif
        </div>
    </div>
</div>
<div class="card p20">
    <div class="row"><span class="card-title grow">Derniers dépôts</span><span class="muted small">{{ $meta['total'] }} dépôt(s)</span></div>
    <div>
        @forelse ($deposits as $d)
            <div class="log">
                <span class="ico gr"><span class="ms">move_to_inbox</span></span>
                <div class="tx"><p>Patient · {{ $d['patient'] }}</p><span>{{ collect($d['items'])->map(fn ($i) => $i['product'].' · '.$i['quantity'])->join(', ') }}</span></div>
                <time>{{ Ui::when($d['deposited_at']) }}</time>
            </div>
        @empty
            <div class="empty plain">Aucun dépôt depuis la dernière collecte.</div>
        @endforelse
    </div>
    @include('partials.pager', ['meta' => $meta])
</div>
@push('modals')
<div class="modal-wrap" id="collect" hidden data-modal>
    <div class="modal-bg" data-close></div>
    <form class="modal" method="POST" action="{{ route('box.collect') }}" style="width:min(440px,calc(100vw - 24px))">@csrf
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Marquer la box comme collectée ?</h2>
        <span class="muted" style="font-size:13px">Confirmez que la box a été vidée et les médicaments remis à votre grossiste répartiteur. Le niveau revient à 0 %.</span>
        <div class="row2"><button type="button" class="btn line" data-close>Annuler</button><button class="btn">Confirmer la collecte</button></div>
    </form>
</div>
@endpush
@endif
@endsection
