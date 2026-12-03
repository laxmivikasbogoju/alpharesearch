<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers that an account's email was verified at least once. email_verified_at is reset when a client
 * changes their email, so it alone cannot tell an abandoned sign-up from an established account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_first_verified_at')->nullable()->after('email_verified_at');
        });

        DB::table('users')->whereNotNull('email_verified_at')->update(['email_first_verified_at' => DB::raw('email_verified_at')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_first_verified_at');
        });
    }
};
