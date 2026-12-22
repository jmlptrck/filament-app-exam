<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BorrowingTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'equipment_id' => Equipment::factory(),
            'borrow_date' => today()->toDateString(), 'expected_return_date' => today()->addDays(7)->toDateString(),
            'purpose' => 'Campus workshop',
        ];
    }
}
