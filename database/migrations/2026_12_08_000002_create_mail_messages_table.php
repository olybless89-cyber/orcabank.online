<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMailMessagesTable extends Migration
{
    public function up()
    {
        Schema::create('mail_messages', function (Blueprint $table) {
            $table->id();
            $table->string('resend_id')->nullable()->unique();
            $table->string('direction', 16)->default('inbound');
            $table->string('folder', 16)->default('inbox');
            $table->string('status', 24)->default('received');
            $table->string('from_email')->nullable();
            $table->string('from_name')->nullable();
            $table->text('to_json')->nullable();
            $table->text('cc_json')->nullable();
            $table->text('bcc_json')->nullable();
            $table->text('reply_to_json')->nullable();
            $table->string('subject')->nullable();
            $table->longText('text_body')->nullable();
            $table->longText('html_body')->nullable();
            $table->longText('headers_json')->nullable();
            $table->string('message_id')->nullable();
            $table->string('in_reply_to')->nullable();
            $table->text('references')->nullable();
            $table->string('thread_key')->nullable();
            $table->boolean('is_read')->default(false);
            $table->boolean('is_starred')->default(false);
            $table->boolean('has_attachments')->default(false);
            $table->text('body_error')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['folder', 'received_at']);
            $table->index(['folder', 'sent_at']);
            $table->index('thread_key');
            $table->index('is_read');
        });
    }

    public function down()
    {
        Schema::dropIfExists('mail_messages');
    }
}
