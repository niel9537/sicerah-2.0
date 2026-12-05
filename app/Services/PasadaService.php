<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PasadaService
{
    public const API = 'https://backend-sdi.sumutprov.go.id/pasadaapi/api';

    public const PORTAL = 'https://pasada.sumutprov.go.id/';

    public const REGIONS = ['nias-barat' => 'Nias Barat', 'sumut' => 'Sumatera Utara'];

    private const OTHER_REGIONS = '/\b(?:nias|mandailing natal|tapanuli (?:selatan|tengah|utara)|toba|labuhan\s?batu(?: selatan| utara)?|asahan|simalungun|dairi|karo|deli serdang|langkat|humbang hasundutan|pakpak bharat|samosir|serdang bedagai|batu\s?bara|padang lawas(?: utara)?|sibolga|tanjung\s?balai|pematang\s?siantar|tebing tinggi|medan|binjai|padang\s?sidimpuan|gunung\s?sitoli)\b/iu';

    private const PROVINCE = '/\b(?:sumatera utara|sumatra utara|sumut)/iu';

    private const DISTRICT_BREAKDOWN = '/\b(?:kabupaten|kab\.?|kota)\s*(?:\/|dan|atau|-)\s*kota\b|\b(?:menurut|berdasarkan|per|tiap|antar)\s+(?:kabupaten|kab\.?|kota|kecamatan|desa)\b/iu';

    public function catalog(string $feed, bool $refresh = false): array
    {
        return $this->snapshot("catalog:$feed", function () use ($feed) {
            $path = match ($feed) {
                'publikasi' => '/publikasis',
                'nias-barat' => '/tabel-sektoral-builders/filter/wilayah/1225',
                'sumut' => '/tabel-sektoral-builders/order/terbaru',
            };

            $payload = $this->get($path, ['per_page' => 100]);
            $rows = $this->listingRows($payload);
            // The provincial table feed is an editorial window of the 100 most recent releases.
            if ($feed !== 'sumut') {
                $lastPage = min(5, (int) ($payload['meta']['last_page'] ?? 1));
                for ($page = 2; $page <= $lastPage; $page++) {
                    $rows = array_merge($rows, $this->listingRows(
                        $this->get($path, ['per_page' => 100, 'page' => $page])
                    ));
                }
            }

            return collect($rows)->filter(fn ($row) => is_array($row))
                ->map(fn (array $row) => $this->item($row, $feed))->filter()
                ->unique('id')->sortByDesc('date')->values()->all();
        }, $refresh);
    }

    public function table(string $region, int $id): array
    {
        $catalog = $this->catalog($region);
        $item = collect($catalog['data'] ?? [])->firstWhere('id', $id);

        if (!$item) {
            return ['item' => null, 'unavailable' => $catalog['data'] === null];
        }

        $table = $this->snapshot("table:$region:$id", function () use ($region, $id) {
            $data = $this->get("/tabel-sektoral-builders/data/$id")['data'] ?? [];
            $fields = $data['jsonData']['fields'] ?? null;
            $rows = $data['jsonData']['data'] ?? null;
            if (!is_array($fields) || !is_array($rows)) {
                throw new RuntimeException('Format tabel PASADA tidak dikenali.');
            }

            $fields = array_values(array_filter($fields, 'is_string'));
            $hasArea = array_intersect($fields, ['nama_wilayah', 'kode_wilayah_dagri', 'kode_wilayah_bps']) !== [];
            $aggregate = $region === 'sumut' && empty($data['is_gis']) && count($rows) === 1
                && !preg_grep('/wilayah|kabupaten|kota|kecamatan|desa|kelurahan/iu', $fields);
            $rows = array_values(array_filter($rows, fn ($row) => is_array($row) && (
                $hasArea ? $this->matchesArea($row, $region) : $aggregate
            )));
            $fields = array_values(array_diff($fields, ['nomor', 'kode_wilayah_dagri', 'kode_wilayah_bps']));

            return compact('fields', 'rows');
        });

        return ['item' => $item, 'unavailable' => $table['data'] === null, 'table' => $table];
    }

    private function listingRows(array $payload): array
    {
        if (!array_key_exists('data', $payload) || ($payload['data'] !== null && !is_array($payload['data']))) {
            throw new RuntimeException('Format katalog PASADA tidak dikenali.');
        }

        return $payload['data'] ?? [];
    }

    private function item(array $row, string $feed): ?array
    {
        $publication = $feed === 'publikasi';
        $title = trim((string) ($row[$publication ? 'nama_publikasi' : 'nama_tabel'] ?? ''));
        $source = trim((string) ($publication ? ($row['organisasi']['nama'] ?? '') : ($row['opd'] ?? '')));
        $id = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!$id || $title === '' || preg_match(self::OTHER_REGIONS, preg_replace('/\bnias\s+barat\b/iu', '', $title))) {
            return null;
        }

        $local = preg_match('/\bnias\s+barat\b/iu', $title);
        $breakdown = preg_match(self::DISTRICT_BREAKDOWN, $title);

        if ($publication) {
            if ($breakdown || (!$local && !preg_match(self::PROVINCE, $title) && !preg_match(self::PROVINCE, $source))) {
                return null;
            }
        } elseif ($feed === 'nias-barat' ? (!$local && !$breakdown) : ($local || $breakdown || !preg_match(self::PROVINCE, $title))) {
            return null;
        }

        $region = $local || $feed === 'nias-barat' ? 'nias-barat' : 'sumut';
        $cover = $publication ? ($row['thumbnail_url'] ?? null) : null;
        if (!is_string($cover) || !str_starts_with($cover, 'https://backend-sdi.sumutprov.go.id/storage/thumbnails/')) {
            $cover = null;
        }

        return [
            'id' => $id,
            'title' => $title,
            'source' => $source,
            'region' => $region,
            'date' => substr((string) ($row[$publication ? 'tanggal_upload' : 'release_at'] ?? ''), 0, 10),
            'cover' => $cover,
            'download' => $publication ? self::API."/publikasi/download/$id" : null,
        ];
    }

    private function matchesArea(array $row, string $region): bool
    {
        $name = trim((string) ($row['nama_wilayah'] ?? ''));
        $code = str_replace('.', '', trim((string) ($row['kode_wilayah_dagri'] ?? $row['kode_wilayah_bps'] ?? '')));
        $namePattern = $region === 'nias-barat'
            ? '/^(?:(?:kabupaten|kab\.?)\s+)?nias\s+barat$/iu'
            : '/^(?:provinsi\s+)?(?:sumatera utara|sumatra utara|sumut)$/iu';

        return ($name !== '' || $code !== '')
            && ($name === '' || preg_match($namePattern, $name))
            && ($code === '' || $code === ($region === 'nias-barat' ? '1225' : '12'));
    }

    private function get(string $path, array $query = []): array
    {
        $response = Http::acceptJson()->connectTimeout(2)->timeout(5)
            ->withOptions(['verify' => config('services.pasada.ca_bundle') ?: true])
            ->get(self::API.$path, $query);
        $payload = $response->json();

        if (!$response->ok() || !is_array($payload)) {
            throw new RuntimeException('API PASADA tidak dapat diakses.');
        }

        return $payload;
    }

    private function snapshot(string $name, callable $load, bool $refresh = false): array
    {
        $cache = Cache::store(config('services.pasada.cache_store'));
        $key = "pasada:v1:$name";
        $saved = $cache->get($key, ['data' => null, 'retrieved_at' => null]);
        $stale = !$saved['retrieved_at'] || $saved['retrieved_at'] <= now()->subMinutes(15)->timestamp;

        if (!$refresh && (!$stale || $cache->has("$key:retry"))) {
            return $saved + ['stale' => $stale];
        }

        return $cache->lock("$key:lock", 30)->get(function () use ($cache, $key, $load, $refresh, $saved) {
            $current = $cache->get($key, $saved);
            if (!$refresh && ($current['retrieved_at'] > now()->subMinutes(15)->timestamp || $cache->has("$key:retry"))) {
                return $current + ['stale' => $current['retrieved_at'] <= now()->subMinutes(15)->timestamp];
            }

            try {
                $current = ['data' => $load(), 'retrieved_at' => now()->timestamp];
                $cache->put($key, $current, now()->addDays(7));
                $cache->forget("$key:retry");

                return $current + ['stale' => false];
            } catch (RuntimeException|ConnectionException) {
                $cache->put("$key:retry", true, now()->addMinute());

                return $current + ['stale' => true];
            }
        }) ?: $saved + ['stale' => $stale || $refresh];
    }
}
