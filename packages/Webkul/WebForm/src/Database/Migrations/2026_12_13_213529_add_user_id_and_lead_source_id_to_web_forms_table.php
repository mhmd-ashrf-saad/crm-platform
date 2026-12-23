<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->nullable()->after('lead_pipeline_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            $table->unsignedInteger('lead_source_id')->nullable()->after('user_id');
            $table->foreign('lead_source_id')->references('id')->on('lead_sources')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['lead_source_id']);
            $table->dropColumn(['user_id', 'lead_source_id']);
        });
    }
};
