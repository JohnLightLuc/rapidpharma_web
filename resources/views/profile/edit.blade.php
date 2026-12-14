@extends('layouts.app')
@section('title', 'Profil de l\'officine')
@use('App\Api\Ui')
@use('App\Http\Controllers\Officine\ProfileController')
@if ($tab === 'contact')
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@push('scripts')<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>@endpush
@endif
@section('content')
@include('partials.phead', ['icon' => 'storefront', 'title' => 'Tenir le profil à jour', 'text' => 'Les agréments et horaires s\'appliquent aussitôt aux recherches des patients.', 'steps' => ['Agréments', 'Horaires', 'Garde']])
<div class="seg fit self">
    @foreach (ProfileController::TABS as $key => $label)
        <a href="{{ route('profile.edit', ['tab' => $key]) }}" @class(['on' => $tab === $key])>{{ $label }}</a>
    @endforeach
</div>
@if ($readonly && $tab !== 'garde')
    <div class="note lock"><span class="ms">lock</span>Lecture seule : droit « Profil & garde » non accordé.</div>
@endif

@if ($tab === 'agr')
<div class="card p20" style="gap:14px">
    <div class="row"><span class="card-title grow">Prises en charge acceptées</span><span class="count-g">{{ count($p['organismes']) }}</span></div>
    @if ($p['organismes_to_confirm'] && ! $readonly)
        <div class="note" style="align-items:center"><span class="ms">event_repeat</span><span class="grow">Confirmez vos agréments pour ce trimestre : les patients voient une liste à jour.</span>
            <form method="POST" action="{{ route('profile.organismes.confirm') }}">@csrf<button class="btn sm">Confirmer la liste</button></form></div>
    @endif
    <div class="chips" style="gap:8px">
        @forelse ($p['organismes'] as $o)
            <span class="agr">{{ $o['name'] }}@if ($o['is_new'])<span class="tag tiny warn">NOUVEAU</span>@endif
                @unless ($readonly)<form method="POST" action="{{ route('profile.organismes.remove', $o['id']) }}">@csrf @method('DELETE')<button title="Retirer {{ $o['name'] }}" aria-label="Retirer {{ $o['name'] }}"><span class="ms">close</span></button></form>@endunless
            </span>
        @empty
            <span class="muted">Aucune prise en charge déclarée.</span>
        @endforelse
    </div>
    @unless ($readonly)
        <form method="POST" action="{{ route('profile.organismes.add') }}" data-agr-form>@csrf<input type="hidden" name="name"></form>
        <div class="row" style="flex-wrap:wrap">
            <input class="agr-input" placeholder="Rechercher ou ajouter une assurance, mutuelle ou bon…" aria-label="Rechercher une prise en charge" data-agr-q
                data-catalog='@json(collect($catalog)->map(fn ($o) => ['name' => $o['name'], 'sigle' => $o['sigle'] ?? null])->values())' data-taken='@json(array_column($p['organismes'], 'name'))'>
            <button type="button" class="btn orange" data-agr-add hidden><span class="ms">add</span>Ajouter « <span data-agr-label></span> » au référentiel</button>
        </div>
        <span class="muted small" data-agr-hint hidden>Absent du référentiel : il sera ajouté à votre liste et enregistré dans la base RapidPharma, visible par toutes les officines et les patients.</span>
        <div class="chips" data-agr-sugg></div>
    @endunless
    <span class="muted tiny">Mis à jour {{ $p['organismes_updated_at'] ? 'le '.Ui::day($p['organismes_updated_at'], true) : '' }}@if ($p['organismes_updated_by']) par {{ $p['organismes_updated_by'] }}@endif · chaque modification s'applique aussitôt aux recherches.</span>
</div>

@elseif ($tab === 'infos')
<form method="POST" action="{{ route('profile.update') }}" class="box-grid">@csrf @method('PUT')
    <input type="hidden" name="section" value="infos">
    <div class="card p20" style="gap:0">
        <span class="card-title" style="margin-bottom:6px">Horaires</span>
        @foreach (ProfileController::GROUPS as $group => [$label, $days])
            @php($h = $p['hours'][$days[0]] ?? null)
            <div class="hour" data-hour>
                <span class="hl">{{ $label }}</span>
                <input type="time" name="hours[{{ $group }}][open]" value="{{ $h['open'] ?? '08:00' }}" @disabled($readonly) aria-label="Ouverture {{ $label }}">
                <span class="dash">–</span>
                <input type="time" name="hours[{{ $group }}][close]" value="{{ $h['close'] ?? '20:00' }}" @disabled($readonly) aria-label="Fermeture {{ $label }}">
                <span class="closed-l">Fermé</span>
                <label><input type="checkbox" class="sr" name="hours[{{ $group }}][on]" value="1" @checked($h) @disabled($readonly)><span class="switch"></span><span class="sr">Ouvert le {{ $label }}</span></label>
            </div>
        @endforeach
        @unless ($readonly)<button class="btn" style="margin-top:14px;align-self:flex-start">Enregistrer</button>@endunless
    </div>
    <div class="card p20">
        <div class="row"><span class="card-title grow">Services</span><span class="muted tiny">{{ collect($p['services'])->where('active', true)->count() }} actif(s) sur {{ count($p['services']) }}</span></div>
        <div class="chips" style="gap:8px">
            @foreach ($p['services'] as $s)
                <label class="serv-wrap"><input type="checkbox" name="services[]" value="{{ $s['key'] }}" @checked($s['active']) @disabled($readonly) onchange="this.form.requestSubmit()"><span class="serv">{{ $s['label'] }}</span></label>
            @endforeach
        </div>
        <span class="muted tiny">Cliquez sur un service pour l'activer ou le désactiver. Les services actifs sont visibles des patients.</span>
    </div>
