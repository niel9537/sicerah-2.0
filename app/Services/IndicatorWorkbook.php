<?php

namespace App\Services;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class IndicatorWorkbook
{
    public const BANK_SHEET = 'IKD RPJMD';

    private const SHEETS = [
        self::BANK_SHEET => [6, 'IKD', 3, 700],
        'IKK' => [4, 'IKK', 4, 350],
        'IKU PD' => [4, 'IKU', 3, 500],
        'IKU K. DAERAH' => [5, 'IKU', 3, 550],
        'IKU K. DAERAH (2)' => [5, 'IKU', 3, 420],
        'MAKRO (3)' => [5, 'MAKRO', 3, 510],
        'Makro IIII' => [3, 'MAKRO', 3, 410],
        'MAKRO (2)' => [4, 'MAKRO', 3, 220],
        'MAKRO' => [4, 'MAKRO', 3, 220],
    ];

    private const ALIASES = [
        'tingkat kemisikinan' => 'tingkat kemiskinan',
        'indeks kualitas lingkungan hidup daerah' => 'indeks kualitas lingkungan hidup',
        'indeks kualitas lingkungan hidup iklh' => 'indeks kualitas lingkungan hidup',
        'pdrb per kapita juta' => 'pdrb per kapita',
        'penurunanan emisi grk' => 'penurunan emisi grk',
        'cakupan jaminan kesehatan nasional jkn' => 'cakupan jaminan kesehatan nasional',
        'usia harapan hidup uhh' => 'usia harapan hidup',
    ];

    private const STANDARD_UNITS = [
        'indeks pembangunan manusia', 'rasio gini', 'indeks infrastruktur',
        'indeks reformasi birokrasi', 'indeks akses keuangan daerah',
    ];

    public function read(string $path): array
    {
        $reader = new Xlsx;
        $reader->setReadDataOnly(true)->setLoadSheetsOnly(array_keys(self::SHEETS));
        $book = $reader->load($path);
        try {
            foreach (['IKD RPJMD', 'IKK', 'IKU PD', 'IKU K. DAERAH', 'MAKRO (3)'] as $required) {
                if (! $book->getSheetByName($required)) {
                    throw new \InvalidArgumentException("Bagian {$required} tidak tersedia di workbook.");
                }
            }

            $records = [];
            foreach (self::SHEETS as $title => [$start, $role, $unitColumn, $priority]) {
                $sheet = $book->getSheetByName($title);
                if (! $sheet) {
                    continue;
                }
                $group = null;
                $opdCode = $opd = null;
                $ikkSection = false;
                for ($row = $start; $row <= $sheet->getHighestDataRow(); $row++) {
                    $values = $formulas = [];
                    for ($column = 1; $column <= 14; $column++) {
                        $cell = $sheet->getCell([$column, $row]);
                        $formula = $cell->getDataType() === DataType::TYPE_FORMULA;
                        $values[$column] = $this->value($formula ? $cell->getOldCalculatedValue() : $cell->getValue());
                        if ($formula) {
                            $formulas[$column] = $cell->getValue();
                        }
                    }
                    if ($title === 'IKU PD' && preg_match('/^(\d+(?:\.\d+)+)\s*[-–]\s*(.+)$/u', $values[1] ?? '', $matches)) {
                        [, $opdCode, $opd] = $matches;
                        continue;
                    }
                    if ($title === self::BANK_SHEET && $values[1] === 'INDIKATOR KINERJA KUNCI') {
                        $ikkSection = true;
                        $group = null;
                        continue;
                    }
                    if (preg_match('/^(?:[IVX]+)$/', $values[1] ?? '') && $values[2]) {
                        $group = $values[2];
                        continue;
                    }
                    $header = $title === 'IKK' ? $values[2] : $values[1];
                    if (($title === 'IKK' || $ikkSection) && preg_match('/^\d+(?:\.\d+)+\s*[-–]\s*(.+)$/u', $header ?? '', $matches)) {
                        $group = trim($matches[1]);
                        continue;
                    }
                    if (! preg_match('/^\d+\.?$/', $values[1] ?? '') || ! $values[2] || ! $values[$unitColumn]) {
                        continue;
                    }
                    $actualRole = $ikkSection ? 'IKK' : $role;
                    $name = Str::squish($values[2]);
                    $unit = Str::squish($values[$unitColumn]);
                    $nameKey = self::nameKey($name);
                    $unitKey = self::unitKey($nameKey, $unit);
                    $records[] = [
                        'sheet' => $title, 'row' => $row, 'role' => $actualRole, 'name' => $name, 'unit' => $unit,
                        'name_key' => $nameKey, 'unit_key' => $unitKey, 'group' => $group,
                        'opd_code' => $opdCode, 'opd' => $opd,
                        'document' => $title === 'IKU PD' ? 'RENSTRA' : 'RPJMD',
                        'direction' => $title === 'IKK' && in_array(strtolower($values[3] ?? ''), ['positif', 'negatif'], true)
                            ? strtolower($values[3]) : null,
                        'priority' => $priority,
                        'values' => $values, 'formulas' => $formulas,
                        'observations' => $this->observations($title, $values, $formulas),
                    ];
                }
            }
        } finally {
            $book->disconnectWorksheets();
        }

        if (count($records) < 100) {
            throw new \InvalidArgumentException('Workbook tidak memuat matriks indikator lengkap yang diharapkan.');
        }

        return $records;
    }

