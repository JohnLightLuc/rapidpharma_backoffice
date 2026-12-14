@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Messages du site')
@section('content')
@php
    $states = ['new' => ['Nouveau', 'warn'], 'in_progress' => ['En cours', 'info'], 'done' => ['Traité', 'ok']];
    $mineM = ($m['assignee']['id'] ?? null) === auth('admin')->id();
@endphp
<div class="card" style="flex-direction:row;align-items:center;gap:14px;flex-wrap:wrap">
    <a class="round" href="{{ route('admin.contact-messages.index') }}" aria-label="Retour"><span class="ms">arrow_back</span></a>
    <span class="ico ico-xl"><span class="ms">mail</span></span>
    <span style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:220px">
        <b style="font:600 19px var(--rp-font);color:#0A4A40">{{ $m['name'] }}</b>
        <span class="muted" style="font-size:12.5px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">{{ $m['ref'] }} · reçu le {{ fdate($m['created_at'], 'DD MMM · HH:mm') }}<span class="pill pill-{{ $states[$m['status']][1] ?? 'mute' }}">{{ $states[$m['status']][0] ?? $m['status'] }}</span></span>
    </span>
    @if ($m['contact_type'] === 'email')
        <a class="btn" href="mailto:{{ $m['contact'] }}?subject={{ rawurlencode('RapidPharma · votre message '.$m['ref']) }}"><span class="ms">mail</span>Répondre par e-mail</a>
    @else
        <a class="btn" href="tel:{{ preg_replace('/[^\d+]/', '', $m['contact']) }}"><span class="ms">call</span>Appeler</a>
    @endif
    @if ($canWrite && ! $mineM)<form method="POST" action="{{ route('admin.contact-messages.take', $m['ref']) }}">@csrf<button class="btn btn-ghost"><span class="ms">front_hand</span>Prendre en charge</button></form>@endif
</div>
<div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,360px);gap:16px;align-items:start" class="cols">
    <div class="stack">
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Message</b>
            <div style="white-space:pre-line;font:400 14px/1.6 var(--rp-font);padding:14px;border-radius:12px;background:#FAFCFB;border:1px solid #E1E8E6">{{ $m['message'] }}</div>
            <span class="faint" style="font-size:12px">Le visiteur n’a pas de compte : la réponse se fait par téléphone ou par e-mail. La note reste interne.</span>
        </div>
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Visiteur</b>
            <div class="kv-row"><span>Nom</span><b>{{ $m['name'] }}</b></div>
            <div class="kv-row"><span>{{ $m['contact_type'] === 'email' ? 'E-mail' : 'Téléphone' }}</span><b>{{ $m['contact_type'] === 'email' ? $m['contact'] : tel($m['contact']) }}</b></div>
            <div class="kv-row"><span>Profil</span><b>{{ $options['profiles'][$m['profile']] ?? 'Non précisé' }}</b></div>
            @if ($m['handled_at'])<div class="kv-row"><span>Traité le</span><b>{{ fdate($m['handled_at'], 'DD MMM YYYY · HH:mm') }}</b></div>@endif
        </div>
    </div>
    <div class="card">
        <b style="font:600 16px var(--rp-font)">Suivi</b>
        @if ($canWrite)
        <form method="POST" action="{{ route('admin.contact-messages.update', $m['ref']) }}" class="stack" style="gap:12px">@csrf
            <label class="field">Assigné à<select class="input" name="admin_id"><option value="">Non assigné</option>@foreach ($options['assignees'] as $a)<option value="{{ $a['id'] }}" @selected(($m['assignee']['id'] ?? null) === $a['id'])>{{ $a['name'] }}</option>@endforeach</select></label>
            <label class="field">Statut<select class="input" name="status">@foreach ($options['statuses'] as $k => $l)<option value="{{ $k }}" @selected($m['status'] === $k)>{{ $l }}</option>@endforeach</select></label>
            <label class="field">Note interne<textarea class="input" name="note" rows="4" maxlength="3000" placeholder="Ce qui a été fait, à qui transmettre…">{{ old('note', $m['note']) }}</textarea></label>
            <button class="btn"><span class="ms">check</span>Enregistrer</button>
        </form>
        @else
            <div class="kv-row"><span>Assigné à</span><b>{{ $m['assignee']['name'] ?? 'Non assigné' }}</b></div>
            @if ($m['note'])<div style="white-space:pre-line;font-size:13px">{{ $m['note'] }}</div>@endif
        @endif
    </div>
</div>
@endsection
