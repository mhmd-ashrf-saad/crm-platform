<?php

namespace Webkul\Admin\Http\Controllers\Settings;

use Illuminate\View\View;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\WhatsApp\Services\WhatsAppConfigurationStatus;

class WhatsAppController extends Controller
{
    public function __construct(
        protected WhatsAppConfigurationStatus $configurationStatus,
    ) {}

    /**
     * Display which WhatsApp settings are configured, by key name only.
     *
     * Values never reach the view: the status service returns booleans, so a
     * screenshot of this screen is safe to share for support.
     */
    public function index(): View
    {
        return view('admin::settings.whatsapp.index', [
            'status' => $this->configurationStatus->status(),
            'inboundConfigured' => $this->configurationStatus->inboundConfigured(),
            'outboundConfigured' => $this->configurationStatus->outboundConfigured(),
        ]);
    }
}
