<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Webkul\Core\Contracts\Validations\Code;

class AttributeDefinitionForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('id');

        return [
            'code' => [
                'required',
                'unique:attributes,code,NULL,NULL,entity_type,'.($id ?? request('entity_type')),
                new Code,
            ],
            'name' => 'required',
            'type' => 'required',
            'validation' => 'nullable|in:numeric,email,decimal,url',
        ];
    }
}
