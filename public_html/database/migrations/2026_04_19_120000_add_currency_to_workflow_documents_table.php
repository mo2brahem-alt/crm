<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addCurrencyColumns();
        $this->backfillQuotationCurrencies();
        $this->backfillContractCurrencies();
        $this->backfillClaimCurrencies();
        $this->backfillInvoiceCurrencies();
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'currency')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasTable('claims') && Schema::hasColumn('claims', 'currency')) {
            Schema::table('claims', function (Blueprint $table): void {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'currency')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->dropColumn('currency');
            });
        }

        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'currency')) {
            Schema::table('quotations', function (Blueprint $table): void {
                $table->dropColumn('currency');
            });
        }
    }

    private function addCurrencyColumns(): void
    {
        if (Schema::hasTable('quotations') && ! Schema::hasColumn('quotations', 'currency')) {
            Schema::table('quotations', function (Blueprint $table): void {
                $table->string('currency', 3)->default('EGP')->after('total');
            });
        }

        if (Schema::hasTable('contracts') && ! Schema::hasColumn('contracts', 'currency')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->string('currency', 3)->default('EGP')->after('total_amount');
            });
        }

        if (Schema::hasTable('claims') && ! Schema::hasColumn('claims', 'currency')) {
            Schema::table('claims', function (Blueprint $table): void {
                $table->string('currency', 3)->default('EGP')->after('total');
            });
        }

        if (Schema::hasTable('invoices') && ! Schema::hasColumn('invoices', 'currency')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->string('currency', 3)->default('EGP')->after('due_amount');
            });
        }
    }

    private function backfillQuotationCurrencies(): void
    {
        if (! Schema::hasTable('quotations') || ! Schema::hasColumn('quotations', 'currency')) {
            return;
        }

        DB::table('quotations')
            ->select('quotations.id as id', 'projects.currency as project_currency')
            ->leftJoin('projects', 'projects.id', '=', 'quotations.project_id')
            ->orderBy('quotations.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('quotations')
                        ->where('id', $row->id)
                        ->update([
                            'currency' => $row->project_currency ?: 'EGP',
                        ]);
                }
            }, 'quotations.id', 'id');
    }

    private function backfillContractCurrencies(): void
    {
        if (! Schema::hasTable('contracts') || ! Schema::hasColumn('contracts', 'currency')) {
            return;
        }

        DB::table('contracts')
            ->select(
                'contracts.id as id',
                'quotations.currency as quotation_currency',
                'projects.currency as project_currency',
            )
            ->leftJoin('quotations', 'quotations.id', '=', 'contracts.quotation_id')
            ->leftJoin('projects', 'projects.id', '=', 'quotations.project_id')
            ->orderBy('contracts.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('contracts')
                        ->where('id', $row->id)
                        ->update([
                            'currency' => $row->quotation_currency ?: ($row->project_currency ?: 'EGP'),
                        ]);
                }
            }, 'contracts.id', 'id');
    }

    private function backfillClaimCurrencies(): void
    {
        if (! Schema::hasTable('claims') || ! Schema::hasColumn('claims', 'currency')) {
            return;
        }

        DB::table('claims')
            ->select(
                'claims.id as id',
                'contracts.currency as contract_currency',
                'quotations.currency as quotation_currency',
                'projects.currency as project_currency',
            )
            ->leftJoin('contracts', 'contracts.id', '=', 'claims.contract_id')
            ->leftJoin('quotations', 'quotations.id', '=', 'claims.quotation_id')
            ->leftJoin('projects', 'projects.id', '=', 'claims.project_id')
            ->orderBy('claims.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('claims')
                        ->where('id', $row->id)
                        ->update([
                            'currency' => $row->contract_currency ?: ($row->quotation_currency ?: ($row->project_currency ?: 'EGP')),
                        ]);
                }
            }, 'claims.id', 'id');
    }

    private function backfillInvoiceCurrencies(): void
    {
        if (! Schema::hasTable('invoices') || ! Schema::hasColumn('invoices', 'currency')) {
            return;
        }

        DB::table('invoices')
            ->select(
                'invoices.id as id',
                'contracts.currency as contract_currency',
                'quotations.currency as quotation_currency',
                'projects.currency as project_currency',
            )
            ->leftJoin('contracts', 'contracts.id', '=', 'invoices.contract_id')
            ->leftJoin('quotations', 'quotations.id', '=', 'invoices.quotation_id')
            ->leftJoin('projects', 'projects.id', '=', 'invoices.project_id')
            ->orderBy('invoices.id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('invoices')
                        ->where('id', $row->id)
                        ->update([
                            'currency' => $row->contract_currency ?: ($row->quotation_currency ?: ($row->project_currency ?: 'EGP')),
                        ]);
                }
            }, 'invoices.id', 'id');
    }
};
