<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMailWebhookEventsTable extends Migration
{
    public function up()
    {
        Schema::create('mail_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('svix_id')->unique();
            $table->string('event_type')->nullable();
            $table->longText('payload_json')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mail_webhook_events');
    }
}
