<?php

namespace App\Http\Controllers;

use App\Models\PilotDataRecord;
use App\Models\PilotDataSource;
use App\Services\PilotDataCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PilotDataAdminController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['dashboard', 'sources', 'records', 'versions'])],
            'section' => ['nullable', Rule::in(array_keys(PilotDataCatalog::SECTIONS))],
            'source' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', Rule::in(PilotDataRecord::VERIFICATION_STATUSES)],
            'q' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'between:1900,2200'],
        ]);
        $sections = PilotDataCatalog::SECTIONS;
        $view = $filters['view'] ?? 'dashboard';
        $installed = Schema::hasTable('pilot_data_records');
        $records = $sources = null;
        $counts = $metrics = [];

        if ($installed) {
            if ($view === 'records') {
                $records = PilotDataRecord::matching($filters)->with('source')
                    ->when($filters['source'] ?? null, fn ($query, $id) => $query->where('source_id', $id))
                    ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
                    ->orderBy('source_id')->orderBy('page')->orderBy('source_row')->orderBy('id')->paginate(30)->withQueryString();
            } elseif (in_array($view, ['sources', 'versions'], true)) {
                $sources = PilotDataSource::withCount('records')->orderBy('category')->orderBy('title')
                    ->paginate(30)->withQueryString();
            } else {
                $counts = PilotDataRecord::query()->selectRaw('section, count(*) as total')->groupBy('section')
                    ->pluck('total', 'section');
                $metrics = [
                    'Sumber tercatat' => PilotDataSource::count(),
                    'Rekaman katalog' => $counts->sum(),
                    'Terverifikasi' => PilotDataRecord::where('verification_status', 'Terverifikasi')->count(),
                    'Tayang publik' => PilotDataRecord::published()->count(),
                ];
            }
        }

        return view('pilot-data.admin', compact('sections', 'view', 'filters', 'installed', 'records', 'sources', 'counts', 'metrics'));
    }

    public function show(PilotDataRecord $record)
    {
        $record->load('source', 'reviewer');

        return view('pilot-data.record', compact('record'));
    }

    public function update(Request $request, PilotDataRecord $record)
    {
        $data = $request->validate([
            'verification_status' => ['required', Rule::in(PilotDataRecord::VERIFICATION_STATUSES)],
            'review_notes' => ['exclude_if:verification_status,Belum diverifikasi', 'required_if:verification_status,Terverifikasi,Perlu perbaikan', 'nullable', 'string', 'max:6000'],
            'is_public' => ['required', 'boolean'],
        ]);

        if ($data['is_public'] && $data['verification_status'] !== 'Terverifikasi') {
            throw ValidationException::withMessages(['is_public' => 'Pilih status Terverifikasi dan cantumkan bukti sebelum menerbitkan rekaman.']);
        }
        if ($data['is_public'] && empty($record->metadata['boleh_ditinjau_untuk_publikasi'])) {
            throw ValidationException::withMessages(['is_public' => 'Rekaman ini hanya tersedia untuk pengguna internal.']);
        }

        DB::transaction(function () use ($record, $data, $request) {
            $current = PilotDataRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();
            $current->forceFill([
                'verification_status' => $data['verification_status'],
                'review_notes' => $data['review_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'is_public' => $data['is_public'],
            ])->save();
        });

        return back()->with('success', 'Hasil penelaahan rekaman tersimpan.');
    }
}
