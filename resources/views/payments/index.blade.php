@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Paiements mobile money')
@section('intro', 'Recharges du porte-monnaie, souscriptions d’abonnement et frais de réservation. RapidPharma n’encaisse aucun paiement de médicament.')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.payments.export', request()->only('q', 'purpose', 'method', 'status', 'from', 'to')) }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@section('content')
@php
    $s = $summary;
    $states = ['success' => ['Réussi', 'ok'], 'pending' => ['En attente opérateur', 'warn'], 'failed' => ['Échoué', 'bad'], 'refunded' => ['Remboursé', 'mute']];
    $objects = fn ($p) => match ($p['purpose']) {
        'recharge' => 'Recharge porte-monnaie',
        'subscription' => 'Abonnement '.($p['plan'] ?? ''),
        default => $purposes[$p['purpose']] ?? $p['purpose'],
    };
    $tabs = ['' => 'Tous', 'success' => 'Réussis', 'pending' => 'En attente', 'failed' => 'Échoués'] + ($counts['refunded'] ? ['refunded' => 'Remboursés'] : []);
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Encaissé ce mois</span><span class="kpi-v">{{ fcfa($s['cash_in']) }}</span><span class="kpi-d">Recharges et abonnements par mobile money</span></div>
    <div class="kpi"><span class="kpi-l">Recharges</span><span class="kpi-v">{{ fm($s['recharges']) }}</span><span class="kpi-d">{{ $s['recharge_common'] ? 'Montant le plus courant : '.fcfa($s['recharge_common']) : 'Ce mois-ci' }}</span></div>
    <div class="kpi"><span class="kpi-l">Souscriptions</span><span class="kpi-v">{{ fm($s['subscriptions']) }}</span><span class="kpi-d">Mobile money ou porte-monnaie</span></div>
    <div class="kpi"><span class="kpi-l">Taux d’échec</span><span class="kpi-v">{{ $s['failure_rate'] === null ? '—' : str_replace('.', ',', $s['failure_rate']).' %' }}</span><span class="kpi-d">{{ $s['worst_method'] && $s['worst_method']['rate'] ? $methods[$s['worst_method']['method']].' : '.str_replace('.', ',', $s['worst_method']['rate']).' %' : 'Ce mois-ci' }}</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => $tabs, 'counts' => $counts, 'countAll' => $counts['all'], 'status' => $status, 'placeholder' => 'Référence, identifiant ou téléphone…', 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:860px">
            <thead><tr><th>Référence</th><th>Client</th><th>Objet</th><th>Opérateur</th><th>Montant</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $p)
                <tr data-href="{{ route('admin.payments.show', $p['ref']) }}">
                    <td><b>{{ $p['ref'] }}</b><span class="sub">{{ fdate($p['created_at'], 'DD MMM · HH:mm') }}</span></td>
                    <td>{{ $p['client']['name'] }}</td>
                    <td>{{ $objects($p) }}</td>
                    <td>{{ $methods[$p['method']] ?? $p['method'] }}</td>
                    <td><b>{{ fcfa($p['amount']) }}</b></td>
                    <td><span class="pill pill-{{ $states[$p['status']][1] ?? 'mute' }}">{{ $states[$p['status']][0] ?? $p['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="tbl-empty">Aucun paiement ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
