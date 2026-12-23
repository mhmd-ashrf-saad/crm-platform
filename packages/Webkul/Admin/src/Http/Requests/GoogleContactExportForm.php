<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GoogleContactExportForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'filters' => ['sometimes', 'array'],
            'sort' => ['sometimes', 'array'],
        ];
    }
}
