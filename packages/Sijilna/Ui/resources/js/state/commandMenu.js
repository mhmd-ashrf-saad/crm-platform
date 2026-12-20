import { reactive } from 'vue';

const TAB_KEYS = ['leads', 'quotes', 'persons', 'products', 'settings', 'configurations'];

let activeStore = null;

function emptyCounts() {
    return Object.fromEntries(TAB_KEYS.map((key) => [key, null]));
}

function emptyResults() {
    return Object.fromEntries(TAB_KEYS.map((key) => [key, []]));
}

function formatPrice(value) {
    const numeric = Number(value);

    if (! Number.isFinite(numeric)) {
        return value === null || value === undefined ? '' : String(value);
    }

    try {
        const meta = document.querySelector('meta[name="currency"]');
        const currency = meta ? JSON.parse(meta.content) : {};
        const language = String(document.documentElement.lang || 'en').replace(/_/g, '-');
        const formatter = new Intl.NumberFormat(`${language}-u-nu-latn`, {
            style: 'currency',
            currency: currency.code || 'USD',
        });

        return formatter
            .formatToParts(numeric)
            .map((part) => (part.type === 'currency' && currency.symbol ? currency.symbol : part.value))
            .join('');
    } catch {
        return String(numeric);
    }
}

function mapItem(config, tabKey, raw, index) {
    const routes = config.routes || {};
    const source = raw || {};
    const id = source.id;
    const key = `${tabKey}-${id ?? source.key ?? source.url ?? index}`;

    const link = (template) => {
        if (! template || id === undefined || id === null) {
            return '#';
        }

        return String(template).replace(':id', encodeURIComponent(String(id)));
    };

    switch (tabKey) {
        case 'leads':
            return {
                key,
                title: source.title || '',
                subtitle: source.description || '',
                meta: source.formatted_lead_value || formatPrice(source.lead_value),
                icon: 'leads',
                url: link(routes.leads),
            };

        case 'quotes':
            return {
                key,
                title: source.subject || '',
                subtitle: source.description || '',
                meta: '',
                icon: 'quote',
                url: link(routes.quotes),
            };

        case 'persons':
            return {
                key,
                title: source.name || '',
                subtitle: (Array.isArray(source.emails) ? source.emails : [])
                    .map((email) => `${email.value}${email.label ? ` (${email.label})` : ''}`)
                    .join(', '),
                meta: '',
                icon: 'contact',
                url: link(routes.persons),
            };

        case 'products':
            return {
                key,
                title: source.name || '',
                subtitle: source.sku ? `SKU: ${source.sku}` : (source.description || ''),
                meta: formatPrice(source.price),
                icon: 'product',
                url: link(routes.products),
            };

        case 'settings':
            return {
                key,
                title: source.name || source.title || '',
                subtitle: '',
                meta: '',
                icon: 'settings',
                url: source.url || '#',
            };

        default:
            return {
                key,
                title: source.title || source.name || '',
                subtitle: '',
                meta: '',
                icon: 'settings',
                url: source.url || '#',
            };
    }
}

function buildUrl(tab, term) {
    if (tab.key === 'settings' || tab.key === 'configurations') {
        return `${tab.endpoint}?query=${encodeURIComponent(term)}`;
    }

    const params = new URLSearchParams();
    const queryParams = tab.queryParams || [];

    params.set(
        'search',
        queryParams.map((param) => `${param.search}:${term};`).join('')
    );
    params.set(
        'searchFields',
        queryParams.map((param) => `${param.searchFields};`).join('')
    );

    return `${tab.endpoint}?${params.toString()}`;
}

