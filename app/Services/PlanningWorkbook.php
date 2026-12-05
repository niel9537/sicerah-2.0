<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use RuntimeException;

class PlanningWorkbook
{
    public function read(string $path): iterable
    {
        $book = (new Xlsx)->load($path);
        try {
            foreach ($book->getWorksheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getCellCollection()->getCoordinates() as $address) {
                    $cell = $sheet->getCell($address);
                    $raw = $cell->getValue();
                    if ($raw === null) {
                        continue;
                    }
                    $rows[$cell->getRow()][$cell->getColumn()] = [
                        'raw' => $raw,
                        'cached' => $cell->isFormula() ? $cell->getOldCalculatedValue() : $raw,
                        'format' => $cell->getStyle()->getNumberFormat()->getFormatCode(),
                        'type' => $cell->getDataType(),
                    ];
                }
                ksort($rows);
                $mergedAnchors = [];
                foreach ($sheet->getMergeCells() as $range) {
                    [[$firstColumn, $firstRow], [, $lastRow]] = Coordinate::rangeBoundaries($range);
                    if ($firstRow === $lastRow) {
                        continue;
                    }
                    $column = Coordinate::stringFromColumnIndex($firstColumn);
                    if (self::value($rows[$firstRow] ?? [], $column) === '') {
                        continue;
                    }
                    for ($row = $firstRow + 1; $row <= $lastRow; $row++) {
                        $mergedAnchors[$row][$column] = $firstRow;
                    }
                }
                yield [
                    'name' => $sheet->getTitle(),
                    'rows' => $rows,
                    'height' => $sheet->getHighestDataRow(),
                    'width' => Coordinate::columnIndexFromString($sheet->getHighestDataColumn()),
                    'merges' => array_values($sheet->getMergeCells()),
                    'merged_anchors' => $mergedAnchors,
                    'layout' => $this->layout($rows),
                ];
            }
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function layout(array $rows): ?array
    {
        foreach ($rows as $row => $cells) {
            $first = self::value($cells, 'A');
            if (preg_match('/^Periode Pelaksanaan\s*:\s*Triwulan\s+(IV|III|II|I)\s+Tahun\s+(20\d{2})/i', $first, $match)) {
                $period = [(int) $match[2], ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4][strtoupper($match[1])]];
            }
            if (isset($period) && self::key(self::value($cells, 'C')) === 'kode'
                && self::key(self::value($cells, 'H')) === 'indikator') {
                $fields = [];
                foreach ($cells as $column => $cell) {
                    $label = self::key((string) $cell['cached']);
                    $field = match (true) {
                        str_starts_with($label, 'target kinerja dan anggaran rkpd') => 'target',
                        str_starts_with($label, 'realisasi kinerja pada triwulan') => 'quarters',
                        str_starts_with($label, 'realisasi capaian kinerja dan anggaran rkpd') => 'cumulative',
                        str_starts_with($label, 'tingkat capaian kinerja dan realisasi anggaran rkpd') => 'achievement',
                        str_starts_with($label, 'unit skpd penanggungjawab') => 'owner',
                        str_starts_with($label, 'target rpjmd pada tahun') => 'end_target',
                        str_starts_with($label, 'realisasi capaian kinerja rpjmd sampai') => 'prior_rpjmd',
                        str_starts_with($label, 'realisasi kinerja dan anggaran rpjmd s/d') => 'rpjmd_actual',
                        str_starts_with($label, 'tingkat capaian kinerja dan realisasi anggaran rpjmd') => 'rpjmd_achievement',
                        default => null,
                    };
                    if ($field) {
                        $fields[$field] = $column;
                    }
                }
                if (array_diff(['target', 'quarters', 'cumulative', 'achievement', 'owner'], array_keys($fields))) {
                    throw new RuntimeException('Kolom wajib RKPD belum dikenali pada baris '.$row.'.');
                }
                $fields['quarters'] = [];
                foreach ($rows[$row + 1] ?? [] as $column => $cell) {
                    $quarter = array_search(strtoupper(trim((string) $cell['cached'])), [1 => 'I', 'II', 'III', 'IV'], true);
                    if ($quarter) {
                        $fields['quarters'][$quarter] = $column;
                    }
                }
                if (count($fields['quarters']) !== 4) {
                    throw new RuntimeException('Header empat triwulan RKPD belum dikenali.');
                }
                $endText = self::value($cells, $fields['end_target'] ?? null);
                preg_match('/20\d{2}/', $endText, $endYear);

                return ['family' => 'rkpd', 'year' => $period[0], 'quarter' => $period[1], 'start' => $row + 4, 'fields' => $fields, 'end_year' => (int) ($endYear[0] ?? 0)];
            }
            if (str_starts_with(self::key(self::value($cells, 'B')), 'indikator outcome')
                && preg_match('/baseline\s+(20\d{2})/i', self::value($cells, 'C'), $baseline)) {
                $years = [];
                foreach ($rows[$row + 1] ?? [] as $column => $cell) {
                    if (preg_match('/^20\d{2}$/', (string) $cell['cached'])
                        && self::key(self::value($rows[$row + 2] ?? [], $column)) === 'target'
                        && self::key(self::value($rows[$row + 2] ?? [], self::offset($column, 1))) === 'pagu') {
                        $years[(int) $cell['cached']] = $column;
                    }
                }
                if (! $years) {
                    throw new RuntimeException('Header tahun target dan pagu RPJMD/Renstra belum dikenali.');
                }
                $reference = self::value($cells, 'D');

                return ['family' => 'renstra', 'year' => min(array_keys($years)), 'quarter' => 0, 'start' => $row + 4,
                    'baseline' => (int) $baseline[1], 'reference' => preg_match('/^20\d{2}$/', $reference) ? (int) $reference : null, 'years' => $years];
            }
        }

        return null;
    }

    public static function value(array $cells, ?string $column): string
    {
        return trim((string) ($cells[$column]['cached'] ?? ''));
    }

    public static function key(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }

    public static function offset(string $column, int $offset): string
    {
        return Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($column) + $offset);
    }

    public static function number(array $cells, string $column, bool $notReported = false): array
    {
        $cell = $cells[$column] ?? [];
        $cached = $cell['cached'] ?? null;
        $value = self::value($cells, $column);

        if ($notReported) {
            return ['value' => null, 'value_status' => $value === '' ? 'not_reported' : 'outside_period'];
        }
        if ($value === '') {
            return ['value' => null, 'value_status' => ($cell['type'] ?? null) === 'f' ? 'uncalculated' : 'blank'];
        }
        if (in_array(self::key($value), ['-', '–', '—', 'n/a', 'na', 'tidak berlaku'], true)) {
            return ['value' => null, 'value_status' => 'not_applicable'];
        }
        if (is_int($cached) || is_float($cached)) {
            if (str_contains($cell['format'] ?? '', '%')) {
                $cached *= 100;
            }
            $value = rtrim(rtrim(sprintf('%.8F', $cached), '0'), '.');
        } elseif (preg_match('/^-?(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d+)?\s*%?$/', $value)) {
            $value = str_replace(['.', ',', ' ', '%'], ['', '.', '', ''], $value);
        }

        return preg_match('/^-?\d{1,17}(?:\.\d{1,8})?$/', $value)
            ? ['value' => $value, 'value_status' => 'reported']
            : ['value' => null, 'value_status' => 'review'];
    }
}
