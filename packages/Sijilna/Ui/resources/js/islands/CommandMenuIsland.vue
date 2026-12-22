<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import CommandMenu from '../components/CommandMenu.vue';
import UiIcon from '../components/UiIcon.vue';
import UiKbd from '../components/UiKbd.vue';
import UiSearchInput from '../components/UiSearchInput.vue';
import { useCommandMenu } from '../state/commandMenu.js';

const TAB_ORDER = ['leads', 'quotes', 'persons', 'products', 'settings', 'configurations'];

const props = defineProps({
    instance: { type: String, default: 'desktop' },
    labels: { type: Object, default: () => ({}) },
    routes: { type: Object, default: () => ({}) },
    tabs: { type: Object, default: () => ({}) },
});

const store = useCommandMenu({
    instance: props.instance,
    labels: props.labels,
    routes: props.routes,
    tabs: props.tabs,
});

const rootEl = ref(null);
const desktopInput = ref(null);
const mobileButton = ref(null);
const sheetEl = ref(null);
const paletteInput = ref(null);
const dropdownMenu = ref(null);
const paletteMenu = ref(null);

const menuId = computed(() => `${props.instance}-command-menu`);

const dropdownVisible = computed(
    () => props.instance === 'desktop'
        && Boolean(rootEl.value?.isConnected)
        && ! store.state.open
        && store.state.dropdownOpen
        && store.state.term.trim().length >= 2
);

const paletteVisible = computed(
    () => Boolean(rootEl.value?.isConnected)
        && store.state.open
        && store.state.owner === props.instance
);

const tabEntries = computed(
    () => TAB_ORDER
        .filter((key) => props.tabs && props.tabs[key])
        .map((key) => {
            const tab = props.tabs[key];

            return {
                key,
                title: (props.labels.tabs || {})[key] || key,
                count: store.state.counts[key],
                exploreAll: tab.exploreAll || null,
                explore: tab.explore || null,
            };
        })
);

const groups = computed(() => {
    const term = store.state.term;

    if (term.trim().length <= 1) {
        return [];
    }

    return tabEntries.value
        .map((tab) => {
            const items = store.state.results[tab.key] || [];

            if (! items.length) {
                return null;
            }

            const template = (props.labels.exploreAllMatching || {})[tab.key];
            const explore = template && tab.explore
                ? {
                    url: tab.explore + encodeURIComponent(term),
                    label: template
                        .replace(':query', term)
                        .replace(':count', String(items.length)),
                }
                : null;

            return { key: tab.key, title: tab.title, items, explore };
        })
        .filter(Boolean);
});

function onInput(value, source) {
    store.setTerm(value, source);
}

function onHeaderClick() {
    if (store.state.open) {
        return;
    }

    if (store.state.term.trim().length >= 2) {
        store.state.source = 'header';
        store.state.dropdownOpen = true;
    }
}

function onHeaderKeydown(event) {
    if (event.key === 'Escape') {
        if (store.state.open) {
            return;
        }

        event.preventDefault();
        store.closeDropdown();
        desktopInput.value?.focus();

        return;
    }

    if (! dropdownVisible.value) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        dropdownMenu.value?.moveActive(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        dropdownMenu.value?.moveActive(-1);
    } else if (event.key === 'Enter' && event.target?.tagName === 'INPUT') {
        event.preventDefault();
        dropdownMenu.value?.activateActive();
    }
}

function openMobile() {
    store.openPalette(mobileButton.value, 'mobile');
}

function trapTab(event) {
    const sheet = sheetEl.value;

    if (! sheet) {
        return;
    }

    const focusables = Array.from(
        sheet.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), [tabindex]'
        )
    ).filter(
        (element) => element.tabIndex >= 0 && element.getClientRects().length > 0
    );

    if (! focusables.length) {
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement;

    if (event.shiftKey) {
        if (active === first || ! sheet.contains(active)) {
            event.preventDefault();
            last.focus();
        }
    } else if (active === last || ! sheet.contains(active)) {
        event.preventDefault();
        first.focus();
    }
}

