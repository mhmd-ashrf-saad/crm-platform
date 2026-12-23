<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TagForm extends FormRequest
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
                ? 'required|max:50|unique:tags,name,'.$id
                : ['required', 'unique:tags,name', 'max:50'],
        ];
    }
}
