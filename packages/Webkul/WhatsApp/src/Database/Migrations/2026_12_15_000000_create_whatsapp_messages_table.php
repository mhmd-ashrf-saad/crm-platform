<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->increments('id');
            $table->string('phone_number_id')->nullable();
            $table->string('wamid')->unique();
            $table->string('wa_id')->nullable();
            $table->unsignedInteger('email_id')->nullable();
            $table->string('message_type')->nullable();
            $table->string('status')->default('received');

            $table->foreign('email_id')->references('id')->on('emails')->onDelete('set null');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