function createStore(config) {
    const state = reactive({
        open: false,
        owner: null,
        dropdownOpen: false,
        source: null,
        term: '',
        activeTab: 'leads',
        activeIndex: 0,
        activeDescendant: '',
        loading: false,
        results: emptyResults(),
        counts: emptyCounts(),
        returnFocus: null,
    });

    const triggers = { desktop: null, mobile: null };
    let debounceHandle = null;
    let requestSeq = 0;

    function resetResults() {
        state.results = emptyResults();
        state.counts = emptyCounts();
        state.activeIndex = 0;
        state.activeDescendant = '';
        state.loading = false;
    }

    async function fetchTab(tab, term, seq) {
        try {
            const response = await window.fetch(buildUrl(tab, term), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const body = await response.json();
            const items = Array.isArray(body?.data) ? body.data : [];

            if (seq !== requestSeq || state.term !== term) {
                return;
            }

            state.results[tab.key] = items.map((item, index) => mapItem(config, tab.key, item, index));
            state.counts[tab.key] = items.length;
        } catch {
            if (seq !== requestSeq || state.term !== term) {
                return;
            }

            state.results[tab.key] = [];
            state.counts[tab.key] = null;
        }
    }

    function runSearch(term) {
        const seq = ++requestSeq;
        const tabs = Object.entries(config.tabs || {}).map(([key, tab]) => ({ key, ...tab }));

        state.loading = true;
        state.results = emptyResults();
        state.counts = emptyCounts();
        state.activeIndex = 0;
        state.activeDescendant = '';

        Promise.all(tabs.map((tab) => fetchTab(tab, term, seq))).then(() => {
            if (seq === requestSeq) {
                state.loading = false;
            }
        });
    }

    function setTerm(value, source) {
        state.term = value;
        state.source = source;

        if (state.open) {
            state.dropdownOpen = false;
        } else if (source === 'header') {
            state.dropdownOpen = value.trim().length >= 2;
        }

        window.clearTimeout(debounceHandle);

        if (value.trim().length <= 1) {
            requestSeq += 1;
            resetResults();
            state.dropdownOpen = false;

            return;
        }

        debounceHandle = window.setTimeout(() => runSearch(value), 300);
    }

    function setActiveTab(key) {
        state.activeTab = key;
    }

    function setActiveIndex(index) {
        state.activeIndex = index;
    }

    function setActiveDescendant(id) {
        state.activeDescendant = id || '';
    }

    function closeDropdown() {
        state.dropdownOpen = false;
    }

    function openPalette(trigger, owner) {
        const direction = owner || chooseOwner();

        state.owner = direction;
        state.open = true;
        state.dropdownOpen = false;
        state.returnFocus = trigger && trigger.isConnected ? trigger : null;
    }

    function closePalette() {
        const previousOwner = state.owner;
        const returnTo = state.returnFocus && state.returnFocus.isConnected
            ? state.returnFocus
            : (triggers[previousOwner] && triggers[previousOwner].isConnected ? triggers[previousOwner] : null);

        state.open = false;
        state.owner = null;
        state.returnFocus = null;
        state.dropdownOpen = false;

        if (returnTo && typeof returnTo.focus === 'function') {
            window.requestAnimationFrame(() => returnTo.focus());
        }
    }

    function registerTrigger(instance, element) {
        if (instance === 'desktop' || instance === 'mobile') {
            triggers[instance] = element || null;
        }
    }

    function triggerFor(name) {
        const same = triggers[name];
        const other = triggers[name === 'desktop' ? 'mobile' : 'desktop'];

        if (same && same.isConnected) {
            return same;
        }

        return other && other.isConnected ? other : null;
    }

    return {
        state,
        config,
        registerTrigger,
        triggerFor,
        setTerm,
        setActiveTab,
        setActiveIndex,
        setActiveDescendant,
        runSearch,
        closeDropdown,
        openPalette,
        closePalette,
    };
}

function chooseOwner() {
    if (typeof window !== 'undefined' && window.matchMedia('(max-width: 767px)').matches) {
        return 'mobile';
    }

    return 'desktop';
}

function bindGlobal() {
    if (typeof window === 'undefined' || window.__siCommandMenuBound) {
        return;
    }

    window.__siCommandMenuBound = true;

    window.addEventListener(
        'keydown',
        (event) => {
            if (! activeStore) {
                return;
            }

            if ((event.ctrlKey || event.metaKey) && String(event.key || '').toLowerCase() === 'k') {
                event.preventDefault();

                const owner = chooseOwner();

                activeStore.openPalette(activeStore.triggerFor(owner), owner);

                return;
            }

            if (event.key === 'Escape' && activeStore.state.open) {
                event.preventDefault();
                activeStore.closePalette();

                return;
            }

            if (event.key === 'Escape' && activeStore.state.dropdownOpen) {
                activeStore.closeDropdown();
            }
        },
        true
    );

    document.addEventListener(
        'pointerdown',
        (event) => {
            if (! activeStore || ! activeStore.state.dropdownOpen) {
                return;
            }

            const target = event.target;

            if (target instanceof Element && target.closest('[data-command-menu-root]')) {
                return;
            }

            activeStore.closeDropdown();
        },
        true
    );
}

export function useCommandMenu(config) {
    if (! activeStore) {
        activeStore = createStore(config);
        bindGlobal();
    }

    return activeStore;
}

export { TAB_KEYS };
