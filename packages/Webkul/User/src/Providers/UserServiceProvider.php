<?php

namespace Webkul\User\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\DataPatch\DataPatchRegistry;
use Webkul\User\DataPatches\GrantExportPermissionsToCustomRolesPatch;
use Webkul\User\DataPatches\SeedManagerAndRestrictedRolesPatch;

class UserServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(Router $router)
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->make(DataPatchRegistry::class)->register([
            GrantExportPermissionsToCustomRolesPatch::class,
            SeedManagerAndRestrictedRolesPatch::class,
        ]);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register() {}
}
