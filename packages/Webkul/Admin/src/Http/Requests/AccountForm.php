<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AccountForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required',
            'email' => 'email|unique:users,email,'.auth()->guard('user')->user()->id,
            'password' => 'nullable|min:6|confirmed',
            'current_password' => 'required|min:6',
            'image.*' => 'nullable|mimes:bmp,jpeg,jpg,png,webp',
            'ui_row_height' => 'nullable|in:32,44',
        ];
    }
}
