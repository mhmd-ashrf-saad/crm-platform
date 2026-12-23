<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavedFilterForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('id');

        $userId = auth()->guard()->user()->id;

        $unique = $id
            ? 'unique:datagrid_saved_filters,name,'.$id.',id,src,'.$this->input('src').',user_id,'.$userId
            : 'unique:datagrid_saved_filters,name,NULL,id,src,'.$this->input('src').',user_id,'.$userId;

        return [
            'name' => 'required|'.$unique,
        ];
    }
}
