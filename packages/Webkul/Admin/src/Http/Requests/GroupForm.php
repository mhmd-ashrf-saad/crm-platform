<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GroupForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('id');

        return [
            'name' => $id
                ? 'required|max:50|unique:groups,name,'.$id
                : 'required|unique:groups,name|max:50',
            'description' => 'required|max:250',
        ];
    }
}
