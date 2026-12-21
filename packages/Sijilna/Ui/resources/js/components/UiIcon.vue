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
    'calendar': ['M4 6h16v14H4zM8 3v4M16 3v4M4 10h16'],
    'list': ['M8 6h9M8 12h9M8 18h9M4 6h.01M4 12h.01M4 18h.01'],
    'paperclip': ['M20 11l-8.5 8.5a5 5 0 0 1-7-7L13 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 6'],
    'file': ['M7 3h7l4 4v14H7zM14 3v4h4'],
    'image': ['M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5', 'M9 9h.01'],
    'video': ['M4 6h11v12H4zM15 10l5-3v10l-5-3z'],
    'download': ['M12 4v11M8 11l4 4 4-4M5 19h14'],
    'reply': ['M9 8L4 13l5 5', 'M4 13h9a7 7 0 0 1 7 7'],
    'reply-all': ['M7 8L2 13l5 5', 'M12 8L7 13l5 5', 'M7 13h9a6 6 0 0 1 6 6'],
    'forward': ['M15 8l5 5-5 5', 'M20 13h-9a7 7 0 0 0-7 7'],
    'send': ['M21 3L10 14M21 3l-7 18-4-7-7-4 18-7z'],
    'clock': ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M12 7v5l3 2'],
    'folder': ['M3 6h7l2 2h9v11H3z'],
    'inbox': ['M4 5h16v10h-5l-1 2h-4l-1-2H4z', 'M4 15v4h16v-4'],
    'archive': ['M3 5h18v4H3zM5 9v11h14V9M10 13h4'],
    'restore': ['M4 12a8 8 0 1 0 2.5-5.8', 'M4 5v4h4'],
    'link': ['M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1', 'M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1-1'],
    'unlink': ['M5 5l4 4M15 15l4 4M9 9L7 11a4 4 0 0 0 5.7 5.7L15 15M15 9l2-2a4 4 0 0 0-5.7-5.7L10 3'],
    'building': ['M5 21V4h10v17M15 9h4v12M3 21h18M8 8h4M8 12h4M8 16h4'],
    'refresh': ['M20 12a8 8 0 1 1-2.3-5.6', 'M20 4v4h-4'],
    'warning': ['M12 3l9 17H3L12 3z', 'M12 10v5M12 17h.01'],
    'tag': ['M3 12V4h8l10 10-8 8L3 12z', 'M7.5 8.5h.01'],
    'location': ['M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11Z', 'M12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
    'phone': ['M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1Z'],
    'mail-open': ['M3 10l9-7 9 7v11H3z', 'M3 10l9 7 9-7'],
    'users': ['M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z', 'M2.5 20a6.5 6.5 0 0 1 13 0', 'M16 4.5a3.5 3.5 0 0 1 0 7', 'M18 14a5.5 5.5 0 0 1 3.5 6'],
    'user-plus': ['M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z', 'M2.5 20a6.5 6.5 0 0 1 13 0', 'M19 8v6M16 11h6'],
    'paper-plane': ['M21 3L10 14M21 3l-7 18-4-7-7-4 18-7z'],
    'folder-open': ['M3 7V5h7l2 2h9v3M3 7l2 12h14l2-9H5z'],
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
