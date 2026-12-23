<?php

namespace Webkul\Contact\Queries;

use Illuminate\Database\Eloquent\Builder;
use Webkul\Contact\Models\Person;

class PersonEmailQuery
{
    public function matchingAddress(string $email): Builder
    {
        return Person::query()
            ->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ['%'.addcslashes($email, '%_\\').'%']);
    }
}
