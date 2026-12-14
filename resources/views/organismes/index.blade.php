@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Assurances, mutuelles et bons')
@section('intro', 'Le référentiel est créé ici. Les pharmacies y choisissent les organismes qu’elles acceptent, les clients ceux dont ils bénéficient.')
@section('actions')@if ($canWrite)<button type="button" class="btn btn-ghost" data-open="#org-import"><span class="ms">upload_file</span>Importer un fichier Excel</button><button type="button" class="btn" data-open="#org-add"><span class="ms">add</span>Ajouter un organisme</button>@endif @endsection
@section('content')
@php
    $labels = ['new' => ['À valider', 'warn'], 'dup' => ['Doublon probable', 'warn'], 'ok' => ['Au référentiel', 'ok'], 'off' => ['Désactivé', 'mute'], 'merged' => ['Fusionné', 'mute'], 'rejected' => ['Rejeté', 'bad']];
    $by = ['client' => 'Ajouté par un patient', 'pharmacy' => 'Ajouté par une pharmacie', 'admin' => 'Ajouté par l’équipe'];
    $bt = $summary['by_type'];
    $topP = $summary['top_pharmacies'][0] ?? null;
    $topC = $summary['top_clients'][0] ?? null;
    $q = fn (array $extra) => route('admin.organismes.index', array_filter($extra + ['status' => $status, 'type' => request('type'), 'q' => request('q'), 'id' => request('id')], fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="kpis list">
    <div class="kpi"><span class="kpi-l">Organismes actifs</span><span class="kpi-v">{{ fm($counts['ok']) }}</span><span class="kpi-d">{{ ($bt['assurance'] ?? 0) }} · {{ ($bt['mutuelle'] ?? 0) }} · {{ ($bt['gestionnaire'] ?? 0) }} · {{ ($bt['bon'] ?? 0) }} (ass. · mut. · gest. · bons)</span></div>
    <div class="kpi"><span class="kpi-l">Pharmacies avec agréments</span><span class="kpi-v">{{ $summary['pharmacies_with'] }} / {{ $summary['pharmacies'] }}</span><span class="kpi-d">Ont sélectionné au moins un organisme</span></div>
    <div class="kpi"><span class="kpi-l">Couvertures déclarées</span><span class="kpi-v">{{ fm($summary['coverages']) }}</span><span class="kpi-d">Sélections faites par les clients</span></div>
    <div class="kpi"><span class="kpi-l">Le plus accepté · utilisé</span><span class="kpi-v" style="font-size:20px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $topP['name'] ?? '—' }} · {{ $topC['name'] ?? '—' }}</span><span class="kpi-d">{{ $topP ? $topP['count'].' pharmacies' : '' }}{{ $topC ? ' · '.fm($topC['count']).' clients' : '' }}</span></div>
</div>

<div class="grid2">
    @foreach ([['local_pharmacy', '#0B7A68', 'Les plus acceptés par les pharmacies', $summary['top_pharmacies'], $summary['pharmacies'], true], ['group', '#2F5C9E', 'Les plus utilisés par les clients', $summary['top_clients'], max(1, $summary['top_clients'][0]['count'] ?? 1), false]] as [$icon, $color, $title, $rows, $max, $ratio])
    <div class="card" style="gap:4px">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px"><span class="ms" style="font-size:20px;color:{{ $color }}">{{ $icon }}</span><span class="card-t">{{ $title }}</span></div>
        @forelse ($rows as $i => $r)
            <a class="top-row" href="{{ $q(['id' => $r['id']]) }}"><span class="faint">{{ $i + 1 }}</span><b>{{ $r['name'] }}</b><span class="bar" style="height:6px"><span style="width:{{ round($r['count'] / max(1, $max) * 100) }}%;background:{{ $color }}"></span></span><b style="text-align:right">{{ $ratio ? $r['count'].' / '.$max : fm($r['count']) }}</b></a>
        @empty
            <span class="small muted" style="padding:9px 0;border-top:1px solid #EEF2F1">Aucune sélection pour l'instant.</span>
        @endforelse
    </div>
    @endforeach
</div>

<div class="org-grid">
    <div class="card card-flush">
        <div style="display:flex;flex-direction:column;gap:10px;padding:14px;border-bottom:1px solid #EEF2F1">
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                @foreach ($tabs as $v => $l)<a class="chip {{ $status === $v ? 'on' : '' }}" style="height:34px;border-radius:17px" href="{{ route('admin.organismes.index', array_filter(['status' => $v, 'type' => request('type'), 'q' => request('q')])) }}">{{ $l }}<span class="n">{{ $counts[$v] }}</span></a>@endforeach
                <span style="flex:1"></span>
                <form class="list-search" method="GET" role="search" style="flex:0 1 260px;min-width:180px"><span class="ms">search</span><input type="hidden" name="status" value="{{ $status }}">@if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif<input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Nom ou sigle…" aria-label="Rechercher un organisme"></form>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                @foreach (['' => 'Tous les types'] + $types as $v => $l)<a class="tchip {{ (string) request('type') === (string) $v ? 'on' : '' }}" href="{{ route('admin.organismes.index', array_filter(['status' => $status, 'type' => $v, 'q' => request('q')])) }}">{{ $l }}</a>@endforeach
            </div>
        </div>
        <div class="org-head"><span>Organisme</span><span>Type</span><span>Pharmacies</span><span>Clients</span><span>Statut</span></div>
        <div style="max-height:620px;overflow-y:auto;padding:8px;display:flex;flex-direction:column;gap:4px">
            @forelse ($list as $o)
                <a class="org-row {{ ($detail['id'] ?? null) === $o['id'] ? 'sel' : '' }}" href="{{ $q(['id' => $o['id'], 'voir' => null]) }}">
                    <span style="display:flex;flex-direction:column;min-width:0"><b style="font:600 13px Poppins;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $o['name'] }}</b><span class="faint" style="font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $o['sigle'] ?: (($by[$o['declared_by']] ?? 'Référentiel initial').($o['declared_by'] ? ' le '.fdate($o['created_at'], 'D MMM YYYY') : '')) }}</span></span>
                    <span class="muted" style="font-size:12.5px">{{ $types[$o['type']] ?? $o['type'] }}</span>
                    <b style="font:600 12.5px Poppins;color:#0A6B5A">{{ fm($o['pharmacies']) }}</b>
                    <b style="font:600 12.5px Poppins;color:#2F5C9E">{{ fm($o['clients']) }}</b>
                    <span><span class="pill pill-{{ $labels[$o['status']][1] ?? 'mute' }}" style="height:22px;font-size:11px">{{ $labels[$o['status']][0] ?? $o['status'] }}</span></span>
                </a>
            @empty
                <div class="tbl-empty">Aucun organisme ne correspond.</div>
            @endforelse
        </div>
    </div>

    @if ($detail)
    @php $o = $detail; $closed = in_array($o['status'], ['merged', 'rejected'], true); @endphp
    <div class="card" style="padding:20px;gap:16px">
        <div style="display:flex;gap:12px;align-items:flex-start"><span class="ico" style="width:44px;height:44px;border-radius:12px;background:#E5EEFB;color:#2F5C9E"><span class="ms" style="font-size:22px">shield_person</span></span>
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px"><b style="font:600 17px Poppins;color:#0A4A40">{{ $o['name'] }}</b><span class="small muted">{{ $types[$o['type']] ?? $o['type'] }} · ORG-{{ $o['id'] }} · {{ $by[$o['declared_by']] ?? 'Référentiel initial' }}</span></div>
            <span class="pill pill-{{ $labels[$o['status']][1] ?? 'mute' }}" style="height:24px;font-size:11px">{{ $labels[$o['status']][0] ?? $o['status'] }}</span></div>
        @if ($o['status'] === 'off' && $canWrite)
            <div class="note mute" style="align-items:center"><span class="ms">info</span><span style="flex:1;font-size:12.5px">Désactivé : il n'est plus proposé dans les applications.</span><form method="POST" action="{{ route('admin.organismes.status', $o['id']) }}" class="inline">@csrf<button class="btn btn-ghost btn-sm" name="status" value="ok">Réactiver</button></form></div>
        @elseif ($closed)
            <div class="note mute"><span class="ms">info</span><span style="font-size:12.5px">{{ $o['status'] === 'merged' ? 'Fusionné dans '.$o['merged_into'].'.' : 'Rejeté : retiré des pharmacies et des patients qui l’avaient choisi.' }}</span></div>
        @elseif (in_array($o['status'], ['new', 'dup'], true) && $canWrite)
            <div class="note" style="background:#FDF0DE;align-items:center"><span class="ms" style="color:#9A5300">{{ $o['status'] === 'dup' ? 'content_copy' : 'new_releases' }}</span><span style="flex:1;font-size:12.5px">{{ $o['status'] === 'dup' ? 'Ressemble à un organisme existant : fusionnez-le s’il s’agit du même.' : 'Ajouté depuis une application : il est déjà utilisable. Validez-le, corrigez-le ou rejetez-le.' }}</span>
                <form method="POST" action="{{ route('admin.organismes.reject', $o['id']) }}" class="inline" data-confirm="Rejeter {{ $o['name'] }} ? Il sera retiré des pharmacies et des patients qui l'ont choisi.">@csrf<button class="btn btn-danger btn-sm">Rejeter</button></form>
                <form method="POST" action="{{ route('admin.organismes.status', $o['id']) }}" class="inline">@csrf<button class="btn btn-sm" name="status" value="ok">Valider</button></form></div>
        @endif
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
            <div style="padding:12px 14px;border-radius:14px;background:#E3F4EF;display:flex;flex-direction:column"><span style="font:600 22px Poppins;color:#0A6B5A">{{ fm($o['pharmacies']) }}</span><span style="font:500 11.5px Poppins;color:#0A4A40">pharmacies l'acceptent</span></div>
            <div style="padding:12px 14px;border-radius:14px;background:#E5EEFB;display:flex;flex-direction:column"><span style="font:600 22px Poppins;color:#2F5C9E">{{ fm($o['clients']) }}</span><span style="font:500 11.5px Poppins;color:#2F5C9E">clients couverts</span></div>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px">
            <nav class="seg seg-sm"><a href="{{ $q(['id' => $o['id'], 'voir' => null]) }}" class="{{ $view === 'pharmacies' ? 'on' : '' }}">Pharmacies · {{ $o['pharmacies'] }}</a>@if ($o['clients_list'] !== null)<a href="{{ $q(['id' => $o['id'], 'voir' => 'clients']) }}" class="{{ $view === 'clients' ? 'on' : '' }}">Clients · {{ fm($o['clients']) }}</a>@endif</nav>
            <div style="max-height:240px;overflow-y:auto;display:flex;flex-direction:column">
            @if ($view === 'pharmacies')
                @forelse ($o['pharmacies_list'] as $p)
                    <a class="org-sub" href="{{ auth('admin')->user()->canRead('pharmas') ? route('admin.pharmacies.show', $p['code']) : '#' }}"><span class="ico" style="width:30px;height:30px;border-radius:15px"><span class="ms" style="font-size:17px">local_pharmacy</span></span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 12.5px Poppins">{{ $p['name'] }}</b><span class="faint" style="font-size:11px">{{ $p['quartier'] ?? $p['commune'] }}@if ($p['phone']) · {{ tel($p['phone']) }}@endif</span></span></a>
                @empty
                    <span class="small muted" style="padding:8px 2px">Aucune pharmacie ne l'a sélectionné.</span>
                @endforelse
            @else
                @forelse ($o['clients_list'] as $c)
                    <a class="org-sub" href="{{ route('admin.clients.show', $c['public_id']) }}"><span class="ico" style="width:30px;height:30px;border-radius:15px;background:#E5EEFB;color:#2F5C9E"><span class="ms" style="font-size:17px">person</span></span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 12.5px Poppins">{{ $c['name'] ?: 'Client' }}</b><span class="faint" style="font-size:11px">{{ $c['public_id'] }}</span></span></a>
                @empty
                    <span class="small muted" style="padding:8px 2px">Aucun client ne l'a déclaré.</span>
                @endforelse
                @if ($o['clients'] > count($o['clients_list']))<span class="small faint" style="padding-top:6px">Les {{ count($o['clients_list']) }} plus récents sur {{ fm($o['clients']) }}.</span>@endif
            @endif
            </div>
        </div>
        @if ($canWrite && ! $closed)
        <form method="POST" action="{{ route('admin.organismes.update', $o['id']) }}" style="display:flex;flex-direction:column;gap:10px;padding-top:12px;border-top:1px solid #EEF2F1">@csrf
            <span style="font:600 13.5px Poppins">Fiche de l'organisme</span>
            <div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px">
                <label class="field">Nom<input class="input" name="name" value="{{ old('name', $o['name']) }}" required minlength="2" maxlength="120"></label>
                <label class="field">Sigle<input class="input" name="sigle" value="{{ old('sigle', $o['sigle']) }}" maxlength="20" placeholder="—"></label>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap">@foreach ($types as $k => $l)<label class="choice-pill" style="height:32px;border-radius:16px;font-size:11.5px;font-weight:600"><input type="radio" name="type" value="{{ $k }}" @checked(old('type', $o['type']) === $k)>{{ $l }}</label>@endforeach</div>
            <div class="actions" style="justify-content:flex-end">
                @if ($o['status'] === 'ok')<button class="btn btn-danger btn-sm" style="height:38px" formaction="{{ route('admin.organismes.status', $o['id']) }}" name="status" value="off" formnovalidate data-confirm-click="Désactiver {{ $o['name'] }} ? Il ne sera plus proposé dans les applications.">Désactiver</button>@endif
                <button class="btn btn-sm" style="height:38px">Enregistrer</button>
            </div>
        </form>
        @if ($o['status'] !== 'off')
        <form method="POST" action="{{ route('admin.organismes.merge', $o['id']) }}" data-confirm="Fusionner {{ $o['name'] }} dans l'organisme choisi ? Ses pharmacies et clients y passeront." style="display:flex;flex-direction:column;gap:8px;padding-top:12px;border-top:1px solid #EEF2F1">@csrf
            <span style="font:600 13.5px Poppins">Fusionner un doublon</span>
            <span class="small muted" style="line-height:1.5">{{ $o['name'] }} disparaît du référentiel : ses pharmacies et clients passent sur l'organisme cible.</span>
            <div style="display:flex;gap:8px;flex-wrap:wrap"><select class="input" name="target_id" required style="flex:1;min-width:180px;height:40px"><option value="">Organisme cible…</option>@foreach ($targets->where('id', '!=', $o['id']) as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }}@if ($t['sigle']) ({{ $t['sigle'] }})@endif</option>@endforeach</select><button class="btn btn-ghost btn-sm" style="height:40px">Fusionner</button></div>
        </form>
        @endif
        @endif
    </div>
    @endif
