@extends('layouts.app')
@section('title', 'Activité de l\'officine')
@section('content')
@use('App\Api\Ui')
@use('App\Http\Controllers\Officine\ActivityController')
@php($f = $a['figures'])
@php($sub = ['day' => 'aujourd\'hui', 'week' => '7 derniers jours', 'month' => '30 derniers jours'][$period])
@php($look = [
    'codes' => ['pin', 'gr'], 'reponses' => ['reply', 'gr'], 'retraits' => ['inventory', 'or'], 'discussions' => ['forum', 'bl'],
    'articles' => ['article', 'gy'], 'agrements' => ['verified_user', 'gy'], 'equipe' => ['person_add', 'gy'], 'officine' => ['storefront', 'gy'],
])
@php($q = fn (array $change) => route('activity.index', array_filter(array_merge(['period' => $period, 'member' => $member, 'category' => $category], $change))))
@include('partials.phead', ['icon' => 'monitoring', 'title' => 'Suivre l\'activité', 'text' => 'Codes remis, requêtes, délais de réponse et patients orientés.', 'steps' => ['Choisir la période']])
<div class="row">
    <div class="seg fit">
        @foreach (ActivityController::PERIODS as $key => $label)
            <a href="{{ $q(['period' => $key]) }}" @class(['on' => $period === $key])>{{ $label }}</a>
        @endforeach
    </div>
    <span class="grow"></span>
    <button type="button" class="btn green-line" data-open="export" data-nofocus="1"><span class="ms">download</span>Exporter l'activité</button>
</div>
<div class="kpis act">
    @php($kpis = [['pin', $f['codes'], 'Codes remis'], ['inbox', $f['requests'], 'Requêtes reçues'], ['timer', Ui::duration($f['answer_seconds']), 'Délai moyen de réponse'], ['directions_walk', $f['reservations'], 'Patients orientés'], ['inventory', $f['pickups'], 'Mises de côté retirées']])
    @foreach ($kpis as [$icon, $value, $label])
        <div class="kpi-v"><span class="ms">{{ $icon }}</span><b>{{ $value }}</b><span>{{ $label }}</span></div>
    @endforeach
</div>
<div class="card p20" style="gap:16px">
    <span class="card-title">Requêtes reçues · {{ $sub }}</span>
    @include('activity._chart', ['chart' => $a['chart'], 'period' => $period])
</div>
<div class="card p20">
    <div class="row" style="flex-wrap:wrap"><span class="card-title grow">Activité par membre de l'équipe · {{ $sub }}</span><span class="muted small">Cliquez sur un membre pour filtrer le journal</span></div>
    <div class="grid-table"><div class="gt">
        <div class="gt-row head"><span>Membre</span><span>Codes remis</span><span>Réponses</span><span>Délai moyen</span><span>Retraits</span><span>Messages</span><span>Articles</span></div>
        @foreach ($a['members'] as $m)
            <a href="{{ $q(['member' => $member === $m['id'] ? null : $m['id'], 'page' => null]) }}#journal" @class(['gt-row', 'on' => $member === $m['id']])>
                <span class="who">
                    <span @class(['av', $m['role'] === 'titulaire' ? 't' : 'a']) style="width:32px;height:32px;font-size:12px">{{ Ui::initials($m['name']) }}</span>
                    <span><b>{{ $m['name'] }}</b><small>{{ Ui::role($m) }} · dernière action {{ $m['last_action_at'] ? Ui::ago($m['last_action_at']) : '—' }}</small></span>
                </span>
                <span>{{ $m['codes'] }}</span><span>{{ $m['responses'] }}</span>
                <span @class(['delay', 'slow' => ($m['answer_seconds'] ?? 0) > 90])>{{ Ui::duration($m['answer_seconds']) }}</span>
                <span>{{ $m['pickups'] }}</span><span>{{ $m['messages'] }}</span><span>{{ $m['articles'] }}</span>
            </a>
        @endforeach
    </div></div>
