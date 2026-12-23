<?php

namespace Webkul\Admin\Http\Requests;

class ProductForm extends AttributeForm
{
    protected function entityType(): ?string
    {
        return 'products';
    }
}
