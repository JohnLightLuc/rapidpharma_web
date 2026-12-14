@extends('layouts.app')
@section('title', 'Requêtes')
@section('content')
@use('App\Api\Ui')
@use('App\Http\Controllers\Officine\RequestController')
@php($me = auth('officine')->user())
@if ($tab === 'pending')<div data-autorefresh="45" hidden></div>@endif
@include('partials.phead', ['icon' => 'inbox', 'title' => 'Répondre aux recherches des patients', 'text' => 'Chaque requête se clôt après 30 min. Les plus anciennes sont en tête.',
    'steps' => ['Ouvrir une requête', 'Cocher, quantité et prix', 'Envoyer']])
<div class="md">
    <div class="md-list">
        <div class="seg">
            @foreach (RequestController::TABS as $key => $label)
                <a href="{{ route('requests.index', ['tab' => $key]) }}" @class(['on' => $tab === $key])>{{ $label }}@if ($key === 'pending' && $pending) · {{ $pending }}@endif</a>
            @endforeach
        </div>
        <div class="md-count"><span>{{ $meta['total'] }} requête(s)</span>@if (count($requests) > 6)<span class="row" style="gap:4px"><span class="ms" style="font-size:14px">swap_vert</span>Faites défiler</span>@endif</div>
        <div class="md-scroll">
            @forelse ($requests as $row)
                @php($ans = Ui::answerOf($row))
                @php($hot = $tab === 'pending' && Ui::seconds($row['closes_at']) < 600)
                <a href="{{ route('requests.index', ['tab' => $tab, 'id' => $row['id'], 'page' => $meta['current_page']]) }}" @class(['req', 'on' => $r && $r['id'] === $row['id']])>
                    <span class="thumb" @if ($row['photo_url']) style="background-image:url('{{ $row['photo_url'] }}')" @endif>@unless ($row['photo_url'])<span class="ms">{{ $row['mode'] === 'ordonnance' ? 'description' : 'medication' }}</span>@endunless</span>
                    <div class="tx">
                        <b>{{ Ui::requestTitle($row) }}</b>
                        <span>{{ Ui::coverage($row['coverage']) }} · {{ Ui::distance($row['distance_km']) }}</span>
                        @if ($tab === 'pending')
                            <small @class(['hot' => $hot])>Reçue {{ Ui::ago($row['received_at']) }} · {{ ($left = Ui::left($row['closes_at'])) ? 'clôture dans '.$left : 'délai dépassé' }}</small>
                        @elseif ($row['response'])
                            <small>Par {{ $row['handled_by'] ?? 'l’équipe' }} · en {{ Ui::duration($row['response']['answer_seconds']) }}</small>
                        @else
                            <small>{{ $row['state'] === 'ignored' ? 'Ignorée' : 'Close sans réponse' }} · {{ Ui::when($row['closes_at']) }}</small>
                        @endif
                    </div>
                    @if ($tab !== 'pending' && ! $row['response'])
                        <span class="tag none">{{ $row['state'] === 'ignored' ? 'Ignorée' : 'Sans réponse' }}</span>
                    @else
                        <span class="tag {{ Ui::ANSWERS[$ans][1] }}">{{ Ui::ANSWERS[$ans][0] }}</span>
                    @endif
                </a>
            @empty
                <div class="empty plain">Aucune requête ici.</div>
            @endforelse
        </div>
        @include('partials.pager', ['meta' => $meta])
    </div>

    @if ($r)
    @php($open = in_array($r['state'], ['new', 'seen'], true))
    @php($canAnswer = $open && $me->can('reply'))
    @php($ordo = $r['mode'] === 'ordonnance')
    <div class="detail">
        <div class="row" style="align-items:flex-start">
            <div class="grow" style="display:flex;flex-direction:column;gap:2px">
                <span style="font:600 19px var(--font)">Requête {{ $r['code'] }}</span>
                @if ($r['response'])
                    <span class="muted" style="font-size:13px">Répondu en {{ Ui::duration($r['response']['answer_seconds']) }} par {{ $r['handled_by'] ?? 'l’équipe' }}</span>
                @elseif ($open)
                    <span style="font-size:13px;color:{{ Ui::seconds($r['closes_at']) < 600 ? 'var(--amb)' : 'var(--mut)' }}">Reçue {{ Ui::ago($r['received_at']) }} · <span data-left-to="{{ $r['closes_at'] }}" data-prefix="clôture dans " data-late="délai dépassé">{{ ($left = Ui::left($r['closes_at'])) ? 'clôture dans '.$left : 'délai dépassé' }}</span></span>
                @else
                    <span class="muted" style="font-size:13px">{{ $r['state'] === 'ignored' ? 'Ignorée' : 'Recherche close sans réponse de votre part' }} · reçue {{ Ui::when($r['received_at']) }}</span>
                @endif
            </div>
            <span class="tag kind">{{ ['ordonnance' => 'Ordonnance', 'photo' => 'Photo + nom', 'liste' => 'Par nom'][$r['mode']] ?? ucfirst($r['mode']) }}</span>
        </div>
        <div class="detail-grid">
            <div class="col" style="gap:10px">
                @if ($r['photo_url'])
                    <a href="#" class="shot" data-open="zoom" data-nofocus="1" style="background-image:url('{{ $r['photo_url'] }}')"><span class="zoom"><span class="ms" style="font-size:16px">zoom_in</span>Agrandir</span></a>
                @else
                    <div class="shot"><span>@if ($ordo)Ordonnance visible seulement pendant la recherche.@else<span class="ms" style="font-size:40px;display:block;margin-bottom:6px">medication</span>Aucune photo jointe.@endif</span></div>
                @endif
                @if ($r['zone'])<div class="info"><span class="ms">location_on</span><div><span>Zone du patient</span><b>{{ $r['zone'] }}</b></div></div>@endif
            </div>
            <div class="col" style="gap:12px">
                <div class="info"><span class="ms">verified_user</span><div><span>Prise en charge · distance</span><b>{{ Ui::coverage($r['coverage']) }} · {{ Ui::distance($r['distance_km']) }}</b>
                    @if ($r['coverage']['voucher_number'] ?? null)<span style="margin-top:2px">Bon n° {{ $r['coverage']['voucher_number'] }}@if ($r['coverage']['voucher_expires_on']) · valable jusqu'au {{ Ui::day($r['coverage']['voucher_expires_on'], true) }}@endif</span>@endif
                </div></div>
                @if ($open && ! $me->can('reply'))
                    <div class="note lock"><span class="ms">lock</span>Vous pouvez consulter la requête, mais pas y répondre : droit « Répondre » non accordé.</div>
                @endif

                @if ($canAnswer)
                <form method="POST" action="{{ route('requests.respond', $r['id']) }}" class="col" style="gap:10px" data-answer>@csrf
                    <span style="font:600 14px var(--font)">{{ $ordo ? 'Produits de l\'ordonnance · quantité et prix unitaire' : 'Produit demandé · quantité et prix unitaire' }}</span>
                    <div class="col" style="gap:10px" data-lines>
                        @foreach ($r['products'] as $i => $p)
                            @php($old = old("lines.$i", []))
                            <div @class(['line-card', 'on' => ! empty($old['available'])]) data-line>
                                <div class="line-head">
                                    <input type="hidden" name="lines[{{ $i }}][n]" value="{{ $p['n'] }}">
                                    <label><input type="checkbox" class="sr" id="line-{{ $i }}" name="lines[{{ $i }}][available]" value="1" data-avail @checked(! empty($old['available']))><span class="box-check"><span class="ms">check</span></span></label>
                                    <label class="ln" for="line-{{ $i }}"><b>{{ $p['n'] }}</b><span>Demandé : {{ $p['q'] ?? '1' }}</span></label>
                                </div>
                                <div class="line-body">
                                    <div class="stepper"><button type="button" data-step="-1" aria-label="Moins">−</button><input type="number" name="lines[{{ $i }}][q]" value="{{ $old['q'] ?? max(1, (int) ($p['q'] ?? 1)) }}" min="1" max="99" data-q aria-label="Quantité"><button type="button" data-step="1" aria-label="Plus">+</button></div>
                                    <div class="price"><input name="lines[{{ $i }}][unit_price]" value="{{ $old['unit_price'] ?? '' }}" inputmode="numeric" placeholder="Prix unitaire" data-price aria-label="Prix unitaire"><span>FCFA</span></div>
                                    <span class="sub" data-sub></span>
                                </div>
                                <input class="eq" name="lines[{{ $i }}][equivalent]" value="{{ $old['equivalent'] ?? '' }}" placeholder="Équivalent proposé · facultatif">
                            </div>
                        @endforeach
                    </div>
                    @if ($ordo)<button type="button" class="add-line" data-add-line>+ Ajouter un produit de l'ordonnance</button>@endif
                    <span class="error" data-form-err hidden>Indiquez le prix unitaire et le nom de chaque produit disponible.</span>
                    <div class="answer-bar" data-has hidden><span class="sum" data-count></span><button class="btn lg" data-send>Envoyer</button></div>
                    <div class="answer-bar" data-none><span class="none-txt">Cochez les produits disponibles, ou :</span><button class="btn lg dark-line" name="none" value="1">Indisponible</button></div>
                </form>
                <template id="line-template">
                    <div class="line-card on" data-line>
                        <div class="line-head">
                            <label><input type="checkbox" class="sr" name="lines[__i__][available]" value="1" data-avail checked><span class="box-check"><span class="ms">check</span></span></label>
                            <input class="custom-name" name="lines[__i__][n]" placeholder="Produit lu sur l'ordonnance" data-name>
                            <button type="button" class="icon-btn" data-remove title="Retirer" aria-label="Retirer"><span class="ms">delete</span></button>
                        </div>
                        <div class="line-body">
                            <div class="stepper"><button type="button" data-step="-1" aria-label="Moins">−</button><input type="number" name="lines[__i__][q]" value="1" min="1" max="99" data-q aria-label="Quantité"><button type="button" data-step="1" aria-label="Plus">+</button></div>
                            <div class="price"><input name="lines[__i__][unit_price]" inputmode="numeric" placeholder="Prix unitaire" data-price aria-label="Prix unitaire"><span>FCFA</span></div>
                            <span class="sub" data-sub></span>
                        </div>
                        <input class="eq" name="lines[__i__][equivalent]" placeholder="Équivalent proposé · facultatif">
                    </div>
                </template>
                @if ($me->can('reply'))
                <form method="POST" action="{{ route('requests.ignore', $r['id']) }}">@csrf<button class="link" style="color:var(--mut);font-weight:500">Ignorer cette requête</button></form>
                @endif
                @endif

                @if ($r['response'])
                    @php($kind = Ui::ANSWERS[$r['response']['kind']] ?? Ui::ANSWERS['partial'])
                    <div class="note ok"><span class="ms fill">check_circle</span><div style="display:flex;flex-direction:column"><b style="font:600 14px var(--font)">{{ $kind[0] }}</b><span class="small">Par {{ $r['handled_by'] ?? 'l’équipe' }} · en {{ Ui::duration($r['response']['answer_seconds']) }}</span></div></div>
                    <div>
                        @foreach ($r['response']['lines'] as $l)
                            <div class="ans-line"><span>{{ $l['n'] }} <span class="muted small">{{ $l['available'] ? $l['q'].' × '.Ui::fcfa($l['unit_price']) : 'indisponible'.($l['equivalent'] ? ' · équivalent '.$l['equivalent'] : '') }}</span></span><b>{{ $l['available'] ? Ui::fcfa($l['q'] * $l['unit_price']) : '—' }}</b></div>
                        @endforeach
                        @if ($r['response']['lines'])<div class="ans-line" style="border:0"><span class="muted">Total au comptoir</span><b>{{ Ui::fcfa($r['response']['total']) }}</b></div>@endif
                    </div>
                    @if ($r['reservation'])
                        <a class="btn green-line" href="{{ route('reservations.index', ['tab' => $r['reservation']['status'], 'id' => $r['reservation']['id']]) }}"><span class="ms">inventory</span>Mise de côté {{ $r['reservation']['pickup_code'] }}</a>
                    @endif
                @elseif (! $open)
                    <div class="empty">Cette requête n'attend plus de réponse.</div>
                @endif
            </div>
        </div>
    </div>
    @else
    <div class="detail"><div class="empty plain">Sélectionnez une requête pour l'ouvrir.</div></div>
    @endif
</div>
@if ($r && $r['photo_url'])
@push('modals')
<div class="modal-wrap" id="zoom" hidden data-modal>
    <div class="modal-bg" data-close></div>
    <div class="modal" style="width:min(820px,calc(100vw - 24px))" role="dialog" aria-modal="true">
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Requête {{ $r['code'] }}</h2>
        <div class="zoom-img" style="background-image:url('{{ $r['photo_url'] }}')"></div>
    </div>
</div>
@endpush
@endif
@endsection
