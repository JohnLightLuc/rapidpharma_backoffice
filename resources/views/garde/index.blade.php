@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Tour de garde')
@section('intro', 'Chargez le planning du mois dès que l’association le transmet, publiez-le à date et reportez les modifications en cours de mois.')
@section('actions')@if ($canWrite)<a class="btn btn-ghost" href="{{ route('admin.garde.index', ['mois' => $next, 'saisie' => 1]) }}"><span class="ms">edit_calendar</span>Saisie manuelle</a>@endif @endsection
@section('content')
@php
    $tz = config('app.timezone');
    $d = fn ($iso) => \Illuminate\Support\Carbon::parse($iso)->setTimezone($tz);
    $range = function ($w) use ($d) {
        [$a, $b] = [$d($w['starts_at']), $d($w['ends_at'])->subDay()];
        return $a->month === $b->month ? $a->day.' – '.$b->locale('fr')->isoFormat('D MMM') : $a->locale('fr')->isoFormat('D MMM').' – '.$b->locale('fr')->isoFormat('D MMM');
    };
    $count = fn ($m) => collect($m['weeks'])->flatMap(fn ($w) => collect($w['pharmacies'])->pluck('code'))->unique()->count();
    $nextPlan = $months[$next];
    $curPlan = $months[$current];
@endphp

@if ($alert)
<div class="note" style="background:#FDF0DE;padding:14px 16px;border-radius:16px;align-items:center"><span class="ms" style="font-size:24px;color:#9A5300">event_busy</span><span style="font-size:13px;line-height:1.5"><b>Le planning de {{ mb_strtolower($label($next)) }} n'est pas encore publié.</b> {{ $nextPlan['status'] === 'draft' ? 'Un brouillon est prêt : vérifiez-le puis publiez-le.' : 'Dès que l’association le transmet, importez-le ou saisissez-le.' }}</span></div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    @foreach ($months as $m => $plan)
        @php
            $pill = match (true) {
                $m === $previous => $plan['status'] === 'published' ? ['Archivé', 'mute'] : ['Non publié', 'mute'],
                $m === $current => $plan['status'] === 'published' ? ['En vigueur', 'ok'] : ['Non publié', 'bad'],
                default => ['published' => ['Publié', 'ok'], 'draft' => ['Brouillon', 'warn']][$plan['status']] ?? ['Non chargé', 'bad'],
            };
            $sub = $plan['status'] === 'published'
                ? 'Publié le '.fdate($plan['published_at'], 'D MMM').' · '.($m === $previous ? $count($plan).' officines' : count($plan['changes']).' modification'.(count($plan['changes']) > 1 ? 's' : ''))
                : ($plan['status'] === 'draft' ? 'Brouillon · '.$count($plan).' officines' : 'En attente de l’association');
            $on = $m === $selected;
        @endphp
        @if ($m === $previous)
            <div class="month-card"><span class="month-h"><b>{{ $label($m) }}</b><span class="pill pill-{{ $pill[1] }}">{{ $pill[0] }}</span></span><span class="small muted">{{ $sub }}</span></div>
        @else
            <a class="month-card {{ $on ? 'on' : '' }}" href="{{ route('admin.garde.index', ['mois' => $m]) }}"><span class="month-h"><b>{{ $label($m) }}</b><span class="pill pill-{{ $pill[1] }}">{{ $pill[0] }}</span></span><span class="small muted">{{ $sub }}</span></a>
        @endif
    @endforeach
</div>

