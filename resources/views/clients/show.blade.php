@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Clients')
@section('intro', 'Consultez les comptes patients, leur offre, leur porte-monnaie et leur activité. Suspendez un compte en cas d’abus.')
@section('content')
@php
    $plans = ['annuel' => 'Annuel', 'trimestriel' => 'Trimestriel', 'mensuel' => 'Mensuel'];
    $sub = $c['subscription'];
    $deleted = $c['status'] === 'deleted';
    $methods = ['wallet' => 'porte-monnaie', 'orange_money' => 'Orange Money', 'mtn_momo' => 'MTN MoMo', 'moov_money' => 'Moov Money', 'wave' => 'Wave'];
    $modes = ['ordonnance' => 'Ordonnance', 'photo' => 'Photo', 'liste' => 'Liste'];
    $txIcon = fn ($t) => match ($t['type']) { 'recharge' => ['add_card', '#0B7A68'], 'search' => ['manage_search', '#55676C'], 'subscription' => ['workspace_premium', '#55676C'], 'recredit' => ['undo', '#2F5C9E'], default => ['receipt_long', '#55676C'] };
    if ($sub) {
        $start = \Illuminate\Support\Carbon::parse($sub['starts_at']); $end = \Illuminate\Support\Carbon::parse($sub['ends_at']);
        $left = (int) today()->diffInDays($end, false);
        $prog = max(0, min(100, round(today()->diffInDays($start, true) / max(1, $start->diffInDays($end)) * 100)));
        $progC = $left <= 7 ? '#9A5300' : '#0B7A68';
    }
@endphp
<div class="card" style="padding:18px 20px;flex-direction:row;gap:16px;align-items:center;flex-wrap:wrap">
    <a class="round" href="{{ route('admin.clients.index') }}" title="Retour à la liste"><span class="ms" style="font-size:21px">arrow_back</span></a>
    <span class="avatar" style="width:56px;height:56px;line-height:56px;font-size:19px;background:#E5EEFB;color:#2F5C9E">{{ initiales($c['name']) }}</span>
    <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:6px">
        <h1 style="margin:0;font:600 21px Poppins;color:#0A4A40">{{ $c['name'] ?: 'Sans nom' }}</h1>
        <div class="row" style="gap:6px"><span class="muted" style="font-size:12.5px">{{ $c['phone'] ? tel($c['phone']).' · ' : '' }}{{ $c['id'] }}</span>@include('partials.status', ['status' => $c['status'], 'masc' => true])@if ($sub)<span class="pill pill-ok">Abonné {{ mb_strtolower($plans[$sub['plan']]) }}</span>@else<span class="pill pill-mute">Utilisateur libre</span>@endif</div>
    </div>
    @if ($canWrite && ! $deleted)
    <div class="actions">
        <button type="button" class="btn btn-ghost" data-open="#cl-credit">Créditer le porte-monnaie</button>
        @if ($c['status'] === 'active')<button type="button" class="btn btn-danger" data-open="#cl-suspend">Suspendre</button>@else
            <form method="POST" action="{{ route('admin.clients.status', $c['id']) }}" class="inline">@csrf<button class="btn" name="status" value="active">Réactiver</button></form>@endif
    </div>
    @endif
</div>
@if ($deleted)<div class="note mute"><span class="ms">info</span><span>Ce compte a été supprimé par le patient : ses données personnelles sont effacées.</span></div>@endif

<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
    @foreach ([
        ['account_balance_wallet', 'Porte-monnaie', fcfa($c['wallet']), 'Prépayé non consommé'],
        ['manage_search', 'Recherches', fm($c['searches_count']), 'Depuis l’inscription'],
        ['workspace_premium', 'Offre', $sub ? $plans[$sub['plan']] : 'Libre', $sub ? 'Échéance '.fdate($sub['ends_at'], 'DD MMM YYYY') : 'Paiement à la recherche'],
        ['verified_user', 'Couvertures', count($c['organismes']), 'Assurances, mutuelles, bons'],
        ['event', 'Membre depuis', fdate($c['created_at'], 'DD MMM YYYY'), 'Inscription par code SMS'],
    ] as [$i, $l, $v, $s])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px Poppins;color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v">{{ $v }}</span><span class="kpi-d" style="font-weight:400;color:#7A8A8E">{{ $s }}</span></div>
    @endforeach
</div>

