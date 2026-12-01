<?php

namespace Webkul\Admin\DataGrids\Mail;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;
use Webkul\Tag\Repositories\TagRepository;

class EmailDataGrid extends DataGrid
{
    /**
     * Default sort column of datagrid.
     *
     * @var ?string
     */
    protected $sortColumn = 'created_at';

    /**
     * Tags of the current page's emails, keyed by email id.
     */
    protected array $emailTags = [];

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('emails')
            ->select(
                'emails.id',
                'emails.name',
                'emails.from',
                'emails.subject',
                'emails.reply',
                'emails.is_read',
                'emails.created_at',
                'tags.name as tags',
                DB::raw('COUNT(DISTINCT '.DB::getTablePrefix().'email_attachments.id) as attachments')
            )
            ->leftJoin('email_attachments', 'emails.id', '=', 'email_attachments.email_id')
            ->leftJoin('email_tags', 'emails.id', '=', 'email_tags.email_id')
            ->leftJoin('tags', 'tags.id', '=', 'email_tags.tag_id')
            ->groupBy('emails.id')
            ->where('folders', 'like', '%"'.request('route').'"%')
            ->whereNull('parent_id');

        $this->addFilter('id', 'emails.id');
        $this->addFilter('name', 'emails.name');
        $this->addFilter('tags', 'tags.name');
        $this->addFilter('created_at', 'emails.created_at');

        return $queryBuilder;
    }

    public function setExportFile($format = 'csv')
    {
        $this->loadEmailTags($this->exportEmailIds());

        parent::setExportFile($format);
    }

    protected function formatRecords($records): mixed
    {
        $this->loadEmailTags(collect($records)->pluck('id')->all());

        return parent::formatRecords($records);
    }

    /** Ids of every email this export writes. */
    protected function exportEmailIds(): array
    {
        if (! $this->queryBuilder) {
            return [];
        }

        return $this->queryBuilder->clone()->pluck('emails.id')->all();
    }

    /** Tags of the given emails, keyed by email id. */
    protected function loadEmailTags(array $emailIds): void
    {
        $this->emailTags = $emailIds === [] ? [] : DB::table('email_tags')
            ->join('tags', 'tags.id', '=', 'email_tags.tag_id')
            ->whereIn('email_tags.email_id', $emailIds)
            ->orderBy('tags.name')
            ->get(['email_tags.email_id', 'tags.name', 'tags.color'])
            ->groupBy('email_id')
            ->toArray();
    }

    /** Prepare Columns. */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'attachments',
            'label' => trans('admin::app.mail.index.datagrid.attachments'),
            'type' => 'string',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'closure' => fn ($row) => $row->attachments ? '<i class="icon-attachment text-2xl"></i>' : '',
            'export_closure' => fn ($row) => $row->attachments ? (string) $row->attachments : '',
        ]);

        $this->addColumn([
            'index' => 'name',
            'label' => trans('admin::app.mail.index.datagrid.from'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                return $row->name
                    ? trim($row->name, '"')
                    : trim($row->from, '"');
            },
        ]);

        $this->addColumn([
            'index' => 'subject',
            'label' => trans('admin::app.mail.index.datagrid.subject'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'reply',
            'label' => trans('admin::app.mail.index.datagrid.content'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'tags',
            'label' => trans('admin::app.mail.index.datagrid.tags'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'searchable_dropdown',
            'closure' => fn ($row) => $this->emailTags[$row->id] ?? [],
            'export_closure' => fn ($row) => collect($this->emailTags[$row->id] ?? [])->pluck('name')->implode(', '),
            'filterable_options' => [
                'repository' => TagRepository::class,
                'column' => [
                    'label' => 'name',
                    'value' => 'name',
                ],
            ],
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('admin::app.mail.index.datagrid.date'),
            'type' => 'date',
            'searchable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'sortable' => true,
            'closure' => function ($row) {
                /**
                 * `format()` prints English month names and meridiem whatever the locale is, so a
                 * date in the Arabic interface read "Oct 30". `core()->formatDate()` translates the
                 * format with the active locale and stays English for `en`.
                 *
                 * The year is dropped only where it is redundant: today shows the time, and the rest
                 * of the current year shows the day and month. A message from an earlier year keeps
                 * it, because a list that is filtered to a date range can hold messages from two
                 * different years and "30 أكتوبر" would then name two different days.
                 */
                $createdAt = Carbon::parse($row->created_at);

                if ($createdAt->isToday()) {
                    return core()->formatDate($row->created_at, 'h:i A');
                }

                return $createdAt->isCurrentYear()
                    ? core()->formatDate($row->created_at, 'd M')
                    : core()->formatDate($row->created_at, 'd M Y');
            },
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('mail.view')) {
            $this->addAction([
                'index' => request('route') == 'draft'
                    ? 'edit'
                    : 'view',
                'icon' => request('route') == 'draft'
                    ? 'icon-edit'
                    : 'icon-eye',
                'title' => request('route') == 'draft'
                    ? trans('admin::app.mail.index.datagrid.edit')
                    : trans('admin::app.mail.index.datagrid.view'),
                'method' => 'GET',
                'params' => [
                    'type' => request('route') == 'trash'
                        ? 'delete'
                        : 'trash',
                ],
                'url' => fn ($row) => route('admin.mail.view', [request('route'), $row->id]),
            ]);
        }

        if (bouncer()->hasPermission('mail.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('admin::app.mail.index.datagrid.delete'),
                'method' => 'DELETE',
                'params' => [
                    'type' => request('route') == 'trash'
                        ? 'delete'
                        : 'trash',
                ],
                'url' => fn ($row) => route('admin.mail.delete', $row->id),
            ]);
        }
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void
    {
        if (request('route') == 'trash') {
            $this->addMassAction([
                'title' => trans('admin::app.mail.index.datagrid.move-to-inbox'),
                'method' => 'POST',
                'url' => route('admin.mail.mass_update', ['folders' => ['inbox']]),
                'options' => [
                    [
                        'value' => 'trash',
                        'label' => trans('admin::app.mail.index.datagrid.move-to-inbox'),
                    ],
                ],
            ]);
        }

        $this->addMassAction([
            'icon' => 'icon-delete',
            'title' => request('route') == 'trash'
                    ? trans('admin::app.mail.index.datagrid.delete')
                    : trans('admin::app.mail.index.datagrid.move-to-trash'),
            'method' => 'POST',
            'url' => route('admin.mail.mass_delete', [
                'type' => request('route') == 'trash'
                    ? 'delete'
                    : 'trash',
            ]),
        ]);
    }
}
