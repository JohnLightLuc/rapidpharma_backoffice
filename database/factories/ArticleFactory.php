<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pharmacy_id' => Pharmacy::factory(),
            'author' => fake()->name(),
            'title' => 'Bien conserver ses médicaments',
            'type' => 'conseil',
            'body' => fake()->paragraph(),
            'status' => 'review',
        ];
    }
}
