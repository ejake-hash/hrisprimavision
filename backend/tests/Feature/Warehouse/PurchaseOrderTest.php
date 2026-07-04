<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\PurchaseOrder;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\Supplier;
use App\Domains\Warehouse\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    private Warehouse $warehouse;

    private Supplier $supplier;

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);

        $this->warehouse = Warehouse::create(['code' => 'WH-01', 'name' => 'Gudang Pusat']);
        $this->supplier = Supplier::create(['code' => 'SUP-01', 'name' => 'PT Sumber Makmur']);
        $this->item = Item::create(['code' => 'ITM-01', 'name' => 'Kertas A4', 'unit' => 'rim']);
    }

    private function poPayload(float $qty = 10, float $price = 50000): array
    {
        return [
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => '2026-07-26',
            'expected_date' => '2026-08-05',
            'lines' => [
                ['item_id' => $this->item->id, 'quantity' => $qty, 'unit_price' => $price],
            ],
        ];
    }

    public function test_full_lifecycle_create_submit_approve_receive_moves_stock(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total_amount', '500000.00')
            ->json('data.id');

        $lineId = $this->getJson("/api/v1/warehouse/purchase-orders/{$poId}")
            ->assertOk()
            ->json('data.lines.0.id');

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit")
            ->assertOk()->assertJsonPath('data.status', 'submitted');

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/approve", ['note' => 'ok'])
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/receive", [
            'receipts' => [['line_id' => $lineId, 'quantity' => 10]],
        ])->assertOk()->assertJsonPath('data.status', 'received');

        $this->forTenant($this->tenant->id);
        $level = StockLevel::where('item_id', $this->item->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertNotNull($level);
        $this->assertSame('10.00', (string) $level->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $this->item->id,
            'type' => 'in',
            'ref_type' => 'purchase_order',
            'ref_id' => $poId,
        ]);
    }

    public function test_partial_receipt_marks_partially_received_then_received(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload(10))->json('data.id');
        $lineId = $this->getJson("/api/v1/warehouse/purchase-orders/{$poId}")->json('data.lines.0.id');
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit");
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/approve");

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/receive", [
            'receipts' => [['line_id' => $lineId, 'quantity' => 4]],
        ])->assertOk()->assertJsonPath('data.status', 'partially_received');

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/receive", [
            'receipts' => [['line_id' => $lineId, 'quantity' => 6]],
        ])->assertOk()->assertJsonPath('data.status', 'received');

        $this->forTenant($this->tenant->id);
        $level = StockLevel::where('item_id', $this->item->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertSame('10.00', (string) $level->quantity);
    }

    public function test_over_receipt_is_rejected(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload(5))->json('data.id');
        $lineId = $this->getJson("/api/v1/warehouse/purchase-orders/{$poId}")->json('data.lines.0.id');
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit");
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/approve");

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/receive", [
            'receipts' => [['line_id' => $lineId, 'quantity' => 6]],
        ])->assertStatus(422);
    }

    public function test_cannot_receive_before_approval(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())->json('data.id');
        $lineId = $this->getJson("/api/v1/warehouse/purchase-orders/{$poId}")->json('data.lines.0.id');
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit");

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/receive", [
            'receipts' => [['line_id' => $lineId, 'quantity' => 1]],
        ])->assertStatus(422);
    }

    public function test_employee_cannot_create_or_approve(): void
    {
        // A finance user can approve but not create; an employee can do neither.
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())->assertForbidden();

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())->json('data.id');
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit");

        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/approve")->assertForbidden();
    }

    public function test_draft_only_editing_and_deletion(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())->json('data.id');

        // Editable while draft.
        $this->putJson("/api/v1/warehouse/purchase-orders/{$poId}", $this->poPayload(20, 1000))
            ->assertOk()->assertJsonPath('data.total_amount', '20000.00');

        $this->postJson("/api/v1/warehouse/purchase-orders/{$poId}/submit");

        // No longer editable or deletable once submitted.
        $this->putJson("/api/v1/warehouse/purchase-orders/{$poId}", $this->poPayload())->assertStatus(422);
        $this->deleteJson("/api/v1/warehouse/purchase-orders/{$poId}")->assertStatus(422);
    }

    public function test_purchase_orders_are_isolated_across_tenants(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $poId = $this->postJson('/api/v1/warehouse/purchase-orders', $this->poPayload())->json('data.id');

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));

        $this->getJson("/api/v1/warehouse/purchase-orders/{$poId}")->assertNotFound();
    }
}
