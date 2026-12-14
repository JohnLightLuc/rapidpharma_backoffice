@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Paiements mobile money')
@section('content')
@php
    $states = ['success' => ['Réussi', 'ok'], 'pending' => ['En attente opérateur', 'warn'], 'failed' => ['Échoué', 'bad'], 'refunded' => ['Remboursé', 'mute']];
    $object = match ($p['purpose']) {
        'recharge' => 'Recharge porte-monnaie',
        'subscription' => 'Abonnement '.($p['plan'] ?? ''),
        default => $purposes[$p['purpose']] ?? $p['purpose'],
    };
    $admin = auth('admin')->user();
@endphp
<div class="card" style="flex-direction:row;align-items:center;gap:14px;flex-wrap:wrap">
    <a class="round" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.payments.index') }}" aria-label="Retour"><span class="ms">arrow_back</span></a>
    <span class="ico ico-xl"><span class="ms">{{ $p['method'] === 'wallet' ? 'account_balance_wallet' : 'phone_iphone' }}</span></span>
    <span style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:200px">
        <b style="font:600 20px var(--rp-font);color:#0A4A40">{{ $p['ref'] }}</b>
        <span class="muted" style="font-size:12.5px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">{{ fdate($p['created_at'], 'DD MMM · HH:mm') }} · {{ $p['client']['name'] }}<span class="pill pill-{{ $states[$p['status']][1] ?? 'mute' }}">{{ $states[$p['status']][0] ?? $p['status'] }}</span></span>
    </span>
    @if ($admin->canRead('clients'))<a class="btn btn-ghost" href="{{ route('admin.clients.show', $p['client']['id']) }}">Voir le client</a>@endif
</div>
@if ($p['failure_reason'])
    <div class="note bad"><span class="ms">error</span><span>Échec signalé par l’opérateur : {{ $p['failure_reason'] }}</span></div>
@endif
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:16px;align-items:start">
    <div class="card">
        <b style="font:600 16px var(--rp-font)">Paiement</b>
        <div class="kv-row"><span>Objet</span><b>{{ $object }}</b></div>
        <div class="kv-row"><span>Montant</span><b>{{ fcfa($p['amount']) }}</b></div>
        <div class="kv-row"><span>Opérateur</span><b>{{ $methods[$p['method']] ?? $p['method'] }}</b></div>
        <div class="kv-row"><span>Numéro payeur</span><b>{{ $p['phone'] ? tel($p['phone']) : '—' }}</b></div>
        <div class="kv-row"><span>Référence opérateur</span><b>{{ $p['provider_ref'] ?? '—' }}</b></div>
        <div class="kv-row"><span>Créé le</span><b>{{ fdate($p['created_at'], 'DD MMM YYYY · HH:mm') }}</b></div>
        <div class="kv-row"><span>Payé le</span><b>{{ $p['paid_at'] ? fdate($p['paid_at'], 'DD MMM YYYY · HH:mm') : '—' }}</b></div>
    </div>
    <div class="stack">
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Client</b>
            <div class="kv-row"><span>Nom</span><b>{{ $p['client']['name'] }}</b></div>
            <div class="kv-row"><span>Identifiant</span><b>{{ $p['client']['id'] }}</b></div>
        </div>
        @if ($p['subscription'])
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Abonnement ouvert</b>
            <div class="kv-row"><span>Formule</span><b>{{ ucfirst($p['subscription']['plan']) }}</b></div>
            <div class="kv-row"><span>Échéance</span><b>{{ fdate($p['subscription']['ends_at'], 'DD MMM YYYY') }}</b></div>
            <div class="kv-row"><span>État</span><b>{{ ['active' => 'Actif', 'expired' => 'Expiré', 'cancelled' => 'Résilié'][$p['subscription']['status']] ?? $p['subscription']['status'] }}</b></div>
        </div>
        @endif
        @if ($p['reservation'])
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Réservation</b>
            <div class="kv-row"><span>Officine</span><b>{{ $p['reservation']['pharmacy']['name'] }}</b></div>
            <div class="kv-row"><span>Recherche</span><b>@if ($admin->canRead('searches'))<a href="{{ route('admin.searches.show', $p['reservation']['search']) }}">{{ $p['reservation']['search'] }}</a>@else{{ $p['reservation']['search'] }}@endif</b></div>
        </div>
        @endif
        <div class="note mute"><span class="ms">info</span><span>Il n’y a pas de remboursement par mobile money : un refus de pharmacie est recrédité sur le porte-monnaie du patient.</span></div>
    </div>
</div>
@endsection
