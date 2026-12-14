@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Tickets de support')
@section('intro', 'Échangez avec les clients et les pharmacies sur chaque demande : prenez-la en charge, assignez-la, répondez, puis clôturez avec un motif.')
@section('content')
@php
    $admin = auth('admin')->user();
    $states = ['new' => ['Nouveau', 'warn'], 'in_progress' => ['En cours', 'info'], 'waiting' => ['En attente du demandeur', 'mute'], 'solved' => ['Résolu', 'ok'], 'closed' => ['Clôturé', 'mute']];
    $cats = ['recredit' => 'Recrédit', 'signalement' => 'Signalement officine', 'paiement' => 'Paiement', 'technique' => 'Incident technique', 'box' => 'Box de collecte', 'autre' => 'Autre'];
    $ago = function ($iso) {
        $d = \Illuminate\Support\Carbon::parse($iso);
        $m = (int) $d->diffInMinutes(now());
        return match (true) {
            $m < 60 => 'il y a '.max(1, $m).' min',
            $d->isToday() => 'il y a '.intdiv($m, 60).' h',
            $d->isYesterday() => 'hier',
            default => 'il y a '.(int) $d->copy()->startOfDay()->diffInDays(today()).' j',
        };
    };
    $keep = array_filter(['status' => $filters['status'] === 'active' ? null : $filters['status'], 'origin' => $filters['origin'] === 'all' ? null : $filters['origin'], 'mine' => $mine ? 1 : null]);
    $url = fn (array $over) => route('admin.tickets.index', array_filter($over + $keep, fn ($v) => $v !== null));
    $tabs = ['active' => 'Actifs', 'new' => 'Nouveaux', 'in_progress' => 'En cours', 'waiting' => 'En attente', 'closed' => 'Clôturés'];
    $frm = $first_response_minutes;
@endphp
<div class="kpis list">
    @foreach ([
        ['mark_email_unread', 'Nouveaux', $counts['new'], 'En attente de prise en charge'],
        ['pending', 'En cours', $counts['in_progress'], $counts['waiting'] ? 'Dont '.$counts['waiting'].' en attente du demandeur' : 'Pris en charge'],
        ['person_off', 'Non assignés', $counts['unassigned'], 'Tickets actifs'],
        ['timer', '1re réponse', $frm === null ? '—' : ($frm >= 60 ? intdiv($frm, 60).' h '.str_pad($frm % 60, 2, '0', STR_PAD_LEFT) : $frm.' min'), 'Délai moyen · 30 jours'],
    ] as [$i, $l, $v, $s])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px var(--rp-font);color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v">{{ $v }}</span><span class="kpi-d">{{ $s }}</span></div>
    @endforeach
</div>
<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <nav class="seg">@foreach ($tabs as $v => $l)<a href="{{ $url(['status' => $v === 'active' ? null : $v, 't' => null]) }}" class="{{ $filters['status'] === $v ? 'on' : '' }}">{{ $l }} <span class="n-badge">{{ $by_status[$v] ?? 0 }}</span></a>@endforeach</nav>
    <nav class="seg">@foreach (['all' => ['Tous', 'inbox'], 'client' => ['Clients', 'person'], 'pharmacy' => ['Pharmacies', 'storefront']] as $v => [$l, $i])<a href="{{ $url(['origin' => $v === 'all' ? null : $v, 't' => null]) }}" class="{{ $filters['origin'] === $v ? 'on' : '' }}"><span class="ms" style="font-size:17px">{{ $i }}</span>{{ $l }}</a>@endforeach</nav>
    <a class="btn btn-ghost {{ $mine ? 'on' : '' }}" style="{{ $mine ? 'background:#E3F2EE;border-color:#0B7A68' : '' }}" href="{{ $url(['mine' => $mine ? null : 1, 't' => null]) }}"><span class="ms">assignment_ind</span>Assignés à moi</a>
</div>

