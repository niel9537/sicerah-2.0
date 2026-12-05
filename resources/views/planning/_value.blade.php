@if($fact?->value_status === 'reported')
    <span class="tabular-nums whitespace-nowrap">{{ $money ?? false ? 'Rp ' : '' }}{{ rtrim(rtrim(number_format((float) $fact->value, $money ?? false ? 2 : 8, ',', '.'), '0'), ',') }}</span>
@else
    <span class="text-slate-500 text-xs whitespace-nowrap">{{ [
        'blank' => 'Kosong',
        'not_applicable' => 'Tidak berlaku',
        'not_reported' => 'Belum dilaporkan',
        'conflict' => 'Perlu rekonsiliasi',
        'review' => 'Perlu verifikasi',
        'uncalculated' => 'Rumus belum dihitung',
        'outside_period' => 'Di luar periode',
    ][$fact?->value_status] ?? 'Tidak tersedia' }}</span>
@endif
