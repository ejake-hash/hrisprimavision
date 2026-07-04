<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/** Layer 2 tenant isolation (FORCE RLS) for M3 Reimbursement tables. */
return new class extends Migration
{
    private array $tables = [
        'reimbursement_categories',
        'reimbursement_requests',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Rls::enable($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            Rls::disable($table);
        }
    }
};
