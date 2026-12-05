<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\Opd;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IndicatorOpdMapping
{
    private const ALIASES = [
        'disdik' => 'Dinas Pendidikan',
        'dinkes' => 'Dinas Kesehatan',
        'putr' => 'Dinas Pekerjaan Umum dan Tata Ruang',
        'dinas pupr' => 'Dinas Pekerjaan Umum dan Tata Ruang',
        'dpkplh' => 'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup',
        'satpol pp' => 'Satuan Polisi Pamong Praja',
        'bpbd' => 'Badan Penanggulangan Bencana Daerah',
        'dinsos' => 'Dinas Sosial',
        'disnaker kum' => 'Dinas Ketenagakerjaan, Koperasi dan Usaha Kecil dan Menengah',
        'disdukcapil' => 'Dinas Kependudukan dan Pencatatan Sipil',
        'dinas pmd' => 'Dinas Pemberdayaan Masyarakat dan Desa',
        'dinas pppakb' => 'Dinas Pemberdayaan Perempuan, Perlindungan Anak dan Keluarga Berencana',
        'dishub' => 'Dinas Perhubungan',
        'diskominfo' => 'Dinas Komunikasi dan Informatika',
        'dpmptsp' => 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu',
        'distarsip' => 'Dinas Perpustakaan dan Arsip',
        'disparbudpora' => 'Dinas Pariwisata, Kebudayaan, Pemuda dan Olahraga',
        'dkpp' => 'Dinas Ketahanan Pangan, Pertanian dan Perikanan',
        'dinas dagperin' => 'Dinas Perdagangan dan Perindustrian',
        'sekda' => 'Sekretariat Daerah',
        'sekwan' => 'Sekretariat Dewan Perwakilan Rakyat Daerah',
        'bappelibangda' => 'Badan Perencanaan Pembangunan, Penelitian dan Pengembangan Daerah',
        'bappelitabangda' => 'Badan Perencanaan Pembangunan, Penelitian dan Pengembangan Daerah',
        'badan perencanaan pembangunan penelitian dan pengembangan' => 'Badan Perencanaan Pembangunan, Penelitian dan Pengembangan Daerah',
        'bpkpd' => 'Badan Pengelolaan Keuangan dan Pendapatan Daerah',
        'bkpsdm' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia',
        'inspektoorat daerah' => 'Inspektorat Daerah',
        'bakesbangpol' => 'Badan Kesatuan Bangsa dan Politik',
    ];

    public function __construct(private readonly IndicatorValueParser $parser) {}

    public static function nameKey(string $name): string
    {
        $key = IndicatorWorkbook::nameKey($name);
        $key = preg_replace('/^(?:kec|kecamatan) /', 'kantor kecamatan ', $key);

        return isset(self::ALIASES[$key]) ? IndicatorWorkbook::nameKey(self::ALIASES[$key]) : $key;
    }

    public function sync(string $version, bool $apply = true): array
    {
        $variants = DB::table('indikator_riwayat_impor')->where('versi', $version)
            ->whereIn('kelompok', [IndicatorWorkbook::BANK_SHEET, 'IKK', 'IKU PD'])->whereNotNull('indikator_id')->get()
            ->groupBy('indikator_id')->map(fn ($items) => $items->map(fn ($item) => json_decode($item->rincian, true, flags: JSON_THROW_ON_ERROR)));
        $pd = $variants->flatten(1)->where('sheet', 'IKU PD')->filter(fn ($row) => $row['opd_code'] && $row['opd']);
        $agencies = $pd->unique('opd_code')->keyBy(fn ($row) => self::nameKey($row['opd']));
        $bank = $variants->flatten(1)->where('sheet', IndicatorWorkbook::BANK_SHEET);
        $pdByIndicator = $pd->groupBy(fn ($row) => $this->metricKey($row));
        $bankCounts = $bank->countBy(fn ($row) => $this->metricKey($row));
        $master = Opd::whereNotNull('nama')->get();
        $masterByName = $master->groupBy(fn (Opd $item) => self::nameKey($item->nama));
        $masterByCode = $master->whereNotNull('kode')->keyBy('kode');
        $stats = ['opd_sumber' => $agencies->count(), 'opd_baru' => 0, 'iku_opd_terpetakan' => 0, 'bank_dari_keterangan' => 0, 'bank_dari_renstra' => 0, 'bank_belum_terpetakan' => 0];
        $opdIds = [];

        foreach ($agencies as $key => $agency) {
            $code = $agency['opd_code'];
            $sameName = $masterByName->get($key, collect());
            $exactName = $sameName->filter(fn (Opd $item) => IndicatorWorkbook::nameKey($item->nama) === IndicatorWorkbook::nameKey($agency['opd']));
            $opd = $masterByCode->get($code) ?? $exactName->firstWhere('kode', substr($code, 0, 4))
                ?? $exactName->first()
                ?? $sameName->first();
            if (! $opd && $sameName->isEmpty()) {
                $stats['opd_baru']++;
                $opd = $apply ? Opd::create(['kode' => $code, 'nama' => Str::squish($agency['opd'])]) : null;
            }
            $opdIds[$code] = $opd?->id;
        }

        $items = Indikator::aktif()->whereIn('id', $variants->keys())->get()->keyBy('id');
        foreach ($variants as $id => $rows) {
            $item = $items->get($id);
            if (! $item) {
                continue;
            }
            $primary = $rows->firstWhere('sheet', IndicatorWorkbook::BANK_SHEET);
            if ($primary) {
                [$agency, $method] = $this->bankAgency($primary, $rows->firstWhere('sheet', 'IKK'), $agencies, $pdByIndicator, $bankCounts);
                $stats[$method]++;
            } else {
                $agency = $rows->firstWhere('sheet', 'IKU PD');
                if (! $agency) {
                    continue;
                }
                $stats['iku_opd_terpetakan']++;
            }
            if ($apply) {
                $code = $agency['opd_code'] ?? null;
                $item->forceFill([
                    'opd_id' => $opdIds[$code] ?? null,
                    'kode_opd_sumber' => $code,
                    'nama_opd_sumber' => $agency ? Str::squish($agency['opd']) : null,
                ]);
                if ($item->isDirty()) {
                    $item->save();
                }
            }
        }

        return $stats;
    }

    private function bankAgency(array $primary, ?array $ikk, Collection $agencies, Collection $pdByIndicator, Collection $bankCounts): array
    {
        $notes = collect([$this->directNote($primary, 13), $ikk ? $this->directNote($ikk, 14) : null])->filter();
        $mapped = $notes->map(fn ($note) => $agencies->get(self::nameKey($note)))->filter()->unique('opd_code');
        if ($mapped->count() === 1) {
            return [$mapped->first(), 'bank_dari_keterangan'];
        }
        if ($notes->isEmpty()) {
            $key = $this->metricKey($primary);
            // XLOOKUP berdasarkan nama saja juga mengambil baris pertama untuk indikator berulang.
            $candidates = $pdByIndicator->get($key, collect());
            $matching = $candidates->filter(fn ($row) => $this->sameTargets($primary, $row))->unique('opd_code');
            if ($matching->count() === 1 && ($bankCounts[$key] === 1 || $candidates->pluck('opd_code')->unique()->count() > 1)) {
                return [$matching->first(), 'bank_dari_renstra'];
            }
        }

        return [null, 'bank_belum_terpetakan'];
    }

    private function directNote(array $row, int $column): ?string
    {
        return empty($row['formulas'][$column]) ? ($row['values'][$column] ?? null) : null;
    }

    private function metricKey(array $row): string
    {
        return $row['name_key'].'|'.$row['unit_key'];
    }

    private function sameTargets(array $primary, array $candidate): bool
    {
        $annualTargets = fn (array $row) => collect($row['observations'])->filter(fn ($point) => $point[0] === 'target' && $point[2] === 0)->pluck(3, 1);
        $targets = $annualTargets($primary);
        $other = $annualTargets($candidate)->intersectByKeys($targets);
        if ($other->count() < 3) {
            return false;
        }

        return $other->every(function ($value, $year) use ($targets) {
            $a = $this->parser->parse($value);
            $b = $this->parser->parse($targets[$year]);

            return $a['type'] === 'number' && $b['type'] === 'number' && abs($a['numeric'] - $b['numeric']) < 0.0001;
        });
    }
}
