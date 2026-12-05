@extends('layouts.app')

@section('title', 'Validasi Dokumen Perencanaan')
@section('subtitle', $source->filename)

@section('content')
<div class="grid gap-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a class="btn-secondary btn-sm" href="{{ route('planning.import.index') }}">Kembali ke dokumen</a>
        <p class="text-sm text-slate-600">Versi {{ $source->version }} · {{ $source->status === 'reconciled' ? 'Terekonsiliasi' : 'Perlu verifikasi' }}</p>
    </div>
    <x-ui.card title="Cakupan impor">
        <p class="mb-4 text-sm text-slate-700">{{ number_format($report['performance_records'] ?? 0, 0, ',', '.') }} nilai kinerja dan {{ number_format($report['finance_records'] ?? 0, 0, ',', '.') }} nilai anggaran.</p>
        <x-ui.table :headers="['Sheet', 'Baris terarsip', 'Klasifikasi']">
            @foreach($report['sheets'] ?? [] as $name => $sheet)
                <tr>
                    <td>{{ $name }}</td><td>{{ $sheet['source_rows'] }} / {{ $sheet['used_rows'] }}</td>
                    <td>{{ collect($sheet['classified'])->map(fn ($count, $type) => $type.' '.$count)->implode(' · ') }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <x-ui.card title="Rekonsiliasi anggaran">
        <x-ui.table :headers="['Ukuran', 'Tahun / TW', 'Total dokumen', 'Total bidang urusan', 'Total program']">
            @foreach($report['totals'] ?? [] as $total)
                <tr>
                    <td>{{ ['indicative' => 'Pagu Renstra', 'rkpd_target' => 'Pagu RKPD', 'quarter_actual' => 'Realisasi triwulanan', 'cumulative' => 'Realisasi kumulatif'][$total['measure']] ?? $total['measure'] }}</td>
                    <td>{{ $total['year'] }} / {{ $total['quarter'] ?: '—' }}</td>
                    @foreach(['source_total', 'fields_total', 'programs_total'] as $column)
                        <td class="whitespace-nowrap tabular-nums">{{ $total[$column] !== null ? 'Rp '.number_format((float) $total[$column], 2, ',', '.') : 'Tidak tersedia' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <x-ui.card title="Catatan verifikasi">
        <div class="mb-4 flex flex-wrap gap-2">
            <a class="btn-secondary btn-sm" href="{{ route('planning.import.show', $source->id) }}">Semua catatan</a>
            @foreach($report['issues'] ?? [] as $code => $count)
                <a class="btn-secondary btn-sm" href="{{ route('planning.import.show', ['document' => $source->id, 'kode' => $code]) }}">{{ $code }} ({{ $count }})</a>
            @endforeach
        </div>
        <x-ui.table :headers="['Lokasi', 'Temuan']">
            @forelse($issues as $issue)
                <tr>
                    <td>
                        @if($issue->source_row_id)
                            <a class="whitespace-nowrap text-amber-900 hover:underline" href="{{ route('planning.import.row', $issue->source_row_id) }}">{{ $issue->sheet }} · {{ $issue->row_number }}</a>
                        @else
                            Ringkasan
                        @endif
                    </td>
                    <td>{{ $issue->message }}</td>
                </tr>
            @empty
                <tr><td colspan="2">Tidak ada catatan untuk pilihan ini.</td></tr>
            @endforelse
        </x-ui.table>
        <div class="mt-3">{{ $issues->links() }}</div>
    </x-ui.card>
</div>
@endsection
