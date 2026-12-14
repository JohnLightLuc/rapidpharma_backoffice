@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Pharmacies')
@section('intro', 'Suivez l’activité de chaque officine. Celles qui laissent plusieurs requêtes successives sans réponse passent inactives : relancez-les, suspendez ou retirez un compte si nécessaire.')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.pharmacies.export') }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@section('content')
@php
    $stale = $p['status'] === 'active' && $p['unanswered_streak'] >= $stats['inactive_after'];
    $pill = $stale ? ['Inactive', 'warn'] : (['active' => ['Active', 'ok'], 'inactive' => ['Inactive', 'warn'], 'suspended' => ['Suspendue', 'bad'], 'removed' => ['Retirée', 'mute']][$p['status']] ?? [$p['status'], 'mute']);
    $assistants = collect($p['team'])->where('role', 'assistant');
    $address = collect([$p['address'], $p['landmark'], $p['quartier'], $p['commune'], $p['ville']])->filter()->unique()->join(', ');
    $codesDelta = ecart($stats['codes'], $stats['codes_prev']);
    $icons = ['code' => 'qr_code_2', 'réponse' => 'reply', 'mise' => 'inventory_2', 'connexion' => 'login', 'organisme' => 'shield_person', 'agrément' => 'shield_person', 'box' => 'recycling', 'garde' => 'calendar_month'];
@endphp
<div class="card" style="padding:18px 20px;flex-direction:row;gap:16px;align-items:center;flex-wrap:wrap">
    <a class="round" href="{{ route('admin.pharmacies.index') }}" title="Retour à la liste"><span class="ms" style="font-size:21px">arrow_back</span></a>
    <span class="ico" style="width:52px;height:52px;border-radius:14px"><span class="ms" style="font-size:28px">local_pharmacy</span></span>
    <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:6px">
        <h1 style="margin:0;font:600 21px Poppins;color:#0A4A40">{{ $p['name'] }}</h1>
        <div class="row" style="gap:6px"><span class="muted" style="font-size:12.5px">{{ $p['code'] }} · {{ collect([$p['quartier'], $p['commune']])->filter()->join(', ') }}</span><span class="pill pill-{{ $pill[1] }}" style="height:22px;font-size:11px">{{ $pill[0] }}</span>@if ($p['garde_until'])<span class="pill pill-info" style="height:22px;font-size:11px">De garde jusqu'au {{ fdate($p['garde_until'], 'D MMM · HH:mm') }}</span>@endif @if ($p['validated_at'] && \Illuminate\Support\Carbon::parse($p['validated_at'])->gt(now()->subDays(14)))<span class="pill pill-warn" style="height:22px;font-size:11px">Nouvelle · validée le {{ fdate($p['validated_at'], 'D MMM') }}</span>@endif</div>
    </div>
    @if ($canWrite && $p['status'] !== 'removed')
    <div class="actions">
        @if ($stale)<form method="POST" action="{{ route('admin.pharmacies.remind', $p['code']) }}" class="inline">@csrf<button class="btn btn-ghost">Relancer</button></form>@endif
        @if ($p['status'] === 'active')<button type="button" class="btn btn-danger" data-open="#ph-suspend">Suspendre</button>@else
            <form method="POST" action="{{ route('admin.pharmacies.status', $p['code']) }}" class="inline">@csrf<button class="btn" name="status" value="active">Réactiver</button></form>@endif
        <button type="button" class="btn btn-ghost" data-open="#ph-remove" title="Retirer du réseau"><span class="ms">block</span></button>
    </div>
    @endif
</div>
@if ($p['status'] === 'removed')
    <div class="note mute"><span class="ms">info</span><span>Cette pharmacie est retirée du réseau. Pour revenir, elle doit refaire une inscription.</span></div>
@elseif ($p['review_note'])
    <div class="note" style="background:#FDF0DE"><span class="ms" style="color:#9A5300">info</span><span>{{ $p['status'] === 'suspended' ? 'Suspendue' : 'Motif' }} : {{ $p['review_note'] }}</span></div>
@elseif ($stale)
    <div class="note" style="background:#FDF0DE"><span class="ms" style="color:#9A5300">info</span><span>{{ $p['unanswered_streak'] }} requêtes successives sans réponse (seuil : {{ $stats['inactive_after'] }}). Relancez l'officine ou suspendez-la si cela continue.</span></div>
@endif

