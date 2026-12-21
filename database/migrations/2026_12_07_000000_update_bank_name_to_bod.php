<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Apply the new bank name to deployments that already have a settings row.
 * Fresh databases get it from APP_NAME when the default site records are
 * seeded, so this only rewrites the stored name on existing installs.
 */
class UpdateBankNameToBod extends Migration
{
    private const NAME = 'Bank Of Dubia';

    public function up()
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->where('id', 1)->update([
            'site_name'  => self::NAME,
            'site_title' => self::NAME,
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        // Non-destructive: the previous name is not tracked.
    }
}
