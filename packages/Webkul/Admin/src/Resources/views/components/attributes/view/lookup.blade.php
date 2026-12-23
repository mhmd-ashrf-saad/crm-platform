<x-admin::form.control-group.controls.inline.lookup 
    ::name="'{{ $attribute->code }}'"
    ::value="'{{ $lookUpEntity?->name }}'"
    :attribute="$attribute"
    position="left"
    :label="$attribute->name"
    ::errors="errors"
    :placeholder="$attribute->name"
    :url="$url"
    :allow-edit="$allowEdit"
    :value-label="$lookUpEntity?->name ?? '--'"
/>
