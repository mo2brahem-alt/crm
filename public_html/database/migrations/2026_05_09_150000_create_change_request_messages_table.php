<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('change_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 20);
            $table->string('message_type', 50)->default('general');
            $table->text('body');
            $table->timestamps();

            $table->index(['change_request_id', 'created_at']);
            $table->index(['change_request_id', 'message_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_request_messages');
    }
};
