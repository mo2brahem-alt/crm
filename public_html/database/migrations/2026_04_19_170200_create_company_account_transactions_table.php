<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_account_transactions')) {
            Schema::create('company_account_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_account_id')->constrained('company_accounts')->restrictOnDelete();
                $table->string('transaction_type', 40);
                $table->string('direction', 10);
                $table->decimal('amount', 15, 2)->default(0);
                $table->decimal('balance_before', 15, 2)->default(0);
                $table->decimal('balance_after', 15, 2)->default(0);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->foreignId('claim_id')->nullable()->constrained('claims')->nullOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->foreignId('receipt_id')->nullable()->constrained('payment_receipts')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
                $table->date('transaction_date');
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        $this->ensureIndex('company_account_transactions', 'cat_account_date_idx', 'CREATE INDEX cat_account_date_idx ON company_account_transactions (company_account_id, transaction_date)');
        $this->ensureIndex('company_account_transactions', 'cat_type_direction_idx', 'CREATE INDEX cat_type_direction_idx ON company_account_transactions (transaction_type, direction)');
        $this->ensureIndex('company_account_transactions', 'cat_reference_idx', 'CREATE INDEX cat_reference_idx ON company_account_transactions (reference_type, reference_id)');
        $this->ensureIndex('company_account_transactions', 'cat_receipt_type_unique', 'CREATE UNIQUE INDEX cat_receipt_type_unique ON company_account_transactions (receipt_id, transaction_type)');
    }

    public function down(): void
    {
        Schema::dropIfExists('company_account_transactions');
    }

    private function ensureIndex(string $table, string $indexName, string $statement): void
    {
        $driver = DB::getDriverName();

        $existing = match ($driver) {
            'sqlite' => collect(DB::select("PRAGMA index_list('{$table}')"))
                ->pluck('name')
                ->contains($indexName),
            'mysql' => collect(DB::select("SHOW INDEX FROM `{$table}`"))
                ->pluck('Key_name')
                ->contains($indexName),
            default => false,
        };

        if (! $existing) {
            DB::statement($statement);
        }
    }
};
