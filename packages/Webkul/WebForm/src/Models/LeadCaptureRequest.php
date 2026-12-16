<?php

namespace Webkul\WebForm\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Lead\Models\LeadProxy;
use Webkul\WebForm\Contracts\LeadCaptureRequest as LeadCaptureRequestContract;

class LeadCaptureRequest extends Model implements LeadCaptureRequestContract
{
    protected $table = 'lead_capture_requests';

    protected $fillable = [
        'web_form_id',
        'idempotency_key',
        'lead_id',
        'person_id',
    ];

    public function webForm()
    {
        return $this->belongsTo(WebFormProxy::modelClass());
    }

    public function lead()
    {
        return $this->belongsTo(LeadProxy::modelClass());
    }

    public function person()
    {
        return $this->belongsTo(PersonProxy::modelClass());
    }
}
