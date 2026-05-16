<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('change_request_message_attachments')) {
            Schema::create('change_request_message_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('change_request_message_id');
                $table->string('title');
                $table->string('file_name');
                $table->string('file_path');
                $table->string('file_type', 120);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->index('change_request_message_id', 'cr_message_attachments_message_idx');
                $table->foreign('change_request_message_id', 'cr_msg_attach_message_fk')
                    ->references('id')
                    ->on('change_request_messages')
                    ->cascadeOnDelete();
                $table->foreign('uploaded_by', 'cr_msg_attach_uploaded_by_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });

            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $database = DB::getDatabaseName();
            $existingIndexes = collect(DB::select('SHOW INDEX FROM change_request_message_attachments'))
                ->pluck('Key_name');
            $existingConstraints = collect(DB::select(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, 'change_request_message_attachments']
            ))->pluck('CONSTRAINT_NAME');

            if (! $existingIndexes->contains('cr_message_attachments_message_idx')) {
                DB::statement('ALTER TABLE change_request_message_attachments ADD INDEX cr_message_attachments_message_idx (change_request_message_id)');
            }

            if (! $existingConstraints->contains('cr_msg_attach_message_fk')) {
                DB::statement('ALTER TABLE change_request_message_attachments ADD CONSTRAINT cr_msg_attach_message_fk FOREIGN KEY (change_request_message_id) REFERENCES change_request_messages(id) ON DELETE CASCADE');
            }

            if (! $existingConstraints->contains('cr_msg_attach_uploaded_by_fk')) {
                DB::statement('ALTER TABLE change_request_message_attachments ADD CONSTRAINT cr_msg_attach_uploaded_by_fk FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('change_request_message_attachments');
    }
};
