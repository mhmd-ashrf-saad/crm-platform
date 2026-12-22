<script setup>
import { computed } from 'vue';

const TONES = [
    'gray', 'mauve', 'slate', 'sage', 'olive', 'sand', 'tomato', 'red', 'ruby', 'crimson',
    'pink', 'plum', 'purple', 'violet', 'iris', 'cyan', 'turquoise', 'sky', 'blue', 'jade',
    'green', 'grass', 'mint', 'lime', 'bronze', 'gold', 'brown', 'orange', 'amber', 'yellow',
];

const props = defineProps({
    tone: { type: [String, Number], default: 'gray' },
    as: { type: String, default: 'span' },
    testid: { type: String, default: '' },
});

const resolvedTone = computed(() => {
    if (typeof props.tone === 'number') {
        return TONES[(Math.max(1, props.tone) - 1) % TONES.length];
    }

    const named = String(props.tone || '').toLowerCase();

    return TONES.includes(named) ? named : 'gray';
});

const style = computed(() => ({
    '--si-tag-text': `var(--t-tag-text-${resolvedTone.value})`,
    '--si-tag-bg': `var(--t-tag-background-${resolvedTone.value})`,
}));
</script>

<template>
    <component :is="as" class="t-tag" :data-tone="resolvedTone" :data-testid="testid || undefined" :style="style">
        <slot />
    </component>
</template>
