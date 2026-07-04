<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\StockMovement;
use App\Domains\Warehouse\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class StockServiceTest extends TestCase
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

    public function test_stock_moves_through_in_out_oversell_transfer_and_opname(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        // Master data straight from the models under tenant context.
        $this->forTenant($this->tenant->id);
        $source = Warehouse::create(['code' => 'WH-A', 'name' => 'Gudang A']);
        $dest = Warehouse::create(['code' => 'WH-B', 'name' => 'Gudang B']);
        $item = Item::create(['code' => 'ITM-01', 'name' => 'Kertas A4']);

        // IN 100 → on-hand 100.
        $this->postJson('/api/v1/warehouse/stock/movements', [
            'item_id' => $item->id,
            'warehouse_id' => $source->id,
            'type' => 'in',
            'quantity' => 100,
        ])->assertStatus(201)->assertJsonPath('data.type', 'in');
        $this->assertOnHand($item->id, $source->id, 100.0);

        // OUT 30 → on-hand 70.
        $this->postJson('/api/v1/warehouse/stock/movements', [
            'item_id' => $item->id,
            'warehouse_id' => $source->id,
            'type' => 'out',
            'quantity' => 30,
        ])->assertStatus(201);
        $this->assertOnHand($item->id, $source->id, 70.0);

        // OUT 999 oversell → 422, on-hand still 70.
        $this->postJson('/api/v1/warehouse/stock/movements', [
            'item_id' => $item->id,
            'warehouse_id' => $source->id,
            'type' => 'out',
            'quantity' => 999,
        ])->assertStatus(422);
        $this->assertOnHand($item->id, $source->id, 70.0);

        // TRANSFER 20 A → B: source 50, dest 20.
        $this->postJson('/api/v1/warehouse/stock/transfer', [
            'item_id' => $item->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id' => $dest->id,
            'quantity' => 20,
        ])->assertStatus(200)->assertJsonPath('message', 'Transfer stok berhasil.');
        $this->assertOnHand($item->id, $source->id, 50.0);
        $this->assertOnHand($item->id, $dest->id, 20.0);

        // OPNAME counted 45 on source → on-hand 45, and a -5 `adjust` movement.
        $this->postJson('/api/v1/warehouse/stock/opname', [
            'item_id' => $item->id,
            'warehouse_id' => $source->id,
            'counted_quantity' => 45,
        ])->assertStatus(200);
        $this->assertOnHand($item->id, $source->id, 45.0);

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id,
            'warehouse_id' => $source->id,
            'type' => 'adjust',
            'quantity' => -5,
        ]);

        // Ledger integrity: sum(movements) equals the stored level for every (item, warehouse).
        foreach ([$source->id, $dest->id] as $warehouseId) {
            $this->forTenant($this->tenant->id);
            $ledger = (float) StockMovement::where('item_id', $item->id)
                ->where('warehouse_id', $warehouseId)
                ->sum('quantity');
            $onHand = (float) StockLevel::where('item_id', $item->id)
                ->where('warehouse_id', $warehouseId)
                ->value('quantity');
            $this->assertSame($ledger, $onHand, "Ledger must reconcile with the level for warehouse {$warehouseId}.");
        }
    }

    private function assertOnHand(int $itemId, int $warehouseId, float $expected): void
    {
        $this->forTenant($this->tenant->id);
        $onHand = (float) StockLevel::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity');
        $this->assertSame($expected, $onHand);
    }
}
