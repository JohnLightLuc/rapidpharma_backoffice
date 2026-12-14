@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Trésorerie RapidPharma')
@section('intro', 'Suivez les revenus de RapidPharma (recherches à l’usage et abonnements), les frais des opérateurs mobile money, les recrédits et les reversements vers le compte de SKATCHI SARL.')
@section('actions')
    <a class="btn btn-ghost" href="{{ route('admin.treasury.export', ['month' => $month, 'period' => $period, 'type' => $type]) }}"><span class="ms">download</span>Exporter le relevé</a>
    @if ($canWrite)<button type="button" class="btn" data-open="#payout-new" @disabled($payouts['balance']['available'] < 1000) title="{{ $payouts['balance']['available'] < 1000 ? 'Solde disponible insuffisant' : '' }}"><span class="ms">account_balance</span>Demander un virement</button>@endif
@endsection
@section('content')
@php
    $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
    $f = fn ($v) => number_format((int) $v, 0, ',', ' ').' F';
    $k = fn ($v) => $v >= 1000 ? number_format($v / 1000, $v >= 100000 ? 0 : 1, ',', ' ').' k' : $n($v);
    $periods = ['month' => ucfirst($label), 'quarter' => 'Trimestre', 'all' => 'Depuis le lancement'];
    $methods = ['wave' => 'Wave', 'orange_money' => 'Orange Money', 'mtn_momo' => 'MTN MoMo', 'moov_money' => 'Moov Money', 'wallet' => 'Porte-monnaie (interne)'];
    $short = ['wave' => 'Wave', 'orange_money' => 'Orange Money', 'mtn_momo' => 'MTN MoMo', 'moov_money' => 'Moov Money', 'wallet' => 'Porte-monnaie'];
    $plans = ['mensuel' => 'mensuel', 'trimestriel' => 'trimestriel', 'annuel' => 'annuel'];
    $fees = $t['gross'] ? round($t['operator_fees'] / $t['gross'] * 100, 2) : 0;
    $evo = $t['net_previous'] ? round(($t['net'] - $t['net_previous']) / abs($t['net_previous']) * 100) : null;
    $max = max(1, ...array_map(fn ($m) => $m['subscriptions'] + $m['searches'], $t['monthly']));
    $srcTotal = max(1, array_sum(array_map(fn ($s) => max(0, $s['amount']), $t['by_source'])));
    $srcColors = ['annuel' => '#0A4A40', 'trimestriel' => '#3FA58E', 'mensuel' => '#0B7A68', 'searches' => '#F28A1E', 'reservation_fees' => '#E9C46A'];
    $pills = ['cash_in' => 'ok', 'revenue' => 'info', 'recredit' => 'warn', 'payout' => 'mute'];
    $short['bank'] = 'Banque';
    $bal = $payouts['balance'];
    $vir = ['requested' => ['En attente', 'warn'], 'paid' => ['Exécuté', 'ok'], 'cancelled' => ['Annulé', 'mute']];
    $what = function ($x) use ($plans) {
        $who = $x['client']['name'] ?? '';
        return match ($x['kind']) {
            'recharge' => 'Recharge porte-monnaie · '.$who,
            'subscription' => 'Abonnement '.($plans[$x['plan']] ?? '').' · '.$who,
            'reservation_fee' => 'Frais de réservation · '.$who,
            'search' => 'Recherche à l’usage · '.$x['reference'],
            'requested', 'paid' => 'Virement vers le compte SKATCHI SARL'.($x['kind'] === 'requested' ? ' · en attente' : ''),
            'recredit' => str_starts_with((string) $x['reference'], 'RQ-') ? 'Recrédit automatique · '.$x['reference'] : 'Recrédit · '.($x['reference'] ?: $who),
            default => $x['kind'],
        };
    };
@endphp
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
    <nav class="seg">@foreach ($periods as $v => $l)<a href="{{ route('admin.treasury.index', array_filter(['month' => $month, 'period' => $v === 'month' ? null : $v])) }}" class="{{ $period === $v ? 'on' : '' }}">{{ $l }}</a>@endforeach</nav>
    @if ($period !== 'all')
    <span style="display:flex;gap:6px"><a class="round round-sm" href="{{ route('admin.treasury.index', array_filter(['month' => $previous, 'period' => $period === 'month' ? null : $period])) }}" title="Mois précédent" aria-label="Mois précédent"><span class="ms">chevron_left</span></a><a class="round round-sm" href="{{ route('admin.treasury.index', array_filter(['month' => $next, 'period' => $period === 'month' ? null : $period])) }}" title="Mois suivant" aria-label="Mois suivant"><span class="ms">chevron_right</span></a></span>
    @endif