<div class="grid2">
    <div class="stack">
        <div class="card" style="gap:12px">
            <span class="card-t">Abonnement</span>
            @if ($sub)
                <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap"><b style="font:600 18px Poppins;color:#0A4A40">Abonnement {{ mb_strtolower($plans[$sub['plan']]) }}</b><span class="muted" style="font:500 12.5px Poppins">{{ fcfa($sub['price']) }} · payé par {{ $methods[$sub['paid_with']] ?? $sub['paid_with'] }}</span></div>
                <span class="bar" style="flex:none;width:100%"><span style="width:{{ $prog }}%;background:{{ $progC }}"></span></span>
                <div style="display:flex;justify-content:space-between;font:400 12px Poppins;color:#55676C"><span>Début {{ $start->format('d/m/Y') }}</span><b style="color:{{ $progC }}">{{ $left }} jour{{ $left > 1 ? 's' : '' }} restant{{ $left > 1 ? 's' : '' }}</b><span>Échéance {{ $end->format('d/m/Y') }}</span></div>
                @if ($canWrite && ! $deleted)
                <div class="actions"><button type="button" class="btn btn-ghost btn-sm" style="height:38px" data-open="#cl-extend">Prolonger de 7 jours</button><button type="button" class="btn btn-danger btn-sm" style="height:38px" data-open="#cl-cancel">Résilier</button></div>
                @endif
            @else
                <div class="note" style="background:#F6F9F8;align-items:center"><span class="ms" style="color:#7A8A8E">payments</span><span style="font-size:12.5px;line-height:1.5">Utilisateur libre : chaque recherche de disponibilité est débitée sur le porte-monnaie.</span></div>
            @endif
        </div>
        <div class="card" style="gap:4px">
            <div class="card-h" style="margin-bottom:6px"><span class="card-t">Dernières recherches</span>@if (auth('admin')->user()->canRead('searches') && $c['searches_count'])<a class="link" href="{{ route('admin.searches.index', ['q' => $c['id']]) }}">Toutes<span class="ms" style="font-size:17px">chevron_right</span></a>@endif</div>
            @forelse (array_slice($c['searches'], 0, 5) as $x)
                <a class="list-line" href="{{ auth('admin')->user()->canRead('searches') ? route('admin.searches.show', $x['ref']) : '#' }}"><span class="ico" style="width:34px;height:34px;border-radius:10px;background:#F2F6F5;color:#0A4A40"><span class="ms" style="font-size:18px">manage_search</span></span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $modes[$x['mode']] ?? $x['mode'] }}@if ($x['products']) · {{ $x['products'] }} produit{{ $x['products'] > 1 ? 's' : '' }}@endif</b><span class="faint" style="font-size:11.5px">{{ $x['ref'] }} · {{ fdate($x['created_at'], 'D MMM · HH:mm') }}@if ($x['code']) · code {{ $x['code'] }}@endif</span></span>@include('partials.status', ['status' => $x['status']])</a>
            @empty
                <span class="small faint" style="padding:8px 0">Aucune recherche récente.</span>
            @endforelse
        </div>
        <div class="card" style="gap:4px">
            <div class="card-h" style="margin-bottom:6px"><span class="card-t">Mouvements du porte-monnaie</span>@if ($c['transactions'])<a class="link" href="{{ route('admin.clients.transactions', $c['id']) }}">Historique complet<span class="ms" style="font-size:17px">chevron_right</span></a>@endif</div>
            @forelse (array_slice($c['transactions'], 0, 6) as $t)
                @php [$ti, $tc] = $txIcon($t); @endphp
                <div class="list-line"><span class="ms" style="font-size:20px;color:{{ $tc }}">{{ $ti }}</span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><span style="font:500 13px Poppins">{{ $t['label'] }}@if ($t['admin']) <span class="muted">· par {{ $t['admin'] }}</span>@endif</span><span class="faint" style="font-size:11.5px">{{ fdate($t['created_at'], 'DD MMM YYYY') }}@if ($t['reference']) · {{ $t['reference'] }}@endif</span></span><b style="font:600 13px Poppins;color:{{ $t['amount'] < 0 ? '#A8322A' : '#0A6B5A' }}">{{ $t['amount'] > 0 ? '+' : '' }}{{ fcfa($t['amount']) }}</b></div>
            @empty
                <span class="small faint" style="padding:8px 0">Aucun mouvement.</span>
            @endforelse
        </div>
    </div>
    <div class="stack">
        <div class="card" style="gap:12px">
            <span class="card-t">Coordonnées</span>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px 18px">
                @foreach ([['Téléphone', $c['phone'] ? tel($c['phone']) : '—'], ['E-mail', $c['email'] ?? '—'], ['Inscrit le', fdate($c['created_at'], 'DD MMM YYYY')], ['Dernière connexion', $c['last_login_at'] ? fdatetime($c['last_login_at']) : '—'], ['Date de naissance', $c['birth_date'] ? fdate($c['birth_date'], 'DD MMM YYYY') : '—'], ['Identifiant', $c['id']]] as [$k, $v])
                    <div class="kfield"><span>{{ $k }}</span><b>{{ $v }}</b></div>
                @endforeach
            </div>
        </div>
        <div class="card" style="gap:10px">
            <span class="card-t">Assurances, mutuelles et bons</span>
            <div style="display:flex;flex-wrap:wrap;gap:6px">@forelse ($c['organismes'] as $o)<span style="display:flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;background:#E5EEFB;color:#2F5C9E;font:500 12px Poppins"><span class="ms" style="font-size:15px">shield_person</span>{{ $o }}</span>@empty<span class="small faint">Aucune couverture déclarée.</span>@endforelse</div>
        </div>
        <div class="card" style="gap:12px">
            <span class="card-t">Services santé</span>
            <div class="note" style="background:#F6F9F8;align-items:center;color:#55676C"><span class="ms" style="font-size:20px">lock</span><span style="font-size:12.5px;line-height:1.5">{{ $sub && $sub['plan'] === 'annuel' ? 'Rappels, rendez-vous et boîte à pharmacie sont activés pour ce patient. Leur contenu reste privé : il n’apparaît pas dans le back office.' : 'Rappels, rendez-vous et boîte à pharmacie sont réservés aux abonnés annuels.' }}</span></div>
        </div>
        @if ($c['tickets'])
        <div class="card" style="gap:4px">
            <span class="card-t" style="margin-bottom:6px">Tickets de support</span>
            @foreach ($c['tickets'] as $t)
                <a class="list-line" href="{{ auth('admin')->user()->canRead('tickets') ? route('admin.tickets.show', $t['ref']) : '#' }}"><span class="ms" style="font-size:20px;color:#0B7A68">support_agent</span><span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $t['subject'] }}</b><span class="faint" style="font-size:11.5px">{{ $t['ref'] }} · {{ fdate($t['created_at'], 'D MMM') }}</span></span>@include('partials.status', ['status' => $t['status']])</a>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
