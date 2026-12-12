{{-- Onglets par état et recherche. $tabs : valeur => libellé ('' = tous), $counts (facultatif), $status, $placeholder --}}
<div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:12px">
    <nav class="actions" aria-label="Filtrer par état">
        @foreach ($tabs ?? [] as $value => $label)
            <a class="btn {{ (string) $status === (string) $value ? 'btn-primary' : 'btn-outline' }}" href="{{ url()->current().'?'.http_build_query(array_filter(['status' => $value, 'q' => request('q')])) }}" @if ((string) $status === (string) $value) aria-current="page" @endif>{{ $label }}@isset($counts) ({{ $value === '' ? array_sum($counts) : ($counts[$value] ?? 0) }})@endisset</a>
        @endforeach
    </nav>
    <form method="GET" class="actions" role="search">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input class="input" style="width:260px;height:40px" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
        <button class="btn btn-outline">Rechercher</button>
    </form>
</div>
