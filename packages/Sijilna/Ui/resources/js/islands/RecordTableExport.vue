<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import UiIcon from '../components/UiIcon.vue';
import UiModal from '../components/UiModal.vue';

const props = defineProps({
    src: { type: String, required: true },
    googleContactsSrc: { type: String, default: null },
    labels: { type: Object, default: () => ({}) },
});

const open = ref(false);
const format = ref('xls');
const available = ref(null);
const applied = ref(null);
const exportingGoogleContacts = ref(false);
const googleContactsStats = ref(null);

const formats = computed(() => {
    const list = [
        { value: 'csv', label: props.labels.csv || 'CSV' },
        { value: 'xls', label: props.labels.xls || 'XLS' },
        { value: 'xlsx', label: props.labels.xlsx || 'XLSX' },
    ];

    if (props.googleContactsSrc) {
        list.push({ value: 'google_contacts', label: props.labels.googleContacts || 'Google Contacts' });
    }

    return list;
});

const flash = (type, message) => {
    window.emitter?.emit('add-flash', { type, message });
};

const client = () => window.axios;

const updateProperties = (detail) => {
    if (!detail) return;
    available.value = detail.available;
    applied.value = detail.applied;
};

const buildParams = () => {
    if (!detailHasState()) return null;

    const params = { sort: {}, filters: {} };

    if (applied.value?.sort?.column && applied.value?.sort?.order) {
        params.sort = applied.value.sort;
    }

    (applied.value?.filters?.columns || []).forEach((column) => {
        params.filters[column.index] = column.value;
    });

    return { applied: applied.value, params };
};

function detailHasState() {
    return Boolean(applied.value || available.value);
}

const exportToGoogleContacts = (params) => {
    const http = client();
    const request = http
        ? http.post(props.googleContactsSrc, params)
        : fetch(props.googleContactsSrc, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                  Accept: 'application/json',
                  'Content-Type': 'application/json',
                  'X-Requested-With': 'XMLHttpRequest',
                  'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
              },
              body: JSON.stringify(params),
          }).then((response) => response.json());

    request
        .then((response) => {
            const payload = response?.data || response;
            exportingGoogleContacts.value = true;
            googleContactsStats.value = {
                total_count: 0,
                exported_count: 0,
                duplicate_count: 0,
                failed_count: 0,
            };
            pollGoogleContactsExportBatch(payload.batch_id);
        })
        .catch((error) => {
            flash('error', error?.response?.data?.message || props.labels.exportError || 'Export failed');
        });
};

const pollGoogleContactsExportBatch = (batchId) => {
    const url = `${props.googleContactsSrc}/${batchId}/stats`;
    const http = client();
    const request = http
        ? http.get(url)
        : fetch(url, {
              credentials: 'same-origin',
              headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          }).then((response) => response.json());

    request.then((response) => {
        const stats = response?.data || response;
        googleContactsStats.value = stats;

        if (!stats.finished) {
            setTimeout(() => pollGoogleContactsExportBatch(batchId), 2000);
            return;
        }

        exportingGoogleContacts.value = false;

        flash(
            stats.failed_count > 0 ? 'warning' : 'success',
            (props.labels.googleSummary || 'Export finished: :exported exported, :duplicate already existed, :failed failed.')
                .replace(':exported', stats.exported_count)
                .replace(':duplicate', stats.duplicate_count)
                .replace(':failed', stats.failed_count),
        );
    });
};

const download = () => {
    const state = buildParams();

    if (!state) {
        return;
    }

    if (!available.value?.records?.length) {
        flash('warning', props.labels.noRecords || 'Nothing to export');
        open.value = false;
        return;
    }

    const { params } = state;

    if (format.value === 'google_contacts') {
        exportToGoogleContacts(params);
        return;
    }

    params.export = 1;
    params.format = format.value;

    const http = client();

    if (http) {
        http.get(props.src, { params, responseType: 'blob' }).then(saveBlob).catch(() => {
            flash('error', props.labels.exportError || 'Export failed');
        });
        return;
    }

    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (key === 'sort') {
            Object.entries(value).forEach(([k, v]) => query.append(`sort[${k}]`, v));
        } else if (key === 'filters') {
            Object.entries(value).forEach(([k, v]) => {
                if (Array.isArray(v)) {
                    v.forEach((entry, i) => query.append(`filters[${k}][${i}]`, entry));
                } else {
                    query.append(`filters[${k}]`, v);
                }
            });
        } else {
            query.append(key, value);
        }
    });

    fetch(`${props.src}?${query.toString()}`, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then((response) => response.blob())
        .then(saveBlob)
        .catch(() => flash('error', props.labels.exportError || 'Export failed'));
};

const saveBlob = (response) => {
    const blob = response instanceof Blob ? response : new Blob([response.data]);
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `${(Math.random() + 1).toString(36).substring(7)}.${format.value}`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
    open.value = false;
};

onMounted(() => {
    window.emitter?.on('change-datagrid', updateProperties);
    window.addEventListener('sijilna:datagrid-state', (event) => updateProperties(event.detail));
});

onBeforeUnmount(() => {
    window.emitter?.off?.('change-datagrid', updateProperties);
});
</script>

<template>
    <div class="t-export">
        <button
            type="button"
            class="t-btn t-btn--ghost t-export-trigger"
            data-testid="datagrid.export.trigger"
            :aria-label="labels.export || 'Export'"
            @click="open = true"
        >
            <UiIcon name="export" :size="16" />
            <span>{{ labels.export || 'Export' }}</span>
        </button>

        <UiModal
            v-model="open"
            testid="datagrid.export.modal"
            size="sm"
            :title="labels.download || 'Download'"
            :labels="{ close: labels.close || 'Close' }"
        >
            <template v-if="!exportingGoogleContacts">
                <div class="t-export__field">
                    <label class="t-export__label" for="t-export-format">
                        {{ labels.format || 'Format' }}
                    </label>
                    <select id="t-export-format" v-model="format" class="t-export__select" data-testid="datagrid.export.format">
                        <option v-for="item in formats" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </option>
                    </select>
                </div>
            </template>

            <template v-else>
                <div class="t-export__progress">
                    <div class="t-export__progress-track">
                        <div class="t-export__progress-bar" />
                    </div>
                    <p class="t-export__progress-text">{{ labels.googleInProgress }}</p>
                    <dl class="t-export__stats">
                        <div>
                            <dt>{{ labels.googleTotal }}</dt>
                            <dd>{{ googleContactsStats?.total_count ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt>{{ labels.googleExported }}</dt>
                            <dd>{{ googleContactsStats?.exported_count ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt>{{ labels.googleDuplicate }}</dt>
                            <dd>{{ googleContactsStats?.duplicate_count ?? 0 }}</dd>
                        </div>
                        <div>
                            <dt>{{ labels.googleFailed }}</dt>
                            <dd>{{ googleContactsStats?.failed_count ?? 0 }}</dd>
                        </div>
                    </dl>
                </div>
            </template>

            <template #footer>
                <button
                    v-if="!exportingGoogleContacts"
                    type="button"
                    class="t-btn t-btn--primary"
                    data-testid="datagrid.export.submit"
                    @click="download"
                >
                    {{ labels.export || 'Export' }}
                </button>
            </template>
        </UiModal>
    </div>
</template>
