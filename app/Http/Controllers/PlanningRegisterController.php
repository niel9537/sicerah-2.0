<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Opd;
use App\Models\Program;
use App\Models\SubKegiatan;
use App\Models\Urusan;
use App\Services\PlanningRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanningRegisterController extends Controller
{
    public function index(Request $request, PlanningRegister $register): View
    {
        $filter = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'triwulan' => 'nullable|integer|between:1,4',
            'opd' => 'nullable|integer|min:1',
            'urusan' => 'nullable|integer|min:1',
            'program' => 'nullable|integer|min:1',
            'kegiatan' => 'nullable|integer|min:1',
            'subkegiatan' => 'nullable|integer|min:1',
            'indikator' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:150',
        ]);
        $user = $request->user();
        $opdId = $user->role === 'operator_opd' ? $user->opd_id : ($filter['opd'] ?? null);
        abort_if($user->role === 'operator_opd' && ! $opdId, 403);
        $opd = $opdId ? Opd::findOrFail($opdId) : null;
        $urusan = isset($filter['urusan']) ? Urusan::findOrFail($filter['urusan']) : null;
        $program = isset($filter['program']) ? Program::with(['opd', 'urusan'])->findOrFail($filter['program']) : null;
        $kegiatan = isset($filter['kegiatan']) ? Kegiatan::with('program')->findOrFail($filter['kegiatan']) : null;
        $subkegiatan = isset($filter['subkegiatan']) ? SubKegiatan::findOrFail($filter['subkegiatan']) : null;
        abort_if($program && ($opd && (int) $program->opd_id !== (int) $opd->id || $urusan && (int) $program->urusan_id !== (int) $urusan->id), 404);
        abort_if($kegiatan && (! $program || (int) $kegiatan->program_id !== (int) $program->id), 404);
        abort_if($subkegiatan && (! $kegiatan || (int) $subkegiatan->kegiatan_id !== (int) $kegiatan->id), 404);

        $years = DB::table('planning_finance')->whereIn('measure', ['rkpd_target', 'indicative'])
            ->distinct()->orderBy('year')->pluck('year');
        $year = (int) ($filter['tahun'] ?? $years->filter(fn ($year) => $year <= now()->year)->last() ?? now()->year);
        $document = $register->document($year);
        $quarter = (int) ($filter['triwulan'] ?? $document?->quarter ?? 4);
        $periodDocument = $register->documentForQuarter($year, $quarter) ?? $document;
        $search = trim($filter['q'] ?? '');
        $base = ['tahun' => $year, 'triwulan' => $quarter];
        $path = array_filter(['opd' => $opd?->id, 'urusan' => $urusan?->id, 'program' => $program?->id, 'kegiatan' => $kegiatan?->id, 'subkegiatan' => $subkegiatan?->id]);
        $selected = $subkegiatan ?? $kegiatan ?? $program ?? ($opd ? null : $urusan);
        $scope = $selected
            ? DB::table('planning_scopes')->where($selected->getTable().'_id', $selected->id)->value('id')
            : (! $opd ? DB::table('planning_scopes')->where('identity', 'kabupaten')->value('id') : null);
        $district = $opd ? null : $register->district($year);

        [$childType, $query] = match (true) {
            (bool) $subkegiatan => [null, null],
            (bool) $kegiatan => ['subkegiatan', $kegiatan->subKegiatans()],
            (bool) $program => ['kegiatan', $program->kegiatans()],
            (bool) $urusan => ['program', Program::query()->where('urusan_id', $urusan->id)->with('opd')->when($opd, fn ($q) => $q->where('opd_id', $opd->id))],
            (bool) $opd => ['urusan', Urusan::query()->whereIn('id', $opd->programs()->select('urusan_id'))],
            default => ['opd', Opd::query()->whereNotNull('nama')->withCount('programs')->whereHas('programs')],
        };
        if ($periodDocument && in_array($childType, ['program', 'kegiatan', 'subkegiatan'], true)) {
            $query->whereIn($childType.'.id', DB::table('planning_scopes as scope')
                ->join('planning_finance as f', 'scope.id', '=', 'f.scope_id')
                ->where('f.document_id', $periodDocument->id)->where('f.measure', 'rkpd_target')
                ->select('scope.'.$childType.'_id'));
        }
        $children = $query?->when($search !== '', fn ($q) => $q->where(fn ($match) => $match->where('nama', 'like', '%'.$search.'%')->orWhere('kode', 'like', '%'.$search.'%')))
            ->orderBy('kode')->orderBy('id')->paginate(20, ['*'], 'hierarki')->withQueryString();
        $indicators = $scope && $program ? DB::table('planning_indicators')->where('scope_id', $scope)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(20, ['*'], 'indikator_halaman')->withQueryString() : null;
        $indicator = isset($filter['indikator'])
            ? DB::table('planning_indicators')->where('scope_id', $scope)->where('id', $filter['indikator'])->first()
            : null;
        abort_if(isset($filter['indikator']) && ! $indicator, 404);
        $mappings = $program ? DB::table('planning_indicator_mappings as m')
            ->join('planning_indicators as variant', 'variant.id', '=', 'm.variant_id')
            ->where('variant.scope_id', $scope)->get(['m.*']) : collect();
        $related = function (int $id) use ($mappings) {
            $canonical = $mappings->firstWhere('variant_id', $id)?->canonical_id ?? $id;

            return $mappings->where('canonical_id', $canonical)->pluck('variant_id')->push($canonical)->unique()->values();
        };
        $historyIds = $indicator ? $related($indicator->id) : collect();
        $mappingCandidates = $indicator && $historyIds->count() === 1
            ? DB::table('planning_indicators')->where('scope_id', $scope)->where('id', '<>', $indicator->id)
                ->where('unit', $indicator->unit)->orderBy('name')->get(['id', 'name'])
            : collect();
        $outcomes = $indicator ? DB::table('planning_indicator_outcomes as link')
            ->join('planning_outcomes as o', 'o.id', '=', 'link.outcome_id')->whereIn('link.indicator_id', $historyIds)
            ->distinct()->orderBy('o.name')->pluck('o.name') : collect();
        $history = $indicator ? DB::table('planning_performance as f')->join('planning_documents as d', 'd.id', '=', 'f.document_id')
            ->join('planning_indicators as pi', 'pi.id', '=', 'f.indicator_id')
            ->join('planning_source_rows as r', 'r.id', '=', 'f.source_row_id')->join('planning_sheets as s', 's.id', '=', 'r.sheet_id')
            ->whereIn('f.indicator_id', $historyIds)->orderByDesc('f.year')->orderBy('d.family')->orderByDesc('d.id')->orderBy('f.quarter')
            ->select(['f.*', 'd.filename', 'd.version', 's.name as sheet', 'r.row_number', 'pi.name as indicator_name'])->paginate(30, ['*'], 'riwayat')->withQueryString() : null;
        $indicatorIds = $indicators ? $indicators->getCollection()->pluck('id') : collect();
        $allIndicatorIds = $indicatorIds->flatMap($related)->unique();
        $performance = $register->performance($allIndicatorIds, $periodDocument, $year);
        $previousFacts = $register->performance($allIndicatorIds, $register->documentForQuarter($year - 1, $quarter), $year - 1);
        $previous = $indicatorIds->mapWithKeys(fn ($id) => [
            $id => $register->mappedFact($previousFacts, $id, $related($id), 'quarter_actual:'.$quarter),
        ]);
        $renstraTargets = $indicatorIds->mapWithKeys(fn ($id) => [
            $id => $register->mappedFact($performance, $id, $related($id), 'renstra_target:0'),
        ]);
        $finance = $opd && ! $program
            ? $register->financeForOpd($opd->id, $urusan?->id, $periodDocument, $year)
            : $register->finance(collect([$scope])->filter(), $periodDocument, $year)->get($scope, collect());
        $childScopes = $children && in_array($childType, ['program', 'kegiatan', 'subkegiatan'], true)
            ? DB::table('planning_scopes')->whereIn($childType.'_id', $children->getCollection()->pluck('id'))->pluck('id', $childType.'_id')
            : collect();
        $childFinance = $register->finance($childScopes->values(), $periodDocument, $year);

        return view('planning.index', compact('years', 'year', 'quarter', 'document', 'search', 'base', 'path',
            'opd', 'urusan', 'program', 'kegiatan', 'subkegiatan', 'children', 'childType', 'district',
            'indicators', 'indicator', 'outcomes', 'history', 'historyIds', 'mappingCandidates', 'performance', 'previous', 'renstraTargets', 'finance', 'register', 'childScopes', 'childFinance'));
    }
}
