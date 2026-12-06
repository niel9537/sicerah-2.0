<?php

namespace App\Http\Controllers;

use App\Models\Opd;
use App\Models\RenjaDocument;
use App\Services\RenjaDraftService;
use App\Services\RenjaWordExporter;
use App\Services\RenjaPdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RenjaDocumentController extends Controller
{
    private function authorizeDocument(Request $request, RenjaDocument $document): void
    {
        abort_if(($document->provenance['type']??'')==='quarterly',404);
        abort_if($request->user()->isOperator() && (int)$request->user()->opd_id !== (int)$document->opd_id, 403);
    }

    public function index(Request $request)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('renja_documents')) {
            return response()->view('renja.setup', [], 503);
        }
        $operator = $request->user()->isOperator();
        return view('renja.index', [
            'documents' => RenjaDocument::where(fn($q)=>$q->whereNull('provenance->type')->orWhere('provenance->type','!=','quarterly'))->select(['id', 'opd_id', 'year', 'title', 'status', 'updated_at'])->with('opd:id,nama')->when($operator, fn ($q) => $q->where('opd_id', $request->user()->opd_id))->latest()->paginate(20),
            'opds' => app(\App\Services\OpdDirectory::class)->options($request->user()),
        ]);
    }

    public function store(Request $request, RenjaDraftService $drafts)
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('renja_documents'), 503, 'Tabel Editor Renja belum dipasang oleh administrator.');
        $data = $request->validate(['opd_id' => ['required', 'integer', 'exists:opd,id'], 'year' => ['required', 'integer', 'between:2027,2030'], 'blank' => ['nullable', 'boolean']]);
        abort_if($request->user()->isOperator() && (int)$request->user()->opd_id !== (int)$data['opd_id'], 403);
        $opd = Opd::findOrFail($data['opd_id']);
        $draft = $drafts->build($opd, (int)$data['year'], $request->boolean('blank'));
        $document = RenjaDocument::create($draft + ['opd_id' => $opd->id, 'year' => $data['year'], 'title' => 'Rencana Kerja '.$opd->nama.' Tahun '.$data['year'], 'updated_by' => $request->user()->id]);
        return redirect()->route('cms.renja.edit', $document)->with('success', 'Draf dibuat. Periksa sumber dan lengkapi bagian yang belum tersedia.');
    }

    public function edit(Request $request, RenjaDocument $document)
    {
        $this->authorizeDocument($request, $document);
        return view('renja.edit', compact('document'));
    }

    public function update(Request $request, RenjaDocument $document)
    {
        $this->authorizeDocument($request, $document);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'revision' => ['required', 'integer'], 'status' => ['required', Rule::in(['draft', 'review'])], 'content_json' => ['required', 'json', 'max:6000000']]);
        try {
            $content = json_decode($data['content_json'], true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            abort(422, 'Struktur dokumen terlalu dalam atau tidak valid.');
        }
        abort_unless(is_array($content), 422, 'Isi dokumen harus berupa objek.');
        Validator::make($content, [
            'preface' => 'nullable|string|max:40000', 'signer' => 'nullable|string|max:255', 'signer_nip' => 'nullable|string|max:100', 'place_date' => 'nullable|string|max:255',
            'sections' => ['required', 'array'],
        ])->validate();
        abort_unless(array_diff(array_keys($content['sections']), array_keys(config('renja.sections'))) === [], 422);
        foreach (config('renja.sections') as $key => $_) {
            abort_unless(isset($content['sections'][$key]), 422, 'Bagian dokumen tidak lengkap.');
            Validator::make($content['sections'][$key], [
                'text' => 'nullable|string|max:80000', 'tables' => 'present|array|max:10',
                'tables.*' => 'array:title,headers,rows', 'tables.*.title' => 'required|string|max:255',
                'tables.*.headers' => 'required|array|min:1|max:20', 'tables.*.headers.*' => 'required|string|max:255',
                'tables.*.rows' => 'present|array|max:1500', 'tables.*.rows.*' => 'array|max:20',
                'tables.*.rows.*.*' => 'nullable|string|max:8000',
            ])->validate();
        }
        foreach ($content['sections'] as $section) foreach ($section['tables'] as $table) foreach ($table['rows'] as $row) {
            abort_unless(count($row) === count($table['headers']), 422, 'Jumlah kolom tabel tidak sesuai.');
        }
        $changed = RenjaDocument::whereKey($document->id)->where('revision', $data['revision'])->update([
            'title' => $data['title'], 'status' => $data['status'], 'content' => json_encode($content, JSON_THROW_ON_ERROR),
            'revision' => $data['revision'] + 1, 'updated_by' => $request->user()->id, 'updated_at' => now(),
        ]);
        abort_unless($changed, 409, 'Dokumen sudah berubah di tab lain. Salin suntingan Anda sebelum memuat ulang.');
        return redirect()->route('cms.renja.edit', $document)->with('success', 'Dokumen tersimpan.');
    }

    public function preview(Request $request, RenjaDocument $document)
    {
        $this->authorizeDocument($request, $document);
        return view('renja.print', compact('document'));
    }

    public function export(Request $request, RenjaDocument $document, string $format, RenjaWordExporter $word, RenjaPdfExporter $pdf)
    {
        $this->authorizeDocument($request, $document);
        $name = 'Renja-'.$document->opd_id.'-'.$document->year;
        if ($format === 'docx') return response()->download($word->export($document), $name.'.docx')->deleteFileAfterSend(true);
        abort_unless($format === 'pdf', 404);
        return response($pdf->export($document))->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'attachment; filename="'.$name.'.pdf"');
    }
}
