<script setup>
import { ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';

const props = defineProps({
    src: { type: String, required: true },
    labels: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
});

const term = ref('');
const open = ref(false);
const loading = ref(false);
const results = ref([]);
let timer = null;
let requestToken = 0;

function search() {
    clearTimeout(timer);

    const query = term.value.trim();

    if (query.length <= 1) {
        results.value = [];
        open.value = false;
        loading.value = false;

        return;
    }

    open.value = true;
    loading.value = true;

    timer = setTimeout(async () => {
        const token = ++requestToken;

        try {
            const response = await fetch(`${props.src}?query=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('search failed');
            }

            const payload = await response.json();

            if (token === requestToken) {
                results.value = payload?.data || [];
            }
        } catch (error) {
            if (token === requestToken) {
                results.value = [];
            }
        } finally {
            if (token === requestToken) {
                loading.value = false;
            }
        }
    }, 500);
}

function closeOnFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        open.value = false;
    }
}
</script>

<template>
    <div class="t-config-search" @focusout="closeOnFocusOut">
        <span class="t-config-search__icon" aria-hidden="true">
            <UiIcon name="search" :size="16" />
        </span>
        <input
            v-model="term"
            type="search"
            class="t-input t-config-search__input"
            :placeholder="labels.placeholder"
            :aria-label="labels.placeholder"
            @input="search"
            @focus="term.trim().length >= 2 && (open = true)"
        />
        <div v-if="open" class="t-config-search__panel" role="listbox">
            <div v-if="loading" class="t-config-search__empty">{{ labels.loading }}</div>
            <template v-else>
                <a
                    v-for="category in results"
                    :key="category.url || category.title"
                    :href="category.url"
                    class="t-config-search__result"
                    role="option"
                >
                    {{ category.title }}
                </a>
                <div v-if="!results.length" class="t-config-search__empty">{{ labels.noResults }}</div>
            </template>
        </div>
    </div>
</template>
