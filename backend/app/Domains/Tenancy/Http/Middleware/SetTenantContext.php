<?php

namespace App\Domains\Tenancy\Http\Middleware;

use App\Domains\Tenancy\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs AFTER auth:sanctum on protected routes. Establishes the tenant for both
 * isolation layers (app TenantContext + Postgres GUC) and spatie's team id, from
 * the authenticated user only. A null tenant_id marks a platform super admin.
 */
class SetTenantContext
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $tenantId = $user->tenant_id;
            $isSuperAdmin = $tenantId === null;

            $this->context->set($tenantId, $isSuperAdmin);
            $this->applyToDatabase($tenantId, $isSuperAdmin);

            if ($tenantId !== null) {
                app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);
            }
        }

        return $next($request);
    }

    /**
     * Reset the connection GUC after the response so a pooled/persistent
     * connection never leaks tenant context into the next request.
     */
    public function terminate(Request $request, Response $response): void
    {
        DB::statement("select set_config('app.tenant_id', '', false)");
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        $this->context->clear();
    }

    private function applyToDatabase(?int $tenantId, bool $isSuperAdmin): void
    {
        DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) ($tenantId ?? '')]);
        DB::statement('select set_config(?, ?, false)', ['app.is_super_admin', $isSuperAdmin ? 'on' : 'off']);
    }
}
