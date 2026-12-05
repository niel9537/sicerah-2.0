<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Opd;
use App\Services\IndicatorPlanningAnalysis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanningAnalysisController extends Controller
{
    public function __invoke(Request $request, IndicatorPlanningAnalysis $analysis): View
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:IKD,IKU_DAERAH,IKU_OPD,IKK,MAKRO',
            'tahun' => 'nullable|integer|min:2020|max:2030', 'periode' => 'nullable|in:auto,0,1,2,3,4',
            'q' => 'nullable|string|max:255', 'kode_opd' => 'nullable|string|max:40',
        ]);
        $jenis = $filters['jenis'] ?? 'IKU_DAERAH';
        $tahun = (int) ($filters['tahun'] ?? min(now()->year, 2030));
        $periode = $filters['periode'] ?? 'auto';
        $query = Indikator::aktif();
        match ($jenis) {
            'IKD' => $query->katalogBankData(),
            'IKU_DAERAH' => $query->ikuDaerah(),
            'IKU_OPD' => $query->ikuOpd(),
            'IKK' => $query->ikk(),
            'MAKRO' => $query->makro(),
        };
        $punyaOpdSumber = Indikator::catalogReady();
        $opds = $punyaOpdSumber
            ? (clone $query)->whereNotNull('kode_opd_sumber')->select('kode_opd_sumber', 'nama_opd_sumber')
                ->distinct()->orderBy('nama_opd_sumber')->pluck('nama_opd_sumber', 'kode_opd_sumber')
            : Opd::whereIn('id', (clone $query)->select('opd_id'))->whereNotNull('kode')->orderBy('nama')->pluck('nama', 'kode');
        $items = $query->when($filters['q'] ?? '', fn ($q, $text) => $q->where('nama', 'like', '%'.$text.'%'))
            ->when($filters['kode_opd'] ?? '', fn ($q, $code) => $punyaOpdSumber
                ? $q->where('kode_opd_sumber', $code)
                : $q->whereHas('opd', fn ($unit) => $unit->where('kode', $code)))
            ->with(['opd', 'targets' => fn ($q) => $q->where('tahun', $tahun),
                'realisasis' => fn ($q) => $q->where('tahun', '<=', $tahun)])
            ->when($jenis === 'IKD', fn ($q) => $q->urutBankData())
            ->orderBy('urutan')->orderBy('id')->paginate(10)->withQueryString()
            ->through(fn ($indicator) => ['indicator' => $indicator, 'analysis' => $analysis->analyze($indicator, $tahun, $periode === 'auto' ? null : (int) $periode)]);

        return view('indikator.analisis', compact('items', 'filters', 'jenis', 'tahun', 'periode', 'opds'));
    }
}
