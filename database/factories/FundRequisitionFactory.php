<?php

namespace Database\Factories;

use App\Enums\RequisitionStatus;
use App\Models\FundRequisition;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundRequisition>
 */
class FundRequisitionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 1000, 25000);

        return [
            'requisition_number' => 'REQ-2026-'.fake()->unique()->numerify('####'),
            'project_id' => Project::factory(),
            'requested_by' => User::factory()->accountant(),
            'title' => fake()->sentence(4),
            'purpose' => fake()->paragraph(),
            'requested_amount' => $amount,
            'approved_amount' => null,
            'needed_by_date' => now()->addDays(14)->toDateString(),
            'status' => RequisitionStatus::Submitted,
            'submitted_at' => now(),
        ];
    }
}
