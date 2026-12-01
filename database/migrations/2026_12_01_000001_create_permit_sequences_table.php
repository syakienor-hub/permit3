<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counter nomor urut permit per site per tahun.
     * Format nomor: WP/{urut 4 digit}/{INKA-MDN|INKA-BWI}/{tahun}
     */
    public function up(): void
    {
        Schema::create('permit_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('site_code', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['site_code', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_sequences');
    }
};
