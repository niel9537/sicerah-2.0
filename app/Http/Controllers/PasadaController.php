<?php

namespace App\Http\Controllers;

use App\Services\PasadaService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class PasadaController extends Controller
{
    private const FEEDS = [
        'nias-barat' => 'Tabel Nias Barat',
        'sumut' => 'Tabel Sumatera Utara',
        'publikasi' => 'Publikasi',
    ];

    public function index(Request $request, PasadaService $pasada)
    {
        $filters = $request->validate([
            'wilayah' => ['nullable', Rule::in(array_keys(PasadaService::REGIONS))],
            'kategori' => ['nullable', Rule::in(['tabel', 'publikasi'])],
            'q' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);
        $region = $filters['wilayah'] ?? 'nias-barat';
        $category = $filters['kategori'] ?? 'tabel';
        $keyword = trim($filters['q'] ?? '');
        $page = (int) ($filters['page'] ?? 1);
        $catalog = $pasada->catalog($category === 'tabel' ? $region : 'publikasi');
        $matches = collect($catalog['data'] ?? [])->where('region', $region)
            ->filter(fn ($item) => $keyword === '' || mb_stripos($item['title'].' '.$item['source'], $keyword) !== false);
        $items = new LengthAwarePaginator($matches->forPage($page, 12)->values(), $matches->count(), 12, $page, [
            'path' => route('pasada.index'),
            'query' => ['wilayah' => $region, 'kategori' => $category, 'q' => $keyword],
        ]);

        return response()->view('pasada.index', compact('region', 'category', 'keyword', 'catalog', 'items'),
            $catalog['data'] === null ? 503 : 200);
    }

    public function table(string $wilayah, int $id, PasadaService $pasada)
    {
        $result = $pasada->table($wilayah, $id);
        abort_if(!$result['item'] && !$result['unavailable'], 404);

        return response()->view('pasada.table', $result + ['region' => $wilayah], $result['unavailable'] ? 503 : 200);
    }

    public function admin(PasadaService $pasada)
    {
        $feeds = [];
        foreach (self::FEEDS as $key => $label) {
            $feeds[$key] = $pasada->catalog($key) + ['label' => $label];
        }

        return view('pasada.admin', compact('feeds'));
    }

    public function refresh(Request $request, PasadaService $pasada)
    {
        $validated = $request->validate(['feed' => ['required', Rule::in(array_keys(self::FEEDS))]]);
        $result = $pasada->catalog($validated['feed'], refresh: true);

        return to_route('cms.pasada.index')->with(
            $result['stale'] ? 'error' : 'success',
            $result['stale'] ? 'API PASADA belum dapat diperbarui. Silakan coba lagi.' : 'Katalog PASADA berhasil diperbarui.'
        );
    }
}
