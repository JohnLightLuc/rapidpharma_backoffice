@extends('layouts.app')
@section('section', 'Support & qualité · Tickets')
@section('title', $t->ref.' · '.$t->subject)
@section('content')
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;gap:14px">
        <div class="thread">
            @foreach ($t->messages as $m)
                @if ($m->kind === 'system')
                    <div class="msg sys">{{ $m->body }} · {{ $m->created_at->format('d/m H:i') }}</div>
                @else
                    <div style="display:flex;flex-direction:column;gap:3px;align-items:{{ $m->kind === 'requester' ? 'flex-start' : 'flex-end' }}">
                        <span class="msg-meta">@if ($m->kind === 'note')<span class="ms" style="font-size:13px">lock</span> Note interne · @endif{{ $m->admin->name ?? 'Demandeur' }} · {{ $m->created_at->format('d/m H:i') }}</span>
                        <div class="msg {{ $m->kind === 'admin' ? 'admin' : ($m->kind === 'note' ? 'note' : '') }}">{{ $m->body }}</div>
                    </div>
                @endif
            @endforeach
        </div>
        @if ($t->isOpen() && $canWrite)
        <form method="POST" action="{{ route('admin.tickets.reply', $t) }}" style="display:flex;flex-direction:column;gap:10px">
            @csrf
            <textarea class="input" name="body" required placeholder="Votre réponse…"></textarea>
            <div class="actions" style="justify-content:space-between;align-items:center">
                <label><input type="checkbox" name="internal" value="1"> Note interne (invisible pour le demandeur)</label>
                <button class="btn btn-primary"><span class="ms">send</span>Envoyer</button>
            </div>
        </form>
        @elseif (! $t->isOpen())
            <div class="actions" style="align-items:center"><span class="ms">lock</span>Ticket clôturé · {{ $t->close_reason }}
                @if ($canWrite)<form method="POST" action="{{ route('admin.tickets.reopen', $t) }}">@csrf<button class="btn btn-outline">Rouvrir</button></form>@endif
            </div>
        @endif
    </div>
    <aside class="card" style="display:flex;flex-direction:column;gap:12px">
        <div>@include('partials.status', ['status' => $t->status])</div>
        <div><small style="color:var(--rp-muted)">{{ $t->origin === 'client' ? 'Client' : 'Pharmacie' }}</small><br><b>{{ $requester->name ?? ($requester->prenoms.' '.$requester->nom) }}</b><br><small>{{ $requester->public_id ?? $requester->code }}</small></div>
        <div><small style="color:var(--rp-muted)">Élément lié</small><br>{{ $t->linked_ref ?? '—' }}</div>
        <div><small style="color:var(--rp-muted)">Ouvert le</small><br>{{ $t->created_at->format('d/m/Y H:i') }}</div>
        @if ($t->isOpen() && $canWrite)
            @if ($t->assigned_to !== auth('admin')->id())
                <form method="POST" action="{{ route('admin.tickets.take', $t) }}">@csrf<button class="btn btn-primary" style="width:100%;justify-content:center"><span class="ms">front_hand</span>Prendre en charge</button></form>
            @endif
            <form method="POST" action="{{ route('admin.tickets.assign', $t) }}" class="field">@csrf
                <label>Assigné à</label>
                <select class="input" name="admin_id" onchange="this.form.submit()"><option value="">Non assigné</option>@foreach ($admins as $a)<option value="{{ $a->id }}" @selected($t->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach</select>
            </form>
            <form method="POST" action="{{ route('admin.tickets.status', $t) }}" class="field">@csrf
                <label>Statut</label>
                <select class="input" name="status" onchange="this.form.submit()">@foreach (['new' => 'Nouveau', 'in_progress' => 'En cours', 'waiting' => 'En attente du demandeur', 'solved' => 'Résolu'] as $k => $l)<option value="{{ $k }}" @selected($t->status === $k)>{{ $l }}</option>@endforeach</select>
            </form>
            @if ($t->category === 'recredit')
                <form method="POST" action="{{ route('admin.tickets.recredit', $t) }}">@csrf<button class="btn btn-outline" style="width:100%;justify-content:center"><span class="ms">replay</span>Recréditer {{ config('rapidpharma.search_price') }} F</button></form>
            @endif
            <form method="POST" action="{{ route('admin.tickets.close', $t) }}" class="field" style="border-top:1px solid var(--rp-line);padding-top:12px">@csrf
                <label>Clôturer · motif</label>
                <select class="input" name="reason">@foreach (\App\Models\Ticket::CLOSE_REASONS as $r)<option>{{ $r }}</option>@endforeach</select>
                <textarea class="input" name="message" placeholder="Message final au demandeur (facultatif)"></textarea>
                <button class="btn btn-outline" style="border-color:var(--rp-green-900)"><span class="ms">task_alt</span>Clôturer le ticket</button>
            </form>
        @endif
    </aside>
</div>
@endsection
