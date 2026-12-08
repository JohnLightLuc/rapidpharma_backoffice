<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PharmacyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('OFF-9###'),
            'name' => 'Pharmacie '.fake()->lastName(),
            'commune' => fake()->randomElement(['Cocody', 'Yopougon', 'Plateau', 'Marcory']),
            'quartier' => fake()->streetName(),
            'lat' => fake()->randomFloat(6, 5.30, 5.40),
            'lng' => fake()->randomFloat(6, -4.10, -3.95),
            'phone' => fake()->numerify('+22527########'),
            'titulaire' => 'Dr '.fake()->name(),
            'status' => 'active',
            'validated_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending', 'validated_at' => null]);
    }
}
