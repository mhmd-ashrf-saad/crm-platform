<?php

namespace Webkul\WebForm\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Lead\Models\SourceProxy;
use Webkul\User\Models\UserProxy;
use Webkul\WebForm\Contracts\WebForm as WebFormContract;

class WebForm extends Model implements WebFormContract
{
    protected $fillable = [
        'form_id',
        'title',
        'description',
        'submit_button_label',
        'submit_success_action',
        'submit_success_content',
        'create_lead',
        'lead_pipeline_id',
        'user_id',
        'lead_source_id',
        'intake_key_hash',
        'intake_key_last_used_at',
        'background_color',
        'form_background_color',
        'form_title_color',
        'form_submit_button_color',
        'attribute_label_color',
    ];

    protected $hidden = [
        'intake_key_hash',
    ];

    protected $casts = [
        'intake_key_last_used_at' => 'datetime',
    ];

    public function attributes()
    {
        return $this->hasMany(WebFormAttributeProxy::modelClass());
    }

    public function user()
    {
        return $this->belongsTo(UserProxy::modelClass());
    }

    public function leadSource()
    {
        return $this->belongsTo(SourceProxy::modelClass(), 'lead_source_id');
    }

    public function leadCaptureRequests()
    {
        return $this->hasMany(LeadCaptureRequestProxy::modelClass());
    }
}
