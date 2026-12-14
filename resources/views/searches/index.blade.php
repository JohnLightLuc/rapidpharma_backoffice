@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Recherches de disponibilité')
@section('intro', 'Chaque recherche s’ouvre avec un code remis par une officine. Suivez la diffusion, les réponses et les recrédits automatiques.')
@section('search', 'Filtrer cette liste…')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.searches.export', request()->only('status', 'q')) }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@section('content')
@php
    $modes = ['ordonnance' => 'Ordonnance', 'photo' => 'Photo', 'liste' => 'Liste'];
    // Les états sans recherche sont masqués, sauf « En cours » et l'onglet choisi.
    $tabs = collect(['' => 'Toutes', 'diffusing' => 'En cours', 'answered' => 'Répondues', 'reserved' => 'Réservées', 'no_answer' => 'Sans réponse', 'recredited' => 'Recréditées', 'stopped' => 'Arrêtées'])
        ->filter(fn ($l, $k) => in_array($k, ['', 'diffusing', $status], true) || ($counts[$k] ?? 0) > 0)->all();
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Recherches (7 j)</span><span class="kpi-v">{{ fm($summary['searches']) }}</span><span class="kpi-d">Codes remis : {{ fm($summary['codes']) }} · utilisés {{ $summary['codes'] ? round($summary['codes_used'] / $summary['codes'] * 100) : 0 }} %</span></div>
    <div class="kpi"><span class="kpi-l">Taux de réponse</span><span class="kpi-v">{{ $summary['answer_rate'] === null ? '—' : $summary['answer_rate'].' %' }}</span><span class="kpi-d">Objectif ≥ 90 %</span></div>
    <div class="kpi"><span class="kpi-l">Délai médian</span><span class="kpi-v">{{ duree($summary['median_answer_seconds']) }}</span><span class="kpi-d">Clôture à {{ $summary['close_minutes'] }} min</span></div>
    <div class="kpi"><span class="kpi-l">Recréditées</span><span class="kpi-v">{{ fm($summary['recredited']) }}</span><span class="kpi-d">{{ fcfa($summary['recredited_amount']) }} · paiement à l’usage</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => $tabs, 'counts' => $counts, 'status' => $status, 'placeholder' => 'Référence, identifiant ou téléphone…', 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:1080px">
            <thead><tr><th>Requête</th><th>Patient</th><th>Code remis par</th><th>Demande</th><th>Diffusion</th><th>Réponses</th><th>Paiement</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $s)
                <tr data-href="{{ route('admin.searches.show', $s['ref']) }}">
                    <td><b>{{ $s['ref'] }}</b><span class="sub">{{ fdate($s['created_at'], 'D MMM · HH:mm') }}</span></td>
                    <td><span>{{ $s['client']['name'] }}</span></td>
                    <td><span>{{ $s['issuer']['name'] ?? '—' }}</span></td>
                    <td><span>{{ $modes[$s['mode']] ?? $s['mode'] }}</span><span class="sub">{{ $s['zone'] ?? '' }}</span></td>
                    <td><span>{{ $s['pharmacies'] }} officine{{ $s['pharmacies'] > 1 ? 's' : '' }}</span></td>
                    <td><span>{{ $s['responses'] }} réponse{{ $s['responses'] > 1 ? 's' : '' }}</span><span class="sub">{{ $s['first_answer_seconds'] === null ? '—' : duree($s['first_answer_seconds']) }}</span></td>
                    <td>@if ($s['cost'] > 0)<span class="pill pill-mute">{{ fcfa($s['cost']) }}</span>@else<span class="pill pill-info">Abonnement</span>@endif</td>
                    <td>@include('partials.status', ['status' => $s['status']])</td>
                </tr>
            @empty
                <tr><td colspan="8" class="tbl-empty">Aucun élément ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
