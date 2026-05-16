<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('quotation_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->after('quotation_id')->constrained()->nullOnDelete();
            $table->foreignId('contract_payment_schedule_id')->nullable()->after('contract_id')->constrained('contract_payment_schedules')->nullOnDelete();
            $table->string('title')->nullable()->after('invoice_number');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        DB::table('invoices')
            ->select('id', 'invoice_number')
            ->whereNull('title')
            ->orderBy('id')
            ->chunk(200, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    DB::table('invoices')
                        ->where('id', $invoice->id)
                        ->update([
                            'title' => 'فاتورة '.($invoice->invoice_number ?? $invoice->id),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('contract_payment_schedule_id');
            $table->dropConstrainedForeignId('contract_id');
            $table->dropConstrainedForeignId('quotation_id');
            $table->dropColumn('title');
        });
    }
};
