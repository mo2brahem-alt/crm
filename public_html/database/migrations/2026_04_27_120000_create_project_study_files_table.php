<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_study_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('original_file_name');
            $table->string('stored_file_path');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('visibility_type', 50)->default('internal');
            $table->boolean('is_client_viewable')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'sort_order'], 'psf_project_sort_idx');
            $table->index(['project_id', 'is_client_viewable'], 'psf_project_client_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_study_files');
    }
};
