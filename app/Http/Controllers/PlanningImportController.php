<?php

namespace App\Http\Controllers;

use App\Services\PlanningImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class PlanningImportController extends Controller
{
    public function index(): View
    {
        $documents = DB::table('planning_documents')->latest('id')->paginate(20);

        return view('planning.import', compact('documents'));
    }

    public function store(Request $request, PlanningImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'version' => ['required', 'string', 'max:100'],
            'owner' => ['nullable', 'string', 'max:255'],
        ]);
        $file = $data['file'];
        try {
            $result = $importer->import($file->getRealPath(), $data['version'], $data['owner'] ?? null, $file->getClientOriginalName());
        } catch (RuntimeException $error) {
            report($error);
            return back()->withErrors(['file' => 'Impor gagal. Pastikan struktur dan periode pada header file sesuai dokumen perencanaan.']);
        }

        return redirect()->route('planning.import.show', $result['id'])->with('success',
            $result['unchanged'] ? 'File ini sudah pernah diimpor.' : 'Dokumen tersimpan. Periksa hasil rekonsiliasi dan catatan verifikasi.');
    }

    public function show(Request $request, int $document): View
    {
        $source = DB::table('planning_documents')->find($document);
        abort_unless($source, 404);
        $report = json_decode($source->reconciliation ?? '{}', true, flags: JSON_THROW_ON_ERROR);
        $filter = $request->validate(['kode' => 'nullable|string|max:48']);
        $issues = DB::table('planning_validation as v')->leftJoin('planning_source_rows as r', 'r.id', '=', 'v.source_row_id')
            ->leftJoin('planning_sheets as s', 's.id', '=', 'r.sheet_id')->where('v.document_id', $document)
            ->when($filter['kode'] ?? null, fn ($q, $code) => $q->where('v.code', $code))
            ->orderBy('s.name')->orderBy('r.row_number')->orderBy('v.id')
            ->select(['v.*', 's.name as sheet', 'r.row_number'])->paginate(25)->withQueryString();

        return view('planning.audit', compact('source', 'report', 'issues'));
    }

    public function row(int $row): View
    {
        $source = DB::table('planning_source_rows as r')->join('planning_sheets as s', 's.id', '=', 'r.sheet_id')
            ->join('planning_documents as d', 'd.id', '=', 's.document_id')->where('r.id', $row)
            ->first(['r.*', 's.name as sheet', 'd.filename', 'd.version', 'd.owner', 'd.updated_at', 'd.id as document_id']);
        abort_unless($source, 404);
        $cells = json_decode($source->cells, true, flags: JSON_THROW_ON_ERROR);

        return view('planning.source-row', compact('source', 'cells'));
    }

    public function updateIndicator(Request $request, int $indicator): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:review,higher,lower'],
            'aggregation' => ['required', 'in:review,reported,sum,last'],
        ]);
        $item = DB::table('planning_indicators')->find($indicator);
        abort_unless($item, 404);
        DB::transaction(function () use ($indicator, $data, $request) {
            $table = DB::table('planning_indicators')->where('id', $indicator);
            $previous = $table->lockForUpdate()->first(['direction', 'aggregation']);
            $table->update($data);
            DB::table('planning_method_updates')->insert([
                'indicator_id' => $indicator, 'user_id' => $request->user()->id,
                'previous' => json_encode($previous, JSON_THROW_ON_ERROR),
                'current' => json_encode($data, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Metode penghitungan indikator diperbarui.');
    }

    public function mapIndicator(Request $request, int $indicator): RedirectResponse
    {
        $data = $request->validate([
            'canonical_id' => ['required', 'integer', 'different:indicator', 'exists:planning_indicators,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($indicator, $data, $request) {
            $canonicalId = (int) $data['canonical_id'];
            $items = DB::table('planning_indicators')->whereIn('id', [$indicator, $canonicalId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variant = $items->get($indicator);
            $canonical = $items->get($canonicalId);
            abort_unless($variant && $canonical, 404);
            if ($indicator === $canonicalId || $variant->scope_id !== $canonical->scope_id || $variant->unit !== $canonical->unit
                || DB::table('planning_indicator_mappings')->where('canonical_id', $indicator)->orWhereIn('variant_id', [$indicator, $canonicalId])->exists()) {
                throw ValidationException::withMessages(['canonical_id' => 'Pilih padanan dengan induk dan satuan yang sama serta tanpa pemetaan yang bertentangan.']);
            }
            DB::table('planning_indicator_mappings')->insert([
                'variant_id' => $indicator, 'canonical_id' => $canonicalId, 'reason' => $data['reason'],
                'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Pemetaan lintas tahun diverifikasi dan tersimpan.');
    }
}
