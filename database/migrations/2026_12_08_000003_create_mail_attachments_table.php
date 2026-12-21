<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMailAttachmentsTable extends Migration
{
    public function up()
    {
        Schema::create('mail_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mail_message_id');
            $table->string('resend_attachment_id')->nullable();
            $table->string('filename');
            $table->string('content_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('storage_path')->nullable();
            $table->longText('content')->nullable();
            $table->string('content_id')->nullable();
            $table->string('disposition')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->foreign('mail_message_id')->references('id')->on('mail_messages')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('mail_attachments');
    }
}
