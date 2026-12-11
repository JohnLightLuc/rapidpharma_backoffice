@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Inscriptions (KYC)')
@section('content')
<div class="card">
    @include('partials.filters', ['tabs' => ['pending' => 'À valider', 'more' => 'Complément demandé', 'rejected' => 'Refusées', 'active' => 'Validées'], 'placeholder' => 'Nom, code, agrément, titulaire…'])
    <table class="table">
        <thead><tr><th>Dossier</th><th>Officine</th><th>Titulaire</th><th>Ville</th><th>Statut</th><th>Reçu le</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td>{{ $x['code'] }}</td><td><a href="{{ route('admin.kyc.show', $x['code']) }}">{{ $x['name'] }}</a></td><td>{{ $x['titulaire'] }}</td><td>{{ $x['commune'] ?? $x['ville'] }}</td><td>@include('partials.status', ['status' => $x['status']])</td><td>@jour($x['submitted_at'])</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun dossier.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
