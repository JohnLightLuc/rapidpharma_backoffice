@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Modération des contenus')
@section('content')
<div class="card">
    @include('partials.filters', ['tabs' => ['review' => 'À relire', 'reported' => 'Signalés', 'published' => 'Publiés', 'removed' => 'Retirés', 'all' => 'Tous'], 'counts' => $counts + ['all' => array_sum($counts)], 'placeholder' => 'Titre, auteur, pharmacie'])
    <table class="table">
        <thead><tr><th>Titre</th><th>Pharmacie</th><th>Type</th><th>Thème</th><th>Signalements</th><th>Modifié le</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td><a href="{{ route('admin.content.show', $x['id']) }}">{{ $x['title'] }}</a></td><td>{{ $x['pharmacy']['name'] }}</td><td>{{ ucfirst($x['type']) }}</td><td>{{ $x['theme'] ?? '—' }}</td><td>{{ $x['reports'] }}</td><td>@jourheure($x['updated_at'])</td><td>@include('partials.status', ['status' => $x['status']])</td></tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun article.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
