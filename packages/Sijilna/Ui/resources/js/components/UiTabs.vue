<script setup>
const props = defineProps({
    items: { type: Array, default: () => [] },
    modelValue: { type: String, default: '' },
    orientation: { type: String, default: 'horizontal' },
    ariaLabel: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'select']);

function isActive(item) {
    return item.active !== undefined ? item.active : item.id === props.modelValue;
}

function activate(item, event) {
    if (item.href || item.url) {
        return;
    }

    event.preventDefault();
    emit('update:modelValue', item.id);
    emit('select', item);
}
</script>

<template>
    <nav
        class="t-tabs"
        :class="`t-tabs--${orientation}`"
        :aria-label="ariaLabel || undefined"
    >
        <component
            :is="(item.href || item.url) ? 'a' : 'button'"
            v-for="item in items"
            :key="item.id"
            :href="item.href || item.url || undefined"
            :type="(item.href || item.url) ? undefined : 'button'"
            class="t-tabs__tab"
            :class="{ 't-tabs__tab--active': isActive(item) }"
            :aria-current="isActive(item) ? 'page' : undefined"
            @click="activate(item, $event)"
        >
            <span class="t-tabs__label">{{ item.label }}</span>
            <span v-if="item.count !== undefined" class="t-tabs__count">{{ item.count }}</span>
        </component>
    </nav>
</template>
