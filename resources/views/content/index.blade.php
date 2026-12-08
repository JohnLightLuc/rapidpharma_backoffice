@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Modération des contenus')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Titre</th><th>Officine</th><th>Type</th><th>Signalements</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($articles as $x)
            <tr><td>{{ $x->title }}</td><td>{{ $x->pharmacy->name }}</td><td>{{ ucfirst($x->type) }}</td><td>{{ $x->reports }}</td><td>@include('partials.status', ['status' => $x->status])</td><td>@if ($canWrite)<form method="POST" action="{{ route('admin.content.moderate', [$x, $x->status === 'published' ? 'remove' : 'publish']) }}">@csrf<button class="btn btn-outline">{{ $x->status === 'published' ? 'Retirer' : 'Publier' }}</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($articles, 'links')) {{ $articles->links() }} @endif
</div>
@endsection
