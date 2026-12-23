<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MarketingEventForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|max:60',
            'description' => 'required',
            'date' => 'required|date|after_or_equal:today',
        ];
    }
}
