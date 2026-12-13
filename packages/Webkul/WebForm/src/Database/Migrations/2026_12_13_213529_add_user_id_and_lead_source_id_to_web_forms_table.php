<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        $restrictedAttributeIds = DB::table('attributes')
            ->whereIn('code', ['lead_source_id', 'user_id'])
            ->pluck('id');

        DB::table('web_form_attributes')
            ->whereIn('attribute_id', $restrictedAttributeIds)
            ->delete();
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
