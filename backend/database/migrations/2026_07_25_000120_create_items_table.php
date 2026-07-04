<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gudang Umum (M12) — items (goods). `type` = consumable | asset. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->foreignId('item_category_id')->nullable()->constrained('item_categories')->nullOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->string('unit', 20)->default('pcs');
            $table->decimal('min_stock', 14, 2)->default(0);
            $table->string('type')->default('consumable');
            $table->boolean('is_active')->default(true);
            TableConventions::audit($table);
            $table->unique(['tenant_id', 'code']);
        });

        DB::statement("ALTER TABLE items ADD CONSTRAINT items_type_check CHECK (type IN ('consumable', 'asset'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
