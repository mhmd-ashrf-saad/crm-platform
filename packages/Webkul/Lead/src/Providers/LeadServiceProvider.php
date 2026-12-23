<?php

namespace Webkul\Lead\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\DataPatch\DataPatchRegistry;
use Webkul\Lead\DataPatches\BackfillLeadPipelineStageIdsPatch;
use Webkul\Lead\DataPatches\BackfillLeadPipelineStageNamesPatch;
use Webkul\Lead\DataPatches\RenameSeededArabicValuesPatch;

class LeadServiceProvider extends ServiceProvider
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
            BackfillLeadPipelineStageNamesPatch::class,
            BackfillLeadPipelineStageIdsPatch::class,
            RenameSeededArabicValuesPatch::class,
        ]);
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register() {}
}
