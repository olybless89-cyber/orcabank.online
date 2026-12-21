<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin website-settings controller saves settings_conts.purchase_code, but
 * no migration ever created that column, so saving the form returned a 500 on a
 * fresh database.
 */
class AddPurchaseCodeToSettingsConts extends Migration
{
    public function up()
    {
        if (Schema::hasTable('settings_conts') && ! Schema::hasColumn('settings_conts', 'purchase_code')) {
            Schema::table('settings_conts', function (Blueprint $table) {
                $table->string('purchase_code')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('settings_conts') && Schema::hasColumn('settings_conts', 'purchase_code')) {
            Schema::table('settings_conts', function (Blueprint $table) {
                $table->dropColumn('purchase_code');
            });
        }
    }
}
