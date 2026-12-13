<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How many organizations a user on each plan can own (null = unlimited,
 * 0 = none; joining someone else's never counts). Free plans start at 0
 * and every other plan at 1; change them in Admin → Plans.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('max_organizations')->nullable()->default(0)->after('max_members');
        });

        DB::table('plans')->where('interval', '!=', 'free')->where('price', '>', 0)->update(['max_organizations' => 1]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('max_organizations');
        });
    }
};
