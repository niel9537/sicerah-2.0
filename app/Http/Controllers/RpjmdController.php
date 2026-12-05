<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\RpjmdIndicatorSource;
use App\Services\IndicatorDataService;
use Illuminate\Http\Request;

class RpjmdController extends Controller
{
    public function index(Request $request, IndicatorDataService $data)
    {
        $filters = $request->validate([
            'jenis' => 'nullable|in:IKD,IKK,IKU,MAKRO', 'q' => 'nullable|string|max:255',
            'perangkat_daerah' => 'nullable|string|max:255', 'lingkup' => 'nullable|in:daerah,opd',
        ]);
        $jenis = $filters['jenis'] ?? '';
        $bank = in_array($jenis, ['IKD', 'IKK'], true);
        if (Indikator::catalogReady()) {
            if ($jenis === 'IKU') {
                $filters['lingkup'] ??= 'daerah';
            }
            $scope = Indikator::aktif()
                ->when($jenis === 'IKD', fn ($query) => $query->katalogBankData())
                ->when($jenis === 'IKU', fn ($query) => $query->ikuUntuk($filters['lingkup']))
                ->when(! in_array($jenis, ['IKD', 'IKU'], true), fn ($query) => $query->kategori($jenis))
                ->when($jenis !== 'IKU' && !empty($filters['lingkup']), fn ($query) => $query->where('lingkup', $filters['lingkup']));
            $items = (clone $scope)
                ->with(['targets', 'realisasis', 'opd'])
                ->when($filters['q'] ?? null, fn ($query, $value) => $query->where('nama', 'like', "%{$value}%"))
                ->when($filters['perangkat_daerah'] ?? null, fn ($query, $value) => $query->where('nama_opd_sumber', $value))
                ->when($bank, fn ($query) => $query->urutBankData())
                ->orderBy('urutan')->orderBy('nama')->orderBy('id')
                ->paginate($bank ? Indikator::BANK_DATA_PER_PAGE : 20)->withQueryString()
                ->through(fn (Indikator $item) => (object) [
                    'jenis' => $item->kategori_utama, 'nama' => $item->nama, 'satuan' => $item->satuan,
                    'arah' => $item->arah, 'kelompok' => $item->aspek, 'perangkat_daerah' => $item->perangkat_daerah,
                    'indikator_id' => $item->id, 'baseline_2024' => $data->latest($item->realisasis, 2024)?->realisasi,
                    'targets' => $item->targets->where('triwulan', 0)->pluck('target', 'tahun')->all(),
                    'dokumen' => $item->sumber_data === 'RENSTRA' ? 'RENSTRA' : 'RPJMD',
                    'keterangan' => null,
                ]);
            $opds = $jenis === 'IKU' && ($filters['lingkup'] ?? '') === 'daerah' ? collect() : $scope
                ->whereNotNull('nama_opd_sumber')->distinct()->orderBy('nama_opd_sumber')->pluck('nama_opd_sumber');

            return view('rpjmd.index', compact('items', 'opds', 'filters'));
        }
        $items = RpjmdIndicatorSource::with('indikator')
            ->when($filters['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('nama', 'like', "%{$v}%"))
            ->when($filters['perangkat_daerah'] ?? null, fn ($q, $v) => $q->where('perangkat_daerah', $v))
            ->when(($filters['lingkup'] ?? '') === 'daerah', fn ($q) => $q->whereNull('perangkat_daerah'))
            ->when(($filters['lingkup'] ?? '') === 'opd', fn ($q) => $q->whereNotNull('perangkat_daerah'))
            ->orderBy('file')->orderBy('baris')->orderBy('id')
            ->paginate($bank ? Indikator::BANK_DATA_PER_PAGE : 5)->withQueryString();
        $opds = RpjmdIndicatorSource::whereNotNull('perangkat_daerah')->distinct()->orderBy('perangkat_daerah')->pluck('perangkat_daerah');
        return view('rpjmd.index', compact('items', 'opds', 'filters'));
    }
}