</div>
<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
    @foreach ([
        ['payments', 'Encaissements bruts', $f($t['gross']), 'Recharges et paiements mobile money'],
        ['receipt_long', 'Frais opérateurs', $f($t['operator_fees']), ($t['operator_fees_estimated'] ?? true ? 'Réels et estimés' : 'Réels').' · '.number_format($fees, 2, ',', ' ').' % en moyenne'],
        ['undo', 'Recrédits et remboursements', $f($t['recredits']['amount']), $t['recredits']['recredits'].' recrédit'.($t['recredits']['recredits'] > 1 ? 's' : '').' · '.$t['recredits']['refunds'].' remboursement'.($t['recredits']['refunds'] > 1 ? 's' : '')],
    ] as [$i, $l, $v, $s])
        <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px var(--rp-font);color:#55676C"><span class="ms" style="font-size:17px;color:#55676C">{{ $i }}</span>{{ $l }}</span><span class="kpi-v">{{ $v }}</span><span class="kpi-d" style="font-weight:400;color:#7A8A8E">{{ $s }}</span></div>
    @endforeach
    <div class="kpi" style="background:#0A4A40;border-color:#0A4A40;color:#fff"><span style="display:flex;align-items:center;gap:6px;font:500 12px var(--rp-font);color:#CFE6E0"><span class="ms" style="font-size:17px">trending_up</span>Revenu net RapidPharma</span><span class="kpi-v" style="color:#fff">{{ $f($t['net']) }}</span><span class="kpi-d" style="font-weight:400;color:#CFE6E0">{{ $evo === null ? 'Revenu constaté moins frais' : ($evo >= 0 ? '+' : '').$evo.' % vs période précédente' }}</span></div>
    <div class="kpi"><span style="display:flex;align-items:center;gap:6px;font:500 12px var(--rp-font);color:#55676C"><span class="ms" style="font-size:17px;color:#55676C">account_balance_wallet</span>Porte-monnaie patients</span><span class="kpi-v">{{ $f($t['wallets_balance']) }}</span><span class="kpi-d" style="font-weight:400;color:#7A8A8E">Soldes dus aux patients, aujourd’hui</span></div>
</div>

<div class="cols" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:16px;align-items:start">
    <div class="stack">
        <div class="card">
            <div class="card-h"><b style="font:600 16px var(--rp-font)">Revenus nets par mois</b><span class="legend"><span><i style="background:#0A4A40"></i>Abonnements</span><span><i style="background:#F28A1E"></i>Recherches</span></span></div>
            <div class="mbars">
                @foreach ($t['monthly'] as $i => $m)
                    @php
                        $last = $i === count($t['monthly']) - 1;
                        $total = $m['subscriptions'] + $m['searches'];
                    @endphp
                    <div class="mbar">
                        <b>{{ $total ? $k($total) : '' }}</b>
                        <span class="mbar-s" style="height:{{ round($m['searches'] / $max * 150) }}px"></span>
                        <span class="mbar-a" style="height:{{ round($m['subscriptions'] / $max * 150) }}px;background:{{ $last ? '#0A4A40' : '#3FA58E' }}"></span>
                        <em style="{{ $last ? 'color:#14292F;font-weight:600' : '' }}">{{ ucfirst(\Illuminate\Support\Carbon::createFromFormat('!Y-m', $m['month'])->locale('fr')->isoFormat('MMM')) }}</em>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card">
            <div class="card-h" style="flex-direction:column;align-items:flex-start;gap:3px"><b style="font:600 16px var(--rp-font)">Part des frais due aux pharmacies</b><span class="muted" style="font-size:12.5px">Acquise quand la réservation est retirée, ou confirmée puis non retirée. {{ $f($t['pharmacies_due']['total']) }} sur la période.</span></div>
            @forelse ($t['pharmacies_due']['by_pharmacy'] as $p)
                <div class="kv-row"><span>{{ $p['name'] }} <span class="faint">· {{ $p['code'] }} · {{ $p['reservations'] }} réservation{{ $p['reservations'] > 1 ? 's' : '' }}</span></span><b>{{ $f($p['due']) }}</b></div>
            @empty
                <span class="faint" style="font-size:12.5px">Rien de dû sur la période.</span>
            @endforelse
        </div>
    </div>
    <div class="stack">
        <div class="card">
            <div class="card-h" style="flex-direction:column;align-items:flex-start;gap:3px"><b style="font:600 16px var(--rp-font)">Reversements vers SKATCHI SARL</b><span class="muted" style="font-size:12.5px">Disponible : <b style="color:#0A4A40">{{ $f($bal['available']) }}</b> · encaissé {{ $f($bal['received']) }}, moins frais, porte-monnaie et parts des pharmacies, moins les virements déjà faits ou demandés.</span></div>
            @forelse (array_slice($payouts['data'], 0, 5) as $v)
                <div class="kv-row" style="align-items:center;gap:10px;flex-wrap:wrap">
                    <span style="flex:1;min-width:180px">{{ $v['ref'] }} <span class="faint">· {{ fdate($v['paid_at'] ?? $v['created_at'], 'D MMM YYYY') }}{{ $v['bank_reference'] ? ' · '.$v['bank_reference'] : '' }}{{ $v['requested_by'] ? ' · '.$v['requested_by'] : '' }}</span></span>
                    <span class="pill pill-{{ $vir[$v['status']][1] }}">{{ $vir[$v['status']][0] }}</span>
                    <b>{{ $f($v['amount']) }}</b>
                    @if ($canWrite && $v['status'] === 'requested')
                        <details class="kdoc-why"><summary class="btn btn-sm">Exécuté</summary>
                            <form method="POST" action="{{ route('admin.treasury.payouts.paid', $v['ref']) }}">@csrf<input class="input" name="bank_reference" required maxlength="80" placeholder="Référence du virement bancaire"><button class="btn btn-sm">Confirmer</button></form>
                        </details>
                        <form method="POST" action="{{ route('admin.treasury.payouts.cancel', $v['ref']) }}" onsubmit="return confirm('Annuler cette demande de virement ?')">@csrf<button class="btn btn-ghost btn-sm">Annuler</button></form>
                    @endif
                </div>
            @empty
                <span class="faint" style="font-size:12.5px">Aucun virement pour l’instant.</span>
            @endforelse
        </div>
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Revenus par source</b>
            @foreach ($t['by_source'] as $s)
                <div class="src-row">
                    <div><span>{{ $s['label'] }}</span><span><b>{{ $f($s['amount']) }}</b> <span class="faint">· {{ round(max(0, $s['amount']) / $srcTotal * 100) }} %</span></span></div>
                    <i><b style="width:{{ round(max(0, $s['amount']) / $srcTotal * 100) }}%;background:{{ $srcColors[$s['key']] ?? '#0B7A68' }}"></b></i>
                </div>
            @endforeach
        </div>
        <div class="card">
            <b style="font:600 16px var(--rp-font)">Encaissements par opérateur</b>
            @foreach ($t['by_operator'] as $o)
                <div class="op-row"><b>{{ $methods[$o['method']] }}</b><span>{{ $f($o['amount']) }}</span><span class="faint">frais {{ $o['fee_rate'] === null ? '—' : str_replace('.', ',', $o['fee_rate']).' %' }}</span></div>
            @endforeach
        </div>
    </div>
