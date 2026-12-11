<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('hse_plans')->where('status', 'Expired')->update(['status' => 'Closed']);
        DB::table('contractors')->where('status', 'Expired')->update(['status' => 'Closed']);
    }

    public function down(): void
    {
        DB::table('hse_plans')->where('status', 'Closed')->update(['status' => 'Expired']);
        DB::table('contractors')->where('status', 'Closed')->update(['status' => 'Expired']);
    }
};
