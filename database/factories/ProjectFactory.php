<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PRJ-2026-'.fake()->unique()->numerify('###'),
            'name' => fake()->sentence(3),
            'client_name' => fake()->company(),
            'description' => fake()->paragraph(),
            'allocated_budget' => fake()->randomFloat(2, 25000, 350000),
            'currency' => config('portal.currency_default', 'BDT'),
            'status' => ProjectStatus::Active,
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'created_by' => User::factory()->admin(),
            'closed_at' => null,
        ];
    }
}
