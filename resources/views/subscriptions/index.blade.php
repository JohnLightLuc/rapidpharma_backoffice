@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Abonnements')
@section('content')
<div class="grid-kpi">
    @foreach ($summary['active'] as $key => $p)
        <div class="kpi"><span class="l">{{ $p['label'] }} · {{ number_format($p['price'], 0, ',', ' ') }} F</span><span class="v">{{ $p['subscribers'] }}</span><small>abonnés en cours</small></div>
    @endforeach
    <div class="kpi"><span class="l">Souscrits ce mois-ci</span><span class="v">{{ $summary['month']['subscriptions'] }}</span><small>{{ number_format($summary['month']['amount'], 0, ',', ' ') }} F</small></div>
</div>
<div class="card">
    <div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:12px">
        <nav class="actions" aria-label="Filtrer par état">
            @foreach (['' => 'Tous', 'active' => 'En cours', 'ending' => 'Échéance sous 7 jours', 'expired' => 'Expirés', 'cancelled' => 'Annulés'] as $value => $label)
                <a class="btn {{ (string) $status === (string) $value ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.subscriptions.index', array_filter(['status' => $value, 'plan' => request('plan')])) }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="actions">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <select class="input" name="plan" style="width:auto;height:40px" onchange="this.form.submit()" aria-label="Formule"><option value="">Toutes les formules</option>@foreach ($summary['active'] as $key => $p)<option value="{{ $key }}" @selected(request('plan') === $key)>{{ $p['label'] }}</option>@endforeach</select>
        </form>
    </div>
    <table class="table">
        <thead><tr><th>Patient</th><th>Formule</th><th>Prix payé</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td>@if (auth('admin')->user()->canRead('clients'))<a href="{{ route('admin.clients.show', $x['client']['id']) }}">{{ $x['client']['id'] }}</a>@else{{ $x['client']['id'] }}@endif · {{ $x['client']['name'] ?: '—' }}</td><td>{{ $summary['active'][$x['plan']]['label'] ?? ucfirst($x['plan']) }}</td><td>{{ number_format($x['price'], 0, ',', ' ') }} F</td><td>@jour($x['starts_at'])</td><td>@jour($x['ends_at'])</td><td>@include('partials.status', ['status' => $x['status']])</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun abonnement.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
