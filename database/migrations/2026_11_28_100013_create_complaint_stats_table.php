<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_stats', function (Blueprint $table) {
            $table->id();
            $table->date('month')->unique();                 // first day of month
            $table->unsignedInteger('pending_at_start')->default(0);
            $table->unsignedInteger('received')->default(0);
            $table->unsignedInteger('resolved')->default(0);
            $table->unsignedInteger('pending_at_end')->default(0);
            $table->unsignedInteger('pending_over_3_months')->default(0);
            $table->decimal('avg_resolution_days', 6, 2)->nullable();
            $table->json('received_by_source')->nullable();  // {direct: n, scores: n, odr: n, other: n}
            $table->boolean('is_manual')->default(false);    // true = entered/overridden by admin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_stats');
    }
};
