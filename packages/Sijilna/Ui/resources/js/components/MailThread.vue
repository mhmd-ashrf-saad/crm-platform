<script setup>
import { computed, nextTick, ref } from 'vue';
import MailThreadItem from './MailThreadItem.vue';
import MailComposer from './MailComposer.vue';
import MailLinkPanel from './MailLinkPanel.vue';
import UiSplitView from './UiSplitView.vue';

const props = defineProps({
    email: { type: Object, required: true },
    urls: { type: Object, default: () => ({}) },
    permissions: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    markers: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
    locale: { type: String, default: 'en' },
    dir: { type: String, default: 'ltr' },
    uploadUrl: { type: String, default: '' },
});

const root = ref(props.email);
const thread = ref([...(props.email.emails || [])]);
const composer = ref(null);
const composerDraft = ref({});
const composerOpen = computed({
    get: () => Boolean(composer.value),
    set: (value) => { if (! value) composer.value = null; },
});


function flash(type, message) {
    if (message) {
        window.emitter?.emit('add-flash', { type, message });
    }
}

function confirmAction(agree) {
    if (window.emitter) {
        window.emitter.emit('open-confirm-modal', { agree });
    } else if (window.confirm(props.labels.confirm || 'Confirm?')) {
        agree();
    }
}

function startReply(type, item) {
    const to = [].concat(item.reply_to || []).filter(Boolean);

    let replyTo = [];
    let cc = [];
    let bcc = [];
    let reply = '';

    if (type === 'reply-all') {
        replyTo = [item.from, ...(item.cc || []), ...(item.bcc || [])].filter(Boolean);
        cc = [].concat(item.cc || []);
        bcc = [].concat(item.bcc || []);
    } else if (type === 'forward') {
        replyTo = [];
        reply = item.reply || '';
    } else {
        replyTo = [item.from || to[0]].filter(Boolean);
    }

    composerDraft.value = {
        reply_to: Array.from(new Set(replyTo)),
        cc: Array.from(new Set(cc)),
        bcc: Array.from(new Set(bcc)),
        reply,
    };

    composer.value = { itemId: item.id, type };
}

function closeComposer() {
    composer.value = null;
    composerDraft.value = {};
}

function onSaved(payload) {
    const created = payload?.data;

    if (created) {
        thread.value = [...thread.value, created];
    }

    flash('success', payload?.message);
    closeComposer();

    nextTick(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }));
}

function onError(payload) {
    if (payload?.message) {
        flash('error', payload.message);
    }
}

function deleteItem(item) {
    confirmAction(async () => {
        try {
            const response = await fetch(props.urls.delete.replace(':id', String(item.id)), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': props.csrf,
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ _method: 'DELETE', type: 'trash' }),
            });

            const json = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw json;
            }

            flash('success', json.message);

            if (composer.value?.itemId === item.id) {
                closeComposer();
            }
        } catch (error) {
            flash('error', error?.message);
        }
    });
}

const rootEmail = computed(() => root.value);
</script>

<template>
    <div :dir="dir" :lang="locale" class="t-mail-thread" data-testid="mail.thread">
        <UiSplitView>
            <span v-html="props.markers.listBefore"></span>

            <div class="t-mail-thread__thread" data-testid="mail.thread.list">
                <MailThreadItem
                    :item="rootEmail"
                    :labels="labels"
                    :urls="urls"
                    :markers="props.markers"
                    is-root
                    @reply="startReply"
                    @delete="deleteItem"
                />

                <MailComposer
                    v-if="composer?.itemId === rootEmail.id"
                    v-model="composerOpen"
                    mode="reply"
                    :draft="composerDraft"
                    :labels="labels"
                    :urls="urls"
                    :csrf="csrf"
                    :upload-url="uploadUrl"
                    :allow-draft="true"
                    :allow-subject="false"
                    :parent-id="rootEmail.id"
                    @saved="onSaved"
                    @error="onError"
                />

                <template v-for="item in thread" :key="item.id">
                    <MailThreadItem
                        :item="item"
                        :labels="labels"
                        :urls="urls"
                        :markers="props.markers"
                        @reply="startReply"
                        @delete="deleteItem"
                    />

                    <MailComposer
                        v-if="composer?.itemId === item.id"
                        v-model="composerOpen"
                        mode="reply"
                        :draft="composerDraft"
                        :labels="labels"
                        :urls="urls"
                        :csrf="csrf"
                        :upload-url="uploadUrl"
                        :allow-draft="true"
                        :allow-subject="false"
                        :parent-id="rootEmail.id"
                        @saved="onSaved"
                        @error="onError"
                    />
                </template>
            </div>

            <span v-html="props.markers.listAfter"></span>

            <template #sidebar>
                <MailLinkPanel
                    :email="rootEmail"
                    :labels="labels"
                    :urls="urls"
                    :csrf="csrf"
                    :permissions="permissions"
                    :markers="props.markers"
                />
            </template>
        </UiSplitView>
    </div>
</template>
