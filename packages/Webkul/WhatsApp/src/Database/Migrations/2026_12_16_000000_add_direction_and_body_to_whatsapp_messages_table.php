<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            // Inbound rows are the slice-1 webhook store; outbound rows are the
            // replies slice 2 sends. The 24-hour customer-service window is
            // anchored on the latest inbound row, so the two directions must
            // never be conflated.
            $table->string('direction')->default('inbound')->after('wa_id');

            // The outbound body lives here because no inbox email row is
            // created for a reply yet. Inbound bodies stay in emails.reply.
            $table->text('body')->nullable()->after('message_type');

            // A send the provider refuses never receives a wamid, and the
            // failed attempt still needs its sidecar row. MySQL unique
            // indexes admit any number of NULLs, so failed rows stay
            // distinguishable from provider-identified messages.
            $table->string('wamid')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropColumn(['direction', 'body']);

            $table->string('wamid')->nullable(false)->change();
        });
    }
};
