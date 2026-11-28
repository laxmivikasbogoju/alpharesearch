<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->default('update');   // update | status_change | revision
            $table->string('status', 20)->nullable();        // new status, if changed
            $table->text('note');
            $table->json('changes')->nullable();             // {field: {old, new}} for post-publish revisions
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_updates');
    }
};
