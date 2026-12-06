<?php

namespace App\Http\Controllers;

use App\Models\PilotDataRecord;
use App\Services\PilotDataCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PilotDataController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $installed = Schema::hasTable('pilot_data_records');
        $sections = [];
        $records = null;
        if ($installed) {
            $sections = PilotDataRecord::published()->distinct()->pluck('section')
                ->mapWithKeys(fn (string $section) => [$section => PilotDataCatalog::SECTIONS[$section] ?? $section])
                ->sort()->all();
            $records = PilotDataRecord::published()->matching($filters)->with('source')
                ->orderByDesc('year')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
        }

        return view('pilot-data.public', compact('records', 'sections', 'filters'));
    }

    public function export(Request $request, string $format)
    {
        abort_unless(Schema::hasTable('pilot_data_records'), 404);
        $query = PilotDataRecord::published()->matching($this->filters($request))->with('source');
        if ($format === 'json') {
            return response()->streamDownload(function () use ($query) {
                echo '[';
                $separator = '';
                foreach ($query->lazyById(500) as $record) {
                    echo $separator.json_encode($record->publicFields(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $separator = ',';
                }
                echo ']';
            }, 'data-pilot-nias-barat.json', ['Content-Type' => 'application/json; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, array_keys((new PilotDataRecord([
                //
            ]))->setRelation('source', new \App\Models\PilotDataSource)->publicFields()), ',', '"', '');
            foreach ($query->lazyById(500) as $record) {
                $cells = array_map(
                    fn ($value) => is_string($value) && preg_match('/^\s*[=+@\-]/u', $value) && ! is_numeric($value)
                        ? "'".$value
                        : $value,
                    $record->publicFields(),
                );
                fputcsv($file, $cells, ',', '"', '');
            }
            fclose($file);
        }, 'data-pilot-nias-barat.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function detail(PilotDataRecord $record)
    {
        abort_unless($record->is_public,404);
        return response()->json($record->load('source')->publicFields());
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'between:1900,2200'],
            'section' => ['nullable', Rule::in(array_keys(PilotDataCatalog::SECTIONS))],
        ]);
    }
}
