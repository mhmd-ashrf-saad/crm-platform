<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import UiModal from './UiModal.vue';
import UiButton from './UiButton.vue';
import UiIcon from './UiIcon.vue';
import UiRecipientChips from './UiRecipientChips.vue';
import UiRichText from './UiRichText.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    mode: { type: String, default: 'create' },
    draft: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
    uploadUrl: { type: String, default: '' },
    allowDraft: { type: Boolean, default: true },
    allowSubject: { type: Boolean, default: true },
    parentId: { type: [Number, String, null], default: null },
});

const emit = defineEmits(['update:modelValue', 'saved', 'error']);

const empty = () => ({
    id: null,
    reply_to: [],
    cc: [],
    bcc: [],
    subject: '',
    reply: '',
});

const form = ref(empty());
const files = ref([]);
const showCc = ref(false);
const showBcc = ref(false);
const storing = ref(false);
const errors = ref({});
const fileInput = ref(null);

const title = computed(() => props.labels.title || (props.mode === 'reply' ? 'Reply' : 'Compose Mail'));

function reset(source = {}) {
    const draft = source || {};

    form.value = {
        id: draft.id ?? null,
        reply_to: Array.isArray(draft.reply_to) ? [...draft.reply_to] : [],
        cc: Array.isArray(draft.cc) ? [...draft.cc] : [],
        bcc: Array.isArray(draft.bcc) ? [...draft.bcc] : [],
        subject: draft.subject || '',
        reply: draft.reply || '',
    };

    showCc.value = form.value.cc.length > 0;
    showBcc.value = form.value.bcc.length > 0;
    files.value = [];
    errors.value = {};
}

watch(() => props.modelValue, (open) => {
    if (open) {
        reset(props.draft || {});
    }
});

watch(() => props.draft, (draft) => {
    if (props.modelValue) {
        reset(draft || {});
    }
});

onMounted(() => {
    if (props.modelValue) {
        reset(props.draft || {});
    }
});

function pickFiles() {
    fileInput.value?.click();
}

function onFiles(event) {
    files.value = Array.from(event.target.files || []);
}

function rawChips(name) {
    const input = document.querySelector(`input[name="temp-${name}"]`);

    if (! input?.value) {
        return [];
    }

    return input.value.split(/[\s,;]+/).map((part) => part.trim()).filter((value) => value.includes('@'));
}

function mergedChips(name, existing) {
    return Array.from(new Set([...existing, ...rawChips(name)]));
}

async function submit(asDraft = false) {
    if (storing.value) {
        return;
    }

    errors.value = {};

    const payload = {
        id: form.value.id,
        reply_to: mergedChips('reply_to', form.value.reply_to),
        cc: mergedChips('cc', form.value.cc),
        bcc: mergedChips('bcc', form.value.bcc),
        subject: form.value.subject,
        reply: form.value.reply,
    };

    if (! payload.reply_to.length) {
        errors.value.reply_to = props.labels.toRequired || 'To is required';
        return;
    }

    if (! payload.reply?.trim()) {
        errors.value.reply = props.labels.replyRequired || 'Message is required';
        return;
    }

    if (props.allowSubject && ! payload.subject?.trim()) {
        errors.value.subject = props.labels.subjectRequired || 'Subject is required';
        return;
    }

    const data = new FormData();

    payload.reply_to.forEach((value) => data.append('reply_to[]', value));
    payload.cc.forEach((value) => data.append('cc[]', value));
    payload.bcc.forEach((value) => data.append('bcc[]', value));

    if (props.allowSubject) {
        data.append('subject', payload.subject);
    }

    data.append('reply', payload.reply);
    data.append('is_draft', asDraft ? '1' : '0');

    if (props.parentId) {
        data.append('parent_id', String(props.parentId));
    }

    files.value.forEach((file) => data.append('attachments[]', file));

    let url = props.urls.store;

    if (payload.id) {
        data.append('_method', 'PUT');
        url = props.urls.update.replace(':id', String(payload.id));
    }

    storing.value = true;

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': props.csrf,
            },
            credentials: 'same-origin',
            body: data,
        });

        const json = await response.json().catch(() => ({}));

        if (! response.ok) {
            if (response.status === 422) {
                errors.value = Object.fromEntries(
                    Object.entries(json.errors || {}).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])
                );
            }

            emit('error', json);

            return;
        }

        emit('saved', json);
        emit('update:modelValue', false);
        reset(empty());
    } catch (error) {
        emit('error', { message: error?.message });
    } finally {
        storing.value = false;
    }
}
</script>

