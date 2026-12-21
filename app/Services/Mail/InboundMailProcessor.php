<?php

namespace App\Services\Mail;

use App\Models\MailMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class InboundMailProcessor
{
    protected $resend;

    protected $sanitizer;

    public function __construct(ResendClient $resend, HtmlSanitizer $sanitizer)
    {
        $this->resend = $resend;
        $this->sanitizer = $sanitizer;
    }

    public function process(string $emailId, array $eventData = [])
    {
        $existing = MailMessage::where('resend_id', $emailId)->first();
        if ($existing) {
            return $existing;
        }

        $data = $this->resend->getReceivedEmail($emailId);
        $html = $this->sanitizer->clean($data['html'] ?? null);

        $message = MailMessage::create([
            'resend_id' => $emailId,
            'direction' => 'inbound',
            'folder' => 'inbox',
            'status' => 'received',
            'from_email' => $this->extractEmail($data['from'] ?? ($eventData['from'] ?? null)),
            'from_name' => $this->extractName($data['from'] ?? ($eventData['from'] ?? null)),
            'to_json' => json_encode($data['to'] ?? ($eventData['to'] ?? [])),
            'cc_json' => json_encode($data['cc'] ?? ($eventData['cc'] ?? [])),
            'bcc_json' => json_encode($data['bcc'] ?? ($eventData['bcc'] ?? [])),
            'reply_to_json' => json_encode($data['reply_to'] ?? []),
            'subject' => $data['subject'] ?? ($eventData['subject'] ?? '(no subject)'),
            'text_body' => $data['text'] ?? null,
            'html_body' => $html,
            'headers_json' => json_encode($data['headers'] ?? []),
            'message_id' => $data['message_id'] ?? ($eventData['message_id'] ?? null),
            'in_reply_to' => $this->header($data, 'in-reply-to'),
            'references' => $this->header($data, 'references'),
            'thread_key' => $this->threadKey($data),
            'is_read' => false,
            'is_starred' => false,
            'has_attachments' => !empty($data['attachments']),
            'received_at' => isset($data['created_at']) ? Carbon::parse($data['created_at']) : now(),
        ]);

        $this->storeAttachments($message, $emailId, $data['attachments'] ?? []);

        return $message;
    }

    protected function storeAttachments(MailMessage $message, string $emailId, array $attachments)
    {
        if (empty($attachments)) {
            return;
        }

        $downloads = [];
        try {
            $list = $this->resend->listAttachments($emailId);
            foreach (($list['data'] ?? []) as $item) {
                if (!empty($item['id'])) {
                    $downloads[$item['id']] = $item;
                }
            }
        } catch (Throwable $e) {
            Log::warning('Mail attachment list failed', ['email_id' => $emailId, 'error' => $e->getMessage()]);
        }

        $total = 0;
        foreach ($attachments as $attachment) {
            $id = $attachment['id'] ?? null;
            $download = $id ? ($downloads[$id] ?? null) : null;
            $filename = $this->safeFilename($attachment['filename'] ?? 'attachment');
            $size = (int) ($download['size'] ?? ($attachment['size'] ?? 0));

            $record = [
                'resend_attachment_id' => $id,
                'filename' => $filename,
                'content_type' => $attachment['content_type'] ?? ($download['content_type'] ?? null),
                'size' => $size,
                'content_id' => $attachment['content_id'] ?? null,
                'disposition' => $attachment['content_disposition'] ?? null,
                'storage_path' => null,
                'error' => null,
            ];

            if ($size > 10 * 1024 * 1024 || $total + $size > 25 * 1024 * 1024) {
                $record['error'] = 'Attachment is too large to store (limit 10 MB each, 25 MB total).';
                $message->attachments()->create($record);
                continue;
            }

            if (!$download || empty($download['download_url'])) {
                $record['error'] = 'Download URL was not available from Resend.';
                $message->attachments()->create($record);
                continue;
            }

            try {
                $body = $this->resend->downloadAttachment($download['download_url']);
                $record['content'] = base64_encode($body);
                $record['size'] = strlen($body);
                $total += strlen($body);
            } catch (Throwable $e) {
                $record['error'] = 'Download failed: ' . $e->getMessage();
            }

            $message->attachments()->create($record);
        }
    }

    protected function header(array $data, string $key)
    {
        $headers = $data['headers'] ?? [];
        foreach ($headers as $name => $value) {
            if (strtolower($name) === $key) {
                return is_array($value) ? implode(' ', $value) : $value;
            }
        }

        return null;
    }

    protected function threadKey(array $data)
    {
        $references = $this->header($data, 'references');
        if ($references) {
            $parts = preg_split('/\s+/', trim($references));
            if (!empty($parts[0])) {
                return $parts[0];
            }
        }

        $inReplyTo = $this->header($data, 'in-reply-to');
        if ($inReplyTo) {
            return trim($inReplyTo);
        }

        $subject = (string) ($data['subject'] ?? '');
        $normalized = strtolower(trim(preg_replace('/^(re|fwd):\s*/i', '', $subject)));

        return 'subject:' . sha1($normalized);
    }

    protected function extractEmail($value)
    {
        if (!$value) {
            return null;
        }
        if (preg_match('/<([^>]+)>/', $value, $m)) {
            return trim($m[1]);
        }

        return trim($value);
    }

    protected function extractName($value)
    {
        if (!$value) {
            return null;
        }
        if (preg_match('/^(.*?)\s*<[^>]+>/', $value, $m)) {
            return trim($m[1], " \t\n\r\0\x0B\"");
        }

        return null;
    }

    protected function safeFilename($name)
    {
        $name = basename((string) $name);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);

        return $name !== '' ? $name : 'attachment';
    }
}
