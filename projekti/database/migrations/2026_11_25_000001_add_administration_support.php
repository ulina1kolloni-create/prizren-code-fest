<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('admin_permissions')->nullable();
            $table->softDeletes();
        });

        Schema::table('lawyers', function (Blueprint $table) {
            $table->string('account_status')->default('active');
            $table->string('verification_status')->default('pending');
            $table->text('verification_notes')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->softDeletes();
        });

        Schema::table('consultation_requests', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['created_at']);
        });

        Schema::create('lawyer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();
        });

        $catalog = [
            'Criminal Law',
            'Family and Divorce Law',
            'Property and Real Estate Law',
            'Business and Corporate Law',
            'Employment and Labor Law',
            'Immigration Law',
            'Personal Injury Law',
            'Civil Disputes',
            'Inheritance and Estate Law',
            'Contract Law',
            'Administrative Law',
        ];

        foreach ($catalog as $name) {
            DB::table('specializations')->insert([
                'name' => $name,
                'slug' => Str::slug($name),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('lawyers')->where('is_demo', true)->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('lawyer_documents');
        Schema::dropIfExists('specializations');

        Schema::table('consultation_requests', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('lawyers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'account_status',
                'verification_status',
                'verification_notes',
                'is_featured',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'city', 'is_active', 'admin_permissions']);
        });
    }
};