</form>

@elseif ($tab === 'contact')
<form method="POST" action="{{ route('profile.update') }}" class="box-grid">@csrf @method('PUT')
    <input type="hidden" name="section" value="contact">
    <div class="card p20" style="gap:14px">
        <label class="field">Téléphone fixe<div class="tel"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input" name="phone" value="{{ old('phone', Ui::phone($p['phone'])) }}" inputmode="tel" required @disabled($readonly)></div></label>
        <label class="field">Mobile<div class="tel"><span class="tel-pre"><span class="flag"><i></i></span>+225</span><input class="input" name="mobile" value="{{ old('mobile', Ui::phone($p['mobile'])) }}" inputmode="tel" @disabled($readonly)></div></label>
        <label class="field">E-mail de l'officine<input class="input" type="email" name="email" value="{{ old('email', $p['email']) }}" required @disabled($readonly)></label>
        <label class="field">Repères<input class="input" name="landmark" value="{{ old('landmark', $p['landmark']) }}" @disabled($readonly)></label>
        @unless ($readonly)<button class="btn" style="align-self:flex-start">Enregistrer</button>@endunless
    </div>
    <div class="col" style="gap:16px">
        <div class="map" data-map data-lat="{{ $p['lat'] }}" data-lng="{{ $p['lng'] }}" @if ($readonly) data-readonly="1" @endif></div>
        <div class="card r18">
            <label class="field">Adresse de l'emplacement<div class="loc-line"><span class="ms">location_on</span><input name="address" value="{{ old('address', $p['address']) }}" placeholder="Rue, quartier, commune" @disabled($readonly)></div></label>
            <input type="hidden" name="lat" value="{{ $p['lat'] }}"><input type="hidden" name="lng" value="{{ $p['lng'] }}">
            <div class="row" style="flex-wrap:wrap">
                <span class="coords"><span class="ms">my_location</span><span data-coords>{{ $p['lat'] !== null ? number_format($p['lat'], 5, '.', '').', '.number_format($p['lng'], 5, '.', '') : 'Position non définie' }}</span></span>
                <span class="muted tiny grow">Déplacez le repère ou cliquez sur la carte</span>
                @unless ($readonly)<button type="button" class="btn sm green-line" data-locate-map><span class="ms">gps_fixed</span>Utiliser ma position</button>@endunless
            </div>
        </div>
    </div>
</form>

@else
@php($month = \Carbon\Carbon::createFromFormat('Y-m-d', $garde['month'].'-01')->locale('fr'))
@php($tz = config('app.timezone'))
@php($inGarde = function ($day) use ($garde, $tz) {
    foreach ($garde['shifts'] as $s) {
        $a = \Carbon\Carbon::parse($s['starts_at'])->timezone($tz)->startOfDay();
        $b = \Carbon\Carbon::parse($s['ends_at'])->timezone($tz)->subSecond()->startOfDay();
        if ($day->between($a, $b)) {
            return [$day->equalTo($a), $day->equalTo($b)];
        }
    }

    return null;
})
<div class="box-grid">
    <div class="card p20">
        <div class="cal-head">
            <a href="{{ route('profile.edit', ['tab' => 'garde', 'month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Mois précédent">‹</a>
            <div><b>{{ $month->isoFormat('MMMM YYYY') }}</b><small style="color:{{ $garde['published_at'] ? 'var(--g7)' : 'var(--mut)' }}">{{ $garde['published_at'] ? 'Planning publié' : 'Planning pas encore publié' }}</small></div>
            <a href="{{ route('profile.edit', ['tab' => 'garde', 'month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Mois suivant">›</a>
        </div>
        <div class="cal">
            @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $d)<span class="dow">{{ $d }}</span>@endforeach
            @for ($i = 1; $i < $month->dayOfWeekIso; $i++)<div class="d"></div>@endfor
            @for ($day = $month->copy(); $day->month === $month->month; $day->addDay())
                @php($g = $inGarde($day))
                @php($col = $day->dayOfWeekIso)
                <div @class(['d', 'g' => $g, 'gs' => $g && ($g[0] || $col === 1 || $day->day === 1), 'ge' => $g && ($g[1] || $col === 7 || $day->isLastOfMonth()), 'today' => $day->isToday()])><span>{{ $day->day }}</span></div>
            @endfor
        </div>
    </div>
    <div class="card p20">
        <span class="card-title">Périodes de garde</span>
        @php($periods = collect($garde['shifts'])->when($garde['next'], fn ($c) => $c->push($garde['next']))->unique('starts_at')->sortByDesc('starts_at'))
        @forelse ($periods as $s)
            @php($start = \Carbon\Carbon::parse($s['starts_at']))
            @php($end = \Carbon\Carbon::parse($s['ends_at']))
            @php($st = now()->between($start, $end) ? ['En cours', 'background:var(--or);color:var(--ink)'] : ($start->isFuture() ? ($start->diffInDays(now(), true) <= 14 ? ['À venir', 'background:var(--g1);color:var(--g9)'] : ['Prévue', 'background:var(--cream);color:var(--amb)']) : ['Terminée', 'background:var(--soft);color:var(--mut)']))
            <div class="row" style="padding:12px 0;border-bottom:1px solid var(--line2)"><span class="grow" style="font:500 14px var(--font)">Du {{ Ui::day($s['starts_at']) }} au {{ Ui::day($s['ends_at']) }}</span><span class="tag" style="{{ $st[1] }};border:0">{{ $st[0] }}</span></div>
        @empty
            <div class="empty plain">Aucune garde ce mois-ci.</div>
        @endforelse
        <span class="muted tiny">Le planning est établi par RapidPharma avec l'association des pharmaciens.</span>
    </div>
</div>
@endif
@endsection
