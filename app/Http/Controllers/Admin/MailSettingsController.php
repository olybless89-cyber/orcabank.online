<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailMessage;
use App\Models\MailSetting;
use App\Services\Mail\ResendClient;
use Illuminate\Http\Request;
use Throwable;

class MailSettingsController extends Controller
{
    public function edit()
    {
        $settings = MailSetting::first() ?: new MailSetting();

        return view('admin.mail.settings', [
            'title' => 'Mail Settings',
            'settings' => $settings,
            'unread' => MailMessage::where('folder', 'inbox')->where('is_read', false)->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'from_name' => 'required|string|max:120',
            'from_email' => 'required|email|max:190',
            'reply_to' => 'nullable|email|max:190',
            'inbound_domain' => 'nullable|string|max:190',
            'signature' => 'nullable|string|max:20000',
            'resend_api_key' => 'nullable|string|max:500',
            'webhook_secret' => 'nullable|string|max:500',
            'enabled' => 'nullable|boolean',
        ]);

        $settings = MailSetting::first() ?: new MailSetting();
        $settings->from_name = $data['from_name'];
        $settings->from_email = $data['from_email'];
        $settings->reply_to = $data['reply_to'] ?? null;
        $settings->inbound_domain = $data['inbound_domain'] ?? null;
        $settings->signature = $data['signature'] ?? null;
        $settings->enabled = $request->boolean('enabled');

        if (!empty($data['resend_api_key'])) {
            $settings->resend_api_key = $data['resend_api_key'];
        }
        if (!empty($data['webhook_secret'])) {
            $settings->webhook_secret = $data['webhook_secret'];
        }

        $settings->save();

        return back()->with('success', 'Mail settings saved.');
    }

    public function test(Request $request)
    {
        try {
            $client = new ResendClient($request->filled('resend_api_key') ? $request->input('resend_api_key') : null);
            $domains = $client->listDomains();

            return response()->json(['ok' => true, 'domains' => $domains]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
