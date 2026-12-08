@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Box de collecte')
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@section('content')
<div class="actions" style="justify-content:space-between;align-items:center">
    <div class="grid-kpi" style="flex:1">
        <div class="kpi"><span class="l">Box installées</span><span class="v">{{ $kpis['total'] }}</span></div>
        <div class="kpi"><span class="l">Actives</span><span class="v">{{ $kpis['active'] }}</span></div>
        <div class="kpi"><span class="l">À vider (≥ {{ config('rapidpharma.box.alert_threshold') }} %)</span><span class="v" style="color:var(--rp-amber)">{{ $kpis['to_empty'] }}</span></div>
    </div>
    @if ($canWrite)<a class="btn btn-primary" href="{{ route('admin.boxes.create') }}"><span class="ms">add</span>Ajouter une box</a>@endif
</div>
<div class="card" style="padding:8px"><div id="box-map"></div></div>
<div class="card">
    <table class="table">
        <thead><tr><th>Code</th><th>Pharmacie</th><th>Adresse</th><th>Remplissage</th><th>Statut</th><th>Dernière collecte</th></tr></thead>
        <tbody>
        @foreach ($boxes as $b)
            @php($pct = $b->fillPercent())
            <tr>
                <td><a href="{{ route('admin.boxes.show', $b) }}">{{ $b->code }}</a></td>
                <td>{{ $b->pharmacy->name }}</td>
                <td>{{ $b->pharmacy->commune }}</td>
                <td style="min-width:160px"><div class="gauge {{ $pct >= 100 ? 'full' : ($pct >= config('rapidpharma.box.alert_threshold') ? 'warn' : '') }}"><span style="width:{{ $pct }}%"></span></div><small>{{ $pct }} %</small></td>
                <td>@include('partials.status', ['status' => $b->status])</td>
                <td>{{ $b->last_collected_at?->format('d/m/Y') ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const markers = @json($markers);
const map = L.map('box-map').setView([5.345, -4.02], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
markers.forEach(m => {
    const color = m.status !== 'active' ? '#7A8A8E' : m.fill >= 85 ? '#D9822B' : '#0B7A68';
    L.circleMarker([m.lat, m.lng], { radius: 10, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
        .bindPopup('<b>' + m.code + '</b><br>' + m.name + '<br>Remplissage : ' + m.fill + ' %<br><a href="' + m.url + '">Voir la box</a>').addTo(map);
});
</script>
@endpush
