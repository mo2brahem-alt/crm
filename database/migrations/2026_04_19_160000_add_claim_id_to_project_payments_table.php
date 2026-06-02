<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('project_payments', 'claim_id')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->foreignId('claim_id')->nullable()->after('project_stage_id')->constrained()->nullOnDelete();
                $table->index(['project_id', 'claim_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_payments', 'claim_id')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->dropIndex(['project_id', 'claim_id']);
                $table->dropConstrainedForeignId('claim_id');
            });
        }
    }
};
