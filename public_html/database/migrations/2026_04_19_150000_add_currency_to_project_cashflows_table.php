<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('project_payments', 'currency')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->string('currency', 3)->default('EGP')->after('payment_type');
            });
        }

        if (! Schema::hasColumn('payment_receipts', 'currency')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->string('currency', 3)->default('EGP')->after('amount_received');
            });
        }

        $projectCurrencies = DB::table('projects')
            ->pluck('currency', 'id');

        DB::table('project_payments')
            ->select('id', 'project_id')
            ->orderBy('id')
            ->chunk(200, function ($payments) use ($projectCurrencies): void {
                foreach ($payments as $payment) {
                    DB::table('project_payments')
                        ->where('id', $payment->id)
                        ->update([
                            'currency' => $projectCurrencies[$payment->project_id] ?? 'EGP',
                        ]);
                }
            });

        DB::table('payment_receipts')
            ->select('id', 'project_id')
            ->orderBy('id')
            ->chunk(200, function ($receipts) use ($projectCurrencies): void {
                foreach ($receipts as $receipt) {
                    DB::table('payment_receipts')
                        ->where('id', $receipt->id)
                        ->update([
                            'currency' => $projectCurrencies[$receipt->project_id] ?? 'EGP',
                        ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('payment_receipts', 'currency')) {
            Schema::table('payment_receipts', function (Blueprint $table) {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasColumn('project_payments', 'currency')) {
            Schema::table('project_payments', function (Blueprint $table) {
                $table->dropColumn('currency');
            });
        }
    }
};
