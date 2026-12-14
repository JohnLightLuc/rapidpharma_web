{{-- Pages d'une liste de l'API. $meta : current_page, last_page, total --}}
@if (($meta['last_page'] ?? 1) > 1)
<nav class="pager" aria-label="Pages">
    @if ($meta['current_page'] > 1)<a class="btn xs soft" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}">Précédent</a>@endif
    <span>Page {{ $meta['current_page'] }} sur {{ $meta['last_page'] }}</span>
    @if ($meta['current_page'] < $meta['last_page'])<a class="btn xs soft" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}">Suivant</a>@endif
</nav>
@endif
