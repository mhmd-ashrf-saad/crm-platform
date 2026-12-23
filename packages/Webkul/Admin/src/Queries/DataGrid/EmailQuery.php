<?php

namespace Webkul\Admin\Queries\DataGrid;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EmailQuery
{
    public function build(string $route): Builder
    {
        return DB::table('emails')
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
            ->where('folders', 'like', '%"'.$route.'"%')
            ->whereNull('parent_id');
    }

    public function tagsFor(array $emailIds): array
    {
        return DB::table('email_tags')
            ->join('tags', 'tags.id', '=', 'email_tags.tag_id')
            ->whereIn('email_tags.email_id', $emailIds)
            ->orderBy('tags.name')
            ->get(['email_tags.email_id', 'tags.name', 'tags.color'])
            ->groupBy('email_id')
            ->toArray();
    }
}
