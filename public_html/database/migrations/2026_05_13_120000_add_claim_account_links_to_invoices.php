<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'claim_id')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->foreignId('claim_id')
                    ->nullable()
                    ->after('client_id')
                    ->constrained('claims')
                    ->nullOnDelete();

                $table->index(['claim_id', 'status'], 'invoices_claim_status_idx');
            });
        }

        if (Schema::hasTable('claims') && ! Schema::hasColumn('claims', 'company_account_id')) {
            Schema::table('claims', function (Blueprint $table): void {
                $table->foreignId('company_account_id')
                    ->nullable()
                    ->after('contract_payment_schedule_id')
                    ->constrained('company_accounts')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'company_account_id')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->foreignId('company_account_id')
                    ->nullable()
                    ->after('contract_payment_schedule_id')
                    ->constrained('company_accounts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'claim_id')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->dropIndex('invoices_claim_status_idx');
                $table->dropConstrainedForeignId('claim_id');
            });
        }
    }
};
