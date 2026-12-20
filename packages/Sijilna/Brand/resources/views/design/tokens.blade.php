@php
    /**
     * The token reference page - direction A, "Register" (bead crm-7qu.3).
     *
     * Served at /sijilna/design/tokens behind the admin session by
     * BrandingServiceProvider::registerTokenReferencePage(). Every value below is
     * rendered FROM the token stylesheet, never typed into this page: a swatch is
     * `background: var(--sijilna-…)` and the value printed under it is read back
     * from getComputedStyle() at the bottom of the file. A token that is missing,
     * misspelled or overridden in dark therefore shows as a blank or a wrong
     * colour here instead of failing silently in the product.
     *
     * Both colour modes are rendered by the same markup: the second panel is the
     * same section inside a `.dark` wrapper, which is what `darkMode: 'class'`
     * gives a subtree.
     */

    $scales = [
        'primary' => [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
        'neutral' => [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
    ];

    $semantics = ['success', 'warning', 'danger', 'info'];

    /** Measured with the WCAG 2.1 relative-luminance formula; see the guide. */
    $contrast = [
        'success' => ['light' => '5.98:1 on its background, 6.54:1 on white', 'dark' => '8.24:1 on its background, 11.42:1 on the canvas'],
        'warning' => ['light' => '5.68:1 on its background, 6.16:1 on white', 'dark' => '9.20:1 on its background, 11.46:1 on the canvas'],
        'danger' => ['light' => '6.34:1 on its background, 6.99:1 on white', 'dark' => '7.86:1 on its background, 9.50:1 on the canvas'],
        'info' => ['light' => '6.15:1 on its background, 6.75:1 on white', 'dark' => '8.59:1 on its background, 10.68:1 on the canvas'],
    ];

    $aliases = [
        'surface-canvas' => 'Page background',
        'surface-card' => 'Card, grid and input surface',
        'surface-sunken' => 'Sunk panels, toolbars, disabled fills',
        'border-subtle' => 'Row rules inside a datagrid',
        'border-default' => 'Card and container borders',
        'border-strong' => 'Hover borders and dividers that must be seen',
        'border-input' => 'Form control border, clears 3:1',
        'text-primary' => 'Body text',
        'text-secondary' => 'Labels, metadata, column heads',
        'text-muted' => 'Icon glyphs and disabled text only - never readable text',
        'table-head-bg' => 'Datagrid header row',
        'row-hover' => 'Datagrid row hover',
        'row-selected' => 'Datagrid row selected',
        'header-bar' => 'Admin header bar, follows the configured brand colour',
        'header-text' => 'Header bar text and the reversed wordmark',
        'header-border' => 'Hairline under the header bar',
        'action-bg' => 'Primary button fill - the configured brand colour',
        'action-hover' => 'Primary button hover',
        'on-action' => 'Text on the primary button',
        'action-secondary-bg' => 'Secondary button fill',
        'action-secondary-text' => 'Secondary button text',
        'action-secondary-border' => 'Secondary button border',
        'action-danger-bg' => 'Danger button fill (delete, destructive confirm)',
        'on-danger' => 'Text on the danger button',
        'disabled-bg' => 'Disabled control fill',
        'disabled-text' => 'Disabled control text',
        'disabled-border' => 'Disabled control border',
        'link' => 'Links and inline actions',
        'link-hover' => 'Link hover',
        'focus-ring' => 'Focus ring, clears 3:1 against the surface',
    ];

    /**
     * role => [usage, Arabic sample, Latin sample]. The samples are short on
     * purpose: the metrics column beside them has to stay readable at 1440px, and
     * a long sample would wrap and misrepresent the line-height being shown.
     */
    $typeRoles = [
        'display' => ['Login, empty states, page hero', 'كل فرصة لها سجل.', 'Sijilna'],
        'h1' => ['Admin page header', 'العملاء', 'Leads'],
        'h2' => ['Section and card group titles', 'أحدث الفرص', 'Latest leads'],
        'h3' => ['Card and panel headers', 'بيانات العميل', 'Contact details'],
        'body' => ['Grid cells, descriptions, form values', 'قيمة الحقل', 'Field value'],
        'body-lead' => ['Forms and detail pages', 'نموذج الإضافة', 'Create lead'],
        'small' => ['Metadata under a value', 'آخر تحديث', 'Updated 2 hours ago'],
        'caption' => ['Column labels, chips, breadcrumbs', 'الاسم', 'Name'],
    ];

    $radii = ['sm' => 'checkbox, tag, small chip', 'md' => 'every control - button, input, select', 'lg' => 'card, panel, dropdown', 'xl' => 'drawer, modal, sheet', 'pill' => 'avatar, status badge'];

    /*
     * Gap groups filled on crm-7qu.12 from the recorded references: Twenty
     * values, Carbon tiering for z-index. Each row is read back from its own
     * variable inside the mode panel, so both light and dark print the value
     * the browser actually resolved.
     */
    $measureGroups = [
        'Spacing scale (global)' => [
            'note' => 'Twenty: --t-spacing-multiplicator 4, steps 0-26 at 4 px each (0-104 px).',
            'tokens' => array_merge(
                ['--sijilna-spacing-multiplicator'],
                array_map(fn ($step) => "--sijilna-spacing-{$step}", range(0, 26)),
            ),
        ],
        'Motion (global)' => [
            'note' => 'Twenty durations 0.075 / 0.15 / 0.3 / 1.5 s carried in ms.',
            'tokens' => [
                '--sijilna-animation-duration-instant',
                '--sijilna-animation-duration-fast',
                '--sijilna-animation-duration-normal',
                '--sijilna-animation-duration-slow',
            ],
        ],
        'Icon sizes and strokes (global)' => [
            'note' => 'Twenty sizes 14 / 16 / 20 / 24 px and strokes 1.6 / 2 / 2.5.',
            'tokens' => [
                '--sijilna-icon-size-sm',
                '--sijilna-icon-size-md',
                '--sijilna-icon-size-lg',
                '--sijilna-icon-size-xl',
                '--sijilna-icon-stroke-sm',
                '--sijilna-icon-stroke-md',
                '--sijilna-icon-stroke-lg',
            ],
        ],
        'Blur tiers (global)' => [
            'note' => 'Twenty blur radii 6 / 12 / 20 px; radius only.',
            'tokens' => [
                '--sijilna-blur-light',
                '--sijilna-blur-medium',
                '--sijilna-blur-strong',
            ],
        ],
        'Z-index ladder (global)' => [
            'note' => 'IBM Carbon layering tiers plus Twenty last-layer guard.',
            'tokens' => [
                '--sijilna-z-index-hidden',
                '--sijilna-z-index-footer',
                '--sijilna-z-index-overlay',
                '--sijilna-z-index-header',
                '--sijilna-z-index-modal',
                '--sijilna-z-index-dropdown',
                '--sijilna-z-index-last-layer',
            ],
        ],
        'Text line-height ratios (global)' => [
            'note' => 'Twenty 1.5 / 1.1; Direction A role line-heights and the 16 px Arabic body floor still govern role text.',
            'tokens' => [
                '--sijilna-text-line-height-lg',
                '--sijilna-text-line-height-md',
            ],
        ],
        'Modal size steps (component)' => [
            'note' => 'Twenty sm 300, compact 360, md 400 px, lg 53%, xl 1200 x 800 px.',
            'tokens' => [
                '--sijilna-modal-width-sm',
                '--sijilna-modal-width-compact',
                '--sijilna-modal-width-md',
                '--sijilna-modal-width-lg',
                '--sijilna-modal-width-xl',
                '--sijilna-modal-height-xl',
            ],
        ],
        'Table geometry (component)' => [
            'note' => 'Twenty cell gutter 8 px, row margin 8 px, checkbox column 32 px.',
            'tokens' => [
                '--sijilna-table-horizontal-cell-padding',
                '--sijilna-table-horizontal-cell-margin',
                '--sijilna-table-checkbox-column-width',
            ],
        ],
        'Component geometry (component)' => [
            'note' => 'The focus ring, control, button, tag, datagrid and empty-state measures the component rules read (crm-7qu.14).',
            'tokens' => [
                '--sijilna-focus-ring-width',
                '--sijilna-focus-ring-offset',
                '--sijilna-control-radius',
                '--sijilna-control-padding-block',
                '--sijilna-control-padding-inline',
                '--sijilna-control-border',
                '--sijilna-control-bg',
                '--sijilna-control-text',
                '--sijilna-control-placeholder',
                '--sijilna-control-error-border',
                '--sijilna-button-radius',
                '--sijilna-button-padding-inline',
                '--sijilna-button-gap',
                '--sijilna-button-icon-size',
                '--sijilna-button-transition',
                '--sijilna-tag-radius',
                '--sijilna-tag-padding-block',
                '--sijilna-tag-padding-inline',
                '--sijilna-badge-radius',
                '--sijilna-datagrid-head-bg',
                '--sijilna-datagrid-head-text',
                '--sijilna-datagrid-row-border',
                '--sijilna-datagrid-row-hover',
                '--sijilna-datagrid-toolbar-bg',
                '--sijilna-datagrid-chrome-radius',
                '--sijilna-datagrid-pagination-gap',
                '--sijilna-datagrid-chip-bg',
                '--sijilna-datagrid-chip-text',
                '--sijilna-datagrid-chip-border',
                '--sijilna-empty-state-padding-block',
                '--sijilna-empty-state-gap',
                '--sijilna-empty-state-bg',
                '--sijilna-empty-state-text',
                '--sijilna-empty-state-icon-size',
            ],
        ],
        'Record detail, kanban and dashboard (component)' => [
            'note' => 'The panel, field, timeline, kanban, KPI, chart, legend and empty-state measures the record detail, kanban and dashboard rules read (crm-7qu.19).',
            'tokens' => [
                '--sijilna-panel-radius',
                '--sijilna-panel-bg',
                '--sijilna-panel-border',
                '--sijilna-panel-divider',
                '--sijilna-field-row-gap',
                '--sijilna-field-value-height',
                '--sijilna-activity-action-width',
                '--sijilna-activity-action-height',
                '--sijilna-activity-action-radius',
                '--sijilna-activity-action-gap',
                '--sijilna-activity-action-icon-size',
                '--sijilna-timeline-icon-size',
                '--sijilna-timeline-icon-glyph',
                '--sijilna-timeline-entry-radius',
                '--sijilna-timeline-entry-padding',
                '--sijilna-timeline-entry-gap',
                '--sijilna-timeline-rail-width',
                '--sijilna-timeline-rail',
                '--sijilna-avatar-size',
                '--sijilna-kanban-column-width',
                '--sijilna-kanban-column-bg',
                '--sijilna-kanban-column-border',
                '--sijilna-kanban-column-radius',
                '--sijilna-kanban-column-gap',
                '--sijilna-kanban-gutter',
                '--sijilna-kanban-header-padding-block',
                '--sijilna-kanban-header-padding-inline',
                '--sijilna-kanban-body-gap',
                '--sijilna-kanban-body-padding',
                '--sijilna-kanban-scrollbar-width',
                '--sijilna-kanban-scrollbar-thumb',
                '--sijilna-kanban-scrollbar-track',
                '--sijilna-kanban-progress-height',
                '--sijilna-kanban-progress-track',
                '--sijilna-kanban-progress-fill',
                '--sijilna-kanban-card-bg',
                '--sijilna-kanban-card-border',
                '--sijilna-kanban-card-radius',
                '--sijilna-kanban-card-padding',
                '--sijilna-kanban-card-gap',
                '--sijilna-kanban-card-elevation',
                '--sijilna-kanban-card-drag-elevation',
                '--sijilna-kanban-ghost-bg',
                '--sijilna-kanban-ghost-border',
                '--sijilna-dashboard-gutter',
                '--sijilna-kpi-bg',
                '--sijilna-kpi-border',
                '--sijilna-kpi-radius',
                '--sijilna-kpi-padding-block',
                '--sijilna-kpi-padding-inline',
                '--sijilna-kpi-gap',
                '--sijilna-kpi-elevation',
                '--sijilna-kpi-delta-up',
                '--sijilna-kpi-delta-down',
                '--sijilna-chart-card-bg',
                '--sijilna-chart-card-border',
                '--sijilna-chart-card-radius',
                '--sijilna-chart-card-padding',
                '--sijilna-chart-card-gap',
                '--sijilna-chart-card-elevation',
                '--sijilna-chart-legend-gap',
                '--sijilna-chart-legend-swatch',
                '--sijilna-chart-legend-swatch-radius',
                '--sijilna-chart-widget-divider',
                '--sijilna-empty-state-radius',
                '--sijilna-empty-state-padding-inline',
                '--sijilna-empty-state-title-size',
                '--sijilna-empty-state-title-line-height',
                '--sijilna-empty-state-title-weight',
                '--sijilna-empty-state-title-ar-size',
                '--sijilna-empty-state-title-ar-line-height',
                '--sijilna-empty-state-title-ar-weight',
            ],
        ],
    ];

    $tagRoles = [
        'gray' => 'neutral', 'mauve' => 'neutral', 'slate' => 'neutral',
        'sage' => 'neutral', 'olive' => 'neutral', 'sand' => 'neutral',
        'tomato' => 'danger', 'red' => 'danger', 'ruby' => 'danger', 'crimson' => 'danger',
        'pink' => 'info', 'plum' => 'info', 'purple' => 'info', 'violet' => 'info',
        'iris' => 'info', 'cyan' => 'primary', 'turquoise' => 'primary',
        'sky' => 'primary', 'blue' => 'primary',
        'jade' => 'success', 'green' => 'success', 'grass' => 'success',
        'mint' => 'success', 'lime' => 'info',
        'bronze' => 'warning', 'gold' => 'warning', 'brown' => 'warning',
        'orange' => 'warning', 'amber' => 'warning', 'yellow' => 'warning',
    ];

    $densityTokens = [
        '--sijilna-density-row-height',
        '--sijilna-density-cell-padding-block',
        '--sijilna-density-cell-padding-inline',
        '--sijilna-density-control-height',
        '--sijilna-density-latin-size',
        '--sijilna-density-latin-line-height',
        '--sijilna-density-arabic-size',
        '--sijilna-density-arabic-line-height',
    ];
@endphp
<!DOCTYPE html>

<html
    lang="en"
    dir="ltr"
>

<head>
    <title>Sijilna design tokens - direction A, Register</title>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    {{--
        The tokens first, then the admin bundle. The bundle is here for exactly
        one reason: the opacity-modifier proof at the bottom uses real utilities
        (`bg-gray-900/50`), and a utility is produced by the Tailwind build, not
        by this page. No font is fetched - the product is self-hosted per client
        and crm-5d0 owns shipping the WOFF2 files.
    --}}
    <link
        rel="stylesheet"
        href="{{ $stylesheet }}"
    >

    {{ vite()->set(['src/Resources/assets/css/app.css']) }}

    <style>
        body {
            margin: 0;
            background: var(--sijilna-surface-canvas);
            color: var(--sijilna-text-primary);
            font-family: var(--sijilna-font-latin);
            font-size: var(--sijilna-text-body-size);
            line-height: var(--sijilna-text-body-line-height);
        }

        .shell {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px var(--sijilna-density-cell-padding-inline) 72px;
        }

        .page-title {
            font-size: var(--sijilna-text-display-size);
            line-height: var(--sijilna-text-display-line-height);
            font-weight: var(--sijilna-text-display-weight);
            margin: 0 0 8px;
        }

        .lede {
            font-size: var(--sijilna-text-body-lead-size);
            line-height: var(--sijilna-text-body-lead-line-height);
            color: var(--sijilna-text-secondary);
            margin: 0 0 24px;
        }

        .section-title {
            font-size: var(--sijilna-text-h2-size);
            line-height: var(--sijilna-text-h2-line-height);
            font-weight: var(--sijilna-text-h2-weight);
            margin: 32px 0 4px;
        }

        .section-note {
            font-size: var(--sijilna-text-small-size);
            line-height: var(--sijilna-text-small-line-height);
            color: var(--sijilna-text-secondary);
            margin: 0 0 12px;
            max-width: 78ch;
        }

        .panel {
            border: 1px solid var(--sijilna-border-default);
            border-radius: var(--sijilna-radius-lg);
            background: var(--sijilna-surface-card);
            padding: var(--sijilna-density-cell-padding-block) var(--sijilna-density-cell-padding-inline);
        }

        .panel + .panel {
            margin-top: 16px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }

        .swatch {
            border: 1px solid var(--sijilna-border-subtle);
            border-radius: var(--sijilna-radius-sm);
            overflow: hidden;
        }

        .swatch-chip {
            height: 48px;
        }

        .swatch-meta {
            padding: 6px 8px;
            font-family: var(--sijilna-font-mono);
            font-size: var(--sijilna-text-caption-size);
            line-height: var(--sijilna-text-caption-line-height);
            letter-spacing: var(--sijilna-text-caption-tracking);
            color: var(--sijilna-text-secondary);
            word-break: break-all;
        }

        .swatch-name {
            color: var(--sijilna-text-primary);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: var(--sijilna-text-small-size);
            line-height: var(--sijilna-text-small-line-height);
        }

        th, td {
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1px solid var(--sijilna-border-subtle);
            vertical-align: top;
        }

        th {
            background: var(--sijilna-table-head-bg);
            color: var(--sijilna-text-secondary);
            font-weight: var(--sijilna-text-caption-weight);
            font-size: var(--sijilna-text-caption-size);
            letter-spacing: var(--sijilna-text-caption-tracking);
            text-transform: uppercase;
        }

        code {
            font-family: var(--sijilna-font-mono);
            font-size: var(--sijilna-text-numeric-size);
        }

        .mode-panel {
            border-radius: var(--sijilna-radius-lg);
            padding: var(--sijilna-density-cell-padding-inline);
            border: 1px solid var(--sijilna-border-default);

            /*
             * The colour has to be declared HERE and not only on `body`: a token
             * resolves inside the element that reads it, so a `.mode-panel.dark`
             * that inherited its colour from `body` would have inherited the LIGHT
             * value already computed there, and the dark panel's text would have
             * stayed brand ink on a near-black canvas. Measured on this page
             * before the fix: the table rows in the dark panel were unreadable.
             */
            color: var(--sijilna-text-primary);
            background: var(--sijilna-surface-canvas);
        }

        .mode-label {
            font-size: var(--sijilna-text-caption-size);
            letter-spacing: var(--sijilna-text-caption-tracking);
            text-transform: uppercase;
            color: var(--sijilna-text-secondary);
            margin: 0 0 12px;
        }

        .type-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 420px;
            align-items: baseline;
            gap: 24px;
            padding: 8px 0;
            border-bottom: 1px solid var(--sijilna-border-subtle);
        }

        @media (max-width: 900px) {
            .type-row {
                grid-template-columns: minmax(0, 1fr);
                gap: 6px;
            }
        }

        .type-metric {
            font-family: var(--sijilna-font-mono);
            font-size: var(--sijilna-text-caption-size);
            color: var(--sijilna-text-secondary);

            /*
             * These labels are whole var() expressions, so they have to wrap. A
             * `nowrap` here measured 1753px of document width at a 1440px viewport
             * - the page gained a horizontal scrollbar from one unbreakable line.
             */
            white-space: normal;
            overflow-wrap: anywhere;
        }

        /*
         * One rule per type role, written out rather than looped: the tokens are
         * the documentation, so the mapping from role to variable stays greppable
         * from the stylesheet to the token file.
         */
        .type-display, .type-h1, .type-h2, .type-h3,
        .type-body, .type-body-lead, .type-small, .type-caption {
            font-family: var(--sijilna-font-latin);
            color: var(--sijilna-text-primary);
        }

        .type-display {
            font-size: var(--sijilna-text-display-size);
            line-height: var(--sijilna-text-display-line-height);
            font-weight: var(--sijilna-text-display-weight);
        }

        .type-display-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-display-ar-size);
            line-height: var(--sijilna-text-display-ar-line-height);
            font-weight: var(--sijilna-text-display-ar-weight);
        }

        .type-h1 {
            font-size: var(--sijilna-text-h1-size);
            line-height: var(--sijilna-text-h1-line-height);
            font-weight: var(--sijilna-text-h1-weight);
        }

        .type-h1-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-h1-ar-size);
            line-height: var(--sijilna-text-h1-ar-line-height);
            font-weight: var(--sijilna-text-h1-ar-weight);
        }

        .type-h2 {
            font-size: var(--sijilna-text-h2-size);
            line-height: var(--sijilna-text-h2-line-height);
            font-weight: var(--sijilna-text-h2-weight);
        }

        .type-h2-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-h2-ar-size);
            line-height: var(--sijilna-text-h2-ar-line-height);
            font-weight: var(--sijilna-text-h2-ar-weight);
        }

        .type-h3 {
            font-size: var(--sijilna-text-h3-size);
            line-height: var(--sijilna-text-h3-line-height);
            font-weight: var(--sijilna-text-h3-weight);
        }

        .type-h3-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-h3-ar-size);
            line-height: var(--sijilna-text-h3-ar-line-height);
            font-weight: var(--sijilna-text-h3-ar-weight);
        }

        .type-body {
            font-size: var(--sijilna-text-body-size);
            line-height: var(--sijilna-text-body-line-height);
            font-weight: var(--sijilna-text-body-weight);
        }

        .type-body-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-body-ar-size);
            line-height: var(--sijilna-text-body-ar-line-height);
            font-weight: var(--sijilna-text-body-ar-weight);
        }

        .type-body-lead {
            font-size: var(--sijilna-text-body-lead-size);
            line-height: var(--sijilna-text-body-lead-line-height);
            font-weight: var(--sijilna-text-body-lead-weight);
        }

        .type-body-lead-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-body-lead-ar-size);
            line-height: var(--sijilna-text-body-lead-ar-line-height);
            font-weight: var(--sijilna-text-body-lead-ar-weight);
        }

        .type-small {
            font-size: var(--sijilna-text-small-size);
            line-height: var(--sijilna-text-small-line-height);
            font-weight: var(--sijilna-text-small-weight);
        }

        .type-small-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-small-ar-size);
            line-height: var(--sijilna-text-small-ar-line-height);
            font-weight: var(--sijilna-text-small-ar-weight);
        }

        .type-caption {
            font-size: var(--sijilna-text-caption-size);
            line-height: var(--sijilna-text-caption-line-height);
            font-weight: var(--sijilna-text-caption-weight);
            letter-spacing: var(--sijilna-text-caption-tracking);
        }

        .type-caption-ar {
            font-family: var(--sijilna-font-arabic);
            font-size: var(--sijilna-text-caption-ar-size);
            line-height: var(--sijilna-text-caption-ar-line-height);
            font-weight: var(--sijilna-text-caption-ar-weight);
        }

        .radius-demo {
            height: 56px;
            border: 1px solid var(--sijilna-border-default);
            background: var(--sijilna-surface-sunken);
        }

        .elevation-demo {
            height: 72px;
            border: 1px solid var(--sijilna-border-default);
            border-radius: var(--sijilna-radius-lg);
            background: var(--sijilna-surface-card);
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>

<body>
    <div class="shell">
        <h1 class="page-title">Sijilna design tokens - direction A, "Register"</h1>

        @if (! empty($clientPalette['valid']))
            <div class="panel" style="margin-bottom: 16px;">
                <p class="mode-label">Per-client palette override</p>

                <p class="section-note">
                    This instance configures <code>SIJILNA_BRAND_PRIMARY_COLOR={{ $clientPalette['anchor'] }}</code>.
                    The served stylesheet appends the primary scale below after the shipped Direction A tokens,
                    derived in OKLCH from that anchor; every swatch and printed value reads it.
                </p>

                <table>
                    <thead>
                        <tr>
                            <th>Primary step</th>
                            <th>Derived hex</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clientPalette['steps'] as $step => $hex)
                            <tr>
                                <td><code>--sijilna-primary-{{ $step }}-rgb</code></td>
                                <td><code>{{ $hex }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <p class="lede">
            Every token the admin carries, rendered from
            <code>packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css</code>.
            Values are the ones published in <code>docs/design/rebrand-palette-directions.md</code>,
            section A; the family-by-family map from today's Tailwind utility names to
            these tokens, including every exception, is
            <code>.agents/context/guides/palette-token-map.md</code>. The gap groups filled on
            crm-7qu.12 (spacing, motion, icons, blur, z-index, line-height ratios, modal steps,
            table geometry, tag roles, sidebar and bottom-panel elevation, and tall density) carry
            the recorded reference values and collisions there. Dark values are authored by bead
            crm-7qu.3 and audited for parity by crm-7qu.6.
        </p>

        <h2 class="section-title">The mechanism: channels, not hex</h2>

        <p class="section-note">
            A variable holding <code>#12263A</code> cannot carry an opacity modifier - Tailwind has
            nowhere to put the alpha - so <code>bg-gray-900/50</code> would silently lose it. The
            palette map in <code>packages/Webkul/Admin/tailwind.config.js</code> therefore reads
            space-separated sRGB channels through Tailwind's <code>&lt;alpha-value&gt;</code>
            placeholder. A sweep of the 211 core view files found zero palette utilities using an
            alpha modifier today, so this is insurance rather than a repair; the two proofs below
            are what keeps it honest.
        </p>

        <div class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Tailwind class name</th>
                        <th>Rule the build generates</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td><code>bg-gray-900</code></td>
                        <td><code>background-color: rgb(var(--sijilna-neutral-900-rgb) / 1)</code></td>
                    </tr>

                    <tr>
                        <td><code>bg-gray-900/50</code></td>
                        <td><code>background-color: rgb(var(--sijilna-neutral-900-rgb) / 0.5)</code></td>
                    </tr>

                    <tr>
                        <td><code>text-green-600</code></td>
                        <td><code>color: rgb(var(--sijilna-success-text-rgb) / 1)</code></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h2 class="section-title">The opacity proof</h2>

        <p class="section-note">
            These four blocks are real utilities, compiled by the admin build and rendered against
            the token variables. If the channel mechanism were wrong, the half-opacity blocks would
            either render opaque or disappear.
        </p>

        <div class="panel">
            <div class="grid">
                <div>
                    <div class="swatch">
                        <div class="swatch-chip bg-gray-900"></div>

                        <div class="swatch-meta"><span class="swatch-name">bg-gray-900</span> - opaque</div>
                    </div>
                </div>

                <div>
                    <div class="swatch">
                        <div class="swatch-chip bg-gray-900/50"></div>

                        <div class="swatch-meta"><span class="swatch-name">bg-gray-900/50</span> - alpha 0.5</div>
                    </div>
                </div>

                <div>
                    <div class="swatch">
                        <div class="swatch-chip bg-gray-900/25"></div>

                        <div class="swatch-meta"><span class="swatch-name">bg-gray-900/25</span> - alpha 0.25</div>
                    </div>
                </div>

                <div>
                    <div class="swatch">
                        <div class="swatch-chip bg-green-600/50"></div>

                        <div class="swatch-meta"><span class="swatch-name">bg-green-600/50</span> - semantic alpha</div>
                    </div>
                </div>
            </div>

            <p class="section-note mt-3">
                The same mechanism on a text colour: <span class="text-gray-600/70">text-gray-600/70 renders at
                70% alpha</span> and <span class="border-gray-300/40 border">border-gray-300/40 at 40%</span>.
            </p>
        </div>

        @foreach (['light' => 'Light mode', 'dark' => 'Dark mode (.dark)'] as $mode => $modeLabel)
            <h2 class="section-title">{{ $modeLabel }}</h2>

            <p class="section-note">
                @if ($mode === 'light')
                    The values the brief publishes. The panel is the cream canvas with a white card on it,
                    which is the direction's stated surface model.
                @else
                    The same markup inside a <code>.dark</code> element, which is what
                    <code>darkMode: 'class'</code> gives a subtree. Every colour token is restated here;
                    the two scales intentionally are not, because Krayin's views pick a different step
                    for dark (see the note under the neutral scale).
                @endif
            </p>

            <div
                @class(['mode-panel', 'dark' => $mode === 'dark'])
            >
                <p class="mode-label">{{ $modeLabel }}</p>

                @foreach ($scales as $scale => $steps)
                    <h3 class="section-title" style="font-size: var(--sijilna-text-h3-size); line-height: var(--sijilna-text-h3-line-height);">
                        {{ ucfirst($scale) }} scale
                    </h3>

                    <div
                        class="grid"
                        style="margin-bottom: 20px;"
                    >
                        @foreach ($steps as $step)
                            <div class="swatch">
                                <div
                                    class="swatch-chip"
                                    data-token="--sijilna-{{ $scale }}-{{ $step }}-rgb"
                                    @style(['background: rgb(var(--sijilna-'.$scale.'-'.$step.'-rgb))'])
                                ></div>

                                <div class="swatch-meta">
                                    <span class="swatch-name">{{ $scale }}-{{ $step }}</span>
                                    <br>
                                    <span data-value="--sijilna-{{ $scale }}-{{ $step }}-rgb">...</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach

                @if ($mode === 'light')
                    <p class="section-note">
                        <strong>Why the scales are mode-neutral:</strong> the views already choose a step
                        per mode - <code>bg-gray-100 dark:bg-gray-900</code>,
                        <code>text-gray-600 dark:text-gray-300</code> - so the same ramp is correct in
                        both. What changes between modes is what each token <em>means</em> (below), not
                        where a step sits. Giving all 22 steps a second value would double the token
                        surface and change nothing on screen.
                    </p>
                @endif

                <h3 class="section-title" style="font-size: var(--sijilna-text-h3-size); line-height: var(--sijilna-text-h3-line-height);">
                    Semantic colours
                </h3>

                <div
                    class="grid"
                    style="margin-bottom: 20px;"
                >
                    @foreach ($semantics as $state)
                        <div class="swatch">
                            <div
                                class="swatch-chip"
                                data-token="--sijilna-{{ $state }}-text-rgb"
                                @style(['background: rgb(var(--sijilna-'.$state.'-text-rgb))'])
                            ></div>

                            <div class="swatch-meta">
                                <span class="swatch-name">{{ $state }}-text</span>
                                <br>
                                <span data-value="--sijilna-{{ $state }}-text-rgb">...</span>
                                <br>
                                {{ $contrast[$state][$mode] }}
                            </div>
                        </div>

                        <div class="swatch">
                            <div
                                class="swatch-chip"
                                data-token="--sijilna-{{ $state }}-bg-rgb"
                                @style(['background: rgb(var(--sijilna-'.$state.'-bg-rgb))'])
                            ></div>

                            <div class="swatch-meta">
                                <span class="swatch-name">{{ $state }}-bg</span>
                                <br>
                                <span data-value="--sijilna-{{ $state }}-bg-rgb">...</span>
                            </div>
                        </div>

                        <div class="swatch">
                            <div
                                class="swatch-chip"
                                data-token="--sijilna-{{ $state }}-border-rgb"
                                @style(['background: rgb(var(--sijilna-'.$state.'-border-rgb))'])
                            ></div>

                            <div class="swatch-meta">
                                <span class="swatch-name">{{ $state }}-border</span>
                                <br>
                                <span data-value="--sijilna-{{ $state }}-border-rgb">...</span>
                            </div>
                        </div>

                        <div
                            class="swatch"
                            @style(['background: rgb(var(--sijilna-'.$state.'-bg-rgb))', 'border-color: rgb(var(--sijilna-'.$state.'-border-rgb))'])
                        >
                            <div
                                class="swatch-chip"
                                @style(['height: auto', 'padding: 10px', 'background: transparent', 'color: rgb(var(--sijilna-'.$state.'-text-rgb))'])
                            >
                                {{ ucfirst($state) }} pill - text on background
                            </div>

                            <div class="swatch-meta">
                                the triple, together
                            </div>
                        </div>
                    @endforeach
                </div>

                <h3 class="section-title" style="font-size: var(--sijilna-text-h3-size); line-height: var(--sijilna-text-h3-line-height);">
                    Surfaces, borders, text and components
                </h3>

                <table>
                    <thead>
                        <tr>
                            <th>Token</th>
                            <th>Value</th>
                            <th>Used for</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($aliases as $token => $usage)
                            <tr>
                                <td>
                                    <span
                                        data-token="--sijilna-{{ $token }}"
                                        @style(['display: inline-block', 'width: 12px', 'height: 12px', 'vertical-align: middle', 'border-radius: var(--sijilna-radius-sm)', 'border: 1px solid var(--sijilna-border-subtle)', 'background: var(--sijilna-'.$token.')'])
                                    ></span>
                                    <code>--sijilna-{{ $token }}</code>
                                </td>

                                <td>
                                    <code data-value="--sijilna-{{ $token }}">...</code>
                                </td>

                                <td>{{ $usage }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h3 class="section-title" style="font-size: var(--sijilna-text-h3-size); line-height: var(--sijilna-text-h3-line-height);">
                    Gap groups filled on crm-7qu.12
                </h3>

                @foreach ($measureGroups as $group => $meta)
                    <h4 class="section-title" style="font-size: var(--sijilna-text-small-size); line-height: var(--sijilna-text-body-line-height); margin-top: 16px;">
                        {{ $group }}
                    </h4>

                    <p class="section-note">{{ $meta['note'] }}</p>

                    <table style="margin-bottom: 12px;">
                        <thead>
                            <tr>
                                <th>Token</th>
                                <th>Value</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($meta['tokens'] as $token)
                                <tr>
                                    <td><code>{{ $token }}</code></td>
                                    <td><code data-value="{{ $token }}">...</code></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach

                <h4 class="section-title" style="font-size: var(--sijilna-text-small-size); line-height: var(--sijilna-text-body-line-height); margin-top: 16px;">
                    Tag tokens (component) - 60 tokens, mapped onto Direction A semantic triples
                </h4>

                <p class="section-note">
                    Twenty's tag names and two tokens per name (text and background), but each maps to
                    a Direction A role pair rather than a Twenty colour: neutral, brand/primary, success,
                    warning, danger or info.
                </p>

                <table style="margin-bottom: 12px;">
                    <thead>
                        <tr>
                            <th>Tag name</th>
                            <th>Role</th>
                            <th>Preview</th>
                            <th>Text token</th>
                            <th>Background token</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($tagRoles as $tag => $role)
                            <tr>
                                <td><code>{{ $tag }}</code></td>
                                <td>{{ $role }}</td>
                                <td>
                                    <span
                                        @style([
                                            'display: inline-block',
                                            'padding: 2px 8px',
                                            'border-radius: var(--sijilna-radius-sm)',
                                            'border: 1px solid var(--sijilna-border-subtle)',
                                            'background: var(--sijilna-tag-bg-'.$tag.')',
                                            'color: var(--sijilna-tag-text-'.$tag.')',
                                            'font-size: var(--sijilna-text-caption-size)',
                                        ])
                                    >{{ ucfirst($tag) }}</span>
                                </td>
                                <td><code>--sijilna-tag-text-{{ $tag }}</code> = <span data-value="--sijilna-tag-text-{{ $tag }}">...</span></td>
                                <td><code>--sijilna-tag-bg-{{ $tag }}</code> = <span data-value="--sijilna-tag-bg-{{ $tag }}">...</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h4 class="section-title" style="font-size: var(--sijilna-text-small-size); line-height: var(--sijilna-text-body-line-height); margin-top: 16px;">
                    Tall density (component) - third Carbon level
                </h4>

                <p class="section-note">
                    Compact 38 px and comfortable 52 px stay the recorded Direction A rows; tall is
                    the third level authored from the body-lead step and Carbon's tall control height.
                </p>

                <div class="sijilna-density-tall">
                    <table>
                        <thead>
                            <tr>
                                <th>Token</th>
                                <th>Value</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($densityTokens as $token)
                                <tr>
                                    <td><code>{{ $token }}</code></td>
                                    <td><code data-value="{{ $token }}">...</code></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <h2 class="section-title">Type scale</h2>

        <p class="section-note">
            Latin and Arabic are separate tokens per role, because Arabic is set larger and heavier:
            Arabic body never goes below 16 px at weight 500. The family stacks name their fallbacks
            here and nothing on this page fetches a font - shipping the subsetted WOFF2 files with
            their OFL notices is bead crm-5d0.
        </p>

        <div class="panel">
            @foreach ($typeRoles as $role => $meta)
                <div class="type-row">
                    <div>
                        <div class="type-{{ $role }}">{{ $meta[2] }}</div>

                        <div
                            class="type-{{ $role }}-ar"
                            dir="rtl"
                            lang="ar"
                        >{{ $meta[1] }}</div>
                    </div>

                    <div class="type-metric">
                        {{ $role }}: var(--sijilna-text-{{ $role }}-size) / var(--sijilna-text-{{ $role }}-line-height) / var(--sijilna-text-{{ $role }}-weight)
                        <br>
                        ar: var(--sijilna-text-{{ $role }}-ar-size) / var(--sijilna-text-{{ $role }}-ar-line-height) / var(--sijilna-text-{{ $role }}-ar-weight)
                    </div>
                </div>
            @endforeach

            <div class="type-row">
                <div>
                    <div
                        style="font-family: var(--sijilna-text-numeric-family); font-size: var(--sijilna-text-numeric-size); line-height: var(--sijilna-text-numeric-line-height); font-variant-numeric: var(--sijilna-text-numeric-variant);"
                    >Numeric - 1,204,880.50 / INV-2026-000148</div>

                    <div class="type-metric" style="margin-top: 6px;">IDs and amounts, tabular by construction</div>
                </div>

                <div class="type-metric">
                    numeric: var(--sijilna-text-numeric-size) / var(--sijilna-text-numeric-line-height), mono, tabular
                </div>
            </div>
        </div>

        <h2 class="section-title">Radii</h2>

        <div class="panel">
            <div class="grid">
                @foreach ($radii as $radius => $usage)
                    <div>
                        <div
                            class="radius-demo"
                            data-token="--sijilna-radius-{{ $radius }}"
                            @style(['border-radius: var(--sijilna-radius-'.$radius.')'])
                        ></div>

                        <div class="swatch-meta">
                            <span class="swatch-name">radius-{{ $radius }}</span>
                            <br>
                            <span data-value="--sijilna-radius-{{ $radius }}">...</span>
                            <br>
                            {{ $usage }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <h2 class="section-title">Elevation</h2>

        <p class="section-note">
            Three shadows at 4-10% navy in light mode, and stronger black in dark. A card still carries
            its 1px border: elevation is a hint, never the only signal. Twenty's sidebar and
            bottom-panel tiers fill the two levels Direction A does not define; where Twenty's light,
            strong and super-heavy collide with elevation 1-3, Direction A's values win.
        </p>

        <div class="panel">
            <div class="grid">
                @foreach ([1, 2, 3, 'sidebar', 'bottom-panel'] as $level)
                    <div>
                        <div
                            class="elevation-demo"
                            @style(['box-shadow: var(--sijilna-elevation-'.$level.')'])
                        >
                            <span style="font-family: var(--sijilna-font-mono); font-size: var(--sijilna-text-caption-size);">elevation-{{ $level }}</span>
                        </div>

                        <div class="swatch-meta">
                            <code>--sijilna-elevation-{{ $level }}</code>
                            <br>
                            <span data-value="--sijilna-elevation-{{ $level }}">...</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="dark" style="margin-top: 16px; padding: 16px; border-radius: var(--sijilna-radius-lg); background: var(--sijilna-surface-canvas); color: var(--sijilna-text-primary);">
                <p class="mode-label">Dark mode elevation</p>

                <div class="grid">
                    @foreach ([1, 2, 3, 'sidebar', 'bottom-panel'] as $level)
                        <div>
                            <div
                                class="elevation-demo"
                                @style(['border-color: var(--sijilna-border-default)', 'background: var(--sijilna-surface-card)', 'box-shadow: var(--sijilna-elevation-'.$level.')'])
                            >
                                <span style="font-family: var(--sijilna-font-mono); font-size: var(--sijilna-text-caption-size); color: var(--sijilna-text-secondary);">elevation-{{ $level }}</span>
                            </div>

                            <div class="swatch-meta">
                                <code>--sijilna-elevation-{{ $level }}</code>
                                <br>
                                <span data-value="--sijilna-elevation-{{ $level }}">...</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <h2 class="section-title">Density</h2>

        <p class="section-note">
            Comfortable (52 px) is the default; <code>.sijilna-density-compact</code> (38 px) and
            <code>.sijilna-density-tall</code> (64 px) switch a subtree. Compact pays in padding,
            never in Arabic size - Arabic stays 16/28 in both; tall is Carbon's third level, authored
            from Direction A's body-lead step.
        </p>

        <div class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Metric</th>
                        <th>comfortable</th>
                        <th>compact</th>
                        <th>tall</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>Row height</td>
                        <td><code>var(--sijilna-density-row-height)</code> = 52px</td>
                        <td><code class="sijilna-density-compact">var(--sijilna-density-row-height)</code> = 38px</td>
                        <td><code class="sijilna-density-tall">var(--sijilna-density-row-height)</code> = 64px</td>
                    </tr>

                    <tr>
                        <td>Cell padding (block / inline)</td>
                        <td>14px / 16px</td>
                        <td>7px / 12px</td>
                        <td>20px / 20px</td>
                    </tr>

                    <tr>
                        <td>Control height</td>
                        <td>38px</td>
                        <td>32px</td>
                        <td>48px</td>
                    </tr>

                    <tr>
                        <td>Latin size / line-height</td>
                        <td>14 / 22</td>
                        <td>13 / 20</td>
                        <td>15 / 24</td>
                    </tr>

                    <tr>
                        <td>Arabic size / line-height</td>
                        <td>16 / 28</td>
                        <td>16 / 28</td>
                        <td>17 / 30</td>
                    </tr>
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                <div
                    style="display: flex; align-items: center; height: var(--sijilna-density-row-height); padding: 0 var(--sijilna-density-cell-padding-inline); border: 1px solid var(--sijilna-border-subtle); border-radius: var(--sijilna-radius-sm); background: var(--sijilna-surface-card);"
                >
                    <span style="font-size: var(--sijilna-density-latin-size); line-height: var(--sijilna-density-latin-line-height);">Comfortable row - 52px</span>
                </div>

                <div
                    class="sijilna-density-compact"
                    style="display: flex; align-items: center; height: var(--sijilna-density-row-height); padding: 0 var(--sijilna-density-cell-padding-inline); border: 1px solid var(--sijilna-border-subtle); border-radius: var(--sijilna-radius-sm); background: var(--sijilna-surface-card); margin-top: 8px;"
                >
                    <span style="font-size: var(--sijilna-density-latin-size); line-height: var(--sijilna-density-latin-line-height);">Compact row - 38px</span>
                </div>

                <div
                    class="sijilna-density-tall"
                    style="display: flex; align-items: center; height: var(--sijilna-density-row-height); padding: 0 var(--sijilna-density-cell-padding-inline); border: 1px solid var(--sijilna-border-subtle); border-radius: var(--sijilna-radius-sm); background: var(--sijilna-surface-card); margin-top: 8px;"
                >
                    <span style="font-size: var(--sijilna-density-latin-size); line-height: var(--sijilna-density-latin-line-height);">Tall row - 64px</span>
                </div>
            </div>
        </div>

        <h2 class="section-title">How to read the printed values</h2>

        <p class="section-note">
            Each value above is read back from <code>getComputedStyle()</code> in the panel it sits in,
            so a dark panel prints the dark value of the same token. A blank value means the token is
            not defined - this page is the check, not a copy of the stylesheet.
        </p>
    </div>

    <script>
        /**
         * Print the resolved value of every token on the page.
         *
         * getComputedStyle() returns the substituted custom-property value, so a
         * scale step prints its channels ("18 38 58") and a semantic token prints
         * the rgb() it was derived into. Reading it from the element - rather than
         * from a table in this file - is what makes the dark panel show dark
         * values: the element inside `.dark` inherits the dark declarations.
         */
        (function () {
            document.querySelectorAll("[data-value]").forEach((target) => {
                const token = target.dataset.value;

                const value = getComputedStyle(target).getPropertyValue(token).trim();

                target.textContent = value === "" ? "UNDEFINED" : value;
            });
        })();
    </script>
</body>

</html>
