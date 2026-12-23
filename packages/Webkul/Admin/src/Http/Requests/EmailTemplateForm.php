<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmailTemplateForm extends FormRequest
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
                ? 'required|unique:email_templates,name,'.$id
                : 'required|unique:email_templates,name',
            'subject' => 'required',
            'content' => 'required',
        ];
    }
}