function onPaletteKeydown(event) {
    if (event.key === 'Tab') {
        trapTab(event);

        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        paletteMenu.value?.moveActive(1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        paletteMenu.value?.moveActive(-1);
    } else if (event.key === 'Enter' && event.target?.tagName === 'INPUT') {
        event.preventDefault();
        paletteMenu.value?.activateActive();
    }
}

watch(paletteVisible, (visible) => {
    if (visible) {
        nextTick(() => {
            paletteInput.value?.focus();
        });
    }
});

onMounted(() => {
    if (props.instance === 'desktop') {
        store.registerTrigger('desktop', desktopInput.value?.inputEl || null);
    } else {
        store.registerTrigger('mobile', mobileButton.value || null);
    }
});
</script>

<template>
    <div
        ref="rootEl"
        class="t-header-search"
        :class="`t-header-search--${instance}`"
        data-command-menu-root
    >
        <template v-if="instance === 'desktop'">
            <UiSearchInput
                ref="desktopInput"
                :model-value="store.state.term"
                testid="command-menu.desktop.input"
                :placeholder="labels.title"
                :label="labels.title"
                :shortcut-label="labels.shortcut"
                show-shortcut
                :open="dropdownVisible"
                :controls="`${menuId}-listbox`"
                :active-descendant="store.state.activeDescendant"
                @update:model-value="(value) => onInput(value, 'header')"
                @click="onHeaderClick"
                @keydown="onHeaderKeydown"
            />

            <transition name="t-pop">
                <CommandMenu
                    v-if="dropdownVisible"
                    :id="menuId"
                    ref="dropdownMenu"
                    mode="dropdown"
                    class="t-command-menu--dropdown"
                    :labels="labels"
                    :tabs="tabEntries"
                    :groups="groups"
                    :active-tab="store.state.activeTab"
                    :active-index="store.state.activeIndex"
                    :term="store.state.term"
                    :loading="store.state.loading"
                    @update:active-tab="store.setActiveTab"
                    @update:active-index="store.setActiveIndex"
                    @update:active-descendant="store.setActiveDescendant"
                />
            </transition>
        </template>

        <button
            v-else
            ref="mobileButton"
            type="button"
            class="t-icon-btn t-header-search__trigger"
            :aria-label="labels.title"
            :title="labels.title"
            @click="openMobile"
        >
            <UiIcon name="search" :size="20" :stroke-width="1.6" />
        </button>
    </div>

    <Teleport to="body">
        <transition name="t-command-menu-fade">
            <div
                v-if="paletteVisible"
                class="t-command-menu-layer"
                data-command-menu-layer
                @click.self="store.closePalette()"
            ></div>
        </transition>

        <transition name="t-sheet" appear>
            <aside
                v-if="paletteVisible"
                ref="sheetEl"
                class="t-command-menu-sheet"
                role="dialog"
                aria-modal="true"
                :aria-label="labels.title"
                @keydown="onPaletteKeydown"
            >
                <div class="t-command-menu-sheet__head">
                    <UiSearchInput
                        ref="paletteInput"
                        :model-value="store.state.term"
                        testid="command-menu.palette.input"
                        :placeholder="labels.title"
                        :label="labels.title"
                        :open="true"
                        :controls="`${menuId}-listbox`"
                        :active-descendant="store.state.activeDescendant"
                        @update:model-value="(value) => onInput(value, 'palette')"
                    />

                    <UiKbd
                        class="t-command-menu-sheet__esc"
                        label="Esc"
                        @click="store.closePalette()"
                    />

                    <button
                        type="button"
                        class="t-icon-btn t-command-menu-sheet__close"
                        :aria-label="labels.close"
                        :title="labels.close"
                        @click="store.closePalette()"
                    >
                        <UiIcon name="close" :size="20" :stroke-width="1.6" />
                    </button>
                </div>

                <CommandMenu
                    :id="menuId"
                    ref="paletteMenu"
                    mode="palette"
                    :labels="labels"
                    :tabs="tabEntries"
                    :groups="groups"
                    :active-tab="store.state.activeTab"
                    :active-index="store.state.activeIndex"
                    :term="store.state.term"
                    :loading="store.state.loading"
                    @update:active-tab="store.setActiveTab"
                    @update:active-index="store.setActiveIndex"
                    @update:active-descendant="store.setActiveDescendant"
                />
            </aside>
        </transition>
    </Teleport>
</template>
