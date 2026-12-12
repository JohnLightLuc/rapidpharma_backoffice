@extends('layouts.app')
@section('section', 'Finances · Paiements')
@section('title', $p['ref'])
@section('content')
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    <div><small>Statut</small><br>@include('partials.status', ['status' => $p['status']])@if ($p['failure_reason'])<br><small>{{ $p['failure_reason'] }}</small>@endif</div>
    <div><small>Montant</small><br><b>{{ number_format($p['amount'], 0, ',', ' ') }} F</b></div>
    <div><small>Motif</small><br>{{ $purposes[$p['purpose']] ?? $p['purpose'] }}@if ($p['plan']) · {{ ucfirst($p['plan']) }}@endif</div>
    <div><small>Moyen · numéro payeur</small><br>{{ $methods[$p['method']] ?? $p['method'] }} · {{ $p['phone'] ?? '—' }}</div>
    <div><small>Référence de l'opérateur</small><br>{{ $p['provider_ref'] ?? '—' }}</div>
    <div><small>Patient</small><br>@if (auth('admin')->user()->canRead('clients'))<a href="{{ route('admin.clients.show', $p['client']['id']) }}">{{ $p['client']['id'] }}</a>@else{{ $p['client']['id'] }}@endif · {{ $p['client']['name'] ?: '—' }}</div>
    <div><small>Créé le · payé le</small><br>@jourheure($p['created_at']) · @jourheure($p['paid_at'])</div>
    @if ($p['subscription'])<div><small>Abonnement</small><br>{{ ucfirst($p['subscription']['plan']) }} · jusqu'au @jour($p['subscription']['ends_at'])</div>@endif
    @if ($p['reservation'])<div><small>Réservation</small><br>{{ $p['reservation']['pharmacy']['name'] }} · recherche @if (auth('admin')->user()->canRead('searches'))<a href="{{ route('admin.searches.show', $p['reservation']['search']) }}">{{ $p['reservation']['search'] }}</a>@else{{ $p['reservation']['search'] }}@endif</div>@endif
</div>
<p style="color:var(--rp-muted)">Il n'y a pas de remboursement par mobile money : un refus de pharmacie est recrédité sur le porte-monnaie.</p>
@endsection