@push('overlays')
@if ($canWrite && ! $deleted)
@php
    $modals = [
        'credit' => [route('admin.clients.credit', $c['id']), 'Créditer le porte-monnaie', 'Geste commercial. Le patient est notifié. Un recrédit de recherche passe par la recherche ou le ticket.', 'Créditer', '', ['amount']],
        'suspend' => [route('admin.clients.status', $c['id']), 'Suspendre le compte', 'Le patient est déconnecté et ne peut plus se reconnecter.', 'Suspendre', 'btn-danger', ['status' => 'suspended']],
    ];
    if ($sub) {
        $modals['extend'] = [route('admin.clients.subscription', $c['id']), 'Prolonger de 7 jours', 'Nouvelle échéance : '.$end->copy()->addDays(7)->locale('fr')->isoFormat('D MMMM YYYY').'. Le patient est notifié.', 'Prolonger', '', ['action' => 'extend', 'days' => 7]];
        $modals['cancel'] = [route('admin.clients.subscription', $c['id']), 'Résilier l’abonnement', 'Il prend fin aujourd’hui, sans remboursement. Le patient est notifié avec le motif.', 'Résilier', 'btn-danger', ['action' => 'cancel']];
    }
@endphp
@foreach ($modals as $id => [$action, $title, $text, $label, $cls, $hidden])
<div id="cl-{{ $id }}" data-overlay hidden>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ $action }}">@csrf
        @foreach ($hidden as $k => $v)@if (is_string($k))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <div class="modal-h"><div><b>{{ $title }}</b><small>{{ $text }}</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        @if ($id === 'credit')<label class="field">Montant (F)<input class="input" type="number" name="amount" min="100" max="10000" step="50" value="{{ old('amount', 100) }}" required style="width:160px"></label>@endif
        <label class="field">Motif{{ $id === 'suspend' ? '' : '' }}<input class="input" name="reason" required maxlength="200" value="{{ old('reason') }}" placeholder="{{ $id === 'suspend' ? 'ex. Recherches abusives répétées' : 'ex. Geste commercial après réclamation' }}"></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn {{ $cls }}">{{ $label }}</button></div>
    </form>
</div>
@endforeach
@endif
@endpush