<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    @foreach ([
        ['qr_code_2', 'Codes remis · 30 j', fm($stats['codes']), $codesDelta ? $codesDelta.' vs 30 j préc.' : 'Sur les 30 derniers jours', null],
        ['inbox', 'Requêtes reçues · 30 j', fm($stats['requests']), fm($stats['responses']).' réponses envoyées', null],
        ['bolt', 'Taux de réponse', $stats['answer_rate'] === null ? '—' : $stats['answer_rate'].' %', 'Objectif ≥ 90 %', $stats['answer_rate'] === null ? null : ($stats['answer_rate'] >= 90 ? '#0A6B5A' : ($stats['answer_rate'] >= 75 ? '#9A5300' : '#A8322A'))],
        ['timer', 'Délai médian', duree($stats['median_answer_seconds']), 'Première réponse', null],
        ['error', 'Sans réponse successives', $p['unanswered_streak'], 'Seuil d’inactivité : '.$stats['inactive_after'], $p['unanswered_streak'] >= $stats['inactive_after'] ? '#A8322A' : null],
    ] as [$i, $l, $v, $s, $c])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px Poppins;color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v" style="color:{{ $c ?? '#14292F' }}">{{ $v }}</span><span class="kpi-d" style="font-weight:400;color:#7A8A8E">{{ $s }}</span></div>
    @endforeach
</div>

<div class="grid2">
    <div class="stack">
        <div class="card card-flush">
            <div style="position:relative;height:320px;background:#E4EAE8">@if ($p['lat'] && $p['lng'])<div id="ph-map" style="position:absolute;inset:0" data-lat="{{ $p['lat'] }}" data-lng="{{ $p['lng'] }}" data-name="{{ $p['name'] }}"></div>@endif</div>
            <div style="padding:16px 18px;display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap">
                <span class="ico ico-xl" style="width:38px;height:38px;border-radius:10px;background:#FDF0DE;color:#F28A1E"><span class="ms" style="font-size:22px">location_on</span></span>
                <div style="flex:1;min-width:200px;display:flex;flex-direction:column;gap:2px"><b style="font:600 14px Poppins">{{ $address ?: '—' }}</b>@if ($p['lat'])<span class="small faint">GPS {{ number_format($p['lat'], 5, '.', '') }}, {{ number_format($p['lng'], 5, '.', '') }} · position partagée à l'inscription</span>@endif</div>
                @if ($p['lat'])
                <div class="actions"><button type="button" class="btn btn-ghost btn-sm" style="height:38px" data-copy="{{ $address }} ({{ $p['lat'] }}, {{ $p['lng'] }})"><span class="ms">content_copy</span>Copier</button><a class="btn btn-sm" style="height:38px" href="https://www.google.com/maps/dir/?api=1&destination={{ $p['lat'] }},{{ $p['lng'] }}" target="_blank" rel="noopener noreferrer"><span class="ms">directions</span>Itinéraire</a></div>
                @endif
            </div>
        </div>
        <div class="card">
            <span class="card-t">Informations de l'officine</span>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px 18px">
                @php $titulaire = collect($p['team'])->firstWhere('role', 'titulaire'); @endphp
                @foreach ([['Titulaire', $titulaire['name'] ?? '—'], ['Téléphone', tel($p['phone'] ?? $titulaire['phone'] ?? null)], ['E-mail', $p['email'] ?? '—'], ['Validée le', fdate($p['validated_at'])], ['Horaires', horaires($p['hours'] ?? null)], ['Tour de garde', $p['garde_until'] ? 'De garde jusqu’au '.fdate($p['garde_until'], 'D MMM · HH:mm') : ($p['next_garde'] ? 'Prochaine : '.fdate($p['next_garde'], 'D MMM') : 'Non')], ["N° d'autorisation", $p['agrement'] ?? '—'], ['Box de collecte', $p['box'] ?? '—']] as [$k, $v])
                    <div class="kfield"><span>{{ $k }}</span><b>{{ $v }}</b></div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="stack">
        <div class="card">
            <span class="card-t">Équipe de l'officine</span>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
                <div style="padding:14px;border-radius:14px;background:#E3F4EF;display:flex;flex-direction:column;gap:2px"><span style="font:600 26px Poppins;color:#0A6B5A">{{ $assistants->where('active', true)->count() }}</span><span style="font:500 12px Poppins;color:#0A4A40">Comptes assistants actifs</span></div>
                <div style="padding:14px;border-radius:14px;background:#FDF0DE;display:flex;flex-direction:column;gap:2px"><span style="font:600 26px Poppins;color:#9A5300">{{ $assistants->where('active', false)->count() }}</span><span style="font:500 12px Poppins;color:#9A5300">Comptes désactivés</span></div>
            </div>
            @forelse ($p['team'] as $m)
                <div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #EEF2F1">
                    <span class="avatar" style="width:36px;height:36px;line-height:36px;background:{{ $m['role'] === 'titulaire' ? '#0A4A40' : '#E3F2EE' }};color:{{ $m['role'] === 'titulaire' ? '#fff' : '#0A4A40' }}">{{ initiales($m['name']) }}</span>
                    <span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $m['name'] }}</b><span class="small faint">{{ $m['role'] === 'titulaire' ? 'Titulaire' : 'Pharmacien assistant' }} · {{ $m['last_login_at'] ? 'Vu '.\Illuminate\Support\Carbon::parse($m['last_login_at'])->locale('fr')->diffForHumans() : 'Jamais connecté' }}</span></span>
                    @if ($m['role'] === 'titulaire')<span class="pill pill-info" style="height:22px;font-size:11px">Titulaire</span>@else<span class="pill pill-{{ ($m['active'] ?? true) ? 'ok' : 'mute' }}" style="height:22px;font-size:11px">{{ ($m['active'] ?? true) ? 'Actif' : 'Désactivé' }}</span>@endif
                </div>
            @empty
                <span class="small muted">Aucun compte.</span>
            @endforelse
        </div>
        <div class="card" style="gap:10px">
            <span class="card-t">Agréments déclarés <span style="font-weight:400;color:#55676C">· {{ count($p['organismes']) }}</span></span>
            <div style="display:flex;flex-wrap:wrap;gap:6px">@forelse ($p['organismes'] as $o)<span style="padding:5px 10px;border-radius:8px;background:#E5EEFB;color:#2F5C9E;font:500 12px Poppins">{{ $o }}</span>@empty<span class="small muted">Aucune prise en charge déclarée.</span>@endforelse</div>
        </div>
        <div class="card" style="gap:4px">
            <div class="card-h" style="margin-bottom:6px"><span class="card-t">Activité récente</span><a class="link" href="{{ route('admin.pharmacies.activity', $p['code']) }}">Journal complet<span class="ms" style="font-size:17px">chevron_right</span></a></div>
            @forelse ($events as $e)
                @php $ico = collect($icons)->first(fn ($i, $k) => str_contains(mb_strtolower($e['action']), $k)) ?? 'history'; @endphp
                <div style="display:flex;gap:10px;padding:9px 0;border-top:1px solid #EEF2F1;font:400 12.5px/1.45 Poppins"><span class="ms" style="font-size:18px;color:#0B7A68">{{ $ico }}</span><span style="flex:1">{{ $e['action'] }}@if ($e['target']) · {{ $e['target'] }}@endif @if ($e['member'])<span class="muted"> · {{ $e['member'] }}</span>@endif</span><span class="faint" style="white-space:nowrap">{{ fdate($e['created_at'], 'D MMM') }}</span></div>
            @empty
                <span class="small muted" style="padding:9px 0;border-top:1px solid #EEF2F1">Aucune action de l'équipe pour l'instant.</span>
            @endforelse
        </div>
    </div>
