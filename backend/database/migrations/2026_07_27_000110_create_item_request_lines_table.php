<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gudang Umum (M12) Fase 6 — item-request line items. `issued_quantity` tracks partial issues. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_request_lines', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->foreignId('item_request_id')->constrained('item_requests')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->decimal('quantity', 16, 2);
            $table->decimal('issued_quantity', 16, 2)->default(0);
            TableConventions::audit($table);
        });

        DB::statement('ALTER TABLE item_request_lines ADD CONSTRAINT ir_lines_qty_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE item_request_lines ADD CONSTRAINT ir_lines_issued_check CHECK (issued_quantity >= 0 AND issued_quantity <= quantity)');
    }

    public function down(): void
    {
        Schema::dropIfExists('item_request_lines');
    }
};
