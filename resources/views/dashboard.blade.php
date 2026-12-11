@extends('layouts.app')
@section('section', 'Pilotage')
@section('title', 'Tableau de bord')
@section('content')
<div class="grid-kpi">
    @foreach ($kpis as [$label, $value, $icon])
        <div class="kpi"><span class="l"><span class="ms">{{ $icon }}</span>{{ $label }}</span><span class="v">{{ is_numeric($value) ? number_format($value, 0, ',', ' ') : $value }}</span></div>
    @endforeach
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">À traiter</h2>
    <div class="grid-kpi">
        @forelse ($alerts as ['label' => $label, 'count' => $n, 'route' => $route])
            <a href="{{ route($route) }}" class="kpi" style="color:inherit"><span class="l">{{ $label }}</span><span class="v" style="color:{{ $n ? 'var(--rp-amber)' : 'var(--rp-green-900)' }}">{{ $n }}</span></a>
        @empty
            <span style="color:var(--rp-muted)">Rien à traiter pour votre rôle.</span>
        @endforelse
    </div>
</div>
@if ($latest !== null)
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Dernières recherches</h2>
    <table class="table">
        <thead><tr><th>Réf.</th><th>Client</th><th>Mode</th><th>Statut</th><th>Date</th></tr></thead>
        <tbody>
        @forelse ($latest as $s)
            <tr><td>{{ $s['ref'] }}</td><td>{{ $s['client'] }}</td><td>{{ ucfirst($s['mode']) }}</td><td>@include('partials.status', ['status' => $s['status']])</td><td>{{ \Illuminate\Support\Carbon::parse($s['created_at'])->format('d/m H:i') }}</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucune recherche.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
