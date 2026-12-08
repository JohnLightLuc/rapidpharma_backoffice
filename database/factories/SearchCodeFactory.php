<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

class SearchCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('?#? ##?'),
            'pharmacy_id' => Pharmacy::factory(),
            'channel' => 'comptoir',
            'issued_at' => now(),
            'expires_at' => now()->addHours(config('rapidpharma.search_code.validity_hours')),
        ];
    }
}
