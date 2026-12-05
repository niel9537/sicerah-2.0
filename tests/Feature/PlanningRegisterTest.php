<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Form81DataService;
use App\Services\PlanningImporter;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PlanningRegisterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->withoutVite();
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_07_13_211811_create_sicerah_schema.php',
            'database/migrations/2026_12_05_000004_extend_opd_code_for_planning_sources.php',
            'database/migrations/2026_12_05_000007_create_planning_register.php',
            'database/migrations/2026_12_05_000008_extend_planning_catalog.php',
            'database/migrations/2026_12_05_000009_create_planning_method_updates.php',
            'database/migrations/2026_12_05_000010_create_planning_indicator_mappings.php',
            'database/migrations/2026_12_05_000011_link_urusan_groups.php',
        ]])->assertSuccessful();
    }

    public function test_import_keeps_separate_measures_and_source_cells(): void
    {
        $renstra = new Spreadsheet;
        $renstra->getActiveSheet()->fromArray([
            4 => ['Bidang Urusan', 'Indikator Outcome', 'Baseline 2024', '2025', 'Target dan Pagu'],
            5 => [null, null, null, null, 2026],
            6 => [null, null, null, null, 'TARGET', 'PAGU'],
            7 => ['(01)', '(02)'],
            8 => ['1.01 - Pendidikan', null, null, null, null, '1.000,00'],
            9 => ['1.01.01 - Program pendidikan', null, null, null, null, '1.000,00'],
            10 => ['Akses layanan', 'Layanan pendidikan (%)', '0', '10', '75', '1.000,00', null, null, null, null, null, null, null, null, '1.01.0.00.0.00.01.0000 - Dinas Pendidikan'],
            11 => [null, 'Mutu pendidikan (%)', null, '20', '85', '1.000,00'],
            12 => ['TOTAL KESELURUHAN', null, null, null, null, '1.000,00'],
        ], null, 'A4');
        $renstra->getActiveSheet()->mergeCells('O10:O11');
        $rkpd = new Spreadsheet;
        $rkpd->getActiveSheet()->fromArray([
            ['Periode Pelaksanaan : Triwulan III Tahun 2026'],
            [],
            [],
            [null, null, 'Kode', 'Bidang Urusan', null, null, null, 'Indikator', null, 'Target Kinerja dan Anggaran RKPD', null, 'Realisasi Kinerja Pada Triwulan', null, null, null, null, null, null, null, 'Realisasi Capaian Kinerja dan Anggaran RKPD', null, null, 'Tingkat Capaian Kinerja dan Realisasi Anggaran RKPD', null, 'Unit SKPD Penanggungjawab'],
            [null, null, null, null, null, null, null, null, null, null, null, 'I', null, 'II', null, 'III', null, 'IV'],
        ], null, 'A3');
        $sheet = $rkpd->getActiveSheet();
        foreach ([
            'C11' => '1.01', 'D11' => 'Pendidikan', 'K11' => '900', 'U11' => '200',
            'C12' => '1.01.01', 'E12' => 'Program pendidikan', 'K12' => '900', 'U12' => '200', 'Y12' => 'Dinas Pendidikan',
            'E13' => 'Akses layanan', 'H13' => 'Layanan pendidikan (Persentase)', 'J13' => '60', 'L13' => '0', 'P13' => '-', 'T13' => '30',
            'B14' => 'JUMLAH', 'K14' => '900', 'U14' => '200',
        ] as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $paths = [tempnam(sys_get_temp_dir(), 'renstra'), tempnam(sys_get_temp_dir(), 'rkpd')];
        try {
            (new Xlsx($renstra))->save($paths[0]);
            (new Xlsx($rkpd))->save($paths[1]);
            $importer = app(PlanningImporter::class);
            $master = $importer->import($paths[0], 'A', 'Dinas', 'Renstra.xlsx');
            $result = $importer->import($paths[1], 'B', 'Dinas', 'RKPD.xlsx');
            $this->assertTrue($importer->import($paths[1], 'B', 'Dinas', 'RKPD.xlsx')['unchanged']);
            $this->assertDatabaseCount('planning_documents', 2);
            $this->assertDatabaseCount('planning_indicators', 2);
            $this->assertDatabaseHas('planning_finance', ['document_id' => $master['id'], 'measure' => 'indicative', 'source_column' => 'F', 'value' => 1000]);
            $this->assertDatabaseHas('planning_performance', ['document_id' => $result['id'], 'measure' => 'quarter_actual', 'quarter' => 1, 'value' => 0, 'value_status' => 'reported']);
            $this->assertDatabaseHas('planning_performance', ['document_id' => $result['id'], 'measure' => 'quarter_actual', 'quarter' => 2, 'value' => null, 'value_status' => 'blank']);
            $this->assertDatabaseHas('planning_performance', ['document_id' => $result['id'], 'measure' => 'quarter_actual', 'quarter' => 3, 'value' => null, 'value_status' => 'not_applicable']);
            $this->assertDatabaseHas('planning_performance', ['document_id' => $result['id'], 'measure' => 'quarter_actual', 'quarter' => 4, 'value' => null, 'value_status' => 'not_reported']);
            $this->assertDatabaseMissing('planning_performance', ['document_id' => $result['id'], 'measure' => 'annual_actual']);
            $form = app(Form81DataService::class)->build(2026, null, true);
            $this->assertEquals(900, $form['footer']['total_target_rp']);
            $this->assertEquals(200, $form['footer']['total_real_rp']);
            $this->assertNull(collect($form['rows'])->firstWhere('level', 'indikator')['target_rp']);
            $this->assertNull(collect($form['rows'])->firstWhere('level', 'program')['tw_4_rp']);

            $admin = User::create(['nama' => 'Admin', 'email' => 'planning@example.test', 'password' => 'test', 'role' => 'super_admin']);
            $program = DB::table('program')->first();
            $indicator = DB::table('planning_indicators')->where('name', 'Layanan pendidikan')->first();
            $this->get(route('planning.index'))->assertRedirect(route('login'));
            $this->actingAs($admin)->get(route('planning.index', [
                'tahun' => 2026, 'triwulan' => 4, 'program' => $program->id, 'indikator' => $indicator->id,
            ]))->assertOk()->assertSee('Belum dilaporkan')->assertSee('Layanan pendidikan');
            $this->get(route('planning.import.show', $result['id']))->assertOk()->assertSee('Rekonsiliasi anggaran');
            $this->get(route('cms.planning.edit'))->assertOk()->assertSee('Konten Publik');
            $this->get(route('planning.documents'))->assertOk()->assertSee('Indikator Renstra SKPD');
            $this->get(route('planning.reports'))->assertOk()->assertSee('Form 81');
            $this->get(route('planning.data'))->assertOk()->assertSee('Target tahunan');
            $otherIndicator = DB::table('planning_indicators')->where('name', 'Mutu pendidikan')->first();
            $this->post(route('planning.indicator.map', $indicator->id), [
                'canonical_id' => $otherIndicator->id, 'reason' => 'Verifikasi definisi dan satuan.',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('planning_indicator_mappings', ['variant_id' => $indicator->id, 'canonical_id' => $otherIndicator->id]);
            $this->get(route('planning.index', ['program' => $program->id, 'indikator' => $indicator->id]))
                ->assertOk()->assertSee('Riwayat Indikator')->assertSee('Mutu pendidikan');

            $otherOpd = DB::table('opd')->insertGetId(['nama' => 'SKPD lain']);
            $operator = User::create(['nama' => 'Operator', 'email' => 'operator@example.test', 'password' => 'test', 'role' => 'operator_opd', 'opd_id' => $otherOpd]);
            $this->actingAs($operator)->get(route('planning.index', ['opd' => $program->opd_id, 'program' => $program->id]))->assertNotFound();
            $this->get(route('planning.import.show', $result['id']))->assertForbidden();
            $this->get(route('planning.data'))->assertForbidden();
            $this->get(route('planning.reports'))->assertOk()->assertDontSee('Impor &amp; Validasi', false);
        } finally {
            foreach ($paths as $path) {
                unlink($path);
            }
        }
    }
}
