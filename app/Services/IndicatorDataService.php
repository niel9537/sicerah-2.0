<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\RpjmdIndicatorSource;
use Illuminate\Support\Collection;

class IndicatorDataService
{
    public function __construct(private readonly IndicatorValueParser $parser)
    {
    }

    /**
     * @param  array<int>  $years
     * @return array<string,mixed>
     */
    public function present(Indikator $indicator, array $years, int $selectedYear): array
    {
        $targets = $indicator->relationLoaded('targets') ? $indicator->targets : collect();
        $realisations = $indicator->relationLoaded('realisasis') ? $indicator->realisasis : collect();
        $points = [];

        foreach ($years as $year) {
            $targetModel = $targets->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === 0);
            $actualModel = $this->latest($realisations, $year);
            $quarter = $actualModel ? (int) $actualModel->triwulan : null;
            $quarterTarget = $quarter > 0
                ? $targets->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === $quarter)
                : null;
            $target = $this->parser->parse($targetModel?->getRawOriginal('target'));
            $targetPeriode = $this->parser->parse($quarterTarget?->getRawOriginal('target'));
            $actual = $this->parser->parse($actualModel?->getRawOriginal('realisasi'));
            $hasActual = $actual['type'] !== 'empty';
            $hasTarget = $target['type'] !== 'empty';
            $chosen = $hasActual ? $actual : $target;

