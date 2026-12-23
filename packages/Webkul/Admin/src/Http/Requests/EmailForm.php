<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmailForm extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'reply_to' => 'required|array|min:1',
            'reply_to.*' => 'email',
            'reply' => 'required',
            'attachments' => 'sometimes|array',
            'attachments.*' => 'file|max:'.config('uploads.mail_attachment_max_kb'),
        ];
    }
}
