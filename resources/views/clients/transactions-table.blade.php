{{-- Mouvements du porte-monnaie. $rows : type, label, amount, reference, admin, created_at --}}
<table class="table">
    <thead><tr><th>Date</th><th>Mouvement</th><th>Référence</th><th>Par</th><th style="text-align:right">Montant</th></tr></thead>
    <tbody>
    @forelse ($rows as $t)
        <tr><td>@jourheure($t['created_at'])</td><td>{{ $t['label'] }}</td><td>{{ $t['reference'] ?? '—' }}</td><td>{{ $t['admin'] ?? '—' }}</td><td style="text-align:right;color:{{ $t['amount'] < 0 ? 'var(--rp-red)' : 'var(--rp-green-700)' }}">{{ $t['amount'] > 0 ? '+' : '' }}{{ number_format($t['amount'], 0, ',', ' ') }} F</td></tr>
    @empty
        <tr><td colspan="5" style="color:var(--rp-muted)">Aucun mouvement.</td></tr>
    @endforelse
    </tbody>
</table>
