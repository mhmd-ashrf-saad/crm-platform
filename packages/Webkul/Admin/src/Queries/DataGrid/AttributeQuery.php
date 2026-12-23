<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AttributeQuery
{
    public function build(): Builder
    {
        return DB::table('attributes')
            ->select(
                'attributes.id',
                'attributes.code',
                'attributes.name',
                'attributes.type',
                'attributes.entity_type',
                'attributes.quick_add',
                'attributes.is_user_defined as attribute_type'
            )
            ->where('entity_type', '<>', 'locations');
    }
}
