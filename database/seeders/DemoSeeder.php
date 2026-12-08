<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Client;
use App\Models\CollectionBox;
use App\Models\GardePlanning;
use App\Models\Organisme;
use App\Models\Payment;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\Search;
use App\Models\SearchCode;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Database\Seeder;

/**
 * Données fictives pour essayer chaque écran à la main. Jamais en production.
 * php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder est interdit en production.');

            return;
        }
        $this->call(DatabaseSeeder::class);
        if (Client::exists()) {
            return; // déjà exécuté
        }

        $pharmacies = Pharmacy::where('status', 'active')->orderBy('id')->get();
        $clients = Client::factory(12)->create(['wallet' => 500]);

        // KYC : un dossier conforme, un dossier à vérifier
        foreach (['ok', 'pending'] as $check) {
            $p = Pharmacy::factory()->pending()->create();
            foreach (['autorisation', 'carte_ordre', 'facade'] as $type) {
                $p->documents()->create(['type' => $type, 'path' => "demo/$type.pdf", 'check' => $check]);
            }
        }
        // Officine active sans box, pour essayer la création d'une box
        Pharmacy::factory()->create(['name' => 'Pharmacie Sans Box']);

        foreach ($pharmacies as $p) {
            $p->users()->create(['name' => $p->titulaire, 'phone' => '+2250700000000', 'role' => 'titulaire', 'rights' => ['codes', 'reply', 'team']]);
            $p->organismes()->attach(Organisme::where('status', 'ok')->limit(3)->pluck('id'));
        }
        $clients[0]->addresses()->create(['type' => 'domicile', 'line' => 'Rue des Jardins', 'commune' => 'Cocody', 'is_default' => true]);

        // Organisme déclaré par un client, à valider ou à fusionner
        $declared = Organisme::factory()->create(['name' => 'ALLIANZ CI', 'status' => 'new', 'declared_by_type' => 'client', 'declared_by_id' => $clients[0]->id]);
        $clients[0]->organismes()->attach($declared);

        foreach (['diffusing', 'answered', 'reserved', 'stopped', 'no_answer', 'no_answer'] as $i => $status) {
            $client = $clients[$i];
            $search = Search::factory()->create([
                'client_id' => $client->id,
                'search_code_id' => SearchCode::factory()->create(['pharmacy_id' => $pharmacies[$i]->id, 'client_id' => $client->id, 'used_at' => now()])->id,
                'status' => $status,
            ]);
            WalletTransaction::create(['client_id' => $client->id, 'type' => 'search', 'amount' => -100, 'reference' => $search->ref]);

            if (in_array($status, ['answered', 'reserved'])) {
                $response = $search->responses()->create(['pharmacy_id' => $pharmacies[0]->id, 'kind' => 'all', 'lines' => [['n' => 'Paracétamol 500 mg', 'q' => 1, 'unit_price' => 1500]], 'total' => 1500, 'answer_seconds' => 240]);
            }
            if ($status === 'reserved') {
                $fee = config('rapidpharma.reservation.fee');
                $split = WalletService::splitReservationFee($fee);
                Reservation::create([
                    'search_id' => $search->id, 'search_response_id' => $response->id, 'pharmacy_id' => $response->pharmacy_id, 'client_id' => $client->id,
                    'pickup_code' => 'D3M 0RP', 'fee' => $fee, 'fee_pharmacy' => $split['pharmacy'], 'fee_platform' => $split['platform'], 'total_counter' => 1500,
                    'paid_at' => now(), 'expires_at' => now()->addHours(config('rapidpharma.reservation.hold_hours')), 'status' => 'to_pickup',
                ]);
            }
            if ($status === 'no_answer') {
                Ticket::factory()->create(['requester_id' => $client->id, 'category' => 'recredit', 'priority' => 'haute', 'linked_ref' => $search->ref])
                    ->messages()->create(['kind' => 'requester', 'body' => 'Aucune pharmacie ne m\'a répondu, pouvez-vous me recréditer ?']);
            }
        }
        Ticket::factory()->create(['origin' => 'pharmacy', 'requester_id' => $pharmacies[0]->id, 'subject' => 'La box est pleine', 'category' => 'box'])
            ->messages()->create(['kind' => 'requester', 'body' => 'Pouvez-vous organiser une collecte ?']);

        Subscription::create(['client_id' => $clients[1]->id, 'plan' => 'annuel', 'price' => 4000, 'starts_at' => now(), 'ends_at' => now()->addYear()]);
        Payment::create(['ref' => 'PAY-DEMO-1', 'client_id' => $clients[1]->id, 'purpose' => 'subscription', 'method' => 'wave', 'amount' => 4000, 'status' => 'success']);
        Payment::create(['ref' => 'PAY-DEMO-2', 'client_id' => $clients[2]->id, 'purpose' => 'recharge', 'method' => 'orange_money', 'amount' => 1000, 'status' => 'failed']);

        $deposit = CollectionBox::firstOrFail()->deposits()->create(['client_id' => $clients[0]->id, 'scanned_at' => now()]);
        $deposit->items()->create(['product' => 'Amoxicilline 1 g', 'quantity' => '1 boîte', 'state' => 'expired', 'expiry_date' => now()->subMonth()]);

        foreach (['review', 'published', 'reported'] as $status) {
            Article::factory()->create(['pharmacy_id' => $pharmacies[0]->id, 'status' => $status, 'reports' => $status === 'reported' ? 3 : 0]);
        }
        GardePlanning::create(['month' => now()->startOfMonth()->addMonth()->format('Y-m'), 'weeks' => $pharmacies->take(5)->map(fn ($p) => [$p->id])->values()->all()]);
    }
}