</div>
@endsection
@push('overlays')
@if ($canWrite)
<div id="org-add" data-overlay hidden @if ($errors->hasAny(['name', 'type']) && ! request('id')) data-show @endif>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.organismes.store') }}">@csrf
        <div class="modal-h"><div><b>Ajouter au référentiel</b><small>Il sera proposé tout de suite aux pharmacies et aux clients.</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <label class="field">Nom de l'organisme<input class="input" name="name" required minlength="2" maxlength="120" value="{{ old('name') }}" placeholder="ex. Allianz Côte d'Ivoire"></label>
        <label class="field">Sigle (facultatif)<input class="input" name="sigle" maxlength="20" value="{{ old('sigle') }}" placeholder="ex. MUGEF-CI"></label>
        <div class="field">Type<div style="display:flex;gap:6px;flex-wrap:wrap">@foreach ($types as $k => $l)<label class="choice-pill" style="height:34px;border-radius:17px;font-size:12px;font-weight:600"><input type="radio" name="type" value="{{ $k }}" required @checked(old('type', 'assurance') === $k)>{{ $l }}</label>@endforeach</div></div>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn">Ajouter au référentiel</button></div>
    </form>
</div>
<div id="org-import" data-overlay hidden @error('file') data-show @enderror>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.organismes.import') }}" enctype="multipart/form-data">@csrf
        <div class="modal-h"><div><b>Importer un fichier</b><small>Les organismes déjà présents sont ignorés.</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <div class="note" style="background:#F6F9F8;align-items:center"><span class="ms" style="font-size:22px;color:#0B7A68">table_view</span><span style="flex:1;font-size:12.5px;line-height:1.5">Une ligne par organisme, colonnes <b>Nom</b>, <b>Sigle</b>, <b>Type</b> (Assurance, Mutuelle, Gestionnaire, Bon de prise en charge).</span><a class="btn btn-ghost btn-sm" href="{{ route('admin.organismes.template') }}"><span class="ms">download</span>Modèle</a></div>
        <label class="dropzone" style="height:130px;border-width:2px;color:#0A4A40"><span class="ms" style="font-size:32px">upload_file</span><b style="font:600 14px Poppins" data-file-label>Choisir un fichier</b><span class="small muted">Excel (.xlsx) ou CSV</span><input type="file" name="file" accept=".xlsx,.csv" required hidden></label>
        @error('file')<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn">Importer</button></div>
    </form>
</div>
@endif
@endpush
@push('scripts')
<script>
document.querySelectorAll('.dropzone input[type=file]').forEach(i => i.addEventListener('change', () => { i.closest('.dropzone').querySelector('[data-file-label]').textContent = i.files[0]?.name || 'Choisir un fichier'; }));
document.querySelectorAll('[data-confirm-click]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirmClick)) e.preventDefault(); }));
</script>
@endpush
