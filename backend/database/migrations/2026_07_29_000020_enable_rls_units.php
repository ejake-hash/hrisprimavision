<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/** Layer 2 tenant isolation (FORCE RLS) for the org units table. */
return new class extends Migration
{
    public function up(): void
    {
        Rls::enable('units');
    }

    public function down(): void
    {
        Rls::disable('units');
    }
};
