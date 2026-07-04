<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Warehouse\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class WarehouseMasterTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
    }

    public function test_hr_admin_can_create_a_warehouse(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $this->postJson('/api/v1/warehouse/warehouses', [
            'code' => 'WH-01',
            'name' => 'Gudang Pusat',
            'location' => 'Jakarta',
        ])->assertStatus(201)
            ->assertJsonPath('data.code', 'WH-01');

        // Re-establish tenant context (the HTTP request's terminate() cleared the GUC).
        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('warehouses', [
            'tenant_id' => $this->tenant->id,
            'code' => 'WH-01',
        ]);
    }

    public function test_hr_admin_can_create_category_then_item_referencing_it(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $categoryId = $this->postJson('/api/v1/warehouse/categories', [
            'code' => 'CAT-01',
            'name' => 'ATK',
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/warehouse/items', [
            'item_category_id' => $categoryId,
            'code' => 'ITM-01',
            'name' => 'Kertas A4',
        ])->assertStatus(201)
            ->assertJsonPath('data.code', 'ITM-01')
            ->assertJsonPath('data.category.name', 'ATK');
    }

    public function test_employee_without_permission_is_forbidden(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));

        $this->getJson('/api/v1/warehouse/warehouses')->assertForbidden();

        $this->postJson('/api/v1/warehouse/warehouses', [
            'code' => 'WH-02',
            'name' => 'Gudang Cabang',
        ])->assertForbidden();
    }

    public function test_warehouses_are_isolated_across_tenants(): void
    {
        $this->forTenant($this->tenant->id);
        $warehouse = Warehouse::create([
            'code' => 'WH-A',
            'name' => 'Gudang A',
        ]);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));

        // Tenant B's admin cannot resolve tenant A's warehouse (RLS → 404).
        $this->getJson("/api/v1/warehouse/warehouses/{$warehouse->id}")->assertNotFound();

        // The warehouse still belongs to tenant A.
        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
            'tenant_id' => $this->tenant->id,
        ]);
    }
}
