<?php

namespace Webkul\Admin\Http\Requests;

class PersonForm extends AttributeForm
{
    protected function entityType(): ?string
    {
        return 'persons';
    }
}
