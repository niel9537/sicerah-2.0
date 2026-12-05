<?php

namespace App\Console\Commands;

use App\Services\ConsolidateIndicators;
use App\Services\IndicatorWorkbook;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ConsolidateIndicatorWorkbook extends Command
{
    protected $signature = 'indikator:satukan {path : Workbook IKD, IKK, IKU dan Makro} {--periksa : Baca workbook tanpa mengubah database}';

    protected $description = 'Satukan master indikator, target, dan realisasi, dengan riwayat sumber yang dapat ditelusuri';

    public function handle(IndicatorWorkbook $workbook, ConsolidateIndicators $importer): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error('Workbook tidak ditemukan.');

            return self::FAILURE;
        }

        try {
            if ($this->option('periksa')) {
                $stats = collect($workbook->read($path))->countBy('role')->all();
            } else {
                if (! Schema::hasTable('indikator_riwayat_impor') || ! Schema::hasColumn('indikator', 'baris_bank_rpjmd')) {
                    $this->error('Migrasi katalog indikator belum dijalankan.');

                    return self::FAILURE;
                }
                $stats = $importer->run($path);
            }
            $this->line(json_encode($stats, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        } catch (\Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
