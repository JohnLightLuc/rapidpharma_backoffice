{{-- Pages d'une liste de l'API. $meta : current_page, last_page, total --}}
@if ($meta['last_page'] > 1)
<nav class="actions" style="justify-content:space-between;align-items:center;margin-top:12px" aria-label="Pages">
    <small style="color:var(--rp-muted)">Page {{ $meta['current_page'] }} sur {{ $meta['last_page'] }} · {{ $meta['total'] }} éléments</small>
    <span class="actions">
        @if ($meta['current_page'] > 1)<a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}">Précédent</a>@endif
        @if ($meta['current_page'] < $meta['last_page'])<a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}">Suivant</a>@endif
    </span>
</nav>
@endif
