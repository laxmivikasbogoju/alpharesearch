<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disclaimer_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->uuid('anon_id')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('version', 20);
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('acknowledged_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disclaimer_acknowledgements');
    }
};