</div>
<div class="card p20" id="journal">
    <div class="row" style="flex-wrap:wrap"><span class="card-title grow">Journal des actions</span>
        <div class="chips">
            <a href="{{ $q(['member' => null, 'page' => null]) }}#journal" @class(['chip', 'on' => ! $member])>Tous</a>
            @foreach ($a['members'] as $m)
                <a href="{{ $q(['member' => $m['id'], 'page' => null]) }}#journal" @class(['chip', 'on' => $member === $m['id']])>{{ $m['role'] === 'titulaire' ? \Illuminate\Support\Str::of($m['name'])->explode(' ')->take(2)->join(' ') : $m['name'] }}</a>
            @endforeach
        </div>
    </div>
    <div class="chips">
        <a href="{{ $q(['category' => null, 'page' => null]) }}#journal" @class(['chip soft', 'on' => ! $category])>Toutes les actions</a>
        @foreach ($categories as $key => $label)
            <a href="{{ $q(['category' => $key, 'page' => null]) }}#journal" @class(['chip soft', 'on' => $category === $key])>{{ $label }}</a>
        @endforeach
    </div>
    <div>
        @forelse ($journal as $l)
            @php([$icon, $tone] = $look[$l['category']] ?? $look['officine'])
            <div class="log">
                <span class="ico {{ $tone }}"><span class="ms">{{ $icon }}</span></span>
                <div class="tx"><p><b>{{ $l['member']['name'] ?? 'Membre retiré' }}</b> · {{ $l['action'] }}</p>@if ($l['details'] ?? $l['target'])<span>{{ $l['details'] ?? $l['target'] }}</span>@endif</div>
                <time>{{ Ui::when($l['at']) }}</time>
            </div>
        @empty
            <div class="empty plain">Aucune action pour ce filtre.</div>
        @endforelse
    </div>
    @include('partials.pager', ['meta' => $meta])
    <span class="muted tiny">Chaque action est horodatée et tracée avec son auteur (règle RG-11).</span>
</div>

@push('modals')
<div class="modal-wrap" id="export" @unless ($errors->has('sections')) hidden @endunless data-modal>
    <div class="modal-bg" data-close></div>
    <form class="modal" method="GET" action="{{ route('activity.export') }}" target="_blank" style="width:min(520px,calc(100vw - 24px))">
        <button type="button" class="close" data-close aria-label="Fermer"><span class="ms">close</span></button>
        <h2>Exporter l'activité</h2>
        <span style="font:500 13px var(--font)">Période</span>
        <div class="row" style="gap:8px">
            @foreach (ActivityController::PERIODS as $key => $label)
                <label class="choice"><input type="radio" name="period" value="{{ $key }}" @checked($period === $key)><span>{{ $label }}</span></label>
            @endforeach
        </div>
        <span style="font:500 13px var(--font)">Format</span>
        <div class="row2">
            <label class="fmt"><input type="radio" name="format" value="pdf" checked><span><span class="ms" style="color:var(--red)">picture_as_pdf</span><span><b>PDF</b><small>Rapport mis en page, à imprimer</small></span></span></label>
            <label class="fmt"><input type="radio" name="format" value="csv"><span><span class="ms" style="color:var(--g7)">table_view</span><span><b>CSV</b><small>Tableur (séparateur « ; »)</small></span></span></label>
        </div>
        <span style="font:500 13px var(--font)">Contenu</span>
        <div class="col" style="gap:8px">
            @foreach (ActivityController::SECTIONS as $key => $label)
                <label class="check-line"><input type="checkbox" name="sections[]" value="{{ $key }}" checked><span class="box-check sm"><span class="ms">check</span></span>{{ $label }}</label>
            @endforeach
        </div>
        <div class="row2"><button type="button" class="btn line" data-close>Annuler</button><button class="btn"><span class="ms">download</span>Exporter</button></div>
    </form>
</div>
@endpush
@endsection
