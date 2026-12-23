<?php

namespace Webkul\Core\DataPatch;

interface DataPatch
{
    public function key(): string;

    public function apply(): void;
}
