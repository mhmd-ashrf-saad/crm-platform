<?php

namespace Webkul\Admin\Http\Controllers\Settings;

use Illuminate\View\View;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\WhatsApp\Services\WhatsAppSettingsStatus;

class WhatsAppController extends Controller
{
    /**
     * Display which WhatsApp environment variables are set.
     *
     * Only variable names and configured booleans reach the view; the
     * status service never returns a configured value.
     */
    public function index(WhatsAppSettingsStatus $status): View
    {
        return view('admin::settings.whatsapp.index', [
            'variables' => $status->variables(),
            'inboundConfigured' => $status->inboundConfigured(),
            'outboundConfigured' => $status->outboundConfigured(),
        ]);
    }
}
