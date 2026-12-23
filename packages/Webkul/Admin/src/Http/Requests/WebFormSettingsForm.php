<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WebFormSettingsForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'title' => 'required',
            'submit_button_label' => 'required',
            'submit_success_action' => 'required',
            'submit_success_content' => 'required',
            'lead_pipeline_id' => 'nullable|integer|exists:lead_pipelines,id',
            'lead_source_id' => 'nullable|integer|exists:lead_sources,id',
            'user_id' => 'nullable|integer|exists:users,id',
        ];
    }
}
