<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_assistant_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained('users')->cascadeOnDelete();
            $table->json('summary');
            $table->timestamp('approved_at');
            $table->timestamps();
        });

        Schema::create('case_assistant_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('details')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('approved_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['lawyer_id', 'status', 'due_date']);
        });

        Schema::create('case_assistant_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lawyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('consultation_request_id')->constrained()->cascadeOnDelete();
            $table->string('action', 80);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['consultation_request_id', 'created_at'], 'case_audit_request_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_assistant_audit_logs');
        Schema::dropIfExists('case_assistant_tasks');
        Schema::dropIfExists('case_assistant_summaries');
    }
};
