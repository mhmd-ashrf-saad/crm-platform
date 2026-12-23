<?php

namespace Webkul\Attribute\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Webkul\Attribute\DataPatches\BackfillAttributeValuesUniqueIdPatch;
use Webkul\Core\DataPatch\DataPatchRegistry;

class AttributeServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(Router $router)
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->make(DataPatchRegistry::class)->register(BackfillAttributeValuesUniqueIdPatch::class);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->registerConfig();
    }

    /**
     * Register package config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/attribute_lookups.php', 'attribute_lookups'
        );
    }
}
