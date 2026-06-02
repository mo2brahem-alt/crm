<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('quotation_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->after('quotation_id')->constrained()->nullOnDelete();
            $table->unique('contract_id');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique(['contract_id']);
            $table->dropConstrainedForeignId('contract_id');
            $table->dropConstrainedForeignId('quotation_id');
        });
    }
};
