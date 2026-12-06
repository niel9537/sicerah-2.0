<?php
// Usage: php scripts/extract-renja-reference.php path/to/HASIL_VERIFIKASI.xlsx
require dirname(__DIR__).'/vendor/autoload.php';
$source = $argv[1] ?? throw new RuntimeException('Workbook diperlukan.');
$sheet = PhpOffice\PhpSpreadsheet\IOFactory::load($source)->getSheetByName('KERTAS KERJA DESK');
if (!$sheet) throw new RuntimeException('Sheet KERTAS KERJA DESK tidak ditemukan.');
$rows = [];
foreach ($sheet->toArray() as $index => $row) {
    $values = array_values(array_filter($row, fn ($v) => $v !== null && trim((string)$v) !== ''));
    if ($values) $rows[$index + 1] = $values;
}
$data = ['file' => basename($source), 'sheet' => $sheet->getTitle(), 'sha256' => hash_file('sha256', $source), 'rows' => $rows];
$directory = dirname(__DIR__).'/resources/data';
if (!is_dir($directory)) mkdir($directory, 0775, true);
file_put_contents($directory.'/renja-verification.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo "Ketentuan desk disalin dengan checksum sumber.\n";
