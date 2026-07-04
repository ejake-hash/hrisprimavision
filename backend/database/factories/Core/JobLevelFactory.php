<?php

namespace Database\Factories\Core;

use App\Domains\Core\Models\JobLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobLevel>
 */
class JobLevelFactory extends Factory
{
    protected $model = JobLevel::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Staff', 'Supervisor', 'Manager', 'Direktur']),
            'rank' => fake()->numberBetween(1, 5),
            'approval_role' => null,
        ];
    }
}