<div class="tk-layout">
    <div class="card tk-list">
        @forelse ($data as $x)
            @php $on = $t && $t['ref'] === $x['ref']; @endphp
            <a class="tk-item {{ $on ? 'on' : '' }}" href="{{ $url(['t' => $x['ref'], 'page' => request('page')]) }}" @if ($on) aria-current="true" @endif>
                <span class="tk-top"><span><span class="ms">{{ $x['origin'] === 'client' ? 'person' : 'storefront' }}</span><b>{{ $x['requester']['name'] ?: '—' }}</b></span><span class="faint">{{ $ago($x['created_at']) }}</span></span>
                <span class="tk-subj">{{ $x['subject'] }}</span>
                <span class="tk-tags">
                    <span class="pill pill-{{ $states[$x['status']][1] }}">{{ $states[$x['status']][0] }}</span>
                    <span class="pill pill-mute">{{ $cats[$x['category']] ?? $x['category'] }}</span>
                    @if ($x['priority'] === 'haute')<span class="pill pill-bad">Priorité haute</span>@endif
                    <span style="flex:1"></span>
                    @if ($x['status'] !== 'closed')<span class="{{ $x['assignee'] ? 'faint' : 'tk-unassigned' }}" style="font-size:11.5px">{{ $x['assignee']['name'] ?? 'Non assigné' }}</span>@endif
                </span>
            </a>
        @empty
            <div class="tbl-empty" style="padding:30px 16px">Aucun ticket ne correspond.</div>
        @endforelse
        @include('partials.pager')
    </div>

    @if ($t)
    @php
        $open = $t['status'] !== 'closed';
        $req = $t['requester'];
        $mineT = ($t['assignee']['id'] ?? null) === $admin->id;
    @endphp
    <div class="card tk-detail">
        <div class="tk-head">
            <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
                <span style="display:flex;flex-direction:column;gap:4px"><span style="font:600 11.5px var(--rp-font);color:#0B7A68">{{ $t['ref'] }} · {{ $cats[$t['category']] ?? $t['category'] }}</span><b style="font:600 19px var(--rp-font);color:#0A4A40">{{ $t['subject'] }}</b></span>
                <span class="pill pill-{{ $states[$t['status']][1] }}">{{ $states[$t['status']][0] }}</span>
            </div>
            <div class="tk-facts">
                <span><span class="ms">{{ $t['origin'] === 'client' ? 'person' : 'storefront' }}</span><span><small>{{ $t['origin'] === 'client' ? 'Client' : 'Pharmacie' }}</small>{{ $req['name'] ?: '—' }}</span></span>
                <span><span class="ms">badge</span><span><small>Identifiant</small><span>@if ($t['origin'] === 'client' && $admin->canRead('clients') && $req['id'])<a href="{{ route('admin.clients.show', $req['id']) }}">{{ $req['id'] }}</a>@elseif ($t['origin'] === 'pharmacy' && $admin->canRead('pharmas') && $req['id'])<a href="{{ route('admin.pharmacies.show', $req['id']) }}">{{ $req['id'] }}</a>@else{{ $req['id'] ?? '—' }}@endif{{ $req['phone'] ? ' · '.tel($req['phone']) : '' }}</span></span></span>
                <span><span class="ms">link</span><span><small>Élément lié</small>@if ($t['linked_ref'] && $admin->canRead('searches') && str_starts_with($t['linked_ref'], 'RQ-'))<a href="{{ route('admin.searches.show', $t['linked_ref']) }}">Recherche {{ $t['linked_ref'] }}</a>@else{{ $t['linked_ref'] ?? '—' }}@endif</span></span>
                <span><span class="ms">schedule</span><span><small>Ouvert le</small>{{ fdate($t['created_at'], 'DD MMM · HH:mm') }}</span></span>
                <span><span class="ms" style="{{ $t['priority'] === 'haute' ? 'color:#A8322A' : '' }}">priority_high</span><span><small>Priorité</small>
                    @if ($open && $canWrite)
                        <form method="POST" action="{{ route('admin.tickets.priority', $t['ref']) }}">@csrf<select class="bare-select" name="priority" data-autosubmit aria-label="Priorité">@foreach ($options['priorities'] as $p)<option value="{{ $p }}" @selected($t['priority'] === $p)>{{ ucfirst($p) }}</option>@endforeach</select></form>
                    @else{{ ucfirst($t['priority']) }}@endif</span></span>
                <span><span class="ms">assignment_ind</span><span><small>Assigné à</small>{{ $t['assignee']['name'] ?? 'Non assigné' }}</span></span>
            </div>
            @if ($open && $canWrite)
            <div class="tk-actions">
                @if (! $mineT)<form method="POST" action="{{ route('admin.tickets.take', $t['ref']) }}">@csrf<button class="btn"><span class="ms">front_hand</span>Prendre en charge</button></form>@endif
                <form method="POST" action="{{ route('admin.tickets.assign', $t['ref']) }}" class="sel-box">@csrf<span class="ms">assignment_ind</span><span class="muted">Assigné à</span>
                    <select name="admin_id" data-autosubmit aria-label="Assigné à"><option value="">Non assigné</option>@foreach ($options['assignees'] as $a)<option value="{{ $a['id'] }}" @selected(($t['assignee']['id'] ?? null) === $a['id'])>{{ $a['name'] }}</option>@endforeach</select></form>
                <form method="POST" action="{{ route('admin.tickets.status', $t['ref']) }}" class="sel-box">@csrf<span class="ms">flag</span><span class="muted">Statut</span>
                    <select name="status" data-autosubmit aria-label="Statut">@foreach (collect($options['statuses'])->except('closed') as $k => $l)<option value="{{ $k }}" @selected($t['status'] === $k)>{{ $l }}</option>@endforeach</select></form>
            </div>
            <div class="tk-actions" style="justify-content:space-between">
                <span>@if ($t['recredit_amount'] ?? null)<form method="POST" action="{{ route('admin.tickets.recredit', $t['ref']) }}" data-confirm="Recréditer {{ $t['recredit_amount'] }} F au patient pour la recherche {{ $t['linked_ref'] }} ?">@csrf<button class="btn btn-warn"><span class="ms">replay</span>Recréditer {{ fcfa($t['recredit_amount']) }}</button></form>@endif</span>
                <button type="button" class="btn btn-ghost" style="border-color:#0A4A40" data-open="#tk-close"><span class="ms">task_alt</span>Clôturer</button>
            </div>
            @elseif (! $open)
            <div class="note mute"><span class="ms">lock</span><span>Ticket clôturé le {{ fdate($t['closed_at'], 'DD MMM · HH:mm') }} · {{ $t['close_reason'] }}</span>
                @if ($canWrite)<form method="POST" action="{{ route('admin.tickets.reopen', $t['ref']) }}" style="margin-left:auto">@csrf<button class="btn btn-ghost btn-sm">Rouvrir</button></form>@endif</div>
            @endif
        </div>
        <div class="tk-thread">
            @foreach ($t['messages'] as $m)
                @if ($m['kind'] === 'system')
                    <div class="tk-sys">{{ $m['body'] }} · {{ fdate($m['sent_at'], 'DD MMM · HH:mm') }}</div>
                @else
                    <div class="tk-msg {{ $m['kind'] }}">
                        <span class="tk-meta">@if ($m['kind'] === 'note')<span class="ms">lock</span>Note interne · @endif{{ $m['kind'] === 'requester' ? ($req['name'] ?: 'Demandeur') : $m['admin'] }} · {{ fdate($m['sent_at'], 'DD MMM · HH:mm') }}</span>
                        <div>{{ $m['body'] }}</div>
                    </div>
                @endif
            @endforeach
        </div>
        @if ($open && $canWrite)
        <form method="POST" action="{{ route('admin.tickets.reply', $t['ref']) }}" class="tk-reply" data-reply>
            @csrf
            <nav class="seg seg-sm">
                <label class="{{ old('internal') ? '' : 'on' }}"><input type="radio" name="internal" value="0" @checked(! old('internal'))><span class="ms">reply</span>Réponse</label>
                <label class="{{ old('internal') ? 'on' : '' }}"><input type="radio" name="internal" value="1" @checked(old('internal'))><span class="ms">lock</span>Note interne</label>
            </nav>
            <textarea class="input" name="body" rows="3" required maxlength="4000" placeholder="Répondre à {{ $req['name'] ?: 'au demandeur' }}…" data-ph-reply="Répondre à {{ $req['name'] ?: 'au demandeur' }}…" data-ph-note="Note visible par l’équipe seulement…" aria-label="Message">{{ old('body') }}</textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                <span class="faint" style="font-size:12px" data-reply-hint>Le demandeur est notifié dans son application. Ctrl + Entrée pour envoyer.</span>
                <button class="btn"><span class="ms">send</span>Envoyer</button>
            </div>
        </form>
        @endif
    </div>
    @endif
</div>
@endsection
@push('overlays')
@if ($t && $t['status'] !== 'closed' && $canWrite)
<div id="tk-close" data-overlay hidden>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.tickets.close', $t['ref']) }}">@csrf
        <div class="modal-h"><div><b>Clôturer le ticket {{ $t['ref'] }}</b><span class="muted" style="font-size:12.5px">{{ $t['subject'] }}</span></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <label class="field">Motif<select class="input" name="reason" required>@foreach ($options['close_reasons'] as $r)<option>{{ $r }}</option>@endforeach</select></label>
        <label class="field">Message final au demandeur (facultatif)<textarea class="input" name="message" rows="3" maxlength="2000"></textarea></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn"><span class="ms">task_alt</span>Clôturer</button></div>
    </form>
</div>
@endif
@endpush
