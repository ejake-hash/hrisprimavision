<?php

namespace Database\Factories\Tenancy;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'legal_name' => fake()->company().' Tbk',
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ];
    }
}
