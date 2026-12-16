<?php

namespace Webkul\Marketing\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingSuppression extends Model
{
    protected $table = 'marketing_suppressions';

    protected $fillable = [
        'email',
    ];
}
