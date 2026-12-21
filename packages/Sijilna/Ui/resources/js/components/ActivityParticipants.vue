<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import UiIcon from './UiIcon.vue';
import UiSpinner from './UiSpinner.vue';

const props = defineProps({
    initial: { type: Object, default: () => ({ users: [], persons: [] }) },
    endpoints: { type: Object, default: () => ({ users: '', persons: '' }) },
    labels: { type: Object, default: () => ({}) },
});

const added = ref({
    users: [...(props.initial.users || [])],
    persons: [...(props.initial.persons || [])],
});

const results = ref({ users: [], persons: [] });
const searching = ref({ users: false, persons: false });
const term = ref('');
const open = ref(false);

let timer = null;

function search(type) {
    const endpoint = props.endpoints[type];

    if (! endpoint || term.value.trim().length < 2) {
        results.value[type] = [];
        searching.value[type] = false;

        return;
    }

    searching.value[type] = true;

    const url = new URL(endpoint, window.location.origin);

    url.searchParams.set('search', `name:${term.value.trim()}`);
    url.searchParams.set('searchFields', 'name:like');

    fetch(url.toString(), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    })
        .then((response) => response.json())
        .then((json) => {
            const excluded = added.value[type].map((item) => item.id);

            results.value[type] = (json.data || []).filter((item) => ! excluded.includes(item.id));
        })
        .catch(() => {
            results.value[type] = [];
        })
        .finally(() => {
            searching.value[type] = false;
        });
}

watch(term, () => {
    clearTimeout(timer);
    open.value = term.value.trim().length >= 2;
    timer = setTimeout(() => {
        search('users');
        search('persons');
    }, 300);
});

function add(type, participant) {
    added.value[type] = [...added.value[type], participant];
    term.value = '';
    results.value = { users: [], persons: [] };
    open.value = false;
}

function remove(type, participant) {
    added.value[type] = added.value[type].filter((item) => item.id !== participant.id);
}

function onDocumentClick(event) {
    if (! event.target.closest?.('.t-participants')) {
        open.value = false;
    }
}

document.addEventListener('click', onDocumentClick);
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick));
</script>

<template>
    <div class="t-participants">
        <div class="t-chips">
            <template v-for="type in ['users', 'persons']" :key="type">
                <input v-if="! added[type].length" type="hidden" :name="`participants[${type}][]`" value="">

                <span v-for="participant in added[type]" :key="`${type}-${participant.id}`" class="t-chips__chip">
                    <input type="hidden" :name="`participants[${type}][]`" :value="participant.id">
                    <span>{{ participant.name }}</span>
                    <button type="button" class="t-chips__remove" :aria-label="`${labels.participants || 'Participants'}: ${participant.name}`" @click="remove(type, participant)">
                        <UiIcon name="close" :size="10" :stroke-width="2.4" />
                    </button>
                </span>
            </template>

            <input
                v-model="term"
                type="text"
                class="t-chips__input"
                :placeholder="labels.participants || 'Participants'"
                :aria-label="labels.participants || 'Participants'"
                autocomplete="off"
            >
        </div>

        <div v-if="open" class="t-participants__popup" role="listbox">
            <div v-for="type in ['users', 'persons']" :key="type" class="t-participants__group">
                <p class="t-participants__heading">{{ labels[type] || type }}</p>

                <p v-if="searching[type]" class="t-participants__empty">
                    <UiSpinner :size="14" />
                </p>

                <p v-else-if="! results[type].length" class="t-participants__empty">{{ labels.noResults || 'No results' }}</p>

                <button
                    v-for="participant in results[type]"
                    v-else
                    :key="`${type}-${participant.id}`"
                    type="button"
                    role="option"
                    class="t-participants__option"
                    @click="add(type, participant)"
                >
                    {{ participant.name }}
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.t-participants { position: relative; }
.t-participants__popup {
    position: absolute;
    inset-inline: 0;
    inset-block-start: calc(100% + 4px);
    z-index: 30;
    display: flex;
    flex-direction: column;
    gap: var(--t-spacing-2);
    padding: var(--t-spacing-2);
    border: 1px solid var(--t-border-color-light);
    border-radius: var(--t-border-radius-sm);
    background: var(--t-background-primary);
    box-shadow: var(--t-box-shadow-strong);
}
.t-participants__group { display: flex; flex-direction: column; gap: 2px; }
.t-participants__heading { font-size: var(--t-font-size-xs); font-weight: var(--t-font-weight-medium); color: var(--t-font-color-secondary); }
.t-participants__empty { font-size: var(--t-font-size-xs); color: var(--t-font-color-tertiary); }
.t-participants__option { text-align: start; padding: var(--t-spacing-1) var(--t-spacing-2); border: 0; border-radius: var(--t-border-radius-sm); background: transparent; color: var(--t-font-color-primary); font-size: var(--t-font-size-xs); cursor: pointer; }
.t-participants__option:hover { background: var(--t-background-secondary); }
</style>
