<?php

namespace Webkul\Admin\Http\Requests;

class OrganizationForm extends AttributeForm
{
    protected function entityType(): ?string
    {
        return 'organizations';
    }
}
