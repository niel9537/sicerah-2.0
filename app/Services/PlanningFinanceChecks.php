<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class PlanningFinanceChecks
{
    public function issues(int $document): array
    {
        $issues = [];
        foreach (['kegiatan' => 'program', 'subkegiatan' => 'kegiatan'] as $child => $parent) {
            $parents = DB::table('planning_finance as f')
                ->join('planning_scopes as s', 's.id', '=', 'f.scope_id')
                ->join("$parent as p", 'p.id', '=', 's.'.$parent.'_id')
                ->where('f.document_id', $document)->where('f.value_status', 'reported')
                ->whereIn('f.measure', ['rkpd_target', 'cumulative', 'quarter_actual'])
                ->get(['p.id', 'p.kode', 'f.value', 'f.measure', 'f.year', 'f.quarter', 'f.source_row_id', 'f.source_column']);

            $children = DB::table('planning_finance as f')
                ->join('planning_scopes as s', 's.id', '=', 'f.scope_id')
                ->join("$child as c", 'c.id', '=', 's.'.$child.'_id')
                ->where('f.document_id', $document)->where('f.value_status', 'reported')
                ->whereIn('f.measure', ['rkpd_target', 'cumulative', 'quarter_actual'])
                ->groupBy('c.'.$parent.'_id', 'f.measure', 'f.year', 'f.quarter')
                ->get(['c.'.$parent.'_id as id', 'f.measure', 'f.year', 'f.quarter', DB::raw('SUM(f.value) as total')])
                ->keyBy(fn ($row) => implode(':', [$row->id, $row->measure, $row->year, $row->quarter]));

            foreach ($parents as $row) {
                $sum = $children->get(implode(':', [$row->id, $row->measure, $row->year, $row->quarter]))?->total;
                if ($sum !== null && BigDecimal::of($row->value)->minus($sum)->abs()->isGreaterThan('0.01')) {
                    $issues[] = ['document_id' => $document, 'source_row_id' => $row->source_row_id, 'code' => 'hierarchy_total_difference',
                        'message' => $row->kode.' '.$row->measure.' '.$row->year.' TW '.$row->quarter.' kolom '.$row->source_column
                            .': subtotal '.$row->value.', jumlah '.$child.' '.$sum.'.'];
                }
            }
        }

        $rates = DB::table('planning_finance as f')
            ->join('planning_finance as a', function ($join) {
                $join->on('a.document_id', '=', 'f.document_id')->on('a.scope_id', '=', 'f.scope_id')
                    ->on('a.year', '=', 'f.year')->on('a.quarter', '=', 'f.quarter')->where('a.measure', 'cumulative');
            })
            ->join('planning_finance as b', function ($join) {
                $join->on('b.document_id', '=', 'f.document_id')->on('b.scope_id', '=', 'f.scope_id')
                    ->on('b.year', '=', 'f.year')->where('b.measure', 'rkpd_target');
            })
            ->where('f.document_id', $document)->where('f.measure', 'rkpd_achievement')
            ->whereNotNull('a.value')->whereNotNull('f.value')->where('b.value', '>', 0)
            ->get(['f.source_row_id', 'f.source_column', 'f.value as rate', 'a.value as actual', 'b.value as budget']);
        foreach ($rates as $rate) {
            $computed = round(100 * $rate->actual / $rate->budget, 2);
            if (abs($computed - (float) $rate->rate) > 0.01) {
                $issues[] = ['document_id' => $document, 'source_row_id' => $rate->source_row_id, 'code' => 'financial_rate_difference',
                    'message' => 'Serapan kolom '.$rate->source_column.' tercatat '.$rate->rate.'%, hasil hitung '.$computed.'%.'];
            }
        }

        return $issues;
    }
}
