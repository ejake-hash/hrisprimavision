<?php

namespace App\Domains\Warehouse\Services;

use App\Domains\Warehouse\Models\ItemRequest;
use App\Domains\Warehouse\Models\ItemRequestLine;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Staff item-request lifecycle for Gudang Umum (M12 Fase 6). Owns creation, the
 * status workflow (draft → submitted → approved → issued) and issuing, which posts
 * `out` movements through StockService from the request's warehouse (rejecting when
 * stock is insufficient). Tenant scoping is automatic (BelongsToTenant + FORCE RLS).
 */
class ItemRequestService
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Create a draft request with its lines in one transaction.
     *
     * @param  array{warehouse_id:int, needed_date?:?string, purpose?:?string, lines:array<array{item_id:int, quantity:float|int}>}  $data
     */
    public function create(array $data): ItemRequest
    {
        return DB::transaction(function () use ($data) {
            $user = auth()->user();

            $request = ItemRequest::create([
                'request_number' => $this->nextNumber(),
                'warehouse_id' => $data['warehouse_id'],
                'requester_id' => $user->id,
                'requester_name' => $user->name,
                'status' => ItemRequest::STATUS_DRAFT,
                'needed_date' => $data['needed_date'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->syncLines($request, $data['lines']);

            return $request->refresh()->load('lines');
        });
    }

    /** Replace a draft request's header and lines. Only draft requests are editable. */
    public function update(ItemRequest $request, array $data): ItemRequest
    {
        $this->assertStatus($request, [ItemRequest::STATUS_DRAFT], 'Permintaan hanya dapat diubah saat berstatus draft.');

        return DB::transaction(function () use ($request, $data) {
            $request->update([
                'warehouse_id' => $data['warehouse_id'],
                'needed_date' => $data['needed_date'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $request->lines()->delete();
            $this->syncLines($request, $data['lines']);

            return $request->refresh()->load('lines');
        });
    }

    /** draft → submitted. */
    public function submit(ItemRequest $request): ItemRequest
    {
        $this->assertStatus($request, [ItemRequest::STATUS_DRAFT], 'Hanya permintaan draft yang dapat diajukan.');

        $request->update([
            'status' => ItemRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'updated_by' => auth()->id(),
        ]);

        return $request;
    }

    /** submitted → approved. */
    public function approve(ItemRequest $request, ?string $note = null): ItemRequest
    {
        $this->assertStatus($request, [ItemRequest::STATUS_SUBMITTED], 'Hanya permintaan yang diajukan yang dapat disetujui.');

        $request->update([
            'status' => ItemRequest::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $note,
            'updated_by' => auth()->id(),
        ]);

        return $request;
    }

    /** submitted → rejected. */
    public function reject(ItemRequest $request, ?string $note = null): ItemRequest
    {
        $this->assertStatus($request, [ItemRequest::STATUS_SUBMITTED], 'Hanya permintaan yang diajukan yang dapat ditolak.');

        $request->update([
            'status' => ItemRequest::STATUS_REJECTED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $note,
            'updated_by' => auth()->id(),
        ]);

        return $request;
    }

    /** Cancel a request that has not been issued. */
    public function cancel(ItemRequest $request): ItemRequest
    {
        $this->assertStatus(
            $request,
            [ItemRequest::STATUS_DRAFT, ItemRequest::STATUS_SUBMITTED, ItemRequest::STATUS_APPROVED],
            'Permintaan yang sudah dikeluarkan tidak dapat dibatalkan.',
        );

        $request->update(['status' => ItemRequest::STATUS_CANCELLED, 'updated_by' => auth()->id()]);

        return $request;
    }

    /**
     * Issue goods against an approved (or partially issued) request. Each entry adds to the line's
     * issued quantity and posts a matching `out` stock movement from the request's warehouse.
     * Insufficient stock bubbles up as a RuntimeException from StockService.
     *
     * @param  array<array{line_id:int, quantity:float|int}>  $issues
     */
    public function issue(ItemRequest $request, array $issues): ItemRequest
    {
        $this->assertStatus(
            $request,
            [ItemRequest::STATUS_APPROVED, ItemRequest::STATUS_PARTIALLY_ISSUED],
            'Hanya permintaan yang disetujui yang dapat dikeluarkan.',
        );

        return DB::transaction(function () use ($request, $issues) {
            $lines = $request->lines()->get()->keyBy('id');

            foreach ($issues as $entry) {
                $qty = (float) $entry['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                /** @var ItemRequestLine|null $line */
                $line = $lines->get($entry['line_id']);
                if (! $line) {
                    throw new RuntimeException('Baris permintaan tidak ditemukan.');
                }
                if ($qty > $line->outstanding() + 1e-6) {
                    throw new RuntimeException('Jumlah keluar melebihi sisa permintaan.');
                }

                // Decrement stock first — throws if insufficient, aborting the transaction.
                $this->stock->apply(
                    $line->item_id,
                    $request->warehouse_id,
                    'out',
                    -$qty,
                    ['type' => 'item_request', 'id' => $request->id, 'note' => "Pengeluaran {$request->request_number}"],
                );

                $line->update(['issued_quantity' => (float) $line->issued_quantity + $qty]);
            }

            $request->load('lines');
            $request->update([
                'status' => $request->isFullyIssued()
                    ? ItemRequest::STATUS_ISSUED
                    : ItemRequest::STATUS_PARTIALLY_ISSUED,
                'updated_by' => auth()->id(),
            ]);

            return $request->refresh()->load('lines');
        });
    }

    /** Recreate a request's lines from raw input. */
    private function syncLines(ItemRequest $request, array $lines): void
    {
        foreach ($lines as $line) {
            ItemRequestLine::create([
                'item_request_id' => $request->id,
                'item_id' => $line['item_id'],
                'quantity' => (float) $line['quantity'],
                'issued_quantity' => 0,
                'created_by' => auth()->id(),
            ]);
        }
    }

    /** Sequential request number scoped to the tenant and month, e.g. RQ-202607-0001. */
    private function nextNumber(): string
    {
        $seq = ItemRequest::where('created_at', '>=', now()->startOfMonth())->count() + 1;

        return sprintf('RQ-%s-%04d', now()->format('Ym'), $seq);
    }

    /** @param  array<string>  $allowed */
    private function assertStatus(ItemRequest $request, array $allowed, string $message): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw new RuntimeException($message);
        }
    }
}
