<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('method', 20)->default('CEFCOM');
            $table->string('reference_id', 100)->unique();   // CeFCoM transaction / reference id
            $table->decimal('amount', 12, 2);                // base fee
            $table->decimal('gst', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('amount_paid', 12, 2)->nullable(); // as declared by client
            $table->date('paid_on');
            $table->string('screenshot_path')->nullable();   // private disk path
            $table->text('client_remarks')->nullable();
            $table->string('status', 20)->default('pending')->index(); // App\Enums\PaymentStatus
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('invoice_no', 50)->nullable()->unique();
            $table->string('invoice_path')->nullable();      // private disk
            $table->timestamp('suitability_acknowledged_at')->nullable(); // client accepted a risk-mismatch warning
            $table->json('gateway_payload')->nullable();     // for future gateway integrations
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
