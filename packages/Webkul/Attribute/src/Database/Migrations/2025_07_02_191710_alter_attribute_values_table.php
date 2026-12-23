<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Webkul\Attribute\DataPatches\BackfillAttributeValuesUniqueIdPatch;
use Webkul\Core\DataPatch\DataPatchRunner;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attribute_values', function (Blueprint $table) {
            $table->string('unique_id')->nullable();
        });

        app(DataPatchRunner::class)->run(BackfillAttributeValuesUniqueIdPatch::class);

        Schema::table('attribute_values', function (Blueprint $table) {
            $table->unique('unique_id');
        });
    }

    public function down(): void
    {
        Schema::table('attribute_values', function (Blueprint $table) {
            $table->dropUnique(['unique_id']);
            $table->dropColumn('unique_id');
        });
    }
};
