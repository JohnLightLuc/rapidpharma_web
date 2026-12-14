{{-- En-tête d'écran : icône, consigne, étapes numérotées et action principale.
     $icon, $title, $text, $steps (liste de libellés), $cta (facultatif) : [libellé, url] ou [libellé, null, attributs] --}}
<div class="phead">
    <span class="ico"><span class="ms">{{ $icon }}</span></span>
    <div class="tx"><b>{{ $title }}</b><span>{{ $text }}</span></div>
    <div class="steps">@foreach ($steps as $i => $step)<span class="step"><i>{{ $i + 1 }}</i>{{ $step }}</span>@endforeach</div>
    @if (! empty($cta))
        @if ($cta[1])<a class="btn" href="{{ $cta[1] }}">{{ $cta[0] }}</a>@else<button class="btn" type="button" {!! $cta[2] ?? '' !!}>{{ $cta[0] }}</button>@endif
    @endif
</div>
