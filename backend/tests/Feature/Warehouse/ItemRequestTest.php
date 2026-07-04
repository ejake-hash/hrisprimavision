<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ItemRequestTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    private Warehouse $warehouse;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);

        $this->warehouse = Warehouse::create(['code' => 'WH-01', 'name' => 'Gudang Pusat']);
        $this->item = Item::create(['code' => 'ITM-01', 'name' => 'Kertas A4', 'unit' => 'rim']);
    }

    private function seedStock(float $qty): void
    {
        $this->forTenant($this->tenant->id);
        StockLevel::updateOrCreate(
            ['item_id' => $this->item->id, 'warehouse_id' => $this->warehouse->id],
            ['quantity' => $qty],
        );
    }

    private function payload(float $qty = 5): array
    {
        return [
            'warehouse_id' => $this->warehouse->id,
            'needed_date' => '2026-07-30',
            'purpose' => 'ATK kantor',
            'lines' => [
                ['item_id' => $this->item->id, 'quantity' => $qty],
            ],
        ];
    }

    public function test_full_lifecycle_create_submit_approve_issue_reduces_stock(): void
    {
        $this->seedStock(20);
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));

        $reqId = $this->postJson('/api/v1/warehouse/item-requests', $this->payload(5))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->json('data.id');

        $lineId = $this->getJson("/api/v1/warehouse/item-requests/{$reqId}")->json('data.lines.0.id');

        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/submit")
            ->assertOk()->assertJsonPath('data.status', 'submitted');

        // The employee cannot approve their own request.
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/approve")->assertForbidden();

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/approve", ['note' => 'ok'])
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/issue", [
            'issues' => [['line_id' => $lineId, 'quantity' => 5]],
        ])->assertOk()->assertJsonPath('data.status', 'issued');

        $this->forTenant($this->tenant->id);
        $level = StockLevel::where('item_id', $this->item->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertSame('15.00', (string) $level->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $this->item->id,
            'type' => 'out',
            'ref_type' => 'item_request',
            'ref_id' => $reqId,
        ]);
    }

    public function test_issue_beyond_available_stock_is_rejected(): void
    {
        $this->seedStock(3);
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $reqId = $this->postJson('/api/v1/warehouse/item-requests', $this->payload(5))->json('data.id');
        $lineId = $this->getJson("/api/v1/warehouse/item-requests/{$reqId}")->json('data.lines.0.id');
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/submit");

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/approve");

        // Requested 5 but only 3 in stock → oversell surfaces as 422 and nothing changes.
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/issue", [
            'issues' => [['line_id' => $lineId, 'quantity' => 5]],
        ])->assertStatus(422);

        $this->forTenant($this->tenant->id);
        $level = StockLevel::where('item_id', $this->item->id)->first();
        $this->assertSame('3.00', (string) $level->quantity);
    }

    public function test_partial_issue_then_full(): void
    {
        $this->seedStock(20);
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $reqId = $this->postJson('/api/v1/warehouse/item-requests', $this->payload(10))->json('data.id');
        $lineId = $this->getJson("/api/v1/warehouse/item-requests/{$reqId}")->json('data.lines.0.id');
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/submit");

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/approve");

        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/issue", [
            'issues' => [['line_id' => $lineId, 'quantity' => 4]],
        ])->assertOk()->assertJsonPath('data.status', 'partially_issued');

        $this->postJson("/api/v1/warehouse/item-requests/{$reqId}/issue", [
            'issues' => [['line_id' => $lineId, 'quantity' => 6]],
        ])->assertOk()->assertJsonPath('data.status', 'issued');
    }

    public function test_requester_sees_only_their_own_requests(): void
    {
        $empA = $this->newUser($this->tenant, 'employee');
        Sanctum::actingAs($empA);
        $reqId = $this->postJson('/api/v1/warehouse/item-requests', $this->payload())->json('data.id');

        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->getJson('/api/v1/warehouse/item-requests')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/warehouse/item-requests/{$reqId}")->assertForbidden();
    }

    public function test_reviewer_sees_all_requests(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson('/api/v1/warehouse/item-requests', $this->payload())->assertStatus(201);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->getJson('/api/v1/warehouse/item-requests')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_finance_without_request_permission_cannot_create(): void
    {
        // finance has warehouse.view + warehouse.approve but not warehouse.request.
        Sanctum::actingAs($this->newUser($this->tenant, 'finance'));
        $this->postJson('/api/v1/warehouse/item-requests', $this->payload())->assertForbidden();
    }

    public function test_lookup_is_available_to_requesters(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->getJson('/api/v1/warehouse/lookup')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonCount(1, 'warehouses');
    }

    public function test_requests_are_isolated_across_tenants(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $reqId = $this->postJson('/api/v1/warehouse/item-requests', $this->payload())->json('data.id');

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->getJson("/api/v1/warehouse/item-requests/{$reqId}")->assertNotFound();
    }
}
