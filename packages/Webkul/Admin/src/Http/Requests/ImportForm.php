<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $importers = array_keys(config('importers'));

        return [
            'type' => 'required|in:'.implode(',', $importers),
            'action' => 'required:in:append,delete',
            'validation_strategy' => 'required:in:stop-on-errors,skip-errors',
            'allowed_errors' => 'required|integer|min:0',
            'field_separator' => 'required',
            'file' => $this->isMethod('post')
                ? 'required|mimes:csv,xls,xlsx,txt'
                : 'mimes:csv,xls,xlsx,txt',
        ];
    }
}
