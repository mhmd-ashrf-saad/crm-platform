<li {{ $attributes->merge([
    'class' => 'cursor-pointer px-5 py-2 text-sm text-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-950 ',
    'role' => 'menuitem',
    'tabindex' => '0',
    '@keydown.enter.prevent' => '$event.currentTarget.click()',
    '@keydown.space.prevent' => '$event.currentTarget.click()',
]) }}>
    {{ $slot }}
</li>
