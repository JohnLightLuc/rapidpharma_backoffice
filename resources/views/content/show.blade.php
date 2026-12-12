@extends('layouts.app')
@section('section', 'Support & qualité · Modération')
@section('title', $a['title'])
@section('content')
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <article class="card" style="display:flex;flex-direction:column;gap:12px">
        @if ($a['cover_url'])<img src="{{ $a['cover_url'] }}" alt="" style="width:100%;max-height:320px;object-fit:cover;border-radius:14px">@endif
        <small style="color:var(--rp-muted)">{{ ucfirst($a['type']) }}@if ($a['theme']) · {{ $a['theme'] }}@endif · {{ $a['minutes'] }} min de lecture · par {{ $a['author'] ?? $a['pharmacy']['name'] }}</small>
        <div style="white-space:pre-line">{{ $a['body'] }}</div>
    </article>
    <aside class="card" style="display:flex;flex-direction:column;gap:12px">
        <div>@include('partials.status', ['status' => $a['status']])</div>
        <div><small style="color:var(--rp-muted)">Pharmacie</small><br>@if (auth('admin')->user()->canRead('pharmas'))<a href="{{ route('admin.pharmacies.show', $a['pharmacy']['code']) }}">{{ $a['pharmacy']['name'] }}</a>@else{{ $a['pharmacy']['name'] }}@endif</div>
        <div><small style="color:var(--rp-muted)">Modifié le · publié le</small><br>@jourheure($a['updated_at']) · @jourheure($a['published_at'])</div>
        <div><small style="color:var(--rp-muted)">Lectures · j'aime · partages · signalements</small><br>{{ $a['views'] }} · {{ $a['likes'] }} · {{ $a['shares'] }} · {{ $a['reports'] }}</div>
        @if ($canWrite)
            @if ($a['status'] !== 'published')
                <form method="POST" action="{{ route('admin.content.decide', $a['id']) }}">@csrf
                    <input type="hidden" name="updated_at" value="{{ $a['updated_at'] }}">
                    <button name="decision" value="publish" class="btn btn-primary" style="width:100%;justify-content:center"><span class="ms">check</span>Publier</button>
                </form>
            @endif
            @if ($a['status'] !== 'removed')
                <form method="POST" action="{{ route('admin.content.decide', $a['id']) }}" class="field" style="border-top:1px solid var(--rp-line);padding-top:12px">@csrf
                    <input type="hidden" name="updated_at" value="{{ $a['updated_at'] }}">
                    <label for="reason">Motif du retrait (envoyé à la pharmacie)</label>
                    <textarea class="input" id="reason" name="reason" maxlength="500" required>{{ old('reason') }}</textarea>
                    <button name="decision" value="remove" class="btn btn-danger">Retirer</button>
                </form>
            @endif
        @endif
    </aside>
</div>
@endsection
