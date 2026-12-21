<?php

namespace App\Jobs;

use App\Models\Deposit;
use App\Models\MailSetting;
use App\Models\Settings;
use App\Services\Mail\SystemMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Emails the customer when a deposit is recorded and, with $stage = 'processed',
 * when an admin approves it. Covers every deposit channel (manual proof upload,
 * Stripe, Paystack, Flutterwave, Binance, CoinPayments) via the Deposit observer.
 */
class SendDepositInitiatedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $depositId;

    public $stage;

    public function __construct($depositId, string $stage = 'initiated')
    {
        $this->depositId = $depositId;
        $this->stage = $stage;
        $this->connection = 'sync';
    }

    public function handle(SystemMailer $mailer)
    {
        try {
            $deposit = Deposit::with('duser')->find($this->depositId);

            if (!$deposit || !$deposit->duser) {
                return;
            }

            $user = $deposit->duser;

            if (empty($user->email)) {
                return;
            }

            $settings = Settings::where('id', '1')->first();
            $data = $this->present($deposit, $user, $settings);

            $html = view('emails.transactions.deposit-status', $data)->render();

            $mailer->send(
                $user->email,
                $data['subject'],
                $html,
                null,
                [
                    'thread_key' => 'deposit:' . $deposit->id,
                    'headers' => ['X-Bank-Notification' => 'deposit-' . $this->stage],
                ]
            );
        } catch (Throwable $e) {
            Log::error('Deposit email failed: ' . $e->getMessage(), [
                'deposit_id' => $this->depositId,
                'stage' => $this->stage,
            ]);
        }
    }

    protected function present(Deposit $deposit, $user, $settings): array
    {
        $currency = optional($settings)->currency ?: '$';
        $siteName = optional($settings)->site_name ?: 'OrcaBank';
        $siteAddress = rtrim(optional($settings)->site_address ?: config('app.url', 'https://orcabank.online'), '/');

        $mailSetting = MailSetting::current();
        $supportEmail = optional($settings)->contact_email
            ?: $mailSetting->from_email
            ?: config('mail.from.address')
            ?: 'support@orcabank.online';

        $reference = $deposit->txn_id ?: ('DEP-' . str_pad((string) $deposit->id, 6, '0', STR_PAD_LEFT));
        $amount = $currency . number_format((float) $deposit->amount, 2);
        $date = $deposit->created_at ? $deposit->created_at->format('D, M j, Y g:i A') : now()->format('D, M j, Y g:i A');

        $pending = strtolower((string) $deposit->status) === 'pending';
        $approved = $this->stage === 'processed';

        if ($approved) {
            $heading = 'Your deposit has been approved';
            $word = 'approved';
        } elseif (!$pending) {
            $heading = 'Your deposit has been credited';
            $word = 'credited';
        } else {
            $heading = 'We have received your deposit';
            $word = 'received';
        }

        return [
            'user' => $user,
            'deposit' => $deposit,
            'stage' => $this->stage,
            'siteName' => $siteName,
            'siteAddress' => $siteAddress,
            'supportEmail' => $supportEmail,
            'reference' => $reference,
            'amount' => $amount,
            'method' => $deposit->payment_mode ?: 'Bank Transfer',
            'date' => $date,
            'status' => $deposit->status ?: 'Pending',
            'pending' => $pending,
            'heading' => $heading,
            'subject' => 'Deposit ' . $word . ' - ' . $amount . ' (' . $reference . ')',
        ];
    }
}
