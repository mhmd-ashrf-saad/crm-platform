@props([
    'isActive' => true,
])

<div {{ $attributes->merge(['class' => 'box-shadow rounded-lg border border-gray-300 dark:border-gray-800 bg-white dark:bg-gray-900']) }}>
    <v-accordion
        is-active="{{ $isActive }}"
        {{ $attributes }}
    >
        <x-admin::shimmer.accordion class="h-[271px] w-[360px]" />

        @isset($header)
            <template v-slot:header="{ toggle, isOpen, contentId }">
                <button
                    type="button"
                    {{ $header->attributes->merge(['class' => 'flex w-full cursor-pointer items-center justify-between p-1.5 text-start']) }}
                    :aria-expanded="isOpen ? 'true' : 'false'"
                    :aria-controls="contentId"
                    @click="toggle"
                >
                    {{ $header }}

                    <span
                        :class="`cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-100 dark:hover:bg-gray-950 ${isOpen ? 'icon-up-arrow' : 'icon-down-arrow'}`"
                    ></span>
                </button>
            </template>
        @endisset

        @isset($content)
            <template v-slot:content="{ isOpen, contentId }">
                <div
                    {{ $content->attributes->merge(['class' => 'px-4 pb-4']) }}
                    :id="contentId"
                    v-show="isOpen"
                >
                    {{ $content }}
                </div>
            </template>
        @endisset
    </v-accordion>
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-accordion-template"
    >
        <div>
            <slot
                name="header"
                :toggle="toggle"
                :isOpen="isOpen"
                :contentId="contentId"
            >
                Default Header
            </slot>

            <slot
                name="content"
                :isOpen="isOpen"
                :contentId="contentId"
            >
                Default Content
            </slot>
        </div>
    </script>

    <script type="module">
        let vAccordionCounter = 0;

        app.component('v-accordion', {
            template: '#v-accordion-template',

            props: [
                'isActive',
            ],

            data() {
                return {
                    isOpen: this.isActive,

                    contentId: 'v-accordion-content-' + (++vAccordionCounter),
                };
            },

            methods: {
                toggle() {
                    this.isOpen = ! this.isOpen;

                    this.$emit('toggle', { isActive: this.isOpen });
                },
            },
        });
    </script>
@endPushOnce
