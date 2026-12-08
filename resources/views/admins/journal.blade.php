@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Journal d\'audit')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Cible</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $x)
            <tr><td>{{ $x->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $x->admin->name ?? '—' }}</td><td>{{ $x->action }}</td><td>{{ $x->target }}</td><td>{{ $x->ip }}</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($logs, 'links')) {{ $logs->links() }} @endif
</div>
@endsection
