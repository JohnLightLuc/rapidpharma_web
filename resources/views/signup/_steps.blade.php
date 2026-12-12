@php($labels = [1 => 'La pharmacie', 2 => 'Le titulaire', 3 => 'Vérification du numéro', 4 => 'Documents'])
<div style="display:flex;flex-direction:column;gap:6px"><span style="color:var(--rp-muted);font-size:13px">Étape {{ $step }} sur 4 · {{ $labels[$step] }}</span><div class="steps">@foreach ($labels as $n => $l)<div class="{{ $n <= $step ? 'on' : '' }}"></div>@endforeach</div></div>
