<?php

namespace Webkul\Admin\Http\Requests;

class QuoteForm extends AttributeForm
{
    public function rules()
    {
        $rules = parent::rules();

        if ($this->isMethod('post') && $this->has('quick_add')) {
            return $rules;
        }

        return array_merge($rules, [
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'required|numeric|min:0',
            'items.*.tax_amount' => 'required|numeric|min:0',
            'items.*.final_total' => 'required|numeric|min:0',
        ]);
    }

    protected function entityType(): ?string
    {
        return 'quotes';
    }
}