            $points[$year] = [
                'year' => $year,
                'source' => $hasActual ? 'capaian' : ($hasTarget ? 'target' : null),
                'raw' => $chosen['raw'],
                'type' => $chosen['type'],
                'graph' => $chosen['graph'],
                'min' => $chosen['min'],
                'max' => $chosen['max'],
                'target_raw' => $target['raw'],
                'target_graph' => $target['graph'],
                'actual_raw' => $actual['raw'],
                'actual_graph' => $actual['graph'],
                'actual_period' => $actualModel ? $this->periodLabel($quarter) : null,
                'quarter_target_raw' => $targetPeriode['raw'],
                'updated_at' => collect([$targetModel?->updated_at, $actualModel?->updated_at, $indicator->updated_at])
                    ->filter()->sort()->last(),
            ];
        }

        $selected = $points[$selectedYear] ?? [
            'year' => $selectedYear,
            'source' => null,
            'raw' => null,
            'type' => 'empty',
            'graph' => null,
            'min' => null,
            'max' => null,
            'updated_at' => null,
        ];

        return [
            'id' => $indicator->id,
            'kode' => $indicator->kode_tampilan,
            'nama' => $indicator->nama,
            'satuan' => $indicator->satuan,
            'aspek' => $indicator->aspek,
            'jenis' => $indicator->kategori_utama,
            'is_iku' => $indicator->jenis === 'IKU' || $indicator->is_iku,
            'is_makro' => (bool) $indicator->is_makro,
            'is_ikd' => $indicator->jenis === 'IKD' || $indicator->is_ikd,
            'is_ikk' => $indicator->jenis === 'IKK' || $indicator->is_ikk,
            'perangkat_daerah' => $indicator->perangkat_daerah,
            'sumber_data' => $indicator->dokumen_sumber,
            'arah' => $indicator->arah,
            'keterangan' => $indicator->keterangan,
            'selected' => $selected,
            'points' => array_values($points),
            'has_chart' => collect($points)->contains(fn (array $point) => $point['graph'] !== null),
        ];
    }

    /**
     * Sajikan data indikator RPJMD (sumber resmi RPJMD 2025–2030) lengkap dengan
     * baseline 2024, target tahunan, dan capaian riil bila terhubung ke indikator aktif.
     *
     * @param  array<int>  $years
     * @return array<string,mixed>
     */
    public function presentRpjmd(RpjmdIndicatorSource $source, array $years, int $selectedYear): array
    {
        $indicator = $source->relationLoaded('indikator') ? $source->indikator : null;
        $realisations = $indicator?->relationLoaded('realisasis') ? $indicator->realisasis : collect();
        $targets = $indicator?->relationLoaded('targets') ? $indicator->targets : collect();
        $sourceTargets = is_array($source->targets) ? $source->targets : [];

        $points = [];

        foreach ($years as $year) {
            $baselineParsed = $year === 2024 ? $this->parser->parse($source->baseline_2024) : null;
            if ($baselineParsed && $baselineParsed['type'] !== 'empty') {
                // Baseline 2024 adalah rujukan dasar indikator RPJMD
                $points[$year] = [
                    'year' => $year,
                    'source' => 'baseline',
                    'raw' => $source->baseline_2024,
                    'type' => $baselineParsed['type'],
                    'graph' => $baselineParsed['graph'],
                    'min' => $baselineParsed['min'],
                    'max' => $baselineParsed['max'],
                    'target_raw' => null,
                    'target_graph' => null,
                    'actual_raw' => $source->baseline_2024,
                    'actual_graph' => $baselineParsed['graph'],
                    'updated_at' => $source->updated_at,
                ];
                continue;
            }

            // Target tahun 2025 s/d 2030 dari dokumen resmi RPJMD
            $targetRaw = $sourceTargets[(string) $year] ?? $sourceTargets[$year] ?? null;
            if (! $this->usable($targetRaw)) {
                $targetRaw = $targets->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === 0)
                    ?->getRawOriginal('target');
            }
            $targetParsed = $this->parser->parse($targetRaw);

            // Bila indikator sudah terhubung ke modul pelaporan aktif, periksa realisasi riilnya
            $actualModel = $this->latest($realisations, $year);
            $actualParsed = $this->parser->parse($actualModel?->getRawOriginal('realisasi'));

            $hasActual = $actualParsed['type'] !== 'empty';
            $hasTarget = $targetParsed['type'] !== 'empty';
            $chosen = $hasActual ? $actualParsed : $targetParsed;

            $points[$year] = [
                'year' => $year,
                'source' => $hasActual ? 'capaian' : ($hasTarget ? 'target' : null),
                'raw' => $chosen['raw'],
                'type' => $chosen['type'],
                'graph' => $chosen['graph'],
                'min' => $chosen['min'],
                'max' => $chosen['max'],
                'target_raw' => $targetParsed['raw'],
                'target_graph' => $targetParsed['graph'],
                'actual_raw' => $actualParsed['raw'],
                'actual_graph' => $actualParsed['graph'],
                'actual_period' => $actualModel ? $this->periodLabel((int) $actualModel->triwulan) : null,
                'updated_at' => collect([$actualModel?->updated_at, $source->updated_at])
                    ->filter()->sort()->last(),
            ];
        }

        $selected = $points[$selectedYear] ?? [
            'year' => $selectedYear,
            'source' => null,
            'raw' => null,
            'type' => 'empty',
            'graph' => null,
            'min' => null,
            'max' => null,
            'updated_at' => null,
        ];

        return [
            'id' => $source->id,
            'indikator_id' => $source->indikator_id,
            'kode' => $source->jenis . '-' . str_pad((string) $source->id, 4, '0', STR_PAD_LEFT),
            'nama' => $source->nama,
            'jenis' => $source->jenis,
            'satuan' => $source->satuan,
            'arah' => $source->arah,
            'kelompok' => $source->kelompok,
            'aspek' => $source->kelompok,
            'perangkat_daerah' => $source->perangkat_daerah,
            'lingkup' => $source->perangkat_daerah ? 'opd' : 'daerah',
            'baseline_2024' => $source->baseline_2024,
            'is_iku' => $source->jenis === 'IKU',
            'is_makro' => $source->jenis === 'IKU' || ($source->jenis === 'IKD' && $source->perangkat_daerah === null),
            'is_ikd' => $source->jenis === 'IKD',
            'is_ikk' => $source->jenis === 'IKK',
            'sumber_data' => 'RPJMD',
            'keterangan' => $source->keterangan,
            'targets' => $sourceTargets,
            'selected' => $selected,
            'points' => array_values($points),
            'has_chart' => collect($points)->contains(fn (array $point) => $point['graph'] !== null),
        ];
    }

    public function latest(Collection $realisations, int $year): mixed
    {
        return $realisations
            ->where('tahun', $year)
            ->filter(fn ($item) => $item->triwulan !== null && $item->status !== 'ditolak'
                && $this->usable($item->getRawOriginal('realisasi')))
            ->sortByDesc(fn ($item) => (int) $item->triwulan ?: 5)
            ->first();
    }

    public function periodLabel(int $quarter): string
    {
        return ['Final tahunan', 'TW I', 'TW II', 'TW III', 'TW IV'][$quarter] ?? 'Realisasi';
    }

    private function usable(mixed $value): bool
    {
        return $this->parser->parse($value)['type'] !== 'empty'
            && ! preg_match('/^(?:N\/?A|NULL|#(?:N\/A|REF!|VALUE!|DIV\/0!))$/i', trim((string) $value));
    }
}
