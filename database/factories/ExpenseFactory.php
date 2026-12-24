<?php

namespace Database\Factories;

use App\Enums\ExpenseStatus;
use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_number' => 'EXP-2026-'.fake()->unique()->numerify('####'),
            'project_id' => Project::factory(),
            'fund_disbursement_id' => null,
            'recorded_by' => User::factory()->accountant(),
            'category' => fake()->randomElement(['Materials', 'Logistics', 'Contractor Services', 'Equipment']),
            'vendor_name' => fake()->company(),
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'expense_date' => now()->toDateString(),
            'status' => ExpenseStatus::Recorded,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
