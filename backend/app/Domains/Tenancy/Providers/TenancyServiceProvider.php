<?php

namespace App\Domains\Tenancy\Providers;

use App\Domains\Tenancy\Context\TenantContext;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One tenant context per request lifecycle.
        $this->app->singleton(TenantContext::class);
    }

    public function boot(): void
    {
        //
    }
}
