<?php

namespace App\Services;

use App\Models\Indikator;
use MathPHP\Statistics\Average;
use MathPHP\Statistics\Descriptive;
use MathPHP\Statistics\Regression\Linear;

class IndicatorPlanningAnalysis
{
    public function __construct(private readonly IndicatorValueParser $parser, private readonly IndicatorDataService $data) {}

    public function analyze(Indikator $indicator, int $year, ?int $quarter = null): array
    {
        $records = $indicator->realisasis->filter(fn ($row) => $row->triwulan !== null && $row->status !== 'ditolak');
        $actual = $quarter === null ? $this->data->latest($records, $year)
            : $records->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === $quarter);
        $period = $quarter ?? ($actual ? (int) $actual->triwulan : null);
        $annualTarget = $indicator->targets->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === 0);
        $target = $period > 0 ? $indicator->targets->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === $period) : null;
        $target ??= $annualTarget;
        $targetPeriod = $target ? (int) $target->triwulan : null;
        $actualRaw = $actual?->getRawOriginal('realisasi');
        $targetRaw = $target?->getRawOriginal('target');
        $value = $this->number($actualRaw);
        $goal = $this->parser->parse($targetRaw);
        $direction = in_array($indicator->arah, ['positif', 'negatif'], true) ? $indicator->arah : null;
        $label = $period === null ? 'periode terbaru' : $this->data->periodLabel($period);
        $sentences = [];
        $issues = [];
        $metrics = ['change' => null, 'percent_change' => null, 'achievement' => null, 'slope' => null, 'z_score' => null];
        $status = 'Data belum cukup';
        $recommendation = 'Lengkapi realisasi dan target untuk periode yang dipilih serta pastikan satuan dan definisi indikator konsisten.';

        if ($value === null) {
            $sentences[] = $actualRaw === null || $this->parser->parse($actualRaw)['type'] === 'empty'
                ? "Pada {$label} {$year}, realisasi {$indicator->nama} belum tersedia."
                : "Pada {$label} {$year}, realisasi {$indicator->nama} tercatat {$actualRaw} dan memerlukan penelaahan kualitatif.";
        } else {
            $unit = trim((string) $indicator->satuan);
            $sentences[] = "Pada {$label} {$year}, realisasi {$indicator->nama} tercatat {$actualRaw} {$unit}.";
            $status = 'Realisasi tersedia';
            $recommendation = $direction
                ? 'Lengkapi target periode dan perbarui realisasi berikutnya untuk mendukung evaluasi perencanaan.'
                : 'Lengkapi arah keberhasilan indikator dan perbarui realisasi periode berikutnya untuk mendukung evaluasi perencanaan.';
            $previous = $records->first(fn ($row) => (int) $row->tahun === $year - 1 && (int) $row->triwulan === $period);
            $previousValue = $this->number($previous?->getRawOriginal('realisasi'));
            if ($previousValue !== null) {
                $delta = $value - $previousValue;
                $metrics['change'] = $delta;
                $word = abs($delta) < 0.00000001 ? 'tetap' : ($delta > 0 ? 'naik' : 'turun');
                $differenceUnit = in_array(mb_strtolower($unit), ['%', '(%)', 'persen', 'persentase'], true) ? 'poin persentase' : $unit;
                $sentence = "Dibandingkan {$this->data->periodLabel($period)} ".($year - 1).", nilainya {$word}";
                if ($word !== 'tetap') {
                    $sentence .= ' sebesar '.$this->format(abs($delta))." {$differenceUnit}";
                }
                if ($previousValue != 0.0) {
                    $metrics['percent_change'] = $delta / abs($previousValue) * 100;
                    $sentence .= ' dengan perubahan relatif '.$this->format($metrics['percent_change']).'%';
                } else {
                    $sentence .= ', dengan basis tahun sebelumnya nol sehingga perubahan relatif tidak dihitung';
                }
                $sentences[] = $sentence.'.';
            } else {
                $sentences[] = 'Pembanding numerik pada periode yang sama tahun sebelumnya belum tersedia.';
            }
            if ($period > 1) {
                $priorQuarter = $records->first(fn ($row) => (int) $row->tahun === $year && (int) $row->triwulan === $period - 1);
                $priorValue = $this->number($priorQuarter?->getRawOriginal('realisasi'));
                if ($priorValue !== null) {
                    $change = $value - $priorValue;
                    $relative = $priorValue != 0.0 ? ', atau '.$this->format($change / abs($priorValue) * 100).'% terhadap nilai sebelumnya' : ', dengan basis nol sehingga persentase perubahan tidak dihitung';
                    $sentences[] = 'Terhadap '.$this->data->periodLabel($period - 1)." {$year}, selisih nilai tercatat ".$this->format($change)." {$unit}{$relative}. Perbandingan antartriwulan perlu mempertimbangkan definisi pengukuran kumulatif atau per periode.";
                }
            }

            $history = $records->filter(fn ($row) => (int) $row->tahun <= $year && (int) $row->triwulan === $period)
                ->sortBy('tahun')->map(fn ($row) => [(int) $row->tahun, $this->number($row->getRawOriginal('realisasi'))])
                ->filter(fn ($point) => $point[1] !== null)->values()->all();
            if (count($history) >= 3) {
                $regression = new Linear($history);
                $slope = $regression->evaluate($year + 1) - $regression->evaluate($year);
                $metrics['slope'] = $slope;
                $trend = abs($slope) < 0.00000001 ? 'stabil' : ($slope > 0 ? 'meningkat' : 'menurun');
                $sentences[] = 'Tren '.count($history).' observasi pada periode setara tahun '.$history[0][0]."–{$year} cenderung {$trend}, dengan perubahan garis tren ".$this->format($slope)." {$unit} per tahun.";
            }
            $baseline = array_column(array_values(array_filter($history, fn ($point) => $point[0] < $year)), 1);
            if (count($baseline) >= 3) {
                $mean = Average::mean($baseline);
                $sd = Descriptive::standardDeviation($baseline, Descriptive::POPULATION);
                if ($sd > 0.00000001) {
                    $metrics['z_score'] = ($value - $mean) / $sd;
                    if (abs($metrics['z_score']) > 3) {
                        $issues[] = 'Realisasi menyimpang lebih dari tiga simpangan baku terhadap riwayat periode setara';
                    }
                } elseif (abs($value - $mean) > 0.00000001) {
                    $issues[] = 'Realisasi berubah setelah sedikitnya tiga observasi periode setara bernilai konstan';
                }
            }
            if (in_array(mb_strtolower($unit), ['%', '(%)', 'persen', 'persentase'], true) && ($value < 0 || $value > 100)
                && preg_match('/persentase|cakupan|proporsi/i', $indicator->nama)) {
                $issues[] = 'Nilai persentase berada di luar rentang 0–100 dan perlu diperiksa terhadap definisi indikator';
            }

            $boundedTarget = preg_match('/[<>≤≥~]/u', (string) $targetRaw);
            if ($target && ! $boundedTarget && in_array($goal['type'], ['number', 'range'], true)) {
                $targetLabel = $targetPeriod === 0 ? 'tahunan' : $this->data->periodLabel($targetPeriod);
                if ($goal['type'] === 'range') {
                    $met = $value >= $goal['min'] && $value <= $goal['max'];
                    $status = $met ? 'Dalam rentang target' : 'Di luar rentang target';
                    $sentences[] = "Terhadap target {$targetLabel} {$targetRaw} {$unit}, realisasi berada ".($met ? 'dalam' : 'di luar').' rentang yang ditetapkan.';
                } elseif ($direction) {
                    $met = $direction === 'positif' ? $value >= $goal['numeric'] : $value <= $goal['numeric'];
                    $status = $met ? 'Target terpenuhi' : 'Target belum terpenuhi';
                    $sentences[] = "Target {$targetLabel} sebesar {$targetRaw} {$unit} ".($met ? 'telah terpenuhi' : 'belum terpenuhi').', dengan arah keberhasilan '.($direction === 'positif' ? 'semakin tinggi semakin baik' : 'semakin rendah semakin baik').'.';
                    if ($goal['numeric'] > 0 && $value >= 0) {
                        $metrics['achievement'] = $direction === 'positif' ? $value / $goal['numeric'] * 100 : (2 - $value / $goal['numeric']) * 100;
                        $formula = $direction === 'positif' ? 'realisasi ÷ target × 100' : '(2 − realisasi ÷ target) × 100';
                        $sentences[] = 'Persentase capaian sebesar '.$this->format($metrics['achievement'])."% dengan rumus {$formula}.";
                    }
                } else {
                    $met = null;
                    $sentences[] = "Target {$targetLabel} sebesar {$targetRaw} {$unit}, dengan selisih realisasi terhadap target ".$this->format($value - $goal['numeric'])." {$unit}. Penilaian keberhasilan memerlukan penetapan arah indikator.";
                }
                if (isset($met)) {
                    $recommendation = $met ? 'Pertahankan pelaksanaan yang mendukung capaian dan uji konsistensinya pada pembaruan data berikutnya.'
                        : 'Tinjau pelaksanaan kegiatan pendukung, identifikasi hambatan bersama OPD pengampu, dan susun tindak lanjut untuk menutup selisih terhadap target.';
                }
                if ($period > 0 && $targetPeriod === 0) {
                    $status = 'Progres terhadap target tahunan';
                    $sentences[] = 'Perbandingan ini menunjukkan progres terhadap target tahunan dan penilaian akhir menunggu realisasi final tahunan.';
                }
            } elseif ($target) {
                $sentences[] = "Target tercatat {$targetRaw} dan memerlukan penelaahan sesuai rumusan target sebelum persentase capaiannya dapat dihitung.";
            } else {
                $sentences[] = 'Target periode ini dan target tahunan belum tersedia.';
            }
        }
        if ($value === null && $targetRaw !== null) {
            $sentences[] = "Target yang tercatat sebesar {$targetRaw} ".($indicator->satuan ?? '').'.';
        }
        if (preg_match('/\*/', (string) $actualRaw)) {
            $sentences[] = 'Realisasi memuat tanda khusus pada sumber dan status angkanya perlu dikonfirmasi.';
        }
        if ($actual && $actual->status !== 'diverifikasi') {
            $sentences[] = 'Status verifikasi realisasi belum ditetapkan sebagai terverifikasi.';
        }
        if ($issues) {
            $sentences[] = 'Pemeriksaan data diperlukan karena '.mb_strtolower(implode(' serta ', $issues)).'.';
            $recommendation = 'Verifikasi nilai, satuan, periode, dan perubahan definisi bersama OPD pengampu sebelum menetapkan tindak lanjut program.';
        }
        $sentences[] = 'Tindak lanjut yang disarankan adalah '.lcfirst($recommendation);

        return [
            'narrative' => preg_replace('/\s+/', ' ', implode(' ', $sentences)), 'status' => $status,
            'actual' => $actualRaw, 'target' => $targetRaw, 'annual_target' => $annualTarget?->target,
            'period' => $label, 'target_period' => $targetPeriod === null ? null : $this->data->periodLabel($targetPeriod),
            'metrics' => $metrics, 'anomalies' => $issues, 'direction' => $direction,
        ];
    }

    private function number(mixed $raw): ?float
    {
        // Nilai dengan batas, grade, atau sisa rumus dipertahankan sebagai teks untuk analisis.
        if (preg_match('/[<>≤≥~]|\+\s*[A-Z]+\d|\([\pL]/u', (string) $raw)) {
            return null;
        }
        $value = $this->parser->parse($raw);

        return $value['type'] === 'number' ? $value['numeric'] : null;
    }

    private function format(float $value): string
    {
        return number_format(abs($value) < 0.00000001 ? 0 : $value, 2, ',', '.');
    }
}
