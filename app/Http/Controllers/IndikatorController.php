<?php

namespace App\Http\Controllers;

use App\Http\Requests\Indikator\StoreIndikatorRequest;
use App\Http\Requests\Indikator\UpdateIndikatorRequest;
use App\Models\Indikator;
use App\Models\IndikatorRealisasi;
use App\Models\IndikatorTarget;
use App\Models\Opd;
use App\Models\SasaranRpjmd;
use App\Models\Urusan;
use App\Services\IndicatorDataService;
use App\Services\IndicatorOpdMapping;
use App\Services\IndicatorWorkbook;
use App\Traits\HasFlashMessage;
use App\Traits\LogsAudit;
use App\Traits\ParsesAngkaFleksibel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IndikatorController extends Controller
{
    use HasFlashMessage, LogsAudit, ParsesAngkaFleksibel;

    public function index(Request $request): View
    {
        $jenis = strtoupper((string) $request->input('jenis', 'IKD'));
        if (! in_array($jenis, ['IKD', 'IKU', 'MAKRO', 'IKK'], true)) {
            $jenis = 'IKD';
        }
        $bagian = $jenis === 'IKK' ? 'IKK' : strtoupper((string) $request->input('bagian'));
        $jenis = $jenis === 'IKK' ? 'IKD' : $jenis;
        $bagian = $jenis === 'IKD' && in_array($bagian, ['IKD', 'IKK'], true) ? $bagian : '';
        $lingkupIku = $jenis === 'IKU' ? ($request->input('lingkup') === 'opd' ? 'opd' : 'daerah') : null;
        $q     = trim((string) $request->input('q'));
        $opdId = $request->integer('opd_id') ?: null;
        $kodeOpd = trim((string) $request->input('kode_opd'));
        $aspek = trim((string) $request->input('aspek'));
        $arsipTersedia = Schema::hasColumn('indikator', 'diarsipkan');
        $arsip = $arsipTersedia && $request->boolean('arsip');
        $lingkupIku = $arsip ? null : $lingkupIku;
        $bank = ! $arsip && $jenis === 'IKD';
        $scope = fn () => $arsip ? Indikator::where('diarsipkan', true) : Indikator::aktif()
            ->when($bank, fn ($query) => $query->katalogBankData())
            ->when($lingkupIku, fn ($query) => $query->ikuUntuk($lingkupIku))
            ->when(! $bank && ! $lingkupIku, fn ($query) => $query->kategori($jenis));
        $bankCounts = $bank ? [
            '' => $scope()->count(),
            'IKD' => $scope()->ikd()->count(),
            'IKK' => $scope()->ikk()->count(),
        ] : [];
        $section = fn () => $scope()->when($bagian && ! $arsip, fn ($query) => $query->kategori($bagian));
        $opdKatalog = $arsipTersedia && ! $arsip && $lingkupIku !== 'daerah' ? $section()->whereNotNull('kode_opd_sumber')
            ->select('nama_opd_sumber', 'kode_opd_sumber')->distinct()->orderBy('nama_opd_sumber')
            ->pluck('nama_opd_sumber', 'kode_opd_sumber')->map(fn ($nama) => Str::squish((string) $nama))->filter() : collect();
        $opdGroups = Opd::whereNotNull('nama')->orderBy('nama')->get()->filter(fn ($item) => filled($item->nama))
            ->groupBy(fn ($item) => IndicatorOpdMapping::nameKey($item->nama));
        $opdList = $opdGroups->map(fn ($group, $key) => $group->sortBy(fn ($item) => [
            IndicatorWorkbook::nameKey($item->nama) !== $key, blank($item->kode), $item->id,
        ])->first())->sortBy('nama')->values();
        $legacyOpds = $opdId ? $opdGroups->first(fn ($group) => $group->contains('id', $opdId))?->pluck('id')->all() ?? [$opdId] : [];
        if (! $kodeOpd && $legacyOpds && $opdKatalog->isNotEmpty()) {
            $codes = $section()->whereIn('opd_id', $legacyOpds)->whereNotNull('kode_opd_sumber')->distinct()->pluck('kode_opd_sumber');
            $kodeOpd = $codes->count() === 1 ? $codes->first() : '';
        }
        $filterOpdMaster = $lingkupIku !== 'daerah' && $opdKatalog->isEmpty() && $section()->whereNotNull('opd_id')->exists();

        $items = $section()
            ->with(['opd', 'urusan', 'sasaranRpjmd'])
            ->when($q, fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->when(! $kodeOpd && $legacyOpds && $lingkupIku !== 'daerah', fn ($query) => $query->whereIn('opd_id', $legacyOpds))
            ->when($kodeOpd && $arsipTersedia && $lingkupIku !== 'daerah', fn ($query) => $bank && $kodeOpd === 'belum_terpetakan'
                ? $query->whereNull('kode_opd_sumber')->whereNull('opd_id')
                : $query->where('kode_opd_sumber', $kodeOpd))
            ->when($aspek, fn ($query) => $query->where('aspek', $aspek))
            ->when($bank, fn ($query) => $query->urutBankData())
            ->orderByRaw('CASE WHEN urutan IS NULL THEN 1 ELSE 0 END')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate($bank ? Indikator::BANK_DATA_PER_PAGE : 20)
            ->withQueryString();

        $urusanList  = Urusan::orderBy('nama')->get();
        $sasaranList = SasaranRpjmd::orderBy('nama')->get();
        $aspekList = $section()->whereNotNull('aspek')->distinct()->orderBy('aspek')->pluck('aspek');

        return view('indikator.index', compact('items', 'jenis', 'bagian', 'bank', 'bankCounts', 'lingkupIku', 'q', 'kodeOpd', 'opdKatalog', 'filterOpdMaster', 'legacyOpds', 'aspek', 'opdList', 'urusanList', 'sasaranList', 'aspekList', 'arsip', 'arsipTersedia'));
    }

    public function store(StoreIndikatorRequest $request): RedirectResponse
    {
        $validated = $this->dataMaster($request->validated());
        $catalog = Indikator::catalogReady() ? $this->identitasManual($validated) : [];
        $indikator = (new Indikator($validated))->forceFill($catalog);
        $indikator->save();
        $this->logAudit('create', $indikator);

        return $this->redirectSuccess('indikator.index', 'Indikator berhasil ditambahkan.', ['jenis' => $indikator->kategori_utama, 'lingkup' => $indikator->lingkup]);
    }

    public function update(UpdateIndikatorRequest $request, Indikator $indikator): RedirectResponse
    {
        abort_if($indikator->diarsipkan, 409, 'Indikator ini tersimpan sebagai arsip.');
        $dataLama = $indikator->getOriginal();
        $validated = $this->dataMaster($request->validated());
        if ($indikator->baris_bank_rpjmd) {
            $validated['jenis'] = $indikator->jenis;
            unset($validated['aspek'], $validated['opd_id'], $validated['sumber_data']);
        } elseif (Indikator::catalogReady()) {
            $indikator->forceFill($this->identitasManual($validated, $indikator));
        }
        $indikator->fill($validated)->save();
        $this->logAudit('update', $indikator, $dataLama);

        return $this->redirectSuccess('indikator.index', 'Indikator berhasil diperbarui.', ['jenis' => $indikator->kategori_utama, 'lingkup' => $indikator->lingkup]);
    }

    private function dataMaster(array $data): array
    {
        if ($data['jenis'] === 'MAKRO') {
            $data['jenis'] = null;
            $data['is_makro'] = true;
        }

        return $data;
    }

    private function identitasManual(array $validated, ?Indikator $indicator = null): array
    {
        $opd = empty($validated['opd_id']) ? null : Opd::find($validated['opd_id']);
        $opdLama = $indicator && $indicator->opd_id === $opd?->id && $indicator->kode_opd_sumber;
        $opdCode = $opdLama ? $indicator->kode_opd_sumber : ($opd
            ? (Indikator::aktif()->where('opd_id', $opd->id)->whereNotNull('kode_opd_sumber')->value('kode_opd_sumber') ?: $opd->kode)
            : null);
        $name = IndicatorWorkbook::nameKey($validated['nama']);
        $unit = IndicatorWorkbook::unitKey($name, $validated['satuan'] ?? null);
        $key = hash('sha256', json_encode(['manual', $validated['jenis'] ?? 'MAKRO', $name, $unit, $opdCode ?? $opd?->id], JSON_THROW_ON_ERROR));
        if (Indikator::where('identitas_katalog', $key)->whereKeyNot($indicator?->id ?? 0)->exists()) {
            throw ValidationException::withMessages(['nama' => 'Indikator dengan nama, satuan, dan lingkup ini sudah tersedia.']);
        }

        return [
            'identitas_katalog' => $key, 'lingkup' => ($opdCode || $opd) ? 'opd' : 'daerah',
            'kode_opd_sumber' => $opdCode, 'nama_opd_sumber' => $opdLama ? $indicator->nama_opd_sumber : $opd?->nama,
        ];
    }

    public function destroy(Indikator $indikator): RedirectResponse
    {
        if ($indikator->diarsipkan || $indikator->identitas_katalog || $indikator->targets()->exists() || $indikator->realisasis()->exists()) {
            return $this->flashError('Indikator tidak dapat dihapus karena sudah memiliki target/realisasi.');
        }

        $jenis    = $indikator->jenis;
        $dataLama = $indikator->getOriginal();
        $indikator->delete();
        $this->logAudit('delete', $indikator, $dataLama);

        return $this->redirectSuccess('indikator.index', 'Indikator berhasil dihapus.', ['jenis' => $jenis]);
    }

    /**
     * Halaman kelola capaian: tabel input target & realisasi triwulanan
     * untuk rentang 2020 s/d tahun berjalan, plus grafik tren capaian tahunan.
     */
    public function kelola(Request $request, Indikator $indikator, IndicatorDataService $data): View|RedirectResponse
    {
        if ($indikator->diarsipkan && $indikator->indikator_induk_id && ! $request->boolean('arsip')) {
            return redirect()->route('indikator.kelola', $indikator->indikator_induk_id);
        }
        $tahunMulai   = 2020;
        $tahunAkhir   = max(2030, (int) now()->year);
        $rentangTahun = range($tahunMulai, $tahunAkhir);

        $indikator->load(['opd', 'targets', 'realisasis']);
        $targets = $indikator->targets->groupBy('tahun');
        $realisasis = $indikator->realisasis->groupBy('tahun');
        $points = collect($data->present($indikator, $rentangTahun, (int) now()->year)['points'])->keyBy('year');
        $dukunganTargetTw = IndikatorTarget::periode() !== [];

        // Susun struktur baris per tahun, sekaligus kumpulkan kapan tiap baris
        // (target + realisasi 4 triwulan tahun itu) terakhir disentuh, supaya
        // halaman ini bisa menjawab "data ini kapan terakhir diperbarui?".
        $baris = [];
        $semuaTimestamp = collect([$indikator->updated_at]);

        foreach ($rentangTahun as $tahun) {
            $targetPerTw = $targets->get($tahun, collect())->keyBy(fn ($r) => (int) $r->triwulan);
            $realisasiPerTw = $realisasis->get($tahun, collect())->whereNotNull('triwulan')->keyBy('triwulan');

            $timestampBaris = $targetPerTw->map(fn ($r) => $r->updated_at)
                ->merge($realisasiPerTw->map(fn ($r) => $r?->updated_at))
                ->filter();

            $semuaTimestamp = $semuaTimestamp->merge($timestampBaris);

            $baris[$tahun] = [
                'target'     => $targetPerTw,
                'realisasi'  => $realisasiPerTw,
                'updated_at' => $timestampBaris->sort()->last(),
            ];
        }

        // Kapan data indikator ini (di baris manapun) terakhir diubah — dipakai
        // untuk badge ringkasan di bagian atas halaman.
        $terakhirDiperbarui = $semuaTimestamp->filter()->sort()->last();

        // Data grafik: rata-rata capaian tahunan (realisasi terakhir yang tercatat ÷ target × 100).
        // Target & realisasi disimpan sebagai teks bebas (kolomnya varchar), jadi isinya bisa saja
        // bukan angka ("N/A", "-", salah ketik, dst). Nilai seperti itu TIDAK dipaksa jadi 0 —
        // dibiarkan null supaya grafik menampilkan celah (titik dilewati), bukan angka palsu.
        // $adaDataGrafik   : apakah ada minimal satu titik numerik untuk ditampilkan sama sekali.
        // $adaNilaiDilewati: apakah ada nilai terisi tapi bukan angka, sehingga dilewati grafik
        //                    (dipakai untuk menampilkan catatan kecil ke pengguna).
        $grafikCapaian    = [];
        $grafikRealisasi  = [];
        $grafikTarget     = [];
        $adaDataGrafik    = false;
        $adaNilaiDilewati = false;

        foreach ($rentangTahun as $tahun) {
            $targetRaw = $points[$tahun]['target_raw'];
            $targetVal = $this->angkaAtauNull($targetRaw);
            if (filled($targetRaw) && $targetVal === null) {
                $adaNilaiDilewati = true;
            }

            $realisasiRaw = $points[$tahun]['actual_raw'];
            $realisasiVal = $this->angkaAtauNull($realisasiRaw);
            if (filled($realisasiRaw) && $realisasiVal === null) {
                $adaNilaiDilewati = true;
            }

            $grafikTarget[$tahun]    = $targetVal;
            $grafikRealisasi[$tahun] = $realisasiVal;
            $grafikCapaian[$tahun]   = ($targetVal !== null && $targetVal > 0 && $realisasiVal !== null)
                ? round($realisasiVal / $targetVal * 100, 2)
                : null;

            if ($targetVal !== null || $realisasiVal !== null) {
                $adaDataGrafik = true;
            }
        }

        return view('indikator.kelola', compact(
            'indikator', 'baris', 'rentangTahun',
            'grafikCapaian', 'grafikRealisasi', 'grafikTarget',
            'adaDataGrafik', 'adaNilaiDilewati',
            'terakhirDiperbarui', 'dukunganTargetTw', 'points'
        ));
    }

    public function simpanTarget(Request $request, Indikator $indikator, int $tahun, int $triwulan = 0): RedirectResponse
    {
        abort_if($indikator->diarsipkan, 409, 'Indikator ini tersimpan sebagai arsip.');
        abort_if($triwulan && IndikatorTarget::periode() === [], 409, 'Migrasi target triwulanan belum dijalankan.');
        $data = $request->validate([
            'target' => 'nullable|string|max:100',
        ]);

        $identity = ['indikator_id' => $indikator->id, 'tahun' => $tahun] + IndikatorTarget::periode($triwulan);
        if (! filled($data['target'] ?? null)) {
            IndikatorTarget::where($identity)->delete();
        } else {
            IndikatorTarget::updateOrCreate($identity, ['target' => $data['target']]);
        }
        $periode = $triwulan ? 'TW '.['I', 'II', 'III', 'IV'][$triwulan - 1] : 'tahunan';

        return $this->redirectSuccess(
            'indikator.kelola',
            "Target {$periode} {$tahun} berhasil disimpan.",
            ['indikator' => $indikator->id]
        );
    }

    public function simpanRealisasi(Request $request, Indikator $indikator, int $tahun, int $triwulan): RedirectResponse
    {
        abort_if($indikator->diarsipkan, 409, 'Indikator ini tersimpan sebagai arsip.');
        $data = $request->validate([
            'realisasi' => 'nullable|string|max:100',
            'status'    => 'nullable|in:draft,diajukan,diverifikasi,ditolak',
        ]);

        // Kalau realisasi dikosongkan → hapus record
        if (! filled($data['realisasi'] ?? null)) {
            IndikatorRealisasi::where('indikator_id', $indikator->id)
                ->where('tahun', $tahun)
                ->where('triwulan', $triwulan)
                ->delete();
        } else {
            IndikatorRealisasi::updateOrCreate(
                ['indikator_id' => $indikator->id, 'tahun' => $tahun, 'triwulan' => $triwulan],
                [
                    'realisasi' => $data['realisasi'],
                    'status'    => $data['status'] ?? 'draft',
                ]
            );
        }

        return $this->redirectSuccess(
            'indikator.kelola',
            'Realisasi '.app(IndicatorDataService::class)->periodLabel($triwulan)." {$tahun} berhasil disimpan.",
            ['indikator' => $indikator->id]
        );
    }
}
