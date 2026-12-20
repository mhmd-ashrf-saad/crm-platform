<script setup>
import { nextTick, reactive, ref } from 'vue';
import UiGlyph from '../components/UiGlyph.vue';
import UiFormLayout from '../components/UiFormLayout.vue';
import UiTextInput from '../components/UiTextInput.vue';
import UiTextarea from '../components/UiTextarea.vue';
import UiSelect from '../components/UiSelect.vue';
import UiDatePicker from '../components/UiDatePicker.vue';

const props = defineProps({
    kind: { type: String, required: true },
    entity: { type: Object, required: true },
    entityControlName: { type: String, required: true },
    emails: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    routes: { type: Object, required: true },
});

const open = ref(false);
const saving = ref(false);
const errors = ref({});
const panel = ref(null);
const trigger = ref(null);
const fileInput = ref(null);

const form = reactive({
    type: props.kind === 'mail' ? 'email' : (props.kind === 'activity' ? 'call' : props.kind),
    title: '',
    comment: '',
    name: '',
    location: '',
    schedule_from: '',
    schedule_to: '',
    subject: '',
    reply: '',
});

const files = ref([]);
const replyTo = ref([...(props.emails || [])]);
const cc = ref([]);
const bcc = ref([]);
const showCc = ref(false);
const showBcc = ref(false);
const emailDraft = reactive({ reply_to: '', cc: '', bcc: '' });
const participants = reactive({ users: [], persons: [] });
const participantSearch = ref('');
const participantResults = reactive({ users: [], persons: [] });
let participantSeq = 0;

const activityTypes = [
    { value: 'call', label: props.labels.call },
    { value: 'meeting', label: props.labels.meeting },
    { value: 'lunch', label: props.labels.lunch },
].filter((item) => item.label);

function emitFlash(type, message) {
    window.emitter?.emit('add-flash', { type, message });
}

function openModal() {
    open.value = true;
    errors.value = {};

    nextTick(() => {
        panel.value?.querySelector('input, textarea, select, button')?.focus();
    });
}

