<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_TARGET_INDEX = 'indikator_target_indikator_id_tahun_unique';

    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->char('identitas_katalog', 64)->nullable()->unique();
            $table->boolean('diarsipkan')->default(false)->index();
            $table->foreignId('indikator_induk_id')->nullable()->constrained('indikator')->nullOnDelete();
            $table->boolean('is_ikd')->default(false);
            $table->boolean('is_ikk')->default(false);
            $table->string('lingkup', 12)->nullable();
            $table->string('kode_opd_sumber', 40)->nullable();
            $table->string('nama_opd_sumber')->nullable();
            $table->string('arah', 12)->nullable();
        });

        Schema::table('indikator_target', function (Blueprint $table) {
            $table->unsignedTinyInteger('triwulan')->default(0);
            $table->unique(['indikator_id', 'tahun', 'triwulan'], 'indikator_target_periode_unique');
        });
        Schema::table('indikator_target', fn (Blueprint $table) => $table->dropUnique(self::OLD_TARGET_INDEX));

        Schema::create('indikator_riwayat_impor', function (Blueprint $table) {
            $table->id();
            $table->char('versi', 64);
            $table->string('kelompok', 32);
            $table->unsignedInteger('baris');
            $table->foreignId('indikator_id')->nullable()->constrained('indikator')->nullOnDelete();
            $table->string('dokumen', 24);
            $table->json('rincian');
            $table->timestamp('created_at');
            $table->unique(['versi', 'kelompok', 'baris']);
        });
    }

    public function down(): void
    {
        if (DB::table('indikator_riwayat_impor')->exists() || DB::table('indikator_target')->where('triwulan', '>', 0)->exists()) {
            throw new RuntimeException('Pulihkan cadangan indikator untuk membatalkan migrasi yang sudah berisi data.');
        }

        Schema::dropIfExists('indikator_riwayat_impor');
        Schema::table('indikator_target', fn (Blueprint $table) => $table->unique(['indikator_id', 'tahun'], self::OLD_TARGET_INDEX));
        Schema::table('indikator_target', function (Blueprint $table) {
            $table->dropUnique('indikator_target_periode_unique');
            $table->dropColumn('triwulan');
        });
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropConstrainedForeignId('indikator_induk_id');
            $table->dropColumn(['identitas_katalog', 'diarsipkan', 'is_ikd', 'is_ikk', 'lingkup', 'kode_opd_sumber', 'nama_opd_sumber', 'arah']);
        });
    }
};
