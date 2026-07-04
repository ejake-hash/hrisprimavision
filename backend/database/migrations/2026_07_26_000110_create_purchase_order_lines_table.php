<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gudang Umum (M12) Fase 5 — purchase-order line items. `received_quantity` tracks partial receipts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->decimal('quantity', 16, 2);
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('received_quantity', 16, 2)->default(0);
            TableConventions::audit($table);
        });

        DB::statement('ALTER TABLE purchase_order_lines ADD CONSTRAINT po_lines_qty_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE purchase_order_lines ADD CONSTRAINT po_lines_received_check CHECK (received_quantity >= 0 AND received_quantity <= quantity)');
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_lines');
    }
};
