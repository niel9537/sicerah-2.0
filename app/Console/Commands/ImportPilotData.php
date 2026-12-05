<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportPilotData extends Command
{
    protected $signature = 'pilot:import {path? : Lokasi paket pilot.ndjson.gz}';

    protected $description = 'Impor inventaris dan rekaman pilot versi sumber ke CMS SICERAH';

    public function handle(): int
    {
        $path = $this->argument('path') ?: database_path('data/pilot.ndjson.gz');
        if (! is_file($path) || ! $file = gzopen($path, 'rb')) {
            $this->error('Paket data pilot tidak ditemukan atau tidak dapat dibaca.');

            return self::FAILURE;
        }

        try {
            $counts = DB::transaction(function () use ($file) {
                $counts = ['source' => 0, 'record' => 0];
                $types = ['source' => 'pilot_data_sources', 'record' => 'pilot_data_records'];
                $batch = ['source' => [], 'record' => []];
                $header = json_decode(gzgets($file) ?: '', true, flags: JSON_THROW_ON_ERROR);
                if (($header['schema'] ?? null) !== 'sicerah-pilot-v1') {
                    throw new \UnexpectedValueException('Format paket pilot tidak dikenal.');
                }

                while (($line = gzgets($file)) !== false) {
                    $entry = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                    $type = $entry['type'] ?? null;
                    if (! isset($types[$type]) || ! is_array($row = $entry['row'] ?? null)) {
                        throw new \UnexpectedValueException('Jenis rekaman dalam paket pilot tidak dikenal.');
                    }
                    if ($type === 'record' && $batch['source'] !== []) {
                        DB::table($types['source'])->upsert($batch['source'], ['id'], ['id']);
                        $batch['source'] = [];
                    }

                    $json = $type === 'source' ? 'attributes' : 'metadata';
                    $row[$json] = json_encode($row[$json], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    $batch[$type][] = $row;
                    $counts[$type]++;
                    if (count($batch[$type]) >= 50) {
                        DB::table($types[$type])->upsert($batch[$type], ['id'], ['id']);
                        $batch[$type] = [];
                    }
                }

                foreach ($types as $type => $table) {
                    if ($batch[$type] !== []) {
                        DB::table($table)->upsert($batch[$type], ['id'], ['id']);
                    }
                    if ($counts[$type] !== ($header['counts'][$type] ?? null)) {
                        throw new \UnexpectedValueException('Jumlah rekaman tidak cocok dengan manifes paket.');
                    }
                }

                return $counts;
            });
        } catch (\Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            gzclose($file);
        }

        $this->info("Paket diproses: {$counts['source']} sumber dan {$counts['record']} rekaman.");

        return self::SUCCESS;
    }
}
