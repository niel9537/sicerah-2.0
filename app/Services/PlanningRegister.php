<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlanningRegister
{
    public function publicContent(): array
    {
        $content = Schema::hasTable('planning_public_content') ? DB::table('planning_public_content')->find(1) : null;

        return [
            'title' => $content->title ?? 'Perencanaan Pembangunan Nias Barat',
            'body' => $content->body ?? 'RPJMD memuat arah pembangunan jangka menengah Kabupaten Nias Barat. RKPD menerjemahkan arah tersebut ke dalam prioritas tahunan. Pemerintah daerah meninjau pelaksanaannya setiap triwulan sebagai bahan evaluasi dan penyusunan rencana berikutnya.',
        ];
    }

    public function document(int $year): ?object
    {
        return DB::table('planning_documents')->where('family', 'rkpd')->where('year', $year)
            ->orderByDesc('quarter')->orderByDesc('id')->first();
    }

    public function publicPeriod(int $year): ?array
    {
        $document = Schema::hasTable('planning_documents') ? $this->document($year) : null;

        return $document ? ['year' => $year, 'quarter' => (int) $document->quarter] : null;
    }

    public function documentForQuarter(int $year, int $quarter): ?object
    {
        return DB::table('planning_documents')->where('family', 'rkpd')->where('year', $year)
            ->where('quarter', '>=', $quarter)->orderBy('quarter')->orderByDesc('id')->first();
    }

    public function district(int $year): ?array
    {
        if (! Schema::hasTable('planning_documents') || ! ($document = $this->document($year))) {
            return null;
        }
        $facts = DB::table('planning_finance as f')->join('planning_scopes as s', 's.id', '=', 'f.scope_id')
            ->where('s.identity', 'kabupaten')->where('f.document_id', $document->id)
            ->where('f.year', $year)->where('f.value_status', 'reported')
            ->get(['f.measure', 'f.quarter', 'f.value'])->keyBy(fn ($fact) => $fact->measure.':'.$fact->quarter);
        $target = $facts->get('rkpd_target:0')?->value;
        $actual = $facts->get('cumulative:'.$document->quarter)?->value;

        return [
            'year' => $year, 'quarter' => (int) $document->quarter, 'budget' => $target, 'actual' => $actual,
            'absorption' => $target > 0 && $actual !== null ? (float) $actual / (float) $target * 100 : null,
            'quarters' => collect(range(1, 4))->mapWithKeys(fn ($quarter) => [$quarter => $facts->get('quarter_actual:'.$quarter)?->value])->all(),
            'updated_at' => $document->updated_at,
        ];
    }

    public function finance(Collection $scopes, ?object $document, int $year): Collection
    {
        return $this->facts('planning_finance', 'scope_id', $scopes, $document, $year);
    }

    public function financeForOpd(int $opd, ?int $urusan, ?object $document, int $year): Collection
    {
        $scopes = DB::table('planning_scopes as s')->join('program as p', 'p.id', '=', 's.program_id')
            ->where('p.opd_id', $opd)->when($urusan, fn ($query) => $query->where('p.urusan_id', $urusan))
            ->pluck('s.id');
        $facts = $this->finance($scopes, $document, $year);

        return $facts->flatMap(fn ($group) => $group->keys())->unique()->mapWithKeys(function ($key) use ($facts) {
            $matching = $facts->map(fn ($group) => $group->get($key))->filter();
            $reported = $matching->filter(fn ($fact) => $fact->value_status === 'reported');
            $total = $reported->reduce(fn (BigDecimal $sum, $fact) => $sum->plus($fact->value), BigDecimal::zero());
            $statuses = $matching->pluck('value_status')->unique();
            $status = $reported->isNotEmpty() ? 'reported' : ($statuses->count() === 1 ? $statuses->first() : 'blank');

            return [$key => (object) ['value' => $status === 'reported' ? (string) $total : null, 'value_status' => $status,
                'reported' => $reported->count(), 'expected' => $matching->count()]];
        });
    }

    public function performance(Collection $indicators, ?object $document, int $year): Collection
    {
        return $this->facts('planning_performance', 'indicator_id', $indicators, $document, $year);
    }

    public function mappedFact(Collection $facts, int $id, Collection $related, string $key): ?object
    {
        $direct = $facts->get($id)?->get($key);
        if ($direct && $direct->value_status !== 'blank') {
            return $direct;
        }
        $matched = $related->reject(fn ($relatedId) => $relatedId === $id)
            ->map(fn ($relatedId) => $facts->get($relatedId)?->get($key))
            ->filter(fn ($fact) => $fact?->value_status === 'reported');

        return $matched->count() === 1 ? $matched->first() : $direct;
    }

    private function facts(string $table, string $entity, Collection $ids, ?object $document, int $year): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }
        $renstra = DB::table('planning_documents as d')->join("$table as f", 'f.document_id', '=', 'd.id')
            ->where('d.family', 'renstra')->where('d.year', '<=', $year)
            ->where('f.year', $year)->whereIn("f.$entity", $ids)
            ->orderByDesc('d.year')->orderByDesc('d.id')->value('d.id');
        $idsDocuments = array_filter([$renstra, $document?->id]);

        return DB::table("$table as f")->join('planning_source_rows as r', 'r.id', '=', 'f.source_row_id')
            ->join('planning_sheets as s', 's.id', '=', 'r.sheet_id')
            ->join('planning_documents as d', 'd.id', '=', 'f.document_id')
            ->whereIn("f.$entity", $ids)->whereIn('f.document_id', $idsDocuments)
            ->where('f.year', $year)
            ->get(['f.*', 's.name as sheet', 'r.row_number', 'd.filename', 'd.version'])
            ->groupBy($entity)->map(fn ($facts) => $facts->keyBy(fn ($fact) => $fact->measure.':'.$fact->quarter));
    }

    public function achievement(?object $target, ?object $actual, string $direction): ?float
    {
        if ($target?->value === null || $actual?->value === null || $target->value < 0 || $actual->value < 0) {
            return null;
        }
        $targetValue = (float) $target->value;
        $actualValue = (float) $actual->value;

        return match ($direction) {
            'higher' => $targetValue > 0 ? 100 * $actualValue / $targetValue : null,
            'lower' => $actualValue > 0 ? 100 * $targetValue / $actualValue : ($targetValue === 0.0 ? 100.0 : null),
            default => null,
        };
    }

    public function cumulative(Collection $facts, int $quarter, string $aggregation): ?object
    {
        $reported = $facts->get('cumulative:'.$quarter);
        if (($reported !== null && $reported->value_status !== 'blank') || ! in_array($aggregation, ['sum', 'last'], true)) {
            return $reported;
        }
        $quarterly = collect(range(1, $quarter))->map(fn ($number) => $facts->get('quarter_actual:'.$number));
        if ($aggregation === 'last') {
            return $quarterly->last();
        }
        if ($quarterly->contains(fn ($fact) => $fact?->value_status !== 'reported')) {
            return $reported;
        }

        return (object) [
            'value_status' => 'reported',
            'value' => (string) $quarterly->reduce(fn (BigDecimal $total, $fact) => $total->plus($fact->value), BigDecimal::zero()),
        ];
    }
}
