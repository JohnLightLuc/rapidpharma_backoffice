{{-- Pastilles par état. $tabs : valeur => libellé ('' = tous), $counts (facultatif), $status. La recherche passe par la barre du haut. --}}
<nav class="chips" aria-label="Filtrer par état">
    @foreach ($tabs ?? [] as $value => $label)
        @php($on = (string) ($status ?? '') === (string) $value)
        <a class="chip {{ $on ? 'on' : '' }}" href="{{ url()->current().'?'.http_build_query(array_filter(['status' => $value] + request()->except(['status', 'page']), fn ($v) => $v !== '' && $v !== null)) }}" @if ($on) aria-current="page" @endif>{{ $label }}@isset($counts)<span class="n">{{ $value === '' ? array_sum($counts) : ($counts[$value] ?? 0) }}</span>@endisset</a>
    @endforeach
</nav>
