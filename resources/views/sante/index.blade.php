@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Santé')
@section('intro', 'Suivez les services santé des abonnés : rappels de médication, rendez-vous et boîte à pharmacie. Chiffres agrégés et anonymes : aucun patient ni aucun produit n’est consultable ici.')
@section('content')
@php
    $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
    $pct = fn ($v, $t) => $t ? round($v / $t * 100).' %' : '—';
    $f = fn ($part) => $part['figures'] ?? null;
    $in = $f($h['intakes']);
    $ap = $f($h['appointments']);
    $cb = $f($h['cabinet']);
    $rm = $f($h['reminders']);
    $cards = [
        [
            'title' => 'Rappels de médication', 'icon' => 'alarm', 'tone' => 'ok', 'sub' => 'Abonnés · 30 derniers jours', 'part' => $h['intakes'],
            'big' => $rm ? $n($rm['active']) : null, 'unit' => $rm ? 'rappels actifs · '.$n($h['reminders']['patients']).' patients' : '',
            'rows' => $in ? [['Prises confirmées', $in['taken'], '#0B7A68'], ['Ignorées', $in['skipped'], '#E9C46A'], ['Non notées', $in['missed'], '#D64545']] : [],
            'total' => $in['total'] ?? 0,
            'chips' => $in ? array_filter(['Observance '.($in['adherence'] ?? '—').' %', $rm && $h['reminders']['patients'] ? number_format($rm['active'] / $h['reminders']['patients'], 1, ',', ' ').' rappels / patient' : null, isset($in['peak_hour']) ? 'Pic : '.sprintf('%02d', $in['peak_hour']).' h' : null]) : [],
        ],
        [
            'title' => 'Rendez-vous médicaux', 'icon' => 'calendar_month', 'tone' => 'info', 'sub' => ucfirst($label), 'part' => $h['appointments'], 'nav' => true,
            'big' => $ap ? $n($ap['total']) : null, 'unit' => 'rendez-vous planifiés',
            'rows' => $ap ? [['Passés', $ap['past'], '#2F5C9E'], ['À venir', $ap['upcoming'], '#9DB8E6'], ['Annulés', $ap['cancelled'], '#D64545']] : [],
            'total' => $ap['total'] ?? 0,
            'chips' => $ap ? ['Rappel J-1 envoyé : '.$pct($ap['reminder_sent'] ?? 0, $ap['reminder_due'] ?? 0),
                ...(($ap['attended'] ?? 0) + ($ap['missed'] ?? 0) ? ['Honorés : '.$pct($ap['attended'], $ap['attended'] + $ap['missed']).' des réponses'] : [])] : [],
        ],
        [
            'title' => 'Boîte à pharmacie', 'icon' => 'medical_services', 'tone' => 'warn', 'sub' => 'Médicaments suivis chez les abonnés', 'part' => $h['cabinet'],
            'big' => $cb ? $n($cb['items']) : null, 'unit' => $cb ? 'médicaments · '.$n($h['cabinet']['patients']).' boîtes' : '',
            'rows' => $cb ? array_filter([['Valides', $cb['valid'], '#0B7A68'], ['À surveiller ≤ 90 j', $cb['within_90_days'], '#E9C46A'], ['Critiques ≤ 30 j', $cb['within_30_days'], '#F28A1E'], ['Périmés', $cb['expired'], '#D64545'], $cb['no_date'] ? ['Sans date', $cb['no_date'], '#C9D3D1'] : null]) : [],
            'total' => $cb['items'] ?? 0,
            'chips' => $cb ? [$n($cb['expired']).' périmés à retirer', 'Alertes envoyées ce mois : '.$n($cb['alerted_this_month'])] : [],
        ],
    ];
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:16px">
    @foreach ($cards as $c)
    <div class="card" style="gap:14px">
        <div style="display:flex;gap:12px;align-items:flex-start">
            <span class="ico ico-xl {{ $c['tone'] }}"><span class="ms">{{ $c['icon'] }}</span></span>
            <span style="display:flex;flex-direction:column;gap:2px;flex:1;min-width:0"><b style="font:600 16px var(--rp-font)">{{ $c['title'] }}</b><span class="faint" style="font-size:12px;display:flex;align-items:center;gap:2px">@if (! empty($c['nav']))<a class="month-nav" href="{{ route('admin.sante.index', ['month' => $previous]) }}" title="Mois précédent" aria-label="Mois précédent"><span class="ms">chevron_left</span></a>@endif{{ $c['sub'] }}@if (! empty($c['nav']))<a class="month-nav" href="{{ route('admin.sante.index', ['month' => $next]) }}" title="Mois suivant" aria-label="Mois suivant"><span class="ms">chevron_right</span></a>@endif</span></span>
        </div>
        @if ($c['part']['masked'])
            <div class="note"><span class="ms">visibility_off</span><span style="font-size:12.5px;line-height:1.5">Trop peu de patients (moins de {{ $h['min_patients'] }}) : chiffres masqués pour préserver l'anonymat.</span></div>
        @elseif ($c['big'] === null || ! $c['total'])
            <div style="display:flex;align-items:baseline;gap:8px"><span style="font:600 28px var(--rp-font);letter-spacing:-.5px">0</span><span class="muted" style="font-size:12.5px">{{ $c['unit'] ?: 'aucune donnée' }}</span></div>
        @else
            <div style="display:flex;align-items:baseline;gap:8px"><span style="font:600 28px var(--rp-font);letter-spacing:-.5px">{{ $c['big'] }}</span><span class="muted" style="font-size:12.5px">{{ $c['unit'] }}</span></div>
            <div class="seg-bar">@foreach ($c['rows'] as [$l, $v, $col])@if ($v)<i style="flex:{{ $v }};background:{{ $col }}"></i>@endif @endforeach</div>
            <div style="display:flex;flex-direction:column;gap:6px">
                @foreach ($c['rows'] as [$l, $v, $col])
                    <div class="seg-row"><span><i style="background:{{ $col }}"></i>{{ $l }}</span><b>{{ $n($v) }}</b><span class="faint">{{ $pct($v, $c['total']) }}</span></div>
                @endforeach
            </div>
            <div class="chips" style="padding-top:12px;border-top:1px solid #EEF2F1">@foreach ($c['chips'] as $chip)<span class="tchip">{{ $chip }}</span>@endforeach</div>
        @endif
    </div>
    @endforeach