</div>

<span style="font:600 16px var(--rp-font);color:#0A4A40;margin-top:6px">Historique des transactions</span>
<div class="tbl-wrap">
    @include('partials.list-bar', ['tabs' => ['' => 'Toutes', 'cash_in' => 'Encaissements', 'revenue' => 'Revenus constatés', 'recredit' => 'Recrédits & remboursements', 'payout' => 'Reversements'], 'counts' => $tx['counts'], 'countAll' => $tx['counts']['all'], 'status' => $type, 'param' => 'type', 'meta' => $tx['meta']])
    <div class="tbl-scroll">
        <table class="tbl" style="min-width:880px">
            <thead><tr><th>Référence</th><th>Libellé</th><th>Source</th><th>Type</th><th>Montant</th><th>Frais</th></tr></thead>
            <tbody>
            @forelse ($tx['data'] as $x)
                <tr>
                    <td><b>{{ $x['ref'] }}</b><span class="sub">{{ fdate($x['at'], 'DD MMM · HH:mm') }}</span></td>
                    <td>{{ $what($x) }}</td>
                    <td>{{ $short[$x['method']] ?? $x['method'] }}</td>
                    <td><span class="pill pill-{{ $pills[$x['type']] ?? 'mute' }}">{{ \App\Http\Controllers\Admin\TreasuryController::TYPES[$x['type']] ?? $x['type'] }}</span></td>
                    <td><b>{{ ($x['type'] === 'cash_in' ? '+' : '').$f($x['amount']) }}</b></td>
                    <td>{{ $x['fee'] === null ? '—' : $f($x['fee']) }}@if ($x['fee'] !== null && ($x['fee_estimated'] ?? false))<span class="sub">estimés</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tbl-empty">Aucun mouvement sur la période.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['meta' => $tx['meta']])
</div>
@endsection
@push('overlays')
@if ($canWrite)
<div id="payout-new" data-overlay hidden @if ($errors->has('amount') || $errors->has('note')) data-show @endif>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.treasury.payouts.store') }}">@csrf
        <div class="modal-h"><div><b>Demander un virement</b><small>Vers le compte bancaire de SKATCHI SARL</small></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <div class="note ok"><span class="ms">account_balance</span><span>Solde disponible : <b>{{ $f($bal['available']) }}</b>{{ $bal['requested'] ? ' · '.$f($bal['requested']).' déjà demandés' : '' }}</span></div>
        <label class="field">Montant (F)<input class="input" type="number" name="amount" min="1000" max="{{ $bal['available'] }}" step="1" required value="{{ old('amount', $bal['available']) }}"></label>
        @error('amount')<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
        <label class="field">Note (facultatif)<input class="input" name="note" maxlength="300" value="{{ old('note') }}" placeholder="ex. Reversement de décembre"></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn"><span class="ms">send</span>Envoyer la demande</button></div>
    </form>
</div>
@endif
@endpush
