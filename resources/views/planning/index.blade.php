@extends('layouts.app')

@section('title', 'Perencanaan dan Evaluasi RKPD')
@section('subtitle', 'Telusuri target, anggaran, dan realisasi pembangunan Nias Barat')

@section('content')
<div class="space-y-5">
    <nav aria-label="Hierarki perencanaan" class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
        @php
            $links = [];
        @endphp
        <a class="font-semibold text-amber-800 hover:underline" href="{{ route('planning.index', $base) }}">Kabupaten Nias Barat</a>
        @foreach(['opd' => $opd, 'urusan' => $urusan, 'program' => $program, 'kegiatan' => $kegiatan, 'subkegiatan' => $subkegiatan] as $type => $item)
            @if($item)
                @php
                    $links[$type] = $item->id;
                @endphp
                <span aria-hidden="true">›</span>
                <a class="hover:underline" href="{{ route('planning.index', $base + $links) }}">{{ $item->nama }}</a>
            @endif
        @endforeach
    </nav>

    <div class="overflow-hidden rounded-2xl border border-amber-100 bg-gradient-to-br from-white via-white to-amber-50 p-5 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ ($subkegiatan ?? $kegiatan ?? $program ?? $urusan ?? $opd)?->nama ?? 'Ringkasan Kabupaten' }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $document ? 'Sumber RKPD '.$year.' tersedia hingga Triwulan '.$document->quarter.'.' : 'Dokumen evaluasi RKPD '.$year.' belum tersedia.' }}
                </p>
            </div>
            @if(in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true))
                <a href="{{ route('planning.import.index') }}" class="btn-secondary btn-sm">Impor &amp; Validasi</a>
            @endif
            <a href="{{ route('form81.index', ['tahun' => $year, 'opd_id' => $opd?->id]) }}" class="btn-secondary btn-sm">Laporan Form 81</a>
        </div>
        <form method="GET" class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($path as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endforeach
            @if($indicator)
                <input type="hidden" name="indikator" value="{{ $indicator->id }}">
            @endif
            <label class="text-sm font-semibold text-slate-700">Tahun
                <select name="tahun" class="select mt-1 w-full">
                    @foreach($years->push($year)->unique()->sort() as $option)
                        <option value="{{ $option }}" @selected($year === (int) $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Triwulan
                <select name="triwulan" class="select mt-1 w-full">
                    @foreach([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'] as $number => $label)
                        <option value="{{ $number }}" @selected($quarter === $number)>Triwulan {{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Cari di tingkat ini
                <input class="input mt-1 w-full" type="search" name="q" value="{{ $search }}" placeholder="Kode atau nama">
            </label>
            <button type="submit" class="btn-primary self-end justify-center">Terapkan</button>
        </form>
    </div>

    @if($finance->isNotEmpty())
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan anggaran">
            @foreach(['Pagu indikatif Renstra' => 'indicative:0', 'Pagu tahunan RKPD' => 'rkpd_target:0', 'Realisasi Triwulan '.$quarter => 'quarter_actual:'.$quarter, 'Realisasi kumulatif' => 'cumulative:'.$quarter] as $label => $measure)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-semibold text-slate-600">{{ $label }}</h3>
                    <div class="mt-2 text-lg font-bold text-slate-900">
                        @include('planning._value', ['fact' => $measure === 'cumulative:'.$quarter && !$opd ? $register->cumulative($finance, $quarter, 'sum') : $finance->get($measure), 'money' => true])
                    </div>
                    @if(isset($finance->get($measure)->expected))
                        <p class="mt-1 text-xs text-slate-600">{{ $finance->get($measure)->reported }} dari {{ $finance->get($measure)->expected }} program pada sumber memiliki nilai angka</p>
                    @endif
                </div>
            @endforeach
        </section>
        @if($district && !$path && $district['absorption'] !== null)
            <p class="text-sm text-slate-600">Serapan yang dilaporkan sampai Triwulan {{ $district['quarter'] }} sebesar {{ number_format($district['absorption'], 2, ',', '.') }}% dari pagu tahunan.</p>
        @endif
    @endif

    @if($childType)
        <x-ui.card :title="['opd' => 'Perangkat Daerah', 'urusan' => 'Bidang Urusan', 'program' => 'Program', 'kegiatan' => 'Kegiatan', 'subkegiatan' => 'Subkegiatan'][$childType]">
            <x-ui.table :headers="$childScopes->isEmpty() ? ['Kode', 'Nama', ''] : ['Kode', 'Nama', 'Pagu RKPD', 'Realisasi Triwulan '.$quarter, '']">
                @forelse($children as $item)
                    @php
                        $money = $childFinance->get($childScopes->get($item->id), collect());
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap text-slate-600">{{ $item->kode ?? '—' }}</td>
                        <td class="font-semibold text-slate-900">
                            {{ $item->nama }}
                            @if($childType === 'program' && !$opd && $item->opd)
                                <small class="block font-normal text-slate-600">{{ $item->opd->nama }}</small>
                            @endif
                        </td>
                        @if($childScopes->isNotEmpty())
                            <td>@include('planning._value', ['fact' => $money->get('rkpd_target:0'), 'money' => true])</td>
                            <td>@include('planning._value', ['fact' => $money->get('quarter_actual:'.$quarter), 'money' => true])</td>
                        @endif
                        <td><a class="btn-secondary btn-sm whitespace-nowrap" href="{{ route('planning.index', $base + $path + [$childType => $item->id]) }}" aria-label="Buka {{ $item->nama }}">Buka →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-slate-600">Belum ada data pada tingkat ini.</td></tr>
                @endforelse
            </x-ui.table>
            <div class="mt-3">{{ $children->links() }}</div>
        </x-ui.card>
    @endif

    @if($indicators)
        <x-ui.card title="Indikator Kinerja">
            <x-ui.table :headers="['Indikator', 'Target Renstra', 'Target RKPD', 'Realisasi TW '.$quarter, 'Realisasi TW '.$quarter.' '.($year-1), 'Deviasi kumulatif', 'Capaian RKPD', 'Capaian RPJMD (sumber)']">
                @forelse($indicators as $item)
                    @php
                        $values = $performance->get($item->id, collect());
                        $target = $values->get('rkpd_target:0');
                        $actual = $values->get('quarter_actual:'.$quarter);
                        $cumulative = $register->cumulative($values, $quarter, $item->aggregation);
                        $achievement = $register->achievement($target, $cumulative, $item->direction);
                    @endphp
                    <tr>
                        <td><a class="font-semibold text-amber-900 hover:underline" href="{{ route('planning.index', $base + $path + ['indikator' => $item->id]) }}#riwayat">{{ $item->name }}</a>
                            @if($item->unit)<small class="block text-slate-600">{{ $item->unit }}</small>@endif</td>
                        <td>
                            @include('planning._value', ['fact' => $renstraTargets->get($item->id), 'money' => false])
                            @if($renstraTargets->get($item->id) && $renstraTargets->get($item->id)->indicator_id !== $item->id)
                                <small class="block text-slate-600">Padanan terverifikasi</small>
                            @endif
                        </td>
                        <td>@include('planning._value', ['fact' => $target, 'money' => false])</td>
                        <td>@include('planning._value', ['fact' => $actual, 'money' => false])</td>
                        <td>
                            @include('planning._value', ['fact' => $previous->get($item->id), 'money' => false])
                            @if($previous->get($item->id) && $previous->get($item->id)->indicator_id !== $item->id)
                                <small class="block text-slate-600">Padanan terverifikasi</small>
                            @endif
                        </td>
                        <td>{{ $cumulative?->value !== null && $target?->value !== null ? number_format($cumulative->value - $target->value, 2, ',', '.') : '—' }}</td>
                        <td>
                            @if($achievement !== null)
                                {{ number_format($achievement, 2, ',', '.') }}%
                            @else
                                @include('planning._value', ['fact' => $values->get('rkpd_achievement:'.$quarter), 'money' => false])
                                @if($values->get('rkpd_achievement:'.$quarter)?->value !== null)<span>%</span><small class="block text-slate-600">Dari dokumen</small>@endif
                            @endif
                        </td>
                        <td>
                            @include('planning._value', ['fact' => $values->get('rpjmd_achievement:'.$quarter), 'money' => false])
                            @if($values->get('rpjmd_achievement:'.$quarter)?->value !== null)<span>%</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-slate-600">Belum ada indikator yang terhubung pada tingkat ini.</td></tr>
                @endforelse
            </x-ui.table>
            <div class="mt-3">{{ $indicators->links() }}</div>
        </x-ui.card>
    @endif

    @if($indicator)
        <section id="riwayat" class="scroll-mt-24">
            <x-ui.card title="Riwayat Indikator">
                <h3 class="text-lg font-semibold text-slate-900">{{ $indicator->name }}{{ $indicator->unit ? ' ('.$indicator->unit.')' : '' }}</h3>
                @foreach($outcomes as $outcome)
                    <p class="mt-1 text-sm text-slate-600">{{ $outcome }}</p>
                @endforeach
                @if(in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true))
                    <details class="mt-4 rounded-xl border border-slate-200 p-3">
                        <summary class="cursor-pointer text-sm font-semibold">Metode penghitungan</summary>
                        <form method="POST" action="{{ route('planning.indicator.update', $indicator->id) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                            @csrf
                            @method('PATCH')
                            <label class="text-sm font-semibold">Arah capaian
                                <select class="select mt-1 w-full" name="direction">
                                    @foreach(['review' => 'Perlu verifikasi', 'higher' => 'Semakin tinggi semakin baik', 'lower' => 'Semakin rendah semakin baik'] as $value => $label)
                                        <option value="{{ $value }}" @selected($indicator->direction === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm font-semibold">Nilai kumulatif saat sel sumber kosong
                                <select class="select mt-1 w-full" name="aggregation">
                                    @foreach(['review' => 'Perlu verifikasi', 'reported' => 'Pakai angka dokumen', 'sum' => 'Jumlah seluruh triwulan', 'last' => 'Posisi triwulan terpilih'] as $value => $label)
                                        <option value="{{ $value }}" @selected($indicator->aggregation === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button class="btn-secondary self-end justify-center" type="submit">Simpan Metode</button>
                        </form>
                    </details>
                    @if($mappingCandidates->isNotEmpty())
                        <details class="mt-3 rounded-xl border border-slate-200 p-3">
                            <summary class="cursor-pointer text-sm font-semibold">Verifikasi padanan indikator lintas tahun</summary>
                            <form method="POST" action="{{ route('planning.indicator.map', $indicator->id) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                                @csrf
                                <label class="text-sm font-semibold">Indikator padanan
                                    <select class="select mt-1 w-full" name="canonical_id" required>
                                        <option value="">Pilih indikator</option>
                                        @foreach($mappingCandidates as $candidate)
                                            <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="text-sm font-semibold">Dasar verifikasi
                                    <input class="input mt-1 w-full" name="reason" maxlength="1000" required>
                                </label>
                                <button class="btn-secondary self-end justify-center" type="submit">Simpan Pemetaan</button>
                            </form>
                        </details>
                    @endif
                @endif
                @include('planning._history')
            </x-ui.card>
        </section>
    @endif
</div>
@endsection
