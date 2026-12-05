<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Services\IndicatorAssistant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndicatorAssistantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'services.grok.api_key' => 'test-key']);
        DB::purge('sqlite');
        Http::preventStrayRequests();
        $this->artisan('migrate', ['--path' => [
            'database/migrations/2026_07_13_211811_create_sicerah_schema.php',
            'database/migrations/2026_08_09_090001_add_timestamps_to_indikator_target_and_realisasi_tables.php',
            'database/migrations/2026_09_09_000001_prepare_indicator_bank_data.php',
        ]])->assertSuccessful();
    }

    public function test_model_cannot_inject_an_answer_or_invent_data(): void
    {
        $item = Indikator::create(['nama' => 'Indeks Pembangunan Manusia', 'jenis' => 'IKD', 'is_makro' => true]);
        $item->targets()->create(['tahun' => 2026, 'target' => '75']);
        $item->realisasis()->create(['tahun' => 2026, 'triwulan' => 1, 'realisasi' => '99', 'status' => 'draft']);
        $this->fakePlan(['scope' => true, 'ids' => [$item->id, 99999], 'years' => [2026], 'answer' => 'INJECTED']);
        $result = app(IndicatorAssistant::class)->answer('Target IPM 2026');
        $this->assertStringContainsString('Target tahunan: 75', $result['answer']);
        $this->assertStringContainsString('realisasi terverifikasi: belum tersedia', $result['answer']);
        $this->assertStringNotContainsString('INJECTED', $result['answer']);
        $this->assertCount(1, $result['sources']);
    }

    public function test_off_topic_requests_are_refused(): void
    {
        $this->fakePlan(['scope' => false, 'ids' => [], 'years' => []]);
        $this->assertStringContainsString('hanya membantu', app(IndicatorAssistant::class)->answer('Buat resep nasi goreng')['answer']);
    }

    public function test_missing_key_does_not_call_provider(): void
    {
        config(['services.grok.api_key' => null]);
        $this->assertStringContainsString('belum diaktifkan', app(IndicatorAssistant::class)->answer('IPM')['answer']);
        Http::assertNothingSent();
    }

    public function test_endpoint_validates_and_handles_upstream_failure(): void
    {
        $this->postJson(route('indikator.assistant'), ['message' => str_repeat('a', 601)])->assertUnprocessable();
        Http::fake(['api.x.ai/*' => Http::response(['error' => 'private provider error'], 500)]);
        $this->postJson(route('indikator.assistant'), ['message' => 'IPM 2026'])->assertStatus(503)->assertDontSee('private provider error');
    }

    private function fakePlan(array $plan): void
    {
        Http::fake(['api.x.ai/*' => Http::response(['choices' => [['message' => ['content' => json_encode($plan)]]]])]);
    }
}
