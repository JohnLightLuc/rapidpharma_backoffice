@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Modération des contenus')
@section('intro', 'Les conseils et astuces publiés par les officines peuvent être partagés par les patients. Relisez les articles avant diffusion et examinez les signalements.')
@section('content')
@php
    $states = ['published' => ['Publié', 'ok'], 'reported' => ['Signalé', 'bad'], 'review' => ['En revue', 'warn'], 'removed' => ['Retiré', 'mute'], 'draft' => ['Brouillon', 'mute']];
    $tabs = ['' => 'Tous', 'reported' => 'Signalés', 'review' => 'En revue', 'published' => 'Publiés'] + ($counts['removed'] ? ['removed' => 'Retirés'] : []);
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Articles publiés</span><span class="kpi-v">{{ fm($summary['published']) }}</span><span class="kpi-d">{{ ($summary['types']['conseil'] ?? 0) }} conseils · {{ ($summary['types']['astuce'] ?? 0) }} astuces</span></div>
    <div class="kpi"><span class="kpi-l">Partages patients</span><span class="kpi-v">{{ fm($summary['shares']) }}</span><span class="kpi-d">@php $ch = collect($summary['shares_30d'] ?? [])->filter()->sortDesc(); $chl = ['whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'sms' => 'SMS', 'copy' => 'lien copié', 'other' => 'autre']; @endphp{{ $ch->isEmpty() ? 'Cumul des articles en ligne' : '30 j : '.$ch->map(fn ($n, $k) => ($chl[$k] ?? $k).' '.$n)->take(3)->join(' · ') }}</span></div>
    <div class="kpi"><span class="kpi-l">En revue</span><span class="kpi-v">{{ $counts['review'] }}</span><span class="kpi-d">Avant publication</span></div>
    <div class="kpi"><span class="kpi-l">Signalés</span><span class="kpi-v" style="{{ $counts['reported'] ? 'color:#A8322A' : '' }}">{{ $counts['reported'] }}</span><span class="kpi-d">Par les patients</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => $tabs, 'counts' => $counts, 'countAll' => $counts['all'], 'status' => $status, 'placeholder' => 'Titre, auteur ou officine…', 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:860px">
            <thead><tr><th>Article</th><th>Officine</th><th>Type</th><th>Publié</th><th>Partages</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $a)
                <tr data-href="{{ route('admin.content.show', $a['id']) }}">
                    <td><b style="max-width:440px">{{ $a['title'] }}</b><span class="sub">ART-{{ str_pad($a['id'], 3, '0', STR_PAD_LEFT) }}{{ $a['reports'] ? ' · '.$a['reports'].' signalement'.($a['reports'] > 1 ? 's' : '') : '' }}</span></td>
                    <td>{{ $a['pharmacy']['name'] }}<span class="sub">{{ $a['author'] }}</span></td>
                    <td><span class="pill pill-{{ $a['type'] === 'conseil' ? 'info' : 'info' }}">{{ ucfirst($a['type']) }}</span></td>
                    <td>{{ $a['published_at'] ? fdate($a['published_at'], 'DD MMM') : '—' }}</td>
                    <td>{{ fm($a['shares']) }}</td>
                    <td><span class="pill pill-{{ $states[$a['status']][1] ?? 'mute' }}">{{ $states[$a['status']][0] ?? $a['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="tbl-empty">Aucun article ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
