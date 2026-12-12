@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Box de collecte')
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@section('content')
<div class="actions" style="justify-content:space-between;align-items:center">
    <div class="grid-kpi" style="flex:1">
        <div class="kpi"><span class="l">Box installées</span><span class="v">{{ $counts['total'] }}</span></div>
        <div class="kpi"><span class="l">Actives</span><span class="v">{{ $counts['active'] }}</span></div>
        <div class="kpi"><span class="l">À vider</span><span class="v" style="color:var(--rp-amber)">{{ $counts['to_empty'] }}</span></div>
    </div>
    @if ($canWrite)<a class="btn btn-primary" href="{{ route('admin.boxes.create') }}"><span class="ms">add</span>Ajouter une box</a>@endif
</div>
@if ($markers->isNotEmpty())<div class="card" style="padding:8px"><div id="box-map"></div></div>@endif
<div class="card">
    <table class="table">
        <thead><tr><th>Code</th><th>Pharmacie</th><th>Commune</th><th>Remplissage</th><th>Statut</th><th>Dernière collecte</th></tr></thead>
        <tbody>
        @forelse ($boxes as $b)
            <tr>
                <td><a href="{{ route('admin.boxes.show', $b['code']) }}">{{ $b['code'] }}</a></td>
                <td>{{ $b['pharmacy']['name'] }}</td>
                <td>{{ $b['pharmacy']['commune'] ?? $b['pharmacy']['ville'] }}</td>
                <td style="min-width:160px"><div class="gauge {{ $b['fill_percent'] >= 100 ? 'full' : ($b['to_empty'] ? 'warn' : '') }}"><span style="width:{{ min(100, $b['fill_percent']) }}%"></span></div><small>{{ $b['fill_percent'] }} %</small></td>
                <td>@include('partials.status', ['status' => $b['status']])</td>
                <td>@jour($b['last_collected_at'])</td>
            </tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucune box installée.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
@if ($markers->isNotEmpty())
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const markers = @json($markers);
const map = L.map('box-map').setView([5.345, -4.02], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
markers.forEach(m => {
    const color = m.status !== 'active' ? '#7A8A8E' : m.to_empty ? '#D9822B' : '#0B7A68';
    L.circleMarker([m.lat, m.lng], { radius: 10, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
        .bindPopup('<b>' + esc(m.code) + '</b><br>' + esc(m.name) + '<br>Remplissage : ' + m.fill + ' %<br><a href="' + esc(m.url) + '">Voir la box</a>').addTo(map);
});
</script>
@endpush
@endif
