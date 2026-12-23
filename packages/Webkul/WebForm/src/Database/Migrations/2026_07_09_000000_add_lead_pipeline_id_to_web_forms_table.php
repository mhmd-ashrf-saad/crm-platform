<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->integer('lead_pipeline_id')->unsigned()->nullable()->after('create_lead');

            $table->foreign('lead_pipeline_id')->references('id')->on('lead_pipelines')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('web_forms', function (Blueprint $table) {
            $table->dropForeign(['lead_pipeline_id']);

            $table->dropColumn('lead_pipeline_id');
        });
    }
};
