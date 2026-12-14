@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Clients')
@section('intro', 'Consultez les comptes patients, leur offre, leur porte-monnaie et leur activité. Suspendez un compte en cas d’abus.')
@section('search', 'Filtrer cette liste…')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.clients.export', request()->only('q')) }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@section('content')
@php
    $plans = ['annuel' => ['Annuel', 'ok'], 'trimestriel' => ['Trimestriel', 'info'], 'mensuel' => ['Mensuel', 'info']];
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Utilisateurs inscrits</span><span class="kpi-v">{{ fm($counts['all']) }}</span><span class="kpi-d">+{{ fm($summary['new_week']) }} ces 7 derniers jours</span></div>
    <div class="kpi"><span class="kpi-l">Abonnés actifs</span><span class="kpi-v">{{ fm($counts['subscribed']) }}</span><span class="kpi-d">{{ $counts['all'] ? round($counts['subscribed'] / $counts['all'] * 100) : 0 }} % des utilisateurs</span></div>
    <div class="kpi"><span class="kpi-l">Soldes porte-monnaie</span><span class="kpi-v">{{ fcfa($summary['wallets']) }}</span><span class="kpi-d">Prépayé non consommé</span></div>
    <div class="kpi"><span class="kpi-l">Recherches par utilisateur</span><span class="kpi-v">{{ $summary['searches_per_user'] === null ? '—' : number_format($summary['searches_per_user'], 1, ',', ' ') }}</span><span class="kpi-d">Moyenne sur 30 jours</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => $tabs, 'counts' => ['subscribed' => $counts['subscribed'], 'free' => $counts['free'], 'suspended' => $counts['suspended']], 'countAll' => $counts['all'], 'status' => $status, 'placeholder' => 'Nom ou numéro de téléphone…', 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:860px">
            <thead><tr><th>Client</th><th>Offre</th><th>Porte-monnaie</th><th>Recherches</th><th>Inscrit le</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $c)
                <tr data-href="{{ route('admin.clients.show', $c['id']) }}">
                    <td><b>{{ $c['name'] ?: 'Sans nom' }}</b><span class="sub">{{ $c['phone'] ? tel($c['phone']).' · ' : '' }}{{ $c['id'] }}</span></td>
                    <td>@if ($c['plan'])<span class="pill pill-{{ $plans[$c['plan']][1] }}">{{ $plans[$c['plan']][0] }}</span>@else<span class="pill pill-mute">Libre</span>@endif</td>
                    <td>{{ fcfa($c['wallet']) }}</td>
                    <td>{{ fm($c['searches']) }}</td>
                    <td>{{ fdate($c['created_at'], 'DD MMM YYYY') }}</td>
                    <td>@include('partials.status', ['status' => $c['status'], 'masc' => true])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tbl-empty">Aucun élément ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
