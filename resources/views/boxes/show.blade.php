@extends('layouts.app')
@section('section', 'Officines · Box de collecte')
@section('title', $box['code'].' · '.$box['pharmacy']['name'])
@section('content')
@php($pct = $box['fill_percent'])
@php($states = ['expired' => 'Périmé', 'soon' => 'Bientôt périmé'])
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <div class="actions" style="justify-content:space-between"><b>Statut</b>@include('partials.status', ['status' => $box['status']])</div>
        <div><b>Remplissage</b> · {{ $box['fill'] }} / {{ $box['capacity'] }} dépôts ({{ $pct }} %)<div class="gauge {{ $pct >= 100 ? 'full' : ($box['to_empty'] ? 'warn' : '') }}" style="margin-top:6px"><span style="width:{{ min(100, $pct) }}%"></span></div></div>
        <div><b>Pharmacie</b><br>@if (auth('admin')->user()->canRead('pharmas'))<a href="{{ route('admin.pharmacies.show', $box['pharmacy']['code']) }}">{{ $box['pharmacy']['name'] }}</a>@else{{ $box['pharmacy']['name'] }}@endif<br>{{ collect([$box['pharmacy']['address'], $box['pharmacy']['landmark'], $box['pharmacy']['quartier'], $box['pharmacy']['commune'], $box['pharmacy']['ville']])->filter()->join(', ') }}</div>
        <div><b>Description</b><br>{{ $box['description'] }}</div>
        <div><b>Installée le</b> @jour($box['installed_at']) · <b>Dernière collecte</b> @jourheure($box['last_collected_at'])</div>
        @if ($canWrite)
        <div class="actions">
            <form method="POST" action="{{ route('admin.boxes.collect', $box['code']) }}" onsubmit="return confirm('Enregistrer la collecte de {{ $box['code'] }} ?')">@csrf<button class="btn btn-primary"><span class="ms">recycling</span>Marquer comme vidée</button></form>
            <form method="POST" action="{{ route('admin.boxes.toggle', $box['code']) }}">@csrf<button name="status" value="{{ $box['status'] === 'active' ? 'inactive' : 'active' }}" class="btn {{ $box['status'] === 'active' ? 'btn-danger' : 'btn-outline' }}">{{ $box['status'] === 'active' ? 'Désactiver' : 'Activer' }}</button></form>
        </div>
        <details>
            <summary class="btn btn-outline">Modifier la box</summary>
            <form method="POST" action="{{ route('admin.boxes.update', $box['code']) }}" style="display:flex;flex-direction:column;gap:10px;margin-top:10px">@csrf
                <div class="field"><label for="description">Description</label><textarea class="input" id="description" name="description" required minlength="10" maxlength="500">{{ old('description', $box['description']) }}</textarea></div>
                <div class="field"><label for="capacity">Capacité en dépôts</label><input class="input" type="number" id="capacity" name="capacity" min="1" max="1000" required value="{{ old('capacity', $box['capacity']) }}" style="width:160px"></div>
                <div><button class="btn btn-primary">Enregistrer</button></div>
            </form>
            <form method="POST" action="{{ route('admin.boxes.photo', $box['code']) }}" enctype="multipart/form-data" class="actions" style="align-items:end;margin-top:10px">@csrf
                <div class="field"><label for="photo">Nouvelle photo (JPG, PNG ou WebP, 5 Mo au plus)</label><input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required style="padding-top:10px"></div>
                <button class="btn btn-outline">Envoyer la photo</button>
            </form>
        </details>
        @endif
    </div>
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center">
        <img alt="QR code {{ $box['code'] }}" width="200" height="200" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($box['qr']) }}">
        <b style="font-size:20px;letter-spacing:1px">{{ $box['code'] }}</b>
        <small style="color:var(--rp-muted)">Le patient scanne ce QR code avant chaque dépôt.</small>
        @if ($box['photo_url'])<img src="{{ $box['photo_url'] }}" alt="Photo de la box" style="width:100%;border-radius:14px">@endif
    </div>
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Dépôts</h2>
    <table class="table">
        <thead><tr><th>Date</th><th>Médicaments</th></tr></thead>
        <tbody>
        @forelse ($deposits['data'] as $d)
            <tr><td>@jourheure($d['deposited_at'])</td><td>{{ collect($d['items'])->map(fn ($i) => $i['product'].' ('.$i['quantity'].($i['state'] ? ', '.mb_strtolower($states[$i['state']] ?? $i['state']) : '').')')->join(', ') }}</td></tr>
        @empty
            <tr><td colspan="2" style="color:var(--rp-muted)">Aucun dépôt.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager', ['meta' => $deposits['meta']])
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Dernières collectes</h2>
    <table class="table">
        <tbody>
        @forelse ($collections as $c)
            <tr><td>@jourheure($c['collected_at'])</td><td>{{ $c['items'] }} dépôts</td><td>{{ $c['by'] ?? '—' }}</td></tr>
        @empty
            <tr><td style="color:var(--rp-muted)">Aucune collecte.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
