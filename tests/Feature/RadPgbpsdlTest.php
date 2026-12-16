<?php

namespace Tests\Feature;

use App\Models\RadIndicator;
use App\Models\RadOpd;
use App\Models\User;
use App\Services\RadWorkbook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RadPgbpsdlTest extends TestCase
{
    private array $files = [];
    private User $operator;
    private User $admin;
    private RadIndicator $own;
    private RadIndicator $other;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->withoutVite();
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_07_13_211811_create_sicerah_schema.php',
            'database/migrations/2026_12_16_000001_create_rad_pgbpsdl_module.php',
            'database/migrations/2026_12_16_000002_create_rad_evidence_files.php',
        ]])->assertSuccessful();
        $a = RadOpd::create(['nama' => 'Dinas Kesehatan']);
        $b = RadOpd::create(['nama' => 'Dinas Pendidikan']);
        $this->operator = new User;
        $this->operator->forceFill(['nama' => 'Operator RAD', 'email' => 'rad@example.test', 'password' => 'TestPassword123',
            'role' => 'operator_opd', 'rad_only' => true, 'rad_opd_id' => $a->id])->save();
        $this->admin = User::create(['nama' => 'Admin', 'email' => 'admin@example.test', 'password' => 'TestPassword456', 'role' => 'super_admin']);
        $this->own = RadIndicator::create(['rad_opd_id' => $a->id, 'opd_instansi' => $a->nama, 'id_master' => 'RAD-001',
            'no_opd' => 1, 'indikator_kebutuhan_data' => 'Indikator kesehatan', 'capaian_2024' => '12.25', 'target_2026' => '5.00',
            'capaian_2025' => null, 'sumber_data_periode_bukti' => 'Bukti awal'] + $this->numbers());
        $this->other = RadIndicator::create(['rad_opd_id' => $b->id, 'opd_instansi' => $b->nama, 'id_master' => 'RAD-002',
            'no_opd' => 1, 'indikator_kebutuhan_data' => 'Indikator pendidikan']);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) unlink($file);
        }
        parent::tearDown();
    }

    private function upload(Spreadsheet $book): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'rad-test-');
        $this->files[] = $path;
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, 'rad.xlsx', null, null, true);
    }

    private function column(string $field): int
    {
        return array_search($field, array_keys(app(RadWorkbook::class)->columns()), true) + 1;
    }

    private function numbers(): array
    {
        return array_fill_keys(RadIndicator::INPUT_VALUE_FIELDS, '0');
    }

    public function test_rad_login_redirects_and_other_modules_are_blocked_even_by_direct_url(): void
    {
        $this->post('/login', ['email' => $this->operator->email, 'password' => 'TestPassword123'])->assertRedirect(route('rad.index'));
        $this->get('/dashboard')->assertRedirect(route('rad.index'));
        $this->get('/')->assertRedirect(route('rad.index'));
        foreach (['/bps', '/profile', '/realisasi', '/emonev-prosn-2026'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get(route('rad.index'))->assertOk()->assertSee('RAD-001')->assertDontSee('RAD-002')
            ->assertDontSee('Editor Renja OPD')->assertDontSee('Kelola Publikasi');
        $this->getJson(route('rad.show', $this->other->id))->assertNotFound();
        $this->putJson(route('rad.update', $this->other->id), ['revision' => 1, 'target_2026' => 99])->assertNotFound();
        $this->postJson(route('rad.store'), [])->assertForbidden();
        $this->deleteJson(route('rad.destroy', $this->own->id), ['revision' => 1])->assertForbidden();
    }

    public function test_regular_opd_account_has_no_rad_access_and_rad_operator_cannot_reassign_indicators(): void
    {
        $regular = User::create(['nama' => 'Operator biasa', 'email' => 'regular@example.test', 'password' => 'examplePassword', 'role' => 'operator_opd']);
        $this->actingAs($regular)->get(route('rad.index'))->assertForbidden();
        $this->actingAs($this->operator)->putJson(route('rad.update', $this->own->id),
            ['revision' => 1, 'rad_opd_id' => $this->other->rad_opd_id])->assertForbidden();
        $this->putJson(route('rad.update', $this->own->id), ['revision' => 1, 'indikator_kebutuhan_data' => 'Diganti'])->assertForbidden();
        $this->assertEquals(1, $this->own->fresh()->revision);
    }

    public function test_manual_update_preserves_zero_and_detects_stale_edits(): void
    {
        $this->actingAs($this->operator)->putJson(route('rad.update', $this->own->id),
            ['revision' => 1, 'capaian_2025' => '0', 'target_2026' => '1.234,56'])->assertOk();
        $this->assertEquals(0, (float) $this->own->fresh()->capaian_2025);
        $this->assertEquals(1234.56, (float) $this->own->fresh()->target_2026);
        $this->putJson(route('rad.update', $this->own->id), ['revision' => 1, 'capaian_2025' => '99'])->assertConflict();
        $this->putJson(route('rad.update', $this->own->id), ['revision' => 2, 'capaian_2025' => '10-20'])->assertUnprocessable();
        $this->assertDatabaseCount('audit_log', 1);
    }

    public function test_admin_can_create_edit_and_delete_with_large_values_and_klhs_codes(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('rad.store'), [
            'id_master' => 'KLHS-NEW', 'no_opd' => 2, 'rad_opd_id' => $this->own->rad_opd_id,
            'indikator_kebutuhan_data' => 'Anggaran pangan', 'capaian_2025' => '444.921.695,32',
        ] + $this->numbers())->assertCreated();
        $id = $response->json('id');
        $this->assertEquals(444921695.32, (float) RadIndicator::findOrFail($id)->capaian_2025);
        $this->putJson(route('rad.update', $id), ['revision' => 1, 'indikator_kebutuhan_data' => 'Anggaran direvisi'])->assertOk();
        $this->putJson(route('rad.update', $id), ['revision' => 2, 'id_master' => null])->assertForbidden();
        $this->deleteJson(route('rad.destroy', $id), ['revision' => 2])->assertOk();
        $this->assertDatabaseMissing('rad_pgbpsdl', ['id' => $id]);
        $this->assertDatabaseCount('audit_log', 3);
    }

    public function test_excel_template_is_scoped_and_import_preserves_text_blanks_and_zero_with_retry(): void
    {
        $this->actingAs($this->operator);
        $book = app(RadWorkbook::class)->template($this->operator, RadIndicator::visibleTo($this->operator)->get());
        $sheet = $book->getActiveSheet();
        $this->assertSame(6, $sheet->getHighestDataRow());
        $this->assertSame('RAD-001', $sheet->getCell([$this->column('id_master'), 6])->getValue());
        $sheet->setCellValue([$this->column('capaian_2025'), 6], 0);
        $sheet->setCellValue([$this->column('sumber_data_periode_bukti'), 6], null);
        $preview = $this->post(route('rad.preview'), ['file' => $this->upload($book)], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(1, $preview->json('updated'));
        $this->assertNull($this->own->fresh()->capaian_2025);
        $token = $preview->json('token');
        $this->postJson(route('rad.commit'), ['token' => $token])->assertOk();
        $this->postJson(route('rad.commit'), ['token' => $token])->assertOk();
        $this->assertEquals(0, (float) $this->own->fresh()->capaian_2025);
        $this->assertEquals(12.25, (float) $this->own->fresh()->capaian_2024);
        $this->assertSame('Bukti awal', $this->own->fresh()->sumber_data_periode_bukti);
        $this->assertSame(2, $this->own->fresh()->revision);
        $this->assertDatabaseCount('audit_log', 1);
    }

    public function test_excel_with_foreign_opd_row_is_rejected_without_any_writes(): void
    {
        $this->actingAs($this->operator);
        $book = app(RadWorkbook::class)->template($this->operator, collect([$this->own]));
        $sheet = $book->getActiveSheet();
        $sheet->setCellValue([$this->column('capaian_2025'), 6], 77);
        $sheet->setCellValue([$this->column('id_master'), 7], 'RAD-002');
        $sheet->setCellValue([$this->column('capaian_2025'), 7], 99);
        $this->post(route('rad.preview'), ['file' => $this->upload($book)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertNull($this->own->fresh()->capaian_2025);
        $this->assertNull($this->other->fresh()->capaian_2025);
        $this->assertDatabaseCount('audit_log', 0);
    }

    public function test_import_conflict_rolls_back_all_rows_and_audit_changes(): void
    {
        $second = RadIndicator::create(['rad_opd_id' => $this->own->rad_opd_id, 'opd_instansi' => 'Dinas Kesehatan',
            'id_master' => 'RAD-003', 'no_opd' => 2, 'indikator_kebutuhan_data' => 'Indikator kedua', 'capaian_2025' => null] + $this->numbers());
        $this->actingAs($this->operator);
        $book = app(RadWorkbook::class)->template($this->operator, collect([$this->own, $second]));
        $sheet = $book->getActiveSheet();
        $sheet->setCellValue([$this->column('capaian_2025'), 6], 10);
        $sheet->setCellValue([$this->column('capaian_2025'), 7], 20);
        $preview = $this->post(route('rad.preview'), ['file' => $this->upload($book)], ['Accept' => 'application/json'])->assertOk();
        $second->update(['revision' => 2]);
        $this->postJson(route('rad.commit'), ['token' => $preview->json('token')])->assertConflict();
        $this->assertNull($this->own->fresh()->capaian_2025);
        $this->assertSame(1, $this->own->fresh()->revision);
        $this->assertDatabaseCount('audit_log', 0);
    }

    public function test_every_numeric_column_is_required_and_zero_completes_an_indicator(): void
    {
        $this->actingAs($this->operator);
        foreach (RadIndicator::INPUT_VALUE_FIELDS as $field) {
            $input = array_replace($this->numbers(), [$field => '', 'revision' => 1]);
            $this->putJson(route('rad.update', $this->own->id), $input)->assertUnprocessable()
                ->assertJsonValidationErrors($field)->assertSee('Isi 0 jika data belum tersedia.');
        }
        $this->assertSame(1, $this->own->fresh()->revision);
        $this->assertDatabaseCount('audit_log', 0);
        $this->putJson(route('rad.update', $this->own->id), ['revision' => 1] + $this->numbers())->assertOk();
        $this->assertSame([], $this->own->fresh()->missingValueFields());
        $this->putJson(route('rad.update', $this->own->id), ['revision' => 2, 'target_2029' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('target_2029');
        $this->assertSame(2, $this->own->fresh()->revision);
        $this->assertEquals(0, (float) $this->own->fresh()->target_2029);
    }

    public function test_excel_rejects_blank_or_cleared_numbers_before_saving(): void
    {
        $this->actingAs($this->operator);
        foreach (['capaian_2020' => null, 'capaian_2026_ansit_draft' => '', 'target_2029' => '[HAPUS]'] as $field => $value) {
            $book = app(RadWorkbook::class)->template($this->operator, collect([$this->own]));
            $sheet = $book->getActiveSheet();
            $sheet->setCellValue([$this->column('capaian_2025'), 6], 0);
            $sheet->setCellValue([$this->column($field), 6], $value);
            $this->post(route('rad.preview'), ['file' => $this->upload($book)], ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('file')->assertSee('Isi 0 jika data belum tersedia.');
        }
        $this->assertNull($this->own->fresh()->capaian_2025);
        $this->assertDatabaseCount('audit_log', 0);
    }

    public function test_pagination_has_five_rows_and_completion_counts_zero_as_filled(): void
    {
        for ($i = 0; $i < 6; $i++) {
            RadIndicator::create(['rad_opd_id' => $this->own->rad_opd_id, 'opd_instansi' => 'Dinas Kesehatan',
                'id_master' => 'RAD-'.(100 + $i), 'no_opd' => 2 + $i, 'indikator_kebutuhan_data' => 'Indikator lengkap '.$i] + $this->numbers());
        }
        $this->actingAs($this->operator)->get(route('rad.index'))->assertOk()
            ->assertViewHas('records', fn ($rows) => $rows->perPage() === 5 && $rows->count() === 5 && $rows->total() === 7)
            ->assertViewHas('complete', 6)->assertSee('Belum lengkap')->assertSee('1 angka kosong')
            ->assertSee('RAD-103')->assertDontSee('RAD-104');
        $this->get(route('rad.index', ['page' => 2]))->assertOk()->assertSee('RAD-104')->assertSee('RAD-105')->assertDontSee('RAD-001');
        $this->get(route('rad.index', ['availability' => 'missing']))->assertOk()
            ->assertViewHas('records', fn ($rows) => $rows->total() === 1)->assertSee('RAD-001');
        $this->get(route('rad.index', ['availability' => 'filled']))->assertOk()
            ->assertViewHas('records', fn ($rows) => $rows->total() === 6)->assertDontSee('RAD-001');
    }

    public function test_evidence_upload_and_download_are_scoped_to_indicator_opd(): void
    {
        Storage::fake('local');
        $upload = $this->actingAs($this->operator)->post(route('rad.evidence.upload', $this->own->id), [
            'file' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $id = $upload->json('id');
        $this->get(route('rad.evidence.download', [$this->own->id, $id]))->assertOk();
        $this->get(route('rad.evidence.download', [$this->other->id, $id]))->assertNotFound();
        $this->post(route('rad.evidence.upload', $this->other->id), [
            'file' => UploadedFile::fake()->create('wrong.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertNotFound();
        $this->post(route('rad.evidence.upload', $this->own->id), [
            'file' => UploadedFile::fake()->create('bad.exe', 10),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_excel_export_uses_opd_scope_and_current_filters(): void
    {
        $this->actingAs($this->operator);
        $response = $this->get(route('rad.export'))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        ob_start();
        $response->baseResponse->sendContent();
        $bytes = ob_get_clean();
        $path = tempnam(sys_get_temp_dir(), 'rad-export-');
        $this->files[] = $path;
        file_put_contents($path, $bytes);
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestDataRow());
        $this->assertSame('RAD-001', $sheet->getCell('A2')->getValue());
        $this->assertSame('Kode', $sheet->getCell('A1')->getValue());
        $book->disconnectWorksheets();
        $this->get(route('rad.export', ['q' => 'RAD-002']))->assertOk();
    }
}
