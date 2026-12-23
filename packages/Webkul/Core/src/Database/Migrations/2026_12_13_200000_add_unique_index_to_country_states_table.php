<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatchRunner;
use Webkul\Core\DataPatches\DeduplicateCountryStatesPatch;

return new class extends Migration
{
    protected const INDEX = 'country_states_country_code_code_unique';

    public function up(): void
    {
        if (! Schema::hasTable('country_states')) {
            return;
        }

        app(DataPatchRunner::class)->run(DeduplicateCountryStatesPatch::class);

        if (! Schema::hasIndex('country_states', self::INDEX)) {
            Schema::table('country_states', function (Blueprint $table) {
                $table->unique(['country_code', 'code'], self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('country_states') && Schema::hasIndex('country_states', self::INDEX)) {
            Schema::table('country_states', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }
};
