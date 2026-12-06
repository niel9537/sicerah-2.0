<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\JdihDokumen;
use App\Models\Publication;
use App\Models\RpjmdIndicatorSource;
use App\Services\IndicatorDataService;
use App\Services\BpsService;
use App\Services\PasadaService;
use App\Services\PlanningRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(Request $request, IndicatorDataService $indicatorData, PlanningRegister $planning): View
    {
        $tahunRange = range(2023, 2030);
        $tahun = (int) $request->integer('tahun', min(max((int) now()->year, 2023), 2030));
        if (! in_array($tahun, $tahunRange, true)) {
            $tahun = min(max((int) now()->year, 2023), 2030);
        }

        $indikatorDaerah = Cache::store('file')->remember(
            'landing:indicators:v1:'.$tahun, 60,
            fn () => $this->indikatorBeranda($indicatorData, $tahunRange, $tahun)
        );

        $planningContent = $planning->publicContent();
        $planningPeriod = $planning->publicPeriod($tahun);
        $ringkasanMakro = $this->buildRingkasanMakro($indikatorDaerah, $tahun);

        $jdihTerbaru = JdihDokumen::published()
            ->orderByDesc('tahun')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $terakhirDiperbarui = $indikatorDaerah
            ->flatMap(fn (array $item) => collect($item['points'])->pluck('updated_at'))
            ->filter()
            ->sort()
            ->last();

        $publicationColumns = ['id', 'judul', 'kategori', 'ringkasan', 'cover_path', 'published_at'];
        $carouselPublications = Publication::select($publicationColumns)->forCarousel()->get();
        $latestNews = Publication::select($publicationColumns)->published()->where('kategori', 'Berita')
            ->orderByDesc('published_at')->orderByDesc('id')->first();

        return view('landing', compact(
            'carouselPublications', 'latestNews', 'tahun', 'tahunRange', 'indikatorDaerah',
            'ringkasanMakro', 'planningContent', 'planningPeriod',
            'jdihTerbaru', 'terakhirDiperbarui'
        ));
    }

    public function externalPublications(BpsService $bps, PasadaService $pasada): View
    {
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

        return view('landing._external-publications', compact(
            'bpsPublications', 'bpsPublicationsUnavailable',
            'pasadaPublications', 'pasadaLocal', 'pasadaItems',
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
