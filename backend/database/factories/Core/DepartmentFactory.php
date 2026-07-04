<?php

namespace Database\Factories\Core;

use App\Domains\Core\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Keuangan', 'SDM', 'Operasional', 'Teknologi', 'Pemasaran']),
            'code' => fake()->unique()->bothify('DEP-###'),
        ];
    }
}
