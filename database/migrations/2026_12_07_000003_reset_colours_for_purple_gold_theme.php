<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The shop moved to the purple and gold theme. Colours saved for the old light theme would fight it,
 * so they are cleared and the new defaults apply. They can be changed again in Admin > Site settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_settings')->where('key', 'like', 'color\_%')->delete();
    }

    public function down(): void
    {
        // The old colours are not kept; the defaults stay.
    }
};
