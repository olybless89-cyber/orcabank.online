<?php

namespace App\Observers;

use App\Jobs\SendDepositInitiatedEmail;
use App\Models\Deposit;
use Illuminate\Support\Facades\Log;
use Throwable;

class DepositObserver
{
    public function created(Deposit $deposit)
    {
        if (app()->runningInConsole()) {
            return;
        }

        try {
            SendDepositInitiatedEmail::dispatchAfterResponse($deposit->id);
        } catch (Throwable $e) {
            Log::error('Deposit notification dispatch failed: ' . $e->getMessage(), [
                'deposit_id' => $deposit->id,
            ]);
        }
    }
}
