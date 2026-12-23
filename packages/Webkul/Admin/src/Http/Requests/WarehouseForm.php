<?php

namespace Webkul\Admin\Http\Requests;

class WarehouseForm extends AttributeForm
{
    protected function entityType(): ?string
    {
        return 'warehouses';
    }
}
