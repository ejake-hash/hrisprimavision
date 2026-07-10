<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/** Layer 2 tenant isolation (FORCE RLS) for the roster-proposal table. */
return new class extends Migration
{
    public function up(): void
    {
        Rls::enable('roster_periods');
    }

    public function down(): void
    {
        Rls::disable('roster_periods');
    }
};
