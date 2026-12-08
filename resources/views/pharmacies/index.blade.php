@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Pharmacies')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Code</th><th>Officine</th><th>Commune</th><th>Box</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($pharmacies as $x)
            <tr><td>{{ $x->code }}</td><td><a href="{{ route('admin.pharmacies.show', $x) }}">{{ $x->name }}</a></td><td>{{ $x->commune }}</td><td>{{ $x->box->code ?? '—' }}</td><td>@include('partials.status', ['status' => $x->status])</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($pharmacies, 'links')) {{ $pharmacies->links() }} @endif
</div>
@endsection
