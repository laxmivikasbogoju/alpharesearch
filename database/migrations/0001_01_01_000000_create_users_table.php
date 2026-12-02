<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20)->default('client')->index();   // App\Enums\Role
            $table->string('name');                                    // full name as per PAN
            $table->string('email')->unique();
            $table->string('mobile', 20)->nullable();
            $table->timestamp('mobile_verified_at')->nullable();

            // PII — encrypted at rest via Eloquent `encrypted` cast (hence TEXT columns).
            $table->text('pan')->nullable();
            $table->string('pan_hash', 64)->nullable()->unique();     // HMAC of PAN for duplicate detection
            $table->text('dob')->nullable();
            $table->text('address')->nullable();

            // KYC via KRA
            $table->string('kra_status', 20)->default('pending')->index(); // App\Enums\KraStatus
            $table->text('kra_remarks')->nullable();
            $table->timestamp('kra_checked_at')->nullable();
            $table->foreignId('kra_checked_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('risk_category', 20)->nullable();            // App\Enums\RiskCategory
            $table->timestamp('profile_completed_at')->nullable();
            $table->timestamp('onboarded_at')->nullable();             // all onboarding steps done

            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // Admin TOTP 2FA
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();

            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
