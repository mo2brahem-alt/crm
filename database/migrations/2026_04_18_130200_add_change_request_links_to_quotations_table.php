<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->foreignId('change_request_id')
                ->nullable()
                ->after('project_id')
                ->constrained('change_requests')
                ->nullOnDelete();
            $table->foreignId('parent_quotation_id')
                ->nullable()
                ->after('change_request_id')
                ->constrained('quotations')
                ->nullOnDelete();

            $table->index(['change_request_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropIndex(['change_request_id', 'status']);
            $table->dropConstrainedForeignId('parent_quotation_id');
            $table->dropConstrainedForeignId('change_request_id');
        });
    }
};
