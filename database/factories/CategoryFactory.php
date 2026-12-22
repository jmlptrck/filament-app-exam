<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('CAT-####'),
            'name' => fake()->words(2, true),
            'storage_location' => 'Room 201',
            'is_active' => true,
        ];
    }
}
