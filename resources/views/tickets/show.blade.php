@extends('layouts.app')
@section('section', 'Support & qualité · Tickets')
@section('title', $t['ref'].' · '.$t['subject'])
@section('content')
@php($open = $t['status'] !== 'closed')
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;gap:14px">
        <div class="thread">
            @foreach ($t['messages'] as $m)
                @if ($m['kind'] === 'system')
                    <div class="msg sys">{{ $m['body'] }} · @jourheure($m['sent_at'])</div>
                @else
                    <div style="display:flex;flex-direction:column;gap:3px;align-items:{{ $m['kind'] === 'requester' ? 'flex-start' : 'flex-end' }}">
                        <span class="msg-meta">@if ($m['kind'] === 'note')<span class="ms" style="font-size:13px">lock</span> Note interne · @endif{{ $m['admin'] ?? 'Demandeur' }} · @jourheure($m['sent_at'])</span>
                        <div class="msg {{ $m['kind'] === 'admin' ? 'admin' : ($m['kind'] === 'note' ? 'note' : '') }}">{{ $m['body'] }}</div>
                    </div>
                @endif
            @endforeach
        </div>
        @if ($open && $canWrite)
        <form method="POST" action="{{ route('admin.tickets.reply', $t['ref']) }}" style="display:flex;flex-direction:column;gap:10px">
            @csrf
            <textarea class="input" name="body" required maxlength="4000" placeholder="Votre réponse…" aria-label="Votre réponse">{{ old('body') }}</textarea>
            <div class="actions" style="justify-content:space-between;align-items:center">
                <label><input type="checkbox" name="internal" value="1"> Note interne (invisible pour le demandeur)</label>
                <button class="btn btn-primary"><span class="ms">send</span>Envoyer</button>
            </div>
        </form>
        @elseif (! $open)
            <div class="actions" style="align-items:center"><span class="ms">lock</span>Ticket clôturé le @jourheure($t['closed_at']) · {{ $t['close_reason'] }}
                @if ($canWrite)<form method="POST" action="{{ route('admin.tickets.reopen', $t['ref']) }}">@csrf<button class="btn btn-outline">Rouvrir</button></form>@endif
            </div>
        @endif
    </div>
    <aside class="card" style="display:flex;flex-direction:column;gap:12px">
        <div>@include('partials.status', ['status' => $t['status']])</div>
        <div><small style="color:var(--rp-muted)">{{ $t['origin'] === 'client' ? 'Patient' : 'Pharmacie' }}</small><br>
            <b>{{ $t['requester']['name'] ?: '—' }}</b><br>
            <small>@if ($t['origin'] === 'client' && auth('admin')->user()->canRead('clients') && $t['requester']['id'])<a href="{{ route('admin.clients.show', $t['requester']['id']) }}">{{ $t['requester']['id'] }}</a>@elseif ($t['origin'] === 'pharmacy' && auth('admin')->user()->canRead('pharmas') && $t['requester']['id'])<a href="{{ route('admin.pharmacies.show', $t['requester']['id']) }}">{{ $t['requester']['id'] }}</a>@else{{ $t['requester']['id'] }}@endif · {{ $t['requester']['phone'] ?? '—' }}</small></div>
        <div><small style="color:var(--rp-muted)">Catégorie · élément lié</small><br>{{ ucfirst($t['category']) }} · @if ($t['linked_ref'] && $t['category'] === 'recredit' && auth('admin')->user()->canRead('searches'))<a href="{{ route('admin.searches.show', $t['linked_ref']) }}">{{ $t['linked_ref'] }}</a>@else{{ $t['linked_ref'] ?? '—' }}@endif</div>
        <div><small style="color:var(--rp-muted)">Ouvert le · première réponse</small><br>@jourheure($t['created_at']) · @jourheure($t['first_response_at'])</div>
        @if ($open && $canWrite)
            @if (($t['assignee']['id'] ?? null) !== auth('admin')->id())
                <form method="POST" action="{{ route('admin.tickets.take', $t['ref']) }}">@csrf<button class="btn btn-primary" style="width:100%;justify-content:center"><span class="ms">front_hand</span>Prendre en charge</button></form>
            @endif
            <form method="POST" action="{{ route('admin.tickets.assign', $t['ref']) }}" class="field">@csrf
                <label for="admin_id">Assigné à</label>
                <select class="input" id="admin_id" name="admin_id" onchange="this.form.submit()"><option value="">Non assigné</option>@foreach ($options['assignees'] as $a)<option value="{{ $a['id'] }}" @selected(($t['assignee']['id'] ?? null) === $a['id'])>{{ $a['name'] }}</option>@endforeach</select>
            </form>
            <form method="POST" action="{{ route('admin.tickets.status', $t['ref']) }}" class="field">@csrf
                <label for="t-status">Statut</label>
                <select class="input" id="t-status" name="status" onchange="this.form.submit()">@foreach (collect($options['statuses'])->except('closed') as $k => $l)<option value="{{ $k }}" @selected($t['status'] === $k)>{{ $l }}</option>@endforeach</select>
            </form>
            <form method="POST" action="{{ route('admin.tickets.priority', $t['ref']) }}" class="field">@csrf
                <label for="priority">Priorité</label>
                <select class="input" id="priority" name="priority" onchange="this.form.submit()">@foreach ($options['priorities'] as $p)<option value="{{ $p }}" @selected($t['priority'] === $p)>{{ ucfirst($p) }}</option>@endforeach</select>
            </form>
            @if ($t['category'] === 'recredit' && $t['origin'] === 'client')
                <form method="POST" action="{{ route('admin.tickets.recredit', $t['ref']) }}" onsubmit="return confirm('Recréditer la recherche {{ $t['linked_ref'] }} ?')">@csrf<button class="btn btn-outline" style="width:100%;justify-content:center"><span class="ms">replay</span>Recréditer la recherche</button></form>
            @endif
            <form method="POST" action="{{ route('admin.tickets.close', $t['ref']) }}" class="field" style="border-top:1px solid var(--rp-line);padding-top:12px">@csrf
                <label for="close-reason">Clôturer · motif</label>
                <select class="input" id="close-reason" name="reason">@foreach ($options['close_reasons'] as $r)<option>{{ $r }}</option>@endforeach</select>
                <textarea class="input" name="message" maxlength="2000" placeholder="Message final au demandeur (facultatif)" aria-label="Message final au demandeur"></textarea>
                <button class="btn btn-outline" style="border-color:var(--rp-green-900)"><span class="ms">task_alt</span>Clôturer le ticket</button>
            </form>
        @endif
    </aside>
</div>
@endsection
