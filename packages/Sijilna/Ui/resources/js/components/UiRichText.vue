<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: 'reply' },
    name: { type: String, default: 'reply' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    rows: { type: [Number, String], default: 8 },
    uploadUrl: { type: String, default: '' },
    csrf: { type: String, default: '' },
    toolbar: {
        type: String,
        default: 'bold italic strikethrough | link | numlist bullist | removeformat | code',
    },
});

const emit = defineEmits(['update:modelValue']);

const textarea = ref(null);
const ready = ref(false);

let editor = null;

const SOURCE = 'https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.6.2/tinymce.min.js';

function field() {
    const el = textarea.value;

    if (el && typeof el === 'object' && 'value' in el) {
        return el;
    }

    return document.getElementById(props.id);
}

function loadTinymce() {
    if (window.tinymce) {
        return Promise.resolve(window.tinymce);
    }

    return new Promise((resolve, reject) => {
        const existing = document.querySelector(`script[data-sijilna-tinymce]`);

        if (existing) {
            existing.addEventListener('load', () => resolve(window.tinymce), { once: true });
            existing.addEventListener('error', reject, { once: true });

            return;
        }

        const script = document.createElement('script');
        script.src = SOURCE;
        script.async = true;
        script.dataset.sijilnaTinymce = '1';
        script.addEventListener('load', () => resolve(window.tinymce), { once: true });
        script.addEventListener('error', reject, { once: true });
        document.head.appendChild(script);
    });
}

function isDark() {
    return document.documentElement.classList.contains('dark');
}

function syncFromEditor() {
    if (! editor) {
        return;
    }

    const html = editor.getContent();
    const el = field();

    if (el) {
        el.value = html;
    }

    if (html !== props.modelValue) {
        emit('update:modelValue', html);
    }
}

function destroy() {
    if (editor) {
        try {
            editor.destroy();
        } catch (error) {
            // already gone
        }

        editor = null;
    }

    ready.value = false;
}

function init() {
    const el = field();

    if (! window.tinymce || ! el) {
        return;
    }

    destroy();

    const rtl = document.documentElement.getAttribute('dir') === 'rtl';
    const dark = isDark();

    window.tinymce.init({
        target: el,
        relative_urls: false,
        remove_script_host: false,
        document_base_url: `${window.location.origin}/`,
        menubar: false,
        skin: dark ? 'oxide-dark' : 'oxide',
        content_css: dark ? 'dark' : 'default',
        directionality: rtl ? 'rtl' : 'ltr',
        plugins: 'image media wordcount save fullscreen code table lists link autolink',
        toolbar: props.toolbar,
        branding: false,
        promotion: false,
        setup: (instance) => {
            instance.on('change keyup paste input', syncFromEditor);
            instance.on('init', () => {
                editor = instance;
                ready.value = true;

                if (props.modelValue) {
                    instance.setContent(props.modelValue);
                }
            });

            editor = instance;
        },
    });
}

onMounted(async () => {
    try {
        await loadTinymce();
        init();
    } catch (error) {
        ready.value = true;
    }

    if (window.emitter) {
        window.emitter.on('change-theme', () => {
            init();
        });
    }
});

onBeforeUnmount(() => {
    destroy();
});

watch(() => props.modelValue, (value) => {
    if (! editor || ! ready.value) {
        return;
    }

    if ((editor.getContent() || '') !== (value || '')) {
        editor.setContent(value || '');
    }

    const el = field();

    if (el && el.value !== (value || '')) {
        el.value = value || '';
    }
});
</script>

<template>
    <div class="t-editor" :class="{ 't-editor--ready': ready }">
        <textarea
            :id="id"
            ref="textarea"
            :name="name"
            :rows="rows"
            :aria-label="label || undefined"
            :placeholder="placeholder || undefined"
            class="t-editor__field"
            :value="modelValue"
            @input="emit('update:modelValue', $event.target.value)"
        ></textarea>
    </div>
</template>
