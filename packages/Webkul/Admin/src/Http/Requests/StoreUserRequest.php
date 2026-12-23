<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => 'required|email|unique:users,email',
            'name' => 'required',
            'password' => 'nullable',
            'confirm_password' => 'nullable|required_with:password|same:password',
            'role_id' => 'required|integer|exists:roles,id',
            'status' => 'boolean|in:0,1',
            'view_permission' => 'string|in:global,group,individual',
            'groups' => 'required_if:view_permission,group|array',
            'groups.*' => 'integer|exists:groups,id',
        ];
    }
}
