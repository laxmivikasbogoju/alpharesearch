<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('segment', 50)->index();          // e.g. equity_cash, fno, commodity
            $table->string('min_risk_category', 20)->nullable(); // clients below this get a suitability warning
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_days');
            $table->decimal('fee', 12, 2);                    // base fee, excl. GST
            $table->decimal('gst_percent', 5, 2)->default(0);       // 0 = not GST-registered
            $table->json('features')->nullable();            // list of strings
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
