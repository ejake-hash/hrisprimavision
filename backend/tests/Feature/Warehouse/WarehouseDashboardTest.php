<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Warehouse\Models\Item;
use App\Domains\Warehouse\Models\PurchaseOrder;
use App\Domains\Warehouse\Models\PurchaseOrderLine;
use App\Domains\Warehouse\Models\StockLevel;
use App\Domains\Warehouse\Models\StockMovement;
use App\Domains\Warehouse\Models\Supplier;
use App\Domains\Warehouse\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class WarehouseDashboardTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    private Warehouse $warehouse;

    private Item $bought;

    private Item $scarce;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);

        $this->warehouse = Warehouse::create(['code' => 'WH-01', 'name' => 'Gudang Pusat']);
        $supplier = Supplier::create(['code' => 'SUP-01', 'name' => 'PT Supply']);

        // Item bought & in stock: 10 on-hand @ avg cost 5000 → value 50 000.
        $this->bought = Item::create(['code' => 'ITM-1', 'name' => 'Kertas', 'unit' => 'rim', 'min_stock' => 0]);
        StockLevel::create(['item_id' => $this->bought->id, 'warehouse_id' => $this->warehouse->id, 'quantity' => 10]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-X', 'supplier_id' => $supplier->id, 'warehouse_id' => $this->warehouse->id,
            'status' => PurchaseOrder::STATUS_RECEIVED, 'order_date' => '2026-07-01', 'total_amount' => 50000,
        ]);
        PurchaseOrderLine::create([
            'purchase_order_id' => $po->id, 'item_id' => $this->bought->id,
            'quantity' => 10, 'unit_price' => 5000, 'received_quantity' => 10,
        ]);

        // Item below its minimum: min_stock 100, on-hand 0 → low stock, shortfall 100.
        $this->scarce = Item::create(['code' => 'ITM-2', 'name' => 'Tinta', 'unit' => 'botol', 'min_stock' => 100]);

        // A couple of movements for the mutation report.
        StockMovement::create(['item_id' => $this->bought->id, 'warehouse_id' => $this->warehouse->id, 'type' => 'in', 'quantity' => 10, 'moved_at' => now()]);
        StockMovement::create(['item_id' => $this->bought->id, 'warehouse_id' => $this->warehouse->id, 'type' => 'out', 'quantity' => -3, 'moved_at' => now()]);
    }

    public function test_overview_reports_value_and_low_stock(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $res = $this->getJson('/api/v1/warehouse/dashboard')->assertOk();

        $res->assertJsonPath('summary.total_items', 2)
            ->assertJsonPath('summary.inventory_value', 50000)
            ->assertJsonPath('summary.low_stock_count', 1)
            ->assertJsonPath('low_stock.0.code', 'ITM-2')
            ->assertJsonPath('low_stock.0.shortfall', 100)
            ->assertJsonPath('top_value.0.code', 'ITM-1')
            ->assertJsonPath('top_value.0.avg_cost', 5000)
            ->assertJsonPath('top_value.0.value', 50000);
    }

    public function test_mutations_report_sums_by_type(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $this->getJson('/api/v1/warehouse/mutations')->assertOk()
            ->assertJsonPath('by_type.in.quantity', 10)
            ->assertJsonPath('by_type.in.count', 1)
            ->assertJsonPath('by_type.out.quantity', -3)
            ->assertJsonPath('by_type.out.count', 1);
    }

    public function test_dashboard_requires_view_permission(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->getJson('/api/v1/warehouse/dashboard')->assertForbidden();
        $this->getJson('/api/v1/warehouse/mutations')->assertForbidden();
    }
}
