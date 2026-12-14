{{-- Pied d'une liste de l'API. $meta : current_page, last_page, total --}}
@if (($meta['last_page'] ?? 1) > 1)
<nav class="pager" aria-label="Pages">
    <span>{{ $meta['total'] }} élément{{ $meta['total'] > 1 ? 's' : '' }}@if ($meta['last_page'] > 1) · page {{ $meta['current_page'] }} sur {{ $meta['last_page'] }}@endif</span>
    @if ($meta['last_page'] > 1)
    <span class="actions">
        @if ($meta['current_page'] > 1)<a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}"><span class="ms">chevron_left</span>Précédent</a>@endif
        @if ($meta['current_page'] < $meta['last_page'])<a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}">Suivant<span class="ms">chevron_right</span></a>@endif
    </span>
    @endif
</nav>
@endif
