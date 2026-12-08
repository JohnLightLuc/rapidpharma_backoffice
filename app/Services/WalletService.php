<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Search;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    /** Recrédite une recherche restée sans réponse (une seule fois par recherche). */
    public function recreditSearch(Search $search): WalletTransaction
    {
        if ($search->status === 'recredited') {
            throw new RuntimeException('Cette recherche a déjà été recréditée.');
        }
        if ($search->responses()->where('kind', '!=', 'none')->exists()) {
            throw new RuntimeException('Une officine a répondu : recrédit impossible.');
        }

        return DB::transaction(function () use ($search) {
            $amount = config('rapidpharma.search_price');
            $search->client()->increment('wallet', $amount);
            $search->update(['status' => 'recredited']);
            AuditService::log('Recrédit recherche', $search->ref, ['amount' => $amount]);

            return WalletTransaction::create([
                'client_id' => $search->client_id,
                'type' => 'recredit',
                'amount' => $amount,
                'reference' => $search->ref,
                'admin_id' => auth('admin')->id(),
            ]);
        });
    }

    public function credit(Client $client, int $amount, string $reference): WalletTransaction
    {
        return DB::transaction(function () use ($client, $amount, $reference) {
            $client->increment('wallet', $amount);

            return WalletTransaction::create(['client_id' => $client->id, 'type' => 'recredit', 'amount' => $amount, 'reference' => $reference, 'admin_id' => auth('admin')->id()]);
        });
    }

    /** Répartition des frais de réservation : 30 % pharmacie, 70 % RapidPharma. */
    public static function splitReservationFee(int $fee): array
    {
        $pharmacy = (int) round($fee * config('rapidpharma.reservation.pharmacy_share') / 100);

        return ['pharmacy' => $pharmacy, 'platform' => $fee - $pharmacy];
    }
}
