<?php

namespace Webkul\Email\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class DeleteStoredImapPasswordPatch implements DataPatch
{
    public const KEY = 'email.delete-stored-imap-password';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('core_config')) {
            return;
        }

        DB::table('core_config')
            ->where('code', 'email.imap.account.password')
            ->delete();
    }
}
