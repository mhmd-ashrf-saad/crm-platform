<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Contracts\Validations\Code;

class AttributeDefinitionForm extends FormRequest
{
    public function __construct(
        protected AttributeRepository $attributeRepository
    ) {}

    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('id');

        $entityType = $id
            ? ($this->attributeRepository->find($id)?->entity_type ?? $this->input('entity_type'))
            : $this->input('entity_type');

        $uniqueCode = Rule::unique('attributes', 'code')->where('entity_type', $entityType);

        if ($id) {
            $uniqueCode->ignore($id);
        }

        return [
            'code' => [
                'required',
                $uniqueCode,
                new Code,
            ],
            'name' => 'required',
            'type' => 'required',
            'validation' => 'nullable|in:numeric,email,decimal,url',
        ];
    }
}
