<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_ledger', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('import_id')->unsigned();
            $table->integer('import_batch_id')->unsigned();
            $table->string('entity_type', 32);
            $table->bigInteger('entity_id')->unsigned();
            $table->string('action', 16);
            $table->string('source_identifier', 191);
            $table->datetime('created_at');

            // Named: the generated name for these four columns exceeds MySQL's 64 character limit.
            $table->unique(['import_id', 'import_batch_id', 'entity_type', 'entity_id'], 'import_ledger_row_unique');
            $table->index(['entity_type', 'entity_id']);

            $table->foreign('import_id')->references('id')->on('imports')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_ledger');
    }
};
