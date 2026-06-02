<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->date('rate_date');
            $table->date('effective_rate_date');
            $table->string('source_currency', 3);
            $table->string('target_currency', 3);
            $table->decimal('rate', 18, 8);
            $table->string('provider', 120);
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->unique(['rate_date', 'source_currency', 'target_currency', 'provider'], 'exchange_rates_unique_rate');
            $table->index(['source_currency', 'target_currency', 'effective_rate_date'], 'exchange_rates_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
