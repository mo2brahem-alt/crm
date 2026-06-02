<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('title')->nullable()->after('quotation_number');
            $table->longText('description')->nullable()->after('title');
            $table->foreignId('created_by')->nullable()->after('payment_terms')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        DB::table('quotations')
            ->select('id', 'quotation_number')
            ->whereNull('title')
            ->orderBy('id')
            ->chunk(200, function ($quotations): void {
                foreach ($quotations as $quotation) {
                    DB::table('quotations')
                        ->where('id', $quotation->id)
                        ->update([
                            'title' => 'عرض سعر '.($quotation->quotation_number ?? $quotation->id),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['title', 'description']);
        });
    }
};
