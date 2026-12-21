<?php

namespace App\Services\Mail;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ResendClient
{
    protected $apiKey;

    protected $baseUrl = 'https://api.resend.com';

    public function __construct($apiKey = null)
    {
        $setting = MailSetting::first();
        $this->apiKey = $apiKey ?: ($setting->resend_api_key ?? null) ?: config('mail.resend.api_key');
    }

    public function isConfigured()
    {
        return !empty($this->apiKey);
    }

    public function send(array $payload)
    {
        $response = $this->client()->post($this->baseUrl . '/emails', $payload);
        if ($response->failed()) {
            throw new RuntimeException('Resend send failed: ' . $this->errorMessage($response));
        }

        return $response->json();
    }

    public function getReceivedEmail(string $emailId)
    {
        $response = $this->client()->get($this->baseUrl . '/emails/receiving/' . rawurlencode($emailId));
        if ($response->failed()) {
            throw new RuntimeException('Resend received-email fetch failed: ' . $this->errorMessage($response));
        }

        return $response->json();
    }

    public function listAttachments(string $emailId)
    {
        $response = $this->client()->get($this->baseUrl . '/emails/receiving/' . rawurlencode($emailId) . '/attachments');
        if ($response->failed()) {
            throw new RuntimeException('Resend attachment list failed: ' . $this->errorMessage($response));
        }

        return $response->json();
    }

    public function downloadAttachment(string $url)
    {
        $response = Http::timeout(60)->get($url);
        if ($response->failed()) {
            throw new RuntimeException('Attachment download failed: HTTP ' . $response->status());
        }

        return $response->body();
    }

    public function listDomains()
    {
        $response = $this->client()->get($this->baseUrl . '/domains');
        if ($response->failed()) {
            throw new RuntimeException('Resend domain list failed: ' . $this->errorMessage($response));
        }

        return $response->json();
    }

    public function verifyWebhook(string $payload, array $headers, string $secret)
    {
        $id = $headers['svix-id'] ?? null;
        $timestamp = $headers['svix-timestamp'] ?? null;
        $signature = $headers['svix-signature'] ?? null;

        if (!$id || !$timestamp || !$signature || !$secret) {
            throw new RuntimeException('Missing webhook signature headers or secret.');
        }
        if (abs(time() - (int) $timestamp) > 300) {
            throw new RuntimeException('Webhook timestamp is too old.');
        }

        $secretBytes = base64_decode(str_replace('whsec_', '', $secret), true);
        if ($secretBytes === false) {
            throw new RuntimeException('Invalid webhook secret.');
        }

        $signedContent = $id . '.' . $timestamp . '.' . $payload;
        $expected = base64_encode(hash_hmac('sha256', $signedContent, $secretBytes, true));

        foreach (preg_split('/\s+/', trim($signature)) as $part) {
            if (strpos($part, 'v1,') === 0 && hash_equals($expected, substr($part, 3))) {
                return json_decode($payload, true);
            }
        }

        throw new RuntimeException('Invalid webhook signature.');
    }

    protected function client()
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Resend API key is not configured.');
        }

        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(30);
    }

    protected function errorMessage($response)
    {
        $json = $response->json();
        if (is_array($json)) {
            return $json['message'] ?? json_encode($json);
        }

        return substr((string) $response->body(), 0, 500);
    }
}
