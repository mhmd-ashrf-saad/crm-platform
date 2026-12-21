@props([
    'attribute',
    'value' => null,
])

@php
    $options = $attribute->lookup_type
        ? app('Webkul\Attribute\Repositories\AttributeRepository')->getLookUpOptions($attribute->lookup_type)
        : $attribute->options()->orderBy('sort_order')->get();

    $selectedOption = old($attribute->code, $value);
    $selectedOption = is_array($selectedOption)
        ? $selectedOption
        : explode(',', (string) $selectedOption);
    $selectedOption = array_map('strval', $selectedOption);
@endphp

<input type="hidden" name="{{ $attribute->code }}" />

<div class="t-check-group" role="group" aria-label="{{ $attribute->name }}">
    @foreach ($options as $option)
        <label class="t-check-option" for="{{ $attribute->code }}-{{ $option->id }}">
            <input
                type="checkbox"
                class="t-checkbox"
                id="{{ $attribute->code }}-{{ $option->id }}"
                name="{{ $attribute->code }}[]"
                value="{{ $option->id }}"
                @checked(in_array((string) $option->id, $selectedOption, true))
            />

            <span>{{ $option->name }}</span>
        </label>
    @endforeach
</div>
