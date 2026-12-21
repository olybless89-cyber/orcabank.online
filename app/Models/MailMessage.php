<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MailMessage extends Model
{
    protected $table = 'mail_messages';

    protected $guarded = [];

    protected $casts = [
        'is_read' => 'boolean',
        'is_starred' => 'boolean',
        'has_attachments' => 'boolean',
        'received_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function attachments()
    {
        return $this->hasMany(MailAttachment::class, 'mail_message_id');
    }

    public function toList()
    {
        return $this->decodeList($this->to_json);
    }

    public function ccList()
    {
        return $this->decodeList($this->cc_json);
    }

    public function bccList()
    {
        return $this->decodeList($this->bcc_json);
    }

    public function replyToList()
    {
        return $this->decodeList($this->reply_to_json);
    }

    public function snippet($length = 120)
    {
        $text = $this->text_body ?: strip_tags((string) $this->html_body);
        $text = trim(preg_replace('/\s+/', ' ', $text));

        return Str::limit($text, $length);
    }

    protected function decodeList($value)
    {
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
