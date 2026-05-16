<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('invoices')->where('status', 'unpaid')->update(['status' => 'issued']);

        DB::table('claims')->where('status', 'sent')->update(['status' => 'due']);
        DB::table('claims')->where('status', 'approved')->update(['status' => 'due']);
        DB::table('claims')->where('status', 'partially_settled')->update(['status' => 'partially_paid']);
        DB::table('claims')->where('status', 'settled')->update(['status' => 'paid']);
    }

    public function down(): void
    {
        DB::table('invoices')->where('status', 'issued')->update(['status' => 'unpaid']);

        DB::table('claims')->where('status', 'due')->update(['status' => 'sent']);
        DB::table('claims')->where('status', 'partially_paid')->update(['status' => 'partially_settled']);
        DB::table('claims')->where('status', 'paid')->update(['status' => 'settled']);
    }
};
