<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AdminFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'super',
            'status' => 'active',
        ];
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }
}
