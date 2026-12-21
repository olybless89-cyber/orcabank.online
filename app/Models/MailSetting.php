<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    protected $table = 'mail_settings';

    protected $fillable = [
        'from_email',
        'from_name',
        'reply_to',
        'resend_api_key',
        'webhook_secret',
        'inbound_domain',
        'signature',
        'enabled',
    ];

    protected $casts = [
        'resend_api_key' => 'encrypted',
        'webhook_secret' => 'encrypted',
        'enabled' => 'boolean',
    ];

    public static function current()
    {
        return static::first() ?: new static();
    }
}
