<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('dashboard', 'admin::app.dashboard.index.title') }}
    </x-slot>

    <!-- Head Details Section -->
    {!! view_render_event('admin.dashboard.index.header.before') !!}

    <header class="t-dashboard-header">
        {!! view_render_event('admin.dashboard.index.header.left.before') !!}

        <div class="t-page-header" data-testid="page-header">
            <div class="t-page-header__copy">
                <h1 class="t-page-header__title">
                    {{ menu()->getLabel('dashboard', 'admin::app.dashboard.index.title') }}
                </h1>
            </div>
        </div>

        {!! view_render_event('admin.dashboard.index.header.left.after') !!}

        <!-- Actions -->
        {!! view_render_event('admin.dashboard.index.header.right.before') !!}

        <div class="t-dashboard-toolbar">
            <v-dashboard-filters>
                <!-- Shimmer -->
                <div class="t-dashboard-filters--loading">
                    @if ($pipelines->count() > 1)
                        <span class="t-skeleton t-shimmer t-skeleton--toolbar"></span>
                    @endif

                    <span class="t-skeleton t-shimmer t-skeleton--toolbar"></span>
                    <span class="t-skeleton t-shimmer t-skeleton--toolbar"></span>
                    <span class="t-skeleton t-shimmer t-skeleton--toolbar t-skeleton--short"></span>
                </div>
            </v-dashboard-filters>
        </div>

        {!! view_render_event('admin.dashboard.index.header.right.after') !!}
    </header>

    {!! view_render_event('admin.dashboard.index.header.after') !!}

    <!-- Body Component -->
    {!! view_render_event('admin.dashboard.index.content.before') !!}

    <x-sijilna-ui::page-layout>
        <!-- Left Section -->
        {!! view_render_event('admin.dashboard.index.content.left.before') !!}

        @include('admin::dashboard.index.over-all')

        @include('admin::dashboard.index.revenue')

        @include('admin::dashboard.index.total-leads')

        @include('admin::dashboard.index.top-selling-products')

        @include('admin::dashboard.index.top-persons')

        {!! view_render_event('admin.dashboard.index.content.left.after') !!}

        <!-- Right Section -->
        {!! view_render_event('admin.dashboard.index.content.right.before') !!}

        @include('admin::dashboard.index.open-leads-by-states')

        @include('admin::dashboard.index.revenue-by-sources')

        @include('admin::dashboard.index.revenue-by-types')

        {!! view_render_event('admin.dashboard.index.content.left.after') !!}

        {!! view_render_event('admin.dashboard.index.content.right.after') !!}
    </x-sijilna-ui::page-layout>

    {!! view_render_event('admin.dashboard.index.content.after') !!}

    @pushOnce('scripts')

        <script
            type="module"
            src="{{ vite()->asset('js/chart.js') }}"
        >
        </script>

        <script
            type="module"
            src="https://cdn.jsdelivr.net/npm/chartjs-chart-funnel@4.2.1/build/index.umd.min.js"
            integrity="sha384-3s9Buv17hNMrULiw1fw1xLUac5oZZitue3rXD5XSWw8WACZcFJk1N79K4WeKwkDZ"
            crossorigin="anonymous"
        >
        </script>

        <script
            type="text/x-template"
            id="v-dashboard-filters-template"
        >
            {!! view_render_event('admin.dashboard.index.date_filters.before') !!}

            <div class="t-dashboard-filters">
                @if ($pipelines->count() > 1)
                    <!-- Pipeline Selector -->
                    <select
                        class="t-select"
                        aria-label="@lang('admin::app.dashboard.index.pipeline')"
                        v-model="filters.pipeline_id"
                    >
                        @foreach ($pipelines as $pipeline)
                            <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                        @endforeach
                    </select>
                @endif

                {{--
                    One range control in place of the previous pair of start/end inputs: picking
                    "last 30 days" or "this month" was otherwise a manual job of choosing two dates
                    and knowing today's, and neither input showed the range as a whole.
                --}}
                <x-admin::flat-picker.date-range
                    ::start-date="filters.start"
                    ::end-date="filters.end"
                    @change="applyDateRange"
                />

                <!-- Export PDF -->
                <a
                    :href="exportUrl"
                    target="_blank"
                    class="t-btn t-btn--secondary t-dashboard-export"
                    data-testid="dashboard.export"
                >
                    @lang('admin::app.dashboard.index.export-pdf')
                </a>
            </div>

            {!! view_render_event('admin.dashboard.index.date_filters.after') !!}
        </script>

        <script type="module">
            app.component('v-dashboard-filters', {
                template: '#v-dashboard-filters-template',

                data() {
                    return {
                        filters: {
                            channel: '',

                            pipeline_id: "{{ $defaultPipeline?->id }}",

                            start: "{{ $startDate->format('Y-m-d') }}",

                            end: "{{ $endDate->format('Y-m-d') }}",
                        }
                    }
                },

                computed: {
                    exportUrl() {
                        let params = new URLSearchParams({
                            start: this.filters.start,
                            end: this.filters.end,
                        });

                        if (this.filters.pipeline_id) {
                            params.set('pipeline_id', this.filters.pipeline_id);
                        }

                        return "{{ route('admin.dashboard.export_pdf') }}?" + params.toString();
                    }
                },

                methods: {
                    /**
                     * The range picker reports both ends together, so they are applied in one go —
                     * setting them separately would emit an intermediate range (the new start with
                     * the old end) and send every report a query nobody asked for.
                     */
                    applyDateRange({ start, end }) {
                        this.filters.start = start;

                        this.filters.end = end;
                    },
                },

                watch: {
                    filters: {
                        handler() {
                            this.$emitter.emit('reporting-filter-updated', this.filters);
                        },

                        deep: true
                    }
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
