@php
    $labels = [
        'baseline' => 'Baseline',
        'reference' => 'Nilai referensi',
        'renstra_target' => 'Target Renstra',
        'rkpd_target' => 'Target RKPD',
        'quarter_actual' => 'Realisasi triwulanan',
        'cumulative' => 'Realisasi kumulatif',
        'annual_actual' => 'Realisasi tahunan',
        'rkpd_achievement' => 'Capaian RKPD (%)',
        'rkpd_end_reference' => 'Target akhir RPJMD menurut RKPD',
        'rpjmd_prior' => 'Realisasi RPJMD s.d. tahun sebelumnya',
        'rpjmd_actual' => 'Realisasi terhadap RPJMD',
        'rpjmd_achievement' => 'Capaian terhadap RPJMD (%)',
    ];
@endphp
<div class="mt-4">
    <x-ui.table :headers="['Tahun', 'Triwulan', 'Jenis Data', 'Nilai', 'Sumber']">
        @foreach($history as $fact)
            <tr>
                <td>{{ $fact->year }}</td>
                <td>{{ $fact->quarter ?: '—' }}</td>
                <td>
                    {{ $labels[$fact->measure] ?? $fact->measure }}
                    @if($historyIds->count() > 1)<small class="block text-slate-600">{{ $fact->indicator_name }}</small>@endif
                </td>
                <td>@include('planning._value', ['fact' => $fact, 'money' => false])</td>
                <td class="text-xs text-slate-600">
                    @if(in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true))
                        <a class="text-amber-900 hover:underline" href="{{ route('planning.import.row', $fact->source_row_id) }}">{{ $fact->filename }} · {{ $fact->sheet }}!{{ $fact->source_column }}{{ $fact->row_number }}</a>
                    @else
                        {{ $fact->filename }} · {{ $fact->sheet }}!{{ $fact->source_column }}{{ $fact->row_number }}
                    @endif
                    <small class="block">Versi {{ $fact->version }}</small>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
    <div class="mt-3">{{ $history->links() }}</div>
</div>
