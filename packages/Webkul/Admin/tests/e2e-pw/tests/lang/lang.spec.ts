import { execFileSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { test, expect } from '@playwright/test';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PROJECT_ROOT = path.resolve(__dirname, '../../../../../../..');

const BASE_LANG = 'en';

const PACKAGES = ['Admin', 'GoogleContact', 'Installer', 'WebForm'];

// The file is PHP, so PHP reads it: a key is its full path through the nested
// arrays, which is what `trans()` is given and what tells one `title` from the
// next.
function getKeys(filePath: string): Record<string, string> {
    const script = `
        $flatten = function ($data, $prefix = '') use (&$flatten) {
            $keys = [];

            foreach ($data as $key => $value) {
                $path = $prefix === '' ? $key : $prefix . '.' . $key;

                if (is_array($value)) {
                    $keys += $flatten($value, $path);
                } else {
                    $keys[$path] = (string) $value;
                }
            }

            return $keys;
        };

        echo json_encode($flatten(require ${JSON.stringify(filePath)}));
    `;

    return JSON.parse(execFileSync('php', ['-r', script], { encoding: 'utf-8' }));
}

function langDir(pkg: string): string {
    return path.join(PROJECT_ROOT, 'packages/Webkul', pkg, 'src/Resources/lang');
}

function localesOf(dir: string): string[] {
    return fs
        .readdirSync(dir)
        .filter(
            (locale) =>
                locale !== BASE_LANG && fs.existsSync(path.join(dir, locale, 'app.php'))
        );
}

/**
 * The English keys the other shipped locales have not been given yet.
 *
 * They are one set, not one set per locale, because the same keys are missing from every locale
 * listed in `LOCALES_BEHIND_ENGLISH` — all of them added to `en` by the settings work of this epic
 * (the campaign dialog's own `save-btn`, the data-transfer import states, the activity attributes
 * and placeholders, the automation entities and events, and the grid's row actions for view and
 * import).
 *
 * This list has two edges, and both fail loudly. It grows only when `en` gains a key, and a failure
 * naming an unrecorded key is the signal that one arrived: either it needs translating, or it needs
 * a line here. It shrinks whenever a locale catches one up: a recorded key that is no longer missing
 * fails until its line is deleted, the same discipline `BACKLOG` below applies to counts. That is
 * what stops an allowance from quietly becoming the new normal.
 *
 * `ar` is absent from `LOCALES_BEHIND_ENGLISH` on purpose. It is the product's first language, it is
 * expected to ship complete, and it currently does: a key missing from `ar` is a real defect, so the
 * check below holds it to English exactly rather than letting it inherit this allowance.
 */
const UNTRANSLATED_KEYS = [
    'leads.index.datagrid.view',
    'settings.data-transfer.imports.index.datagrid.import',
    'settings.marketing.campaigns.index.create.save-btn',
    'settings.webforms.index.datagrid.view',
    'settings.data-transfer.imports.index.datagrid.states.pending',
    'settings.data-transfer.imports.index.datagrid.states.validated',
    'settings.data-transfer.imports.index.datagrid.states.processing',
    'settings.data-transfer.imports.index.datagrid.states.linking',
    'settings.data-transfer.imports.index.datagrid.states.indexing',
    'settings.data-transfer.imports.index.datagrid.states.completed',
    'settings.data-transfer.imports.import.dry-run-btn',
    'settings.data-transfer.imports.import.dry-run-created',
    'settings.data-transfer.imports.import.dry-run-deleted',
    'settings.data-transfer.imports.import.dry-run-result-info',
    'settings.data-transfer.imports.import.dry-run-skipped',
    'settings.data-transfer.imports.import.dry-run-success',
    'settings.data-transfer.imports.import.dry-run-updated',
    'settings.data-transfer.imports.dry-run-only-after-validation',
    'activities.index.datagrid.not-available',
    'activities.index.empty-title',
    'automation.attributes.title',
    'automation.attributes.type',
    'automation.attributes.note',
    'automation.attributes.call',
    'automation.attributes.meeting',
    'automation.attributes.lunch',
    'automation.attributes.file',
    'automation.attributes.location',
    'automation.attributes.comment',
    'automation.attributes.schedule-from',
    'automation.attributes.schedule-to',
    'automation.attributes.user',
    'automation.placeholders.participants',
    'automation.entities.leads',
    'automation.entities.activities',
    'automation.entities.persons',
    'automation.entities.quotes',
    'automation.events.created',
    'automation.events.updated',
    'automation.events.deleted',
    'settings.roles.index.parent-permission-required',
];

/**
 * The locales the allowance above applies to. `ar` is deliberately not here — see above.
 */
const LOCALES_BEHIND_ENGLISH = new Set(['es', 'fa', 'ja', 'ko', 'pt_BR', 'tr', 'vi', 'zh_CN']);

test('every locale carries the same keys as English', () => {
    const problems: string[] = [];

    for (const pkg of PACKAGES) {
        const dir = langDir(pkg);

        if (! fs.existsSync(path.join(dir, BASE_LANG, 'app.php'))) {
            continue;
        }

        const base = getKeys(path.join(dir, BASE_LANG, 'app.php'));

        for (const locale of localesOf(dir)) {
            const keys = getKeys(path.join(dir, locale, 'app.php'));

            const missing = Object.keys(base).filter((key) => ! (key in keys));
            const extra = Object.keys(keys).filter((key) => ! (key in base));

            /**
             * Only the recorded English keys are allowed to be absent, and only where they are
             * recorded: everything else — `ar` included — has to match English key for key.
             */
            const owed = pkg === 'Admin' && LOCALES_BEHIND_ENGLISH.has(locale)
                ? UNTRANSLATED_KEYS
                : [];

            const unexpected = missing.filter((key) => ! owed.includes(key));

            if (unexpected.length) {
                problems.push(
                    `${pkg}/${locale}: ${unexpected.length} missing - ${unexpected.slice(0, 10).join(', ')}`
                );
            }

            const caughtUp = owed.filter((key) => ! missing.includes(key));

            if (caughtUp.length) {
                problems.push(
                    `${pkg}/${locale}: ${caughtUp.length} of the recorded keys are now translated - ` +
                        `remove them from UNTRANSLATED_KEYS: ${caughtUp.slice(0, 10).join(', ')}`
                );
            }

            if (extra.length) {
                problems.push(
                    `${pkg}/${locale}: ${extra.length} unknown - ${extra.slice(0, 10).join(', ')}`
                );
            }
        }
    }

    expect(problems, problems.join('\n')).toEqual([]);
});

test('no locale falls further behind English', () => {
    // These locales already carry phrases that were never translated. The count
    // is recorded so that it can only go down: a locale that gains one fails
    // here, and a locale that is caught up is removed from the list.
    //
    // `Admin/ar` left this list: Arabic carries no untranslated English phrase
    // today, which is what makes it the reference the key-parity check above
    // holds exactly.
    const BACKLOG: Record<string, number> = {
        'Admin/pt_BR': 45,
        'Admin/tr': 23,
        'Admin/vi': 40,
    };

    const SHARED = new Set([
        'sku', 'json', 'url', 'id', 'api', 'pdf', 'csv', 'xml', 'html', 'email',
        'general', 'total', 'subtotal', 'error', 'color', 'post', 'put', 'webhook',
        'webhooks', 'roles', 'global', 'individual', 'leads', 'png, jpeg, jpg',
        'mp4, webm, mkv', 'x-www-form-urlencoded',
    ]);

    // Names of products and services keep their spelling in every language.
    const PROPER_NOUNS = /^(magic ai|google contacts|deepseek|gemini|gpt-|grok|llama|claude|openai|euro \(eur\)|data transfer)/i;

    const problems: string[] = [];

    for (const pkg of PACKAGES) {
        const dir = langDir(pkg);

        if (! fs.existsSync(path.join(dir, BASE_LANG, 'app.php'))) {
            continue;
        }

        const base = getKeys(path.join(dir, BASE_LANG, 'app.php'));

        for (const locale of localesOf(dir)) {
            const keys = getKeys(path.join(dir, locale, 'app.php'));

            const untranslated = Object.keys(base).filter((key) => {
                const english = base[key];

                if (keys[key] !== english) {
                    return false;
                }

                if (
                    ! /[a-z]/i.test(english)
                    || SHARED.has(english.toLowerCase())
                    || PROPER_NOUNS.test(english)
                ) {
                    return false;
                }

                // A phrase is what has to be translated; a lone word often
                // carries across unchanged.
                return english.replace(/:\w+/g, '').trim().split(/\s+/).length > 1;
            });

            const name = `${pkg}/${locale}`;
            const allowed = BACKLOG[name] ?? 0;

            if (untranslated.length > allowed) {
                problems.push(
                    `${name}: ${untranslated.length} phrases still in English, ${allowed} allowed - ` +
                    untranslated.slice(0, 10).map((key) => `${key} ("${base[key]}")`).join(', ')
                );
            }

            if (untranslated.length < allowed) {
                problems.push(
                    `${name}: down to ${untranslated.length} phrases from ${allowed} - lower its entry in BACKLOG`
                );
            }
        }
    }

    expect(problems, problems.join('\n')).toEqual([]);
});
