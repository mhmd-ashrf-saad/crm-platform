<label {{ (request()->cookie('dark_mode') ? $attributes->except('style') : $attributes)->merge(['class' => 'mb-1.5 flex items-center gap-1 text-sm font-normal text-gray-800 dark:text-white']) }}>
    {{ $slot }}
</label>
