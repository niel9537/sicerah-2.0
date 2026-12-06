<?php

namespace App\Services;

use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Display one option per known institution, retaining all historical IDs. */
class OpdDirectory
{
    private ?Collection $groups = null;

    public function groups(): Collection
    {
        return $this->groups ??= Opd::whereNotNull('nama')
            ->withCount(['programs', 'indikators' => fn ($q) => $q->aktif()])
            ->get()->filter(fn ($opd) => filled($opd->nama))
            ->groupBy(fn ($opd) => IndicatorOpdMapping::nameKey($opd->nama));
    }

    public function options(?User $user = null): Collection
    {
        if ($user?->isOperator()) {
            return Opd::whereKey($user->opd_id)->get();
        }
        return $this->groups()->map(fn ($group, $key) => $group->sortBy(fn ($opd) => [
            -($opd->indikators_count + $opd->programs_count),
            IndicatorWorkbook::nameKey($opd->nama) !== $key,
            blank($opd->kode), $opd->id,
        ])->first())->sortBy('nama')->values()->map(function ($opd) {
            $opd->nama = Str::squish($opd->nama);
            return $opd;
        });
    }

    public function idsFor(Opd $opd): array
    {
        return $this->groups()->get(IndicatorOpdMapping::nameKey($opd->nama), collect([$opd]))->pluck('id')->all();
    }
}
