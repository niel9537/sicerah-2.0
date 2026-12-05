<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\Indikator;
use App\Models\Opd;
use App\Models\RpjmdIndicatorSource;
use App\Services\IndicatorDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicIndicatorFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->withoutVite();
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_07_13_211811_create_sicerah_schema.php',
            'database/migrations/2026_08_09_090001_add_timestamps_to_indikator_target_and_realisasi_tables.php',
            'database/migrations/2026_09_09_000001_prepare_indicator_bank_data.php',
        ]])->assertSuccessful();
    }

    public function test_public_pages_use_existing_records_before_catalog_migrations(): void
    {
        $opd = Opd::create(['nama' => 'Dinas Pengujian', 'kode' => '1.01']);
        $ikd = Indikator::create(['nama' => 'Contoh IKD', 'jenis' => 'IKD', 'bank_data_row' => 12, 'is_iku' => true]);
        $ikd->targets()->create(['tahun' => 2026, 'target' => '100']);
        $ikd->realisasis()->create(['tahun' => 2026, 'triwulan' => 2, 'realisasi' => '86', 'status' => 'diverifikasi']);
        Indikator::create(['nama' => 'Contoh IKK', 'jenis' => 'IKK']);
        Indikator::create(['nama' => 'Contoh Makro', 'is_makro' => true]);
        Indikator::create(['nama' => 'Contoh IKU OPD', 'jenis' => 'IKU', 'opd_id' => $opd->id]);

        $bank = $this->get(route('indikator.publik', ['tahun' => 2026]))->assertOk();
        $this->assertSame(2, $bank->viewData('counts')['IKD']);
        $this->assertSame(1, $bank->viewData('counts')['IKD_ASPEK']);
        $this->assertSame(2, $bank->viewData('counts')['BANK_TOTAL']);
        $point = $bank->viewData('indikatorList')->first()['selected'];
        $this->assertSame('100', $point['target_raw']);
        $this->assertSame('86', $point['actual_raw']);
        $this->get(route('indikator.publik', ['jenis' => 'IKK']))->assertOk()->assertSee('Contoh IKK');
        $this->get(route('indikator.publik', ['jenis' => 'IKU']))->assertOk()->assertSee('Contoh IKD');
        $this->get(route('indikator.publik', ['jenis' => 'MAKRO']))->assertOk()->assertSee('Contoh Makro');
        $this->get(route('publik.iku-opd', ['opd' => $opd->nama]))->assertOk()->assertSee('Contoh IKU OPD');
        $this->get(route('kinerja.analisis', ['jenis' => 'IKU_OPD', 'kode_opd' => '1.01']))->assertOk()->assertSee('Contoh IKU OPD');

        $dashboard = (new DashboardController)(Request::create('/dashboard', 'GET', ['tahun' => 2026]), app(IndicatorDataService::class));
        $this->assertSame(2, $dashboard->getData()['stats']['ikd']);
        $this->assertSame('86', $dashboard->getData()['macroHighlights']->first()['selected']['actual_raw']);

        $this->artisan('migrate', ['--path' => ['database/migrations/2026_11_07_230000_create_rpjmd_indicator_sources.php']])->assertSuccessful();
        foreach ([null, 'Dinas Pengujian', 'SKPD lainnya'] as $index => $owner) {
            RpjmdIndicatorSource::create([
                'indikator_id' => $ikd->id, 'jenis' => 'IKD', 'nama' => $ikd->nama,
                'file' => 'IKD sumber.xlsx', 'baris' => 8 + $index,
                'perangkat_daerah' => $owner, 'targets' => [2026 => '100'],
            ]);
        }
        $response = $this->get(route('indikator.publik'))->assertOk();
        $this->assertSame(2, $response->viewData('counts')['IKD']);
        $this->assertSame(2, $response->viewData('counts')['BANK_TOTAL']);
        $this->assertSame(2, $response->viewData('indikatorList')->total());
        $dashboard = (new DashboardController)(Request::create('/dashboard'), app(IndicatorDataService::class));
        $this->assertSame(2, $dashboard->getData()['stats']['ikd']);
        $this->assertSame(1, $dashboard->getData()['stats']['ikk']);

        $this->artisan('migrate', ['--path' => ['database/migrations/2026_12_05_000002_unify_indikator_catalog.php']])->assertSuccessful();
        $this->get(route('publik.iku-opd', ['opd' => $opd->nama]))->assertOk()->assertSee('Contoh IKU OPD');

        $ikd->forceFill(['diarsipkan' => true])->save();
        $active = Indikator::create(['nama' => 'IKD Katalog Aktif', 'jenis' => 'IKD']);
        $active->forceFill(['identitas_katalog' => str_repeat('a', 64)])->save();
        $this->get(route('indikator.publik'))->assertOk()->assertSee('IKD Katalog Aktif')->assertDontSee('Contoh IKD');
    }

    public function test_rpjmd_uses_stored_targets_in_years_missing_from_its_source(): void
    {
        $this->artisan('migrate', ['--path' => ['database/migrations/2026_11_07_230000_create_rpjmd_indicator_sources.php']])->assertSuccessful();
        $indicator = Indikator::create(['nama' => 'Contoh IKU Daerah', 'jenis' => 'IKU']);
        $indicator->targets()->create(['tahun' => 2026, 'target' => '90']);
        $indicator->targets()->create(['tahun' => 2027, 'target' => '100']);
        $indicator->realisasis()->create(['tahun' => 2024, 'triwulan' => 4, 'realisasi' => '75']);
        RpjmdIndicatorSource::create([
            'indikator_id' => $indicator->id, 'jenis' => 'IKU', 'nama' => $indicator->nama,
            'file' => 'IKU DAERAH.xlsx', 'baris' => 8, 'targets' => [2027 => '110'],
        ]);

        $response = $this->get(route('indikator.publik', ['jenis' => 'IKU', 'tahun' => 2026]))->assertOk();
        $points = collect($response->viewData('indikatorList')->first()['points'])->keyBy('year');
        $this->assertSame('75', $points[2024]['actual_raw']);
        $this->assertSame('90', $points[2026]['target_raw']);
        $this->assertSame('110', $points[2027]['target_raw']);
    }
}
