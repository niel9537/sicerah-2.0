<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\RpjmdIndicatorSource;
use App\Services\IndicatorDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicIndikatorController extends Controller
{
    public function opd(Request $request, IndicatorDataService $indicatorData): View
    {
        $request->merge(['jenis' => 'IKU', 'lingkup' => 'opd']);

        return $this->index($request, $indicatorData);
    }

    public function index(Request $request, IndicatorDataService $indicatorData): View
    {
        $tahunRange = range(2023, 2030);
        $tahun = (int) $request->integer('tahun', min(max((int) now()->year, 2024), 2030));
        if (!in_array($tahun, $tahunRange, true)) {
            $tahun = min(max((int) now()->year, 2024), 2030);
        }

        // Jenis: IKU, IKK, IKD (default IKD = Bank Data)
        $jenis = strtoupper((string) $request->input('jenis', 'IKD'));
        if (!in_array($jenis, ['IKU', 'IKK', 'IKD', 'MAKRO'], true)) {
            $jenis = 'IKD';
        }

        $q = trim((string) $request->input('q', ''));
        $aspek = trim((string) $request->input('aspek', ''));
        $opd = trim((string) $request->input('opd', ''));
        $lingkup = $jenis === 'IKU' && $request->input('lingkup') === 'opd' ? 'opd' : null;
        $bagian = '';

        if (Indikator::catalogReady()) {
            $bagian = $jenis === 'IKK' ? 'IKK' : strtoupper((string) $request->input('bagian'));
            $jenis = $jenis === 'IKK' ? 'IKD' : $jenis;
            $bagian = $jenis === 'IKD' && in_array($bagian, ['IKD', 'IKK'], true) ? $bagian : '';
            $daftar = Indikator::aktif()
                ->when($jenis === 'IKD', fn ($query) => $query->katalogBankData())
                ->when($jenis === 'IKU', fn ($query) => $query->ikuUntuk($lingkup ?? 'daerah'))
                ->when($jenis === 'MAKRO', fn ($query) => $query->makro())
                ->when($bagian, fn ($query) => $query->kategori($bagian));
            $aspekList = (clone $daftar)->whereNotNull('aspek')->distinct()->orderBy('aspek')->pluck('aspek');
            $opdList = (clone $daftar)->whereNotNull('nama_opd_sumber')->distinct()->orderBy('nama_opd_sumber')->pluck('nama_opd_sumber');
            $results = $daftar->with(['opd', 'targets', 'realisasis'])
                ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
                ->when($aspek !== '', fn ($query) => $query->where('aspek', $aspek))
                ->when($opd !== '', fn ($query) => $query->where('nama_opd_sumber', $opd))
                ->when($jenis === 'IKD', fn ($query) => $query->urutBankData())
                ->orderBy('urutan')->orderBy('nama')->orderBy('id');
            $present = fn (Indikator $item) => $indicatorData->present($item, $tahunRange, $tahun);
            $indikatorList = $jenis === 'IKD'
                ? $results->paginate(Indikator::BANK_DATA_PER_PAGE)->withQueryString()->through($present)
                : $results->get()->map($present);
            $bank = Indikator::aktif()->katalogBankData();
            $counts = [
                'IKD' => $bank->count(),
                'IKD_ASPEK' => (clone $bank)->ikd()->count(),
                'IKK' => (clone $bank)->ikk()->count(),
                'IKU' => Indikator::aktif()->ikuDaerah()->count(),
                'MAKRO' => Indikator::aktif()->makro()->count(),
            ];

            return view('indikator.publik', compact(
                'tahun', 'tahunRange', 'jenis', 'bagian', 'q', 'aspek', 'opd', 'lingkup',
                'indikatorList', 'aspekList', 'opdList', 'counts'
            ));
        }

        // Ambil sources berdasarkan jenis
        $query = RpjmdIndicatorSource::with([
            'indikator.realisasis' => fn($q) => $q->whereBetween('tahun', [2024, 2030]),
        ])->orderBy('file')->orderBy('baris');

        if ($jenis === 'IKU') {
            $query->where('jenis', 'IKU');
        } elseif ($jenis === 'IKK') {
            $query->where('jenis', 'IKK');
        } else {
            // IKD = Bank Data
            $query->where('jenis', 'IKD');
        }

        if ($q) {
            $query->where('nama', 'like', "%{$q}%");
        }
        if ($aspek) {
            $query->where('kelompok', $aspek);
        }
        if ($opd) {
            $query->where('perangkat_daerah', 'like', "%{$opd}%");
        }

        $present = fn (RpjmdIndicatorSource $source) => $indicatorData->presentRpjmd($source, $tahunRange, $tahun);
        $indikatorList = in_array($jenis, ['IKD', 'IKK'], true)
            ? $query->orderBy('id')->paginate(Indikator::BANK_DATA_PER_PAGE)->withQueryString()->through($present)
            : $query->get()->map($present);

        // Daftar filter unik
        $aspekList = RpjmdIndicatorSource::where('jenis', $jenis)
            ->whereNotNull('kelompok')
            ->distinct()
            ->orderBy('kelompok')
            ->pluck('kelompok');

        $opdList = RpjmdIndicatorSource::where('jenis', $jenis)
            ->whereNotNull('perangkat_daerah')
            ->distinct()
            ->orderBy('perangkat_daerah')
            ->pluck('perangkat_daerah');

        // Counts per jenis untuk tab
        $counts = [
            'IKD' => RpjmdIndicatorSource::where('jenis', 'IKD')->count(),
            'IKU' => RpjmdIndicatorSource::where('jenis', 'IKU')->count(),
            'IKK' => RpjmdIndicatorSource::where('jenis', 'IKK')->count(),
            'MAKRO' => 0,
        ];

        return view('indikator.publik', compact(
            'tahun', 'tahunRange', 'jenis', 'bagian', 'q', 'aspek', 'opd',
            'indikatorList', 'aspekList', 'opdList', 'counts', 'lingkup'
        ));
    }
}
