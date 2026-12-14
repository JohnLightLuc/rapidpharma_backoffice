<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Admin\Concerns\ExportsCsv;
use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

/** Paiements par mobile money ou porte-monnaie, en lecture seule. */
class PaymentController extends Controller
{
    use ExportsCsv;

    public const METHODS = ['orange_money' => 'Orange Money', 'mtn_momo' => 'MTN MoMo', 'moov_money' => 'Moov Money', 'wave' => 'Wave', 'wallet' => 'Porte-monnaie'];

    public const PURPOSES = ['recharge' => 'Recharge', 'subscription' => 'Abonnement', 'reservation_fee' => 'Frais de réservation'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('q', 'purpose', 'method', 'status', 'from', 'to', 'page'));

        return view('payments.index', $this->api->get('payments', $filters) + ['methods' => self::METHODS, 'purposes' => self::PURPOSES, 'status' => $filters['status'] ?? null]);
    }

    /** Export sans nom ni téléphone. */
    public function export(Request $request)
    {
        $rows = array_map(fn ($p) => [$p['ref'], Carbon::parse($p['created_at'])->format('d/m/Y H:i'), $p['client']['id'], self::PURPOSES[$p['purpose']] ?? $p['purpose'], $p['plan'] ?? '', self::METHODS[$p['method']] ?? $p['method'], $p['amount'], $p['status']],
            $this->api->all('payments', array_filter($request->only('q', 'purpose', 'method', 'status', 'from', 'to'))));

        return $this->csv('paiements', ['Référence', 'Date', 'Patient', 'Objet', 'Formule', 'Opérateur', 'Montant (F)', 'Statut'], $rows);
    }

    public function show(string $payment)
    {
        return view('payments.show', ['p' => $this->api->get("payments/{$payment}")['data'], 'methods' => self::METHODS, 'purposes' => self::PURPOSES]);
    }
}
