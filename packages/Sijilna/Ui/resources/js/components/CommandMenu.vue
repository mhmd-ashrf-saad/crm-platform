<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    id: { type: String, required: true },
    mode: { type: String, default: 'dropdown' },
    labels: { type: Object, default: () => ({}) },
    tabs: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    activeTab: { type: String, default: 'leads' },
    activeIndex: { type: Number, default: 0 },
    term: { type: String, default: '' },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits([
    'update:activeTab',
    'update:activeIndex',
    'update:activeDescendant',
    'activate',
]);

const rootEl = ref(null);

const visibleGroups = computed(() => {
    let flat = 0;

    return (props.groups || []).map((group) => ({
        key: group.key,
        title: group.title,
        explore: group.explore || null,
        items: (group.items || []).map((item, index) => {
            const option = {
                ...item,
                _flatIndex: flat,
                _optionId: `${props.id}-option-${group.key}-${item.key ?? index}`,
            };

            flat += 1;

            return option;
        }),
    }));
});

const flatItems = computed(() => visibleGroups.value.flatMap((group) => group.items));

const activeOption = computed(
    () => flatItems.value.find((item) => item._flatIndex === props.activeIndex) || null
);

const activeOptionId = computed(() => activeOption.value?._optionId || '');

const showHint = computed(() => props.mode === 'palette' && props.term.trim().length <= 1);

const activeTabEntry = computed(
    () => props.tabs.find((tab) => tab.key === props.activeTab) || props.tabs[0] || null
);

const activeExplore = computed(() => {
    const tab = activeTabEntry.value;

    if (! tab) {
        return null;
    }

    const label = (props.labels.exploreAll || {})[tab.key];

    if (! label || ! tab.exploreAll) {
        return null;
    }

    return { url: tab.exploreAll, label };
});

function badgeClass(tab) {
    return {
        't-command-menu__badge--active': tab.key === props.activeTab,
        't-command-menu__badge--empty': tab.key !== props.activeTab && ! tab.count,
    };
}

function onHover(index) {
    if (index !== props.activeIndex) {
        emit('update:activeIndex', index);
    }
}

function moveActive(delta) {
    const items = flatItems.value;

    if (! items.length) {
        emit('update:activeIndex', -1);

        return;
    }

    const current = props.activeIndex;
    const next = current < 0
        ? (delta > 0 ? 0 : items.length - 1)
        : (current + delta + items.length) % items.length;

    emit('update:activeIndex', next);
}

function activateActive() {
    const item = activeOption.value;

    if (! item) {
        return;
    }

    const element = document.getElementById(item._optionId);

    if (element && typeof element.click === 'function') {
        element.click();
    }

    emit('activate', item);
}

function onTabKeydown(event, index) {
    const rtl = (document.documentElement.dir || '').toLowerCase() === 'rtl';

    /*
     * Previous/next follow the writing direction: in RTL the inline-start (right-hand) arrow
     * moves back and the inline-end (left-hand) arrow moves forward.
     */
    const nextKey = rtl ? 'ArrowLeft' : 'ArrowRight';
    const previousKey = rtl ? 'ArrowRight' : 'ArrowLeft';

    const count = props.tabs.length;
    let target = null;

    if (event.key === nextKey) {
        target = (index + 1) % count;
    } else if (event.key === previousKey) {
        target = (index - 1 + count) % count;
    } else if (event.key === 'Home') {
        target = 0;
    } else if (event.key === 'End') {
        target = count - 1;
    }

    if (target === null) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    emit('update:activeTab', props.tabs[target].key);

    nextTick(() => {
        const buttons = rootEl.value?.querySelectorAll('[role="tab"]');

        buttons?.[target]?.focus();
    });
}

watch(
    activeOptionId,
    (id) => {
        emit('update:activeDescendant', id);

        if (! id) {
            return;
        }

        requestAnimationFrame(() => {
            document.getElementById(id)?.scrollIntoView({ block: 'nearest' });
        });
    },
    { immediate: true }
);

defineExpose({ moveActive, activateActive, activeOptionId });
</script>

