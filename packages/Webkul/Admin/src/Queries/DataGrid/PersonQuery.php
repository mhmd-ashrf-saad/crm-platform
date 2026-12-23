<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\AttributeValue;

class PersonQuery
{
    public function build(Collection $customAttributes): Builder
    {
        $queryBuilder = DB::table('persons')
            ->addSelect(
                'persons.id',
                'persons.name as person_name',
                'persons.emails',
                'persons.contact_numbers',
                'organizations.name as organization',
                'organizations.id as organization_id',
                'tags.name as tag_name'
            )
            ->leftJoin('organizations', 'persons.organization_id', '=', 'organizations.id')
            ->leftJoin('person_tags', 'persons.id', '=', 'person_tags.person_id')
            ->leftJoin('tags', 'tags.id', '=', 'person_tags.tag_id')
            ->groupBy('persons.id');

        // Custom attribute values live in the EAV table; the grid hides them and only export selects them.
        if ($customAttributes->isNotEmpty()) {
            $tablePrefix = DB::getTablePrefix();

            foreach ($customAttributes as $attribute) {
                $valueColumn = AttributeValue::$attributeTypeFields[$attribute->type] ?? 'text_value';

                $queryBuilder->addSelect(DB::raw(
                    '(SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                    ' FROM '.$tablePrefix.'attribute_values'.
                    ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'persons.id'.
                    ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                    ' AND '.$tablePrefix."attribute_values.entity_type = 'persons'".
                    ' LIMIT 1) as '.$attribute->code
                ));
            }
        }

        // Scope to the acting user's data scope; `null` is global, an empty scope hides every person.
        if (($userIds = bouncer()->getAuthorizedUserIds()) !== null) {
            $queryBuilder->whereIn('persons.user_id', $userIds);
        }

        return $queryBuilder;
    }
}
