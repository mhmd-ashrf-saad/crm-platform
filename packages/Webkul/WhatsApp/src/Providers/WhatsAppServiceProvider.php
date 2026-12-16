<?php

namespace Webkul\WhatsApp\Providers;

use Illuminate\Support\ServiceProvider;
use Webkul\WhatsApp\Contracts\WhatsAppTransport;
use Webkul\WhatsApp\Services\MetaWhatsAppTransport;

class WhatsAppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/routes.php');

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->register(ModuleServiceProvider::class);
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/whatsapp.php', 'whatsapp');

        $this->mergeConfigFrom(dirname(__DIR__).'/Config/menu.php', 'menu.admin');

        $this->mergeConfigFrom(dirname(__DIR__).'/Config/acl.php', 'acl');

        $this->app->bind(WhatsAppTransport::class, MetaWhatsAppTransport::class);
    }
}
