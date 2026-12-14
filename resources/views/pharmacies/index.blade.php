@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Pharmacies')
@section('intro', 'Suivez l’activité de chaque officine. Celles qui laissent plusieurs requêtes successives sans réponse passent inactives : relancez-les, suspendez ou retirez un compte si nécessaire.')
@section('search', 'Filtrer cette liste…')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.pharmacies.export', request()->only('status', 'q')) }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@section('content')
@php
    $validated = ($counts['active'] ?? 0) + ($counts['stale'] ?? 0) + ($counts['inactive'] ?? 0) + ($counts['suspended'] ?? 0);
    $stale = ($counts['stale'] ?? 0) + ($counts['inactive'] ?? 0);
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Officines validées</span><span class="kpi-v">{{ fm($validated) }}</span><span class="kpi-d">Hors officines retirées</span></div>
    <div class="kpi"><span class="kpi-l">Actives</span><span class="kpi-v">{{ fm($counts['active'] ?? 0) }}</span><span class="kpi-d">Reçoivent les requêtes</span></div>
    <div class="kpi"><span class="kpi-l">Inactives</span><span class="kpi-v">{{ fm($stale) }}</span><span class="kpi-d">≥ {{ $summary['inactive_after'] }} requêtes sans réponse</span></div>
    <div class="kpi"><span class="kpi-l">Taux de réponse moyen</span><span class="kpi-v">{{ $summary['answer_rate'] === null ? '—' : $summary['answer_rate'].' %' }}</span><span class="kpi-d">Délai médian {{ duree($summary['median_answer_seconds']) }} · 30 jours</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => ['' => 'Toutes', 'active' => 'Actives', 'stale' => 'Inactives', 'suspended' => 'Suspendues', 'removed' => 'Retirées'], 'status' => $status, 'placeholder' => 'Nom, quartier, titulaire, n° OFF…'])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:940px">
            <thead><tr><th>Officine</th><th>Titulaire</th><th>Codes remis</th><th>Requêtes reçues</th><th>Réponse</th><th>Statut</th><th>Garde</th></tr></thead>
            <tbody>
            @forelse ($data as $x)
                @php $isStale = $x['status'] === 'active' && $x['unanswered_streak'] >= $summary['inactive_after']; @endphp
                <tr data-href="{{ route('admin.pharmacies.show', $x['code']) }}">
                    <td><b>{{ $x['name'] }}</b><span class="sub">{{ $x['quartier'] ?? $x['commune'] }} · {{ $x['code'] }}</span></td>
                    <td><span>{{ $x['titulaire'] ?? '—' }}</span><span class="sub">{{ isset($x['titulaire_phone']) ? tel($x['titulaire_phone']) : '' }}</span></td>
                    <td>{{ fm($x['codes'] ?? 0) }}</td>
                    <td>{{ fm($x['requests'] ?? 0) }}</td>
                    <td><span>{{ ($x['answer_rate'] ?? null) === null ? '—' : $x['answer_rate'].' %' }}</span><span class="sub">{{ duree($x['avg_answer_seconds'] ?? null) }}</span></td>
                    <td>@if ($isStale)<span class="pill pill-warn" title="{{ $x['unanswered_streak'] }} requêtes de suite sans réponse">Inactive</span>@else @include('partials.status', ['status' => $x['status']])@endif</td>
                    <td>@if ($x['garde_until'])<span class="pill pill-info">De garde</span>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="tbl-empty">Aucun élément ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