</div>

<div class="card" style="gap:12px">
    <div class="card-h" style="align-items:flex-start">
        <span style="display:flex;flex-direction:column;gap:3px"><b style="font:600 16px var(--rp-font)">Boîtes à pharmacie · médicaments à retirer</b><span class="muted" style="font-size:12.5px">Médicaments périmés ou proches de la péremption, encore présents dans les boîtes des patients.</span></span>
        @if ($cb)
        <span class="chips">
            <span class="chip on" style="cursor:default"><i class="dot" style="background:#D64545"></i>Périmés <span class="n">{{ $cb['expired'] }}</span></span>
            <span class="chip" style="cursor:default"><i class="dot" style="background:#F28A1E"></i>Critiques ≤ 30 j <span class="n">{{ $cb['within_30_days'] }}</span></span>
            <span class="chip" style="cursor:default"><i class="dot" style="background:#E9C46A"></i>À surveiller ≤ 90 j <span class="n">{{ $cb['within_90_days'] }}</span></span>
        </span>
        @endif
    </div>
    <div class="note" style="background:#F2F6F5"><span class="ms" style="color:#0B7A68">shield_person</span><span style="font-size:12.5px;line-height:1.55">Le contenu des boîtes à pharmacie est privé : le back office ne voit ni le patient, ni le nom des médicaments. Chaque patient reçoit automatiquement une alerte de retrait avant la date de péremption qu’il a choisie{{ $cb ? ' — '.$n($cb['alerted_this_month']).' alerte'.($cb['alerted_this_month'] > 1 ? 's' : '').' envoyée'.($cb['alerted_this_month'] > 1 ? 's' : '').' ce mois-ci' : '' }}.</span></div>
</div>
@endsection
