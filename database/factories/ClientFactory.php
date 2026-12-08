<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'public_id' => fake()->unique()->numerify('RP-#####'),
            'phone' => fake()->unique()->numerify('+22507########'),
            'nom' => fake()->lastName(),
            'prenoms' => fake()->firstName(),
            'wallet' => 0,
            'status' => 'active',
        ];
    }
}
