@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Paramètres de recherche')
@section('intro', 'Réglez le rayon et le délai de diffusion des requêtes, la validité des codes et le seuil d’inactivité des officines. Chaque modification est inscrite au journal.')
@section('content')
@php
    $v = fn ($k) => old($k, $values[$k]);
    $row = function ($k, $label, $hint, $min, $max, $step, $unit) use ($v, $defaults) {
        return compact('k', 'label', 'hint', 'min', 'max', 'step', 'unit') + ['value' => $v($k), 'default' => $defaults[$k]];
    };
    $cards = [
        ['Diffusion et délais', 'Rayon que le patient peut choisir et délai laissé aux officines pour répondre.', [
            $row('radius_max', 'Rayon maximal au choix du patient', 'Cercle pointillé sur le schéma', 0.5, 30, 0.5, 'km'),
            $row('response_timeout', 'Délai de réponse avant clôture', 'Recrédit automatique sans réponse (RG-06)', 5, 240, 1, 'min'),
        ]],
        ['Codes de recherche', 'Un code ne vaut que pour une recherche (RG-02).', [
            $row('code_validity_hours', 'Validité d’un code non utilisé', null, 1, 72, 1, 'h'),
        ]],
        ['Officines', 'Seuil d’inactivité des officines.', [
            $row('unanswered_alert_after', 'Requêtes successives sans réponse avant inactivité', 'RG-12 · l’officine passe en « Inactive »', 1, 50, 1, ''),
        ]],
    ];
    $span = max(10, (float) $values['radius_max']);
@endphp
<form method="POST" action="{{ route('admin.params.update') }}" class="stack">
    @csrf @method('PUT')
    <div class="card radius-card" data-radius data-points='@json($points)' data-span="{{ $span }}">
        <div class="stack" style="gap:14px;flex:1;min-width:260px">
            <b style="font:600 16px var(--rp-font)">Rayon de diffusion des requêtes</b>
            <span class="muted" style="font-size:12.5px;line-height:1.55">Une requête est diffusée aux officines inscrites et ouvertes situées dans ce rayon autour du patient, à l’exclusion de l’officine qui a remis le code (RG-03).</span>
            <div style="display:flex;align-items:baseline;gap:6px"><span style="font:600 40px var(--rp-font);letter-spacing:-1px" data-radius-value>{{ str_replace('.', ',', (float) $v('radius_default')) }}</span><span class="muted" style="font-size:15px">km</span></div>
            <input type="range" class="range" name="radius_default" min="0.5" max="{{ $span }}" step="0.5" value="{{ $v('radius_default') }}" aria-label="Rayon de diffusion en km" @disabled(! $canWrite)>
            <div style="display:flex;justify-content:space-between" class="faint"><small>0,5 km</small><small>{{ str_replace('.', ',', $span / 2) }} km</small><small>{{ str_replace('.', ',', $span) }} km</small></div>
            @if ($commune)<div class="note ok"><span class="ms">check_circle</span><span><b data-radius-count>…</b> officine(s) active(s) dans le rayon autour d’un patient au centre de {{ $commune }}.</span></div>@endif
        </div>
        <svg class="radius-map" viewBox="-110 -110 220 236" aria-hidden="true">
            <circle r="105" fill="#EEF2F1"/>
            <circle r="{{ 100 * (float) $values['radius_max'] / $span }}" fill="none" stroke="#9FB0AC" stroke-dasharray="3 3" data-radius-max/>
            <circle r="{{ 100 * (float) $v('radius_default') / $span }}" fill="#DCEEEA" stroke="#0B7A68" stroke-width="1.5" data-radius-circle/>
            <g data-radius-dots></g>
            <circle r="5" fill="#F28A1E" stroke="#fff" stroke-width="2"/>
            <text y="120" text-anchor="middle" font-size="8" fill="#55676C">Patient · {{ $commune }} · échelle {{ str_replace('.', ',', $span) }} km</text>
        </svg>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:16px;align-items:start">
        @foreach ($cards as [$title, $intro, $rows])
        <div class="card">
            <b style="font:600 16px var(--rp-font)">{{ $title }}</b>
            <span class="muted" style="font-size:12.5px;line-height:1.5">{{ $intro }}</span>
            @foreach ($rows as $r)
                <div class="step-row"><span><b>{{ $r['label'] }}</b><small>{{ $r['hint'] ? $r['hint'].' · ' : '' }}par défaut {{ str_replace('.', ',', $r['default']) }}{{ $r['unit'] ? ' '.$r['unit'] : '' }}</small></span>@include('pricing.stepper', ['name' => $r['k'], 'value' => $r['value'], 'min' => $r['min'], 'max' => $r['max'], 'step' => $r['step'], 'unit' => $r['unit']])</div>
            @endforeach
        </div>
        @endforeach
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="faint" style="font-size:12px">{{ $updated_at ? 'Dernière modification le '.fdate($updated_at, 'DD MMM YYYY · HH:mm') : 'Valeurs par défaut' }}. Le prix d’une recherche se règle dans la tarification.</span>
        @if ($canWrite)<button class="btn"><span class="ms">check</span>Enregistrer les paramètres</button>@endif
    </div>
</form>
@endsection