    public static function nameKey(string $name): string
    {
        $key = trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($name)));

        return self::ALIASES[$key] ?? $key;
    }

    public static function unitKey(string $nameKey, ?string $unit): string
    {
        $key = mb_strtolower(Str::squish((string) $unit));
        if (in_array($key, ['persen', '%', '(%)', 'persentase'], true)) {
            return '%';
        }
        if ($nameKey === 'pdrb per kapita' && in_array($key, ['juta rupiah', 'rp juta', 'rp. juta'], true)) {
            return 'juta rupiah';
        }
        if (in_array($nameKey, self::STANDARD_UNITS, true) && in_array($key, ['poin', 'indeks', 'angka', 'nilai'], true)) {
            return 'poin';
        }

        return $key;
    }

    private function observations(string $sheet, array $v, array $formulas): array
    {
        $layout = match ($sheet) {
            'IKK' => [[2025 => 6, 2026 => 8, 2027 => 10, 2028 => 11, 2029 => 12, 2030 => 13], [2024 => 5, 2025 => 7], 9, null],
            self::BANK_SHEET, 'IKU PD' => [[2025 => 5, 2026 => 7, 2027 => 9, 2028 => 10, 2029 => 11, 2030 => 12], [2024 => 4, 2025 => 6], 8, null],
            'IKU K. DAERAH' => [[2025 => 5, 2026 => 7, 2027 => 8, 2029 => 9], [2024 => 4, 2025 => 6], null, 11],
            'IKU K. DAERAH (2)' => [[2025 => 6, 2026 => 8, 2027 => 9, 2029 => 10], [2023 => 4, 2024 => 5, 2025 => 7], null, null],
            'MAKRO (3)' => [[2025 => 6, 2026 => 8, 2027 => 10, 2029 => 11], [2023 => 4, 2024 => 5, 2025 => 7], null, 9],
            'Makro IIII' => [[2025 => 6, 2026 => 8], [2023 => 4, 2024 => 5, 2025 => 7], null, 10],
            default => [[2025 => 5, 2029 => 7], [2024 => 4, 2025 => 6], null, null],
        };
        [$targets, $actuals, $quarterColumn, $unspecified] = $layout;
        $summaryIku = in_array($sheet, ['IKU K. DAERAH', 'IKU K. DAERAH (2)'], true);
        $data = [];
        foreach (['target' => $targets, 'realisasi' => $actuals] as $kind => $periods) {
            foreach ($periods as $year => $column) {
                $value = $v[$column];
                if ($value === null || str_contains(strtoupper($formulas[$column] ?? ''), 'XLOOKUP')) {
                    continue;
                }
                // Ringkasan IKU sering mengulang kolom 2026 pada judul target 2029.
                $rankAdjustment = $summaryIku && $kind === 'target' && $year === 2029 && $value === $v[$targets[2026]] ? -300 : 0;
                $data[] = [$kind, $year, 0, $value, $rankAdjustment];
            }
        }
        if ($quarterColumn && $v[$quarterColumn] !== null && ! str_contains(strtoupper($formulas[$quarterColumn] ?? ''), 'XLOOKUP')) {
            $data[] = ['realisasi', 2026, 3, $v[$quarterColumn], 0];
        }
        if ($unspecified && $v[$unspecified] !== null) {
            $data[] = ['realisasi', 2026, null, $v[$unspecified], 0];
        }

        return $data;
    }

    private function value(mixed $value): ?string
    {
        if (! is_scalar($value) || is_bool($value)) {
            return null;
        }
        $value = trim((string) $value);

        return in_array(strtoupper($value), ['', '-', '–', '—', 'NA', 'N/A', '#N/A', '#VALUE!', '#DIV/0!', '#REF!', '#NUM!', '#NAME?'], true)
            ? null : $value;
    }
}
