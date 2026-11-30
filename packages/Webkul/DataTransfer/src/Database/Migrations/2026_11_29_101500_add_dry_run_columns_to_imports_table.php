<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            // summary is only written after a real write, so dry-run counts need their own columns.
            $table->json('dry_run_summary')->nullable();
            $table->datetime('dry_run_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->dropColumn(['dry_run_summary', 'dry_run_at']);
        });
    }
};
