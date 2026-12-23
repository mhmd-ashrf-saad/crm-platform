<?php

namespace Webkul\Contact\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Webkul\Contact\DataPatches\BackfillPersonUniqueIdPatch;
use Webkul\Core\DataPatch\DataPatchRegistry;

class ContactServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(Router $router)
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->make(DataPatchRegistry::class)->register(BackfillPersonUniqueIdPatch::class);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register() {}
}
