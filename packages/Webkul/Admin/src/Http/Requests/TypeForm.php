<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TypeForm extends FormRequest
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
                ? 'unique:lead_types,name,'.$id
                : 'unique:lead_types,name',
            ],
        ];
    }
}
