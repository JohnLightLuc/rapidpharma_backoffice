<?php

use App\Models\Reservation;
use App\Models\Search;
use Illuminate\Support\Facades\Schedule;

// Réservations non retirées à l'échéance : expirées, frais non remboursés.
Schedule::call(fn () => Reservation::whereIn('status', ['to_confirm', 'to_pickup'])
    ->where('expires_at', '<', now())->update(['status' => 'expired']))->everyFiveMinutes();

// Recherches sans aucune réponse après 30 min : marquées « sans réponse » (éligibles au recrédit).
Schedule::call(fn () => Search::where('status', 'diffusing')
    ->where('created_at', '<', now()->subMinutes(30))->doesntHave('responses')
    ->update(['status' => 'no_answer']))->everyFiveMinutes();
