<script setup>
import { ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';

defineProps({
    messages: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
});

const dismissed = ref([]);

function dismiss(index) {
    dismissed.value = [...dismissed.value, index];
}
</script>

<template>
    <div class="t-flash-stack" aria-live="polite">
        <transition-group name="t-flash">
            <template v-for="(message, index) in messages" :key="index">
                <div
                    v-if="!dismissed.includes(index)"
                    class="t-snackbar"
                    data-testid="flash.message"
                    :data-type="message.type || 'info'"
                    :class="`t-snackbar--${message.type || 'info'}`"
                    role="status"
                >
                    <div class="t-snackbar__body">
                        <span v-if="message.title" class="t-snackbar__title">{{ message.title }}</span>
                        <span>{{ message.text }}</span>
                    </div>
                    <button
                        type="button"
                        class="t-snackbar__close"
                        :aria-label="labels.close"
                        :title="labels.close"
                        @click="dismiss(index)"
                    >
                        <UiIcon name="close" :size="16" />
                    </button>
                </div>
            </template>
        </transition-group>
    </div>
</template>
