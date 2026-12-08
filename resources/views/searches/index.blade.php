@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Recherches')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Réf.</th><th>Client</th><th>Code</th><th>Mode</th><th>Réponses</th><th>Coût</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($searches as $x)
            <tr><td><a href="{{ route('admin.searches.show', $x) }}">{{ $x->ref }}</a></td><td>{{ $x->client->public_id }}</td><td>{{ $x->code->code }} · {{ $x->code->pharmacy->name }}</td><td>{{ ucfirst($x->mode) }}</td><td>{{ $x->responses_count }}</td><td>{{ $x->cost }} F</td><td>@include('partials.status', ['status' => $x->status])</td></tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($searches, 'links')) {{ $searches->links() }} @endif
</div>
@endsection
