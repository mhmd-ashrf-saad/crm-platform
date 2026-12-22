<script setup>
import { computed, ref } from 'vue';
import UiSidePanel from './UiSidePanel.vue';
import UiAvatar from './UiAvatar.vue';
import UiButton from './UiButton.vue';
import UiIcon from './UiIcon.vue';
import UiModal from './UiModal.vue';

const props = defineProps({
    email: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
    urls: { type: Object, default: () => ({}) },
    csrf: { type: String, default: '' },
    permissions: { type: Object, default: () => ({}) },
    markers: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['linked']);

const person = ref(props.email.person || null);
const lead = ref(props.email.lead || null);
const personId = ref(props.email.person_id ?? props.email.person?.id ?? null);
const leadId = ref(props.email.lead_id ?? props.email.lead?.id ?? null);

const personQuery = ref('');
const personResults = ref([]);
const personSearching = ref(false);
const showPersonPopup = ref(false);

const leadQuery = ref('');
const leadResults = ref([]);
const leadSearching = ref(false);
const showLeadPopup = ref(false);

const personModal = ref(false);
const leadModal = ref(false);
const newPerson = ref({ name: '', email: '', phone: '' });
const newLead = ref({ title: '' });
const saving = ref(false);
const formError = ref('');

let personTimer = null;
let leadTimer = null;

const personEmails = computed(() => (person.value?.emails || []).map((entry) => entry.value).filter(Boolean));
const personPhones = computed(() => (person.value?.contact_numbers || []).map((entry) => entry.value).filter(Boolean));

function headers(json = false) {
    const result = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': props.csrf,
    };

    if (json) {
        result['Content-Type'] = 'application/json';
    }

    return result;
}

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

function searchPersons() {
    clearTimeout(personTimer);

    if (personQuery.value.trim().length < 3) {
        personResults.value = [];

        return;
    }

    personTimer = setTimeout(async () => {
        personSearching.value = true;

        try {
            const url = new URL(props.urls.contactsSearch, window.location.origin);

            url.searchParams.set('query', personQuery.value.trim());

            const response = await fetch(url.toString(), { headers: headers(), credentials: 'same-origin' });
            const json = await response.json();

            personResults.value = json.data || [];
        } catch (e) {
            personResults.value = [];
        } finally {
            personSearching.value = false;
        }
    }, 350);
}

function searchLeads() {
    clearTimeout(leadTimer);

    if (leadQuery.value.trim().length < 3) {
        leadResults.value = [];

        return;
    }

    leadTimer = setTimeout(async () => {
        leadSearching.value = true;

        try {
            const url = new URL(props.urls.leadsSearch, window.location.origin);

            url.searchParams.set('query', leadQuery.value.trim());

            const response = await fetch(url.toString(), { headers: headers(), credentials: 'same-origin' });
            const json = await response.json();

            leadResults.value = json.data || [];
        } catch (e) {
            leadResults.value = [];
        } finally {
            leadSearching.value = false;
        }
    }, 350);
}

async function updateEmail(payload) {
    const response = await fetch(props.urls.update.replace(':id', String(props.email.id)), {
        method: 'POST',
        headers: headers(true),
        credentials: 'same-origin',
        body: JSON.stringify({ _method: 'PUT', ...payload }),
    });

    const json = await response.json().catch(() => ({}));

    if (! response.ok) {
        throw json;
    }

    flash('success', json.message);

    return json;
}

async function linkPerson(item) {
    try {
        await updateEmail({ person_id: item.id });

        person.value = item;
        personId.value = item.id;
        showPersonPopup.value = false;
        personQuery.value = '';
        personResults.value = [];
        emit('linked', { person: item });
    } catch (error) {
        flash('error', error?.message);
    }
}

function unlinkPerson() {
    confirmAction(async () => {
        try {
            await updateEmail({ person_id: null });

            person.value = null;
            personId.value = null;
            emit('linked', { person: null });
        } catch (error) {
            flash('error', error?.message);
        }
    });
}

