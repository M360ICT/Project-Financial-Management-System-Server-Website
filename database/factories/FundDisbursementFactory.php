<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\FundDisbursement;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundDisbursement>
 */
class FundDisbursementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'disbursement_number' => 'DIS-2026-'.fake()->unique()->numerify('####'),
            'project_id' => Project::factory(),
            'fund_requisition_id' => null,
            'disbursed_by' => User::factory()->admin(),
            'recipient_user_id' => User::factory()->accountant(),
            'amount' => fake()->randomFloat(2, 1000, 25000),
            'payment_method' => PaymentMethod::BankTransfer,
            'reference_number' => 'TXN-'.fake()->numerify('######'),
            'disbursed_at' => now(),
            'notes' => fake()->sentence(),
        ];
    }
}
