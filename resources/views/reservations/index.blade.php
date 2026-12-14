@extends('layouts.app')
@section('title', 'Mises de côté')
@section('content')
@use('App\Api\Ui')
@use('App\Http\Controllers\Officine\ReservationController')
@php($me = auth('officine')->user())
@php($hm = fn ($date) => \Carbon\Carbon::parse($date)->timezone(config('app.timezone'))->format('H:i'))
<div data-autorefresh="60" hidden></div>
@include('partials.phead', ['icon' => 'inventory', 'title' => 'Gérer les mises de côté', 'text' => 'Confirmez les demandes, puis validez le retrait avec le code présenté par le patient.',
    'steps' => ['Confirmer', 'Saisir le code de retrait', 'Encaisser au comptoir']])
@unless ($enabled)
    <div class="note"><span class="ms">info</span><span>Les mises de côté sont désactivées pour le moment. Les patients ne peuvent pas en demander de nouvelles.</span></div>
@endunless
<div class="md resa">
    <div class="md-list">
        <div class="resa-tabs">
            @foreach (ReservationController::TABS as $key => $label)
                <a href="{{ route('reservations.index', ['tab' => $key]) }}" @class(['on' => $tab === $key])>{{ $label }}<b>{{ $counts[$key] ?? 0 }}</b></a>
            @endforeach
        </div>
        <div class="md-count"><span>{{ $meta['total'] }} mise(s) de côté</span></div>
        <div class="md-scroll">
            @forelse ($reservations as $row)
                @php([$sl, $sc] = Ui::RESERVATIONS[$row['status']] ?? Ui::RESERVATIONS['expired'])
                <a href="{{ route('reservations.index', ['tab' => $tab, 'id' => $row['id'], 'page' => $meta['current_page']]) }}" @class(['resa-row', 'on' => $r && $r['id'] === $row['id']])>
                    <div class="row"><span class="muted grow small">{{ Ui::when($row['created_at']) }} · Patient · {{ $row['patient'] }}</span><span class="tag {{ $sc }}">{{ $sl }}</span></div>
                    <b class="ellipsis" style="font:600 14px var(--font)">{{ Ui::items($row['items']) }}</b>
                    <div class="row" style="gap:10px">
                        @if (in_array($row['status'], ['to_confirm', 'to_pickup'], true))
                            <span class="cd row" style="gap:4px" data-left-box><span class="ms" style="font-size:14px">timer</span><span data-left-to="{{ $row['expires_at'] }}">{{ Ui::left($row['expires_at']) ?? 'Délai dépassé' }}</span></span>
                        @endif
                        <span class="muted small">Total {{ Ui::fcfa($row['total_counter']) }} · frais {{ Ui::fcfa($row['fee']) }}</span>
                    </div>
                </a>
            @empty
                <div class="empty plain">Aucune mise de côté ici.</div>
            @endforelse
        </div>
        @include('partials.pager', ['meta' => $meta])
    </div>

    @if ($r)
    @php([$sl, $sc, $si] = Ui::RESERVATIONS[$r['status']] ?? Ui::RESERVATIONS['expired'])
    @php($active = in_array($r['status'], ['to_confirm', 'to_pickup'], true))
    @php($idx = ['to_confirm' => 1, 'to_pickup' => 2, 'picked' => 3, 'expired' => 2, 'refused' => 1][$r['status']] ?? 2)
    @php($steps = [
        ['bookmark_add', 'Réservation demandée', Ui::when($r['created_at']).' · frais payés en ligne'],
        $r['status'] === 'refused' ? ['block', 'Refusée', 'Frais remboursés au patient'] : ['inventory', 'Confirmée · produits mis de côté', $idx >= 2 ? 'Retrait avant '.$hm($r['expires_at']) : 'En attente de votre confirmation'],
        $r['status'] === 'expired' ? ['event_busy', 'Expirée', 'Non retirée dans le délai'] : ['task_alt', 'Produits remis', $r['pickup'] ? Ui::when($r['pickup']['at']).' · '.$r['pickup']['agent'] : 'Au comptoir, sur code'],
    ])
    <div class="col" style="gap:14px">
        <div class="resa-head">
            <span class="ico"><span class="ms">{{ $si }}</span></span>
            <div class="grow" style="display:flex;flex-direction:column">
                <span style="font:600 19px var(--font)">Mise de côté {{ $r['pickup_code'] }}</span>
                <span class="muted small">{{ Ui::when($r['created_at']) }} · Patient · {{ $r['patient'] }}</span>
            </div>
            <span class="tag lg {{ $sc }}"><span class="ms">{{ $si }}</span>{{ $sl }}</span>
        </div>
        <div class="resa-grid">
            <div class="col">
                <div class="card r18" style="gap:12px">
                    <span class="card-title xs">Suivi</span>
                    @foreach ($steps as $i => [$icon, $label, $sub])
                        @php($neg = ($r['status'] === 'expired' && $i === 2) || ($r['status'] === 'refused' && $i === 1))
                        @php($cur = $i === $idx && ! $neg)
                        <div class="track">
                            <span @class(['dotc', 'done' => $i < $idx && ! $neg, 'cur' => $cur, 'neg' => $neg])><span class="ms">{{ $cur ? 'hourglass_top' : $icon }}</span></span>
                            <div><b>{{ $label }}</b><span>{{ $sub }}</span></div>
                        </div>
                    @endforeach
                </div>
                @if ($active)
                    <div class="countdown" data-left-box>
                        <span class="ms">timer</span>
                        <div><small>Retrait avant {{ $hm($r['expires_at']) }}</small><b data-left-to="{{ $r['expires_at'] }}">{{ Ui::left($r['expires_at']) ?? 'Délai dépassé' }}</b></div>
                    </div>
                @endif
                @if ($r['request'])
                <div class="card r18" style="gap:12px">
                    <span class="card-title xs">Recherche d'origine</span>
                    <div class="kv"><span class="ms">manage_search</span><div class="grow"><small>Code de recherche</small><b>{{ $r['request']['code'] }}</b></div>
                        @if ($me->can('reply'))<a class="btn xs soft" href="{{ route('requests.show', $r['request']['id']) }}">Voir la requête</a>@endif</div>
                    <div class="kv"><span class="ms">schedule</span><div><small>Requête · {{ ['ordonnance' => 'ordonnance', 'photo' => 'photo + nom', 'liste' => 'par nom'][$r['request']['mode']] ?? $r['request']['mode'] }}</small><strong>Reçue {{ Ui::when($r['request']['received_at']) }}</strong></div></div>
                    <div class="kv"><span class="ms">verified_user</span><div><small>Prise en charge · distance</small><strong>{{ Ui::coverage($r['request']['coverage']) }} · {{ Ui::distance($r['request']['distance_km']) }}</strong></div></div>
                </div>
                @endif
            </div>
            <div class="col">
                <div class="card r18" style="gap:12px">
                    <span class="card-title xs">Produits réservés</span>
                    @foreach ($r['items'] as $l)
                        <div class="prod">
                            <span class="thumb sm"><span class="ms">medication</span></span>
                            <div class="grow" style="display:flex;flex-direction:column"><b>{{ $l['n'] }}</b><span>Quantité {{ $l['q'] }} × {{ Ui::fcfa($l['unit_price']) }}</span></div>
                            <strong>{{ Ui::fcfa($l['q'] * $l['unit_price']) }}</strong>
                        </div>
                    @endforeach
                    <div class="sum-line"><span>Total au comptoir</span><b>{{ Ui::fcfa($r['total_counter']) }}</b></div>
                    <div class="sum-line"><span>Frais de réservation payés en ligne</span><b class="g">{{ Ui::fcfa($r['fee']) }}</b></div>
                    <div @class(['reste', 'done' => $r['status'] === 'picked'])>
                        <span>{{ $r['status'] === 'picked' ? 'Encaissé · '.(ReservationController::PAYMENTS[$r['pickup']['payment']] ?? $r['pickup']['payment']) : 'Reste à encaisser' }}</span>
                        <b>{{ Ui::fcfa($r['total_counter']) }}</b>
                    </div>
                    <span class="muted tiny">Les frais de réservation rémunèrent le service ; ils ne sont pas déduits du prix des produits.</span>
                    @if (in_array($r['status'], ['expired', 'refused'], true))
                        <div class="note" style="align-items:center"><span class="ms">info</span><span>Frais de réservation {{ $r['refunded'] ? 'remboursés au patient' : 'conservés · votre part : '.Ui::fcfa($r['fee_pharmacy']) }}.@if ($r['refusal_reason']) Motif : {{ $r['refusal_reason'] }}.@endif</span></div>
                    @endif
                </div>

                @if ($r['status'] === 'to_confirm')
                    <div class="card r18 act-card">
                        <span class="row" style="align-items:flex-start;font:400 13px/1.5 var(--font)"><span class="ms" style="color:var(--amb);font-size:18px">info</span>Le patient a payé les frais de réservation. Confirmez pour préparer et garder les produits jusqu'au retrait.</span>
                        <div class="row">
                            <button type="button" class="btn line lg" data-open="refuse">Refuser</button>
                            <form method="POST" action="{{ route('reservations.confirm', $r['id']) }}" class="grow">@csrf<button class="btn lg" style="width:100%">Confirmer la mise de côté</button></form>
                        </div>
                    </div>
                @elseif ($r['status'] === 'to_pickup')
                    <form method="POST" action="{{ route('reservations.pickup') }}" class="card r18 act-card g" data-pickup data-expected="{{ $r['pickup_code'] }}">@csrf
                        <span class="card-title xs">Valider le retrait</span>
                        <div class="col" style="gap:6px">
                            <span class="num-step"><i>1</i>Demandez le code de retrait affiché sur le téléphone du patient</span>
                            <span class="num-step"><i>2</i>Vérifiez l'ordonnance originale</span>
                            <span class="num-step"><i>3</i>Encaissez le total et validez</span>
                        </div>
                        <input class="pickup-code" name="code" value="{{ old('code') }}" placeholder="ex. {{ $r['pickup_code'] }}" maxlength="7" autocomplete="off" data-pickup-code data-uppercase aria-label="Code de retrait">
                        <span class="error row" style="gap:4px" data-pickup-bad hidden><span class="ms" style="font-size:16px">error</span>Ce code ne correspond pas à cette mise de côté.</span>
                        <div class="col" style="gap:10px" data-pickup-ok hidden>
                            <span class="row" style="gap:6px;font:600 13px var(--font);color:var(--g9)"><span class="ms fill" style="color:var(--g7);font-size:18px">check_circle</span>Code valide · {{ $r['patient'] }}</span>
                            <span style="font:500 13px var(--font)">Mode de paiement ({{ Ui::fcfa($r['total_counter']) }})</span>
                            <div class="pay-modes">
                                @foreach (ReservationController::PAYMENTS as $key => $label)
                                    <label><input type="radio" name="counter_payment" value="{{ $key }}" @checked(old('counter_payment') === $key)><span>{{ $label }}</span></label>
                                @endforeach
                            </div>
                            <label class="check-line"><input type="checkbox" name="prescription_checked" value="1" @checked(old('prescription_checked'))><span class="box-check sm"><span class="ms">check</span></span>Ordonnance originale vérifiée</label>
                        </div>
                        <button class="btn lg" data-pickup-send>Valider la remise</button>
                        <span class="muted tiny" style="text-align:center">Remise enregistrée au nom de {{ $me->name }}</span>
                    </form>
                @elseif ($r['status'] === 'picked' && $r['pickup'])
                    <div class="card r18">
                        <span class="card-title xs">Remise des produits</span>
                        <div class="row">
                            <span class="av a" style="width:40px;height:40px;font-size:14px">{{ Ui::initials($r['pickup']['agent']) }}</span>
                            <div class="grow" style="display:flex;flex-direction:column"><b style="font:600 14px var(--font)">{{ $r['pickup']['agent'] }}</b><span class="muted small">{{ Ui::when($r['pickup']['at']) }} · {{ ReservationController::PAYMENTS[$r['pickup']['payment']] ?? $r['pickup']['payment'] }} · ordonnance vérifiée</span></div>
                            <span class="ms fill" style="color:var(--g7)">verified</span>
                        </div>
                    </div>
                @endif
                @if ($r['review'])
                    <div class="review">
                        <span class="muted tiny">Avis du patient · {{ Ui::day($r['review']['created_at']) }}</span>
                        <span class="stars">{{ str_repeat('★', $r['review']['rating']) }}{{ str_repeat('☆', 5 - $r['review']['rating']) }} <span class="muted" style="font:500 12px var(--font)">{{ implode(' · ', $r['review']['tags'] ?? []) }}</span></span>
                        @if ($r['review']['comment'])<span style="font:400 13px/1.5 var(--font)">« {{ $r['review']['comment'] }} »</span>@endif
                    </div>
                @endif
            </div>
        </div>
    </div>
    @else
    <div class="detail"><div class="empty plain">Aucune mise de côté sélectionnée.</div></div>
    @endif
</div>
@if ($r && $r['status'] === 'to_confirm')
@push('modals')
<div class="modal-wrap" id="refuse" @unless ($errors->has('reason')) hidden @endunless data-modal>
    <div class="modal-bg" data-close></div>
    <form class="modal" method="POST" action="{{ route('reservations.refuse', $r['id']) }}" style="width:min(460px,calc(100vw - 24px))">@csrf
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Refuser la mise de côté {{ $r['pickup_code'] }} ?</h2>
        <span class="muted" style="font-size:13px">Le patient est prévenu et ses frais de réservation lui sont remboursés.</span>
        <div class="chips">
            @foreach (['Produit plus disponible', 'Stock insuffisant', 'Prix modifié', 'Ordonnance requise non conforme'] as $reason)
                <button type="button" class="chip" onclick="this.form.reason.value='{{ $reason }}'">{{ $reason }}</button>
            @endforeach
        </div>
        <textarea class="input" name="reason" rows="3" maxlength="200" placeholder="Motif communiqué au patient" required>{{ old('reason') }}</textarea>
        <div class="row2"><button type="button" class="btn line" data-close>Annuler</button><button class="btn danger">Refuser</button></div>
    </form>
</div>
@endpush
@endif
@endsection
