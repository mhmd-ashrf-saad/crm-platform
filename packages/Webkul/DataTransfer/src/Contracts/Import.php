<?php

namespace Webkul\DataTransfer\Contracts;

use Illuminate\Database\Eloquent\Relations\HasMany;

interface Import
{
    public function batches(): HasMany;
}
