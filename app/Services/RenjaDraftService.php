<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\Opd;
use Illuminate\Support\Facades\DB;

class RenjaDraftService
{
    public function __construct(private IndicatorDataService $indicators, private OpdDirectory $directory) {}

    public function build(Opd $opd, int $year, bool $blank = false): array
    {
        $sections = [];
        foreach (config('renja.sections') as $key => [$chapter, $title, $guidance]) {
            $sections[$key] = ['text' => '', 'tables' => []];
        }
        $name = $opd->nama;
        $opdIds = $this->directory->idsFor($opd);
        $past = $year - 2;
        $current = $year - 1;
        $sections['1.1']['text'] = "Rencana Kerja (Renja) {$name} Kabupaten Nias Barat Tahun {$year} merupakan dokumen perencanaan tahunan sebagai pedoman penyelenggaraan program, kegiatan, dan subkegiatan sesuai tugas dan fungsi perangkat daerah.\n\nPenyusunan Renja Tahun {$year} berpedoman pada Renstra Perangkat Daerah Tahun 2025–2029 untuk menjamin keterkaitan program, kegiatan, lokasi, kelompok sasaran, serta prakiraan maju dengan arah kebijakan, tujuan dan sasaran Renstra. Penyusunan juga memperhatikan evaluasi pelaksanaan Renja Tahun {$past} dan Tahun {$current} sebagai dasar penelaahan pencapaian target, realisasi anggaran, serta kendala pelaksanaan.\n\nHasil evaluasi digunakan untuk merumuskan kegiatan alternatif dan kegiatan baru berdasarkan kebutuhan aktual serta optimalisasi pencapaian sasaran Renstra. RKPD menjabarkan RPJMD secara tahunan; Renja menjabarkan Renstra dan RKPD pada tingkat perangkat daerah serta menjadi dasar penyusunan RKA dan DPA.";
        $reference = json_decode(file_get_contents(resource_path('data/renja-verification.json')), true, 64, JSON_THROW_ON_ERROR);
        $sections['1.2']['text'] = collect(range(11, 22))->map(function ($row) use ($reference) {
            $values = $reference['rows'][$row];
            return end($values);
        })->implode("\n\n");
        $sections['1.3']['text'] = "Maksud penyusunan Renja {$name} Tahun {$year} adalah menyediakan pedoman operasional penyelenggaraan program, kegiatan dan subkegiatan yang konsisten antara perencanaan, penganggaran, pelaksanaan, pengendalian dan evaluasi.\n\nTujuan penyusunan meliputi penjabaran RKPD Kabupaten Nias Barat Tahun {$year}, konsistensi indikator serta kebutuhan pendanaan dengan Renstra, dan pelaksanaan pembangunan yang terarah, efektif, efisien dan terukur.";
        $sections['1.4']['text'] = collect(config('renja.chapters'))->map(fn ($title, $number) => "BAB {$number}: {$title}.")->implode("\n\n");
        $sections['1.1']['tables'][] = $this->table('Hubungan Antar Dokumen Perencanaan', ['Dokumen', 'Hubungan', 'Penerapan pada Renja'], [
            ['RPJMD', 'Arah pembangunan jangka menengah daerah', 'Menjadi acuan sasaran dan prioritas daerah'],
            ['Renstra Perangkat Daerah', 'Tujuan, sasaran dan program perangkat daerah', 'Dijabarkan ke target dan rencana tahunan'],
            ['RKPD', 'Prioritas pembangunan tahunan daerah', 'Diselaraskan dengan rencana program dan pendanaan'],
            ['RKA / DPA', 'Dokumen penganggaran dan pelaksanaan', 'Disusun dengan memperhatikan Renja yang ditetapkan'],
        ]);
        $sections['2.1']['text'] = "Evaluasi kinerja {$name} Tahun {$past} menyajikan target, realisasi, periode pelaporan dan capaian indikator. Nilai yang belum tersedia tidak dianggap nol. Faktor pendukung, penghambat dan tindak lanjut perlu dilengkapi berdasarkan hasil evaluasi perangkat daerah.";
        $sections['2.2']['text'] = "Bagian ini diisi untuk perangkat daerah pengampu pelayanan dasar. Jika tidak mengampu SPM, jelaskan ketidakberlakuan sesuai tugas dan fungsi perangkat daerah.";
        $sections['3.1']['text'] = "Tujuan, sasaran dan indikator Renja {$name} Tahun {$year} mengacu pada Renstra Perangkat Daerah Tahun 2025–2029. Penetapan target mempertimbangkan hasil evaluasi Tahun {$past} dan perkembangan Tahun {$current}.";
        $sections['4.1']['text'] = "Rencana kerja dan pendanaan {$name} Tahun {$year} disajikan dalam tabel berikut. Pagu dari register Renstra merupakan pagu indikatif, bukan penetapan SIPD RI. Konfirmasikan rencana, lokasi, sumber dana dan kelompok sasaran dengan dokumen Renja/SIPD RI Tahun {$year}. Data kosong perlu dilengkapi oleh perangkat daerah.";
        $sections['5.1']['text'] = "Target IKU Tahun {$year} mengacu pada Renstra dan hasil evaluasi. Tinjau kembali target yang telah terlampaui serta jelaskan faktor pendukung, penghambat dan langkah strategis tanpa mengubah nilai sumber secara otomatis.";
        $sections['5.2']['text'] = "Target IKK Tahun {$year} diselaraskan dengan indikator Renstra dan hasil evaluasi. Lengkapi metode, penanggung jawab dan tindak lanjut untuk setiap indikator.";
        $sections['6.1']['text'] = "Pelaksanaan Renja memperhatikan konsistensi dengan RKPD dan Renstra, ketersediaan pendanaan, serta hasil evaluasi perangkat daerah.";
        $sections['6.2']['text'] = "Pelaksanaan program dan kegiatan mengacu pada dokumen anggaran yang ditetapkan. Pemantauan dan evaluasi dilaksanakan secara berkala dengan bukti pendukung yang dapat ditelusuri.";
        $sections['6.3']['text'] = "Perangkat daerah menetapkan penanggung jawab, jadwal pemantauan dan langkah perbaikan atas kendala pelaksanaan serta melaporkan hasilnya sesuai mekanisme yang berlaku.";

        $records = $blank ? collect() : Indikator::aktif()->whereIn('opd_id', $opdIds)
            ->with(['targets', 'realisasis', 'opd'])->orderBy('nama')->get();
        $presented = $records->map(fn ($item) => $this->indicators->present($item, [$past, $current, $year], $past));
        $evaluations = [];
        foreach (['IKU' => 'is_iku', 'IKK' => 'is_ikk'] as $category => $flag) {
            $items = $presented->where($flag, true)->values();
            $rows = $items->map(function ($item) use (&$evaluations) {
                $point = $item['selected'];
                $ratio = $this->achievement($point, $item['arah']);
                if ($ratio !== null) $evaluations[] = ['name' => $item['nama'], 'ratio' => $ratio];
                return [$item['nama'], $item['satuan'] ?? '', $point['target_raw'] ?? '', $point['actual_raw'] ?? '', $point['actual_period'] ?? '', $ratio === null ? '' : number_format($ratio, 2, ',', '.').'%', ''];
            })->all();
            $sections['2.1']['tables'][] = $this->table("Capaian {$category} Tahun {$past}", ['Indikator', 'Satuan', 'Target', 'Realisasi', 'Periode', 'Capaian', 'Analisis / sumber'], $rows);
            foreach ($items as $item) {
                $point = $item['selected'];
                if (($point['target_raw'] ?? null) === null && ($point['actual_raw'] ?? null) === null) continue;
                $ratio = $this->achievement($point, $item['arah']);
                $sections['2.1']['text'] .= "\n\n{$category} {$item['nama']}: target ".($point['target_raw'] ?? 'belum tersedia').', realisasi '.($point['actual_raw'] ?? 'belum tersedia').' '.($item['satuan'] ?? '').' ('.($point['actual_period'] ?? 'periode belum tersedia').'). '
                    .($ratio === null ? 'Persentase capaian belum dihitung; periksa kelengkapan angka, arah indikator dan periode pelaporan.' : 'Capaian terhadap target sebesar '.number_format($ratio, 2, ',', '.').'%. '.($ratio < 100 ? 'Target belum tercapai; identifikasi penyebab dan langkah perbaikan.' : 'Target tercapai; telaah faktor pendukung dan keberlanjutan hasil.'));
            }
            $sections[$category === 'IKU' ? '5.1' : '5.2']['tables'][] = $this->table("Target {$category} Tahun {$year}", ['Indikator', 'Arah', 'Satuan', "Realisasi {$past}", "Target {$current}", "Target {$year}", 'Keterangan'], $items->map(function ($item) use ($year, $current) {
                $points = collect($item['points'])->keyBy('year');
                return [$item['nama'], $item['arah'] ?? '', $item['satuan'] ?? '', $item['selected']['actual_raw'] ?? '', $points[$current]['target_raw'] ?? '', $points[$year]['target_raw'] ?? '', ''];
            })->all());
        }
        if ($evaluations) {
            $below = collect($evaluations)->where('ratio', '<', 100)->pluck('name');
            $sections['2.3']['text'] = $below->isEmpty()
                ? 'Indikator dengan data tahunan lengkap dan arah positif/negatif yang dikenali mencapai target. Identifikasi isu strategis tetap memerlukan analisis kondisi aktual.'
                : 'Indikator berikut belum mencapai target berdasarkan data tahunan dan arah indikator yang tercatat: '.$below->implode('; ').'. Lengkapi penyebab, dampak dan tindak lanjut berdasarkan hasil evaluasi; penyebab tidak dapat disimpulkan hanya dari angka capaian.';
        }
        $sections['2.2']['tables'][] = $this->table('Capaian SPM', ['Jenis pelayanan', 'Indikator', 'Satuan', '2023', '2024', '2025', 'Sumber / ketidakberlakuan']);
        $sections['2.4']['tables'][] = $this->table('Telaah Pokok Pikiran DPRD', ['Usulan', 'Lokasi', 'Program / kegiatan', 'Tindak lanjut']);
        $sections['2.5']['tables'][] = $this->table('Inovasi Bidang Urusan', ['Nama inovasi', 'Tahun', 'Permasalahan', 'Manfaat', 'Status / rencana']);
        $goals = $blank ? collect() : \App\Models\TujuanPd::whereIn('opd_id', $opdIds)->with('sasaranPds')->get();
        $goalRows = $goals->flatMap(fn ($goal) => $goal->sasaranPds->isEmpty()
            ? [[$goal->nama, '', '', '', '', '']]
            : $goal->sasaranPds->map(fn ($target) => [$goal->nama, $target->nama, '', '', '', ''])->all())->all();
        $sections['3.1']['tables'][] = $this->table('Tujuan dan Sasaran', ['Tujuan', 'Sasaran', 'Indikator', "Capaian {$past}", "Target {$current}", "Target {$year}"], $goalRows);
        $sections['4.1']['tables'][] = $this->table('Rencana Kerja dan Pendanaan', ['Kode', 'Program / kegiatan / subkegiatan', 'Indikator / satuan', 'Target akhir Renstra', "Realisasi {$past}", "Prakiraan {$current}", "Target {$year}", 'Pagu indikatif', 'Lokasi', 'Sumber dana', 'Prioritas nasional', 'Prioritas provinsi', 'Prioritas daerah', 'Kelompok sasaran', 'Target maju', 'Pagu maju', 'Sumber / catatan'], $blank ? [] : $this->funding($opdIds, $year));
        $sections['4.2']['tables'][] = $this->table('Dukungan Prioritas dan Tematik', ['Prioritas / SPM / tematik', 'Program / subkegiatan', 'Kontribusi', 'Target', 'Pendanaan', 'Sumber']);
        return [
            'content' => ['preface' => "Renja {$name} Tahun {$year} disusun sebagai pedoman pelaksanaan program dan kegiatan perangkat daerah. Dokumen ini perlu ditelaah dan dilengkapi sebelum ditetapkan.", 'signer' => '', 'signer_nip' => '', 'place_date' => '', 'sections' => $sections],
            'provenance' => ['template' => config('renja.template'), 'source' => config('renja.source'), 'source_sha256' => $reference['sha256'], 'generated_at' => now()->toIso8601String(), 'opd_id' => $opd->id, 'blank' => $blank, 'indicator_ids' => $records->pluck('id')->all(), 'documents' => $blank ? [] : DB::table('planning_documents')->get(['id', 'filename', 'checksum', 'year', 'quarter'])->toArray(), 'notes' => ['Snapshot saat draf dibuat; perubahan database berikutnya tidak menimpa suntingan.', 'Nilai indikatif Renstra bukan pagu Renja/SIPD yang disahkan.']],
        ];
    }

