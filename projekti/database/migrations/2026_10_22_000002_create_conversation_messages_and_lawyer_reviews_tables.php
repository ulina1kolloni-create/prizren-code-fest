<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['consultation_request_id', 'created_at']);
        });

        Schema::create('lawyer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['lawyer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lawyer_reviews');
        Schema::dropIfExists('conversation_messages');
    }
};
