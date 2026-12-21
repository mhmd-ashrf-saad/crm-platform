<script setup>
import { computed } from 'vue';

/* Slice-3 glyph set on the same 24-grid / stroke conventions as UiIcon.
 * Kept in its own file so the concurrent datagrid slice can extend UiIcon
 * without a merge conflict; the two merge into one icon component later. */
const props = defineProps({
    name: { type: String, required: true },
    size: { type: [Number, String], default: 18 },
    strokeWidth: { type: [Number, String], default: 1.8 },
    directional: { type: Boolean, default: false },
});

const GLYPHS = {
    'chevron-right': ['M9 6l6 6-6 6'],
    'chevron-left': ['M15 6l-6 6 6 6'],
    'chevron-down': ['M6 9l6 6 6-6'],
    'chevron-up': ['M6 15l6-6 6 6'],
    'plus': ['M12 5v14M5 12h14'],
    'close': ['M6 6l12 12M18 6L6 18'],
    'search': ['M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13ZM15.5 15.5L20 20'],
    'filter': ['M3 5h18l-7 8v6l-4 2v-8L3 5Z'],
    'sliders': ['M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0', 'M14 4a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM8 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM16 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z'],
    'mail': ['M3 6h18v12H3zM3 7l9 6 9-6'],
    'note': ['M6 3h9l4 4v14H6zM15 3v4h4M9 12h6M9 16h4'],
    'file': ['M6 3h8l5 5v13H6zM14 3v5h5'],
    'activity': ['M3 12h4l3 8 4-16 3 8h4'],
    'phone': ['M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z'],
    'calendar': ['M4 6h16v14H4zM4 10h16M8 3v4M16 3v4'],
    'check': ['M5 12l5 5 9-10'],
    'trash': ['M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6'],
    'edit': ['M4 20h4L19 9l-4-4L4 16v4ZM13.5 6.5l4 4'],
    'external': ['M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5'],
    'attachment': ['M20 11l-8 8a5 5 0 0 1-7-7l8-8a3.5 3.5 0 0 1 5 5l-8 8a2 2 0 0 1-3-3l7-7'],
    'user': ['M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M4.5 21a7.5 7.5 0 0 1 15 0'],
    'building': ['M4 21V5l8-3v19M12 21h8V9l-8-3M7 8h2M7 12h2M7 16h2M15 12h2M15 16h2'],
    'tag': ['M3 12V4h8l10 10-8 8L3 12ZM7.5 8.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z'],
    'clock': ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3 2'],
    'arrow-right': ['M4 12h16M14 6l6 6-6 6'],
    'download': ['M12 4v12M7 11l5 5 5-5M4 20h16'],
    'dot': ['M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z'],
    'arrow-up': ['M12 20V4M6 10l6-6 6 6'],
    'arrow-down': ['M12 4v16M6 14l6 6 6-6'],
    'flag': ['M5 21V4M5 4h12l-2 4 2 4H5'],
    'money': ['M3 7h18v10H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 9v0M18 15v0'],
    'link': ['M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1'],
    'percent': ['M19 5L5 19', 'M7.5 9.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM16.5 18.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z'],
    'location': ['M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11ZM12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
    'eye': ['M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z'],
    'more': ['M5 12h.01M12 12h.01M19 12h.01'],
    'unlink': ['M9 15l6-6M8 7l1-1a4 4 0 0 1 5.7 5.7M16 17l-1 1a4 4 0 0 1-5.7-5.7'],
};

const paths = computed(() => GLYPHS[props.name] || GLYPHS.dot);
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
