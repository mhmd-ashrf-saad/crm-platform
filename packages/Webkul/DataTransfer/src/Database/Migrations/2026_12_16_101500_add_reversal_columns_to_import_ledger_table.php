<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_ledger', function (Blueprint $table) {
            // Hash of the entity row plus its attribute values as this import left them.
            // Null on rows written before reversal existed: undo cannot prove those
            // untouched, so it refuses them (crm-bue).
            $table->char('snapshot_hash', 64)->nullable();

            $table->datetime('reversed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('import_ledger', function (Blueprint $table) {
            $table->dropColumn(['snapshot_hash', 'reversed_at']);
        });
    }
};
