<?php

namespace App\Services\Mail;

use App\Models\MailMessage;
use App\Models\MailSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends transactional (system-generated) email through Resend and records
 * every attempt in the webmail tables so it can be audited from the admin UI.
 *
 * Unlike Laravel's Mail facade, this works regardless of MAIL_MAILER, which is
 * set to "log" on production. Failures are swallowed and logged: a notification
 * must never break the business action that triggered it.
 */
class SystemMailer
{
    public function send(string $to, string $subject, string $html, ?string $text = null, array $options = []): ?MailMessage
    {
        try {
            $setting = MailSetting::current();
            $fromEmail = $setting->from_email;

            if (empty($fromEmail)) {
                Log::warning('SystemMailer: no from address configured, email skipped.', ['subject' => $subject]);
                return null;
            }

            $client = new ResendClient();
            if (!$client->isConfigured()) {
                Log::warning('SystemMailer: Resend API key missing, email skipped.', ['subject' => $subject]);
                return null;
            }

            $text = $text ?: $this->toText($html);
            $messageId = '<' . Str::uuid() . '@' . $this->domain($fromEmail) . '>';

            $headers = array_merge($options['headers'] ?? [], ['Message-ID' => $messageId]);

            $payload = [
                'from' => $this->formatFrom($setting),
                'to' => [$to],
                'subject' => $subject,
                'html' => $html,
                'text' => $text,
                'headers' => $headers,
            ];

            if ($setting->reply_to) {
                $payload['reply_to'] = $setting->reply_to;
            }

            $result = $client->send($payload);

            return MailMessage::create([
                'resend_id' => $result['id'] ?? null,
                'direction' => 'outbound',
                'folder' => 'sent',
                'status' => 'sent',
                'from_email' => $fromEmail,
                'from_name' => $setting->from_name,
                'to_json' => json_encode([$to]),
                'cc_json' => json_encode([]),
                'bcc_json' => json_encode([]),
                'reply_to_json' => json_encode($setting->reply_to ? [$setting->reply_to] : []),
                'subject' => $subject,
                'text_body' => $text,
                'html_body' => $html,
                'headers_json' => json_encode($headers),
                'message_id' => $messageId,
                'thread_key' => $options['thread_key'] ?? ('subject:' . sha1(strtolower(trim($subject)))),
                'is_read' => true,
                'sent_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('SystemMailer send failed: ' . $e->getMessage(), [
                'to' => $to,
                'subject' => $subject,
            ]);

            return null;
        }
    }

    protected function formatFrom(MailSetting $setting): string
    {
        return $setting->from_name
            ? $setting->from_name . ' <' . $setting->from_email . '>'
            : $setting->from_email;
    }

    protected function domain(string $email): string
    {
        $parts = explode('@', $email);

        return count($parts) === 2 ? $parts[1] : 'localhost';
    }

    protected function toText(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/div|\/tr|\/h[1-6])\s*\/?>/i', "\n", $html);
        $text = strip_tags((string) $text);

        return trim(preg_replace("/[ \t]+/", ' ', html_entity_decode($text)));
    }
}
