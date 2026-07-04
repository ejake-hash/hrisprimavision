<?php

namespace Database\Factories\Core;

use App\Domains\Core\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'employee_number' => fake()->unique()->numerify('EMP-#####'),
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(['M', 'F']),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-20 years')->format('Y-m-d'),
            'nik' => fake()->unique()->numerify('################'),
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'ptkp_status' => fake()->randomElement(['TK/0', 'K/0', 'K/1', 'K/2']),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'join_date' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'employment_status' => 'permanent',
            'status' => 'active',
        ];
    }
}
