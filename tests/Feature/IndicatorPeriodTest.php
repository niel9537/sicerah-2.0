<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\IndikatorRealisasi;
use App\Models\IndikatorTarget;
use App\Models\User;
use App\Services\IndicatorDataService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IndicatorPeriodTest extends TestCase
{
    public function test_tahunan_and_quarterly_targets_and_realisations_keep_separate_slots(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('indikator', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->boolean('diarsipkan')->default(false);
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('indikator_target', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('indikator_id');
            $table->integer('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->string('target');
            $table->timestamps();
            $table->unique(['indikator_id', 'tahun', 'triwulan']);
        });
        Schema::create('indikator_realisasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('indikator_id');
            $table->integer('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->string('realisasi');
            $table->string('status')->nullable();
            $table->timestamps();
            $table->unique(['indikator_id', 'tahun', 'triwulan']);
        });
        $this->actingAs(new User(['role' => 'super_admin']));
        $id = Indikator::create(['nama' => 'Sampel']);
        $this->post(route('indikator.target.simpan', [$id, 2026]), ['target' => '100'])->assertRedirect();
        $this->post(route('indikator.target.triwulan', [$id, 2026, 2]), ['target' => '0'])->assertRedirect();
        $this->post(route('indikator.realisasi.simpan', [$id, 2026, 2]), ['realisasi' => '0'])->assertRedirect();
        $this->post(route('indikator.realisasi.simpan', [$id, 2026, 4]), ['realisasi' => '999', 'status' => 'ditolak'])->assertRedirect();
        $data = app(IndicatorDataService::class);

        $id->setRelation('targets', IndikatorTarget::all())->setRelation('realisasis', IndikatorRealisasi::all())->setRelation('opd', null);
        $point = $data->present($id, [2026], 2026)['selected'];
        $this->assertSame('0', $point['actual_raw']);
        $this->assertSame('0', $point['quarter_target_raw']);
        $this->assertSame('100', $point['target_raw']);
        $this->assertSame('TW II', $point['actual_period']);

        $this->post(route('indikator.realisasi.simpan', [$id, 2026, 0]), ['realisasi' => '88'])->assertRedirect();
        $id->setRelation('realisasis', IndikatorRealisasi::all());
        $point = $data->present($id, [2026], 2026)['selected'];
        $this->assertSame('88', $point['actual_raw']);
        $this->assertSame('Final tahunan', $point['actual_period']);
        $this->assertNull($point['quarter_target_raw']);

        $this->post(route('indikator.target.simpan', [$id, 2026]), ['target' => ''])->assertRedirect();
        $this->assertDatabaseCount('indikator_target', 1);
        $this->assertDatabaseHas('indikator_target', ['triwulan' => 2, 'target' => '0']);
    }
}
