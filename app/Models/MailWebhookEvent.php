<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailWebhookEvent extends Model
{
    protected $table = 'mail_webhook_events';

    protected $guarded = [];

    protected $casts = [
        'processed_at' => 'datetime',
    ];
}
