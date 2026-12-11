@extends('layouts.app')
@section('section', 'Officines · Inscriptions')
@section('title', $p['name'])
@php
$labels = ['autorisation' => "Autorisation d'exploitation", 'carte_ordre' => "Carte de l'Ordre du titulaire", 'facade' => 'Photo de la façade'];
$open = in_array($p['status'], ['pending', 'more'], true);
$ready = collect($p['documents'])->where('check', 'ok')->count() === count($labels);
@endphp
@section('content')
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    <div><small>Dossier</small><br><b>{{ $p['code'] }}</b> @include('partials.status', ['status' => $p['status']])<br>Reçu le @jour($p['submitted_at'])@if ($p['validated_at']) · validé le @jour($p['validated_at'])@endif</div>
    <div><small>Titulaire</small><br><b>{{ $p['titulaire'] }}</b> · {{ $p['titulaire_ordre'] }}<br>{{ collect([$p['titulaire_phone'], $p['titulaire_email']])->filter()->join(' · ') ?: '—' }}</div>
    <div><small>N° d'autorisation</small><br>{{ $p['agrement'] }}</div>
    <div><small>Adresse</small><br>{{ collect([$p['address'], $p['quartier'], $p['commune'], $p['ville']])->filter()->join(', ') }}<br><a href="https://www.openstreetmap.org/?mlat={{ $p['lat'] }}&amp;mlon={{ $p['lng'] }}#map=18/{{ $p['lat'] }}/{{ $p['lng'] }}" target="_blank" rel="noopener noreferrer">Voir sur la carte</a></div>
    <div><small>Contact de l'officine</small><br>{{ collect([$p['phone'], $p['email']])->filter()->join(' · ') ?: '—' }}</div>
</div>
@if ($p['review_note'])
<div class="card"><small>Dernier motif transmis à la pharmacie</small><br>{{ $p['review_note'] }}</div>
@endif
@if ($p['same_agrement'])
<div class="flash err">Même numéro d'autorisation que : {{ collect($p['same_agrement'])->map(fn ($x) => $x['name'].' ('.$x['code'].')')->join(', ') }}.</div>
@endif
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Pièces</h2>
    <table class="table">
        @forelse ($p['documents'] as $d)
            <tr>
                <td>{{ $labels[$d['type']] ?? $d['type'] }}</td>
                <td><a href="{{ route('admin.kyc.document', [$p['code'], $d['type']]) }}" target="_blank" rel="noopener noreferrer">Ouvrir</a></td>
                <td><span class="pill pill-{{ ['ok' => 'ok', 'ko' => 'ko', 'pending' => 'warn'][$d['check']] }}">{{ ['ok' => 'Conforme', 'ko' => 'Non conforme', 'pending' => 'À vérifier'][$d['check']] }}</span></td>
                @if ($canWrite && $p['status'] === 'pending')
                <td>
                    <form class="actions" method="POST" action="{{ route('admin.kyc.check', [$p['code'], $d['type']]) }}">@csrf
                        @if ($d['check'] !== 'ok')<button class="btn btn-outline" name="check" value="ok">Conforme</button>@endif
                        @if ($d['check'] !== 'ko')<button class="btn btn-danger" name="check" value="ko">Non conforme</button>@endif
                    </form>
                </td>
                @endif
            </tr>
        @empty
            <tr><td style="color:var(--rp-muted)">Aucune pièce reçue.</td></tr>
        @endforelse
    </table>
    @if ($p['status'] === 'more')<p style="margin:12px 0 0;color:var(--rp-muted)">Un complément est attendu. Les pièces se vérifient quand la pharmacie a renvoyé son dossier.</p>@endif
</div>
@if ($canWrite && $p['status'] !== 'active')
<form class="card" method="POST" action="{{ route('admin.kyc.decide', $p['code']) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
    <div class="field"><label for="reason">Motif (obligatoire pour un complément ou un refus, il sera lu par la pharmacie)</label><textarea class="input" id="reason" name="reason" maxlength="500">{{ old('reason') }}</textarea></div>
    <div class="actions">
        @if ($open)<button name="decision" value="approve" class="btn btn-primary" @disabled(! $ready)>Valider l'officine</button>@endif
        <button name="decision" value="more" class="btn btn-outline">{{ $open ? 'Demander un complément' : 'Rouvrir en demandant un complément' }}</button>
        @if ($open)<button name="decision" value="reject" class="btn btn-danger" onclick="return confirm('Refuser ce dossier ?')">Refuser</button>@endif
    </div>
    @if ($open && ! $ready)<small style="color:var(--rp-muted)">La validation est possible quand les trois pièces sont conformes.</small>@endif
</form>
@elseif ($p['status'] === 'active' && auth('admin')->user()->canRead('pharmas'))
<div><a class="btn btn-outline" href="{{ route('admin.pharmacies.show', $p['code']) }}">Voir la fiche de la pharmacie</a></div>
@endif
@endsection
