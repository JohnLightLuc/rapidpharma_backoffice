@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Recherches de disponibilité')
@section('intro', 'Chaque recherche s’ouvre avec un code remis par une officine. Suivez la diffusion, les réponses et les recrédits automatiques.')
@section('content')
@php
    $modes = ['ordonnance' => 'Ordonnance (photo)', 'photo' => 'Photo du produit', 'liste' => 'Liste de produits'];
    $kinds = ['all' => ['Tout disponible', '#0A6B5A', 'check_circle', '#E3F4EF'], 'partial' => ['Partiellement disponible', '#9A5300', 'rule', '#FDF0DE'], 'none' => ['Rien de disponible', '#A8322A', 'block', '#FBE6E4']];
    $states = ['new' => 'Pas encore vue', 'seen' => 'Vue, sans réponse', 'ignored' => 'Ignorée', 'expired' => 'Sans réponse'];
    $reservations = ['to_confirm' => 'À confirmer', 'to_pickup' => 'À retirer', 'picked' => 'Retirée', 'expired' => 'Non retirée', 'refused' => 'Refusée', 'refunded' => 'Recréditée'];
    $plans = ['annuel' => 'Annuel', 'trimestriel' => 'Trimestriel', 'mensuel' => 'Mensuel'];
    $running = $s['ended_at'] === null;
    $answered = collect($s['pharmacies'])->whereNotNull('response');
    $first = $answered->min(fn ($p) => $p['response']['answer_seconds']);
    $recredited = $s['status'] === 'recredited';
    $steps = [
        ['qr_code_2', 'Code remis', ($s['issuer']['name'] ?? '—').' · '.fdate($s['code']['issued_at'], 'D MMM, HH:mm'), 'done'],
        ['send', 'Requête envoyée', fdate($s['created_at'], 'D MMM, HH:mm'), 'done'],
        ['cell_tower', 'Diffusée', count($s['pharmacies']).' officines · '.str_replace('.', ',', $s['radius_km']).' km', 'done'],
        ['forum', 'Première réponse', $s['first_answer_at'] ? fdate($s['first_answer_at'], 'HH:mm').' · '.duree($first) : ($running ? 'En attente' : 'Aucune'), $s['first_answer_at'] ? 'done' : ($running ? 'wait' : 'bad')],
        $running ? ['lock_clock', 'Clôture automatique', 'Prévue à '.fdate($s['closes_at'], 'HH:mm'), 'todo']
            : ['lock', $recredited ? 'Clôturée · recréditée' : 'Clôturée', fdate($s['ended_at'], 'D MMM, HH:mm'), 'done'],
    ];
    if ($s['reservations']) {
        $r0 = $s['reservations'][0];
        $steps[] = ['inventory_2', 'Mise de côté', $r0['pharmacy'].' · '.($reservations[$r0['status']] ?? $r0['status']), 'done'];
    }
    $stepStyle = ['done' => ['#0B7A68', '#fff', '#0B7A68'], 'wait' => ['#FDF0DE', '#9A5300', '#F2C28A'], 'bad' => ['#FBE6E4', '#A8322A', '#F0C9C5'], 'todo' => ['#fff', '#9FB0AC', '#D5DCDA']];
@endphp
<div class="card" style="padding:18px 20px;flex-direction:row;gap:16px;align-items:center;flex-wrap:wrap">
    <a class="round" href="{{ route('admin.searches.index') }}" title="Retour à la liste"><span class="ms" style="font-size:21px">arrow_back</span></a>
    <span class="ico" style="width:52px;height:52px;border-radius:14px"><span class="ms" style="font-size:26px">manage_search</span></span>
    <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:6px">
        <h1 style="margin:0;font:600 21px Poppins;color:#0A4A40">{{ $s['ref'] }}</h1>
        <div class="row" style="gap:6px"><span class="muted" style="font-size:12.5px">{{ fdate($s['created_at'], 'D MMM · HH:mm') }} · {{ $s['client']['name'] }}</span>@include('partials.status', ['status' => $s['status']])@if ($s['cost'] > 0)<span class="pill pill-mute">{{ fcfa($s['cost']) }}</span>@else<span class="pill pill-info">Abonnement</span>@endif</div>
    </div>
    <div class="actions">
        @if ($canWrite && $running)<form method="POST" action="{{ route('admin.searches.close', $s['ref']) }}" class="inline" data-confirm="Clôturer {{ $s['ref'] }} maintenant ? Les officines qui n'ont pas répondu sont comptées sans réponse.">@csrf<button class="btn btn-ghost">Clôturer maintenant</button></form>@endif
        @if ($canWrite && $s['can_recredit'])<form method="POST" action="{{ route('admin.searches.recredit', $s['ref']) }}" class="inline" data-confirm="Recréditer {{ $s['cost'] }} F au patient ?">@csrf<button class="btn"><span class="ms">undo</span>Recréditer {{ fcfa($s['cost']) }}</button></form>@endif
        @if (auth('admin')->user()->canRead('clients'))<a class="btn btn-ghost" href="{{ route('admin.clients.show', $s['client']['id']) }}">Voir le client</a>@endif
    </div>
