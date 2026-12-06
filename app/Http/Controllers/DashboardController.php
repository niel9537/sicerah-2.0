<?php

namespace App\Http\Controllers;

use App\Models\EvaluasiRenja;
use App\Models\Indikator;
use App\Models\Lkpj;
use App\Models\RealisasiTriwulanan;
use App\Models\RpjmdIndicatorSource;
use App\Models\SubKegiatan;
use App\Models\TargetTahunan;
use App\Services\IndicatorDataService;
use App\Services\PlanningRegister;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, IndicatorDataService $indicatorData, ?PlanningRegister $planning = null): View
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $sumber = ! Indikator::catalogReady() && RpjmdIndicatorSource::tersedia() ? RpjmdIndicatorSource::query() : null;
        $bank = Indikator::aktif()->katalogBankData();
        $pakaiBank = (clone $bank)->exists();
        $jumlahIkd = $pakaiBank ? (clone $bank)->ikd()->count() : ($sumber ? (clone $sumber)->ikd()->daerah()->count() : 0);
        $jumlahIkk = $pakaiBank ? (clone $bank)->ikk()->count() : ($sumber ? (clone $sumber)->ikk()->daerah()->count() : 0);
        $ikuSources = $sumber ? (clone $sumber)->iku()->daerah()
            ->with(['indikator.targets', 'indikator.realisasis'])->orderBy('baris')->get() : collect();
        $totalSumber = $sumber?->count() ?? 0;

        // Stats dari dokumen resmi RPJMD 2025–2030
        $stats = [
            'total_rpjmd' => $totalSumber ?: Indikator::aktif()->count(),
            'iku'         => $ikuSources->count() ?: Indikator::aktif()->ikuDaerah()->count(),
            'ikd'         => $jumlahIkd + $jumlahIkk,
            'ikk'         => $jumlahIkk,
            'lkpj'        => Lkpj::where('tahun', $tahun)->count(),
            'evaluasi'    => EvaluasiRenja::whereHas('periode', fn ($q) => $q->where('tahun', $tahun))->count(),
        ];

        // Ringkasan indikator RPJMD per lingkup
        $indicatorOverview = $totalSumber ? [
            'total'   => $stats['total_rpjmd'],
            'daerah'  => RpjmdIndicatorSource::whereNull('perangkat_daerah')->count(),
            'opd'     => RpjmdIndicatorSource::whereNotNull('perangkat_daerah')->count(),
        ] : [
            'total' => $stats['total_rpjmd'],
            'daerah' => Indikator::aktif()->lingkupDaerah()->count(),
            'opd' => Indikator::aktif()->lingkupOpd()->count(),
        ];

        // 12 IKU Daerah untuk sorotan utama kinerja RPJMD
        $macroHighlights = $ikuSources->isNotEmpty()
            ? $ikuSources->map(fn ($source) => $indicatorData->presentRpjmd($source, range(2023, 2030), $tahun))
            : Indikator::aktif()->ikuDaerah()
                ->with(['targets', 'realisasis', 'opd'])->orderBy('urutan')->get()
                ->map(fn ($item) => $indicatorData->present($item, range(2023, 2030), $tahun));

        // Progress pengisian: berapa sub kegiatan yg sudah punya realisasi TW berjalan
        $totalSub    = SubKegiatan::count();
        $quarterTotals = RealisasiTriwulanan::where('tahun', $tahun)
            ->selectRaw('triwulan, COUNT(*) as filled_count, SUM(realisasi_anggaran) as total_budget')
            ->groupBy('triwulan')->get()->keyBy('triwulan');
        $sudahIsiTw  = [];
        foreach ([1, 2, 3, 4] as $tw) {
            $sudahIsiTw[$tw] = (int) ($quarterTotals->get($tw)?->filled_count ?? 0);
        }

        // Grafik: total anggaran vs realisasi per triwulan (dalam juta)
        $chart = ['labels' => ['TW I', 'TW II', 'TW III', 'TW IV'], 'target' => [], 'realisasi' => []];
        $totalTarget = (float) TargetTahunan::where('tahun', $tahun)
            ->selectRaw('SUM(CASE WHEN pagu_perubahan > 0 THEN pagu_perubahan ELSE COALESCE(pagu_renja, 0) END) as total')->value('total');
        foreach ([1, 2, 3, 4] as $tw) {
            $chart['target'][]    = round($totalTarget / 1_000_000, 0);
            $chart['realisasi'][] = round((float) ($quarterTotals->get($tw)?->total_budget ?? 0) / 1_000_000, 0);
        }
        $rkpd = in_array($request->user()?->role, ['super_admin', 'admin_bappeda', 'verifikator', 'pimpinan'], true)
            ? ($planning ?? app(PlanningRegister::class))->district($tahun) : null;
        if ($rkpd && $rkpd['budget'] !== null) {
            $chart['target'] = array_fill(0, 4, round((float) $rkpd['budget'] / 1_000_000, 2));
            $chart['realisasi'] = array_values(array_map(fn ($amount) => $amount === null ? null : round((float) $amount / 1_000_000, 2), $rkpd['quarters']));
        }

        // Aktivitas terbaru
        $aktivitas = EvaluasiRenja::with(['subKegiatan', 'periode', 'creator'])
            ->latest()->limit(5)->get();

        // Kapan data kinerja tahun ini terakhir disentuh
        $terakhirDiperbarui = collect()
            ->push(RealisasiTriwulanan::where('tahun', $tahun)->max('updated_at'))
            ->push(EvaluasiRenja::whereHas('periode', fn ($q) => $q->where('tahun', $tahun))->max('updated_at'))
            ->filter()
            ->map(fn ($t) => \Illuminate\Support\Carbon::parse($t))
            ->sort()
            ->last();

        return view('dashboard', compact(
            'stats',
            'sudahIsiTw',
            'totalSub',
            'chart',
            'aktivitas',
            'tahun',
            'terakhirDiperbarui',
            'indicatorOverview',
            'macroHighlights',
            'rkpd'
        ));
    }
}
