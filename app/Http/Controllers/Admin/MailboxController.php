<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailAttachment;
use App\Models\MailMessage;
use App\Models\MailSetting;
use App\Services\Mail\HtmlSanitizer;
use App\Services\Mail\ResendClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MailboxController extends Controller
{
    public function inbox(Request $request)
    {
        return $this->folder($request, 'inbox');
    }

    public function sent(Request $request)
    {
        return $this->folder($request, 'sent');
    }

    public function starred(Request $request)
    {
        return $this->folder($request, 'starred');
    }

    public function trash(Request $request)
    {
        return $this->folder($request, 'trash');
    }

    protected function folder(Request $request, $folder)
    {
        $query = MailMessage::query();

        if ($folder === 'starred') {
            $query->where('is_starred', true)->where('folder', '!=', 'trash');
        } else {
            $query->where('folder', $folder);
        }

        if ($folder === 'sent') {
            $query->orderByDesc('sent_at');
        } elseif ($folder === 'trash') {
            $query->orderByDesc('updated_at');
        } else {
            $query->orderByDesc('received_at');
        }

        $q = trim((string) $request->query('q'));
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('subject', 'like', '%' . $q . '%')
                    ->orWhere('from_email', 'like', '%' . $q . '%')
                    ->orWhere('text_body', 'like', '%' . $q . '%');
            });
        }

        $messages = $query->paginate(20)->appends($request->only('q'));

        return view('admin.mail.inbox', [
            'title' => ucfirst($folder) . ' - Mail',
            'messages' => $messages,
            'folder' => $folder,
            'q' => $q,
            'unread' => MailMessage::where('folder', 'inbox')->where('is_read', false)->count(),
        ]);
    }

    public function show($id)
    {
        $message = MailMessage::with('attachments')->findOrFail($id);

        if ($message->direction === 'inbound' && !$message->is_read) {
            $message->is_read = true;
            $message->save();
        }

        return view('admin.mail.show', [
            'title' => $message->subject . ' - Mail',
            'message' => $message,
            'unread' => MailMessage::where('folder', 'inbox')->where('is_read', false)->count(),
        ]);
    }

    public function compose(Request $request)
    {
        $reply = null;
        if ($request->query('reply')) {
            $reply = MailMessage::find($request->query('reply'));
        }

        return view('admin.mail.compose', [
            'title' => 'Compose - Mail',
            'reply' => $reply,
            'unread' => MailMessage::where('folder', 'inbox')->where('is_read', false)->count(),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'to' => 'required|string|max:2000',
            'cc' => 'nullable|string|max:2000',
            'bcc' => 'nullable|string|max:2000',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
            'in_reply_to' => 'nullable|string|max:255',
            'references' => 'nullable|string|max:4000',
        ]);

        $setting = MailSetting::first();
        if (!$setting || !$setting->from_email) {
            return back()->with('error', 'Configure the mail settings first.')->withInput();
        }

        $to = $this->addresses($data['to']);
        $cc = $this->addresses($data['cc'] ?? '');
        $bcc = $this->addresses($data['bcc'] ?? '');
        if (empty($to)) {
            return back()->with('error', 'Add at least one valid recipient.')->withInput();
        }

        $files = $request->file('attachments', []);
        $totalSize = 0;
        foreach ($files as $file) {
            $totalSize += $file->getSize();
        }
        if ($totalSize > 25 * 1024 * 1024) {
            return back()->with('error', 'Attachments are limited to 25 MB total.')->withInput();
        }

        $bodyHtml = $data['body'];
        if ($setting->signature) {
            $bodyHtml .= '<br><br>' . $setting->signature;
        }

        $payload = [
            'from' => $this->formatFrom($setting),
            'to' => $to,
            'subject' => $data['subject'],
            'html' => $bodyHtml,
            'text' => trim(strip_tags(str_replace(['<br>', '</p>', '</div>'], "\n", $bodyHtml))),
        ];
        if ($cc) {
            $payload['cc'] = $cc;
        }
        if ($bcc) {
            $payload['bcc'] = $bcc;
        }
        if ($setting->reply_to) {
            $payload['reply_to'] = $setting->reply_to;
        }

        $headers = [];
        if (!empty($data['in_reply_to'])) {
            $headers['In-Reply-To'] = $data['in_reply_to'];
        }
        if (!empty($data['references'])) {
            $headers['References'] = $data['references'];
        }
        $messageId = '<' . Str::uuid() . '@' . $this->domain($setting->from_email) . '>';
        $headers['Message-ID'] = $messageId;
        $payload['headers'] = $headers;

        $attachments = [];
        foreach ($files as $file) {
            $attachments[] = [
                'filename' => $file->getClientOriginalName(),
                'content' => base64_encode(file_get_contents($file->getRealPath())),
                'content_type' => $file->getMimeType(),
            ];
        }
        if ($attachments) {
            $payload['attachments'] = $attachments;
        }

        try {
            $resend = new ResendClient();
            $result = $resend->send($payload);
        } catch (Throwable $e) {
            return back()->with('error', 'Send failed: ' . $e->getMessage())->withInput();
        }

        $message = MailMessage::create([
            'resend_id' => $result['id'] ?? null,
            'direction' => 'outbound',
            'folder' => 'sent',
            'status' => 'sent',
            'from_email' => $setting->from_email,
            'from_name' => $setting->from_name,
            'to_json' => json_encode($to),
            'cc_json' => json_encode($cc),
            'bcc_json' => json_encode($bcc),
            'reply_to_json' => json_encode($setting->reply_to ? [$setting->reply_to] : []),
            'subject' => $data['subject'],
            'text_body' => $payload['text'],
            'html_body' => $bodyHtml,
            'headers_json' => json_encode($headers),
            'message_id' => $messageId,
            'in_reply_to' => $data['in_reply_to'] ?? null,
            'references' => $data['references'] ?? null,
            'thread_key' => $data['in_reply_to'] ?? ('subject:' . sha1(strtolower(trim(preg_replace('/^(re|fwd):\s*/i', '', $data['subject']))))),
            'is_read' => true,
            'sent_at' => now(),
        ]);

        foreach ($files as $file) {
            $message->attachments()->create([
                'filename' => $file->getClientOriginalName(),
                'content_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'content' => base64_encode(file_get_contents($file->getRealPath())),
            ]);
        }

        return redirect()->route('admin.mail.show', $message->id)->with('success', 'Email sent.');
    }

    public function reply(Request $request, $id)
    {
        $original = MailMessage::findOrFail($id);
        $request->merge([
            'to' => $original->from_email,
            'subject' => preg_match('/^re:/i', (string) $original->subject) ? $original->subject : 'Re: ' . $original->subject,
            'in_reply_to' => $original->message_id,
            'references' => trim(($original->references ? $original->references . ' ' : '') . ($original->message_id ?? '')),
        ]);

        return $this->send($request);
    }

    public function markRead($id)
    {
        $message = MailMessage::findOrFail($id);
        $message->is_read = !$message->is_read;
        $message->save();

        return back();
    }

    public function star($id)
    {
        $message = MailMessage::findOrFail($id);
        $message->is_starred = !$message->is_starred;
        $message->save();

        return back();
    }

    public function moveToTrash($id)
    {
        $message = MailMessage::findOrFail($id);
        $message->folder = 'trash';
        $message->save();

        return redirect()->route('admin.mail.inbox')->with('success', 'Moved to trash.');
    }

    public function restore($id)
    {
        $message = MailMessage::findOrFail($id);
        $message->folder = $message->direction === 'outbound' ? 'sent' : 'inbox';
        $message->save();

        return redirect()->route('admin.mail.trash')->with('success', 'Restored.');
    }

    public function destroy($id)
    {
        $message = MailMessage::with('attachments')->findOrFail($id);
        foreach ($message->attachments as $attachment) {
            if ($attachment->storage_path) {
                Storage::disk('local')->delete($attachment->storage_path);
            }
        }
        $message->delete();

        return redirect()->route('admin.mail.trash')->with('success', 'Deleted permanently.');
    }

    public function downloadAttachment($messageId, $attachmentId)
    {
        $attachment = MailAttachment::where('mail_message_id', $messageId)->findOrFail($attachmentId);

        if ($attachment->content) {
            $body = base64_decode($attachment->content);

            return response($body, 200, [
                'Content-Type' => $attachment->content_type ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . addslashes($attachment->filename) . '"',
                'Content-Length' => strlen($body),
            ]);
        }

        if ($attachment->storage_path && Storage::disk('local')->exists($attachment->storage_path)) {
            return Storage::disk('local')->download($attachment->storage_path, $attachment->filename);
        }

        abort(404);
    }

    public function htmlBody($id)
    {
        $message = MailMessage::findOrFail($id);
        $html = $message->html_body ?: '<pre>' . e($message->text_body) . '</pre>';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; img-src data: https: http:; style-src 'unsafe-inline' https: http:; font-src data: https: http:;",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function refreshBody($id)
    {
        $message = MailMessage::findOrFail($id);
        if (!$message->resend_id) {
            return back()->with('error', 'No Resend ID for this message.');
        }

        try {
            $resend = new ResendClient();
            $data = $resend->getReceivedEmail($message->resend_id);
            $message->text_body = $data['text'] ?? $message->text_body;
            $message->html_body = (new HtmlSanitizer())->clean($data['html'] ?? $message->html_body);
            $message->headers_json = json_encode($data['headers'] ?? []);
            $message->body_error = null;
            $message->save();
        } catch (Throwable $e) {
            return back()->with('error', 'Refresh failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Message body refreshed.');
    }

    protected function addresses($value)
    {
        $items = preg_split('/[,;]+/', (string) $value);
        $valid = [];

        foreach ($items as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (preg_match('/^(.*)<([^>]+)>$/', $item, $m)) {
                $email = trim($m[2]);
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $name = trim($m[1], " \t\n\r\0\x0B\"");
                    $valid[] = $name !== '' ? $name . ' <' . $email . '>' : $email;
                }
            } elseif (filter_var($item, FILTER_VALIDATE_EMAIL)) {
                $valid[] = $item;
            }
        }

        return array_values(array_unique($valid));
    }

    protected function formatFrom(MailSetting $setting)
    {
        return $setting->from_name
            ? $setting->from_name . ' <' . $setting->from_email . '>'
            : $setting->from_email;
    }

    protected function domain($email)
    {
        $parts = explode('@', (string) $email);

        return count($parts) === 2 ? $parts[1] : 'localhost';
    }
}
