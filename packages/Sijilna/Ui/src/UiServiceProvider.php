<?php

namespace Sijilna\Ui;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class UiServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sijilna-ui');

        Blade::anonymousComponentNamespace('sijilna-ui::components', 'sijilna-ui');
    }
}