</div>

<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    @foreach ([
        ['cell_tower', 'Officines destinataires', count($s['pharmacies']), 'Rayon '.str_replace('.', ',', $s['radius_km']).' km', null],
        ['forum', 'Réponses', $answered->count(), $answered->count() ? $answered->filter(fn ($p) => $p['response']['kind'] !== 'none')->count().' avec produits disponibles' : ($running ? 'Aucune à ce stade' : 'Aucune'), $answered->isEmpty() ? '#A8322A' : null],
        ['timer', 'Première réponse', $first === null ? '—' : duree($first), $running ? 'Clôture à '.fdate($s['closes_at'], 'HH:mm') : 'Clôturée à '.fdate($s['ended_at'], 'HH:mm'), null],
        ['payments', 'Paiement', $s['cost'] > 0 ? fcfa($s['cost']) : 'Inclus', $s['cost'] > 0 ? ($recredited ? 'Recrédité au patient' : 'Débité du porte-monnaie') : 'Abonnement en cours', null],
    ] as [$i, $l, $v, $sub, $c])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px Poppins;color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v" style="font-size:21px;color:{{ $c ?? '#14292F' }}">{{ $v }}</span><span class="kpi-d" style="font-weight:400;color:#7A8A8E">{{ $sub }}</span></div>
    @endforeach
</div>

<div class="card" style="padding:18px 20px;gap:14px">
    <span class="card-t">Déroulé de la recherche</span>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:4px">
        @foreach ($steps as $k => [$i, $t, $sub, $st])
            @php [$bg, $fg, $bd] = $stepStyle[$st]; $next = $steps[$k + 1][3] ?? null; @endphp
            <div style="display:flex;flex-direction:column;gap:8px;min-width:0">
                <div style="display:flex;align-items:center"><span style="width:30px;height:30px;border-radius:15px;background:{{ $bg }};color:{{ $fg }};border:2px solid {{ $bd }};display:flex;align-items:center;justify-content:center;flex-shrink:0"><span class="ms" style="font-size:16px">{{ $i }}</span></span>@if ($next)<span style="flex:1;height:2px;background:{{ $next === 'todo' || $st !== 'done' ? '#E4EAE8' : '#0B7A68' }}"></span>@endif</div>
                <b style="font:600 12.5px Poppins;padding-right:8px">{{ $t }}</b><span class="faint" style="font-size:11.5px;padding-right:8px;color:#7A8A8E">{{ $sub }}</span>
            </div>
        @endforeach
    </div>
</div>

