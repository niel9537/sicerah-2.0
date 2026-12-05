<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', fn (Blueprint $table) => $table->unsignedInteger('baris_bank_rpjmd')->nullable());
    }

    public function down(): void
    {
        if (DB::table('indikator')->whereNotNull('baris_bank_rpjmd')->exists()) {
            throw new RuntimeException('Pulihkan cadangan Bank Data IKD sebelum membatalkan migrasi.');
        }

        Schema::table('indikator', fn (Blueprint $table) => $table->dropColumn('baris_bank_rpjmd'));
    }
};
