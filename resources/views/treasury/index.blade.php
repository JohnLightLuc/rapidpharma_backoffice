@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Trésorerie · '.ucfirst($label))
@section('content')
@php($f = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div class="actions">
    <a class="btn btn-outline" href="{{ route('admin.treasury.index', ['month' => $previous]) }}"><span class="ms">chevron_left</span>Mois précédent</a>
    <a class="btn btn-outline" href="{{ route('admin.treasury.index', ['month' => $next]) }}">Mois suivant<span class="ms">chevron_right</span></a>
</div>
<div class="grid-kpi">
    <div class="kpi"><span class="l">Revenu RapidPharma</span><span class="v">{{ $f($t['revenue']['total']) }}</span></div>
    <div class="kpi"><span class="l">Reçu par mobile money</span><span class="v">{{ $f($t['cash_in']['recharges'] + $t['cash_in']['direct']) }}</span><small>Recharges {{ $f($t['cash_in']['recharges']) }} · paiements directs {{ $f($t['cash_in']['direct']) }}</small></div>
    <div class="kpi"><span class="l">Dû aux pharmacies</span><span class="v">{{ $f($t['pharmacies_due']['total']) }}</span></div>
    <div class="kpi"><span class="l">Porte-monnaie des patients (aujourd'hui)</span><span class="v">{{ $f($t['wallets_balance']) }}</span></div>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    <div class="card"><h2 style="margin:0 0 12px;font-size:16px">Revenu du mois</h2>
        <table class="table"><tbody>
            <tr><td>Recherches payées, moins les recrédits</td><td style="text-align:right">{{ $f($t['revenue']['searches']) }}</td></tr>
            <tr><td>Abonnements</td><td style="text-align:right">{{ $f($t['revenue']['subscriptions']) }}</td></tr>
            <tr><td>Part RapidPharma des frais de réservation</td><td style="text-align:right">{{ $f($t['revenue']['reservation_fees']) }}</td></tr>
            <tr><td>Gestes commerciaux</td><td style="text-align:right">{{ $f($t['revenue']['goodwill']) }}</td></tr>
            <tr><td><b>Total</b></td><td style="text-align:right"><b>{{ $f($t['revenue']['total']) }}</b></td></tr>
        </tbody></table>
    </div>
    <div class="card"><h2 style="margin:0 0 12px;font-size:16px">Détails</h2>
        <table class="table"><tbody>
            <tr><td>Recherches payées</td><td style="text-align:right">{{ $f($t['details']['searches_paid']) }}</td></tr>
            <tr><td>Recherches recréditées</td><td style="text-align:right">{{ $f($t['details']['searches_recredited']) }}</td></tr>
            <tr><td>Frais de réservation recrédités</td><td style="text-align:right">{{ $f($t['details']['fees_recredited']) }}</td></tr>
            <tr><td>Frais en attente (réservations pas encore retirées)</td><td style="text-align:right">{{ $f($t['details']['fees_pending']) }}</td></tr>
        </tbody></table>
    </div>
</div>
<div class="card"><h2 style="margin:0 0 4px;font-size:16px">Part des frais due aux pharmacies</h2>
    <p style="margin:0 0 12px;color:var(--rp-muted)">Acquise quand la réservation est retirée, ou confirmée puis non retirée. Les versements ne sont pas encore suivis.</p>
    <table class="table">
        <thead><tr><th>Pharmacie</th><th>Réservations</th><th style="text-align:right">Dû</th></tr></thead>
        <tbody>
        @forelse ($t['pharmacies_due']['by_pharmacy'] as $p)
            <tr><td>{{ $p['name'] }} <small>{{ $p['code'] }}</small></td><td>{{ $p['reservations'] }}</td><td style="text-align:right">{{ $f($p['due']) }}</td></tr>
        @empty
            <tr><td colspan="3" style="color:var(--rp-muted)">Rien de dû ce mois-ci.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
