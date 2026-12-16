<?php

namespace Webkul\Attribute\Models;

use Illuminate\Database\Eloquent\Casts\Attribute as AttributeCast;
use Illuminate\Database\Eloquent\Model;
use Webkul\Attribute\Contracts\Attribute as AttributeContract;

class Attribute extends Model implements AttributeContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'code',
        'name',
        'type',
        'entity_type',
        'lookup_type',
        'is_required',
        'is_unique',
        'quick_add',
        'validation',
        'is_user_defined',
    ];

    /**
     * The display name, in the active locale.
     *
     * A system attribute's name is persisted at install time in the installer's locale, so an
     * English-seeded instance kept English names after the interface switched to Arabic: every
     * label, grid column, validation message and activity-log title built from `name` stayed
     * English. The seeded name is recovered at read time instead: when the stored value is what
     * any shipped locale's seeder wrote for this attribute's code, the attribute was never
     * renamed, so the active locale's translation of that same key is the name. A stored value
     * no locale's seeder wrote is a deliberate rename and is kept verbatim in every locale, as
     * is every user-defined attribute, which has no seeded name to recover.
     */
    protected function name(): AttributeCast
    {
        return AttributeCast::make(
            get: function ($value) {
                if ($value === null
                    || ! empty($this->attributes['is_user_defined'] ?? null)
                    || empty($this->attributes['entity_type'] ?? null)
                    || empty($this->attributes['code'] ?? null)) {
                    return $value;
                }

                $key = 'installer::app.seeders.attributes.'
                    .$this->attributes['entity_type'].'.'
                    .str_replace('_', '-', $this->attributes['code']);

                $localized = trans($key);

                if ($localized === $key) {
                    return $value;
                }

                foreach (array_keys(config('app.available_locales', [])) as $locale) {
                    if (trans($key, [], $locale) === $value) {
                        return $localized;
                    }
                }

                return $value;
            }
        );
    }

    /**
     * Get the options.
     */
    public function options()
    {
        return $this->hasMany(AttributeOptionProxy::modelClass());
    }
}