<template>
    <UiModal
        :model-value="modelValue"
        testid="mail.composer.modal"
        size="xl"
        :title="title"
        :labels="labels"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <form class="t-mail-composer" data-testid="mail.composer" @submit.prevent="submit(false)">
            <div class="t-mail-composer__field">
                <label class="t-mail-composer__label" for="composer-reply-to">{{ labels.to || 'To' }} *</label>

                <div class="t-mail-composer__row">
                    <UiRecipientChips
                        v-model="form.reply_to"
                        name="reply_to"
                        input-name="temp-reply_to"
                        :label="labels.to || 'To'"
                        :placeholder="labels.enterEmails || 'Enter email addresses'"
                        id="composer-reply-to"
                        testid="mail.composer.reply-to"
                    />

                    <div class="t-mail-composer__toggles">
                        <button type="button" class="t-mail-composer__toggle" data-testid="mail.composer.cc-toggle" :aria-expanded="showCc ? 'true' : 'false'" @click="showCc = ! showCc">CC</button>
                        <button type="button" class="t-mail-composer__toggle" data-testid="mail.composer.bcc-toggle" :aria-expanded="showBcc ? 'true' : 'false'" @click="showBcc = ! showBcc">BCC</button>
                    </div>
                </div>

                <p v-if="errors.reply_to" class="t-mail-composer__error" role="alert">{{ errors.reply_to }}</p>
            </div>

            <div v-if="showCc" class="t-mail-composer__field">
                <label class="t-mail-composer__label" for="composer-cc">{{ labels.cc || 'CC' }}</label>

                <UiRecipientChips
                    v-model="form.cc"
                    name="cc"
                    input-name="temp-cc"
                    :label="labels.cc || 'CC'"
                    :placeholder="labels.enterEmails || 'Enter email addresses'"
                    id="composer-cc"
                    testid="mail.composer.cc"
                />
            </div>

            <div v-if="showBcc" class="t-mail-composer__field">
                <label class="t-mail-composer__label" for="composer-bcc">{{ labels.bcc || 'BCC' }}</label>

                <UiRecipientChips
                    v-model="form.bcc"
                    name="bcc"
                    input-name="temp-bcc"
                    :label="labels.bcc || 'BCC'"
                    :placeholder="labels.enterEmails || 'Enter email addresses'"
                    id="composer-bcc"
                    testid="mail.composer.bcc"
                />
            </div>

            <div v-if="allowSubject" class="t-mail-composer__field">
                <label class="t-mail-composer__label" for="subject">{{ labels.subject || 'Subject' }} *</label>

                <input
                    id="subject"
                    data-testid="mail.composer.subject"
                    v-model="form.subject"
                    name="subject"
                    type="text"
                    class="t-mail-composer__input"
                    :aria-label="labels.subject || 'Subject'"
                    autocomplete="off"
                >

                <p v-if="errors.subject" class="t-mail-composer__error" role="alert">{{ errors.subject }}</p>
            </div>

            <div class="t-mail-composer__field">
                <label class="t-mail-composer__label" for="reply">{{ labels.message || 'Message' }} *</label>

                <UiRichText
                    id="reply"
                    name="reply"
                    data-testid="mail.composer.reply"
                    v-model="form.reply"
                    :label="labels.message || 'Message'"
                    :upload-url="uploadUrl"
                    :csrf="csrf"
                />

                <p v-if="errors.reply" class="t-mail-composer__error" role="alert">{{ errors.reply }}</p>
            </div>

            <div class="t-mail-composer__attachments">
                <input ref="fileInput" id="file-upload" type="file" multiple class="t-mail-composer__file" @change="onFiles">

                <label for="file-upload" class="t-mail-composer__attach">
                    <UiIcon name="paperclip" :size="16" :stroke-width="1.8" />
                    <span>{{ labels.attachment || 'Attachment' }}</span>
                </label>

                <ul v-if="files.length" class="t-mail-composer__filelist">
                    <li v-for="file in files" :key="file.name">{{ file.name }}</li>
                </ul>
            </div>

            <footer class="t-mail-composer__footer">
                <button
                    v-if="allowDraft"
                    type="button"
                    class="t-btn t-btn--tertiary"
                    data-testid="mail.composer.draft"
                    :disabled="storing"
                    @click="submit(true)"
                >
                    {{ labels.draft || 'Draft' }}
                </button>

                <UiButton
                    variant="primary"
                    type="submit"
                    testid="mail.composer.send"
                    :disabled="storing"
                >
                    {{ labels.send || 'Send' }}
                </UiButton>
            </footer>
        </form>
    </UiModal>
</template>
