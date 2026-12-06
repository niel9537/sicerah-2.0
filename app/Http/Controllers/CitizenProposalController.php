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
        $query = CitizenProposal::select(['id', 'name', 'title', 'category', 'village', 'district', 'description', 'latitude', 'longitude', 'status', 'created_at', 'updated_at'])
            ->selectRaw('evidence_photo IS NOT NULL as has_evidence_photo')
            ->whereIn('status', ['pending', 'published'])->withCount(['comments' => fn ($q) => $q->whereIn('status', ['pending', 'published'])])->with(['comments' => fn ($q) => $q->whereIn('status', ['pending', 'published'])->oldest()]);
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

    public function photo(CitizenProposal $proposal)
    {
        abort_unless(in_array($proposal->status, ['pending', 'published'], true) && $proposal->evidence_photo, 404);
        return response($proposal->evidence_photo, 200, [
            'Content-Type' => $proposal->evidence_mime ?: 'image/jpeg',
            'Cache-Control' => 'public, max-age=86400',
        ]);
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
            'evidence_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'latitude' => ['required', 'numeric', 'between:-1.5,2.5'],
            'longitude' => ['required', 'numeric', 'between:96,99'],
        ]);
        $validVillage = $this->villages()->contains(fn ($v) => $v['district'] === $data['district'] && $v['village'] === $data['village']);
        if (! $validVillage) throw \Illuminate\Validation\ValidationException::withMessages(['village' => 'Desa tidak sesuai dengan kecamatan yang dipilih.']);
        [$data['evidence_photo'], $data['evidence_mime']] = $this->compressPhoto($request->file('evidence_photo'));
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

    private function compressPhoto(\Illuminate\Http\UploadedFile $file): array
    {
        $source = @imagecreatefromstring($file->getContent());
        if (! $source) throw \Illuminate\Validation\ValidationException::withMessages(['evidence_photo' => 'Foto tidak dapat dibaca. Pilih foto JPG, PNG, atau WebP yang valid.']);
        $width = imagesx($source); $height = imagesy($source); $max = 1200;
        $scale = min(1, $max / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale)); $targetHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255); imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        ob_start(); imagejpeg($canvas, null, 72); $blob = ob_get_clean();
        imagedestroy($source); imagedestroy($canvas);
        return [$blob, 'image/jpeg'];
    }
}
