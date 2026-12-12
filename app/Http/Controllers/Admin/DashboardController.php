<?php

namespace App\Http\Controllers\Admin;

use App\Api\Dashboard;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    /** Écran ouvert par chaque alerte. */
    private const ROUTES = [
        'applications' => 'admin.kyc.index',
        'tickets' => 'admin.tickets.index',
        'contact_messages' => 'admin.contact-messages.index',
        'boxes' => 'admin.boxes.index',
        'searches' => 'admin.searches.index',
        'pharmacies' => 'admin.pharmacies.index',
    ];

    public function index(Dashboard $dashboard)
    {
        $data = $dashboard->fetch();
        $figures = $data['figures'];
        $rate = $figures['answer_rate_7d'];

        return view('dashboard', [
            'kpis' => [
                ['Recherches du jour', $figures['searches_today'], 'manage_search'],
                ['Taux de réponse (7 j)', $rate === null ? '—' : "{$rate} %", 'percent'],
                ['Réservations du jour', $figures['reservations_today'], 'inventory_2'],
                ['Officines actives', $figures['active_pharmacies'], 'local_pharmacy'],
                ['Clients', $figures['clients'], 'group'],
            ],
            'alerts' => array_map(fn (array $a) => $a + ['route' => self::ROUTES[$a['key']] ?? 'admin.dashboard'], $data['alerts']),
            'latest' => $data['latest_searches'],
        ]);
    }
}
