<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete(); // null = every plan in the segment
            $table->string('segment', 50)->index();
            $table->string('instrument');                    // e.g. "RELIANCE" / "NIFTY 24500 CE"
            $table->string('exchange', 10);                  // NSE / BSE / MCX
            $table->string('action', 10);                    // App\Enums\RecommendationAction
            $table->decimal('entry_low', 14, 2)->nullable();
            $table->decimal('entry_high', 14, 2)->nullable();
            $table->decimal('target1', 14, 2)->nullable();
            $table->decimal('target2', 14, 2)->nullable();
            $table->decimal('stop_loss', 14, 2)->nullable();
            $table->string('horizon', 50)->nullable();       // e.g. "2-4 weeks"
            $table->longText('rationale')->nullable();
            $table->text('risk_disclosure')->nullable();     // call-specific disclosure, shown above the standard footer
            $table->string('status', 20)->default('open')->index(); // App\Enums\RecommendationStatus
            $table->timestamp('published_at')->nullable()->index(); // immutable once set
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('delete_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