<div class="grid2" style="align-items:start;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr))">
    <div class="stack">
        <div class="card" style="gap:4px">
            <div class="card-h" style="margin-bottom:6px"><span class="card-t">De garde aujourd'hui</span><span class="small muted">{{ now()->locale('fr')->isoFormat('dddd D MMM') }}@if ($week) · semaine du {{ $range($week) }}@endif</span></div>
            @forelse ($week['pharmacies'] ?? [] as $p)
                <a class="garde-today" href="{{ auth('admin')->user()->canRead('pharmas') ? route('admin.pharmacies.show', $p['code']) : '#' }}">
                    <span class="ico" style="width:36px;height:36px;border-radius:10px"><span class="ms" style="font-size:19px">local_pharmacy</span></span>
                    <span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $p['name'] }}</b><span class="small muted">{{ $p['quartier'] ?? $p['commune'] }}@if ($p['phone']) · {{ tel($p['phone']) }}@endif</span></span>
                    @if ($p['stale'])<span class="pill pill-warn">{{ $p['status'] === 'active' ? 'Sans réponse' : 'Indisponible' }}</span>@else<span class="pill pill-ok">Active</span>@endif
                </a>
            @empty
                <span class="small muted" style="padding:10px 0;border-top:1px solid #EEF2F1">Aucune officine de garde publiée pour aujourd'hui.</span>
            @endforelse
        </div>

        <div class="card" style="gap:14px">
            <span class="card-t">Planning de {{ mb_strtolower($label($next)) }}</span>
            @if ($nextPlan['status'] === null)
                @if ($canWrite)
                <form method="POST" action="{{ route('admin.garde.import', $next) }}" enctype="multipart/form-data">@csrf
                    <label class="dropzone" style="height:140px;border-width:2px;color:#0A4A40"><span class="ms" style="font-size:34px">upload_file</span><b style="font:600 14px Poppins" data-file-label>Importer le fichier de l'association</b><span class="small muted">Excel ou CSV : une ligne par garde, avec la date et le code OFF de l'officine</span><input type="file" name="file" accept=".xlsx,.csv" hidden data-autosubmit></label>
                </form>
                <a class="btn btn-ghost" style="height:44px" href="{{ route('admin.garde.index', ['mois' => $next, 'saisie' => 1]) }}"><span class="ms">edit_calendar</span>Saisir le planning manuellement</a>
                @else
                <span class="small muted">Pas encore chargé.</span>
                @endif
            @elseif ($nextPlan['status'] === 'draft')
                @php $empty = collect($nextPlan['weeks'])->filter(fn ($w) => ! $w['pharmacies'])->count(); @endphp
                <div class="note" style="background:{{ $empty ? '#FDF0DE' : '#E3F4EF' }}"><span class="ms" style="color:{{ $empty ? '#9A5300' : '#0A6B5A' }}">{{ $empty ? 'warning' : 'fact_check' }}</span><span style="font-size:12.5px;line-height:1.5">Brouillon : {{ $count($nextPlan) }} officines sur {{ count($nextPlan['weeks']) }} semaines.@if ($empty) {{ $empty }} semaine(s) sans officine de garde.@endif Il n'est visible ni des patients ni des pharmacies avant publication.</span></div>
                @if ($canWrite)
                <div class="actions">
                    <a class="btn btn-ghost" href="{{ route('admin.garde.index', ['mois' => $next]) }}">Vérifier</a>
                    <form method="POST" action="{{ route('admin.garde.publish', $next) }}" data-confirm="Publier le planning de {{ mb_strtolower($label($next)) }} ? Les pharmacies de garde seront notifiées." style="flex:1">@csrf<button class="btn" style="width:100%;height:46px">Publier le planning</button></form>
                </div>
                @endif
            @else
                <div class="note" style="background:#E3F4EF;align-items:center"><span class="ms" style="font-size:24px;color:#0A6B5A">event_available</span><span style="font-size:13px;line-height:1.5">Publié le {{ fdate($nextPlan['published_at']) }} : {{ $count($nextPlan) }} officines, visibles dans les applications.</span></div>
            @endif
        </div>

        <div class="card" style="gap:10px">
            <div class="card-h" style="align-items:center"><span class="card-t">Modifications en cours de mois</span>@if ($canWrite && $curPlan['status'] === 'published')<button type="button" class="btn btn-ghost btn-sm" style="height:36px" data-open="#garde-mod"><span class="ms">swap_horiz</span>Reporter une modification</button>@endif</div>
            @if ($canWrite && $curPlan['status'] === 'published')
            @php $open = collect($curPlan['weeks'])->reject(fn ($w) => $w['ended']); @endphp
            <form id="garde-mod" method="POST" action="{{ route('admin.garde.replace', $current) }}" class="mod-form" @unless ($errors->hasAny(['week', 'from', 'to', 'reason'])) hidden @endunless>@csrf
                <label class="field">Période<select class="input" name="week" data-week-select>@foreach ($open as $w)@php $day = $d($w['starts_at'])->toDateString(); @endphp<option value="{{ $day }}" data-codes="{{ collect($w['pharmacies'])->pluck('code')->join(',') }}" @selected(old('week') === $day)>Semaine du {{ $range($w) }}{{ $w['started'] ? ' (en cours)' : '' }}</option>@endforeach</select></label>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px">
                    <label class="field">Officine remplacée<select class="input" name="from" data-from-select><option value="">Aucune (renfort)</option>@foreach ($pharmacies as $p)<option value="{{ $p['code'] }}" @selected(old('from') === $p['code'])>{{ $p['name'] }}</option>@endforeach</select></label>
                    <label class="field">Remplaçante<select class="input" name="to" required><option value="">Choisir…</option>@foreach ($pharmacies as $p)<option value="{{ $p['code'] }}" @selected(old('to') === $p['code'])>{{ $p['name'] }}</option>@endforeach</select></label>
                </div>
                <input class="input" name="reason" required minlength="5" maxlength="200" value="{{ old('reason') }}" placeholder="Motif (ex. fermeture exceptionnelle, officine suspendue)">
                <div class="actions" style="justify-content:flex-end"><button type="button" class="btn btn-ghost btn-sm" data-close>Annuler</button><button class="btn btn-sm">Enregistrer et notifier</button></div>
            </form>
            @endif
            @forelse ($curPlan['changes'] as $c)
                <div style="display:flex;gap:10px;font:400 12.5px/1.5 Poppins;padding:8px 0;border-top:1px solid #EEF2F1"><span class="faint" style="width:52px;flex-shrink:0">{{ fdate($c['at'], 'DD MMM') }}</span>@php
                    $what = ! empty($c['removed']) && ! empty($c['added']) ? implode(', ', $c['removed']).' remplacée par '.implode(', ', $c['added'])
                        : (! empty($c['added']) ? implode(', ', $c['added']).' ajoutée en renfort' : implode(', ', $c['removed'] ?? []).' retirée');
                @endphp<span>{{ $what }}, semaine du {{ \Illuminate\Support\Carbon::parse($c['week'])->locale('fr')->isoFormat('D MMMM') }}.@if (! empty($c['reason'])) <span class="muted">Motif : {{ rtrim($c['reason'], '.') }}.</span>@endif</span></div>
            @empty
                <span class="small muted" style="padding:8px 0;border-top:1px solid #EEF2F1">Aucune modification ce mois-ci.</span>
            @endforelse
        </div>
    </div>

    <div class="card" style="gap:4px">
        <div class="card-h" style="align-items:center;margin-bottom:8px"><span class="card-t">Planning · {{ mb_strtolower($label($selected)) }}</span>
            <nav class="seg seg-sm">@foreach ([$current, $next] as $m)<a href="{{ route('admin.garde.index', ['mois' => $m]) }}" class="{{ $m === $selected ? 'on' : '' }}">{{ ucfirst(\Illuminate\Support\Carbon::createFromFormat('!Y-m', $m)->locale('fr')->isoFormat('MMMM')) }}</a>@endforeach</nav></div>
        @if ($planning['status'] === null && ! $manual)
            <div style="padding:40px 16px;display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center"><span class="ms" style="font-size:40px;color:#9FB0AC">calendar_add_on</span><b style="font:600 14px Poppins">Aucun planning pour ce mois</b><span class="small muted">Importez le fichier de l'association ou saisissez-le manuellement.</span>@if ($canWrite)<a class="btn btn-ghost btn-sm" href="{{ route('admin.garde.index', ['mois' => $selected, 'saisie' => 1]) }}">Saisir manuellement</a>@endif</div>
        @else
        @foreach ($planning['weeks'] as $w)
            @php
                $day = $d($w['starts_at'])->toDateString();
                $codes = collect($w['pharmacies'])->pluck('code');
                $state = $w['ended'] ? ['Terminée', '#EEF1F0', '#55676C', '#14292F'] : ($w['started'] ? ['En cours', '#E3F4EF', '#0A6B5A', '#0B7A68'] : ['À venir', '#EEF1F0', '#55676C', '#14292F']);
                $editable = $canWrite && ! ($planning['status'] === 'published' && $w['started']);
            @endphp
            <div style="display:flex;flex-direction:column;gap:8px;padding:12px 0;border-top:1px solid #EEF2F1">
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b style="font:600 13px Poppins;color:{{ $state[3] }}">{{ $range($w) }}</b><span style="padding:2px 8px;border-radius:6px;background:{{ $state[1] }};color:{{ $state[2] }};font:600 10.5px Poppins">{{ $state[0] }}</span><span style="flex:1"></span><span class="faint" style="font-size:11.5px">{{ $codes->count() }} officine{{ $codes->count() > 1 ? 's' : '' }}</span></div>
                <div style="display:flex;flex-wrap:wrap;gap:6px">
                    @forelse ($w['pharmacies'] as $p)
                        <span class="gchip {{ $p['stale'] ? 'warn' : '' }}" @if ($p['stale']) title="{{ $p['status'] === 'active' ? 'Plusieurs requêtes de suite sans réponse' : 'Officine '.($p['status'] === 'suspended' ? 'suspendue' : 'indisponible') }}" @endif>
                            @if ($p['stale'])<span class="ms" style="font-size:15px">warning</span>@endif{{ $p['name'] }}
                            @if ($editable)<form method="POST" action="{{ route('admin.garde.save', $selected) }}" class="inline">@csrf<input type="hidden" name="week" value="{{ $day }}">@foreach ($codes as $c)<input type="hidden" name="codes[]" value="{{ $c }}">@endforeach<button name="remove" value="{{ $p['code'] }}" title="Retirer {{ $p['name'] }}"><span class="ms">close</span></button></form>@endif
                        </span>
                    @empty
                        <span class="small muted">Aucune officine.</span>
                    @endforelse
                </div>
                @if ($editable)
                    <form method="POST" action="{{ route('admin.garde.save', $selected) }}" style="display:flex;gap:6px;flex-wrap:wrap">@csrf<input type="hidden" name="week" value="{{ $day }}">@foreach ($codes as $c)<input type="hidden" name="codes[]" value="{{ $c }}">@endforeach
                        <select class="input" name="add" required style="flex:1;min-width:180px;height:36px;border-radius:9px;font-size:12.5px"><option value="">Ajouter une officine active…</option>@foreach ($pharmacies->whereNotIn('code', $codes) as $p)<option value="{{ $p['code'] }}">{{ $p['name'] }} · {{ $p['quartier'] ?? $p['commune'] }}</option>@endforeach</select>
                        <button class="btn btn-sm" style="height:36px"><span class="ms">add</span>Ajouter</button>
                    </form>
                @elseif ($w['ended'])
                    <span class="faint" style="font-size:11.5px;display:flex;align-items:center;gap:6px"><span class="ms" style="font-size:15px">lock</span>Période terminée</span>
                @elseif ($w['started'] && $canWrite)
                    <span class="faint" style="font-size:11.5px;display:flex;align-items:center;gap:6px"><span class="ms" style="font-size:15px">lock</span>Période en cours : utilisez « Reporter une modification »</span>
                @endif
            </div>
        @endforeach
        @if ($canWrite && $planning['status'] === 'draft')
            <form method="POST" action="{{ route('admin.garde.publish', $selected) }}" data-confirm="Publier ce planning ? Les pharmacies de garde seront notifiées." style="padding-top:12px;border-top:1px solid #EEF2F1">@csrf<button class="btn" style="width:100%">Publier le planning de {{ mb_strtolower($label($selected)) }}</button></form>
        @endif
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.dropzone input[type=file]').forEach(i => i.addEventListener('change', () => { if (i.files[0]) { i.closest('.dropzone').querySelector('[data-file-label]').textContent = 'Import de ' + i.files[0].name + '…'; i.form.submit(); } }));
// Officine remplacée : seulement celles de la semaine choisie.
const wk = document.querySelector('[data-week-select]'), from = document.querySelector('[data-from-select]');
const sync = () => { const codes = (wk.selectedOptions[0]?.dataset.codes || '').split(','); [...from.options].forEach(o => o.hidden = o.value !== '' && !codes.includes(o.value)); if (from.selectedOptions[0]?.hidden) from.value = ''; };
if (wk && from) { wk.addEventListener('change', sync); sync(); }
</script>
@endpush
