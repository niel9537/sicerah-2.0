<?php

namespace App\Http\Controllers;

use App\Models\RadIndicator;
use App\Models\RadEvidenceFile;
use App\Models\RadOpd;
use App\Services\RadDataService;
use App\Services\RadWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RadPgbpsdlController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:150', 'opd' => 'nullable|integer|exists:rad_opds,id',
            'availability' => 'nullable|in:filled,missing']);
        $base = RadIndicator::visibleTo($request->user());
        if (! $request->user()->isRadOperator() && ! empty($filters['opd'])) {
            $base->where('rad_opd_id', $filters['opd']);
        }
        $valueFields = RadIndicator::INPUT_VALUE_FIELDS;
        $missing = function ($query) use ($valueFields) {
            foreach ($valueFields as $field) {
                $query->orWhereNull($field);
            }
        };
        $total = (clone $base)->count();
        $complete = (clone $base)->whereNotNull($valueFields)->count();
        $query = clone $base;
        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(fn ($query) => $query->where('id_master', 'like', "%{$q}%")
                ->orWhere('indikator_kebutuhan_data', 'like', "%{$q}%"));
        }
        if (($filters['availability'] ?? '') === 'filled') {
            $query->whereNotNull($valueFields);
        } elseif (($filters['availability'] ?? '') === 'missing') {
            $query->where($missing);
        }

        return view('rad.index', [
            'records' => $query->with('opd')->orderBy('rad_opd_id')->orderBy('no_opd')->orderBy('id')->paginate(5)->withQueryString(),
            'opds' => RadOpd::orderBy('nama')->get(), 'filters' => $filters,
            'admin' => ! $request->user()->isRadOperator(), 'total' => $total, 'complete' => $complete,
            'textFields' => RadIndicator::TEXT_FIELDS, 'valueFields' => RadIndicator::VALUE_FIELDS,
        ]);
    }

    public function show(Request $request, int $indicator)
    {
        $record = RadIndicator::visibleTo($request->user())->findOrFail($indicator);
        $record->setAttribute('evidence', RadEvidenceFile::where('rad_indicator_id', $record->id)->latest('id')->get(['id', 'original_name']));
        return response()->json($record);
    }

    public function uploadEvidence(Request $request, int $indicator)
    {
        $record = RadIndicator::visibleTo($request->user())->findOrFail($indicator);
        $request->validate(['file' => 'required|file|mimes:pdf,png,jpg,jpeg,doc,docx,xlsx|max:10240']);
        $file = $request->file('file');
        $path = $file->store('rad-pgbpsdl/'.$record->id, 'local');
        try {
            $evidence = RadEvidenceFile::create([
                'rad_indicator_id' => $record->id, 'uploaded_by' => $request->user()->id,
                'disk_path' => $path, 'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(), 'size' => $file->getSize(),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return response()->json(['id' => $evidence->id, 'name' => $evidence->original_name], 201);
    }

    public function downloadEvidence(Request $request, int $indicator, int $evidence)
    {
        RadIndicator::visibleTo($request->user())->findOrFail($indicator);
        $file = RadEvidenceFile::where('rad_indicator_id', $indicator)->findOrFail($evidence);
        abort_unless(Storage::disk('local')->exists($file->disk_path), 404);
        return Storage::disk('local')->download($file->disk_path, $file->original_name);
    }

    public function store(Request $request, RadDataService $data)
    {
        $record = $data->create($request->user(), $request->except('_token', '_method'));
        $request->session()->flash('success', 'Indikator RAD berhasil ditambahkan.');

        return response()->json(['message' => 'Indikator RAD berhasil ditambahkan.', 'id' => $record->id], 201);
    }

    public function update(Request $request, int $indicator, RadDataService $data)
    {
        $data->update($request->user(), $indicator, $request->except('_token', '_method'));
        $request->session()->flash('success', 'Data RAD berhasil disimpan.');

        return response()->json(['message' => 'Data RAD berhasil disimpan.']);
    }

    public function destroy(Request $request, int $indicator, RadDataService $data)
    {
        $input = $request->validate(['revision' => 'required|integer|min:1']);
        $data->delete($request->user(), $indicator, (int) $input['revision']);
        $request->session()->flash('success', 'Indikator RAD berhasil dihapus.');

        return response()->json(['message' => 'Indikator RAD berhasil dihapus.']);
    }

    public function template(Request $request, RadWorkbook $workbook)
    {
        $records = RadIndicator::visibleTo($request->user());
        if (! $request->user()->isRadOperator() && $request->filled('opd')) {
            $request->validate(['opd' => 'integer|exists:rad_opds,id']);
            $records->where('rad_opd_id', $request->integer('opd'));
        }
        $book = $workbook->template($request->user(), $records->orderBy('rad_opd_id')->orderBy('no_opd')->get());

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'RAD-PGBPSDL-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function export(Request $request, RadWorkbook $workbook)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:150', 'opd' => 'nullable|integer|exists:rad_opds,id',
            'availability' => 'nullable|in:filled,missing']);
        $query = RadIndicator::visibleTo($request->user());
        if (! $request->user()->isRadOperator() && ! empty($filters['opd'])) $query->where('rad_opd_id', $filters['opd']);
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(fn ($q) => $q->where('id_master', 'like', "%{$term}%")
                ->orWhere('indikator_kebutuhan_data', 'like', "%{$term}%"));
        }
        if (($filters['availability'] ?? '') === 'filled') $query->whereNotNull(RadIndicator::INPUT_VALUE_FIELDS);
        if (($filters['availability'] ?? '') === 'missing') {
            $query->where(function ($q) {
                foreach (RadIndicator::INPUT_VALUE_FIELDS as $field) $q->orWhereNull($field);
            });
        }
        $book = $workbook->export($query->orderBy('rad_opd_id')->orderBy('no_opd')->orderBy('id')->get());
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'Ekspor-RAD-PGBPSDL-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function preview(Request $request, RadWorkbook $workbook)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:10240']);
        try {
            $preview = $workbook->preview($request->file('file')->getRealPath(), $request->user());
        } catch (ReaderException $exception) {
            throw ValidationException::withMessages(['file' => 'Berkas Excel tidak dapat dibaca. Simpan ulang sebagai .xlsx, lalu unggah kembali.']);
        }
        $token = Str::random(48);
        $request->session()->put('rad_import', $preview + [
            'token' => $token, 'user_id' => $request->user()->id, 'expires' => now()->addMinutes(20)->timestamp,
        ]);

        return response()->json([
            'token' => $token, 'created' => $preview['created'], 'updated' => $preview['updated'],
            'unchanged' => $preview['unchanged'], 'without_version' => $preview['without_version'],
            'rows' => collect($preview['plan'])->take(20)->map(fn ($row) => [
                'code' => $row['code'], 'title' => $row['title'], 'create' => $row['create'],
                'changes' => collect($row['changes'])->map(fn ($change) => [
                    'field' => $change['field'], 'before' => Str::limit((string) ($change['before'] ?? 'Kosong'), 180),
                    'after' => Str::limit((string) ($change['after'] ?? 'Kosong'), 180),
                ])->all(),
            ])->values(),
        ]);
    }

    public function commit(Request $request, RadDataService $data)
    {
        $request->validate(['token' => 'required|string|size:48']);
        $previous = $request->session()->get('rad_import_result');
        if ($previous && hash_equals($previous['token'], $request->string('token')->toString())) {
            return response()->json(['message' => $previous['message']]);
        }
        $draft = $request->session()->get('rad_import');
        abort_unless($draft && $draft['user_id'] === $request->user()->id && $draft['expires'] >= now()->timestamp
            && hash_equals($draft['token'], $request->string('token')->toString()), 409, 'Pratinjau sudah kedaluwarsa. Unggah kembali berkas Excel.');
        $data->applyImport($request->user(), $draft['plan']);
        $message = $draft['created'].' indikator baru dan '.$draft['updated'].' indikator diperbarui.';
        $request->session()->flash('success', $message);
        $request->session()->put('rad_import_result', ['token' => $draft['token'], 'message' => $message]);
        $request->session()->forget('rad_import');

        return response()->json(['message' => $message]);
    }
}
