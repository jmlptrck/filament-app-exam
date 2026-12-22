<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(), 'name' => 'Workshop laptop',
            'code' => fake()->unique()->bothify('EQ-####'), 'serial_number' => fake()->unique()->bothify('SN-####'),
            'brand' => 'Dell', 'model' => 'Latitude', 'condition' => 'Good',
            'availability' => 'Available', 'purchase_date' => today()->subYear()->toDateString(),
        ];
    }
}
