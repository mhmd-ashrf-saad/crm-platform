<?php

namespace Webkul\WebForm\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class WebFormQuery
{
    public function build(): Builder
    {
        return DB::table('web_forms')
            ->addSelect(
                'web_forms.id',
                'web_forms.title',
            );
    }
}
