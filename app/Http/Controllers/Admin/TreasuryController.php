<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Trésorerie : encaissements, frais des opérateurs, recrédits, revenu net et journal des mouvements. */
class TreasuryController extends Controller
{
    use ExportsCsv;

    public const TYPES = ['cash_in' => 'Encaissement', 'revenue' => 'Revenu constaté', 'recredit' => 'Recrédit / remboursement', 'payout' => 'Reversement'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $query = $this->query($request);
        $start = Carbon::createFromFormat('!Y-m', $query['month']);

        return view('treasury.index', [
            't' => $this->api->get('treasury', $query)['data'],
            'tx' => $this->api->get('treasury/transactions', $query + array_filter($request->only('type', 'page'))),
            'payouts' => $this->api->get('treasury/payouts'),
            'period' => $query['period'],
            'type' => $request->get('type'),
            'month' => $query['month'],
            'label' => $start->locale('fr')->translatedFormat('F Y'),
            'previous' => $start->copy()->subMonth()->format('Y-m'),
            'next' => $start->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /** Demande de virement vers le compte de la société, dans la limite du solde disponible. */
    public function requestPayout(Request $request)
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1000'], 'note' => ['nullable', 'string', 'max:300']], [], ['amount' => 'montant']);
        $ref = $this->api->post('treasury/payouts', array_filter($data, fn ($v) => $v !== null))['data']['ref'];

        return back()->with('status', "Demande de virement {$ref} enregistrée.");
    }

    /** Virement exécuté par la banque : on garde sa référence. */
    public function payoutPaid(Request $request, string $ref)
    {
        $data = $request->validate(['bank_reference' => ['required', 'string', 'max:80']], [], ['bank_reference' => 'référence bancaire']);
        $this->api->post("treasury/payouts/{$ref}/paid", $data);

        return back()->with('status', "Virement {$ref} marqué exécuté.");
    }

    public function payoutCancel(string $ref)
    {
        $this->api->post("treasury/payouts/{$ref}/cancel");

        return back()->with('status', "Demande de virement {$ref} annulée.");
    }

    /** Relevé de la période : tous les mouvements, avec les frais estimés. */
    public function export(Request $request)
    {
        $rows = array_map(fn ($t) => [$t['ref'], Carbon::parse($t['at'])->format('d/m/Y H:i'), self::TYPES[$t['type']] ?? $t['type'], $t['kind'], $t['reference'] ?? '', $t['client']['id'] ?? '', $t['method'], $t['amount'], $t['fee'] ?? ''],
            $this->api->all('treasury/transactions', $this->query($request) + array_filter($request->only('type'))));

        return $this->csv('releve', ['Référence', 'Date', 'Type', 'Nature', 'Recherche', 'Patient', 'Source', 'Montant (F)', 'Frais (F)'], $rows);
    }

    private function query(Request $request): array
    {
        return [
            'month' => preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', (string) $request->get('month')) ? $request->get('month') : now()->format('Y-m'),
            'period' => in_array($request->get('period'), ['quarter', 'all'], true) ? $request->get('period') : 'month',
        ];
    }
}
