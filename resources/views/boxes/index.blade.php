@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Box de collecte des médicaments périmés')
@section('intro', 'Chaque box est installée dans une pharmacie et partage son adresse. Le client scanne le QR code de la box avant chaque dépôt : vous savez quand et quoi a été déposé.')
@section('actions')@if ($canWrite)<a class="btn" href="{{ route('admin.boxes.index', ['ajouter' => 1]) }}"><span class="ms">add</span>Ajouter une box</a>@endif @endsection
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@section('content')
@php
    $states = ['expired' => ['Périmé', '#A8322A'], 'soon' => ['Bientôt périmé', '#9A5300']];
    $boxState = fn ($b) => $b['status'] !== 'active' ? ['Désactivée', 'mute', '#9AA8AB'] : ($b['to_empty'] ? ['À vider', 'warn', '#D9822B'] : ['Active', 'ok', '#0B7A68']);
    $place = fn ($b) => collect([$b['pharmacy']['quartier'], $b['pharmacy']['commune']])->filter()->unique()->join(', ');
@endphp
<div class="kpis list">
    @foreach ([
        ['recycling', 'Box installées', $counts['total'], $counts['active'].' active'.($counts['active'] > 1 ? 's' : ''), null],
        ['qr_code_scanner', 'Dépôts ce mois', $summary['deposits_month'], $summary['depositors_month'].' patient'.($summary['depositors_month'] > 1 ? 's' : '').' différent'.($summary['depositors_month'] > 1 ? 's' : ''), null],
        ['medication', 'Produits collectés', $summary['products_pending'], 'depuis la dernière collecte', null],
        ['local_shipping', 'Box à vider', $counts['to_empty'], 'remplissage ≥ '.$summary['alert_percent'].' %', $counts['to_empty'] ? '#9A5300' : null],
    ] as [$i, $l, $v, $s, $c])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px Poppins;color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v" style="color:{{ $c ?? '#14292F' }}">{{ fm($v) }}</span><span class="kpi-d" style="font-weight:400;color:#55676C">{{ $s }}</span></div>
    @endforeach
</div>

<div class="card card-flush">
    <div style="padding:14px 18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><span class="card-t">Cartographie des box</span>
        <span style="display:flex;gap:14px;flex-wrap:wrap;font:400 11.5px Poppins;color:#55676C">@foreach (['Active' => '#0B7A68', 'À vider' => '#D9822B', 'Désactivée' => '#9AA8AB'] as $l => $c)<span style="display:flex;align-items:center;gap:5px"><span style="width:10px;height:10px;border-radius:5px;background:{{ $c }}"></span>{{ $l }}</span>@endforeach</span></div>
    <div id="box-map" style="height:340px;background:#E8EEEC;z-index:0"></div>
</div>

@if ($adding)
<form class="card" method="POST" action="{{ route('admin.boxes.store') }}" enctype="multipart/form-data" style="border:1.5px solid #0B7A68;padding:18px 20px;gap:14px">@csrf
    <div style="display:flex;align-items:center;gap:10px"><span class="ms" style="font-size:22px;color:#0B7A68">add_box</span><span style="flex:1;font:600 16px Poppins">Nouvelle box de collecte</span><a class="round round-sm" href="{{ route('admin.boxes.index') }}" title="Fermer"><span class="ms">close</span></a></div>
    <span class="muted" style="font-size:13px;line-height:1.5">1. Choisissez la pharmacie qui accueille la box (elle reprend son adresse). 2. Ajoutez une photo si vous le souhaitez. 3. Décrivez son emplacement. Un code et un QR code uniques sont générés.</span>
    @if ($candidates->isEmpty())
        <span class="muted" style="font-size:13px">Toutes les pharmacies actives ont déjà une box.</span>
    @else
        <div class="choices" style="display:flex;flex-wrap:wrap;gap:8px">
            @foreach ($candidates as $c)
                <label class="choice-pill"><input type="radio" name="pharmacy" value="{{ $c['code'] }}" required @checked(old('pharmacy') === $c['code'])><span class="ms" style="font-size:17px;color:#0B7A68">local_pharmacy</span>{{ $c['name'] }}<span class="muted" style="font-size:12px">· {{ $c['quartier'] ?? $c['commune'] }}</span></label>
            @endforeach
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:14px">
            <div style="display:flex;flex-direction:column;gap:8px"><span style="font:600 13px Poppins">Photo de la box <span class="muted" style="font-weight:400">(facultatif)</span></span>
                <label class="dropzone"><span class="ms" style="font-size:28px;color:#0B7A68">add_a_photo</span><span data-file-label>Ajouter une photo</span><span style="font-size:11.5px">JPG, PNG ou WebP · 5 Mo au plus</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden></label>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px"><span style="font:600 13px Poppins">Description</span>
                <textarea class="input" name="description" required minlength="10" maxlength="500" placeholder="Ex. À gauche du comptoir, à côté de la caisse. Box verte 40 L." style="height:150px;resize:none">{{ old('description') }}</textarea>
                <span class="small muted">Capacité : <input class="input" type="number" name="capacity" min="1" max="1000" value="{{ old('capacity', 40) }}" style="width:90px;height:32px;display:inline-block;padding:0 8px"> produits</span>
            </div>
        </div>
        <div class="actions" style="justify-content:flex-end"><a class="btn btn-ghost" href="{{ route('admin.boxes.index') }}">Annuler</a><button class="btn">Créer la box</button></div>
    @endif
