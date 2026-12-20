<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import UiIcon from '../components/UiIcon.vue';
import { drawerState, DRAWER_LIMITS } from '../state/drawer.js';

const props = defineProps({
    items: { type: Array, default: () => [] },
    collapsed: { type: Boolean, default: false },
    width: { type: Number, default: DRAWER_LIMITS.fallback },
    labels: { type: Object, default: () => ({}) },
});

const asideEl = ref(null);
const openGroups = reactive({});

props.items.forEach((item) => {
    if (item.children && item.children.length) {
        openGroups[item.key] = Boolean(item.active);
    }
});

if (!drawerState.initialized) {
    drawerState.collapsed = props.collapsed;
    drawerState.width = clampWidth(props.width);
    drawerState.initialized = true;
}

const currentWidth = computed(() => drawerState.collapsed ? DRAWER_LIMITS.collapsed : drawerState.width);

function clampWidth(value) {
    const numeric = Number.parseInt(value, 10);

    if (Number.isNaN(numeric)) {
        return DRAWER_LIMITS.fallback;
    }

    return Math.min(DRAWER_LIMITS.max, Math.max(DRAWER_LIMITS.min, numeric));
}

function setCookie(name, value) {
    document.cookie = `${name}=${value}; path=/; max-age=2592000; samesite=lax`;
}

function applyShellWidth() {
    const shell = asideEl.value ? asideEl.value.closest('.t-app-shell') : null;

    if (shell) {
        shell.style.setProperty('--si-drawer-current', `${currentWidth.value}px`);
    }
}

function toggleCollapse() {
    drawerState.collapsed = !drawerState.collapsed;
    setCookie('sidebar_collapsed', drawerState.collapsed ? '1' : '0');
    applyShellWidth();
}

function toggleGroup(item) {
    if (drawerState.collapsed) {
        return;
    }

    openGroups[item.key] = !openGroups[item.key];
}

function closeMobile() {
    drawerState.open = false;
}

let drag = null;

function onPointerMove(event) {
    if (!drag) {
        return;
    }

    const direction = document.documentElement.dir === 'rtl' ? -1 : 1;

    drawerState.width = clampWidth(drag.startWidth + direction * (event.clientX - drag.startX));
}

function stopDrag() {
    if (!drag) {
        return;
    }

    drag = null;
    document.documentElement.classList.remove('t-drawer-resizing');
    window.removeEventListener('pointermove', onPointerMove, true);
    window.removeEventListener('pointerup', stopDrag, true);
    window.removeEventListener('pointercancel', stopDrag, true);
    setCookie('sidebar_width', drawerState.width);
}

function startDrag(event) {
    if (window.matchMedia('(max-width: 767px)').matches || drawerState.collapsed) {
        return;
    }

    event.preventDefault();
    drag = { startX: event.clientX, startWidth: drawerState.width };
    document.documentElement.classList.add('t-drawer-resizing');
    window.addEventListener('pointermove', onPointerMove, true);
    window.addEventListener('pointerup', stopDrag, true);
    window.addEventListener('pointercancel', stopDrag, true);
}

function onResizeKeydown(event) {
    if (drawerState.collapsed) {
        return;
    }

    const step = event.shiftKey ? 24 : 8;
    const rtl = document.documentElement.dir === 'rtl';
    let next = null;

    if (event.key === 'ArrowRight') {
        next = drawerState.width + (rtl ? -step : step);
    } else if (event.key === 'ArrowLeft') {
        next = drawerState.width + (rtl ? step : -step);
    } else if (event.key === 'Home') {
        next = DRAWER_LIMITS.min;
    } else if (event.key === 'End') {
        next = DRAWER_LIMITS.max;
    }

    if (next === null) {
        return;
    }

    event.preventDefault();
    drawerState.width = clampWidth(next);
    setCookie('sidebar_width', drawerState.width);
}

