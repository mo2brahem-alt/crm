<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_study_file_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_study_file_id')->nullable()->constrained('project_study_files')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('file_title')->nullable();
            $table->string('visibility_type', 50)->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'action'], 'psfa_project_action_idx');
            $table->index(['user_id', 'created_at'], 'psfa_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_study_file_activities');
    }
};
