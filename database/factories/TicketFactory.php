<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ref' => fake()->unique()->numerify('TK-####-###'),
            'origin' => 'client',
            'requester_id' => Client::factory(),
            'subject' => 'Recherche sans réponse',
            'category' => 'autre',
        ];
    }
}
