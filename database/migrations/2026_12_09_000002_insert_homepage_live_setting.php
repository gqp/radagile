<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the `homepage_live` setting (off), which switches "/" from the
 * Coming Soon page to the landing page. Seeders never run in production,
 * so the row is added here; an existing row is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->insertOrIgnore([
            'name' => 'homepage_live',
            'value' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('name', 'homepage_live')->delete();
    }
};
