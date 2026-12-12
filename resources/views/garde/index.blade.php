@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Tour de garde · '.ucfirst($label))
@section('content')
@php($status = ['draft' => ['Brouillon', 'warn'], 'published' => ['Publié', 'ok']][$planning['status']] ?? ['Rien d\'enregistré', 'mute'])
<div class="actions" style="justify-content:space-between;align-items:center">
    <span class="actions">
        <a class="btn btn-outline" href="{{ route('admin.garde.index', ['month' => $previous]) }}"><span class="ms">chevron_left</span>Mois précédent</a>
        <a class="btn btn-outline" href="{{ route('admin.garde.index', ['month' => $next]) }}">Mois suivant<span class="ms">chevron_right</span></a>
    </span>
    <span><span class="pill pill-{{ $status[1] }}">{{ $status[0] }}</span>@if ($planning['published_at']) <small>le @jourheure($planning['published_at'])</small>@endif</span>
</div>
<p style="color:var(--rp-muted);margin:0">Une semaine de garde va du samedi 8 h au samedi suivant 8 h. Un brouillon n'est visible ni par les patients ni par les pharmacies.</p>
<form class="card" method="POST" action="{{ route('admin.garde.save', $month) }}" style="display:flex;flex-direction:column;gap:14px">
    @csrf
    @foreach ($planning['weeks'] as $w)
        @php($date = \Illuminate\Support\Carbon::parse($w['starts_at'])->setTimezone(config('app.timezone'))->toDateString())
        @php($chosen = collect($w['pharmacies'])->pluck('code')->all())
        <div class="field">
            <label for="week-{{ $date }}">Du @jourheure($w['starts_at']) au @jourheure($w['ends_at'])@if ($w['started']) · <small>commencée</small>@endif</label>
            @if ($canWrite && ! ($w['started'] && $planning['status'] === 'published'))
                <input type="hidden" name="weeks[{{ $date }}][]" value="">
                <select class="input" id="week-{{ $date }}" name="weeks[{{ $date }}][]" multiple size="6" style="height:auto">
                    @foreach (collect($pharmacies)->sortBy(fn ($p) => ($p['commune'] ?? $p['ville']).' '.$p['name']) as $p)<option value="{{ $p['code'] }}" @selected(in_array($p['code'], $chosen, true))>{{ $p['commune'] ?? $p['ville'] }} · {{ $p['name'] }}</option>@endforeach
                </select>
            @else
                <div>{{ collect($w['pharmacies'])->map(fn ($p) => $p['name'].($p['commune'] ? ' ('.$p['commune'].')' : ''))->join(', ') ?: 'Aucune pharmacie' }}</div>
            @endif
        </div>
    @endforeach
    @if ($canWrite)<div class="actions"><button class="btn btn-outline">Enregistrer</button></div>@endif
</form>
@if ($canWrite && $planning['status'] === 'draft')
<form method="POST" action="{{ route('admin.garde.publish', $month) }}" onsubmit="return confirm('Publier ce planning ? Les pharmacies de garde seront notifiées.')">@csrf<button class="btn btn-primary">Publier dans les applications</button></form>
@endif
@endsection
