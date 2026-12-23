<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Webkul\Admin\Rules\MenuPermissionWithParent;

class RoleForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'name' => 'required',
            'permission_type' => 'required|in:all,custom',
            'description' => 'required',
        ];

        if ($this->input('permission_type') === 'custom') {
            $rules['permissions'] = $this->isMethod('post')
                ? ['bail', 'required', new MenuPermissionWithParent]
                : ['bail', 'required_if:permission_type,custom', new MenuPermissionWithParent];
        }

        return $rules;
    }

    public function messages()
    {
        $message = trans('admin::app.settings.roles.index.permissions-required');

        return $this->isMethod('post')
            ? ['permissions.required' => $message]
            : ['permissions.required_if' => $message];
    }
}
