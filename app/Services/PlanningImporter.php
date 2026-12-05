<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlanningImporter
{
    private array $facts;
    private array $issues;
    private array $scopes;
    private array $owners;
    private array $counts;
    private int $document;

    public function __construct(private PlanningWorkbook $workbook, private PlanningFinanceChecks $financeChecks) {}

    public function import(string $path, string $version, ?string $owner = null, ?string $filename = null): array
    {
        $connection = DB::connection();
        $lockName = 'planning:'.substr(hash('sha256', $connection->getDatabaseName()), 0, 40);
        $lock = $connection->getDriverName() === 'mysql';
        if ($lock && (int) $connection->selectOne('SELECT GET_LOCK(?, 15) AS acquired', [$lockName], false)->acquired !== 1) {
            throw new RuntimeException('Impor lain masih berjalan. Coba lagi setelah selesai.');
        }
        try {
            return $this->persist($path, $version, $owner, $filename);
        } finally {
            if ($lock) {
                $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lockName], false);
            }
        }
    }

    private function persist(string $path, string $version, ?string $owner, ?string $filename): array
    {
        $checksum = hash_file('sha256', $path);
        if (! $checksum) {
            throw new RuntimeException('File sumber tidak dapat dibaca.');
        }
        $existing = DB::table('planning_documents')->where('checksum', $checksum)->first();
        if ($existing) {
            return ['id' => $existing->id, 'unchanged' => true] + json_decode($existing->reconciliation, true, flags: JSON_THROW_ON_ERROR);
        }
        $memoryLimit = ini_get('memory_limit');
        if ($memoryLimit !== false && ini_parse_quantity($memoryLimit) > 0 && ini_parse_quantity($memoryLimit) < 384 * 1024 * 1024) {
            ini_set('memory_limit', '384M');
        }

        return DB::transaction(function () use ($path, $version, $owner, $checksum, $filename) {
            $this->facts = ['planning_finance' => [], 'planning_performance' => []];
            $this->issues = $this->scopes = $this->owners = $this->counts = [];
            $sheets = iterator_to_array($this->workbook->read($path), false);
            $layouts = array_values(array_filter(array_column($sheets, 'layout')));
            $layout = $layouts[0] ?? throw new RuntimeException('Format dokumen RPJMD/Renstra atau evaluasi RKPD tidak dikenali.');
            $identity = array_intersect_key($layout, array_flip(['family', 'year', 'quarter']));
            $this->document = DB::table('planning_documents')->insertGetId($identity + [
                'filename' => $filename ?? basename($path), 'checksum' => $checksum, 'version' => $version,
                'owner' => $owner, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($sheets as $sheet) {
                $current = $sheet['layout'];
                $supported = $current && array_intersect_key($current, $identity) === $identity;
                $sheetId = DB::table('planning_sheets')->insertGetId([
                    'document_id' => $this->document, 'name' => $sheet['name'], 'merges' => $this->json($sheet['merges']),
                    'rows' => $sheet['height'], 'columns' => $sheet['width'],
                ]);
                $this->counts[$sheet['name']] = ['used_rows' => count($sheet['rows']), 'source_rows' => 0, 'classified' => []];
                if (! $supported) {
                    $this->issue(null, 'sheet_review', 'Struktur atau periode sheet '.$sheet['name'].' berbeda. Sel asli diarsipkan.');
                }
                $context = [];
                $last = 0;
                foreach ($sheet['rows'] as $number => $cells) {
                    if ($last && $number > $last + 1) {
                        $this->counts[$sheet['name']]['classified']['empty'] = ($this->counts[$sheet['name']]['classified']['empty'] ?? 0) + $number - $last - 1;
                    }
                    $last = $number;
                    $type = $supported ? $this->classify($cells, $number, $current) : 'unmapped';
                    $row = DB::table('planning_source_rows')->insertGetId([
                        'sheet_id' => $sheetId, 'row_number' => $number, 'classification' => $type, 'cells' => $this->json($cells),
                    ]);
                    $this->counts[$sheet['name']]['source_rows']++;
                    $this->counts[$sheet['name']]['classified'][$type] = ($this->counts[$sheet['name']]['classified'][$type] ?? 0) + 1;
                    if (! $supported || ! in_array($type, ['urusan', 'program', 'kegiatan', 'subkegiatan', 'indicator', 'total'], true)) {
                        if ($type === 'unmapped' && $supported) {
                            $this->issue($row, 'row_review', 'Baris di luar pola nomenklatur dan indikator. Periksa nilai asli.');
                        }
                        continue;
                    }
                    if ($current['family'] === 'renstra') {
                        $ownerAnchor = $sheet['merged_anchors'][$number]['O'] ?? null;
                        $mergedOwner = $ownerAnchor ? $this->v($sheet['rows'][$ownerAnchor], 'O') : '';
                        $this->renstra($context, $type, $cells, $current, $row, $mergedOwner);
                    } else {
                        $this->rkpd($context, $type, $cells, $current, $row);
                    }
                }
            }

            foreach ($this->facts as $table => $values) {
                foreach (array_chunk(array_values($values), 400) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
                if (DB::table($table)->where('document_id', $this->document)->count() !== count($values)) {
                    throw new RuntimeException('Jumlah nilai setelah impor berbeda dengan hasil pembacaan '.$table.'.');
                }
            }
            $totals = $this->reconcile($identity['family']);
            if ($identity['family'] === 'rkpd') {
                $this->issues = [...$this->issues, ...$this->financeChecks->issues($this->document)];
            }
            foreach (array_chunk($this->issues, 400) as $chunk) {
                DB::table('planning_validation')->insert($chunk);
            }
            $archivedRows = DB::table('planning_source_rows as r')->join('planning_sheets as s', 's.id', '=', 'r.sheet_id')
                ->where('s.document_id', $this->document)->count();
            if ($archivedRows !== array_sum(array_column($this->counts, 'used_rows'))) {
                throw new RuntimeException('Jumlah baris asli yang diarsipkan berbeda dengan hasil pembacaan dokumen.');
            }
            $result = [
                'sheets' => $this->counts,
                'archive_records' => $archivedRows,
                'performance_records' => DB::table('planning_performance')->where('document_id', $this->document)->count(),
                'finance_records' => DB::table('planning_finance')->where('document_id', $this->document)->count(),
                'issues' => array_count_values(array_column($this->issues, 'code')),
                'totals' => $totals,
            ];
            DB::table('planning_documents')->where('id', $this->document)->update([
                'status' => $this->issues ? 'review' : 'reconciled',
                'reconciliation' => $this->json($result),
            ]);

            return ['id' => $this->document, 'unchanged' => false] + $result;
        });
    }

    private function classify(array $cells, int $number, array $layout): string
    {
        if ($number < $layout['start'] || PlanningWorkbook::key($this->v($cells, 'C')) === 'kode'
            || ($this->v($cells, 'A') === '(01)' && $this->v($cells, 'B') === '(02)')
            || ($layout['family'] === 'renstra' && $this->v($cells, 'E') === 'TARGET' && $this->v($cells, 'F') === 'PAGU')
            || ($layout['family'] === 'renstra' && preg_match('/^20\d{2}$/', $this->v($cells, 'E')) && preg_match('/^20\d{2}$/', $this->v($cells, 'G')) && $this->v($cells, 'A') === '')
            || PlanningWorkbook::key($this->v($cells, 'B')) === 'indikator outcome') {
            return 'header';
        }
        $key = PlanningWorkbook::key($this->v($cells, $layout['family'] === 'renstra' ? 'A' : 'B'));
        if (in_array($key, ['jumlah', 'total keseluruhan', 'jumlah keseluruhan', 'total'], true)) {
            return 'total';
        }
        $source = $this->v($cells, $layout['family'] === 'renstra' ? 'A' : 'C');
        $code = $layout['family'] === 'renstra' ? explode(' - ', $source, 2)[0] : $source;
        if (preg_match('/^\d\.\d{2}(?:\.\d{2}(?:\.\d\.\d{2}(?:\.\d{4})?)?)?$/', $code)) {
            return [1 => 'urusan', 2 => 'program', 4 => 'kegiatan', 5 => 'subkegiatan'][substr_count($code, '.')];
        }
        $indicator = $this->v($cells, $layout['family'] === 'renstra' ? 'B' : 'H');
        if ($indicator !== '' && $indicator !== ':' && ($layout['family'] === 'renstra' || $code === '')) {
            return 'indicator';
        }
        if (! array_filter($cells, fn ($cell) => trim((string) $cell['raw']) !== '')) {
            return 'empty';
        }
        if (preg_match('/^(rata-rata|predikat|faktor |tindak lanjut)/i', $key ?: $this->v($cells, 'A'))) {
            return 'summary';
        }

        return 'unmapped';
    }

    private function renstra(array &$context, string $type, array $cells, array $layout, int $row, string $mergedOwner): void
    {
        [$code, $name] = array_pad(explode(' - ', $this->v($cells, 'A'), 2), 2, '');
        if ($type === 'urusan') {
            $context = ['urusan' => $this->master('urusan', ['kode' => $code], $name, $row), 'urusan_code' => $code];
            if ($context['urusan']) {
                $this->renstraBudget($this->scope('urusan', $context['urusan']), $row, $cells, $layout);
            }
        } elseif ($type === 'program') {
            $context = array_intersect_key($context, array_flip(['urusan', 'urusan_code'])) + ['program_code' => $code, 'program_name' => $name];
        } elseif ($type === 'indicator') {
            if (empty($context['urusan']) || empty($context['program_code']) || $context['urusan_code'] !== substr($context['program_code'], 0, 4)) {
                $this->issue($row, 'parent_missing', 'Indikator Renstra belum memiliki program dan bidang urusan.');
                return;
            }
            $ownerText = $this->v($cells, 'O') ?: $mergedOwner;
            $opd = $this->owner($ownerText, $row, true);
            if (! $opd) {
                return;
            }
            if (($context['owner_text'] ?? null) !== $ownerText) {
                unset($context['outcome']);
            }
            $context['owner_text'] = $ownerText;
            $program = $this->master('program', ['opd_id' => $opd, 'kode' => $context['program_code']], $context['program_name'], $row, ['urusan_id' => $context['urusan']]);
            if (! $program) {
                return;
            }
            $scope = $this->scope('program', $program);
            $this->renstraBudget($scope, $row, $cells, $layout, true);
            if ($code !== '') {
                $context['outcome'] = $this->outcome($scope, $code);
            }
            $indicator = $this->indicator($scope, $this->v($cells, 'B'), $context['outcome'] ?? null, $row);
            $this->fact('planning_performance', $indicator, $layout['baseline'], 0, 'baseline', $row, 'C', $cells);
            if ($layout['reference']) {
                $this->fact('planning_performance', $indicator, $layout['reference'], 0, 'reference', $row, 'D', $cells);
            }
            foreach ($layout['years'] as $year => $column) {
                $this->fact('planning_performance', $indicator, $year, 0, 'renstra_target', $row, $column, $cells);
            }
        } elseif ($type === 'total') {
            $this->renstraBudget($this->scope('kabupaten'), $row, $cells, $layout);
            $context = [];
        }
    }

    private function renstraBudget(int $scope, int $row, array $cells, array $layout, bool $skipBlank = false): void
    {
        foreach ($layout['years'] as $year => $target) {
            $column = PlanningWorkbook::offset($target, 1);
            if (! $skipBlank || $this->v($cells, $column) !== '') {
                $this->fact('planning_finance', $scope, $year, 0, 'indicative', $row, $column, $cells);
            }
        }
    }

    private function rkpd(array &$context, string $type, array $cells, array $layout, int $row): void
    {
        $code = $this->v($cells, 'C');
        $columns = ['urusan' => 'D', 'program' => 'E', 'kegiatan' => 'F', 'subkegiatan' => 'G'];
        if ($type === 'total') {
            $this->rkpdFacts('planning_finance', $this->scope('kabupaten'), $cells, $layout, $row);
            $context = [];
            return;
        }
        if ($type === 'indicator') {
            if (empty($context['scope']) || ! isset($columns[$context['type']]) || $context['type'] === 'urusan') {
                $this->issue($row, 'parent_missing', 'Indikator RKPD tanpa hierarki yang terverifikasi.');
                return;
            }
            $outcome = $this->v($cells, $columns[$context['type']]);
            if ($outcome !== '') {
                $context['outcome'] = $this->outcome($context['scope'], $outcome);
            }
            $indicator = $this->indicator($context['scope'], $this->v($cells, 'H'), $context['outcome'] ?? null, $row);
            $this->rkpdFacts('planning_performance', $indicator, $cells, $layout, $row);
            return;
        }
        $context['type'] = $type;
        unset($context['scope'], $context['outcome']);
        $name = $this->v($cells, $columns[$type]);
        $keys = ['kode' => $code];
        $attributes = [];
        if ($type === 'urusan') {
            $context = ['type' => $type];
        } else {
            $parent = ['program' => 'urusan', 'kegiatan' => 'program', 'subkegiatan' => 'kegiatan'][$type];
            $parentCode = substr($code, 0, strrpos($code, '.'));
            if ($type === 'kegiatan') {
                $parentCode = substr($parentCode, 0, strrpos($parentCode, '.'));
            }
            if (empty($context[$parent]) || ($context[$parent.'_code'] ?? null) !== $parentCode) {
                unset($context[$type]);
                $this->issue($row, 'parent_missing', $type.' '.$code.' tidak sesuai kode induk pada sumber.');
                return;
            }
            if ($type === 'program') {
                unset($context['kegiatan']);
                $keys['opd_id'] = $this->owner($this->v($cells, $layout['fields']['owner']), $row, false);
                $attributes['urusan_id'] = $context[$parent];
                if (! $keys['opd_id']) {
                    unset($context['program']);
                    return;
                }
            } else {
                $keys[$parent.'_id'] = $context[$parent];
            }
        }
        $context[$type] = $this->master($type, $keys, $name, $row, $attributes);
        $context[$type.'_code'] = $code;
        if ($context[$type]) {
            $context['scope'] = $this->scope($type, $context[$type]);
            $this->rkpdFacts('planning_finance', $context['scope'], $cells, $layout, $row);
        }
    }

    private function rkpdFacts(string $table, int $entity, array $cells, array $layout, int $row): void
    {
        $financial = $table === 'planning_finance';
        $year = $layout['year'];
        $fields = $layout['fields'];
        $columns = [
            [$year, 0, 'rkpd_target', $fields['target'], 1],
            [$year, $layout['quarter'], 'cumulative', $fields['cumulative'], 1],
            [$year, $layout['quarter'], 'rkpd_achievement', $fields['achievement'], 1],
        ];
        if ($layout['quarter'] === 4) {
            $columns[] = [$year, 0, 'annual_actual', $fields['cumulative'], 1];
        }
        foreach ($fields['quarters'] as $quarter => $column) {
            $columns[] = [$year, $quarter, 'quarter_actual', $column, 1, $quarter > $layout['quarter']];
        }
        if ($layout['end_year'] && isset($fields['prior_rpjmd'], $fields['rpjmd_actual'], $fields['rpjmd_achievement'])) {
            $columns[] = [$layout['end_year'], 0, 'rkpd_end_reference', $fields['end_target'], 1];
            $columns[] = [$year - 1, 0, 'rpjmd_prior', $fields['prior_rpjmd'], 1];
            $columns[] = [$year, $layout['quarter'], 'rpjmd_actual', $fields['rpjmd_actual'], 2];
            $columns[] = [$year, $layout['quarter'], 'rpjmd_achievement', $fields['rpjmd_achievement'], 1];
        }
        foreach ($columns as $definition) {
            [$factYear, $quarter, $measure, $column, $offset, $notReported] = array_pad($definition, 6, false);
            $this->fact($table, $entity, $factYear, $quarter, $measure, $row,
                $financial ? PlanningWorkbook::offset($column, $offset) : $column, $cells, $notReported ?? false);
        }
    }

    private function owner(string $text, int $row, bool $renstra): ?int
    {
        $code = null;
        $name = $text;
        if (preg_match('/^(\d\.\d{2}\.\d\.\d{2}\.\d\.\d{2}\.\d{2}\.\d{4})\s+-\s+(.+)$/u', $text, $match)) {
            [, $code, $name] = $match;
        }
        $nameKey = hash('sha256', PlanningWorkbook::key($name));
        $cacheKey = $nameKey.'|'.$code;
        if (array_key_exists($cacheKey, $this->owners)) {
            return $this->owners[$cacheKey];
        }
        $alias = DB::table('planning_opd_aliases')->where('name_key', $nameKey)->first();
        $codedAlias = $code ? DB::table('planning_opd_aliases')->where('source_code', $code)->first() : null;
        if ($alias && (! $code || $alias->source_code === $code || ($codedAlias && $codedAlias->opd_id === $alias->opd_id))) {
            return $this->owners[$cacheKey] = $alias->opd_id;
        }
        if ($codedAlias && ! $alias && $name !== '') {
            DB::table('planning_opd_aliases')->insert([
                'opd_id' => $codedAlias->opd_id, 'name_key' => $nameKey, 'source_name' => $name, 'source_row_id' => $row,
            ]);
            $this->issue($row, 'owner_name_variant', 'Nama SKPD berubah pada kode yang sama: '.$text);

            return $this->owners[$cacheKey] = $codedAlias->opd_id;
        }
        if ($alias && $code && $alias->source_code === null && ! $codedAlias) {
            $masterCode = DB::table('opd')->where('id', $alias->opd_id)->value('kode');
            $otherCode = DB::table('planning_opd_aliases')->where('opd_id', $alias->opd_id)->whereNotNull('source_code')->exists();
            if (! $otherCode && in_array($masterCode, [null, $code, substr($code, 0, 4)], true)) {
                DB::table('planning_opd_aliases')->where('id', $alias->id)->update(['source_code' => $code]);
                return $this->owners[$cacheKey] = $alias->opd_id;
            }
        }
        if ($name === '' || ($renstra && ! $code) || $alias) {
            $this->issue($row, 'owner_review', 'Identitas SKPD tidak lengkap atau kode berubah: '.$text);
            return null;
        }
        $all = DB::table('opd')->get(['id', 'kode', 'nama']);
        $matches = $all->filter(fn ($item) => PlanningWorkbook::key((string) $item->nama) === PlanningWorkbook::key($name));
        if ($code && ($coded = $all->firstWhere('kode', $code))) {
            if (! $matches->contains('id', $coded->id)) {
                $this->issue($row, 'owner_review', 'Kode SKPD sudah terdaftar dengan nama berbeda: '.$text);
                return null;
            }
            $matches = collect([$coded]);
        } elseif ($code && $matches->count() > 1) {
            $legacyCode = substr($code, 0, 4);
            $matches = $matches->filter(fn ($item) => $item->kode === $legacyCode);
        }
        if ($matches->count() > 1 || (! $matches->count() && ! $code)) {
            $this->issue($row, 'owner_review', 'SKPD belum dapat dipetakan secara unik: '.$text);
            return null;
        }
        $id = $matches->first()?->id ?? DB::table('opd')->insertGetId([
            'kode' => $code, 'nama' => $name, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('planning_opd_aliases')->insert([
            'opd_id' => $id, 'name_key' => $nameKey, 'source_name' => $name, 'source_code' => $code, 'source_row_id' => $row,
        ]);

        return $this->owners[$cacheKey] = $id;
    }

    private function master(string $table, array $keys, string $name, int $row, array $attributes = []): ?int
    {
        if ($name === '') {
            $this->issue($row, 'name_missing', 'Nama '.$table.' kosong untuk kode '.$keys['kode'].'.');
            return null;
        }
        if ($table === 'urusan') {
            $group = (int) $keys['kode'][0];
            DB::table('planning_urusan_groups')->insertOrIgnore(['code' => $group]);
            $attributes['planning_group_code'] = $group;
        }
        $matches = DB::table($table)->where($keys)->orderBy('id')->get();
        if ($matches->count() > 1) {
            $legacyNames = $matches->map(fn ($item) => PlanningWorkbook::key((string) $item->nama))->unique();
            $matches = $matches->filter(fn ($item) => PlanningWorkbook::key((string) $item->nama) === PlanningWorkbook::key($name)
                || ($table === 'subkegiatan' && mb_strlen((string) $item->nama) === 255
                    && PlanningWorkbook::key((string) $item->nama) === PlanningWorkbook::key(mb_substr($name, 0, 255))));
            if ($matches->isEmpty() || ($matches->count() > 1 && $legacyNames->count() > 1)) {
                $this->issue($row, 'master_ambiguous', 'Kode '.$keys['kode'].' memiliki beberapa master lama pada induk yang sama.');
                return null;
            }
            if ($matches->count() > 1) {
                $this->issue($row, 'legacy_duplicate', 'Kode, induk dan nama '.$keys['kode'].' cocok pada beberapa ID lama. Register memakai master #'.$matches->first()->id.'.');
            }
        }
        $existing = $matches->first();
        if (! $existing) {
            return DB::table($table)->insertGetId($keys + $attributes + ['nama' => $name]);
        }
        foreach ($attributes as $column => $value) {
            if ($existing->$column === null) {
                DB::table($table)->where('id', $existing->id)->update([$column => $value]);
            } elseif ((int) $existing->$column !== $value) {
                $this->issue($row, 'parent_conflict', 'Induk master berbeda untuk kode '.$keys['kode'].'.');
                return null;
            }
        }
        if (PlanningWorkbook::key((string) $existing->nama) !== PlanningWorkbook::key($name)) {
            $this->issue($row, 'name_variant', 'Nama sumber berbeda dari master untuk kode '.$keys['kode'].'.');
        }

        return $existing->id;
    }

    private function scope(string $type, ?int $id = null): int
    {
        $identity = $type.($id ? ':'.$id : '');
        if (! isset($this->scopes[$identity])) {
            $this->scopes[$identity] = DB::table('planning_scopes')->where('identity', $identity)->value('id')
                ?? DB::table('planning_scopes')->insertGetId(['identity' => $identity] + ($id ? [$type.'_id' => $id] : []));
        }

        return $this->scopes[$identity];
    }

    private function outcome(int $scope, string $name): int
    {
        $key = ['scope_id' => $scope, 'name_key' => hash('sha256', PlanningWorkbook::key($name))];

        return DB::table('planning_outcomes')->where($key)->value('id')
            ?? DB::table('planning_outcomes')->insertGetId($key + ['name' => $name]);
    }

    private function indicator(int $scope, string $name, ?int $outcome, int $row): int
    {
        $unit = null;
        if (preg_match('/^(.+)\s+\(([^()]{1,110})\)$/us', $name, $match)) {
            [, $name, $unit] = $match;
            if (in_array(PlanningWorkbook::key($unit), ['%', 'persen', 'persentase'], true)) {
                $unit = '%';
            }
        }
        $key = ['scope_id' => $scope, 'identity' => hash('sha256', PlanningWorkbook::key($name).'|'.PlanningWorkbook::key($unit ?? ''))];
        $id = DB::table('planning_indicators')->where($key)->value('id')
            ?? DB::table('planning_indicators')->insertGetId($key + ['name' => trim($name), 'unit' => $unit]);
        if ($outcome) {
            DB::table('planning_indicator_outcomes')->insert([
                'indicator_id' => $id, 'outcome_id' => $outcome, 'source_row_id' => $row,
            ]);
        }

        return $id;
    }

    private function fact(string $table, int $entity, int $year, int $quarter, string $measure, int $row, string $column, array $cells, bool $notReported = false): void
    {
        $numeric = PlanningWorkbook::number($cells, $column, $notReported);
        $key = implode(':', [$entity, $year, $quarter, $measure]);
        $previous = $this->facts[$table][$key] ?? null;
        if (in_array($numeric['value_status'], ['review', 'uncalculated', 'outside_period'], true)) {
            $this->issue($row, 'value_review', $column.' perlu diverifikasi untuk '.$measure.'.');
        }
        if ($previous) {
            if ($previous['value_status'] === 'conflict') {
                return;
            }
            if ($previous['value_status'] === $numeric['value_status']
                && ($previous['value'] === $numeric['value'] || ($previous['value'] !== null && $numeric['value'] !== null
                    && BigDecimal::of($previous['value'])->isEqualTo($numeric['value'])))) {
                return;
            }
            if ($numeric['value_status'] === 'blank') {
                return;
            }
            if ($previous['value_status'] !== 'blank') {
                $this->issue($previous['source_row_id'], 'value_conflict', 'Nilai bertentangan dengan baris lain untuk '.$measure.' '.$year.' TW '.$quarter.'.');
                $this->issue($row, 'value_conflict', 'Nilai bertentangan dengan baris lain untuk '.$measure.' '.$year.' TW '.$quarter.'.');
                $numeric = ['value' => null, 'value_status' => 'conflict'];
            }
        }
        $this->facts[$table][$key] = $numeric + [
            $table === 'planning_finance' ? 'scope_id' : 'indicator_id' => $entity,
            'document_id' => $this->document, 'source_row_id' => $row, 'source_column' => $column,
            'year' => $year, 'quarter' => $quarter, 'measure' => $measure,
        ];
    }

    private function reconcile(string $family): array
    {
        $groups = DB::table('planning_finance as f')->join('planning_scopes as s', 's.id', '=', 'f.scope_id')
            ->where('f.document_id', $this->document)->where('f.value_status', 'reported')
            ->whereIn('f.measure', $family === 'renstra' ? ['indicative'] : ['rkpd_target', 'quarter_actual', 'cumulative'])
            ->where(fn ($query) => $query->whereNotNull('s.urusan_id')->orWhereNotNull('s.program_id')->orWhere('s.identity', 'kabupaten'))
            ->groupBy('f.year', 'f.quarter', 'f.measure')
            ->get([
                'f.year', 'f.quarter', 'f.measure',
                DB::raw("MAX(CASE WHEN s.identity = 'kabupaten' THEN f.value END) AS source_total"),
                DB::raw('SUM(CASE WHEN s.urusan_id IS NOT NULL THEN f.value END) AS fields_total'),
                DB::raw('SUM(CASE WHEN s.program_id IS NOT NULL THEN f.value END) AS programs_total'),
            ]);
        foreach ($groups as $group) {
            $label = $group->measure.' '.$group->year.' TW '.$group->quarter;
            foreach (['fields_total', 'programs_total'] as $column) {
                if ($group->source_total === null || $group->$column === null || ! $this->sameAmount($group->source_total, $group->$column)) {
                    $this->issue(null, 'total_difference', 'Rekonsiliasi '.$label.' / '.$column.': dokumen '.($group->source_total ?? 'kosong').', rincian '.($group->$column ?? 'kosong').'.');
                }
            }
        }

        if ($family === 'rkpd') {
            $cumulative = $groups->firstWhere('measure', 'cumulative');
            $quarters = $groups->where('measure', 'quarter_actual')->where('quarter', '<=', $cumulative->quarter ?? 0);
            if ($cumulative?->source_total !== null && $quarters->count() === (int) $cumulative->quarter) {
                $sum = $quarters->reduce(fn (BigDecimal $total, $quarter) => $total->plus($quarter->source_total ?? 0), BigDecimal::zero());
                if (! $this->sameAmount((string) $sum, $cumulative->source_total)) {
                    $this->issue(null, 'quarter_difference', 'Jumlah realisasi triwulan '.$sum.' berbeda dari realisasi kumulatif sumber '.$cumulative->source_total.'.');
                }
            }
        }

        return $groups->map(fn ($group) => (array) $group)->all();
    }

    private function sameAmount(string $left, string $right): bool
    {
        return BigDecimal::of($left)->toScale(2, RoundingMode::HalfUp)->isEqualTo(
            BigDecimal::of($right)->toScale(2, RoundingMode::HalfUp)
        );
    }

    private function v(array $cells, string $column): string
    {
        return PlanningWorkbook::value($cells, $column);
    }

    private function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function issue(?int $row, string $code, string $message): void
    {
        $this->issues[] = ['document_id' => $this->document, 'source_row_id' => $row, 'code' => $code, 'message' => $message];
    }
}