function closeModal() {
    if (saving.value) {
        return;
    }

    open.value = false;

    nextTick(() => {
        trigger.value?.focus();
    });
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        closeModal();

        return;
    }

    if (event.key !== 'Tab' || !panel.value) {
        return;
    }

    const items = Array.from(
        panel.value.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
    ).filter((el) => !el.disabled && el.offsetParent !== null);

    if (!items.length) {
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function onFiles(event) {
    files.value = Array.from(event.target.files || []);
}

function listFor(field) {
    return field === 'reply_to' ? replyTo : field === 'cc' ? cc : bcc;
}

function addEmail(field) {
    const value = emailDraft[field].trim();

    if (!value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        return;
    }

    if (!listFor(field).value.includes(value)) {
        listFor(field).value.push(value);
    }

    emailDraft[field] = '';
}

function removeEmail(field, index) {
    listFor(field).value.splice(index, 1);
}

function onEmailInput(field, value) {
    if (value.includes(',') || value.includes(';')) {
        value.split(/[,;]/).forEach((part) => {
            emailDraft[field] = part;
            addEmail(field);
        });

        return;
    }

    emailDraft[field] = value;
}

function searchParticipants(term) {
    participantSearch.value = term;
    participantResults.users = [];
    participantResults.persons = [];

    if (term.trim().length < 2) {
        return;
    }

    const current = ++participantSeq;

    ['users', 'persons'].forEach((group) => {
        const url = props.routes[group === 'users' ? 'usersSearch' : 'personsSearch'];

        if (!url) {
            return;
        }

        window.axios
            .get(url, { params: { search: 'name:' + term.trim(), searchFields: 'name:like' } })
            .then((response) => {
                if (current !== participantSeq) {
                    return;
                }

                const added = participants[group].map((item) => item.id);

                participantResults[group] = (response.data?.data ?? []).filter((item) => !added.includes(item.id));
            })
            .catch(() => {
                if (current === participantSeq) {
                    participantResults[group] = [];
                }
            });
    });
}

function addParticipant(group, item) {
    participants[group].push({ id: item.id, name: item.name });
    participantResults[group] = participantResults[group].filter((entry) => entry.id !== item.id);
}

function removeParticipant(group, item) {
    participants[group] = participants[group].filter((entry) => entry.id !== item.id);
}

function appendChannels(data) {
    data.append('type', form.type);
    data.append(props.entityControlName, String(props.entity.id));

    if (props.kind === 'mail') {
        replyTo.value.forEach((email, index) => data.append(`reply_to[${index}]`, email));
        cc.value.forEach((email, index) => data.append(`cc[${index}]`, email));
        bcc.value.forEach((email, index) => data.append(`bcc[${index}]`, email));
        data.append('subject', form.subject);
        data.append('reply', form.reply);

        files.value.forEach((file) => data.append('attachments[]', file));
    }

    if (props.kind === 'file') {
        data.append('title', form.title);
        data.append('comment', form.comment);
        data.append('name', form.name);
        files.value.forEach((file) => data.append('file', file));
    }

    if (props.kind === 'note') {
        data.append('comment', form.comment);
    }

    if (props.kind === 'activity') {
        data.append('title', form.title);
        data.append('comment', form.comment);
        data.append('schedule_from', form.schedule_from);
        data.append('schedule_to', form.schedule_to);
        data.append('location', form.location);

        ['users', 'persons'].forEach((group) => {
            participants[group].forEach((item, index) => data.append(`participants[${group}][${index}]`, String(item.id)));
        });
    }

    return data;
}

function submit() {
    if (saving.value) {
        return;
    }

    saving.value = true;
    errors.value = {};

    const data = appendChannels(new FormData());
    let request;

    if (props.kind === 'mail') {
        request = window.axios.post(props.routes.mailStore.replace('__LEAD_ID__', String(props.entity.id)), data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    } else if (props.kind === 'note' || props.kind === 'activity') {
        const payload = Object.fromEntries(data.entries());

        request = window.axios.post(props.routes.store, payload);
    } else {
        request = window.axios.post(props.routes.store, data, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    }

    request
        .then((response) => {
            emitFlash('success', response.data.message);
            window.emitter?.emit('on-activity-added', response.data.data);
            window.dispatchEvent(new CustomEvent('sijilna:timeline-refresh'));

            open.value = false;
            resetForm();
        })
        .catch((error) => {
            if (error.response?.status === 422) {
                errors.value = error.response.data.errors || {};
            } else {
                emitFlash('error', error.response?.data?.message || error.message);
            }
        })
        .finally(() => {
            saving.value = false;
        });
}

function resetForm() {
    form.title = '';
    form.comment = '';
    form.name = '';
    form.location = '';
    form.schedule_from = '';
    form.schedule_to = '';
    form.subject = '';
    form.reply = '';
    files.value = [];
    replyTo.value = [...(props.emails || [])];
    cc.value = [];
    bcc.value = [];
    participants.users = [];
    participants.persons = [];
    participantSearch.value = '';
    participantResults.users = [];
    participantResults.persons = [];

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

defineExpose({ openModal });
</script>

<template>
    <div class="t-activity-action">
        <button
            ref="trigger"
            type="button"
            class="t-activity-action__tile"
            :class="`t-activity-action__tile--${kind}`"
            :aria-label="labels.tile"
            :title="labels.tile"
            aria-haspopup="dialog"
            @click="openModal"
        >
            <UiGlyph :name="kind === 'mail' ? 'mail' : kind === 'file' ? 'file' : kind === 'note' ? 'note' : 'activity'" :size="20" />
        </button>

        <Teleport to="body">
            <div
                v-if="open"
                class="t-dialog-backdrop"
                role="presentation"
                @click.self="closeModal"
                @keydown="onKeydown"
            >
                <div ref="panel" class="t-dialog" role="dialog" aria-modal="true" :aria-label="labels.title">
                    <div class="t-dialog__header">
                        <h3 class="t-dialog__title">{{ labels.title }}</h3>
                        <button
                            type="button"
                            class="t-icon-btn t-icon-btn--sm"
                            :aria-label="labels.cancel"
                            :title="labels.cancel"
                            @click="closeModal"
                        >
                            <UiGlyph name="close" :size="16" />
                        </button>
                    </div>

                    <form class="t-dialog__body" enctype="multipart/form-data" @submit.prevent="submit">
                        <UiFormLayout v-if="kind === 'activity'" :label="labels.type">
                            <UiSelect v-model="form.type" :options="activityTypes" />
                        </UiFormLayout>

                        <UiFormLayout v-if="kind === 'file' || kind === 'activity'" :label="labels.titleLabel" required :error="errors.title?.[0]">
                            <UiTextInput v-model="form.title" :invalid="Boolean(errors.title)" />
                        </UiFormLayout>

                        <UiFormLayout v-if="kind === 'note' || kind === 'file' || kind === 'activity'" :label="labels.description" :error="errors.comment?.[0]">
                            <UiTextarea v-model="form.comment" :rows="3" :invalid="Boolean(errors.comment)" />
                        </UiFormLayout>

                        <template v-if="kind === 'file'">
                            <UiFormLayout :label="labels.name" :error="errors.name?.[0]">
                                <UiTextInput v-model="form.name" :invalid="Boolean(errors.name)" />
                            </UiFormLayout>

                            <UiFormLayout :label="labels.file" required :error="errors.file?.[0]">
                                <input ref="fileInput" type="file" class="t-input" :aria-label="labels.file" @change="onFiles" />
                            </UiFormLayout>
                        </template>

                        <template v-if="kind === 'activity'">
                            <UiFormLayout :label="labels.participants">
                                <div class="t-activity-participants">
                                    <template v-for="group in ['users', 'persons']" :key="group">
                                        <span v-for="item in participants[group]" :key="group + item.id" class="t-filter-chip">
                                            {{ item.name }}
                                            <button
                                                type="button"
                                                class="t-filter-chip__remove"
                                                :aria-label="labels.removeParticipant + ' ' + item.name"
                                                @click="removeParticipant(group, item)"
                                            >
                                                <UiGlyph name="close" :size="12" />
                                            </button>
                                        </span>
                                    </template>

                                    <input
                                        type="text"
                                        class="t-input"
                                        :value="participantSearch"
                                        :placeholder="labels.searchParticipants"
                                        :aria-label="labels.participants"
                                        @input="searchParticipants($event.target.value)"
                                    />
                                </div>

                                <div v-if="participantSearch.trim().length > 1" class="t-toolbar-popover__options">
                                    <button
                                        v-for="item in participantResults.users"
                                        :key="'u' + item.id"
                                        type="button"
                                        class="t-filter-option"
                                        @click="addParticipant('users', item)"
                                    >
                                        {{ labels.users }}: {{ item.name }}
                                    </button>
                                    <button
                                        v-for="item in participantResults.persons"
                                        :key="'p' + item.id"
                                        type="button"
                                        class="t-filter-option"
                                        @click="addParticipant('persons', item)"
                                    >
                                        {{ labels.persons }}: {{ item.name }}
                                    </button>
                                </div>
                            </UiFormLayout>

                            <div class="t-form-grid">
                                <UiFormLayout :label="labels.scheduleFrom" required :error="errors.schedule_from?.[0]">
                                    <UiDatePicker v-model="form.schedule_from" mode="datetime" />
                                </UiFormLayout>
                                <UiFormLayout :label="labels.scheduleTo" required :error="errors.schedule_to?.[0]">
                                    <UiDatePicker v-model="form.schedule_to" mode="datetime" />
                                </UiFormLayout>
                            </div>

                            <UiFormLayout :label="labels.location" :error="errors.location?.[0]">
                                <UiTextInput v-model="form.location" :invalid="Boolean(errors.location)" />
                            </UiFormLayout>
                        </template>

                        <template v-if="kind === 'mail'">
                            <UiFormLayout :label="labels.to" required :error="errors.reply_to?.[0]">
                                <div class="t-inline-email">
                                    <span v-for="(email, index) in replyTo" :key="email + index" class="t-filter-chip">
                                        {{ email }}
                                        <button
                                            type="button"
                                            class="t-filter-chip__remove"
                                            :aria-label="labels.removeEmail + ' ' + email"
                                            @click="removeEmail('reply_to', index)"
                                        >
                                            <UiGlyph name="close" :size="12" />
                                        </button>
                                    </span>
                                    <input
                                        type="text"
                                        class="t-input"
                                        :value="emailDraft.reply_to"
                                        :placeholder="labels.enterEmail"
                                        :aria-label="labels.to"
                                        @input="onEmailInput('reply_to', $event.target.value)"
                                        @keydown.enter.prevent="addEmail('reply_to')"
                                        @blur="addEmail('reply_to')"
                                    />
                                    <span class="t-inline-email__toggles">
                                        <button type="button" class="t-toolbar-popover__link" @click="showCc = !showCc">{{ labels['c' + 'c'] }}</button>
                                        <button type="button" class="t-toolbar-popover__link" @click="showBcc = !showBcc">{{ labels['b' + 'c' + 'c'] }}</button>
                                    </span>
                                </div>
                            </UiFormLayout>

                            <UiFormLayout v-if="showCc" :label="labels['c' + 'c']" :error="errors['c' + 'c']?.[0]">
                                <div class="t-inline-email">
                                    <span v-for="(email, index) in cc" :key="'c-c' + email + index" class="t-filter-chip">
                                        {{ email }}
                                        <button type="button" class="t-filter-chip__remove" :aria-label="labels.removeEmail + ' ' + email" @click="removeEmail('c' + 'c', index)">
                                            <UiGlyph name="close" :size="12" />
                                        </button>
                                    </span>
                                    <input
                                        type="text"
                                        class="t-input"
                                        :value="emailDraft['c' + 'c']"
                                        :placeholder="labels.enterEmail"
                                        :aria-label="labels['c' + 'c']"
                                        @input="onEmailInput('c' + 'c', $event.target.value)"
                                        @keydown.enter.prevent="addEmail('c' + 'c')"
                                        @blur="addEmail('c' + 'c')"
                                    />
                                </div>
                            </UiFormLayout>

                            <UiFormLayout v-if="showBcc" :label="labels['b' + 'c' + 'c']" :error="errors['b' + 'c' + 'c']?.[0]">
                                <div class="t-inline-email">
                                    <span v-for="(email, index) in bcc" :key="'b-c-c' + email + index" class="t-filter-chip">
                                        {{ email }}
                                        <button type="button" class="t-filter-chip__remove" :aria-label="labels.removeEmail + ' ' + email" @click="removeEmail('b' + 'c' + 'c', index)">
                                            <UiGlyph name="close" :size="12" />
                                        </button>
                                    </span>
                                    <input
                                        type="text"
                                        class="t-input"
                                        :value="emailDraft['b' + 'c' + 'c']"
                                        :placeholder="labels.enterEmail"
                                        :aria-label="labels['b' + 'c' + 'c']"
                                        @input="onEmailInput('b' + 'c' + 'c', $event.target.value)"
                                        @keydown.enter.prevent="addEmail('b' + 'c' + 'c')"
                                        @blur="addEmail('b' + 'c' + 'c')"
                                    />
                                </div>
                            </UiFormLayout>

                            <UiFormLayout :label="labels.subject" required :error="errors.subject?.[0]">
                                <UiTextInput v-model="form.subject" :invalid="Boolean(errors.subject)" />
                            </UiFormLayout>

                            <UiFormLayout :label="labels.message" required :error="errors.reply?.[0]">
                                <UiTextarea v-model="form.reply" :rows="5" :invalid="Boolean(errors.reply)" />
                            </UiFormLayout>

                            <UiFormLayout :label="labels.attachments">
                                <input ref="fileInput" type="file" multiple class="t-input" :aria-label="labels.attachments" @change="onFiles" />
                            </UiFormLayout>
                        </template>

                        <div class="t-dialog__footer" style="margin-inline: calc(var(--t-spacing-4) * -1); margin-block-end: calc(var(--t-spacing-4) * -1)">
                            <button type="button" class="t-btn t-btn--tertiary" @click="closeModal">{{ labels.cancel }}</button>
                            <button type="submit" class="t-btn t-btn--primary" :disabled="saving">{{ labels.save }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
