@props([
    'customAttributes' => [],
    'entity'           => null,
    'canAddNew'        => true,
])

@foreach ($customAttributes as $attribute)
    @php
        $validations = [];

        if ($attribute->is_required) {
            $validations[] = 'required';
        }

        if ($attribute->type == 'price') {
            $validations[] = 'decimal';
        }

        $validations[] = $attribute->validation;

        $validations = implode('|', array_filter($validations));

        // The model's `name` accessor resolves a system attribute's seeded (install-locale)
        // name into the active locale and keeps a deliberate rename, so the label is read
        // from the model instead of re-deriving the seeder key here -- which also used to
        // override a renamed attribute with the seeded translation.
        $label = $attribute->name;
    @endphp

    <x-admin::form.control-group class="t-form-field">
        <x-admin::form.control-group.label
            for="{{ $attribute->code }}"
            :class="$attribute->is_required ? 'required' : ''"
        >
            {{ $label }}

            @if ($attribute->type == 'price')
                <span class="t-form-field__hint currency-code">({{ core()->currencySymbol(config('app.currency')) }})</span>
            @endif
        </x-admin::form.control-group.label>

        @if (isset($attribute))
            <x-admin::attributes.edit.index
                :attribute="$attribute"
                :validations="$validations"
                :value="isset($entity) ? $entity[$attribute->code] : null"
                :can-add-new="$canAddNew"
            />
        @endif

        <x-admin::form.control-group.error :control-name="$attribute->code" />
    </x-admin::form.control-group>
@endforeach