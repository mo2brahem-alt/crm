<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('payment_type', 40);
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('percentage', 8, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('status', 40)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['contract_id', 'status']);
            $table->index(['contract_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_payment_schedules');
    }
};
