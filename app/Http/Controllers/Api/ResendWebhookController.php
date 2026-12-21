<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInboundEmail;
use App\Models\MailMessage;
use App\Models\MailSetting;
use App\Models\MailWebhookEvent;
use App\Services\Mail\ResendClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ResendWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $setting = MailSetting::first();
        $secret = ($setting && $setting->webhook_secret) ? $setting->webhook_secret : config('mail.resend.webhook_secret');

        $client = new ResendClient();

        try {
            $event = $client->verifyWebhook($payload, [
                'svix-id' => $request->header('svix-id'),
                'svix-timestamp' => $request->header('svix-timestamp'),
                'svix-signature' => $request->header('svix-signature'),
            ], (string) $secret);
        } catch (Throwable $e) {
            Log::warning('Resend webhook verification failed', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Invalid webhook'], 400);
        }

        if (($event['type'] ?? null) !== 'email.received') {
            $emailId = $event['data']['email_id'] ?? null;
            $statuses = [
                'email.sent' => 'sent',
                'email.delivered' => 'delivered',
                'email.bounced' => 'bounced',
                'email.complained' => 'complained',
                'email.failed' => 'failed',
            ];
            if ($emailId && isset($statuses[$event['type']])) {
                MailMessage::where('resend_id', $emailId)->update(['status' => $statuses[$event['type']]]);
            }

            return response()->json(['ok' => true]);
        }

        $svixId = (string) $request->header('svix-id');
        if (MailWebhookEvent::where('svix_id', $svixId)->exists()) {
            return response()->json(['ok' => true]);
        }

        $record = MailWebhookEvent::create([
            'svix_id' => $svixId,
            'event_type' => $event['type'] ?? null,
            'payload_json' => $payload,
        ]);

        $emailId = $event['data']['email_id'] ?? null;
        if (!$emailId) {
            $record->processed_at = now();
            $record->save();

            return response()->json(['ok' => true]);
        }

        try {
            ProcessInboundEmail::dispatchAfterResponse($emailId, $event['data'] ?? [], $record->id);
        } catch (Throwable $e) {
            Log::error('Resend inbound dispatch failed', ['email_id' => $emailId, 'error' => $e->getMessage()]);
            $record->delete();

            return response()->json(['error' => 'Processing failed'], 500);
        }

        return response()->json(['ok' => true]);
    }
}
