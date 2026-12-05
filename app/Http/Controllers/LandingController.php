<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\JdihDokumen;
use App\Models\Opd;
use App\Models\Publication;
use App\Models\RealisasiTriwulanan;
use App\Models\RpjmdIndicatorSource;
use App\Models\SubKegiatan;
use App\Services\IndicatorDataService;
use App\Services\BpsService;
use App\Services\PasadaService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(Request $request, IndicatorDataService $indicatorData, BpsService $bps, PasadaService $pasada): View
    {
        $tahunRange = range(2023, 2030);
        $tahun = (int) $request->integer('tahun', min(max((int) now()->year, 2023), 2030));
        if (! in_array($tahun, $tahunRange, true)) {
            $tahun = min(max((int) now()->year, 2023), 2030);
        }

        $indikatorDaerah = $this->indikatorBeranda($indicatorData, $tahunRange, $tahun);

        $kinerja = $this->kinerjaDaerah($tahun);
        $tren = $this->trenKumulatif($tahun, $kinerja['total_pagu']);
        $ringkasanMakro = $this->buildRingkasanMakro($indikatorDaerah, $tahun);

        $jdihTerbaru = JdihDokumen::published()
            ->orderByDesc('tahun')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $opdList = Opd::whereNotNull('nama')->orderBy('nama')->get();
        $terakhirDiperbarui = $indikatorDaerah
            ->flatMap(fn (array $item) => collect($item['points'])->pluck('updated_at'))
            ->merge($kinerja['timestamps'])
            ->filter()
            ->sort()
            ->last();

        unset($kinerja['timestamps']);

        $carouselPublications = Publication::forCarousel()->get();
        $latestNews = Publication::published()->where('kategori', 'Berita')
            ->orderByDesc('published_at')->orderByDesc('id')->first();

        $bpsPublications = [];
        $bpsPublicationsUnavailable = false;
        try {
            $bpsPublications = collect($bps->listing('publication')['items'])
                ->sortByDesc('date')->take(10)->values()->all();
        } catch (\RuntimeException $exception) {
            $bpsPublicationsUnavailable = true;
        }

        $pasadaPublications = $pasada->catalog('publikasi');
        $pasadaLocal = $pasada->catalog('nias-barat');
        $pasadaItems = collect($pasadaPublications['data'] ?? []);
        $pasadaLocalItems = $pasadaItems->where('region', 'nias-barat')
            ->concat($pasadaLocal['data'] ?? [])->take(2);
        $pasadaItems = $pasadaLocalItems->concat($pasadaItems->where('region', 'sumut')->take(4 - $pasadaLocalItems->count()));

        return view('landing', compact(
            'bpsPublications', 'bpsPublicationsUnavailable',
            'pasadaPublications', 'pasadaLocal', 'pasadaItems',
            'carouselPublications', 'latestNews', 'tahun', 'tahunRange', 'indikatorDaerah',
            'ringkasanMakro', 'kinerja', 'tren',
            'jdihTerbaru', 'opdList', 'terakhirDiperbarui'
        ));
    }

    private function indikatorBeranda(IndicatorDataService $data, array $years, int $year): Collection
    {
        $sources = collect();
        if (! Indikator::catalogReady() && RpjmdIndicatorSource::tersedia()) {
            $sources = RpjmdIndicatorSource::iku()->daerah()
                ->with(['indikator.targets', 'indikator.realisasis'])->orderBy('baris')->get()->unique('indikator_id');
        }

        if ($sources->isEmpty()) {
            return Indikator::aktif()
                ->lingkupDaerah()
                ->where(fn ($query) => $query->iku()->orWhere('is_makro', true))
                ->with(['targets', 'realisasis', 'opd'])->orderBy('urutan')->orderBy('nama')->get()
                ->map(function ($item) use ($data, $years, $year) {
                    $record = $data->present($item, $years, $year);
                    $record['jenis'] = $record['is_iku'] ? 'IKU' : 'MAKRO';

                    return $record;
                });
        }

        return $sources->values()->map(fn ($item) => $data->presentRpjmd($item, $years, $year));
    }

    /** @return array<string,mixed> */
    private function kinerjaDaerah(int $tahun): array
    {
        $hasData = RealisasiTriwulanan::where('tahun', $tahun)->exists();
        $quarter = (int) (RealisasiTriwulanan::where('tahun', $tahun)
            ->whereNotNull('realisasi_anggaran')->max('triwulan') ?: 4);

        $subActivities = SubKegiatan::with([
            'targetTahunans' => fn ($query) => $query->where('tahun', $tahun),
            'realisasiTriwulanans' => fn ($query) => $query->where('tahun', $tahun)->where('triwulan', $quarter),
        ])->get();

        $physical = collect();
        $financial = collect();
        $budget = 0.0;
        $realised = 0.0;
        $timestamps = collect();

        foreach ($subActivities as $subActivity) {
            $target = $subActivity->targetTahunans->first();
            $actual = $subActivity->realisasiTriwulanans->first();
            $physicalTarget = (float) ($target->target_kinerja ?? 0);
            $physicalActual = (float) ($actual->realisasi_kinerja ?? 0);
            $effectiveBudget = $target ? (float) $target->paguEfektif() : 0.0;
            $actualBudget = (float) ($actual->realisasi_anggaran ?? 0);

            if ($physicalTarget > 0) {
                $physical->push(min(200, round($physicalActual / $physicalTarget * 100, 1)));
            }
            if ($effectiveBudget > 0) {
                $financial->push(min(200, round($actualBudget / $effectiveBudget * 100, 1)));
            }

            $budget += $effectiveBudget;
            $realised += $actualBudget;
            if ($actual?->updated_at) {
                $timestamps->push($actual->updated_at);
            }
        }

        return [
            'has_data' => $hasData && ($physical->isNotEmpty() || $budget > 0),
            'rata_fisik' => $physical->isNotEmpty() ? round((float) $physical->avg(), 1) : 0,
            'rata_keuangan' => $financial->isNotEmpty() ? round((float) $financial->avg(), 1) : 0,
            'total_pagu' => $budget,
            'total_realisasi' => $realised,
            'triwulan' => $quarter,
            'timestamps' => $timestamps,
        ];
    }

    /** @return array<string,mixed> */
    private function trenKumulatif(int $tahun, float $totalPagu): array
    {
        $hasData = RealisasiTriwulanan::where('tahun', $tahun)->exists();
        $labels = ['TW I', 'TW II', 'TW III', 'TW IV'];
        $realisasiAnggaran = [];
        $fisikKumulatif = [];
        $keuanganKumulatif = [];

        $accumulatedBudget = 0.0;
        foreach ([1, 2, 3, 4] as $quarter) {
            $qBudget = (float) RealisasiTriwulanan::where('tahun', $tahun)->where('triwulan', $quarter)->sum('realisasi_anggaran');
            $qKinerja = (float) RealisasiTriwulanan::where('tahun', $tahun)->where('triwulan', $quarter)->avg('realisasi_kinerja');
            
            $realisasiAnggaran[] = round($qBudget / 1_000_000, 0);

            // Jika triwulan 4 sudah ada nilai total, gunakan nilai kuartal
            if ($totalPagu > 0) {
                $accumulatedBudget += $qBudget;
                $pctKeuangan = min(100, round(($accumulatedBudget / $totalPagu) * 100, 1));
            } else {
                $pctKeuangan = 0;
            }

            $keuanganKumulatif[] = $pctKeuangan;
            $fisikKumulatif[] = round($qKinerja, 1);
        }

        return [
            'has_data' => $hasData,
            'labels' => $labels,
            'realisasi' => $realisasiAnggaran,
            'fisik' => $fisikKumulatif,
            'keuangan' => $keuanganKumulatif,
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private function buildRingkasanMakro(Collection $items, int $tahun): array
    {
        return $items->where('is_makro', true)->map(function (array $item) use ($tahun) {
            $point = $item['selected'];
            $previous = collect($item['points'])->firstWhere('year', $tahun - 1);
            $currentValue = $point['actual_graph'] ?? null;
            $previousValue = $previous['actual_graph'] ?? null;
            $delta = $currentValue !== null && $previousValue !== null
                && ($point['actual_period'] ?? null) === ($previous['actual_period'] ?? null)
                ? round($currentValue - $previousValue, 3)
                : null;
            $lowerIsBetter = $item['arah'] === 'negatif'
                || preg_match('/kemiskinan|pengangguran|gini/i', $item['nama']);

            return [
                'label' => $item['nama'],
                'icon' => match (true) {
                    str_contains($item['nama'], 'Pembangunan Manusia') => 'user',
                    str_contains($item['nama'], 'Pertumbuhan Ekonomi') => 'trending-up',
                    str_contains($item['nama'], 'Gini') => 'scale',
                    str_contains($item['nama'], 'Kemiskinan') => 'shield-alert',
                    default => 'diagram',
                },
                'satuan' => $item['satuan'],
                'nilai' => $point['actual_raw'] ?? null,
                'target' => $point['target_raw'] ?? null,
                'target_triwulan' => $point['quarter_target_raw'] ?? null,
                'periode' => $point['actual_period'] ?? null,
                'delta' => $delta === null ? null : ($delta >= 0 ? '+' : '').number_format($delta, 3, ',', '.'),
                'delta_raw' => $delta,
                'is_good' => $delta === null || ($lowerIsBetter ? $delta <= 0 : $delta >= 0),
                'sparkline' => collect($item['points'])->pluck('actual_graph')->filter(fn ($v) => $v !== null)->values()->all(),
            ];
        })->all();
    }
}
