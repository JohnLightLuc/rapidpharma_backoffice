@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Trésorerie · mois en cours')
@section('content')
@php($f = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div class="grid-kpi">
    <div class="kpi"><span class="l">Recherches</span><span class="v">{{ $f($searches) }}</span></div>
    <div class="kpi"><span class="l">Abonnements</span><span class="v">{{ $f($subscriptions) }}</span></div>
    <div class="kpi"><span class="l">Frais de réservation</span><span class="v">{{ $f($feesTotal) }}</span></div>
    <div class="kpi"><span class="l">Part RapidPharma (70 %)</span><span class="v">{{ $f($feesPlatform) }}</span></div>
    <div class="kpi"><span class="l">À reverser aux officines (30 %)</span><span class="v">{{ $f($feesPharmacy) }}</span></div>
    <div class="kpi"><span class="l">Recrédits</span><span class="v" style="color:var(--rp-amber)">−{{ $f($recredits) }}</span></div>
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Reversements par officine</h2>
    <table class="table"><thead><tr><th>Officine</th><th>Réservations</th><th>Montant dû</th></tr></thead>
    <tbody>@foreach ($byPharmacy as $r)<tr><td>{{ $r->pharmacy->name }}</td><td>{{ $r->n }}</td><td>{{ $f($r->due) }}</td></tr>@endforeach</tbody></table>
</div>
@endsection
