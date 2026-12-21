<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBalanceTypeToWithdrawals extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('withdrawals', 'balance_type')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->string('balance_type')->nullable()->after('bal');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('withdrawals', 'balance_type')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->dropColumn('balance_type');
            });
        }
    }
}
