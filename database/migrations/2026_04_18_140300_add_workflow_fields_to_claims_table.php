<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->change();
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->after('quotation_id')->constrained()->nullOnDelete();
            $table->foreignId('contract_payment_schedule_id')->nullable()->after('contract_id')->constrained('contract_payment_schedules')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('contract_payment_schedule_id');
            $table->dropConstrainedForeignId('contract_id');
            $table->dropConstrainedForeignId('quotation_id');
            $table->dropForeign(['project_id']);
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable(false)->change();
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });
    }
};