</div>
@endsection
@push('overlays')
@if ($canWrite && $p['status'] !== 'removed')
@foreach (['suspend' => ['suspended', 'Suspendre la pharmacie', 'Elle ne reçoit plus de requêtes. Le titulaire est notifié avec le motif.', 'Suspendre', 'btn-danger'], 'remove' => ['removed', 'Retirer la pharmacie du réseau', 'Ses gardes à venir sont supprimées. Pour revenir, elle devra refaire une inscription.', 'Retirer du réseau', 'btn-danger']] as $id => [$status, $title, $text, $label, $cls])
<div id="ph-{{ $id }}" data-overlay hidden @if ($errors->any() && old('status') === $status) data-show @endif>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.pharmacies.status', $p['code']) }}">@csrf
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="modal-h"><div><b>{{ $title }}</b><small>{{ $text }}</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <label class="field">Motif, montré à la pharmacie<textarea class="input" name="reason" rows="3" maxlength="500" required placeholder="ex. Signalements répétés de produits indisponibles.">{{ old('reason') }}</textarea></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn {{ $cls }}">{{ $label }}</button></div>
    </form>
</div>
@endforeach
@endif
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const el = document.getElementById('ph-map');
if (el && window.L) {
  const at = [+el.dataset.lat, +el.dataset.lng];
  const map = L.map(el, { scrollWheelZoom: false }).setView(at, 16);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);
  L.circleMarker(at, { radius: 9, color: '#fff', weight: 3, fillColor: '#0B7A68', fillOpacity: 1 }).addTo(map).bindTooltip(el.dataset.name);
}
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', () => { navigator.clipboard.writeText(b.dataset.copy); b.lastChild.textContent = 'Copié'; }));
</script>
@endpush
