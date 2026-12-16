<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The IMAP password is read from the IMAP_PASSWORD environment variable
     * only; the settings field that stored it in plaintext is removed, so any
     * row it wrote is deleted with it.
     */
    public function up(): void
    {
        if (! Schema::hasTable('core_config')) {
            return;
        }

        DB::table('core_config')
            ->where('code', 'email.imap.account.password')
            ->delete();
    }

    /**
     * Reverse the migration. The deleted plaintext password is not restored:
     * the value belongs in the environment, never back in the database.
     */
    public function down(): void {}
};
