<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('change_requests', 'progress_percentage')) {
                $table->unsignedTinyInteger('progress_percentage')->default(0)->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('change_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('change_requests', 'progress_percentage')) {
                $table->dropColumn('progress_percentage');
            }
        });
    }
};
