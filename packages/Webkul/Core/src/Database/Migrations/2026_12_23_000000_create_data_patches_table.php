<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_patches')) {
            return;
        }

        Schema::create('data_patches', function (Blueprint $table) {
            $table->id();
            $table->string('patch')->unique();
            $table->timestamp('applied_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_patches');
    }
};
