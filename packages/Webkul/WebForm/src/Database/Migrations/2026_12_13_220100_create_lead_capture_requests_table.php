<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_capture_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('web_form_id');
            $table->string('idempotency_key');
            $table->unsignedInteger('lead_id')->nullable();
            $table->unsignedInteger('person_id')->nullable();
            $table->timestamps();

            $table->unique(['web_form_id', 'idempotency_key']);
            $table->foreign('web_form_id')->references('id')->on('web_forms')->onDelete('cascade');
            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('set null');
            $table->foreign('person_id')->references('id')->on('persons')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_capture_requests');
    }
};
