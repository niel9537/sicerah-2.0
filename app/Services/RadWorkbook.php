<?php

namespace App\Services;

use App\Models\RadIndicator;
use App\Models\RadOpd;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;

class RadWorkbook
{
    public function __construct(private RadDataService $data) {}

    public function columns(): array
    {
        $text = RadIndicator::TEXT_FIELDS;

        return ['no_opd' => 'Nomor urut OPD', 'id_master' => 'Kode indikator']
            + array_slice($text, 0, 5, true) + RadIndicator::VALUE_FIELDS
            + array_slice($text, 5, null, true) + ['revision' => 'Versi'];
    }

    public function template(User $user, $records): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('RAD PGBPSDL');
        $sheet->setCellValue('A1', 'RAD PGBPSDL — lembar pengisian OPD');
        $sheet->setCellValue('A2', 'Isi capaian 2020-2026, realisasi TW III 2026, dan satu target per tahun 2026-2029. Isi 0 jika belum tersedia.');
        $sheet->setCellValue('A3', 'Sel angka kosong ditolak. Sel teks kosong mempertahankan data lama; [HAPUS] hanya untuk teks.');
        $sheet->setCellValue('A4', 'Pertahankan kode indikator dan versi. Unggah kembali melalui menu Impor Excel untuk memeriksa perubahan.');
        $columns = $this->columns();
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->fromArray(array_values($columns), null, 'A5', true);
        $sheet->getStyle("A5:{$last}5")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A5:{$last}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('861827');
        $sheet->getStyle("A5:{$last}5")->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(5)->setRowHeight(45);
        $row = 6;
        foreach ($records as $record) {
            foreach (array_keys($columns) as $index => $field) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$row;
                $value = $record->getAttribute($field);
                if ($value !== null) {
                    $numeric = array_key_exists($field, RadIndicator::VALUE_FIELDS) || in_array($field, ['revision', 'no_opd']);
                    $sheet->setCellValueExplicit($cell, $value, $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                    if (array_key_exists($field, RadIndicator::VALUE_FIELDS)) {
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.00');
                    }
                }
                $editable = $user->isRadOperator() ? in_array($field, RadIndicator::operatorFields(), true) : ! in_array($field, ['id_master', 'revision']);
                if ($editable) {
                    $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
                    $sheet->getStyle($cell)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
                }
            }
            $row++;
        }
        foreach (array_keys($columns) as $index => $field) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($letter)->setWidth(array_key_exists($field, RadIndicator::VALUE_FIELDS) ? 18 : 35);
        }
        $sheet->getColumnDimension('A')->setWidth(12);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(55);
        $sheet->getStyle('A6:'.$last.max(6, $row - 1))->getAlignment()->setWrapText(true)->setVertical('top');
        $sheet->getDefaultRowDimension()->setRowHeight(60);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(24);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(24);
        $sheet->freezePane('D6');
        $sheet->setAutoFilter('A5:'.$last.max(5, $row - 1));
        $sheet->setShowGridlines(false);
        if ($user->isRadOperator()) {
            $sheet->getProtection()->setSheet(true)->setAutoFilter(false)->setSelectLockedCells(false);
        }

        return $book;
    }

    public function export($records): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Data RAD PGBPSDL');
        $columns = ['id_master' => 'Kode', 'opd_instansi' => 'OPD / instansi',
            'indikator_kebutuhan_data' => 'Indikator', 'satuan' => 'Satuan']
            + array_intersect_key(RadIndicator::VALUE_FIELDS, array_flip(RadIndicator::INPUT_VALUE_FIELDS))
            + ['status_keterisian_capaian' => 'Ketersediaan data',
                'sumber_data_periode_bukti' => 'Catatan sumber',
                'sumber_eksternal_periode_bukti_tambahan' => 'Sumber tambahan',
                'kelengkapan' => 'Kelengkapan'];
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->fromArray(array_values($columns), null, 'A1', true);
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $row = 2;
        foreach ($records as $record) {
            foreach (array_keys($columns) as $index => $field) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$row;
                $value = $field === 'kelengkapan' ? ($record->missingValueFields() ? 'Belum lengkap' : 'Lengkap') : $record->getAttribute($field);
                if ($value === null) continue;
                $numeric = in_array($field, RadIndicator::INPUT_VALUE_FIELDS, true);
                $sheet->setCellValueExplicit($cell, $value, $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                if ($numeric) $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $row++;
        }
        foreach (array_keys($columns) as $index => $field) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($letter)->setWidth(match ($field) {
                'indikator_kebutuhan_data' => 55,
                'opd_instansi', 'sumber_data_periode_bukti', 'sumber_eksternal_periode_bukti_tambahan' => 38,
                default => 18,
            });
        }
        $sheet->freezePane('E2');
        $sheet->setAutoFilter('A1:'.$last.max(1, $row - 1));
        $sheet->setShowGridlines(false);
        return $book;
    }

    public function preview(string $path, User $user): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $worksheets = $reader->listWorksheetInfo($path);
        $info = collect($worksheets)->firstWhere('worksheetName', 'RAD PGBPSDL')
            ?? collect($worksheets)->firstWhere('worksheetName', 'Matriks Gabungan') ?? $worksheets[0];
        if ($info['totalRows'] > 2000 || $info['totalColumns'] > 64) {
            throw ValidationException::withMessages(['file' => 'Gunakan maksimal 2.000 baris dan 64 kolom pada lembar RAD.']);
        }
        $reader->setLoadSheetsOnly($info['worksheetName']);
        $reader->setReadEmptyCells(false);
        $book = $reader->load($path);
        try {
            return $this->readSheet($book->getSheetByName($info['worksheetName']), $user);
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function readSheet($sheet, User $user): array
    {
        $aliases = [];
        foreach ($this->columns() as $key => $label) {
            $aliases[Str::slug($key, '_')] = $key;
            $aliases[Str::slug($label, '_')] = $key;
        }
        $aliases += ['id_master' => 'id_master', 'no_opd' => 'no_opd', '_versi' => 'revision',
            'capaian_2026_ansit_draft' => 'capaian_2026_ansit_draft',
            'definisi_operasional_rancangan' => 'definisi_operasional_rancangan'];
        $header = [];
        $start = 0;
        for ($row = 1; $row <= min(20, $sheet->getHighestDataRow()); $row++) {
            $candidate = [];
            for ($col = 1; $col <= Coordinate::columnIndexFromString($sheet->getHighestDataColumn()); $col++) {
                $label = Str::slug(trim((string) $sheet->getCell([$col, $row])->getValue()), '_');
                if (isset($aliases[$label])) {
                    if (in_array($aliases[$label], $candidate, true)) {
                        throw ValidationException::withMessages(['file' => "Kolom {$label} muncul dua kali pada baris {$row}."]);
                    }
                    $candidate[$col] = $aliases[$label];
                }
            }
            if (in_array('id_master', $candidate, true)) {
                $header = $candidate;
                $start = $row + 1;
                break;
            }
        }
        if (! $header) {
            throw ValidationException::withMessages(['file' => 'Kolom Kode indikator / id_master tidak ditemukan. Gunakan template dari menu RAD.']);
        }

        $plan = [];
        $errors = [];
        $seen = [];
        $unchanged = 0;
        $records = RadIndicator::visibleTo($user)->get()->keyBy('id_master');
        $opds = RadOpd::all()->keyBy(fn ($opd) => mb_strtolower(trim($opd->nama)));
        for ($row = $start; $row <= $sheet->getHighestDataRow(); $row++) {
            $values = [];
            $blankNumbers = [];
            foreach ($header as $column => $field) {
                $cell = $sheet->getCell([$column, $row]);
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $errors[] = "Baris {$row}, {$field} berisi rumus. Salin sebagai nilai sebelum unggah.";
                }
                $value = $cell->getValue();
                if ($value !== null && trim((string) $value) !== '') {
                    $values[$field] = trim((string) $value);
                } elseif (in_array($field, RadIndicator::INPUT_VALUE_FIELDS, true)) {
                    $blankNumbers[$field] = null;
                }
            }
            if (! $values) {
                continue;
            }
            $values += $blankNumbers;
            $code = $values['id_master'] ?? '';
            if ($code === '' || isset($seen[$code])) {
                $errors[] = "Baris {$row}, kode indikator kosong atau berulang ({$code}).";
                continue;
            }
            $seen[$code] = true;
            $record = $records->get($code);
            if (! $record && $user->isRadOperator()) {
                $errors[] = "Baris {$row}, {$code} tidak terdaftar untuk OPD Anda.";
                continue;
            }
            $revision = $record?->revision;
            if ($record && in_array('revision', $header, true)
                && (! isset($values['revision']) || ! ctype_digit($values['revision']) || (int) $values['revision'] !== $revision)) {
                $errors[] = "Baris {$row}, versi {$code} sudah berubah atau kosong. Unduh template terbaru.";
                continue;
            }
            unset($values['revision']);
            $patch = [];
            foreach ($values as $field => $value) {
                if ($field === 'id_master' && $record) {
                    continue;
                }
                if ($user->isRadOperator() && ! in_array($field, RadIndicator::operatorFields(), true)) {
                    if (trim((string) $record->getAttribute($field)) !== $value) {
                        $errors[] = "Baris {$row}, {$field} adalah referensi yang hanya dapat diubah admin.";
                    }
                    continue;
                }
                if ($field === 'opd_instansi') {
                    $opd = $opds->get(mb_strtolower($value));
                    if (! $opd) {
                        $errors[] = "Baris {$row}, OPD {$value} belum terdaftar dalam RAD.";
                    } else {
                        $patch['rad_opd_id'] = $opd->id;
                    }
                } else {
                    $patch[$field] = $value === '[HAPUS]' ? null : $value;
                }
            }
            try {
                $patch = $this->data->validatePatch($patch, $user, ! $record);
                $this->data->validateCompleteValues($patch, $record);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $messages) {
                    $errors[] = "Baris {$row}, {$code} — ".implode(' ', $messages);
                }
                continue;
            }
            unset($patch['opd_instansi']);
            $changes = $record ? array_filter($patch, fn ($value, $key) => (string) $value !== (string) $record->getAttribute($key), ARRAY_FILTER_USE_BOTH) : $patch;
            if (! $changes) {
                $unchanged++;
                continue;
            }
            $plan[] = ['id' => $record?->id, 'code' => $code, 'title' => $patch['indikator_kebutuhan_data'] ?? $record?->indikator_kebutuhan_data,
                'revision' => $revision, 'create' => ! $record, 'patch' => $patch, 'columns' => array_keys($changes),
                'changes' => collect($changes)->map(fn ($value, $field) => [
                    'field' => $this->columns()[$field] ?? 'OPD / instansi',
                    'before' => $record?->getAttribute($field), 'after' => $value,
                ])->values()->all()];
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 30)]);
        }
        if (! $seen) {
            throw ValidationException::withMessages(['file' => 'Lembar Excel tidak memuat baris indikator.']);
        }

        return ['plan' => $plan, 'unchanged' => $unchanged, 'without_version' => ! in_array('revision', $header, true),
            'created' => count(array_filter($plan, fn ($row) => $row['create'])),
            'updated' => count(array_filter($plan, fn ($row) => ! $row['create']))];
    }
}
