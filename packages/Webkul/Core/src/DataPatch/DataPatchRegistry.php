<?php

namespace Webkul\Core\DataPatch;

class DataPatchRegistry
{
    protected array $patches = [];

    public function register(string|array $patches): void
    {
        foreach ((array) $patches as $patch) {
            if (! in_array($patch, $this->patches, true)) {
                $this->patches[] = $patch;
            }
        }
    }

    public function all(): array
    {
        return $this->patches;
    }
}
