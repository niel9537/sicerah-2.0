<?php

namespace App\Console\Commands;

use App\Models\Opd;
use App\Models\RadIndicator;
use App\Models\RadOpd;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class InstallRadPgbpsdl extends Command
{
    protected $signature = 'rad:install';
    protected $description = 'Memuat matriks RAD awal dan membuat akun OPD khusus RAD tanpa mengganti data yang sudah disunting.';

    public function handle(): int
    {
        $path = storage_path('app/private/rad-pgbpsdl/akun-awal.json');
        File::ensureDirectoryExists(dirname($path));
        $rows = json_decode(file_get_contents(database_path('data/rad-pgbpsdl.json')), true, 512, JSON_THROW_ON_ERROR);
        Cache::lock('rad-pgbpsdl-install', 60)->block(10, function () use ($rows, $path) {
            DB::transaction(function () use ($rows, $path) {
                $accounts = File::exists($path) ? json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR) : [];
                foreach (collect($rows)->groupBy('opd_instansi') as $name => $items) {
                    $opd = RadOpd::firstOrCreate(['nama' => $name]);
                    foreach ($items as $row) {
                        $record = RadIndicator::firstOrNew(['id_master' => $row['id_master']]);
                        if (! $record->exists) {
                            $record->fill($row)->forceFill(['rad_opd_id' => $opd->id])->save();
                        }
                    }
                    if (User::where('rad_opd_id', $opd->id)->where('rad_only', true)->exists()) {
                        continue;
                    }
                    $email = sprintf('rad.opd%02d@sicerah.local', $opd->id);
                    if (User::where('email', $email)->exists()) {
                        throw new \RuntimeException("Email {$email} sudah dipakai. Akun lama tidak diubah.");
                    }
                    $password = Str::password(length: 16, symbols: false);
                    $user = new User;
                    $user->forceFill([
                        'nama' => 'RAD · '.$name, 'email' => $email, 'password' => $password,
                        'role' => User::ROLE_OPERATOR_OPD, 'rad_only' => true, 'rad_opd_id' => $opd->id,
                        'opd_id' => Opd::where('nama', $name)->value('id'),
                        'email_verified_at' => now(),
                    ])->save();
                    $accounts[$email] = ['opd' => $name, 'email' => $email, 'password' => $password];
                }
                File::replace($path, json_encode($accounts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            });
        });
        $this->info(RadIndicator::count().' indikator dan '.RadOpd::count().' OPD/instansi tersedia.');
        $this->line('Daftar akun awal tersimpan secara privat di '.$path);

        return self::SUCCESS;
    }
}
