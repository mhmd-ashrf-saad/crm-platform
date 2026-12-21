<label {{ (request()->cookie('dark_mode') ? $attributes->except('style') : $attributes)->merge(['class' => 't-field__label']) }}>
    {{ $slot }}
</label>
