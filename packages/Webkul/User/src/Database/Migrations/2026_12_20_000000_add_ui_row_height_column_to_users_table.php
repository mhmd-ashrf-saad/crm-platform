<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user table row height (blueprint §G.3): Twenty's 32px default or the
     * Arabic-comfortable 44px density, applied through --sijilna-ui-row-height.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('ui_row_height')->default(32)->after('view_permission');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ui_row_height');
        });
    }
};
