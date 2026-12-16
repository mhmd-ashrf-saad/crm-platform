<?php

namespace Webkul\WhatsApp\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\WhatsApp\Models\WhatsAppMessage;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        WhatsAppMessage::class,
    ];
}
