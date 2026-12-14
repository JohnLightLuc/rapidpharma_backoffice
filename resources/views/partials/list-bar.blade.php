{{-- Bandeau d'une liste : pastilles par état, recherche dans la liste, nombre d'éléments.
     $tabs : valeur => libellé ('' = tous), $counts (facultatif), $status, $param (paramètre d'URL, `status` par défaut), $placeholder (facultatif), $meta --}}
@php $param ??= 'status'; @endphp
<div class="list-bar">
    @foreach ($tabs ?? [] as $value => $label)
        @php $on = (string) ($status ?? '') === (string) $value; @endphp
        <a class="chip {{ $on ? 'on' : '' }}" href="{{ url()->current().'?'.http_build_query(array_filter([$param => $value] + request()->except([$param, 'page']), fn ($v) => $v !== '' && $v !== null)) }}" @if ($on) aria-current="page" @endif>{{ $label }}@isset($counts)<span class="n">{{ $value === '' ? ($countAll ?? array_sum($counts)) : ($counts[$value] ?? 0) }}</span>@endisset</a>
    @endforeach
    <span style="flex:1"></span>
    @isset($placeholder)
    <form class="list-search" method="GET" role="search">
        <span class="ms">search</span>
        @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </form>
    @endisset
    @isset($meta)<span class="count">{{ $meta['total'] }} élément{{ $meta['total'] > 1 ? 's' : '' }}</span>@endisset
</div>