async function linkLead(item) {
    try {
        await updateEmail({ lead_id: item.id });

        lead.value = item;
        leadId.value = item.id;
        showLeadPopup.value = false;
        leadQuery.value = '';
        leadResults.value = [];
        emit('linked', { lead: item });
    } catch (error) {
        flash('error', error?.message);
    }
}

function unlinkLead() {
    confirmAction(async () => {
        try {
            await updateEmail({ lead_id: null });

            lead.value = null;
            leadId.value = null;
            emit('linked', { lead: null });
        } catch (error) {
            flash('error', error?.message);
        }
    });
}

async function createPerson() {
    formError.value = '';

    if (! newPerson.value.name.trim()) {
        formError.value = props.labels.nameRequired || 'Name is required';

        return;
    }

    saving.value = true;

    const body = new FormData();

    body.append('name', newPerson.value.name.trim());

    if (newPerson.value.email.trim()) {
        body.append('emails[0][value]', newPerson.value.email.trim());
        body.append('emails[0][label]', 'work');
    }

    if (newPerson.value.phone.trim()) {
        body.append('contact_numbers[0][value]', newPerson.value.phone.trim());
        body.append('contact_numbers[0][label]', 'work');
    }

    try {
        const response = await fetch(props.urls.personsStore, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': props.csrf,
            },
            credentials: 'same-origin',
            body,
        });

        const json = await response.json().catch(() => ({}));

        if (! response.ok) {
            formError.value = json.message || Object.values(json.errors || {})[0]?.[0] || props.labels.saveFailed || 'Could not save';

            return;
        }

        flash('success', json.message);
        personModal.value = false;
        newPerson.value = { name: '', email: '', phone: '' };

        if (json.data?.id) {
            await linkPerson({ ...json.data, emails: [{ value: newPerson.value.email }] });
        }
    } catch (error) {
        formError.value = error?.message;
    } finally {
        saving.value = false;
    }
}

async function createLead() {
    formError.value = '';

    if (! newLead.value.title.trim()) {
        formError.value = props.labels.titleRequired || 'Title is required';

        return;
    }

    saving.value = true;

    const body = new FormData();

    body.append('title', newLead.value.title.trim());
    body.append('lead_pipeline_stage_id', '1');

    try {
        const response = await fetch(props.urls.leadsStore, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': props.csrf,
            },
            credentials: 'same-origin',
            body,
        });

        const json = await response.json().catch(() => ({}));

        if (! response.ok) {
            formError.value = json.message || Object.values(json.errors || {})[0]?.[0] || props.labels.saveFailed || 'Could not save';

            return;
        }

        flash('success', json.message);
        leadModal.value = false;

        const created = json.data?.id ? json.data : { id: json.data?.id, title: newLead.value.title };

        newLead.value = { title: '' };

        if (created.id) {
            await linkLead(created);
        }
    } catch (error) {
        formError.value = error?.message;
    } finally {
        saving.value = false;
    }
}

const showLinks = computed(() => props.permissions.any);
</script>

