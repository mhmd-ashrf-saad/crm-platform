<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SourceForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('id');

        return [
            'name' => ['required', $id
                ? 'unique:lead_sources,name,'.$id
                : 'unique:lead_sources,name',
            ],
        ];
    }
}
