<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('quotation_id')->constrained()->restrictOnDelete();
            $table->string('contract_number')->unique();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->date('contract_date');
            $table->date('start_date')->nullable();
            $table->date('expected_end_date')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('status', 40)->default('draft');
            $table->text('notes')->nullable();
            $table->longText('terms')->nullable();
            $table->string('payment_terms')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['quotation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
