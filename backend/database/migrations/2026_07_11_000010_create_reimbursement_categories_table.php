<?php

use App\Domains\Tenancy\Support\Blueprint\TableConventions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reimbursement categories per tenant (FR-RB). `taxable` decides whether a payroll-paid claim adds
 * to PPh bruto; `max_amount` caps a single claim. FORCE RLS via enable_rls_m3c.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reimbursement_categories', function (Blueprint $table) {
            $table->id();
            TableConventions::tenant($table, index: false);
            $table->string('code');
            $table->string('name');
            $table->boolean('requires_receipt')->default(true);
            $table->boolean('taxable')->default(false);
            $table->decimal('max_amount', 18, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reimbursement_categories');
    }
};
