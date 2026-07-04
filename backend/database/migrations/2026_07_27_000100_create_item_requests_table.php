<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gudang Umum (M12) Fase 6 — staff item requests (self-service → approval → issue/OUT). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_requests', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table);
            $table->string('request_number', 50);
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->unsignedBigInteger('requester_id');
            $table->string('requester_name');
            $table->string('status')->default('draft');
            $table->date('needed_date')->nullable();
            $table->string('purpose')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->string('approval_note')->nullable();
            TableConventions::audit($table);
            $table->unique(['tenant_id', 'request_number']);
        });

        DB::statement("ALTER TABLE item_requests ADD CONSTRAINT item_requests_status_check CHECK (status IN ('draft', 'submitted', 'approved', 'partially_issued', 'issued', 'rejected', 'cancelled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('item_requests');
    }
};
