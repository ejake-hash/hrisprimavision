<?php

namespace App\Domains\Warehouse\Services;

use App\Domains\Warehouse\Models\PurchaseOrder;
use App\Domains\Warehouse\Models\PurchaseOrderLine;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Purchase-order lifecycle for Gudang Umum (M12 Fase 5). Owns creation, the
 * status workflow (draft → submitted → approved → received) and goods receipt,
 * which posts `in` movements through StockService referencing the PO. Tenant
 * scoping is automatic (BelongsToTenant + FORCE RLS) — never filter on tenant.
 */
class ProcurementService
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Create a draft PO with its lines in one transaction. `total_amount` is derived from the lines.
     *
     * @param  array{supplier_id:int, warehouse_id:int, order_date:string, expected_date?:?string, notes?:?string, lines:array<array{item_id:int, quantity:float|int, unit_price?:float|int}>}  $data
     */
    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $po = PurchaseOrder::create([
                'po_number' => $this->nextNumber(),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'status' => PurchaseOrder::STATUS_DRAFT,
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->syncLines($po, $data['lines']);

            return $po->refresh()->load('lines');
        });
    }

    /**
     * Replace a draft PO's header and lines. Only draft POs are editable.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $po, array $data): PurchaseOrder
    {
        $this->assertStatus($po, [PurchaseOrder::STATUS_DRAFT], 'PO hanya dapat diubah saat berstatus draft.');

        return DB::transaction(function () use ($po, $data) {
            $po->update([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $po->lines()->delete();
            $this->syncLines($po, $data['lines']);

            return $po->refresh()->load('lines');
        });
    }

    /** draft → submitted. */
    public function submit(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus($po, [PurchaseOrder::STATUS_DRAFT], 'Hanya PO draft yang dapat diajukan.');

        $po->update([
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'updated_by' => auth()->id(),
        ]);

        return $po;
    }

    /** submitted → approved. */
    public function approve(PurchaseOrder $po, ?string $note = null): PurchaseOrder
    {
        $this->assertStatus($po, [PurchaseOrder::STATUS_SUBMITTED], 'Hanya PO yang diajukan yang dapat disetujui.');

        $po->update([
            'status' => PurchaseOrder::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $note,
            'updated_by' => auth()->id(),
        ]);

        return $po;
    }

    /** submitted → rejected. */
    public function reject(PurchaseOrder $po, ?string $note = null): PurchaseOrder
    {
        $this->assertStatus($po, [PurchaseOrder::STATUS_SUBMITTED], 'Hanya PO yang diajukan yang dapat ditolak.');

        $po->update([
            'status' => PurchaseOrder::STATUS_REJECTED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $note,
            'updated_by' => auth()->id(),
        ]);

        return $po;
    }

    /** Cancel a PO that has not been received. */
    public function cancel(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus(
            $po,
            [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_SUBMITTED, PurchaseOrder::STATUS_APPROVED],
            'PO yang sudah/menerima barang tidak dapat dibatalkan.',
        );

        $po->update(['status' => PurchaseOrder::STATUS_CANCELLED, 'updated_by' => auth()->id()]);

        return $po;
    }

    /**
     * Receive goods against an approved (or partially received) PO. Each entry adds to the line's
     * received quantity and posts a matching `in` stock movement into the PO's warehouse.
     *
     * @param  array<array{line_id:int, quantity:float|int}>  $receipts
     */
    public function receive(PurchaseOrder $po, array $receipts): PurchaseOrder
    {
        $this->assertStatus(
            $po,
            [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED],
            'Hanya PO yang disetujui yang dapat menerima barang.',
        );

        return DB::transaction(function () use ($po, $receipts) {
            $lines = $po->lines()->get()->keyBy('id');

            foreach ($receipts as $entry) {
                $qty = (float) $entry['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                /** @var PurchaseOrderLine|null $line */
                $line = $lines->get($entry['line_id']);
                if (! $line) {
                    throw new RuntimeException('Baris PO tidak ditemukan.');
                }
                if ($qty > $line->outstanding() + 1e-6) {
                    throw new RuntimeException('Jumlah terima melebihi sisa pesanan.');
                }

                $line->update(['received_quantity' => (float) $line->received_quantity + $qty]);

                $this->stock->apply(
                    $line->item_id,
                    $po->warehouse_id,
                    'in',
                    $qty,
                    ['type' => 'purchase_order', 'id' => $po->id, 'note' => "Penerimaan PO {$po->po_number}"],
                );
            }

            $po->load('lines');
            $po->update([
                'status' => $po->isFullyReceived()
                    ? PurchaseOrder::STATUS_RECEIVED
                    : PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                'updated_by' => auth()->id(),
            ]);

            return $po->refresh()->load('lines');
        });
    }

    /** Recreate a PO's lines from raw input and refresh the header total. */
    private function syncLines(PurchaseOrder $po, array $lines): void
    {
        $total = 0.0;

        foreach ($lines as $line) {
            $qty = (float) $line['quantity'];
            $price = (float) ($line['unit_price'] ?? 0);
            $total += $qty * $price;

            PurchaseOrderLine::create([
                'purchase_order_id' => $po->id,
                'item_id' => $line['item_id'],
                'quantity' => $qty,
                'unit_price' => $price,
                'received_quantity' => 0,
                'created_by' => auth()->id(),
            ]);
        }

        $po->update(['total_amount' => $total]);
    }

    /** Sequential PO number scoped to the tenant and month, e.g. PO-202607-0001. */
    private function nextNumber(): string
    {
        $seq = PurchaseOrder::where('created_at', '>=', now()->startOfMonth())->count() + 1;

        return sprintf('PO-%s-%04d', now()->format('Ym'), $seq);
    }

    /** @param  array<string>  $allowed */
    private function assertStatus(PurchaseOrder $po, array $allowed, string $message): void
    {
        if (! in_array($po->status, $allowed, true)) {
            throw new RuntimeException($message);
        }
    }
}
