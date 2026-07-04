<?php

namespace App\Domains\Payroll\Jobs;

use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Context\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Async payroll calculation (FR-PAY-1: "jalan async via queue"). Because there is no request
 * middleware in a queued job, it re-establishes BOTH tenant-isolation layers (app TenantContext
 * + Postgres GUC) for the target tenant before running, and clears them afterwards.
 */
class CalculatePayrollRun implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $tenantId,
        public int $year,
        public int $month,
        public string $type = 'regular',
        public ?string $payDate = null,
    ) {}

    public function handle(PayrollRunService $service, TenantContext $context): void
    {
        // Snapshot the caller's context so we restore it afterwards. On a real queue worker the
        // snapshot is empty; on a synchronous dispatch inside a web request it is the request's
        // tenant — restoring (not clearing) keeps the rest of that request working under RLS.
        $prevGucTenant = DB::selectOne("select current_setting('app.tenant_id', true) as v")->v;
        $prevGucSuper = DB::selectOne("select current_setting('app.is_super_admin', true) as v")->v;
        $prevCtxTenant = $context->id();
        $prevCtxSuper = $context->isSuperAdmin();

        $context->set($this->tenantId, false);
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) $this->tenantId]);

        try {
            $service->calculate($this->year, $this->month, $this->type, $this->payDate);
        } finally {
            DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) ($prevGucTenant ?? '')]);
            DB::statement('select set_config(?, ?, false)', ['app.is_super_admin', $prevGucSuper ?: 'off']);
            $context->set($prevCtxTenant, $prevCtxSuper);
        }
    }
}
