<script setup>
import { computed } from 'vue';
import { UI_ICONS_EXTRA } from './icons-extra.js';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 20 },
    strokeWidth: { type: [Number, String], default: 1.8 },
    directional: { type: Boolean, default: false },
});

const ICONS = {
    ...UI_ICONS_EXTRA,
    'menu': ['M4 6h16M4 12h16M4 18h16'],
    'close': ['M6 6l12 12M18 6L6 18'],
    'chevron-left': ['M15 6l-6 6 6 6'],
    'chevron-down': ['M6 9l6 6 6-6'],
    'chevron-up': ['M6 15l6-6 6 6'],
    'moon': ['M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z'],
    'sun': ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z', 'M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4'],
    'dashboard': ['M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
    'leads': ['M3 5h18l-7 8v6l-4 2v-8L3 5Z'],
    'quote': ['M7 3h7l4 4v14H7zM14 3v4h4M10 12h5M10 16h5'],
    'mail': ['M3 6h18v12H3zM3 7l9 6 9-6'],
    'activity': ['M3 12h4l3 8 4-16 3 8h4'],
    'contact': ['M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z', 'M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a5.5 5.5 0 0 1 3.5 6'],
    'product': ['M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3ZM4 7.5l8 4.5 8-4.5M12 12v9'],
    'settings': ['M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z', 'M19.4 13.5l1.8 1.1-1.8 3.1-2-.7a7 7 0 0 1-1.7 1l-.3 2.1h-3.6l-.3-2.1a7 7 0 0 1-1.7-1l-2 .7-1.8-3.1 1.8-1.1a7 7 0 0 1 0-2l-1.8-1.1 1.8-3.1 2 .7a7 7 0 0 1 1.7-1l.3-2.1h3.6l.3 2.1a7 7 0 0 1 1.7 1l2-.7 1.8 3.1-1.8 1.1a7 7 0 0 1 0 2Z'],
    'user': ['M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M4.5 21a7.5 7.5 0 0 1 15 0'],
    'logout': ['M10 4H5v16h5M14 8l4 4-4 4M18 12H9'],
    'search': ['M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13ZM15.5 15.5L20 20'],
    'plus': ['M12 5v14M5 12h14'],
    'bell': ['M6 16V11a6 6 0 1 1 12 0v5l2 2H4l2-2ZM10 20a2 2 0 0 0 4 0'],
    'check': ['M5 12l5 5 9-10'],
    'dot': ['M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z'],
    'minus': ['M5 12h14'],
    'filter': ['M4 5h16l-6 7v6l-4 2v-8L4 5Z'],
    'columns': ['M4 5h16v14H4zM9 5v14M15 5v14'],
    'arrow-up': ['M12 19V5M6 11l6-6 6 6'],
    'arrow-down': ['M12 5v14M6 13l6 6 6-6'],
    'arrow-up-down': ['M8 7l4-4 4 4M8 17l4 4 4-4M12 3v18'],
    'export': ['M12 15V4M8 8l4-4 4 4', 'M5 14v5h14v-5'],
    'trash': ['M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13', 'M10 11v5M14 11v5'],
    'edit': ['M4 20h4L20 8l-4-4L4 16v4Z', 'M14 6l4 4'],
    'eye': ['M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z'],
    'more': ['M6 12h.01M12 12h.01M18 12h.01'],
    'chevron-right': ['M9 6l6 6-6 6'],
    'external': ['M14 5h5v5M19 5l-8 8M10 5H5v14h14v-5'],
    'grip': ['M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01'],
    'info': ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M12 11v5M12 8h.01'],
};

const paths = computed(() => ICONS[props.name] || ICONS.dot);
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="t-icon"
        :class="[`t-icon--${name}`, { 't-icon--directional': directional }]"
        aria-hidden="true"
        focusable="false"
    >
        <path v-for="(d, index) in paths" :key="index" :d="d" />
    </svg>
</template>