<div class="grid2">
    <div class="stack">
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Demande</span>
            @foreach ([['Code de recherche', $s['code']['code']], ['Remis par', $s['issuer']['name'] ?? '—'], ['Type', $modes[$s['mode']] ?? $s['mode']], ['Zone', $s['zone'] ?? '—'], ['Prise en charge', $s['coverage'] ? ucfirst($s['coverage']['kind']).' · '.($s['coverage']['organisme'] ?? '—').($s['coverage']['voucher_number'] ? ' · bon n° '.$s['coverage']['voucher_number'] : '') : 'Aucune']] as [$k, $v])
                <div class="kv-row"><span>{{ $k }}</span><b>{{ $v }}</b></div>
            @endforeach
            @foreach ($s['products'] ?? [] as $n => $p)
                <div class="list-line"><span class="ico" style="width:34px;height:34px;border-radius:10px;background:#F2F6F5;color:#0A4A40"><span class="ms" style="font-size:18px">medication</span></span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $p['n'] }}@if (! empty($p['q'])) · {{ $p['q'] }}@endif</b><span class="faint" style="font-size:11.5px">{{ $s['mode'] === 'ordonnance' ? 'Ligne '.($n + 1).' de l’ordonnance' : 'Produit '.($n + 1) }}</span></span></div>
            @endforeach
            <div class="note" style="background:#F6F9F8;margin-top:8px"><span class="ms" style="color:#55676C">info</span><span style="font-size:12.5px;line-height:1.5">{{ $s['has_media'] ? 'Une photo est jointe. Elle n’est visible que par les officines destinataires et est supprimée 48 h après clôture (RG-07).' : ($s['media_purged_at'] ? 'La photo jointe a été supprimée le '.fdate($s['media_purged_at'], 'D MMM').' (RG-07).' : 'Aucune photo jointe.') }}</span></div>
        </div>
        <div class="card" style="gap:4px">
            <div class="card-h" style="margin-bottom:6px"><span class="card-t">Réponses des officines</span><span class="faint" style="font-size:12px">{{ $answered->count() }} / {{ count($s['pharmacies']) }}</span></div>
            @forelse ($s['pharmacies'] as $p)
                @php $r = $p['response']; $k = $r ? $kinds[$r['kind']] : null; @endphp
                <div class="list-line" style="align-items:flex-start">
                    <span class="ico" style="width:34px;height:34px;border-radius:10px;background:{{ $k[3] ?? '#F2F6F5' }};color:{{ $k[1] ?? '#9FB0AC' }}"><span class="ms" style="font-size:18px">{{ $k[2] ?? ($running && $p['state'] !== 'expired' ? 'schedule' : 'do_not_disturb_on') }}</span></span>
                    <span style="flex:1;min-width:0;display:flex;flex-direction:column;gap:2px"><b style="font:600 13px Poppins">{{ $p['name'] }}</b><span class="faint" style="font-size:11.5px">{{ str_replace('.', ',', $p['distance_km']) }} km · {{ $p['code'] }}</span>
                        @if ($r && $r['lines'])<span class="muted" style="font-size:12px;line-height:1.5">{{ collect($r['lines'])->map(fn ($l) => $l['n'].' × '.$l['q'].(isset($l['unit_price']) && $l['unit_price'] ? ' · '.fcfa($l['unit_price']) : '').(! empty($l['equivalent']) ? ' (équivalent : '.$l['equivalent'].')' : ''))->join(' ; ') }}</span>@endif
                    </span>
                    <span style="display:flex;flex-direction:column;align-items:flex-end;gap:2px;text-align:right"><b style="font:600 12.5px Poppins;color:{{ $k[1] ?? '#55676C' }}">{{ $k[0] ?? ($running && ! in_array($p['state'], ['expired', 'ignored'], true) ? 'En attente' : ($states[$p['state']] ?? $p['state'])) }}</b>@if ($r)<span class="faint" style="font-size:11.5px">en {{ duree($r['answer_seconds']) }}</span>@endif</span>
                </div>
            @empty
                <span class="small faint" style="padding:8px 0">Aucune officine sollicitée.</span>
            @endforelse
        </div>
    </div>
    <div class="stack">
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Patient</span>
            @foreach (array_filter([['Nom', $s['client']['name']], ['Identifiant', $s['client']['id']], $s['client_detail'] ? ['Téléphone', tel($s['client_detail']['phone'])] : null, $s['client_detail'] ? ['Offre', $s['client_detail']['plan'] ? $plans[$s['client_detail']['plan']] : 'Libre'] : null, $s['client_detail'] ? ['Recherches totales', fm($s['client_detail']['searches'])] : null]) as [$k, $v])
                <div class="kv-row"><span>{{ $k }}</span><b>{{ $v }}</b></div>
            @endforeach
        </div>
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Facturation</span>
            <div class="kv-row"><span>Mode</span><b>{{ $s['cost'] > 0 ? 'Paiement à l’usage' : 'Inclus dans l’abonnement' }}</b></div>
            <div class="kv-row"><span>Montant</span><b>{{ fcfa($s['cost']) }}</b></div>
            <div class="kv-row"><span>Recrédit</span><b style="color:{{ $recredited ? '#2F5C9E' : '#14292F' }}">{{ $recredited ? 'Oui · '.fcfa($s['cost']) : 'Non' }}</b></div>
            <div class="note" style="background:#FDF0DE;margin-top:8px"><span class="ms" style="color:#9A5300">info</span><span style="font-size:12.5px;line-height:1.5">Clôture automatique {{ \Illuminate\Support\Carbon::parse($s['created_at'])->diffInMinutes(\Illuminate\Support\Carbon::parse($s['closes_at'])) }} min après l’envoi. Sans aucune réponse, une recherche payante est recréditée automatiquement.</span></div>
        </div>
        @if ($s['reservations'])
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Mises de côté</span>
            @foreach ($s['reservations'] as $r)
                <div class="list-line"><span class="ms" style="font-size:20px;color:#0B7A68">inventory_2</span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $r['pharmacy'] }}</b><span class="faint" style="font-size:11.5px">{{ fdatetime($r['created_at']) }}</span></span><span class="pill pill-{{ in_array($r['status'], ['picked', 'to_pickup'], true) ? 'ok' : 'mute' }}">{{ $reservations[$r['status']] ?? $r['status'] }}</span></div>
            @endforeach
        </div>
        @endif
        @if ($s['stop_reason'] || $s['products_found'] !== null)
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Retour du patient</span>
            @if ($s['stop_reason'])<div class="kv-row"><span>Arrêt</span><b>{{ ['satisfait' => 'Satisfait', 'non_satisfait' => 'Non satisfait'][$s['stop_reason']] ?? ucfirst(str_replace('_', ' ', $s['stop_reason'])) }}</b></div>@endif
            @if ($s['products_found'] !== null)<div class="kv-row"><span>Produits trouvés</span><b>{{ $s['products_found'] ? 'Oui' : 'Non' }}</b></div>@endif
        </div>
        @endif
    </div>
</div>
@endsection
