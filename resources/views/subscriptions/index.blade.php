@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Abonnements')
@section('intro', 'Gérez les formules d’abonnement (prix, durée, services, suspension) et suivez les abonnés, leurs échéances et leurs renouvellements.')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.subscriptions.export', request()->only('status', 'plan')) }}"><span class="ms">download</span>Exporter (anonymisé)</a>@endsection
@section('content')
@php
    $per = fn ($m) => match ((int) $m) { 1 => '/ mois', 12 => '/ an', default => '/ '.$m.' mois' };
    $methods = ['wallet' => 'Porte-monnaie', 'orange_money' => 'Orange Money', 'mtn_momo' => 'MTN MoMo', 'moov_money' => 'Moov Money', 'wave' => 'Wave'];
    $planPill = ['annuel' => 'ok', 'trimestriel' => 'info', 'mensuel' => 'info'];
    $labels = collect($plans)->pluck('label', 'key');
    $r = $summary['renewal'];
    $states = ['active' => ['Actif', 'ok'], 'ending' => ['Expire sous 7 j', 'warn'], 'expired' => ['Expiré', 'mute'], 'cancelled' => ['Résilié', 'bad']];
@endphp
<div class="card-h" style="align-items:center"><span style="font:600 16px Poppins;color:#0A4A40">Formules d'abonnement</span>@if ($canWrite)<button type="button" class="btn btn-ghost btn-sm" style="height:38px" data-open="#plan-new"><span class="ms">add</span>Nouvelle formule</button>@endif</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr));gap:14px">
    @foreach ($plans as $p)
    <div class="card" style="border:1.5px solid {{ $p['active'] ? '#E4EAE8' : '#E1E8E6' }};gap:12px;opacity:{{ $p['active'] ? 1 : .75 }}">
        <div class="card-h" style="align-items:center"><span style="display:flex;align-items:center;gap:8px"><span class="ico" style="width:34px;height:34px;border-radius:10px"><span class="ms" style="font-size:19px">card_membership</span></span><b style="font:600 16px Poppins">{{ $p['label'] }}</b></span><span class="pill pill-{{ $p['active'] ? 'ok' : 'mute' }}" style="height:22px;font-size:11px">{{ $p['active'] ? 'Proposée' : 'Suspendue' }}</span></div>
        <div style="display:flex;align-items:baseline;gap:6px"><span style="font:600 28px Poppins;color:#0A4A40;letter-spacing:-.5px">{{ fcfa($p['price']) }}</span><span class="muted" style="font:500 13px Poppins">{{ $per($p['months']) }}</span></div>
        <span class="muted" style="font:400 12.5px/1.5 Poppins;min-height:38px">{{ $p['description'] }}</span>
        <div style="display:flex;flex-wrap:wrap;gap:6px">@foreach ($p['service_labels'] as $l)<span style="display:flex;align-items:center;gap:4px;padding:4px 10px;border-radius:8px;background:#F2F6F5;font:500 11.5px Poppins"><span class="ms" style="font-size:14px;color:#0B7A68">check</span>{{ $l }}</span>@endforeach</div>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding-top:10px;border-top:1px solid #EEF2F1;margin-top:auto"><span style="display:flex;flex-direction:column"><b style="font:600 16px Poppins">{{ fm($p['subscribers']) }}</b><span class="faint" style="font-size:11.5px">abonnés actifs</span></span><span style="display:flex;flex-direction:column"><b style="font:600 16px Poppins">{{ fcfa($p['month_revenue']) }}</b><span class="faint" style="font-size:11.5px">recettes du mois</span></span></div>
        @if ($canWrite)
        <div style="display:flex;gap:8px">
            <button type="button" class="btn btn-ghost btn-sm" style="flex:1;height:40px" data-open="#plan-{{ $p['key'] }}"><span class="ms">edit</span>Modifier</button>
            <form method="POST" action="{{ route('admin.subscriptions.plan', $p['key']) }}" style="flex:1;display:flex" @if ($p['active']) data-confirm="Suspendre la formule {{ $p['label'] }} ? Elle ne sera plus proposée ; les abonnés en cours la gardent jusqu'à l'échéance." @endif>@csrf<input type="hidden" name="active" value="{{ $p['active'] ? 0 : 1 }}"><button class="btn btn-sm {{ $p['active'] ? 'btn-danger' : '' }}" style="flex:1;height:40px"><span class="ms">{{ $p['active'] ? 'pause_circle' : 'play_circle' }}</span>{{ $p['active'] ? 'Suspendre' : 'Réactiver' }}</button></form>
        </div>
        @endif
    </div>
    @endforeach
</div>

