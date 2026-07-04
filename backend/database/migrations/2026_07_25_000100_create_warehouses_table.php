<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gudang Umum (M12) — warehouses / storage locations. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->string('code', 50);
            $table->string('name');
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            TableConventions::audit($table);
            $table->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
