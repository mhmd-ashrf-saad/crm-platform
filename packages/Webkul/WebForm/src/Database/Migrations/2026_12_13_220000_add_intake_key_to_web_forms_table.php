<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->string('intake_key_hash', 64)->nullable()->after('lead_source_id')->index();

            $table->dateTime('intake_key_last_used_at')->nullable()->after('intake_key_hash');
        });
    }

    public function down(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->dropColumn(['intake_key_hash', 'intake_key_last_used_at']);
        });
    }
};
