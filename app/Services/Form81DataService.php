<?php

namespace App\Services;

use App\Models\Opd;
use App\Models\Program;
use App\Models\Urusan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Form81DataService
{
    public function __construct(private PlanningRegister $planning) {}

    /**
     * Susun data hierarkis untuk Form 81: Urusan → Program → Kegiatan → Sub Kegiatan.
     *
     * @return array{ header: array, rows: array, footer: array }
     */
    public function build(int $tahun, ?int $opdId = null, bool $preferRkpd = false): array
    {
        if ($preferRkpd && $this->planning->publicPeriod($tahun)) {
            return $this->buildRkpd($tahun, $opdId);
        }
        $urusans = Urusan::query()
            ->with([
                'programs' => function ($q) use ($opdId, $tahun) {
                    $q->when($opdId, fn ($p) => $p->where('opd_id', $opdId))
                      ->with([
                          'opd',
                          'kegiatans.subKegiatans.targetTahunans' => fn ($t) => $t->where('tahun', $tahun),
                          'kegiatans.subKegiatans.realisasiTriwulanans' => fn ($r) => $r->where('tahun', $tahun),
                      ]);
                },
            ])
            ->when($opdId, fn ($q) => $q->whereHas('programs', fn ($p) => $p->where('opd_id', $opdId)))
            ->orderBy('kode')
            ->get();

        $rows = [];
        $no   = 0;

        foreach ($urusans as $urusan) {
            if ($urusan->programs->isEmpty()) {
                continue;
            }

            $rows[] = $this->makeRow('urusan', $urusan, ++$no);

            foreach ($urusan->programs as $program) {
                $rows[] = $this->makeRow('program', $program, ++$no);

                foreach ($program->kegiatans as $kegiatan) {
                    $rows[] = $this->makeRow('kegiatan', $kegiatan, ++$no);

                    foreach ($kegiatan->subKegiatans as $sub) {
                        $rows[] = $this->makeRow('subkegiatan', $sub, ++$no, $tahun, $program->opd);
                    }
                }
            }
        }

        $footer = $this->buildFooter($rows);

        return [
            'header' => [
                'tahun' => $tahun,
                'opd'   => $opdId ? Opd::find($opdId)?->nama : 'SELURUH SKPD',
            ],
            'rows'   => $rows,
            'footer' => $footer,
        ];
    }

    private function buildRkpd(int $year, ?int $opdId): array
    {
        $document = $this->planning->document($year);
        $scopes = DB::table('planning_scopes')->get()->keyBy('identity');
        $finance = $this->planning->finance($scopes->pluck('id'), $document, $year);
        $indicators = DB::table('planning_indicators as i')->join('planning_performance as f', 'f.indicator_id', '=', 'i.id')
            ->where('f.document_id', $document->id)->select('i.*')->distinct()->orderBy('i.name')->get();
        $performance = $this->planning->performance($indicators->pluck('id'), $document, $year);
        $indicators = $indicators->groupBy('scope_id');
        $urusans = Urusan::with(['programs' => fn ($query) => $query
            ->when($opdId, fn ($program) => $program->where('opd_id', $opdId))
            ->with(['opd', 'kegiatans.subKegiatans'])->orderBy('kode')->orderBy('id')])->orderBy('kode')->get();
        $rows = [];
        $counts = 0;
        $empty = collect();
        $quarter = (int) $document->quarter;
        $render = function (string $level, $item, ?Opd $owner = null) use (
            &$rows, &$counts, $scopes, $finance, $indicators, $performance, $quarter, $opdId, $year, $document, $empty
        ) {
            $scope = $scopes->get($level.':'.$item->id)?->id;
            $values = $level === 'urusan' && $opdId
                ? $this->planning->financeForOpd($opdId, $item->id, $document, $year)
                : $finance->get($scope, $empty);
            $base = $this->makeRow($level, $item, count($rows) + 1, sourceOnly: true);
            $base['opd'] = $owner?->nama ?? '';
            $rows[] = $this->populateRkpd($base, $values, $quarter, 'rp');
            $counts += (int) ($level === 'subkegiatan');
            foreach ($indicators->get($scope, $empty) as $indicator) {
                $detail = $this->makeRow('indikator', (object) [], count($rows) + 1, sourceOnly: true);
                $detail['indikator'] = $indicator->name;
                $detail['satuan'] = $indicator->unit ?? '';
                $rows[] = $this->populateRkpd($detail, $performance->get($indicator->id, $empty), $quarter, 'k');
            }
        };
        foreach ($urusans as $urusan) {
            $programs = $urusan->programs->filter(fn ($program) => $finance->get($scopes->get('program:'.$program->id)?->id)?->has('rkpd_target:0'));
            if ($programs->isEmpty()) {
                continue;
            }
            $render('urusan', $urusan);
            foreach ($programs as $program) {
                $render('program', $program, $program->opd);
                foreach ($program->kegiatans->sortBy('kode') as $activity) {
                    if (! $finance->has($scopes->get('kegiatan:'.$activity->id)?->id)) {
                        continue;
                    }
                    $render('kegiatan', $activity);
                    foreach ($activity->subKegiatans->sortBy('kode') as $sub) {
                        if ($finance->has($scopes->get('subkegiatan:'.$sub->id)?->id)) {
                            $render('subkegiatan', $sub, $program->opd);
                        }
                    }
                }
            }
        }
        $total = $opdId ? $this->planning->financeForOpd($opdId, null, $document, $year)
            : $finance->get($scopes->get('kabupaten')?->id, $empty);
        $budget = $total->get('rkpd_target:0')?->value;
        $actual = $total->get('cumulative:'.$quarter)?->value;

        return [
            'header' => ['tahun' => $year, 'opd' => $opdId ? Opd::find($opdId)?->nama : 'SELURUH SKPD', 'source' => $document->filename, 'quarter' => $quarter],
            'rows' => $rows,
            'footer' => ['total_target_rp' => $budget, 'total_real_rp' => $actual, 'jumlah_sub' => $counts, 'rata_pct_k' => null,
                'rata_pct_rp' => $budget > 0 && $actual !== null ? (float) $actual / (float) $budget * 100 : null],
        ];
    }

    private function populateRkpd(array $row, Collection $values, int $quarter, string $suffix): array
    {
        $row['target_'.$suffix] = $values->get('rkpd_target:0')?->value;
        $row['real_'.$suffix] = $values->get('cumulative:'.$quarter)?->value;
        $row['pct_'.$suffix] = $values->get('rkpd_achievement:'.$quarter)?->value;
        for ($period = 1; $period <= 4; $period++) {
            $row['tw_'.$period.'_'.$suffix] = $values->get('quarter_actual:'.$period)?->value;
        }

        return $row;
    }

    private function makeRow(string $level, mixed $model, int $no, ?int $tahun = null, ?Opd $opd = null, bool $sourceOnly = false): array
    {
        $base = [
            'no'        => $no,
            'level'     => $level, // urusan | program | kegiatan | subkegiatan
            'kode'      => $model->kode ?? '',
            'uraian'    => $model->nama ?? '',
            'indikator' => '',
            'satuan'    => '',
            'target_k'  => null,
            'target_rp' => null,
            'tw_1_k'    => null, 'tw_1_rp' => null,
            'tw_2_k'    => null, 'tw_2_rp' => null,
            'tw_3_k'    => null, 'tw_3_rp' => null,
            'tw_4_k'    => null, 'tw_4_rp' => null,
            'real_k'    => null,
            'real_rp'   => null,
            'pct_k'     => null,
            'pct_rp'    => null,
            'opd'       => '',
            'ket'       => '',
        ];

        if ($level !== 'subkegiatan' || $sourceOnly) {
            return $base;
        }

        $target = $model->targetTahunans->first();
        $rlst   = $model->realisasiTriwulanans;

        $base['indikator'] = $model->indikator ?? '';
        $base['satuan']    = $model->satuan ?? '';
        $base['target_k']  = $target?->target_kinerja;
        $base['target_rp'] = $target?->paguEfektif();

        foreach ([1, 2, 3, 4] as $tw) {
            $r = $rlst->firstWhere('triwulan', $tw);
            $base["tw_{$tw}_k"]  = $r?->realisasi_kinerja;
            $base["tw_{$tw}_rp"] = $r?->realisasi_anggaran;
        }

        // Realisasi kumulatif = triwulan terakhir yang tersedia
        $rTerakhir = null;
        foreach ([4, 3, 2, 1] as $tw) {
            if ($rlst->firstWhere('triwulan', $tw)) {
                $rTerakhir = $rlst->firstWhere('triwulan', $tw);
                break;
            }
        }
        $base['real_k']  = $rTerakhir?->realisasi_kinerja;
        $base['real_rp'] = $rTerakhir?->realisasi_anggaran;

        // Persentase capaian
        $base['pct_k']   = ($base['target_k'] > 0 && $base['real_k'] !== null)
            ? round((float) $base['real_k'] / (float) $base['target_k'] * 100, 2) : null;
        $base['pct_rp']  = ($base['target_rp'] > 0 && $base['real_rp'] !== null)
            ? round((float) $base['real_rp'] / (float) $base['target_rp'] * 100, 2) : null;

        $base['opd'] = $opd?->nama ?? '';

        return $base;
    }

    private function buildFooter(array $rows): array
    {
        $subs = collect($rows)->where('level', 'subkegiatan');

        return [
            'total_target_rp' => $subs->sum('target_rp'),
            'total_real_rp'   => $subs->sum('real_rp'),
            'jumlah_sub'      => $subs->count(),
            'rata_pct_k'      => $subs->whereNotNull('pct_k')->avg('pct_k'),
            'rata_pct_rp'     => $subs->whereNotNull('pct_rp')->avg('pct_rp'),
        ];
    }
}
