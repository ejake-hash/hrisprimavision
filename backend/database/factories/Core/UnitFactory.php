<?php

namespace Database\Factories\Core;

use App\Domains\Core\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Poliklinik', 'Farmasi', 'Rekam Medis', 'Laboratorium', 'Kasir']),
            'code' => fake()->unique()->bothify('UNT-###'),
        ];
    }
}
