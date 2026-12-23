@php
    $selectedOption = old($attribute->code) ?: $value;
@endphp

<x-admin::form.control-group.controls.inline.multiselect
    ::name="'{{ $attribute->code }}'"
    ::value="'{{ $selectedOption }}'"
    :data="$options"
    rules="required"
    position="left"
    :label="$attribute->name"
    ::errors="errors"
    :placeholder="$attribute->name"
    :url="$url"
    :allow-edit="$allowEdit"
/>
