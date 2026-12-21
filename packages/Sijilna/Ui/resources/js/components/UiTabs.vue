<script setup>
import { nextTick, ref } from 'vue';

const props = defineProps({
    tabs: { type: Array, default: () => [] },
    modelValue: { type: String, default: '' },
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const buttons = ref([]);

function select(name) {
    if (name === props.modelValue) {
        return;
    }

    emit('update:modelValue', name);
    emit('change', name);
}

function move(direction, index) {
    const list = props.tabs.map((tab) => tab.name);
    const next = (index + direction + list.length) % list.length;

    select(list[next]);
    nextTick(() => buttons.value[next]?.focus());
}

function onKeydown(event, index) {
    const rtl = (event.currentTarget.closest('[dir]')?.getAttribute('dir') || 'ltr') === 'rtl';
    const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
    const backward = rtl ? 'ArrowRight' : 'ArrowLeft';

    if (event.key === forward) {
        event.preventDefault();
        move(1, index);
    } else if (event.key === backward) {
        event.preventDefault();
        move(-1, index);
    } else if (event.key === 'Home') {
        event.preventDefault();
        select(props.tabs[0]?.name);
    } else if (event.key === 'End') {
        event.preventDefault();
        select(props.tabs[props.tabs.length - 1]?.name);
    }
}
</script>

<template>
    <div class="t-tabs" role="tablist" :aria-label="label || undefined">
        <div
            v-for="(tab, index) in tabs"
            :key="tab.name"
            :ref="(el) => { buttons[index] = el; }"
            role="tab"
            tabindex="0"
            class="t-tabs__tab"
            :class="{ 't-tabs__tab--active': tab.name === modelValue }"
            :aria-selected="tab.name === modelValue ? 'true' : 'false'"
            @click="select(tab.name)"
            @keydown="onKeydown($event, index)"
            @keydown.enter.prevent="select(tab.name)"
            @keydown.space.prevent="select(tab.name)"
        >
            {{ tab.label }}
        </div>
    </div>
</template>