    private function achievement(array $point, ?string $direction): ?float
    {
        if (!in_array($point['actual_period'] ?? '', ['Final tahunan', 'TW IV']) || !in_array($direction, ['positif', 'negatif'])) return null;
        $parser = app(IndicatorValueParser::class);
        if ($parser->parse($point['target_raw'] ?? null)['type'] !== 'number' || $parser->parse($point['actual_raw'] ?? null)['type'] !== 'number') return null;
        $target = $point['target_graph'] ?? null;
        $actual = $point['actual_graph'] ?? null;
        if ($target === null || $actual === null || ($direction === 'positif' ? $target == 0 : $actual == 0)) return null;
        return $direction === 'positif' ? $actual / $target * 100 : $target / $actual * 100;
    }

    private function table(string $title, array $headers, array $rows = []): array
    {
        return ['title' => $title, 'headers' => $headers, 'rows' => $rows ?: [array_fill(0, count($headers), '')]];
    }

    private function funding(array $opds, int $year): array
    {
        $scopes = DB::table('planning_scopes as s')
            ->leftJoin('subkegiatan as sub', 'sub.id', '=', 's.subkegiatan_id')
            ->leftJoin('kegiatan as k', fn ($join) => $join->on('k.id', '=', DB::raw('COALESCE(s.kegiatan_id, sub.kegiatan_id)')))
            ->join('program as p', fn ($join) => $join->on('p.id', '=', DB::raw('COALESCE(s.program_id, k.program_id)')))
            ->whereIn('p.opd_id', $opds)->orderByRaw('COALESCE(sub.kode,k.kode,p.kode)')
            ->get(['s.id', DB::raw('COALESCE(sub.kode,k.kode,p.kode) as code'), DB::raw('COALESCE(sub.nama,k.nama,p.nama) as name')]);
        $facts = DB::table('planning_finance as f')->join('planning_documents as d', 'd.id', '=', 'f.document_id')
            ->whereIn('f.scope_id', $scopes->pluck('id'))->where('d.family', 'renstra')->where('f.measure', 'indicative')
            ->whereIn('f.year', [$year, $year + 1])->where('f.value_status', 'reported')->orderByDesc('d.id')->get(['f.*', 'd.filename']);
        return $scopes->map(function ($scope) use ($facts, $year) {
            $fact = $facts->first(fn ($f) => $f->scope_id === $scope->id && (int)$f->year === $year);
            $next = $facts->first(fn ($f) => $f->scope_id === $scope->id && (int)$f->year === $year+1);
            $format = fn ($f) => $f ? number_format((float)$f->value, 2, ',', '.') : '';
            return [$scope->code, $scope->name, '', '', '', '', '', $format($fact), '', '', '', '', '', '', '', $format($next), $fact ? 'Indikatif Renstra: '.$fact->filename.'; perlu konfirmasi SIPD' : 'Belum tersedia'];
        })->all();
    }
}
