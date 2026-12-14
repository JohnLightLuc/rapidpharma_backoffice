@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Modération des contenus')
@section('content')
@php
    $states = ['published' => ['Publié', 'ok'], 'reported' => ['Signalé', 'bad'], 'review' => ['En revue', 'warn'], 'removed' => ['Retiré', 'mute'], 'draft' => ['Brouillon', 'mute']];
@endphp
<div class="card" style="flex-direction:row;align-items:center;gap:14px;flex-wrap:wrap">
    <a class="round" href="{{ route('admin.content.index') }}" aria-label="Retour"><span class="ms">arrow_back</span></a>
    <span class="ico ico-xl"><span class="ms">{{ $a['type'] === 'conseil' ? 'medical_information' : 'tips_and_updates' }}</span></span>
    <span style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:220px">
        <b style="font:600 19px var(--rp-font);color:#0A4A40">{{ $a['title'] }}</b>
        <span class="muted" style="font-size:12.5px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">ART-{{ str_pad($a['id'], 3, '0', STR_PAD_LEFT) }} · {{ $a['pharmacy']['name'] }} · {{ $a['author'] }}<span class="pill pill-info">{{ ucfirst($a['type']) }}</span><span class="pill pill-{{ $states[$a['status']][1] ?? 'mute' }}">{{ $states[$a['status']][0] ?? $a['status'] }}</span></span>
    </span>
    @if ($canWrite)
        @if ($a['status'] !== 'published')
            <form method="POST" action="{{ route('admin.content.decide', $a['id']) }}">@csrf<input type="hidden" name="updated_at" value="{{ $a['updated_at'] }}"><button name="decision" value="publish" class="btn"><span class="ms">check</span>{{ $a['status'] === 'reported' ? 'Maintenir en ligne' : 'Publier' }}</button></form>
        @endif
        @if ($a['status'] !== 'removed')<button type="button" class="btn btn-danger" data-open="#art-remove"><span class="ms">block</span>Retirer</button>@endif
    @endif
</div>
@if ($a['status'] === 'reported')
    <div class="note bad"><span class="ms">flag</span><span>Signalé {{ $a['reports'] }} fois par des patients. Relisez l’article : maintenez-le en ligne ou retirez-le avec un motif envoyé à la pharmacie.</span></div>
@endif
<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
    @foreach ([['visibility', 'Lectures', $a['views']], ['favorite', 'J’aime', $a['likes']], ['share', 'Partages', $a['shares']], ['flag', 'Signalements', $a['reports']]] as [$i, $l, $v])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px var(--rp-font);color:#55676C"><span class="ms" style="font-size:17px;color:#0B7A68">{{ $i }}</span>{{ $l }}</span><span class="kpi-v">{{ fm($v ?? 0) }}</span></div>
    @endforeach
</div>
<div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,340px);gap:16px;align-items:start" class="cols">
    <article class="card" style="gap:12px">
        @if ($a['cover_url'])<img src="{{ $a['cover_url'] }}" alt="" style="width:100%;max-height:320px;object-fit:cover;border-radius:14px">@endif
        <span class="faint" style="font-size:12px">{{ ucfirst($a['type']) }}@if ($a['theme']) · {{ $a['theme'] }}@endif · {{ $a['minutes'] }} min de lecture</span>
        <div style="white-space:pre-line;font:400 14px/1.65 var(--rp-font)">{{ $a['body'] }}</div>
    </article>
    <div class="card">
        <b style="font:600 16px var(--rp-font)">Publication</b>
        <div class="kv-row"><span>Officine</span><b>@if (auth('admin')->user()->canRead('pharmas'))<a href="{{ route('admin.pharmacies.show', $a['pharmacy']['code']) }}">{{ $a['pharmacy']['name'] }}</a>@else{{ $a['pharmacy']['name'] }}@endif</b></div>
        <div class="kv-row"><span>Auteur</span><b>{{ $a['author'] }}</b></div>
        <div class="kv-row"><span>Publié le</span><b>{{ $a['published_at'] ? fdate($a['published_at'], 'DD MMM YYYY') : '—' }}</b></div>
        <div class="kv-row"><span>Modifié le</span><b>{{ fdate($a['updated_at'], 'DD MMM YYYY · HH:mm') }}</b></div>
        <div class="kv-row"><span>Discussions ouvertes</span><b>{{ $a['conversations'] ?? 0 }}</b></div>
    </div>
</div>
@endsection
@push('overlays')
@if ($canWrite && $a['status'] !== 'removed')
<div id="art-remove" data-overlay hidden>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.content.decide', $a['id']) }}">@csrf
        <input type="hidden" name="updated_at" value="{{ $a['updated_at'] }}"><input type="hidden" name="decision" value="remove">
        <div class="modal-h"><div><b>Retirer l’article</b><span class="muted" style="font-size:12.5px">{{ $a['title'] }}</span></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <label class="field">Motif du retrait, envoyé à la pharmacie<textarea class="input" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn btn-danger-solid"><span class="ms">block</span>Retirer l’article</button></div>
    </form>
</div>
@endif
@endpush
