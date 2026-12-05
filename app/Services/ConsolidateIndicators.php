<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\IndikatorRealisasi;
use App\Models\IndikatorTarget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsolidateIndicators
{
    public function __construct(
        private readonly IndicatorWorkbook $workbook,
        private readonly IndicatorValueParser $parser,
        private readonly IndicatorOpdMapping $opdMapping,
    ) {}

    public function run(string $path): array
    {
        $version = hash('sha256', 'rpjmd-bank-per-baris-v1:'.hash_file('sha256', $path));
        [$groups, $unmatched] = $this->groupRows(collect($this->workbook->read($path)));

        return DB::transaction(function () use ($version, $groups, $unmatched) {
            $existing = Indikator::with(['opd', 'targets', 'realisasis'])->orderBy('id')->lockForUpdate()->get();
            if (DB::table('indikator_riwayat_impor')->where('versi', $version)->exists()) {
                return ['sudah_diimpor' => true, 'indikator_aktif' => Indikator::aktif()->count()];
            }

            $stats = [
                'bank_data' => 0, 'ikd_per_aspek' => 0, 'ikk_per_urusan' => 0,
                'ikk_pelengkap_belum_tertaut' => $unmatched->count(),
                'riwayat_ditautkan' => 0, 'riwayat_belum_sepadan' => 0,
                'target_tahunan' => 0, 'target_triwulan' => 0, 'realisasi_tahunan' => 0, 'realisasi_triwulan' => 0,
                'periode_berbeda' => 0, 'nilai_belum_dipilih' => 0, 'periode_tidak_disebut' => 0,
            ];
            $priorCatalog = $existing->whereNotNull('identitas_katalog')->keyBy('identitas_katalog');
            $archive = $existing->whereNull('identitas_katalog')->filter(fn ($item) => $priorCatalog->isEmpty() || $item->diarsipkan);
            $lastImport = DB::table('indikator_riwayat_impor')->whereNotNull('indikator_id')
                ->selectRaw('indikator_id, MAX(created_at) AS terakhir')->groupBy('indikator_id')->pluck('terakhir', 'indikator_id');
            $formerlyImported = $priorCatalog->filter(fn ($item) => ! $item->diarsipkan && $lastImport->has($item->id));
            $previousByKey = $formerlyImported->whereNull('baris_bank_rpjmd')->groupBy(fn ($item) => $this->modelKey($item));
            $groupCounts = $groups->countBy(fn ($variants) => $this->rowKey($variants->first()));
            $scopes = $groups->map->first()->whereNotNull('opd_code')->keyBy(fn ($row) => IndicatorWorkbook::nameKey($row['opd']));
            $legacyGroups = $this->matchLegacy($archive, $groups, $scopes);
            $matched = collect();
            $active = collect();
            $publication = collect();

            foreach ($groups as $key => $variants) {
                $ordered = $variants->sortByDesc('priority');
                $best = $ordered->first();
                $bank = $best['sheet'] === IndicatorWorkbook::BANK_SHEET;
                $roles = $variants->pluck('role')->unique();
                $role = $bank ? $best['role'] : ($roles->contains('IKU') ? 'IKU' : null);
                $legacy = $legacyGroups->get($key, collect());
                $base = $this->rowKey($best);
                $previous = $previousByKey->get($base, collect());
                $reusable = $groupCounts[$base] === 1 && $previous->count() === 1 ? $previous->first() : null;
                $indikator = $priorCatalog->get($key) ?? $reusable ?? new Indikator;
                $priorTargets = $indikator->exists ? $indikator->targets : collect();
                $priorActuals = $indikator->exists ? $indikator->realisasis : collect();
                $cutoff = $lastImport->get($indikator->id);
                if ($indikator->exists) {
                    $this->archiveRow($version, 'KATALOG SEBELUM', $indikator->id, $indikator, $best['document'], [
                        'indikator' => $indikator->getAttributes(),
                        'target' => $priorTargets->toArray(), 'realisasi' => $priorActuals->toArray(),
                    ]);
                }
                $indikator->forceFill([
                    'identitas_katalog' => $key,
                    'jenis' => $role,
                    'kode' => $bank ? implode('-', ['RPJMD', $role, rtrim($best['values'][1], '.'), substr($key, 0, 12)]) : $indikator->kode,
                    'baris_bank_rpjmd' => $bank ? $best['row'] : null,
                    'nama' => match ($best['name_key']) {
                        'tingkat kemiskinan' => 'Tingkat Kemiskinan',
                        'penurunan emisi grk' => 'Penurunan Emisi GRK',
                        default => Str::limit($best['name'], 255, ''),
                    },
                    'satuan' => $best['unit_key'] === '%' ? '%' : Str::limit($best['unit'], 100, ''),
                    'aspek' => Str::limit($ordered->firstWhere('group', '!=', null)['group'] ?? '', 120, '') ?: null,
                    'arah' => $ordered->firstWhere('direction', '!=', null)['direction'] ?? null,
                    'sumber_data' => $best['document'],
                    'lingkup' => $best['opd_code'] ? 'opd' : 'daerah',
                    'kode_opd_sumber' => $best['opd_code'],
                    'nama_opd_sumber' => $best['opd'],
                    'opd_id' => null,
                    'is_iku' => $roles->contains('IKU'),
                    'is_ikd' => $roles->contains('IKD'),
                    'is_ikk' => $roles->contains('IKK'),
                    'is_makro' => $roles->contains('MAKRO'),
                    'urutan' => $best['row'],
                    'diarsipkan' => false,
                    'indikator_induk_id' => null,
                ])->save();
                $active->push($indikator->id);
                if ($bank) {
                    $stats['bank_data']++;
                    $stats[$role === 'IKD' ? 'ikd_per_aspek' : 'ikk_per_urusan']++;
                }
                if ($indikator->lingkup === 'daerah' && ($indikator->is_iku || $indikator->is_makro)) {
                    $publication->put($base, $indikator->id);
                }
                foreach ($variants as $variant) {
                    $this->archiveRow($version, $variant['sheet'], $variant['row'], $indikator, $variant['document'], $variant);
                }
                foreach ($legacy as $old) {
                    $old->forceFill(['diarsipkan' => true, 'indikator_induk_id' => $indikator->id])->save();
                    $matched->push($old->id);
                }
                $this->writePeriods($indikator, $variants, $legacy, $stats, [
                    'target' => $priorTargets->filter(fn ($item) => $cutoff && $item->updated_at?->gt($cutoff)),
                    'realisasi' => $priorActuals->filter(fn ($item) => $cutoff && $item->updated_at?->gt($cutoff)),
                ]);
            }
            foreach ($formerlyImported->whereNotIn('id', $active) as $old) {
                $replacement = ($old->is_iku || $old->is_makro) ? $publication->get($this->modelKey($old)) : null;
                $old->forceFill(['diarsipkan' => true, 'indikator_induk_id' => $replacement])->save();
            }
            foreach ($unmatched as $row) {
                $this->archiveRow($version, $row['sheet'], $row['row'], null, $row['document'], $row);
            }
            Indikator::whereIn('id', $archive->pluck('id')->diff($matched)->all())
                ->update(['diarsipkan' => true]);
            $stats['riwayat_ditautkan'] = $matched->count();
            $stats['riwayat_belum_sepadan'] = $archive->count() - $matched->count();
            $stats['indikator_aktif'] = Indikator::aktif()->count();
            $stats['pemetaan_opd'] = $this->opdMapping->sync($version);

            return $stats;
        }, 3);
    }

    private function groupRows(Collection $rows): array
    {
        [$bank, $references] = $rows->partition(fn ($row) => $row['sheet'] === IndicatorWorkbook::BANK_SHEET);
        $groups = $bank->mapWithKeys(fn ($row) => [
            hash('sha256', json_encode([IndicatorWorkbook::BANK_SHEET, $row['role'], $row['row'], $this->rowKey($row)], JSON_THROW_ON_ERROR)) => collect([$row]),
        ]);
        $bankByKey = $groups->groupBy(fn ($variants) => $this->rowKey($variants->first()), preserveKeys: true);
        $unmatched = collect();

        foreach ($references->groupBy(fn ($row) => $this->rowKey($row)) as $base => $variants) {
            $candidates = $bankByKey->get($base, collect());
            [$ikk, $summary] = $variants->partition(fn ($row) => $row['role'] === 'IKK');
            foreach ($ikk as $row) {
                $section = $candidates->filter(fn ($items) => $items->first()['role'] === 'IKK');
                $sameUrusan = $section->filter(fn ($items) => $items->first()['group'] === $row['group']);
                $match = $sameUrusan->count() === 1 ? $sameUrusan : $section;
                if ($match->count() === 1) {
                    $match->first()->push($row);
                } else {
                    $unmatched->push($row);
                }
            }
            if ($summary->isEmpty()) {
                continue;
            }
            $aspects = $candidates->filter(fn ($items) => $items->first()['role'] === 'IKD');
            $match = $this->matchSummary($summary, $aspects->isNotEmpty() ? $aspects : $candidates);
            if ($match) {
                $match->push(...$summary->all());
            } else {
                $groups->put($base, $summary);
            }
        }

        return [$groups, $unmatched];
    }

    private function matchSummary(Collection $summary, Collection $candidates): ?Collection
    {
        if ($candidates->count() <= 1) {
            return $candidates->first();
        }

        $observations = collect($summary->sortByDesc('priority')->first()['observations'])
            ->filter(fn ($value) => $value[2] !== null && $value[4] === 0)
            ->keyBy(fn ($value) => implode(':', array_slice($value, 0, 3)));
        $scores = $candidates->map(function ($items) use ($observations) {
            $score = 0;
            foreach ($items->first()['observations'] as [$kind, $year, $quarter, $value]) {
                $other = $observations->get(implode(':', [$kind, $year, $quarter]));
                if ($other !== null) {
                    $score += $this->valueKey($value) === $this->valueKey($other[3]) ? 1 : -1;
                }
            }

            return $score;
        });
        $best = $scores->filter(fn ($score) => $score > 0 && $score === $scores->max());

        return $best->count() === 1 ? $candidates->get($best->keys()->first()) : null;
    }

    private function matchLegacy(Collection $archive, Collection $groups, Collection $scopes): Collection
    {
        $aliases = $groups->map(fn ($rows) => $rows->first())->groupBy('name_key', preserveKeys: true);
        $matches = collect();
        foreach ($archive as $item) {
            $name = IndicatorWorkbook::nameKey($item->nama);
            $unit = IndicatorWorkbook::unitKey($name, $item->satuan);
            $options = $aliases->get($name, collect())->where('unit_key', $unit);
            $opd = $item->opd;
            $opdCode = $scopes->get(IndicatorWorkbook::nameKey($opd?->nama ?? ''))['opd_code'] ?? $opd?->kode;
            $options = $options->where('opd_code', $opdCode);
            if (in_array($item->jenis, ['IKD', 'IKK'], true) && ! $item->is_iku && ! $item->is_makro) {
                $options = $options->where('role', $item->jenis);
            }
            if ($options->count() !== 1) {
                continue;
            }
            $key = $options->keys()->first();
            $matches->put($key, $matches->get($key, collect())->push($item));
        }

        return $matches;
    }

    private function writePeriods(Indikator $indikator, Collection $variants, Collection $legacy, array &$stats, array $edited): void
    {
        $slots = [];
        foreach ($legacy as $old) {
            foreach (['target' => $old->targets, 'realisasi' => $old->realisasis] as $kind => $items) {
                foreach ($items as $item) {
                    $value = $item->{$kind};
                    if ($item->tahun && $item->triwulan !== null && $this->parser->parse($value)['type'] !== 'empty') {
                        $id = implode(':', [$kind, $item->tahun, (int) $item->triwulan]);
                        $slots[$id][] = ['value' => $value, 'rank' => $item->status === 'diverifikasi' ? 20 : 10, 'status' => $item->status];
                    }
                }
            }
        }
        foreach ($variants as $variant) {
            foreach ($variant['observations'] as [$kind, $year, $quarter, $value, $adjustment]) {
                if ($quarter === null) {
                    $stats['periode_tidak_disebut']++;
                    continue;
                }
                $id = implode(':', [$kind, $year, $quarter]);
                $slots[$id][] = ['value' => $value, 'rank' => $variant['priority'] + $adjustment, 'status' => null];
            }
        }
        foreach ($edited as $kind => $items) {
            foreach ($items as $item) {
                $id = implode(':', [$kind, $item->tahun, (int) $item->triwulan]);
                $slots[$id][] = ['value' => $item->{$kind}, 'rank' => 1000, 'status' => $item->status];
            }
        }
        foreach ($slots as $id => $choices) {
            $candidates = collect($choices);
            $top = $candidates->where('rank', $candidates->max('rank'))->unique(fn ($item) => $this->valueKey($item['value']));
            if ($candidates->unique(fn ($item) => $this->valueKey($item['value']))->count() > 1) {
                $stats['periode_berbeda']++;
            }
            if ($top->count() !== 1) {
                $stats['nilai_belum_dipilih']++;
                continue;
            }
            [$kind, $year, $quarter] = explode(':', $id);
            $winner = $top->first();
            $identity = ['indikator_id' => $indikator->id, 'tahun' => (int) $year, 'triwulan' => (int) $quarter];
            $value = Str::limit($winner['value'], 100, '');
            if ($kind === 'target') {
                IndikatorTarget::updateOrCreate($identity, ['target' => $value]);
                $stats[(int) $quarter === 0 ? 'target_tahunan' : 'target_triwulan']++;
            } else {
                IndikatorRealisasi::updateOrCreate($identity, ['realisasi' => $value, 'status' => $winner['status']]);
                $stats[(int) $quarter === 0 ? 'realisasi_tahunan' : 'realisasi_triwulan']++;
            }
        }
    }

    private function rowKey(array $row): string
    {
        return $this->key($row['name_key'], $row['unit_key'], $row['opd_code']);
    }

    private function modelKey(Indikator $item): string
    {
        $name = IndicatorWorkbook::nameKey($item->nama);

        return $this->key($name, IndicatorWorkbook::unitKey($name, $item->satuan), $item->kode_opd_sumber);
    }

    private function key(string $name, string $unit, ?string $opdCode): string
    {
        return hash('sha256', json_encode([$name, $unit, $opdCode], JSON_THROW_ON_ERROR));
    }

    private function valueKey(string $value): string
    {
        $value = trim($value);
        $parsed = $this->parser->parse($value);

        return match ($parsed['type']) {
            'number' => 'n:'.round($parsed['numeric'], 10),
            'range' => 'r:'.$parsed['min'].':'.$parsed['max'],
            default => 't:'.mb_strtolower($value),
        };
    }

    private function archiveRow(string $version, string $group, int $row, ?Indikator $indikator, string $document, array $data): void
    {
        DB::table('indikator_riwayat_impor')->insert([
            'versi' => $version, 'kelompok' => $group, 'baris' => $row, 'indikator_id' => $indikator?->id,
            'dokumen' => $document, 'rincian' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }
}
