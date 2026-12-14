@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Messages du site')
@section('intro', 'Messages laissés par les visiteurs sur le formulaire de contact du site. Ils n’ont pas de compte : la réponse se fait par téléphone ou par e-mail.')
@section('content')
@php
    $profiles = ['patient' => 'Patient', 'pharmacie' => 'Pharmacie', 'partenaire' => 'Partenaire', 'autre' => 'Autre'];
    $states = ['new' => ['Nouveau', 'warn'], 'in_progress' => ['En cours', 'info'], 'done' => ['Traité', 'ok']];
    $mine = request()->boolean('mine');
    $keep = array_filter(['status' => $filters['status'] === 'active' ? null : $filters['status'], 'profile' => $filters['profile'] === 'all' ? null : $filters['profile'], 'mine' => $mine ? 1 : null, 'q' => request('q')]);
    $url = fn (array $over) => route('admin.contact-messages.index', array_filter($over + $keep, fn ($v) => $v !== null));
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Nouveaux</span><span class="kpi-v">{{ $counts['new'] }}</span><span class="kpi-d">En attente de prise en charge</span></div>
    <div class="kpi"><span class="kpi-l">En cours</span><span class="kpi-v">{{ $counts['in_progress'] }}</span><span class="kpi-d">Pris en charge</span></div>
    <div class="kpi"><span class="kpi-l">Non assignés</span><span class="kpi-v" style="{{ $counts['unassigned'] ? 'color:#A8322A' : '' }}">{{ $counts['unassigned'] }}</span><span class="kpi-d">Messages à traiter</span></div>
</div>
<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <nav class="seg">@foreach (['all' => 'Tous les profils'] + $profiles as $v => $l)<a href="{{ $url(['profile' => $v === 'all' ? null : $v, 'page' => null]) }}" class="{{ $filters['profile'] === $v ? 'on' : '' }}">{{ $l }}</a>@endforeach</nav>
    <a class="btn btn-ghost" style="{{ $mine ? 'background:#E3F2EE;border-color:#0B7A68' : '' }}" href="{{ $url(['mine' => $mine ? null : 1, 'page' => null]) }}"><span class="ms">assignment_ind</span>Assignés à moi</a>
</div>
<div class="tbl-wrap">
    <div class="list-bar">
        @foreach (['active' => ['À traiter', $counts['new'] + $counts['in_progress']], 'new' => ['Nouveaux', $counts['new']], 'in_progress' => ['En cours', $counts['in_progress']], 'done' => ['Traités', null]] as $v => [$l, $n])
            <a class="chip {{ $filters['status'] === $v ? 'on' : '' }}" href="{{ $url(['status' => $v === 'active' ? null : $v, 'page' => null]) }}">{{ $l }}@if ($n !== null)<span class="n">{{ $n }}</span>@endif</a>
        @endforeach
        <span style="flex:1"></span>
        <form class="list-search" method="GET" role="search"><span class="ms">search</span>
            @foreach (array_diff_key($keep, ['q' => 1]) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Référence, nom, contact, texte…" aria-label="Rechercher un message"></form>
        <span class="count">{{ $meta['total'] }} élément{{ $meta['total'] > 1 ? 's' : '' }}</span>
    </div>
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:900px">
            <thead><tr><th>Référence</th><th>Visiteur</th><th>Profil</th><th>Message</th><th>Assigné à</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $m)
                <tr data-href="{{ route('admin.contact-messages.show', $m['ref']) }}">
                    <td><b>{{ $m['ref'] }}</b><span class="sub">{{ $filters['status'] === 'done' && $m['handled_at'] ? 'Traité le '.fdate($m['handled_at'], 'DD MMM · HH:mm') : fdate($m['created_at'], 'DD MMM · HH:mm') }}</span></td>
                    <td><b>{{ $m['name'] }}</b><span class="sub">{{ $m['contact'] }}</span></td>
                    <td>{{ $profiles[$m['profile']] ?? '—' }}</td>
                    <td><span style="max-width:340px">{{ $m['excerpt'] }}</span></td>
                    <td><span class="{{ $m['assignee'] ? '' : 'tk-unassigned' }}">{{ $m['assignee']['name'] ?? 'Non assigné' }}</span></td>
                    <td><span class="pill pill-{{ $states[$m['status']][1] ?? 'mute' }}">{{ $states[$m['status']][0] ?? $m['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="tbl-empty">Aucun message dans cette vue.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
