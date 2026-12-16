<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->load();

$connection = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_DATABASE']),
    $_ENV['DB_USERNAME'],
    $_ENV['DB_PASSWORD'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$output = dirname(__DIR__).'/database/sql/rad-pgbpsdl-current.sql';
$file = fopen($output, 'wb');
if ($file === false) {
    throw new RuntimeException("Tidak dapat menulis {$output}");
}

fwrite($file, "-- Data RAD-PGBPSDL dari database lokal. Jalankan migrasi sebelum mengimpor.\n");
fwrite($file, "-- Akun pengguna, sandi, dan berkas bukti tidak disertakan.\n");
fwrite($file, "-- Setelah impor, jalankan: php artisan rad:install (membuat akun OPD baru).\n");
fwrite($file, "SET NAMES utf8mb4;\nSTART TRANSACTION;\n\n");

foreach (['rad_opds', 'rad_pgbpsdl'] as $table) {
    $rows = $connection->query("SELECT * FROM `{$table}` ORDER BY `id`");
    foreach ($rows as $row) {
        if ($table === 'rad_pgbpsdl') {
            $row['updated_by'] = null;
        }
        $columns = implode(', ', array_map(fn (string $column) => "`{$column}`", array_keys($row)));
        $values = implode(', ', array_map(
            fn ($value) => $value === null ? 'NULL' : $connection->quote((string) $value),
            array_values($row)
        ));
        fwrite($file, "INSERT INTO `{$table}` ({$columns}) VALUES ({$values});\n");
    }
    fwrite($file, "\n");
}

fwrite($file, "COMMIT;\n");
fclose($file);
echo $output, PHP_EOL;
