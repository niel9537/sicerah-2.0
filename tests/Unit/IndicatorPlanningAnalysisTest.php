<?php

namespace Tests\Unit;

use App\Models\Indikator;
use App\Models\IndikatorRealisasi;
use App\Models\IndikatorTarget;
use App\Services\IndicatorDataService;
use App\Services\IndicatorPlanningAnalysis;
use App\Services\IndicatorValueParser;
use PHPUnit\Framework\TestCase;

class IndicatorPlanningAnalysisTest extends TestCase
{
    private function analyze(array $actuals, array $targets = [], ?string $direction = 'positif', ?int $quarter = null): array
    {
        $indicator = new Indikator(['nama' => 'Persentase layanan', 'satuan' => '%']);
        $indicator->setAttribute('arah', $direction);
        $indicator->setRelation('realisasis', collect($actuals)->map(function ($values) {
            $row = new IndikatorRealisasi;
            $row->setRawAttributes(array_combine(['tahun', 'triwulan', 'realisasi', 'status'], $values), true);

            return $row;
        }));
        $indicator->setRelation('targets', collect($targets)->map(function ($values) {
            $row = new IndikatorTarget;
            $row->setRawAttributes(array_combine(['tahun', 'triwulan', 'target'], $values), true);

            return $row;
        }));
        $parser = new IndicatorValueParser;

        return (new IndicatorPlanningAnalysis($parser, new IndicatorDataService($parser)))->analyze($indicator, 2026, $quarter);
    }

    public function test_automatic_period_prefers_final_and_ignores_rejected_actuals(): void
    {
        $result = $this->analyze([[2026, 3, '70', null], [2026, 0, '85', null], [2026, 4, '999', 'ditolak']], [[2026, 0, '80']]);
        self::assertSame('Final tahunan', $result['period']);
        self::assertEquals(106.25, $result['metrics']['achievement']);
        self::assertSame('Target terpenuhi', $result['status']);
    }

    public function test_same_quarter_comparison_uses_quarter_target_and_percentage_points(): void
    {
        $result = $this->analyze([[2025, 0, '10', null], [2025, 3, '40', null], [2026, 3, '50', null]], [[2026, 0, '100'], [2026, 3, '60']]);
        self::assertSame('60', $result['target']);
        self::assertEquals(25, $result['metrics']['percent_change']);
        self::assertStringContainsString('10,00 poin persentase', $result['narrative']);
        self::assertSame('Target belum terpenuhi', $result['status']);
    }

    public function test_zero_baseline_and_target_remain_valid_without_division_by_zero(): void
    {
        $result = $this->analyze([[2025, 0, '0', null], [2026, 0, '0', null]], [[2026, 0, '0']], 'negatif');
        self::assertSame('Target terpenuhi', $result['status']);
        self::assertNull($result['metrics']['achievement']);
        self::assertNull($result['metrics']['percent_change']);
    }

    public function test_unknown_direction_does_not_classify_success_or_treat_year_target_as_quarter_target(): void
    {
        $result = $this->analyze([[2026, 3, '70', null]], [[2026, 0, '80']], null);
        self::assertSame('Progres terhadap target tahunan', $result['status']);
        self::assertNull($result['metrics']['achievement']);
        self::assertStringContainsString('penetapan arah indikator', $result['narrative']);
    }

    public function test_lower_is_better_formula_and_range_target(): void
    {
        $result = $this->analyze([[2026, 0, '8', null]], [[2026, 0, '10']], 'negatif');
        self::assertEquals(120, $result['metrics']['achievement']);
        self::assertSame('Target terpenuhi', $result['status']);
        $range = $this->analyze([[2026, 0, '8', null]], [[2026, 0, '7–9']], null);
        self::assertSame('Dalam rentang target', $range['status']);
        self::assertNull($range['metrics']['achievement']);
    }

    public function test_mathphp_trend_and_outlier_use_historical_data_and_matching_periods(): void
    {
        $result = $this->analyze([[2023, 0, '9', null], [2024, 0, '10', null], [2025, 0, '11', null], [2026, 0, '50', null]]);
        self::assertGreaterThan(0, $result['metrics']['slope']);
        self::assertGreaterThan(3, $result['metrics']['z_score']);
        self::assertCount(1, $result['anomalies']);
        self::assertStringContainsString('verifikasi nilai, satuan, periode', $result['narrative']);
    }

    public function test_missing_period_text_and_uncertain_bounds_never_become_numeric_achievement(): void
    {
        $missing = $this->analyze([[2026, 3, '50', null]], [[2026, 0, '80']], 'positif', 2);
        self::assertNull($missing['actual']);
        self::assertStringContainsString('belum tersedia', $missing['narrative']);
        $text = $this->analyze([[2026, 0, 'Baik', null]], [[2026, 0, 'Sangat baik']]);
        self::assertNull($text['metrics']['achievement']);
        $bounded = $this->analyze([[2026, 0, '<50', null]], [[2026, 0, '80']]);
        self::assertNull($bounded['metrics']['achievement']);
        self::assertStringContainsString('penelaahan kualitatif', $bounded['narrative']);
    }

    public function test_adjacent_quarters_are_identified_with_measurement_caveat(): void
    {
        $result = $this->analyze([[2026, 2, '40', null], [2026, 3, '50', 'diverifikasi']]);
        self::assertStringContainsString('Terhadap TW II 2026', $result['narrative']);
        self::assertStringContainsString('25,00%', $result['narrative']);
        self::assertStringContainsString('kumulatif atau per periode', $result['narrative']);
        self::assertStringNotContainsString('belum ditetapkan sebagai terverifikasi', $result['narrative']);
    }
}