</form>
@endif

<div class="grid2" style="align-items:start">
    <div class="card card-flush">
        <div style="padding:16px 18px 10px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><span class="card-t">Box installées</span>
            <nav class="seg seg-sm">@foreach ($filters as $v => $l)<a href="{{ route('admin.boxes.index', array_filter(['filtre' => $v, 'box' => request('box')])) }}" class="{{ $filter === $v ? 'on' : '' }}">{{ $l }}</a>@endforeach</nav></div>
        @forelse ($boxes as $b)
            @php [$stL, $stT, $stC] = $boxState($b); @endphp
            <a class="box-row {{ request('box') === $b['code'] ? 'sel' : '' }}" href="{{ route('admin.boxes.index', array_filter(['box' => $b['code'], 'filtre' => $filter])) }}">
                <span class="ico" style="width:42px;height:42px;border-radius:12px"><span class="ms" style="font-size:22px">recycling</span></span>
                <span style="flex:1;min-width:0;display:flex;flex-direction:column;gap:5px">
                    <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><b style="font:600 14px Poppins">{{ $b['code'] }}</b><span class="pill pill-{{ $stT }}" style="height:20px;font-size:11px">{{ $stL }}</span></span>
                    <span class="muted" style="font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $b['pharmacy']['name'] }} · {{ $place($b) }}</span>
                    <span style="display:flex;align-items:center;gap:8px"><span class="bar" style="flex:1;max-width:180px;height:6px"><span style="width:{{ $b['fill_percent'] }}%;background:{{ $stC === '#9AA8AB' ? '#0A4A40' : $stC }}"></span></span><span class="muted" style="font-size:11.5px">{{ $b['fill_percent'] }} % ({{ $b['fill'] }}/{{ $b['capacity'] }} produits) · {{ $b['deposits_count'] ?? 0 }} dépôt(s)</span></span>
                </span>
                <span class="ms" style="font-size:20px;color:#55676C">chevron_right</span>
            </a>
        @empty
            <div class="tbl-empty" style="border-top:1px solid #EEF2F1">{{ $filter ? 'Aucune box dans cette catégorie.' : 'Aucune box installée.' }}</div>
        @endforelse
    </div>

    @if ($detail)
    @php $bx = $detail['box']; [$stL, $stT, $stC] = $boxState($bx); @endphp
    <div class="card" style="gap:16px">
        <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
            <div style="width:132px;height:132px;border-radius:14px;border:1px solid #E4EAE8;padding:8px;flex-shrink:0"><img alt="QR code de la box" width="114" height="114" src="https://api.qrserver.com/v1/create-qr-code/?size=228x228&margin=0&data={{ urlencode($bx['qr']) }}"></div>
            <div style="flex:1;min-width:200px;display:flex;flex-direction:column;gap:6px">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><span style="font:600 20px Poppins;color:#0A4A40;letter-spacing:.5px">{{ $bx['code'] }}</span><span class="pill pill-{{ $stT }}" style="height:20px;font-size:11px">{{ $stL }}</span></div>
                <span style="display:flex;align-items:center;gap:6px;font:500 13px Poppins"><span class="ms" style="font-size:18px;color:#0B7A68">local_pharmacy</span>@if (auth('admin')->user()->canRead('pharmas'))<a class="link" style="font-weight:500" href="{{ route('admin.pharmacies.show', $bx['pharmacy']['code']) }}">{{ $bx['pharmacy']['name'] }}</a>@else{{ $bx['pharmacy']['name'] }}@endif</span>
                <span style="display:flex;align-items:flex-start;gap:6px;font:400 12.5px/1.45 Poppins;color:#55676C"><span class="ms" style="font-size:18px;color:#0B7A68">location_on</span><span style="flex:1">{{ collect([$bx['pharmacy']['address'], $bx['pharmacy']['landmark'], $bx['pharmacy']['quartier'], $bx['pharmacy']['commune']])->filter()->unique()->join(', ') }} · adresse de la pharmacie</span></span>
                <span class="small muted">Installée le {{ fdate($bx['installed_at']) }} · dernière collecte : {{ $bx['last_collected_at'] ? fdate($bx['last_collected_at']) : 'aucune' }}</span>
            </div>
            <a class="round round-sm" href="{{ route('admin.boxes.index', array_filter(['filtre' => $filter])) }}" title="Fermer"><span class="ms">close</span></a>
        </div>
        <div style="display:flex;gap:12px;align-items:flex-start;padding:12px;border-radius:14px;background:#F6F9F8;flex-wrap:wrap">
            @if ($bx['photo_url'])<img src="{{ $bx['photo_url'] }}" alt="Photo de la box" style="width:96px;height:96px;border-radius:10px;object-fit:cover">@endif
            <div style="flex:1;min-width:160px;display:flex;flex-direction:column;gap:2px"><span style="font:600 12px Poppins;color:#55676C">Emplacement</span><span style="font:400 13px/1.5 Poppins">{{ $bx['description'] }}</span></div>
            @if ($canWrite)<button type="button" class="round round-sm" data-open="#box-edit" title="Modifier la box"><span class="ms">edit</span></button>@endif
        </div>
        <div style="display:flex;flex-direction:column;gap:6px"><div style="display:flex;justify-content:space-between;font:500 12px Poppins;color:#55676C"><span>Remplissage</span><span>{{ $bx['fill_percent'] }} % ({{ $bx['fill'] }}/{{ $bx['capacity'] }} produits)</span></div><span class="bar" style="height:8px;flex:none;width:100%"><span style="width:{{ $bx['fill_percent'] }}%;background:{{ $stC === '#9AA8AB' ? '#0A4A40' : $stC }}"></span></span></div>
        <div class="actions">
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.boxes.print', $bx['code']) }}" target="_blank"><span class="ms">print</span>Imprimer le QR code</a>
            @if ($canWrite)
                <form method="POST" action="{{ route('admin.boxes.collect', $bx['code']) }}" data-confirm="Enregistrer la collecte de {{ $bx['code'] }} ? Le remplissage repasse à 0 %." class="inline">@csrf<button class="btn btn-sm" @disabled($bx['fill'] === 0)><span class="ms">local_shipping</span>Marquer collectée</button></form>
                <form method="POST" action="{{ route('admin.boxes.toggle', $bx['code']) }}" class="inline">@csrf<button name="status" value="{{ $bx['status'] === 'active' ? 'inactive' : 'active' }}" class="btn btn-sm {{ $bx['status'] === 'active' ? 'btn-danger' : 'btn-ghost' }}"><span class="ms">{{ $bx['status'] === 'active' ? 'block' : 'check_circle' }}</span>{{ $bx['status'] === 'active' ? 'Désactiver' : 'Réactiver' }}</button></form>
            @endif
        </div>
        <nav class="seg seg-sm">@foreach ($tabs as $v => $l)<a href="{{ route('admin.boxes.index', array_filter(['box' => $bx['code'], 'filtre' => $filter, 'onglet' => $v])) }}" class="{{ $tab === $v ? 'on' : '' }}">{{ $l }}</a>@endforeach</nav>
        <div style="display:flex;flex-direction:column">
        @if ($tab === 'depots')
            @forelse ($detail['deposits'] as $d)
                <div style="display:flex;flex-direction:column;gap:8px;padding:12px 0;border-top:1px solid #EEF2F1">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><span class="avatar" style="width:32px;height:32px;line-height:32px;font-size:11px;background:#E5EEFB;color:#2F5C9E"><span class="ms" style="font-size:17px">person</span></span><span style="flex:1;min-width:140px;display:flex;flex-direction:column"><b style="font:600 13px Poppins">Déposant {{ $d['depositor'] ?? '' }}</b><span class="small muted">QR scanné le {{ fdate($d['deposited_at'], 'D MMM · HH:mm') }}</span></span><span style="font:500 12px Poppins;color:#0A4A40">{{ count($d['items']) }} produit(s)</span></div>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;padding-left:42px">@foreach ($d['items'] as $m)<span style="display:flex;align-items:center;gap:6px;padding:5px 10px;border-radius:10px;background:#F6F9F8;font:400 12px Poppins"><b>{{ $m['product'] }}</b>· {{ $m['quantity'] }}@if ($m['state'])<span style="color:{{ $states[$m['state']][1] ?? '#55676C' }};font-weight:600">· {{ $states[$m['state']][0] ?? $m['state'] }}</span>@endif</span>@endforeach</div>
                </div>
            @empty
                <span class="muted" style="padding:16px 0;font-size:13px;border-top:1px solid #EEF2F1">Aucun dépôt depuis la dernière collecte.</span>
            @endforelse
        @elseif ($tab === 'medicaments')
            @forelse ($detail['products'] as $m)
                <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-top:1px solid #EEF2F1"><span class="ms" style="font-size:20px;color:#0B7A68">medication</span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $m['product'] }}</b><span class="small muted">Déposé par {{ $m['depositor'] }} le {{ fdate($m['at'], 'D MMM') }}@if ($m['state']) · <span style="color:{{ $states[$m['state']][1] }}">{{ mb_strtolower($states[$m['state']][0]) }}</span>@endif</span></span><span style="font:600 12px Poppins;color:#0A4A40">{{ $m['quantity'] }}</span></div>
            @empty
                <span class="muted" style="padding:16px 0;font-size:13px;border-top:1px solid #EEF2F1">La box est vide.</span>
            @endforelse
        @else
            @forelse ($detail['depositors'] as $c)
                <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-top:1px solid #EEF2F1"><span class="avatar" style="width:32px;height:32px;line-height:32px;background:#E5EEFB;color:#2F5C9E"><span class="ms" style="font-size:17px">person</span></span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">Déposant {{ $c['key'] }}</b><span class="small muted">Dernier dépôt le {{ fdate($c['last'], 'D MMM') }}</span></span><span style="font:500 12px Poppins;color:#0A4A40">{{ $c['deposits'] }} dépôt(s) · {{ $c['products'] }} produit(s)</span></div>
            @empty
                <span class="muted" style="padding:16px 0;font-size:13px;border-top:1px solid #EEF2F1">Aucun déposant depuis la dernière collecte.</span>
            @endforelse
            <span class="small faint" style="padding-top:10px">Les patients restent anonymes : chaque déposant a un repère propre à cette box.</span>
        @endif
        </div>
        @if ($detail['collections'])
        <div style="display:flex;flex-direction:column;gap:4px"><span style="font:600 13px Poppins;margin-bottom:4px">Dernières collectes</span>
            @foreach (array_slice($detail['collections'], 0, 4) as $c)<div style="display:flex;gap:10px;padding:8px 0;border-top:1px solid #EEF2F1;font:400 12.5px Poppins"><span class="ms" style="font-size:18px;color:#0B7A68">local_shipping</span><span style="flex:1">{{ $c['items'] }} produits · par {{ $c['by'] ?? '—' }}</span><span class="faint">{{ fdate($c['collected_at']) }}</span></div>@endforeach
        </div>
        @endif
    </div>
    @endif
