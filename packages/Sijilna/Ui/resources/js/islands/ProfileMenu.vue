<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';

const props = defineProps({
    user: { type: Object, default: () => ({}) },
    accountUrl: { type: String, default: '#' },
    logoutUrl: { type: String, default: '#' },
    csrf: { type: String, default: '' },
    labels: { type: Object, default: () => ({}) },
});

const open = ref(false);
const rootEl = ref(null);
const toggleEl = ref(null);
const logoutForm = ref(null);

function setOpen(value) {
    open.value = value;
}

function toggle() {
    open.value = !open.value;
}

function close(returnFocus = false) {
    open.value = false;

    if (returnFocus && toggleEl.value) {
        nextTick(() => toggleEl.value.focus());
    }
}

function logout() {
    if (logoutForm.value) {
        logoutForm.value.submit();
    }
}

function onDocumentPointerDown(event) {
    if (open.value && rootEl.value && !rootEl.value.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        close(true);
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onDocumentPointerDown, true);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown, true);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="rootEl" class="relative t-dropdown t-profile-menu" data-testid="profile-menu">
        <button
            ref="toggleEl"
            type="button"
            class="t-avatar"
            data-testid="profile-menu.trigger"
            :aria-label="labels.menu"
            :title="labels.menu"
            aria-haspopup="menu"
            :aria-expanded="String(open)"
            @click="toggle"
        >
            <img v-if="user.image" :src="user.image" :alt="user.name" />
            <span v-else aria-hidden="true">{{ user.initial }}</span>
        </button>

        <transition name="t-pop">
            <div
                v-show="open"
                class="t-dropdown__panel t-dropdown__panel--bottom-end t-profile-menu__panel"
                data-testid="profile-menu.panel"
                role="menu"
                :aria-label="labels.menu"
            >
                <div class="t-dropdown__header">
                    <span class="t-avatar" aria-hidden="true">
                        <img v-if="user.image" :src="user.image" :alt="user.name" />
                        <span v-else>{{ user.initial }}</span>
                    </span>
                    <span class="t-profile-menu__identity">
                        <span class="t-profile-menu__name">{{ user.name }}</span>
                        <span class="t-profile-menu__email">{{ user.email }}</span>
                    </span>
                </div>

                <a
                    :href="accountUrl"
                    class="t-dropdown__item"
                    data-testid="profile-menu.account"
                    role="menuitem"
                    @click="close()"
                >
                    <UiIcon name="user" :size="18" />
                    <span>{{ labels.account }}</span>
                </a>

                <div class="t-dropdown__divider"></div>

                <a
                    :href="logoutUrl"
                    class="t-dropdown__item t-profile-menu__signout"
                    data-testid="profile-menu.signout"
                    role="menuitem"
                    @click.prevent="logout"
                >
                    <UiIcon name="logout" :size="18" directional />
                    <span>{{ labels.signout }}</span>
                </a>

                <form
                    ref="logoutForm"
                    :action="logoutUrl"
                    method="POST"
                    class="t-profile-menu__form"
                >
                    <input type="hidden" name="_token" :value="csrf" />
                    <input type="hidden" name="_method" value="DELETE" />
                </form>
            </div>
        </transition>
    </div>
</template>
