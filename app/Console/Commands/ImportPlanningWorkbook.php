<?php

namespace App\Console\Commands;

use App\Services\PlanningImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportPlanningWorkbook extends Command
{
    protected $signature = 'planning:import {files* : File XLSX RPJMD/Renstra lalu evaluasi RKPD} {--document-version= : Versi sumber} {--owner= : Pemilik dokumen} {--dry-run : Rekonsiliasi tanpa menyimpan perubahan}';

    protected $description = 'Impor dan rekonsiliasi dokumen perencanaan pembangunan';

    public function handle(PlanningImporter $importer): int
    {
        $preview = $this->option('dry-run');
        if ($preview) {
            DB::beginTransaction();
        }
        try {
            foreach ($this->argument('files') as $file) {
                if (! is_file($file) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'xlsx') {
                    $this->error('File XLSX tidak ditemukan: '.$file);
                    return self::FAILURE;
                }
                $version = $this->option('document-version') ?: substr(hash_file('sha256', $file), 0, 12);
                $report = $importer->import($file, $version, $this->option('owner'));
                $this->line(json_encode(['file' => basename($file)] + $report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            }
        } catch (Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        } finally {
            if ($preview) {
                DB::rollBack();
            }
        }

        return self::SUCCESS;
    }
}
