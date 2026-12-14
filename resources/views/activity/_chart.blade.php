{{-- Barres de l'activité : $chart (API), $period. La plus haute est en vert foncé. --}}
@php($max = max(1, ...array_column($chart, 'value')))
@php($dows = ['D', 'L', 'M', 'M', 'J', 'V', 'S'])
<div class="chart">
    @foreach ($chart as $bar)
        @php($date = $period === 'day' ? null : \Carbon\Carbon::parse($bar['from']))
        @php($label = $period === 'day' ? $bar['label'] : ($period === 'week' ? $dows[$date->dayOfWeek] : $date->day))
        @php($full = $period === 'day' ? 'De '.$bar['label'].' à '.((int) $bar['label'] + 2).'h' : ucfirst($date->locale('fr')->isoFormat('dddd D MMM')))
        <div @class(['bar-col', 'max' => $bar['value'] === $max && $bar['value'] > 0]) tabindex="0">
            <div class="tip" style="bottom:{{ round($bar['value'] / $max * 150) + 44 }}px">
                <b>{{ $full }}</b>
                <span>Requêtes reçues<strong>{{ $bar['value'] }}</strong></span>
                @isset($bar['answered'])
                    <span>Répondues<strong>{{ $bar['answered'] }}@if ($bar['value']) · {{ min(100, round($bar['answered'] / $bar['value'] * 100)) }} %@endif</strong></span>
                    <span>Tout / en partie / indispo.<strong>{{ $bar['all'] }} / {{ $bar['partial'] }} / {{ $bar['none'] }}</strong></span>
                    <span>Délai moyen<strong>{{ \App\Api\Ui::duration($bar['answer_seconds']) }}</strong></span>
                    <span>Codes remis<strong>{{ $bar['codes'] }}</strong></span>
                @endisset
            </div>
            <span class="v">{{ $bar['value'] }}</span>
            <div class="b" style="height:{{ max(4, round($bar['value'] / $max * 150)) }}px"></div>
            <span class="l">{{ $label }}</span>
        </div>
    @endforeach
</div>
