<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->foreignId('company_account_id')->nullable()->after('contract_payment_schedule_id')->constrained('company_accounts')->nullOnDelete();
            $table->decimal('paid_amount', 15, 2)->default(0)->after('total');
            $table->decimal('remaining_amount', 15, 2)->default(0)->after('paid_amount');
            $table->index(['company_account_id', 'status']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('company_account_id')->nullable()->after('contract_payment_schedule_id')->constrained('company_accounts')->nullOnDelete();
            $table->index(['company_account_id', 'status']);
        });

        Schema::table('payment_receipts', function (Blueprint $table) {
            $table->foreignId('claim_id')->nullable()->after('client_id')->constrained('claims')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->after('claim_id')->constrained('invoices')->nullOnDelete();
            $table->foreignId('company_account_id')->nullable()->after('invoice_id')->constrained('company_accounts')->nullOnDelete();
            $table->string('reference_number')->nullable()->after('payment_method');
            $table->index(['company_account_id', 'receipt_date']);
        });

        DB::table('claims')
            ->select(['id', 'total', 'contract_payment_schedule_id'])
            ->orderBy('id')
            ->chunkById(100, function ($claims): void {
                foreach ($claims as $claim) {
                    $claimTotal = round((float) $claim->total, 2);
                    $linkedPayments = round((float) DB::table('project_payments')->where('claim_id', $claim->id)->sum('paid_amount'), 2);

                    $collected = $linkedPayments;
                    $remaining = round(max($claimTotal - $collected, 0), 2);

                    if ($collected <= 0 && $claim->contract_payment_schedule_id) {
                        $invoice = DB::table('invoices')
                            ->where('contract_payment_schedule_id', $claim->contract_payment_schedule_id)
                            ->latest('issue_date')
                            ->first(['paid_amount', 'due_amount']);

                        if ($invoice) {
                            $collected = round(min((float) $invoice->paid_amount, $claimTotal), 2);
                            $remaining = round(min(max((float) $invoice->due_amount, 0), $claimTotal), 2);
                        }
                    }

                    DB::table('claims')
                        ->where('id', $claim->id)
                        ->update([
                            'paid_amount' => $collected,
                            'remaining_amount' => $remaining,
                        ]);
                }
            });

        DB::table('payment_receipts')
            ->select(['id', 'project_payment_id'])
            ->orderBy('id')
            ->chunkById(100, function ($receipts): void {
                foreach ($receipts as $receipt) {
                    $payment = DB::table('project_payments')
                        ->where('id', $receipt->project_payment_id)
                        ->first(['claim_id']);

                    if (! $payment?->claim_id) {
                        continue;
                    }

                    $claim = DB::table('claims')
                        ->where('id', $payment->claim_id)
                        ->first(['contract_payment_schedule_id', 'company_account_id']);

                    $invoiceId = null;

                    if ($claim?->contract_payment_schedule_id) {
                        $invoiceId = DB::table('invoices')
                            ->where('contract_payment_schedule_id', $claim->contract_payment_schedule_id)
                            ->latest('issue_date')
                            ->value('id');
                    }

                    DB::table('payment_receipts')
                        ->where('id', $receipt->id)
                        ->update([
                            'claim_id' => $payment->claim_id,
                            'invoice_id' => $invoiceId,
                            'company_account_id' => $claim?->company_account_id,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('payment_receipts', function (Blueprint $table) {
            $table->dropIndex(['company_account_id', 'receipt_date']);
            $table->dropColumn('reference_number');
            $table->dropConstrainedForeignId('company_account_id');
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('claim_id');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['company_account_id', 'status']);
            $table->dropConstrainedForeignId('company_account_id');
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['company_account_id', 'status']);
            $table->dropColumn(['remaining_amount', 'paid_amount']);
            $table->dropConstrainedForeignId('company_account_id');
        });
    }
};
