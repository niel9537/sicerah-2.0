<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Opd;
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
        $bagian = $jenis === 'IKK' ? 'IKK' : strtoupper((string) $request->input('bagian'));
        $bagian = in_array($jenis, ['IKD', 'IKK'], true) && in_array($bagian, ['IKD', 'IKK'], true) ? $bagian : '';

        $terpadu = Indikator::catalogReady();
        $sumber = ! $terpadu && RpjmdIndicatorSource::tersedia();
        $sumberDaerah = $sumber ? RpjmdIndicatorSource::query()
            ->where(fn ($query) => $query->where('jenis', '!=', 'IKU')->orWhereNull('perangkat_daerah'))
            ->selectRaw('jenis, COUNT(*) AS jumlah')->groupBy('jenis')->pluck('jumlah', 'jenis') : collect();
        $jenisSumber = $bagian ?: $jenis;
        $bank = Indikator::aktif()->katalogBankData();
        $lihatBank = in_array($jenis, ['IKD', 'IKK'], true);
        $pakaiBankLama = ! $sumberDaerah->has('IKD') && (clone $bank)->bankData()->exists();
        $pakaiSumber = $lingkup === 'opd'
            ? $sumber && RpjmdIndicatorSource::iku()->perangkatDaerah()->exists()
            : $sumberDaerah->has($jenisSumber);
        if ($lihatBank) {
            $pakaiSumber = ! $pakaiBankLama && ($bagian !== '' ? $pakaiSumber : $sumberDaerah->hasAny(['IKD', 'IKK']));
        }

        $sumberBank = $pakaiBankLama ? collect() : $sumberDaerah;
        $jumlahIkd = $sumberBank->get('IKD') ?? (clone $bank)->ikd()->count();
        $jumlahIkk = $sumberBank->get('IKK') ?? (clone $bank)->ikk()->count();
        $counts = [
            'IKD' => $terpadu ? $bank->count() : $jumlahIkd + $jumlahIkk,
            'IKD_ASPEK' => $jumlahIkd,
            'IKK' => $jumlahIkk,
            'IKU' => $sumberDaerah->get('IKU') ?? Indikator::aktif()->ikuDaerah()->count(),
            'MAKRO' => Indikator::aktif()->makro()->count(),
        ];

        if (! $pakaiSumber) {
            $jenis = $jenis === 'IKK' ? 'IKD' : $jenis;
            $daftar = Indikator::aktif()
                ->when($jenis === 'IKD', fn ($query) => $query->katalogBankData())
                ->when($jenis === 'IKU', fn ($query) => $query->ikuUntuk($lingkup ?? 'daerah'))
                ->when($jenis === 'MAKRO', fn ($query) => $query->makro())
                ->when($bagian, fn ($query) => $query->kategori($bagian));
            $aspekList = (clone $daftar)->whereNotNull('aspek')->distinct()->orderBy('aspek')->pluck('aspek');
            $opdList = $terpadu
                ? (clone $daftar)->whereNotNull('nama_opd_sumber')->distinct()->orderBy('nama_opd_sumber')->pluck('nama_opd_sumber')
                : Opd::whereIn('id', (clone $daftar)->select('opd_id'))->whereNotNull('nama')->distinct()->orderBy('nama')->pluck('nama');
            $results = $daftar->with(['opd', 'targets', 'realisasis'])
                ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
                ->when($aspek !== '', fn ($query) => $query->where('aspek', $aspek))
                ->when($opd !== '', fn ($query) => $terpadu
                    ? $query->where('nama_opd_sumber', $opd)
                    : $query->whereHas('opd', fn ($unit) => $unit->where('nama', $opd)))
                ->when($jenis === 'IKD', fn ($query) => $query->urutBankData())
                ->orderBy('urutan')->orderBy('nama')->orderBy('id');
            $present = fn (Indikator $item) => $indicatorData->present($item, $tahunRange, $tahun);
            $indikatorList = $jenis === 'IKD'
                ? $results->paginate(Indikator::BANK_DATA_PER_PAGE)->withQueryString()->through($present)
                : $results->get()->map($present);
            return view('indikator.publik', compact(
                'tahun', 'tahunRange', 'jenis', 'bagian', 'q', 'aspek', 'opd', 'lingkup',
                'indikatorList', 'aspekList', 'opdList', 'counts'
            ));
        }

        $jenis = $jenis === 'IKK' ? 'IKD' : $jenis;
        $daftar = RpjmdIndicatorSource::whereIn('jenis', $lihatBank && $bagian === '' ? ['IKD', 'IKK'] : [$jenisSumber])
            ->when($jenis === 'IKU', fn ($query) => $lingkup === 'opd' ? $query->perangkatDaerah() : $query->daerah());
        $aspekList = (clone $daftar)->whereNotNull('kelompok')->distinct()->orderBy('kelompok')->pluck('kelompok');
        $opdList = (clone $daftar)->whereNotNull('perangkat_daerah')->distinct()->orderBy('perangkat_daerah')->pluck('perangkat_daerah');

        $query = $daftar->with([
            'indikator.targets' => fn ($q) => $q->whereBetween('tahun', [2023, 2030]),
            'indikator.realisasis' => fn ($q) => $q->whereBetween('tahun', [2023, 2030]),
        ])->orderBy('file')->orderBy('baris');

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

        return view('indikator.publik', compact(
            'tahun', 'tahunRange', 'jenis', 'bagian', 'q', 'aspek', 'opd',
            'indikatorList', 'aspekList', 'opdList', 'counts', 'lingkup'
        ));
    }
}
