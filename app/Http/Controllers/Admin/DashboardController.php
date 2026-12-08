<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CollectionBox;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\Search;
use App\Models\Ticket;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->startOfDay();

        return view('dashboard', [
            'kpis' => [
                ['Recherches du jour', Search::where('created_at', '>=', $today)->count(), 'manage_search'],
                ['Taux de réponse', $this->answerRate(), 'percent'],
                ['Réservations du jour', Reservation::where('created_at', '>=', $today)->count(), 'inventory_2'],
                ['Officines actives', Pharmacy::where('status', 'active')->count(), 'local_pharmacy'],
                ['Clients', Client::count(), 'group'],
            ],
            'alerts' => [
                ['Inscriptions à valider', Pharmacy::whereIn('status', ['pending', 'more'])->count(), 'admin.kyc.index'],
                ['Tickets non assignés', Ticket::whereNull('assigned_to')->where('status', '!=', 'closed')->count(), 'admin.tickets.index'],
                ['Box à vider', CollectionBox::where('status', 'active')->get()->filter->needsEmptying()->count(), 'admin.boxes.index'],
                ['Recherches à recréditer', Search::where('status', 'no_answer')->count(), 'admin.searches.index'],
            ],
            'latest' => Search::with('client')->latest()->limit(8)->get(),
        ]);
    }

    private function answerRate(): string
    {
        $total = Search::where('created_at', '>=', now()->subDays(7))->count();
        $answered = Search::where('created_at', '>=', now()->subDays(7))->has('responses')->count();

        return $total ? round($answered / $total * 100).' %' : '—';
    }
}
