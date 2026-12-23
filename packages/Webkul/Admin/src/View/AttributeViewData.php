<?php

namespace Webkul\Admin\View;

use Illuminate\Support\Collection;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Repositories\AttributeRepository;

class AttributeViewData
{
    public function __construct(protected AttributeRepository $attributeRepository) {}

    public function attributes(array $conditions): Collection
    {
        return $this->attributeRepository->findWhere($conditions);
    }

    public function sortedAttributes(array $conditions): Collection
    {
        return $this->attributes($conditions)->sortBy('sort_order');
    }

    public function organizationAttribute(): ?Attribute
    {
        $attribute = $this->attributeRepository->findOneWhere([
            'entity_type' => 'persons',
            'code' => 'organization_id',
        ]);

        if ($attribute) {
            $attribute->code = 'person['.$attribute->code.']';
        }

        return $attribute;
    }

    public function optionsFor(Attribute $attribute): Collection
    {
        return $attribute->lookup_type
            ? $this->attributeRepository->getLookUpOptions($attribute->lookup_type)
            : $attribute->options()->orderBy('sort_order')->get();
    }

    public function lookupEntityFor(Attribute $attribute, mixed $value): mixed
    {
        return $this->attributeRepository->getLookUpEntity($attribute->lookup_type, $value);
    }

    public function webFormOptions(mixed $webForm): array
    {
        $options = [];

        foreach ($webForm?->attributes ?? [] as $webFormAttribute) {
            $parentAttribute = $webFormAttribute->attribute;

            if (! $parentAttribute) {
                continue;
            }

            if (in_array($parentAttribute->type, ['checkbox', 'select', 'lookup', 'multiselect'], true)) {
                $options[$parentAttribute->id] = $this->optionsFor($parentAttribute);
            }
        }

        return $options;
    }
}