<template>
    <div v-if="showLinks" class="t-mail-links" data-testid="mail.links">
        <span v-html="markers.actionMailBefore"></span>

        <UiSidePanel :title="labels.linkTitle || 'Link'" testid="mail.links.panel">
            <span v-html="markers.contactLookupBefore"></span>

            <section class="t-mail-links__section">
                <h3 class="t-mail-links__title">{{ labels.contact || 'Contact' }}</h3>

                <div v-if="person" class="t-mail-links__linked">
                    <div class="t-mail-links__identity">
                        <UiAvatar :name="person.name" :size="28" />
                        <div>
                            <p class="t-mail-links__name">{{ person.name }}</p>
                            <p v-if="person.job_title" class="t-mail-links__muted">{{ person.job_title }}</p>
                        </div>
                    </div>

                    <a
                        v-for="address in personEmails"
                        :key="address"
                        class="t-mail-links__value"
                        :href="`mailto:${address}`"
                        dir="ltr"
                    >{{ address }}</a>

                    <a
                        v-for="phone in personPhones"
                        :key="phone"
                        class="t-mail-links__value"
                        :href="`tel:${phone}`"
                        dir="ltr"
                    >{{ phone }}</a>

                    <div class="t-mail-links__actions">
                        <a
                            v-if="permissions.editPerson && urls.personEdit"
                            class="t-icon-btn t-icon-btn--sm"
                            :href="urls.personEdit.replace(':id', String(personId))"
                            target="_blank"
                            rel="noopener"
                            :aria-label="labels.openContact || 'Open contact'"
                            :title="labels.openContact || 'Open contact'"
                        >
                            <UiIcon name="external" :size="14" :stroke-width="2" />
                        </a>

                        <button type="button" class="t-icon-btn t-icon-btn--sm" :aria-label="labels.unlink || 'Unlink'" :title="labels.unlink || 'Unlink'" @click="unlinkPerson">
                            <UiIcon name="unlink" :size="14" :stroke-width="2" />
                        </button>
                    </div>
                </div>

                <div v-else class="t-mail-links__lookup">
                    <button type="button" class="t-mail-links__trigger" data-testid="mail.links.person.trigger" :aria-expanded="showPersonPopup ? 'true' : 'false'" @click="showPersonPopup = ! showPersonPopup">
                        <span>{{ labels.searchExistingContact || 'Search an existing contact' }}</span>
                        <UiIcon name="chevron-down" :size="14" :stroke-width="2" />
                    </button>

                    <div v-if="showPersonPopup" class="t-mail-links__popup">
                        <input
                            v-model="personQuery"
                            type="text"
                            class="t-mail-links__input"
                            :placeholder="labels.search || 'Search...'"
                            :aria-label="labels.search || 'Search...'"
                            @input="searchPersons"
                        >

                        <ul v-if="personResults.length" class="t-mail-links__results">
                            <li v-for="item in personResults" :key="item.id">
                                <button type="button" class="t-mail-links__result" @click="linkPerson(item)">
                                    <UiAvatar :name="item.name" :size="24" />
                                    <span>{{ item.name }}</span>
                                </button>
                            </li>
                        </ul>

                        <p v-else class="t-mail-links__muted">{{ personSearching ? (labels.searching || 'Searching…') : (labels.noResult || 'No result found') }}</p>

                        <button v-if="permissions.createPerson" type="button" class="t-mail-links__create" @click="showPersonPopup = false; formError = ''; personModal = true">
                            <UiIcon name="plus" :size="14" :stroke-width="2" />
                            <span>{{ labels.addNewContact || 'Add new contact' }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <span v-html="markers.contactLookupAfter"></span>

            <span v-html="markers.leadLookupBefore"></span>

            <section class="t-mail-links__section">
                <h3 class="t-mail-links__title">{{ labels.lead || 'Lead' }}</h3>

                <div v-if="lead" class="t-mail-links__linked">
                    <div class="t-mail-links__identity">
                        <UiIcon name="leads" :size="20" :stroke-width="1.8" />
                        <div>
                            <p class="t-mail-links__name">{{ lead.title }}</p>
                        </div>
                    </div>

                    <div class="t-mail-links__actions">
                        <a
                            v-if="permissions.viewLead && urls.leadView"
                            class="t-icon-btn t-icon-btn--sm"
                            :href="urls.leadView.replace(':id', String(leadId))"
                            target="_blank"
                            rel="noopener"
                            :aria-label="labels.openLead || 'Open lead'"
                            :title="labels.openLead || 'Open lead'"
                        >
                            <UiIcon name="external" :size="14" :stroke-width="2" />
                        </a>

                        <button type="button" class="t-icon-btn t-icon-btn--sm" :aria-label="labels.unlink || 'Unlink'" :title="labels.unlink || 'Unlink'" @click="unlinkLead">
                            <UiIcon name="unlink" :size="14" :stroke-width="2" />
                        </button>
                    </div>
                </div>

                <div v-else class="t-mail-links__lookup">
                    <button type="button" class="t-mail-links__trigger" data-testid="mail.links.lead.trigger" :aria-expanded="showLeadPopup ? 'true' : 'false'" @click="showLeadPopup = ! showLeadPopup">
                        <span>{{ labels.searchExistingLead || 'Search an existing lead' }}</span>
                        <UiIcon name="chevron-down" :size="14" :stroke-width="2" />
                    </button>

                    <div v-if="showLeadPopup" class="t-mail-links__popup">
                        <input
                            v-model="leadQuery"
                            type="text"
                            class="t-mail-links__input"
                            :placeholder="labels.search || 'Search...'"
                            :aria-label="labels.search || 'Search...'"
                            @input="searchLeads"
                        >

                        <ul v-if="leadResults.length" class="t-mail-links__results">
                            <li v-for="item in leadResults" :key="item.id">
                                <button type="button" class="t-mail-links__result" @click="linkLead(item)">
                                    <UiIcon name="leads" :size="16" :stroke-width="1.8" />
                                    <span>{{ item.title }}</span>
                                </button>
                            </li>
                        </ul>

                        <p v-else class="t-mail-links__muted">{{ leadSearching ? (labels.searching || 'Searching…') : (labels.noResult || 'No result found') }}</p>

                        <button v-if="permissions.createLead" type="button" class="t-mail-links__create" @click="showLeadPopup = false; formError = ''; leadModal = true">
                            <UiIcon name="plus" :size="14" :stroke-width="2" />
                            <span>{{ labels.addNewLead || 'Add new lead' }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <span v-html="markers.leadLookupAfter"></span>
            <span v-html="markers.contactFormBefore"></span>
            <span v-html="markers.contactFormAfter"></span>
            <span v-html="markers.leadFormBefore"></span>
            <span v-html="markers.leadFormAfter"></span>
            <span v-html="markers.actionMailAfter"></span>
        </UiSidePanel>

        <UiModal v-model="personModal" testid="mail.links.person-modal" size="md" :title="labels.addNewContact || 'Add new contact'" :labels="labels">
            <form class="t-mail-links__form" @submit.prevent="createPerson">
                <label class="t-mail-links__label" for="new-person-name">{{ labels.name || 'Name' }} *</label>
                <input id="new-person-name" v-model="newPerson.name" name="name" type="text" class="t-mail-links__input" required>

                <label class="t-mail-links__label" for="new-person-email">{{ labels.email || 'Email' }}</label>
                <input id="new-person-email" v-model="newPerson.email" name="email" type="email" class="t-mail-links__input" dir="ltr">

                <label class="t-mail-links__label" for="new-person-phone">{{ labels.phone || 'Phone' }}</label>
                <input id="new-person-phone" v-model="newPerson.phone" name="phone" type="text" class="t-mail-links__input" dir="ltr">

                <p v-if="formError" class="t-mail-links__error" role="alert">{{ formError }}</p>

                <div class="t-mail-links__form-actions">
                    <UiButton variant="secondary" @click="personModal = false">{{ labels.cancel || 'Cancel' }}</UiButton>
                    <UiButton variant="primary" type="submit" :disabled="saving">{{ labels.save || 'Save' }}</UiButton>
                </div>
            </form>
        </UiModal>

        <UiModal v-model="leadModal" testid="mail.links.lead-modal" size="md" :title="labels.addNewLead || 'Add new lead'" :labels="labels">
            <form class="t-mail-links__form" @submit.prevent="createLead">
                <label class="t-mail-links__label" for="new-lead-title">{{ labels.titleLabel || 'Title' }} *</label>
                <input id="new-lead-title" v-model="newLead.title" name="title" type="text" class="t-mail-links__input" required>

                <p v-if="formError" class="t-mail-links__error" role="alert">{{ formError }}</p>

                <div class="t-mail-links__form-actions">
                    <UiButton variant="secondary" @click="leadModal = false">{{ labels.cancel || 'Cancel' }}</UiButton>
                    <UiButton variant="primary" type="submit" :disabled="saving">{{ labels.save || 'Save' }}</UiButton>
                </div>
            </form>
        </UiModal>
    </div>
</template>
