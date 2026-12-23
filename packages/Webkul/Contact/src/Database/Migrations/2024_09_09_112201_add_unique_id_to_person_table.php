<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Webkul\Contact\DataPatches\BackfillPersonUniqueIdPatch;
use Webkul\Core\DataPatch\DataPatchRunner;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->string('unique_id')->nullable();
        });

        app(DataPatchRunner::class)->run(BackfillPersonUniqueIdPatch::class);

        Schema::table('persons', function (Blueprint $table) {
            $table->unique('unique_id');
        });
    }

    public function down(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->dropColumn('unique_id');
        });
    }
};
