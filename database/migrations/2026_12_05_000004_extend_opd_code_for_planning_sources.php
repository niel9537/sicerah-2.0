<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opd', fn (Blueprint $table) => $table->string('kode', 40)->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('opd')->whereRaw('LENGTH(kode) > 20')->exists()) {
            throw new RuntimeException('Kode perangkat daerah masih menggunakan format dari sumber perencanaan.');
        }

        Schema::table('opd', fn (Blueprint $table) => $table->string('kode', 20)->nullable()->change());
    }
};
