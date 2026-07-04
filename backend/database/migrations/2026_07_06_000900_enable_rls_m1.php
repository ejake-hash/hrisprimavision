<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/** Layer 2 tenant isolation (FORCE RLS) for all Core HR tables. */
return new class extends Migration
{
    private array $tables = [
        'departments',
        'job_levels',
        'positions',
        'employees',
        'employee_contracts',
        'employee_families',
        'employee_bank_accounts',
        'employment_histories',
        'employee_documents',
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
