import '../assets/css/twenty-tokens.css';
import '../assets/css/sijilna-arabic.css';
import '../assets/css/components.css';
import '../assets/css/ui.css';

import { createApp } from 'vue';

const commandMenu = () => import('./islands/CommandMenuIsland.vue');

const registry = {
    'command-menu': commandMenu,
    'command-menu-mobile': commandMenu,
    'navigation-drawer': () => import('./islands/NavigationDrawer.vue'),
    'navigation-toggle': () => import('./islands/NavigationToggle.vue'),
    'theme-toggle': () => import('./islands/ThemeToggle.vue'),
    'profile-menu': () => import('./islands/ProfileMenu.vue'),
    'snack-bar': () => import('./islands/SnackBar.vue'),
    'record-table': () => import('./components/SijilnaRecordTable.vue'),
    'record-table-export': () => import('./islands/RecordTableExport.vue'),
    'dashboard-over-all': () => import('./islands/DashboardWidget.vue'),
    'dashboard-revenue-stats': () => import('./islands/DashboardWidget.vue'),
    'dashboard-total-leads': () => import('./islands/DashboardWidget.vue'),
    'dashboard-top-persons': () => import('./islands/DashboardWidget.vue'),
    'dashboard-top-selling-products': () => import('./islands/DashboardWidget.vue'),
    'dashboard-revenue-by-sources': () => import('./islands/DashboardWidget.vue'),
    'dashboard-revenue-by-types': () => import('./islands/DashboardWidget.vue'),
    'dashboard-open-leads-by-states': () => import('./islands/DashboardWidget.vue'),
    'configuration-search': () => import('./islands/ConfigurationSearch.vue'),
    'quote-builder': () => import('./islands/QuoteBuilderIsland.vue'),
    'quote-lead': () => import('./islands/QuoteLeadIsland.vue'),
    'lead-quotes': () => import('./islands/LeadQuotesIsland.vue'),
    'record-board': () => import('./islands/LeadsKanbanIsland.vue'),
    'record-timeline': () => import('./islands/RecordTimelineIsland.vue'),
    'record-stages': () => import('./islands/LeadStagesIsland.vue'),
    'record-attach-person': () => import('./islands/LeadAttachPersonIsland.vue'),
    'record-tags': () => import('./islands/LeadTagsIsland.vue'),
    'activity-action': () => import('./islands/ActivityActionIsland.vue'),
    'activity-calendar': () => import('./components/ActivityCalendar.vue'),
    'activity-participants': () => import('./components/ActivityParticipants.vue'),
    'activity-timeline': () => import('./components/ActivityTimeline.vue'),
    'mail-inbox': () => import('./components/MailInbox.vue'),
    'mail-thread': () => import('./components/MailThread.vue'),
};

const configs = new Map();

function parseConfig(raw, name) {
    try {
        return JSON.parse(raw || '{}');
    } catch (error) {
        console.error('[SijilnaUi] invalid island config', name, error);

        return {};
    }
}

function seedConfigs(root = document) {
    root.querySelectorAll('script[data-island-config]').forEach((script) => {
        const name = script.dataset.islandConfig;

        if (name && !configs.has(name)) {
            configs.set(name, parseConfig(script.textContent, name));
        }
    });
}

function readConfig(name) {
    if (configs.has(name)) {
        return configs.get(name);
    }

    const script = document.querySelector(`script[data-island-config='${CSS.escape(name)}']`);

    if (!script) {
        return {};
    }

    const config = parseConfig(script.textContent, name);
    configs.set(name, config);

    return config;
}

function islandMounted(name) {
    if (! name) {
        return false;
    }

    return Array.from(document.querySelectorAll(`[data-sijilna-island='${CSS.escape(name)}']`))
        .some((host) => host.dataset.mounted === 'true');
}

function gateRequiresIsland(root = document) {
    root.querySelectorAll('[data-requires-island]').forEach((control) => {
        control.disabled = ! islandMounted(control.dataset.requiresIsland);
    });
}

function enableRequiresIsland(name) {
    document.querySelectorAll(`[data-requires-island='${CSS.escape(name)}']`).forEach((control) => {
        control.disabled = false;
    });
}

function mount(host) {
    if (host.__siIsland) {
        return;
    }

    const name = host.dataset.sijilnaIsland;
    const loader = registry[name];

    if (!loader) {
        return;
    }

    host.__siIsland = true;

    const config = host.dataset.islandConfig ? parseConfig(host.dataset.islandConfig, name) : readConfig(name);

    loader()
        .then((module) => {
            const app = createApp(module.default, config);
            app.config.globalProperties.$emitter = window.emitter;
            app.mount(host);
            host.dataset.mounted = 'true';
            enableRequiresIsland(name);
        })
        .catch((error) => {
            delete host.dataset.mounted;
            host.__siIsland = false;
            console.error('[SijilnaUi] failed to mount island', name, error);
        });
}

function mountAll(root = document) {
    seedConfigs(root);

    root.querySelectorAll('[data-sijilna-island]').forEach((host) => {
        if (!host.__siIsland) {
            mount(host);
        }
    });
}

const pendingHosts = new Set();

function flushPendingHosts() {
    pendingHosts.forEach((host) => {
        if (host.isConnected && ! host.__siIsland) {
            mount(host);
        }
    });

    pendingHosts.clear();
}

function scheduleHost(host) {
    if (! host || host.__siIsland) {
        return;
    }

    pendingHosts.add(host);

    if (pendingHosts.size === 1) {
        requestAnimationFrame(flushPendingHosts);
    }
}

let observing = false;

function observeLateHosts() {
    if (observing || typeof MutationObserver === 'undefined' || ! document.body) {
        return;
    }

    observing = true;

    new MutationObserver((records) => {
        records.forEach((record) => {
            record.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }

                if (node.matches && node.matches('[data-sijilna-island]')) {
                    scheduleHost(node);
                }

                if (node.querySelectorAll) {
                    node.querySelectorAll('[data-sijilna-island]').forEach(scheduleHost);
                }
            });
        });
    }).observe(document.body, { childList: true, subtree: true });
}

function boot() {
    gateRequiresIsland();
    mountAll(document);

    observeLateHosts();
}

seedConfigs();

document.addEventListener('sijilna:layout-mounted', boot);

if (document.readyState === 'complete') {
    boot();
} else {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
}

window.SijilnaUi = { mountAll, registry };

export { mountAll, registry };