<span style="font:600 16px Poppins;color:#0A4A40;margin-top:6px">Abonnés</span>
<div class="kpis list">
    @foreach ($plans as $p)
        <div class="kpi"><span class="kpi-l">{{ $p['label'] }} · {{ fcfa($p['price']) }}</span><span class="kpi-v">{{ fm($p['subscribers']) }}</span><span class="kpi-d">abonnés actifs{{ in_array('rappels', $p['services'], true) ? ' · services santé' : '' }}</span></div>
    @endforeach
    <div class="kpi"><span class="kpi-l">Taux de renouvellement</span><span class="kpi-v">{{ $r['ended'] ? round($r['renewed'] / $r['ended'] * 100).' %' : '—' }}</span><span class="kpi-d">Sur les échéances de {{ \Illuminate\Support\Carbon::parse($r['month'])->locale('fr')->isoFormat('MMMM') }}</span></div>
</div>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => ['' => 'Tous', 'active' => 'Actifs', 'ending' => 'Expirent sous 7 j', 'expired' => 'Expirés', 'cancelled' => 'Résiliés'], 'counts' => $counts, 'countAll' => $counts['all'], 'status' => $status, 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:820px">
            <thead><tr><th>Abonné</th><th>Formule</th><th>Échéance</th><th>Moyen de paiement</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse ($data as $s)
                <tr @if (auth('admin')->user()->canRead('clients')) data-href="{{ route('admin.clients.show', $s['client']['id']) }}" @endif>
                    <td><b>{{ $s['client']['name'] }}</b><span class="sub">{{ $s['client']['phone'] ? tel($s['client']['phone']) : $s['client']['id'] }}</span></td>
                    <td><span class="pill pill-{{ $planPill[$s['plan']] ?? 'mute' }}">{{ $labels[$s['plan']] ?? $s['plan'] }}</span></td>
                    <td>{{ fdate($s['ends_at'], 'DD MMM YYYY') }}</td>
                    <td>{{ $methods[$s['paid_with']] ?? $s['paid_with'] }}</td>
                    <td><span class="pill pill-{{ $states[$s['status']][1] ?? 'mute' }}">{{ $states[$s['status']][0] ?? $s['status'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="tbl-empty">Aucun élément ne correspond.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
@push('overlays')
@if ($canWrite)
<div id="plan-new" data-overlay hidden @if ($errors->hasAny(['label', 'price', 'months', 'services'])) data-show @endif>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.subscriptions.plans.store') }}">@csrf
        <div class="modal-h"><div><b>Nouvelle formule</b><small>Proposée aux patients dès l'enregistrement</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <label class="field">Nom de la formule<input class="input" name="label" maxlength="60" required value="{{ old('label') }}" placeholder="ex. Semestriel"></label>
        @error('label')<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
            <label class="field">Prix (FCFA)<input class="input" type="number" name="price" min="0" max="1000000" step="50" required value="{{ old('price') }}" style="font-weight:600;font-size:15px"></label>
            <label class="field">Durée (mois)<input class="input" type="number" name="months" min="1" max="24" required value="{{ old('months', 6) }}" style="font-weight:600;font-size:15px"></label>
        </div>
        <div class="field">Services inclus
            <div style="display:flex;flex-direction:column;gap:2px">@foreach ($services as $k => $l)<label class="check-line"><input type="checkbox" name="services[]" value="{{ $k }}" @checked(in_array($k, old('services', array_keys($services)), true))><span class="ms box">check_box_outline_blank</span><span class="ms on">check_box</span>{{ $l }}</label>@endforeach</div>
        </div>
        @error('services')<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
        <label class="field">Description affichée dans l'application<textarea class="input" name="description" rows="2" maxlength="300">{{ old('description') }}</textarea></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn"><span class="ms">add</span>Créer la formule</button></div>
    </form>
</div>
@foreach ($plans as $p)
<div id="plan-{{ $p['key'] }}" data-overlay hidden>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.subscriptions.plan', $p['key']) }}">@csrf
        <div class="modal-h"><div><b>Modifier la formule {{ $p['label'] }}</b></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
            <label class="field">Prix (FCFA)<input class="input" type="number" name="price" min="0" max="1000000" step="50" required value="{{ $p['price'] }}" style="font-weight:600;font-size:15px"></label>
            <label class="field">Durée (mois)<input class="input" type="number" name="months" min="1" max="24" required value="{{ $p['months'] }}" style="font-weight:600;font-size:15px"></label>
        </div>
        <div class="field">Services inclus
            <div style="display:flex;flex-direction:column;gap:2px">@foreach ($services as $k => $l)<label class="check-line"><input type="checkbox" name="services[]" value="{{ $k }}" @checked(in_array($k, $p['services'], true))><span class="ms box">check_box_outline_blank</span><span class="ms on">check_box</span>{{ $l }}</label>@endforeach</div>
        </div>
        <label class="field">Description affichée dans l'application<textarea class="input" name="description" rows="2" maxlength="300">{{ $p['description'] }}</textarea></label>
        <div class="note" style="background:#FDF0DE"><span class="ms" style="color:#9A5300">info</span><span style="font-size:12px;line-height:1.5">Les abonnés en cours conservent leurs conditions jusqu'à l'échéance. Le nouveau prix s'applique aux souscriptions et renouvellements suivants.</span></div>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn">Enregistrer la formule</button></div>
    </form>
</div>
@endforeach
@endif
@endpush