<template>
    <div
        ref="rootEl"
        class="t-command-menu"
        data-testid="command-menu"
        :class="[`t-command-menu--${mode}`]"
        :data-command-menu-mode="mode"
    >
        <div class="t-command-menu__tabs" role="tablist" :aria-label="labels.title">
            <button
                v-for="(tab, index) in tabs"
                :key="tab.key"
                type="button"
                class="t-command-menu__tab"
                data-testid="command-menu.tab"
                :data-tab="tab.key"
                :class="{ 't-command-menu__tab--active': tab.key === activeTab }"
                role="tab"
                :aria-selected="String(tab.key === activeTab)"
                :tabindex="tab.key === activeTab ? 0 : -1"
                :data-command-tab="tab.key"
                @click="$emit('update:activeTab', tab.key)"
                @keydown="onTabKeydown($event, index)"
            >
                <span class="t-command-menu__tab-title">{{ tab.title }}</span>

                <span
                    v-if="tab.count !== null && tab.count !== undefined"
                    class="t-command-menu__badge"
                    :class="badgeClass(tab)"
                    :data-section-count="mode === 'dropdown' ? tab.key : null"
                    :data-modal-section-count="mode === 'palette' ? tab.key : null"
                >{{ tab.count > 99 ? '99+' : tab.count }}</span>
            </button>
        </div>

        <div class="t-command-menu__body">
            <p v-if="showHint" class="t-command-menu__hint">{{ labels.shortcutHint }}</p>

            <div
                v-else-if="loading"
                class="t-command-menu__loading"
                role="status"
                :aria-label="labels.title"
            >
                <div v-for="n in 3" :key="n" class="t-command-menu__skeleton-row">
                    <span class="t-command-menu__skeleton-icon t-shimmer"></span>
                    <span class="t-command-menu__skeleton-copy">
                        <span class="t-command-menu__skeleton-line t-command-menu__skeleton-line--title t-shimmer"></span>
                        <span class="t-command-menu__skeleton-line t-command-menu__skeleton-line--subtitle t-shimmer"></span>
                    </span>
                </div>
            </div>

            <div v-else-if="! visibleGroups.length" class="t-command-menu__empty" data-testid="command-menu.empty">
                <p class="t-command-menu__empty-text" data-testid="command-menu.empty-text">{{ labels.emptyResults }}</p>

                <a
                    v-if="activeExplore"
                    class="t-command-menu__explore"
                    :href="activeExplore.url"
                >{{ activeExplore.label }}</a>
            </div>

            <div
                v-else
                :id="`${id}-listbox`"
                class="t-command-menu__list"
                data-testid="command-menu.list"
                role="listbox"
                :aria-label="labels.title"
            >
                <div
                    v-for="group in visibleGroups"
                    :key="group.key"
                    class="t-command-menu__group"
                    data-testid="command-menu.group"
                    :data-group="group.key"
                    role="group"
                    :aria-labelledby="`${id}-group-${group.key}`"
                >
                    <div
                        :id="`${id}-group-${group.key}`"
                        class="t-command-menu__group-header"
                    >{{ group.title }}</div>

                    <a
                        v-for="item in group.items"
                        :id="item._optionId"
                        :key="item._optionId"
                        :href="item.url || '#'"
                        class="t-command-menu__item"
                        data-testid="command-menu.item"
                        :class="{ 't-command-menu__item--active': item._flatIndex === activeIndex }"
                        role="option"
                        :aria-selected="String(item._flatIndex === activeIndex)"
                        tabindex="-1"
                        :data-command-result="group.key"
                        :data-modal-result="mode === 'palette' ? group.key : null"
                        @mousemove="onHover(item._flatIndex)"
                        @focus="onHover(item._flatIndex)"
                    >
                        <span class="t-command-menu__item-icon" aria-hidden="true">
                            <UiIcon :name="item.icon || 'dot'" :size="20" :stroke-width="1.6" />
                        </span>

                        <span class="t-command-menu__item-copy">
                            <span class="t-command-menu__item-title">{{ item.title }}</span>
                            <span
                                v-if="item.subtitle"
                                class="t-command-menu__item-subtitle"
                            >{{ item.subtitle }}</span>
                        </span>

                        <span v-if="item.meta" class="t-command-menu__item-meta">{{ item.meta }}</span>
                    </a>

                    <a
                        v-if="group.explore"
                        class="t-command-menu__explore"
                        data-testid="command-menu.explore"
                        :href="group.explore.url"
                    >{{ group.explore.label }}</a>
                </div>
            </div>
        </div>
    </div>
</template>
