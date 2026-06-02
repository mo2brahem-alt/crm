<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account_type', 40);
            $table->string('account_number')->nullable();
            $table->string('iban')->nullable();
            $table->string('beneficiary_name');
            $table->string('bank_name')->nullable();
            $table->string('currency', 3)->default('EGP');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'currency']);
            $table->index('account_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_accounts');
    }
};
