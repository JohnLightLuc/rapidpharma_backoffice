@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Validation des officines (KYC)')
@section('intro', 'Vérifiez chaque inscription par rapprochement avec la liste officielle des officines et contrôle des pièces, puis validez, demandez un complément ou rejetez.')
@section('search', 'Filtrer les dossiers : nom, code, autorisation, titulaire…')
@section('actions')@if ($canWrite)<button type="button" class="btn btn-ghost" data-open="#official-import"><span class="ms">upload_file</span>Importer la liste officielle</button>@endif @endsection
@php
    $tabs = ['pending' => 'À examiner', 'more' => 'Complément demandé', 'active' => 'Validé', 'rejected' => 'Rejeté'];
    $pill = ['pending' => ['À examiner', 'warn'], 'more' => ['Complément demandé', 'info'], 'active' => ['Validée', 'ok'], 'rejected' => ['Rejetée', 'bad']];
    // Pièces dans l'ordre du contrôle ; l'identité et le RCCM sont facultatifs à l'inscription.
    $docs = ['identite' => ['badge', "Pièce d'identité du titulaire", false], 'carte_ordre' => ['workspace_premium', "Inscription au tableau de l'Ordre", true], 'autorisation' => ['gavel', "Autorisation d'ouverture (MSHP)", true],
        'rccm' => ['domain', 'Registre du commerce (RCCM)', false], 'facade' => ['storefront', 'Photo de la façade', true]];
    $waiting = ($counts['pending'] ?? 0) + ($counts['more'] ?? 0);
