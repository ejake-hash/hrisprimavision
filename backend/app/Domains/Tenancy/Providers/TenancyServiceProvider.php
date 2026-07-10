<?php

namespace App\Domains\Tenancy\Providers;

use App\Domains\Tenancy\Context\TenantContext;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One tenant context per request lifecycle.
        $this->app->singleton(TenantContext::class);

        // Per-tenant settings accessor; singleton so its loaded map is cached
        // per tenant for the request (invalidated on write).
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        //
    }
}
