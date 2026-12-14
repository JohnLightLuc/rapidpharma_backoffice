@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Tarification et offres')
@section('intro', 'Modifiez les tarifs sans nouvelle version de l’application. Toute modification est tracée au journal ; une réservation ou un abonnement déjà payé garde son prix.')
@section('content')
@php
    $r = $t['reservation'];
    $monthly = $t['plans']['mensuel']['price'] ?? 0;
    $per = fn ($m) => match ((int) $m) { 1 => '/ 1 mois', 12 => '/ an', default => '/ '.$m.' mois' };
    $dis = $canWrite ? '' : 'disabled';
@endphp
<div class="chips">
    <span class="tchip big"><span class="ms">travel_explore</span>Recherche de pharmacies · gratuite</span>
    <span class="tchip big"><span class="ms">storefront</span>Espace pharmacie · gratuit</span>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr));gap:14px">
    @foreach ($t['plans'] as $k => $p)
        @php $save = $monthly && $p['months'] > 1 ? round((1 - $p['price'] / ($monthly * $p['months'])) * 100) : null; @endphp
        <div class="card" style="gap:12px;opacity:{{ $p['active'] ? 1 : .7 }}">
            <div class="card-h"><b style="font:600 16px var(--rp-font)">{{ $p['label'] }}</b><span class="muted" style="font-size:12px">{{ $p['active'] ? fm($p['subscribers']).' abonné'.($p['subscribers'] > 1 ? 's' : '') : 'Suspendue' }}</span></div>
            <div style="display:flex;align-items:baseline;gap:8px"><span style="font:600 26px var(--rp-font)">{{ $p['price'] }}</span><span class="muted" style="font-size:13px">FCFA {{ $per($p['months']) }}</span></div>
            <span style="font:500 12.5px var(--rp-font);color:#0B7A68">
                @if ($save !== null && $save > 0)Économie de {{ $save }} % vs mensuel
                @elseif ($t['search_price'])= {{ intdiv($p['price'], max(1, $t['search_price'])) }} recherches à l’usage
                @endif
            </span>
            <div class="chips">@foreach ($p['services'] as $s)<span class="svc">{{ $s }}</span>@endforeach</div>
        </div>
    @endforeach
</div>
@if (auth('admin')->user()->canRead('subs'))<span class="faint" style="font-size:12px;margin-top:-6px">Le prix, la durée et les services des formules se modifient dans <a href="{{ route('admin.subscriptions.index') }}">Abonnements</a>.</span>@endif

<form method="POST" action="{{ route('admin.pricing.update') }}" class="stack">
    @csrf @method('PUT')
    @foreach ($t['plans'] as $k => $p)<input type="hidden" name="plans[{{ $k }}][price]" value="{{ $p['price'] }}">@endforeach
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:16px;align-items:start">
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Paiement à l’utilisation</b>
            <span class="muted" style="font-size:12.5px;line-height:1.5">Débité du porte-monnaie à l’envoi de la requête. Recrédité si aucune officine ne répond dans le délai (RG-06).</span>
            <div class="step-row"><span><b>Prix d’une recherche de disponibilité</b></span>@include('pricing.stepper', ['name' => 'search_price', 'value' => old('search_price', $t['search_price']), 'min' => 0, 'max' => 10000, 'step' => 25, 'unit' => 'FCFA'])</div>
            <div class="step-row"><span><b>Montant minimal d’une recharge</b><small>= {{ $t['search_price'] ? intdiv($t['recharge_min'], $t['search_price']) : '∞' }} recherche{{ $t['search_price'] && intdiv($t['recharge_min'], $t['search_price']) > 1 ? 's' : '' }}</small></span>@include('pricing.stepper', ['name' => 'recharge_min', 'value' => old('recharge_min', $t['recharge_min']), 'min' => 100, 'max' => 50000, 'step' => 100, 'unit' => 'FCFA'])</div>
        </div>
        <div class="card">
            <div class="card-h" style="align-items:center"><b style="font:600 16px var(--rp-font)">Mise de côté pour retrait</b>
                <label class="switch-line"><input type="hidden" name="reservation[enabled]" value="0"><input type="checkbox" name="reservation[enabled]" value="1" @checked(old('reservation.enabled', $r['enabled'])) {{ $dis }}><span class="switch"></span><span class="pill pill-{{ $r['enabled'] ? 'ok' : 'mute' }}" style="height:22px;font-size:11px">{{ $r['enabled'] ? 'Proposée' : 'Désactivée' }}</span></label>
            </div>
            <span class="muted" style="font-size:12.5px;line-height:1.5">Frais fixe de service payé par le patient pour la mise de côté. Le prix des médicaments est réglé en totalité à l’officine.</span>
            <div class="step-row"><span><b>Frais de réservation</b><small>Recrédité si l’officine refuse</small></span>@include('pricing.stepper', ['name' => 'reservation[fee]', 'value' => old('reservation.fee', $r['fee']), 'min' => 0, 'max' => 10000, 'step' => 25, 'unit' => 'FCFA'])</div>
            <div class="step-row"><span><b>Durée de mise de côté</b></span>@include('pricing.stepper', ['name' => 'reservation[hold_hours]', 'value' => old('reservation.hold_hours', $r['hold_hours']), 'min' => 1, 'max' => 48, 'step' => 1, 'unit' => 'h'])</div>
            <div class="step-row"><span><b>Part de l’officine sur les frais</b><small data-share-rest>RapidPharma : {{ 100 - $r['pharmacy_share'] }} %</small></span>@include('pricing.stepper', ['name' => 'reservation[pharmacy_share]', 'value' => old('reservation.pharmacy_share', $r['pharmacy_share']), 'min' => 0, 'max' => 100, 'step' => 5, 'unit' => '%'])</div>
        </div>
    </div>
    @if ($canWrite)<div style="display:flex;justify-content:flex-end"><button class="btn"><span class="ms">check</span>Enregistrer les tarifs</button></div>@endif
</form>
@endsection
