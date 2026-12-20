/*
 * Cell rendering helpers for the record table (blueprint §C.3).
 * Values arrive from the datagrid JSON endpoint: closures return HTML strings,
 * raw columns return scalars/objects/arrays. A scalar carrying Arabic is kept
 * as-is; a Latin-only run is bdi-isolated so RTL paragraphs cannot reorder
 * dates, money or phone numbers. Western digits always.
 */

const ARABIC = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;

const MARKUP = /<[a-z!/]/i;

export function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

export function isolate(text) {
    return ARABIC.test(text) ? text : `<bdi dir="ltr">${ text }</bdi>`;
}

export function renderCell(value, column, labels = {}) {
    if (typeof value === 'string') {
        return MARKUP.test(value) ? value : isolate(value);
    }

    if (value === null || value === undefined) {
        return '';
    }

    if (Array.isArray(value)) {
        return value
            .map((entry) => renderCell(entry, column, labels))
            .filter((entry) => entry !== '')
            .join('\u060C ');
    }

    if (typeof value === 'object') {
        const label = value.name ?? value.label ?? value.title ?? value.code ?? '';
        const text = label === '' || label === null ? '' : isolate(escapeHtml(label));

        if (value.image) {
            return `<span class="t-cell-user"><img class="t-cell-user__avatar" src="${ escapeHtml(value.image) }" alt="" loading="lazy">${ text }</span>`;
        }

        return text;
    }

    if (column && column.type === 'boolean') {
        const booleanLabel = value ? labels.booleanTrue : labels.booleanFalse;

        return escapeHtml(booleanLabel ?? (value ? '1' : '0'));
    }

    return isolate(escapeHtml(value));
}

export function plainText(value, column, labels = {}) {
    const html = renderCell(value, column, labels);

    return html.replace(/<[^>]+>/g, '').trim();
}

export function isMarkupHtml(value) {
    return typeof value === 'string' && MARKUP.test(value);
}
