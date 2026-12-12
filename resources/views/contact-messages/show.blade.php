@extends('layouts.app')
@section('section', 'Support & qualité · Messages du site')
@section('title', $m['ref'].' · '.$m['name'])
@section('content')
<div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;gap:14px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
            <span><small style="color:var(--rp-muted)">Reçu le</small> @jourheure($m['created_at'])</span>
            @include('partials.status', ['status' => $m['status']])
        </div>
        <div class="msg" style="white-space:pre-line;max-width:none">{{ $m['message'] }}</div>
        <div class="actions">
            @if ($m['contact_type'] === 'email')
                <a class="btn btn-primary" href="mailto:{{ $m['contact'] }}?subject={{ rawurlencode('RapidPharma · votre message '.$m['ref']) }}"><span class="ms">mail</span>Répondre par e-mail</a>
            @else
                <a class="btn btn-primary" href="tel:{{ preg_replace('/[^\d+]/', '', $m['contact']) }}"><span class="ms">call</span>Appeler le {{ $m['contact'] }}</a>
            @endif
        </div>
        <small style="color:var(--rp-muted)">Le visiteur n'a pas de compte : la réponse se fait par téléphone ou par e-mail. La note reste interne.</small>
    </div>
    <aside class="card" style="display:flex;flex-direction:column;gap:12px">
        <div><small style="color:var(--rp-muted)">Visiteur</small><br><b>{{ $m['name'] }}</b><br><small>{{ $m['contact'] }} · {{ $options['profiles'][$m['profile']] ?? 'Profil non précisé' }}</small></div>
        @if ($m['handled_at'])<div><small style="color:var(--rp-muted)">Traité le</small><br>@jourheure($m['handled_at'])</div>@endif
        @if ($canWrite)
            @if (($m['assignee']['id'] ?? null) !== auth('admin')->id())
                <form method="POST" action="{{ route('admin.contact-messages.take', $m['ref']) }}">@csrf<button class="btn btn-primary" style="width:100%;justify-content:center"><span class="ms">front_hand</span>Prendre en charge</button></form>
            @endif
            <form method="POST" action="{{ route('admin.contact-messages.update', $m['ref']) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
                <div class="field">
                    <label for="admin_id">Assigné à</label>
                    <select class="input" id="admin_id" name="admin_id"><option value="">Non assigné</option>@foreach ($options['assignees'] as $a)<option value="{{ $a['id'] }}" @selected(($m['assignee']['id'] ?? null) === $a['id'])>{{ $a['name'] }}</option>@endforeach</select>
                </div>
                <div class="field">
                    <label for="m-status">Statut</label>
                    <select class="input" id="m-status" name="status">@foreach ($options['statuses'] as $k => $l)<option value="{{ $k }}" @selected($m['status'] === $k)>{{ $l }}</option>@endforeach</select>
                </div>
                <div class="field">
                    <label for="note">Note interne</label>
                    <textarea class="input" id="note" name="note" maxlength="3000" placeholder="Ce qui a été fait, à qui transmettre…">{{ old('note', $m['note']) }}</textarea>
                </div>
                <button class="btn btn-outline"><span class="ms">save</span>Enregistrer</button>
            </form>
        @else
            <div><small style="color:var(--rp-muted)">Assigné à</small><br>{{ $m['assignee']['name'] ?? 'Non assigné' }}</div>
            @if ($m['note'])<div><small style="color:var(--rp-muted)">Note interne</small><br><span style="white-space:pre-line">{{ $m['note'] }}</span></div>@endif
        @endif
    </aside>
</div>
@endsection