</div>
@endsection
@push('overlays')
@if ($detail && $canWrite)
<div id="box-edit" data-overlay hidden @if ($errors->any() && ! $adding) data-show @endif>
    <div class="modal-veil" data-close></div>
    <div class="modal">
        <div class="modal-h"><div><b>Modifier la box {{ $bx['code'] }}</b><small>L'adresse reste celle de la pharmacie.</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <form method="POST" action="{{ route('admin.boxes.update', $bx['code']) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
            <label class="field">Emplacement<textarea class="input" name="description" rows="3" required minlength="10" maxlength="500">{{ old('description', $bx['description']) }}</textarea></label>
            <label class="field">Capacité (produits)<input class="input" type="number" name="capacity" min="1" max="1000" required value="{{ old('capacity', $bx['capacity']) }}" style="width:140px"></label>
            <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn">Enregistrer</button></div>
        </form>
        <form method="POST" action="{{ route('admin.boxes.photo', $bx['code']) }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:end;border-top:1px solid #EEF2F1;padding-top:12px">@csrf
            <label class="field" style="flex:1">{{ $bx['photo_url'] ? 'Remplacer la photo' : 'Ajouter une photo' }}<input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required style="padding-top:9px"></label>
            <button class="btn btn-ghost">Envoyer</button>
        </form>
    </div>
</div>
@endif
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(() => {
  const markers = @json($markers);
  const el = document.getElementById('box-map');
  if (!el || !window.L) return;
  const map = L.map(el, { scrollWheelZoom: false }).setView([5.345, -4.07], 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const pts = [];
  markers.forEach(m => {
    const color = m.status !== 'active' ? '#9AA8AB' : m.to_empty ? '#D9822B' : '#0B7A68';
    const icon = L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 15], html: `<span class="map-pin" style="background:${color}"><span class="ms">recycling</span></span>` });
    L.marker([m.lat, m.lng], { icon }).addTo(map).bindTooltip(`<b>${esc(m.code)}</b> · ${esc(m.name)}<br>Remplissage ${m.fill} %`).on('click', () => location.href = m.url);
    pts.push([m.lat, m.lng]);
  });
  if (pts.length > 1) map.fitBounds(pts, { padding: [40, 40], maxZoom: 14 });
  document.querySelectorAll('.dropzone input').forEach(i => i.addEventListener('change', () => { i.closest('.dropzone').querySelector('[data-file-label]').textContent = i.files[0]?.name || 'Ajouter une photo'; }));
})();
</script>
@endpush