@endphp
@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:16px;align-items:start" class="kyc">
    <div class="card card-flush" style="grid-column:span 1">
        <div style="padding:14px 14px 10px;border-bottom:1px solid #EEF2F1;display:flex;flex-direction:column;gap:8px">
            <span style="font:600 14px Poppins;color:#0A4A40;padding:0 2px">Dossiers d'inscription</span>
            @include('partials.filters', ['tabs' => $tabs, 'counts' => $counts, 'status' => $status])
            <span style="font:500 11.5px Poppins;color:#7A8A8E;padding:0 2px">{{ $meta['total'] }} dossier{{ $meta['total'] > 1 ? 's' : '' }} · {{ $waiting }} en attente au total</span>
        </div>
        <div style="max-height:690px;overflow-y:auto;overscroll-behavior:contain;padding:10px;display:flex;flex-direction:column;gap:6px">
            @forelse ($data as $x)
                @php $on = $p && $p['code'] === $x['code']; @endphp
                <a href="{{ route('admin.kyc.show', $x['code']) }}" class="kyc-item {{ $on ? 'on' : '' }}">
                    <span><b>{{ $x['name'] }}</b><span class="pill pill-{{ $pill[$x['status']][1] }}" style="height:20px;padding:0 8px;font-size:10px">{{ $pill[$x['status']][0] }}</span></span>
                    <small>{{ $x['code'] }} · {{ $x['quartier'] ?? $x['commune'] }} · {{ fdate($x['submitted_at'], 'DD MMM YYYY') }}</small>
                </a>
            @empty
                <div style="padding:28px 10px;text-align:center;font:400 12.5px Poppins;color:#55676C">Aucun dossier dans cette catégorie.</div>
            @endforelse
        </div>
        @include('partials.pager')
    </div>

    @if (! $p)
        <div class="card" style="grid-column:span 2;padding:48px 24px;align-items:center;text-align:center;gap:10px"><span class="ms" style="font-size:40px;color:#9FB0AC">inventory</span><b style="font:600 15px Poppins">Rien à afficher</b><span class="muted">Choisissez une autre catégorie de dossiers.</span></div>
    @else
    @php
        $open = in_array($p['status'], ['pending', 'more'], true);
        $byType = collect($p['documents'])->keyBy('type');
        $ok = $byType->where('check', 'ok')->count();
        $ko = $byType->where('check', 'ko')->count();
        $expected = collect($docs)->filter(fn ($d, $t) => $d[2] || $byType->has($t))->count(); // obligatoires, et facultatives envoyées ou demandées
        $ready = $ok === $expected;
        $dup = $p['same_agrement'];
        $official = $p['official'] ?? null;
        $listSize = $p['official_list_size'] ?? 0;
    @endphp
    <div class="card" style="grid-column:span 2;padding:22px;gap:18px">
        <div class="row" style="align-items:flex-start;gap:14px"><div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:4px"><span style="font:600 20px Poppins;color:#0A4A40">{{ $p['name'] }}</span><span class="muted" style="font-size:13px">Dossier {{ $p['code'] }} · {{ collect([$p['quartier'], $p['commune']])->filter()->join(', ') }}</span></div><span class="pill pill-{{ $pill[$p['status']][1] }}" style="height:auto;padding:5px 12px;font-size:12px">{{ $pill[$p['status']][0] }}</span></div>

        @if ($dup)
            <div class="kyc-match bad"><span class="ms">gpp_bad</span><span><b>Numéro d'autorisation déjà utilisé</b><span>{{ $p['agrement'] }} figure aussi sur : {{ collect($dup)->map(fn ($x) => $x['name'].' ('.$x['code'].')')->join(', ') }}. Vérifiez auprès du titulaire avant de valider.</span></span></div>
        @endif
        @if (! $listSize)
            <div class="kyc-match warn"><span class="ms">playlist_remove</span><span><b>Liste officielle non importée</b><span>Importez la liste des officines autorisées pour rapprocher automatiquement l'autorisation {{ $p['agrement'] ?: '' }}.</span></span></div>
        @elseif ($official)
            @php $sameName = mb_strtolower(trim($official['name'])) === mb_strtolower(trim($p['name'])); @endphp
            <div class="kyc-match {{ $sameName ? '' : 'warn' }}"><span class="ms">fact_check</span><span><b>{{ $sameName ? 'Présente dans la liste officielle' : 'Autorisation trouvée, sous un autre nom' }}</b><span>{{ $official['agrement'] }} · {{ $official['name'] }}{{ $official['commune'] ? ' · '.$official['commune'] : '' }}{{ $official['quartier'] ? ', '.$official['quartier'] : '' }}{{ $official['titulaire'] ? ' · '.$official['titulaire'] : '' }}@unless ($dup) · aucune autre officine du réseau n'utilise ce numéro.@endunless</span></span></div>
        @else
            <div class="kyc-match bad"><span class="ms">gpp_bad</span><span><b>Absente de la liste officielle</b><span>L'autorisation {{ $p['agrement'] ?: 'non renseignée' }} ne figure pas parmi les {{ number_format($listSize, 0, ',', ' ') }} officines de la liste. Vérifiez le numéro auprès du titulaire.</span></span></div>
        @endif

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px 18px">
            @foreach ([['Titulaire', $p['titulaire']], ["N° d'inscription à l'Ordre", $p['titulaire_ordre'] ?: '—'], ["Autorisation d'ouverture", $p['agrement'] ?: 'Non renseigné'], ['RCCM', $p['rccm'] ?? null ?: 'Non renseigné'], ['Téléphone', $p['titulaire_phone'] ?? $p['phone'] ?? '—'], ['E-mail', $p['titulaire_email'] ?? $p['email'] ?? '—'], ['Horaires déclarés', horaires($p['hours'] ?? null)], ['Localisation', collect([$p['address'], $p['quartier']])->filter()->join(' · ') ?: '—']] as [$k, $v])
                <div class="kfield"><span>{{ $k }}</span><b>{{ $v }}</b></div>
            @endforeach
            <div class="kfield"><span>Carte</span><b><a href="https://www.openstreetmap.org/?mlat={{ $p['lat'] }}&amp;mlon={{ $p['lng'] }}#map=18/{{ $p['lat'] }}/{{ $p['lng'] }}" target="_blank" rel="noopener noreferrer">Voir l'emplacement</a></b></div>
        </div>

        <div style="display:flex;flex-direction:column;gap:8px">
            <span style="font:600 14px Poppins">Pièces de vérification <span style="font-weight:400;color:#55676C">· {{ $ok }} validée{{ $ok > 1 ? 's' : '' }} sur {{ $expected }}</span></span>
            @foreach ($docs as $type => [$icon, $label, $required])
                @php
                    $d = $byType->get($type);
                    $sent = $d && $d['url'];
                    $state = ! $d ? ($required ? 'Manquante · à demander au titulaire' : 'Non envoyée')
                        : (! $sent ? 'Demandée au titulaire'
                        : match ($d['check']) { 'ok' => 'Validée · '.$d['name'], 'ko' => 'Non conforme · '.$d['name'],
                            default => 'Téléversée'.($d['uploaded_at'] ? ' le '.fdate($d['uploaded_at'], 'D MMM') : '').' · '.$d['name'].(taille($d['size'] ?? null) ? ' · '.taille($d['size']) : '') });
                    $color = ! $d ? ($required ? '#A8322A' : '#7A8A8E') : (($d['check'] === 'ko' || ! $sent) ? '#A8322A' : ($d['check'] === 'ok' ? '#0A6B5A' : '#55676C'));
                    $edit = $canWrite && $p['status'] === 'pending';
                @endphp
                <div class="kdoc {{ $d['check'] ?? '' }} {{ $d ? '' : 'absent' }}">
                    <a class="kdoc-l" @if ($sent) href="{{ route('admin.kyc.document', [$p['code'], $type]) }}" target="_blank" rel="noopener noreferrer" @endif>
                        <span class="ico ico-xl" style="width:38px;height:38px;border-radius:10px;background:#F2F6F5;color:#0A4A40"><span class="ms" style="font-size:20px">{{ $icon }}</span></span>
                        <span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins;color:#14292F">{{ $label }}@unless ($required) <span style="font-weight:400;color:#7A8A8E">· facultative</span>@endunless</b>
                            <small style="font:400 11.5px Poppins;color:{{ $color }}">{{ $state }}</small>
                            @if ($d && $d['note'])<small style="font:400 11.5px Poppins;color:#A8322A">Motif : {{ $d['note'] }}</small>@endif
                        </span>
                    </a>
                    <div class="actions">
                        @if ($sent)<a class="btn btn-ghost btn-sm" style="border-width:1px;border-color:#E1E8E6" href="{{ route('admin.kyc.document', [$p['code'], $type]) }}" target="_blank" rel="noopener noreferrer"><span class="ms">visibility</span>Ouvrir</a>@endif
                        @if ($edit && $d && $d['check'] !== 'pending')
                            <form method="POST" action="{{ route('admin.kyc.check', [$p['code'], $type]) }}">@csrf
                                @if ($d['check'] === 'ok')
                                    <button class="btn btn-sm" style="background:#E3F4EF;border-color:#E3F4EF;color:#0A6B5A" name="check" value="pending" title="Annuler la validation"><span class="ms">check_circle</span>Validée</button>
                                @elseif ($sent)
                                    <button class="btn btn-ghost btn-sm" name="check" value="pending" title="Annuler le refus"><span class="ms">undo</span>Annuler le refus</button>
                                @endif
                            </form>
                        @endif
                        @if ($edit && ($d['check'] ?? null) === 'pending')
                            <form method="POST" action="{{ route('admin.kyc.check', [$p['code'], $type]) }}">@csrf<button class="btn btn-sm" name="check" value="ok"><span class="ms">verified</span>Valider</button></form>
                        @endif
                        @if ($edit && (($d['check'] ?? null) === 'pending' || ! $d))
                            <details class="kdoc-why">
                                <summary class="btn {{ $d ? 'btn-danger' : 'btn-ghost' }} btn-sm">{{ $d ? 'Refuser' : 'Demander' }}</summary>
                                <form method="POST" action="{{ route('admin.kyc.check', [$p['code'], $type]) }}">@csrf
                                    <input type="hidden" name="check" value="ko">
                                    <textarea class="input" name="note" rows="2" maxlength="300" required placeholder="{{ $d ? 'Ce qui ne va pas, montré au titulaire' : 'Ce que le titulaire doit envoyer' }}"></textarea>
                                    <button class="btn btn-sm {{ $d ? 'btn-danger' : '' }}">{{ $d ? 'Refuser la pièce' : 'Demander la pièce' }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            @endforeach
            @if ($p['status'] === 'more')<span class="small muted">Un complément est attendu : les pièces se vérifient quand le titulaire a renvoyé son dossier.</span>@endif
        </div>

        <div style="display:flex;flex-direction:column;gap:8px">
            <span style="font:600 14px Poppins">Historique du dossier</span>
            @foreach ($p['history'] ?? [] as $t)
                <div style="display:flex;gap:10px;font:400 12.5px Poppins"><span style="width:8px;height:8px;border-radius:4px;background:#0B7A68;margin-top:6px;flex-shrink:0"></span><span style="color:#7A8A8E;width:110px;flex-shrink:0">{{ fdate($t['at'], 'D MMM YYYY') }}</span><span>{{ $t['label'] }}@if ($t['by']) <span class="muted">· {{ $t['by'] }}</span>@endif</span></div>
            @endforeach
        </div>

        @if ($p['status'] === 'active')
            <div class="note ok" style="align-items:center;flex-wrap:wrap"><span class="ms" style="font-size:24px">verified</span><span style="flex:1;min-width:200px;font-size:13px"><b>Officine validée.</b> Elle figure dans la liste des pharmacies et peut remettre des codes de recherche.</span>@if (auth('admin')->user()->canRead('pharmas'))<a class="btn" style="height:40px" href="{{ route('admin.pharmacies.show', $p['code']) }}">Voir dans Pharmacies</a>@endif</div>
        @elseif ($p['review_note'])
            <div class="note {{ $p['status'] === 'rejected' ? 'bad' : 'info' }}"><span class="ms">{{ $p['status'] === 'rejected' ? 'block' : 'forum' }}</span><span><b>{{ $p['status'] === 'rejected' ? 'Motif du rejet' : 'Complément demandé' }} :</b> {{ $p['review_note'] }}</span></div>
        @endif

        @if ($canWrite && $p['status'] !== 'active')
            <form method="POST" action="{{ route('admin.kyc.decide', $p['code']) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
                @if ($ko)<div class="note bad"><span class="ms">report</span><span>{{ $ko }} pièce{{ $ko > 1 ? 's' : '' }} refusée{{ $ko > 1 ? 's' : '' }} ou demandée{{ $ko > 1 ? 's' : '' }}. « Demander un complément » renvoie le dossier au titulaire avec votre message et le motif de chaque pièce.</span></div>@endif
                <label class="field">Message au titulaire (complément ou motif de rejet)<textarea class="input" name="reason" rows="2" maxlength="500" placeholder="ex. La copie de l'autorisation d'ouverture est illisible, merci de la renvoyer.">{{ old('reason') }}</textarea></label>
                <div class="actions" style="justify-content:flex-end">
                    @if ($open)<button name="decision" value="reject" class="btn btn-danger" style="height:44px" onclick="return confirm('Rejeter ce dossier ? Le titulaire est prévenu par SMS.')">Rejeter</button>@endif
                    <button name="decision" value="more" class="btn btn-ghost" style="height:44px">{{ $open ? 'Demander un complément' : 'Rouvrir en demandant un complément' }}</button>
                    @if ($open)<button name="decision" value="approve" class="btn {{ $ready ? '' : 'off' }}" style="height:44px;padding:0 20px" @disabled(! $ready) title="{{ $ready ? '' : 'Validez d\'abord les '.$expected.' pièces' }}"><span class="ms">verified</span>Valider l'officine</button>@endif
                </div>
            </form>
        @endif
    </div>
    @endif
</div>
@endsection
@push('overlays')
@if ($canWrite)
<div id="official-import" data-overlay hidden @error('file') data-show @enderror>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.kyc.official.import') }}" enctype="multipart/form-data">@csrf
        <div class="modal-h"><div><b>Liste officielle des officines</b><small>La liste importée remplace la précédente.</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <div class="note" style="background:#F6F9F8;align-items:center"><span class="ms" style="font-size:22px;color:#0B7A68">table_view</span><span style="flex:1;font-size:12.5px;line-height:1.5">Une ligne par officine autorisée, colonnes <b>Autorisation</b>, <b>Nom</b>, puis <b>Commune</b>, <b>Quartier</b> et <b>Titulaire</b> si vous les avez. Chaque dossier est rapproché par son numéro d'autorisation.</span><a class="btn btn-ghost btn-sm" href="{{ route('admin.kyc.official.template') }}"><span class="ms">download</span>Modèle</a></div>
        <label class="dropzone" style="height:130px;border-width:2px;color:#0A4A40"><span class="ms" style="font-size:32px">upload_file</span><b style="font:600 14px Poppins" data-file-label>Choisir un fichier</b><span class="small muted">Excel (.xlsx) ou CSV</span><input type="file" name="file" accept=".xlsx,.csv" required hidden></label>
        @error('file')<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn">Importer</button></div>
    </form>
</div>
@endif
@endpush
@push('scripts')
<script>
document.querySelectorAll('.dropzone input[type=file]').forEach(i => i.addEventListener('change', () => { i.closest('.dropzone').querySelector('[data-file-label]').textContent = i.files[0]?.name || 'Choisir un fichier'; }));
</script>
@endpush
