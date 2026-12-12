@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Journal d\'audit')
@section('content')
<div class="card">
    <form method="GET" class="actions" role="search" style="justify-content:flex-end;margin-bottom:12px">
        <input class="input" style="width:280px;height:40px" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Action ou cible" aria-label="Action ou cible">
        <button class="btn btn-outline">Rechercher</button>
    </form>
    <table class="table">
        <thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Cible</th><th>Détail</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td>@jourheure($x['created_at'])</td><td>{{ $x['admin'] ?? '—' }}</td><td>{{ $x['action'] }}</td><td>{{ $x['target'] ?? '—' }}</td><td><small>{{ $x['meta'] ? json_encode($x['meta'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</small></td><td>{{ $x['ip'] }}</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucune action.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
