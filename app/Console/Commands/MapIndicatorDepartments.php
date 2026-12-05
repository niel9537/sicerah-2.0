<?php

namespace App\Console\Commands;

use App\Services\IndicatorOpdMapping;
use App\Services\IndicatorWorkbook;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MapIndicatorDepartments extends Command
{
    protected $signature = 'indikator:petakan-opd {--periksa : Hitung hasil tanpa menyimpan perubahan}';

    protected $description = 'Petakan OPD pengampu berdasarkan sumber RPJMD dan RENSTRA yang sudah diimpor';

    public function handle(IndicatorOpdMapping $mapping): int
    {
        $version = DB::table('indikator_riwayat_impor')->where('kelompok', IndicatorWorkbook::BANK_SHEET)->latest('id')->value('versi');
        if (! $version) {
            $this->error('Sumber Bank Data IKD belum diimpor.');

            return self::FAILURE;
        }

        $stats = DB::transaction(fn () => $mapping->sync($version, ! $this->option('periksa')), 3);
        $this->line(json_encode($stats, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
