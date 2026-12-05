<?php

namespace App\Http\Controllers;

use App\Models\CitizenProposal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Cache;

class CitizenProposalController extends Controller
{
    public const CATEGORIES = ['Infrastruktur', 'Air Bersih & Sanitasi', 'Lingkungan', 'Pendidikan', 'Kesehatan', 'Lainnya'];

    public function index(Request $request)
    {
        $query = CitizenProposal::whereIn('status', ['pending', 'published'])->withCount(['comments' => fn ($q) => $q->whereIn('status', ['pending', 'published'])])->with(['comments' => fn ($q) => $q->whereIn('status', ['pending', 'published'])->oldest()]);
        if ($request->filled('q')) {
            $term = mb_substr(trim((string) $request->q), 0, 100);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('village', 'like', "%{$term}%")
                ->orWhere('district', 'like', "%{$term}%"));
        }
        $proposals = $query->latest()->paginate(10)->withQueryString();
        $mapPoints = CitizenProposal::whereIn('status', ['pending', 'published'])->latest()->limit(300)
            ->get(['id', 'title', 'category', 'village', 'status', 'latitude', 'longitude'])
            ->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'category' => $p->category, 'village' => $p->village, 'status' => $p->status, 'lat' => (float) $p->latitude, 'lng' => (float) $p->longitude]);
        $villages = $this->villages();
        return view('citizen.index', compact('proposals', 'mapPoints', 'villages'));
    }

    public function show(CitizenProposal $proposal)
    {
        abort_unless(in_array($proposal->status, ['pending', 'published'], true), 404);
        $comments = $proposal->comments()->whereIn('status', ['pending', 'published'])->oldest()->paginate(20);
        return view('citizen.show', compact('proposal', 'comments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'title' => ['required', 'string', 'min:8', 'max:160'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'village' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'latitude' => ['required', 'numeric', 'between:-1.5,2.5'],
            'longitude' => ['required', 'numeric', 'between:96,99'],
        ]);
        $validVillage = $this->villages()->contains(fn ($v) => $v['district'] === $data['district'] && $v['village'] === $data['village']);
        if (! $validVillage) throw \Illuminate\Validation\ValidationException::withMessages(['village' => 'Desa tidak sesuai dengan kecamatan yang dipilih.']);
        $data['status'] = 'pending';
        CitizenProposal::create($data);
        return redirect()->route('citizen.index')->with('success', 'Usulan langsung tampil di daftar dan peta dengan status belum ditinjau.');
    }

    public function comment(Request $request, CitizenProposal $proposal)
    {
        abort_unless(in_array($proposal->status, ['pending', 'published'], true), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'body' => ['required', 'string', 'min:3', 'max:1500'],
        ]);
        $proposal->comments()->create($data + ['status' => 'pending']);
        return back()->with('success', 'Komentar langsung tampil dengan status belum ditinjau.');
    }

    private function villages(): \Illuminate\Support\Collection
    {
        return Cache::remember('citizen-villages-v1', 86400, function () {
            $geojson = json_decode(file_get_contents(public_path('data/gis/nias-barat-desa.geojson')), true);
            return collect($geojson['features'] ?? [])->map(fn ($feature) => [
                'district' => trim((string) ($feature['properties']['WADMKC'] ?? '')),
                'village' => trim((string) ($feature['properties']['WADMKD'] ?? '')),
            ])->filter(fn ($v) => $v['district'] !== '' && $v['village'] !== '')
                ->unique(fn ($v) => $v['district'].'|'.$v['village'])
                ->sortBy(fn ($v) => $v['district'].'|'.$v['village'])->values();
        });
    }
}
