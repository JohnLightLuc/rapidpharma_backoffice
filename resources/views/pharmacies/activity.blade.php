@extends('layouts.app')
@section('section', 'Officines · Pharmacies')
@section('title', "Journal de l'équipe · ".$code)
@section('content')
<div><a href="{{ route('admin.pharmacies.show', $code) }}">← Retour à la fiche</a></div>
<div class="card">
    @include('partials.filters', ['placeholder' => 'Action ou cible'])
    <table class="table">
        <thead><tr><th>Date</th><th>Membre</th><th>Action</th><th>Cible</th><th>Appareil</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td>@jourheure($x['created_at'])</td><td>{{ $x['member'] ?? '—' }}</td><td>{{ $x['action'] }}</td><td>{{ $x['target'] ?? '—' }}</td><td>{{ $x['device'] ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucune action.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
