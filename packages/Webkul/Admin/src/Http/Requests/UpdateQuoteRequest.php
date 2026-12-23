<?php

namespace Webkul\Admin\Http\Requests;

class UpdateQuoteRequest extends AttributeForm
{
    protected function entityType(): ?string
    {
        return 'quotes';
    }
}
