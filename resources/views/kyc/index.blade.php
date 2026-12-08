@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Inscriptions (KYC)')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Officine</th><th>Titulaire</th><th>Commune</th><th>Statut</th><th>Reçue le</th></tr></thead>
        <tbody>
        @forelse ($pharmacies as $x)
            <tr><td><a href="{{ route('admin.kyc.show', $x) }}">{{ $x->name }}</a></td><td>{{ $x->titulaire }}</td><td>{{ $x->commune }}</td><td>@include('partials.status', ['status' => $x->status])</td><td>{{ $x->created_at->format('d/m/Y') }}</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($pharmacies, 'links')) {{ $pharmacies->links() }} @endif
</div>
@endsection
