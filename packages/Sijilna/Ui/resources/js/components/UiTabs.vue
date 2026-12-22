<script setup>
import { computed, nextTick, ref } from 'vue';

const props = defineProps({
    tabs: { type: Array, default: null },
    items: { type: Array, default: null },
    modelValue: { type: String, default: '' },
    orientation: { type: String, default: 'horizontal' },
    label: { type: String, default: '' },
    ariaLabel: { type: String, default: '' },
    testid: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change', 'select']);

const buttons = ref([]);

const tabList = computed(() => props.tabs ?? props.items ?? []);

function idOf(tab) {
    return tab.id ?? tab.name ?? '';
}

function labelOf(tab) {
    return tab.label ?? tab.name ?? tab.id ?? '';
}

function isActive(tab) {
    return tab.active !== undefined ? tab.active : idOf(tab) === props.modelValue;
}

const activeIndex = computed(() => {
    const index = tabList.value.findIndex((tab) => isActive(tab));

    return index === -1 ? 0 : index;
});

function isTabStop(tab, index) {
    return isActive(tab) || (activeIndex.value === index && ! tabList.value.some((item) => isActive(item)));
}

function activate(tab, index, event) {
    if (tab.href || tab.url) {
        return;
    }

    event?.preventDefault?.();

    const id = idOf(tab);

    if (id !== props.modelValue) {
        emit('update:modelValue', id);
        emit('change', id);
    }

    emit('select', tab);

    buttons.value[index]?.focus?.();
}

function move(direction, index) {
    const list = tabList.value;

    if (! list.length) {
        return;
    }

    const next = (index + direction + list.length) % list.length;
    const tab = list[next];

    if (! tab.href && ! tab.url) {
        const id = idOf(tab);

        if (id !== props.modelValue) {
            emit('update:modelValue', id);
            emit('change', id);
        }

        emit('select', tab);
    }

    nextTick(() => buttons.value[next]?.focus?.());
}

function onKeydown(event, index) {
    const rtl = (event.currentTarget.closest('[dir]')?.getAttribute('dir') || document.documentElement.getAttribute('dir') || 'ltr') === 'rtl';
    const vertical = props.orientation === 'vertical';
    const forward = vertical ? 'ArrowDown' : (rtl ? 'ArrowLeft' : 'ArrowRight');
    const backward = vertical ? 'ArrowUp' : (rtl ? 'ArrowRight' : 'ArrowLeft');

    if (event.key === forward) {
        event.preventDefault();
        move(1, index);
    } else if (event.key === backward) {
        event.preventDefault();
        move(-1, index);
    } else if (event.key === 'Home') {
        event.preventDefault();
        move(-index, index);
    } else if (event.key === 'End') {
        event.preventDefault();
        move(tabList.value.length - 1 - index, index);
    }
}
</script>

<template>
    <nav
        class="t-tabs"
        :data-testid="testid || undefined"
        :class="`t-tabs--${orientation}`"
        role="tablist"
        :aria-label="label || ariaLabel || undefined"
    >
        <component
            :is="(tab.href || tab.url) ? 'a' : 'button'"
            v-for="(tab, index) in tabList"
            :key="idOf(tab) || index"
            :ref="(el) => { buttons[index] = el; }"
            :href="tab.href || tab.url || undefined"
            :type="(tab.href || tab.url) ? undefined : 'button'"
            role="tab"
            class="t-tabs__tab"
            :data-testid="testid ? testid + '.tab.' + (idOf(tab) || index) : undefined"
            :class="{ 't-tabs__tab--active': isActive(tab) }"
            :aria-selected="isActive(tab) ? 'true' : 'false'"
            :aria-current="(tab.href || tab.url) && isActive(tab) ? 'page' : undefined"
            :tabindex="isTabStop(tab, index) ? 0 : -1"
            @click="activate(tab, index, $event)"
            @keydown="onKeydown($event, index)"
        >
            <span class="t-tabs__label">{{ labelOf(tab) }}</span>
            <span v-if="tab.count !== undefined" class="t-tabs__count">{{ tab.count }}</span>
        </component>
    </nav>
</template>
