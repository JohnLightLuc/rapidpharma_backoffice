<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\SearchCode;
use Illuminate\Database\Eloquent\Factories\Factory;

class SearchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ref' => fake()->unique()->numerify('RQ-#####-####'),
            'client_id' => Client::factory(),
            'search_code_id' => SearchCode::factory(),
            'mode' => 'liste',
            'products' => [['n' => 'Paracétamol 500 mg', 'q' => 1]],
            'lat' => 5.345,
            'lng' => -4.02,
            'cost' => 100,
            'status' => 'diffusing',
        ];
    }
}
