@extends('layouts.app')
@section('section', 'Pilotage')
@section('title', 'Tableau de bord')
@section('intro', 'Suivez les codes remis, les requêtes, les taux et délais de réponse par zone et par officine, les utilisateurs, les abonnements et les recettes.')
@section('actions')
    <a class="btn btn-ghost" href="{{ route('admin.dashboard.export', ['period' => $period]) }}"><span class="ms">download</span>Exporter (anonymisé)</a>
    <button type="button" class="btn" onclick="window.print()"><span class="ms">picture_as_pdf</span>Rapport PDF</button>
@endsection
@section('content')
<nav class="seg" aria-label="Période">
    @foreach ($periods as $key => $label)
        <a href="{{ route('admin.dashboard', ['period' => $key]) }}" class="{{ $period === $key ? 'on' : '' }}" @if ($period === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if ($k)
@php
    $codeUse = $k['codes'] ? round($k['searches'] / $k['codes'] * 100).' % des codes utilisés' : 'Aucun code remis';
    $delay = $k['median_seconds'] !== null && $k['median_seconds_prev'] !== null ? $k['median_seconds'] - $k['median_seconds_prev'] : null;
    $tiles = [
        ['qr_code_2', 'Codes remis', fm($k['codes']), ecart($k['codes'], $k['codes_prev']) ? ecart($k['codes'], $k['codes_prev']).' vs période préc.' : 'Pas de période précédente', $k['codes'] >= $k['codes_prev'] ? '' : 'bad'],
        ['send', 'Requêtes diffusées', fm($k['searches']), $codeUse, 'mute'],
        ['bolt', 'Taux de réponse', $k['answer_rate'] === null ? '—' : $k['answer_rate'].' %', 'Objectif ≥ 90 %', $k['answer_rate'] === null || $k['answer_rate'] >= 90 ? '' : 'warn'],
        ['timer', 'Délai médian', duree($k['median_seconds']), $delay === null ? '—' : ($delay > 0 ? '+' : ($delay < 0 ? '−' : '')).duree(abs($delay)), $delay !== null && $delay > 0 ? 'warn' : ''],
        ['group', 'Utilisateurs', fm($k['clients']), '+'.fm($k['new_clients']).' nouveau'.($k['new_clients'] > 1 ? 'x' : ''), ''],
        ['card_membership', 'Abonnés actifs', fm($k['subscribers']), $k['clients'] ? round($k['subscribers'] / $k['clients'] * 100).' % des utilisateurs' : '—', 'mute'],
        ['payments', 'Recettes', fcfa($k['revenue']), ecart($k['revenue'], $k['revenue_prev']) ?? '—', $k['revenue'] >= $k['revenue_prev'] ? '' : 'bad'],
    ];
@endphp
<div class="kpis">
    @foreach ($tiles as [$i, $l, $v, $d, $tone])
        <div class="kpi"><div class="kpi-h"><span class="ico"><span class="ms">{{ $i }}</span></span><span class="kpi-l">{{ $l }}</span></div><span class="kpi-v">{{ $v }}</span><span class="kpi-d {{ $tone }}">{{ $d }}</span></div>
    @endforeach
</div>
@endif

<div class="grid2">
    @if ($k)
    @php
        $sT = array_sum(array_column($series, 'total'));
        $sN = array_sum(array_column($series, 'unanswered'));
        $best = collect($series)->sortByDesc('total')->first();
        $chartTitle = ['jour' => 'Requêtes diffusées · aujourd’hui, par heure', '7j' => 'Requêtes diffusées · 7 derniers jours', 'mois' => 'Requêtes diffusées · mois en cours', '30j' => 'Requêtes diffusées · 30 derniers jours'][$period];
    @endphp
    <div class="card" style="gap:14px">
        <div class="card-h"><span class="card-t">{{ $chartTitle }}</span><span class="legend"><span><i></i>Avec réponse</span><span><i style="background:#F2C28A"></i>Sans réponse</span></span></div>
        <div class="sum">
            <span><small>Total diffusées</small><b>{{ fm($sT) }}</b></span>
            <span><small>Avec réponse</small><b style="color:#0B7A68">{{ fm($sT - $sN) }}@if ($sT) · {{ round(($sT - $sN) / $sT * 100) }} %@endif</b></span>
            <span><small>Sans réponse</small><b style="color:#9A5300">{{ fm($sN) }}</b></span>
            <span><small>Pic</small><b>@if ($best && $best['total']){{ fm($best['total']) }} {{ $period === 'jour' ? 'à '.\Illuminate\Support\Carbon::parse($best['at'])->hour.' h' : 'le '.fdate($best['at'], 'D MMM') }}@else — @endif</b></span>
        </div>
        <div class="chart {{ count($series) > 14 ? 'dense' : '' }}">
            @foreach ($series as $b)
                <div class="col {{ $b['edge'] }}">
                    <div class="tip" style="bottom:{{ $b['h1'] + $b['h2'] + 30 }}px"><b>{{ $b['date'] }}</b><span><span><i></i>Avec réponse</span><b>{{ fm($b['with']) }}</b></span><span><span><i style="background:#F2C28A"></i>Sans réponse</span><b>{{ fm($b['unanswered']) }}</b></span><span class="t"><span>Total · taux</span><b>{{ fm($b['total']) }} · {{ $b['rate'] }}</b></span></div>
                    <div class="nr" style="height:{{ $b['h2'] }}px"></div><div class="ok" style="height:{{ $b['h1'] }}px"></div><small>{{ $b['label'] }}</small>
                </div>
            @endforeach
        </div>
    </div>
    @endif
    <div class="card" style="gap:10px">
        <span class="card-t">À traiter</span>
        @forelse ($alerts as $a)
            <a class="todo" href="{{ route($a['route']) }}"><span class="ico ico-lg {{ $a['tone'] }}"><span class="ms">{{ $a['icon'] }}</span></span><span><b>{{ $a['title'] }}</b>@if ($a['hint'] && $a['key'] !== 'garde')<small>{{ $a['hint'] }}</small>@endif</span><span class="ms">chevron_right</span></a>
        @empty
            <div class="empty" style="padding:24px"><span class="ms">task_alt</span><b>Rien à traiter</b><span>Tout est à jour pour vos modules.</span></div>
        @endforelse
    </div>
</div>

@if ($k)
<div class="grid2">
    <div class="card" style="gap:4px">
        <span class="card-t" style="margin-bottom:8px">Taux et délais de réponse par zone</span>
        <div class="zhead"><span>Quartier</span><span>Requêtes</span><span>Taux de réponse</span><span>Délai</span></div>
        @forelse ($zones as $z)
            @php($tone = $z['rate'] === null ? '' : ($z['rate'] >= 90 ? '' : ($z['rate'] >= 75 ? 'warn' : 'bad')))
            <div class="zrow">
                <span class="strong">{{ $z['name'] }}</span><span>{{ fm($z['requests']) }}</span>
                <span style="display:flex;align-items:center;gap:8px"><span class="bar {{ $tone }}"><span style="width:{{ $z['rate'] ?? 0 }}%"></span></span><span class="strong" style="width:38px">{{ $z['rate'] === null ? '—' : $z['rate'].' %' }}</span></span>
                <span>{{ duree($z['median_seconds']) }}</span>
                <div class="tip"><b>{{ $z['name'] }} · {{ $z['pharmacies'] }} officine{{ $z['pharmacies'] > 1 ? 's' : '' }}</b>
                    <span><span>Requêtes reçues</span><b>{{ fm($z['requests']) }}</b></span><span><span>Avec réponse</span><b>{{ fm($z['answered']) }}</b></span><span><span>Sans réponse</span><b>{{ fm($z['requests'] - $z['answered']) }}</b></span><span><span>Délai médian</span><b>{{ duree($z['median_seconds']) }}</b></span><span><span>Objectif ≥ 90 %</span><b>{{ $z['rate'] === null ? '—' : ($z['rate'] >= 90 ? 'Atteint' : 'Écart '.(90 - $z['rate']).' pts') }}</b></span></div>
            </div>
        @empty
            <span class="small muted" style="padding:12px 0">Aucune requête diffusée sur la période.</span>
        @endforelse
    </div>
    <div class="stack">
        @php($rt = array_sum(array_column($revenue, 'amount')))
        @php($colors = ['mensuel' => '#0B7A68', 'trimestriel' => '#3FA58F', 'annuel' => '#0A4A40', 'searches' => '#F28A1E', 'reservation_fees' => '#2F5C9E'])
        <div class="card" data-revenue>
            <div class="card-h"><span class="card-t">Recettes</span><span style="font:600 18px Poppins;color:#0A4A40">{{ fcfa($rt) }}</span></div>
            <div class="revbar">@foreach ($revenue as $r)@if ($rt && $r['amount'])<span style="width:{{ $r['amount'] / $rt * 100 }}%;background:{{ $colors[$r['key']] ?? '#55676C' }}" data-hint="{{ $r['label'] }} : {{ fcfa($r['amount']) }} · {{ round($r['amount'] / $rt * 100) }} % des recettes · {{ fm($r['count']) }} {{ $r['key'] === 'searches' ? 'recherches payées' : ($r['key'] === 'reservation_fees' ? 'réservations' : 'souscriptions') }}"></span>@endif @endforeach</div>
            <div class="small muted" style="min-height:20px" data-hint-out>Survolez un segment pour le détail.</div>
            <div class="revs">@foreach ($revenue as $r)<div class="rev" data-hint="{{ $r['label'] }} : {{ fcfa($r['amount']) }} · {{ $rt ? round($r['amount'] / $rt * 100) : 0 }} % des recettes · {{ fm($r['count']) }} {{ $r['key'] === 'searches' ? 'recherches payées' : ($r['key'] === 'reservation_fees' ? 'réservations' : 'souscriptions') }}"><i style="background:{{ $colors[$r['key']] ?? '#55676C' }}"></i><span><small>{{ $r['label'] }}</small><b>{{ fcfa($r['amount']) }}</b></span></div>@endforeach</div>
        </div>
        @if ($relances)
        <div class="card" style="gap:10px">
            <span class="card-t">Officines à relancer</span><span class="card-s">Seuil : {{ $relances['threshold'] }} requêtes successives sans réponse</span>
            @forelse ($relances['items'] as $r)
                <div class="relance"><span><b>{{ $r['name'] }}</b><small>{{ $r['streak'] }} requêtes successives sans réponse</small></span>
                    @if (auth('admin')->user()->canWrite('pharmas'))<form method="POST" action="{{ route('admin.pharmacies.remind', $r['code']) }}" class="inline">@csrf<button class="btn btn-ghost btn-sm">Relancer</button></form>@endif
                </div>
            @empty
                <span class="small muted">Aucune officine au-dessus du seuil.</span>
            @endforelse
        </div>
        @endif
    </div>
</div>
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-revenue]').forEach(card => {
  const out = card.querySelector('[data-hint-out]'), rest = out.textContent;
  card.querySelectorAll('[data-hint]').forEach(el => { el.addEventListener('mouseenter', () => out.textContent = el.dataset.hint); el.addEventListener('mouseleave', () => out.textContent = rest); });
});
</script>
@endpush