function onKeydown(event) {
    if (event.key === 'Escape' && drawerState.open) {
        drawerState.open = false;
    }
}

watch(() => [drawerState.collapsed, drawerState.width], () => {
    applyShellWidth();
});

onMounted(() => {
    applyShellWidth();
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    stopDrag();
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <aside
        id="admin-sidebar"
        ref="asideEl"
        class="t-app-drawer"
        :class="{
            't-app-drawer--collapsed': drawerState.collapsed,
            't-app-drawer--open': drawerState.open,
        }"
        :style="{ '--si-drawer-width-current': `${currentWidth}px` }"
        :aria-label="labels.navigation"
    >
        <div class="t-drawer__mobile-head">
            <button
                type="button"
                class="t-icon-btn"
                :aria-label="labels.close"
                :title="labels.close"
                @click="closeMobile"
            >
                <UiIcon name="close" :size="20" />
            </button>
        </div>

        <div class="t-drawer__scroll">
            <nav class="t-app-nav">
                <div
                    v-for="item in items"
                    :key="item.key"
                    class="t-app-nav__item"
                >
                    <template v-if="item.children && item.children.length">
                        <button
                            type="button"
                            class="t-app-nav__link"
                            :class="{ 't-app-nav__link--active': item.active && drawerState.collapsed }"
                            :title="drawerState.collapsed ? item.label : null"
                            :aria-expanded="drawerState.collapsed ? null : String(Boolean(openGroups[item.key]))"
                            @click="toggleGroup(item)"
                        >
                            <UiIcon :name="item.icon || 'dot'" :size="20" class="t-app-nav__icon" />
                            <span class="t-app-nav__label">{{ item.label }}</span>
                            <UiIcon
                                name="chevron-down"
                                :size="16"
                                class="t-app-nav__chevron"
                                :class="{ 't-app-nav__chevron--open': openGroups[item.key] }"
                            />
                        </button>

                        <div v-show="openGroups[item.key] && !drawerState.collapsed" class="t-app-nav__sub">
                            <a
                                v-for="child in item.children"
                                :key="child.key"
                                :href="child.url"
                                class="t-app-nav__sublink"
                                :class="{ 't-app-nav__sublink--active': child.active }"
                                :aria-current="child.active ? 'page' : null"
                                @click="closeMobile"
                            >
                                {{ child.label }}
                            </a>
                        </div>
                    </template>

                    <a
                        v-else
                        :href="item.url"
                        class="t-app-nav__link"
                        :class="{ 't-app-nav__link--active': item.active }"
                        :title="drawerState.collapsed ? item.label : null"
                        :aria-current="item.active ? 'page' : null"
                        @click="closeMobile"
                    >
                        <UiIcon :name="item.icon || 'dot'" :size="20" class="t-app-nav__icon" />
                        <span class="t-app-nav__label">{{ item.label }}</span>
                    </a>
                </div>
            </nav>
        </div>

        <div class="t-drawer__footer">
            <button
                type="button"
                class="t-drawer__collapse"
                :aria-label="drawerState.collapsed ? labels.expand : labels.collapse"
                :title="drawerState.collapsed ? labels.expand : labels.collapse"
                :aria-expanded="String(!drawerState.collapsed)"
                @click="toggleCollapse"
            >
                <UiIcon name="chevron-left" :size="18" directional />
            </button>
        </div>

        <div
            class="t-drawer__resize"
            role="separator"
            aria-orientation="vertical"
            tabindex="0"
            :aria-label="labels.resize"
            :aria-valuenow="drawerState.width"
            :aria-valuemin="DRAWER_LIMITS.min"
            :aria-valuemax="DRAWER_LIMITS.max"
            @pointerdown="startDrag"
            @keydown="onResizeKeydown"
        ></div>
    </aside>

    <div
        v-if="drawerState.open"
        class="t-app-drawer-backdrop"
        aria-hidden="true"
        @click="closeMobile"
    ></div>
</template>
