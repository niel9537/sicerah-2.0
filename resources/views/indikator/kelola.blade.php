@extends('layouts.app')

@section('title', 'Kelola Capaian Indikator')
@section('subtitle', Str::limit($indikator->nama, 80))

@section('content')
    <x-ui.breadcrumb :items="['Indikator' => route('indikator.index', ['jenis' => $indikator->kategori_utama, 'lingkup' => $indikator->lingkup] + ($indikator->diarsipkan ? ['arsip' => 1] : [])), Str::limit($indikator->nama, 40) => '']" />

    {{-- Header info --}}
    <x-ui.card class="mb-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm flex-1">
                <div>
                    <p class="text-xs text-slate-500">Jenis</p>
                    <p><span class="badge-maroon">{{ $indikator->kategori_utama }}</span></p>
                    @if($indikator->baris_bank_rpjmd)
                        <p class="mt-1 text-xs text-slate-600">{{ $indikator->kode_tampilan }} · {{ Str::headline(Str::lower($indikator->aspek ?? '')) }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs text-slate-500">OPD Pengampu</p>
                    <p class="font-medium">{{ $indikator->perangkat_daerah ?? 'Daerah' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Satuan</p>
                    <p class="font-medium">{{ $indikator->satuan ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Sumber Data</p>
                    <p class="font-medium">{{ $indikator->dokumen_sumber }}</p>
                </div>
            </div>

            <x-ui.updated-badge :at="$terakhirDiperbarui" label="Capaian diperbarui" class="flex-shrink-0" />
        </div>
    </x-ui.card>

    {{-- Grafik capaian tahunan — hanya ditampilkan kalau ada minimal satu tahun dengan
         target/realisasi berupa angka. Nilai berupa teks ("N/A", salah ketik, dsb) dilewati
         dari grafik, bukan dipaksa jadi 0, supaya grafiknya tidak menyesatkan. --}}
    @if($adaDataGrafik)
        <x-ui.card title="Tren Capaian {{ reset($rentangTahun) }}–{{ end($rentangTahun) }}"
                   subtitle="Persentase capaian tahunan (realisasi terakhir yang tercatat ÷ target)"
                   class="mb-4">
            @if($adaNilaiDilewati)
                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mb-4 flex items-start gap-2">
                    <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-8.99 4.5h.01" />
                    </svg>
                    <span>Sebagian tahun berisi target/realisasi berupa teks (bukan angka), jadi titik tahun itu dilewati dari grafik ini. Nilai aslinya tetap tersimpan dan bisa dicek di tabel bawah.</span>
                </p>
            @endif
            <canvas id="chartIndikator" height="80"></canvas>
        </x-ui.card>
    @else
        <x-ui.card class="mb-4">
            <x-ui.empty-state title="Grafik belum bisa ditampilkan"
                               description="Target & realisasi indikator ini belum berupa angka yang valid, jadi belum ada yang bisa digambar. Isi datanya di tabel bawah ini — grafik akan otomatis muncul begitu ada nilai numerik." />
        </x-ui.card>
    @endif

    <x-ui.card title="Target dan Realisasi">
        @if($indikator->diarsipkan)
            <p class="mb-4 text-sm text-slate-600">
                Arsip indikator. Nilai historis tersedia untuk penelusuran.
                @if($indikator->indikator_induk_id)
                    <a class="font-semibold text-maroon-700 underline" href="{{ route('indikator.kelola', $indikator->indikator_induk_id) }}">Buka indikator aktif</a>
                @endif
            </p>
        @endif
        <div class="overflow-x-auto">
            <table class="table-modern min-w-full">
                <thead><tr>
                    <th>Tahun</th>
                    @foreach(['Tahunan', 'TW I', 'TW II', 'TW III', 'TW IV'] as $periode)
                        <th class="whitespace-nowrap">{{ $periode }}</th>
                    @endforeach
                    <th class="whitespace-nowrap">Capaian terpilih</th>
                </tr></thead>
                <tbody>
                    @foreach($rentangTahun as $tahun)
                        <tr class="align-top">
                            <td class="pt-4 font-semibold">
                                {{ $tahun }}
                                <x-ui.updated-badge :at="$baris[$tahun]['updated_at']" variant="text" label="" emptyText="Belum diisi" :icon="false" />
                            </td>
                            @foreach(['Tahunan', 'TW I', 'TW II', 'TW III', 'TW IV'] as $tw => $periode)
                                @php
                                    $target = $baris[$tahun]['target']->get($tw)?->target;
                                    $realisasi = $baris[$tahun]['realisasi']->get($tw);
                                    $label = $tw ? $periode : 'Final tahunan';
                                @endphp
                                <td class="min-w-40">
                                    @if($indikator->diarsipkan)
                                        <div class="text-xs">Target {{ $target ?? '—' }}</div>
                                        <div class="text-xs">Realisasi {{ $realisasi?->realisasi ?? '—' }}</div>
                                    @else
                                        @if($tw === 0 || $dukunganTargetTw)
                                            <form method="POST" action="{{ $tw
                                                ? route('indikator.target.triwulan', [$indikator, $tahun, $tw])
                                                : route('indikator.target.simpan', [$indikator, $tahun]) }}" class="mb-2">
                                                @csrf
                                                <label class="block text-xs font-medium">Target
                                                    <input type="text" name="target" maxlength="100" value="{{ $target }}" placeholder="—"
                                                        aria-label="Target {{ $periode }} {{ $tahun }}" class="input !py-1 !text-xs w-28">
                                                </label>
                                                <button type="submit" class="btn-secondary btn-sm mt-1" aria-label="Simpan target {{ $periode }} {{ $tahun }}">Simpan target</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('indikator.realisasi.simpan', [$indikator, $tahun, $tw]) }}" class="space-y-1">
                                            @csrf
                                            <label class="block text-xs font-medium">Realisasi
                                                <input type="text" name="realisasi" maxlength="100" value="{{ $realisasi?->realisasi }}" placeholder="—"
                                                    aria-label="Realisasi {{ $label }} {{ $tahun }}" class="input !py-1 !text-xs w-28">
                                            </label>
                                            <select name="status" aria-label="Status {{ $label }} {{ $tahun }}" class="select !py-1 !text-xs">
                                                <option value="">Belum diperiksa</option>
                                                @foreach(['draft' => 'Draf', 'diajukan' => 'Diajukan', 'diverifikasi' => 'Diverifikasi', 'ditolak' => 'Ditolak'] as $status => $caption)
                                                    <option value="{{ $status }}" @selected($realisasi?->status === $status)>{{ $caption }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn-primary btn-sm block" aria-label="Simpan realisasi {{ $label }} {{ $tahun }}">Simpan realisasi</button>
                                        </form>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-xs whitespace-nowrap">
                                <strong>{{ $points[$tahun]['actual_raw'] ?? '—' }}</strong>
                                @if($points[$tahun]['actual_period'])<span class="block text-slate-500">{{ $points[$tahun]['actual_period'] }}</span>@endif
                                @if($grafikCapaian[$tahun] !== null)<span class="block text-slate-500">{{ number_format($grafikCapaian[$tahun], 1, ',', '.') }}% dari target tahunan</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500 mt-3">Realisasi final tahunan dipakai jika tersedia. Jika belum ada, sistem memilih triwulan terakhir yang terisi. Kosongkan nilai lalu simpan untuk menghapus nilai pada periode tersebut.</p>
    </x-ui.card>


    @if($adaDataGrafik)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        if (typeof Chart !== 'undefined') Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        (function () {
            const ctx = document.getElementById('chartIndikator');
            if (!ctx) return;

            const grad = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
            grad.addColorStop(0, 'rgba(139,30,48,.35)');
            grad.addColorStop(1, 'rgba(139,30,48,0)');

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json(array_map('strval', $rentangTahun)),
                    datasets: [
                        {
                            type: 'line',
                            label: 'Capaian (%)',
                            data: @json(array_values($grafikCapaian)),
                            borderColor: '#8b1e30',
                            backgroundColor: grad,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 5,
                            pointBackgroundColor: '#8b1e30',
                            yAxisID: 'yCapaian',
                            // Nilai null (tahun dengan target/realisasi bukan angka) sengaja
                            // TIDAK disambung jadi garis — biar keliatan sebagai celah, bukan
                            // seolah-olah datanya menurun/naik mulus padahal cuma kosong.
                            spanGaps: false,
                            order: 0,
                        },
                        {
                            type: 'bar',
                            label: 'Target',
                            data: @json(array_values($grafikTarget)),
                            backgroundColor: 'rgba(148, 163, 184, .5)',
                            borderRadius: 6,
                            yAxisID: 'yNilai',
                            order: 2,
                        },
                        {
                            type: 'bar',
                            label: 'Realisasi',
                            data: @json(array_values($grafikRealisasi)),
                            backgroundColor: 'rgba(220, 72, 85, .8)',
                            borderRadius: 6,
                            yAxisID: 'yNilai',
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: {
                            callbacks: {
                                label: (c) => c.parsed.y === null
                                    ? c.dataset.label + ': bukan angka'
                                    : c.dataset.label + ': ' + c.parsed.y.toLocaleString('id-ID') + (c.dataset.yAxisID === 'yCapaian' ? '%' : ''),
                            },
                        },
                    },
                    scales: {
                        yNilai: {
                            beginAtZero: true,
                            position: 'left',
                            title: { display: true, text: 'Nilai ({{ $indikator->satuan ?? '' }})' },
                        },
                        yCapaian: {
                            beginAtZero: true,
                            position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: { callback: v => v + '%' },
                            title: { display: true, text: 'Capaian (%)' },
                        },
                    },
                },
            });
        })();
    </script>
    @endif
@endsection
