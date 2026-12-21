<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailAttachment extends Model
{
    protected $table = 'mail_attachments';

    protected $guarded = [];

    public function message()
    {
        return $this->belongsTo(MailMessage::class, 'mail_message_id');
    }
}
