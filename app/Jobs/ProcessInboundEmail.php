<?php

namespace App\Jobs;

use App\Models\MailWebhookEvent;
use App\Services\Mail\InboundMailProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessInboundEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $emailId;

    public $eventData;

    public $webhookEventId;

    public function __construct(string $emailId, array $eventData = [], $webhookEventId = null)
    {
        $this->emailId = $emailId;
        $this->eventData = $eventData;
        $this->webhookEventId = $webhookEventId;
        $this->connection = 'sync';
    }

    public function handle(InboundMailProcessor $processor)
    {
        $processor->process($this->emailId, $this->eventData);

        if ($this->webhookEventId) {
            $record = MailWebhookEvent::find($this->webhookEventId);
            if ($record) {
                $record->processed_at = now();
                $record->save();
            }
        }
    }

    public function failed(Throwable $exception)
    {
        Log::error('Resend inbound job failed', [
            'email_id' => $this->emailId,
            'error' => $exception->getMessage(),
        ]);
    }
}
