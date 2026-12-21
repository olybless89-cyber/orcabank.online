<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTransferDetailColumnsToWithdrawals extends Migration
{
    private function columns(): array
    {
        return [
            'routing_number',
            'swiftcode',
            'iban',
            'paypal_email',
            'crypto_currency',
            'crypto_network',
            'wallet_address',
            'wise_fullname',
            'wise_email',
            'wise_country',
            'skrill_email',
            'skrill_fullname',
            'venmo_username',
            'venmo_phone',
            'zelle_email',
            'zelle_phone',
            'zelle_name',
            'cash_app_tag',
            'cash_app_fullname',
            'revolut_fullname',
            'revolut_email',
            'revolut_phone',
            'alipay_id',
            'alipay_fullname',
            'wechat_id',
            'wechat_name',
        ];
    }

    public function up()
    {
        $missing = [];

        foreach ($this->columns() as $column) {
            if (!Schema::hasColumn('withdrawals', $column)) {
                $missing[] = $column;
            }
        }

        if (!empty($missing)) {
            Schema::table('withdrawals', function (Blueprint $table) use ($missing) {
                foreach ($missing as $column) {
                    $table->string($column)->nullable();
                }
            });
        }
    }

    public function down()
    {
        foreach ($this->columns() as $column) {
            if (Schema::hasColumn('withdrawals', $column)) {
                Schema::table('withdrawals', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
}
