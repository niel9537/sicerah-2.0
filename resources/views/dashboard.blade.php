@extends('layouts.app')

@section('title', 'Dasbor')
@section('subtitle', 'Ringkasan Sistem Evaluasi Kinerja & Pembangunan')

@section('content')
    <div class="dashboard space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-slate-100">
            <div>
                <p class="text-xs font-semibold text-slate-500 mb-2">TAHUN ANGGARAN {{ $tahun }}</p>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama }}</h2>
                <p class="text-sm text-slate-500 mt-2">Pantau perencanaan dan evaluasi pembangunan Nias Barat.</p>
                <div class="mt-3 text-xs text-slate-500">
                    <x-ui.updated-badge :at="$terakhirDiperbarui" variant="text" label="Kinerja diperbarui" emptyText="Realisasi tahun ini belum diinput" />
                </div>
            </div>
            <a href="{{ route('evaluasi.index') }}" class="btn-primary self-start shrink-0">Buka Evaluasi Renja &rarr;</a>
        </header>

        <dl class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-x-6 gap-y-5 rounded-2xl border border-slate-200 p-5 sm:p-6">
            @foreach([
                'total_rpjmd' => 'Indikator RPJMD',
                'iku' => 'IKU Daerah',
                'ikd' => 'Bank Data IKD',
                'ikk' => 'Indikator IKK',
                'lkpj' => 'Dokumen LKPJ',
                'evaluasi' => 'Evaluasi Renja',
            ] as $key => $label)
                <div>
                    <dt class="text-xs text-slate-500 font-medium">{{ $label }}</dt>
                    <dd class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats[$key]) }}</dd>
                </div>
            @endforeach
        </dl>

        @if($rkpd)
            <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-slate-200 p-5" aria-label="Ringkasan RKPD">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Evaluasi RKPD {{ $tahun }}</h2>
                    <p class="mt-1 text-xs text-slate-500">Laporan hingga Triwulan {{ [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$rkpd['quarter']] }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Serapan pagu tahunan</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-slate-900">{{ $rkpd['absorption'] !== null ? number_format($rkpd['absorption'], 2, ',', '.').'%' : 'Tidak tersedia' }}</p>
                </div>
                <a class="text-sm font-semibold text-red-800 hover:underline" href="{{ route('planning.index', ['tahun' => $tahun]) }}">Lihat RKPD &rarr;</a>
            </section>
        @endif

    {{-- ================= GRAFIK + PROGRESS ================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <div class="lg:col-span-2">
            <x-ui.card title="Anggaran vs Realisasi Triwulanan"
                       subtitle="Total pagu RENJA {{ $tahun }} dibanding realisasi (dalam juta rupiah)">
                <div class="relative h-64 sm:h-72"><canvas id="chartAnggaran" role="img" aria-label="Grafik pagu tahunan dan realisasi per triwulan"></canvas></div>
            </x-ui.card>
        </div>

        <x-ui.card title="Progres Pengisian" subtitle="Sub kegiatan yang telah diisi realisasi">
            <div class="space-y-6">
                @foreach([1,2,3,4] as $tw)
                    @php
                        $jumlah = $sudahIsiTw[$tw] ?? 0;
                        $pct = $totalSub ? round($jumlah / $totalSub * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <span class="font-bold text-slate-700">Triwulan {{ ['I','II','III','IV'][$tw-1] }}</span>
                            <span class="text-xs font-semibold text-slate-500">{{ $jumlah }} / {{ $totalSub }} (<span class="text-amber-700 font-bold">{{ $pct }}%</span>)</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-slate-700 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    {{-- ================= OVERVIEW + HIGHLIGHTS ================= --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
        <div class="xl:col-span-2">
            <x-ui.card title="Sebaran Indikator RPJMD 2025–2030" subtitle="Berdasarkan dokumen resmi RPJMD Kabupaten Nias Barat">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ number_format($indicatorOverview['total']) }}</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Total Indikator RPJMD</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ number_format($indicatorOverview['daerah']) }}</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Tingkat Daerah</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ number_format($indicatorOverview['opd']) }}</p>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Per Perangkat Daerah</p>
                    </div>
                </div>
                <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap gap-2.5">
                    <a href="{{ route('rpjmd.index') }}" class="btn-secondary btn-sm">Kelola Indikator RPJMD</a>
                    <a href="{{ route('indikator.index', ['jenis' => 'IKU', 'lingkup' => 'daerah']) }}" class="btn-secondary btn-sm">Lihat {{ $stats['iku'] }} IKU Daerah</a>
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="{{ $stats['iku'] }} IKU Daerah RPJMD" subtitle="Target & Capaian Tahun {{ $tahun }}">
            <div class="space-y-3.5 max-h-[300px] overflow-y-auto pr-1">
                @forelse($macroHighlights as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="text-xs leading-5 text-slate-700 font-semibold">{{ $item['nama'] }}</p>
                            @if(!empty($item['satuan']))
                                <span class="text-[10px] text-slate-400 font-medium">{{ $item['satuan'] }}</span>
                            @endif
                        </div>
                        <p class="text-sm font-extrabold text-slate-900 text-right whitespace-nowrap bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100">
                            {{ $item['selected']['raw'] ?: '—' }}
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-4 text-center">Indikator RPJMD belum dimuat.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>

    {{-- ================= SHORTCUT + AKTIVITAS (Matching Image 1 Lists) ================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2">
            <x-ui.card title="Aktivitas Terbaru" subtitle="Evaluasi yang baru saja diinput / diperbarui">
                @if($aktivitas->isEmpty())
                    <x-ui.empty-state title="Belum ada aktivitas"
                                      description="Aktivitas pengisian evaluasi renja akan tampil di sini." />
                @else
                    <ul class="divide-y divide-slate-100 -mx-6 sm:-mx-7">
                        @foreach($aktivitas as $a)
                            <li class="px-6 sm:px-7 py-3.5 flex items-start gap-3.5 hover:bg-slate-50/80 transition-colors">
                                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-700 border border-amber-200/80 flex items-center justify-center flex-shrink-0 shadow-xs">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-800 truncate">
                                        {{ $a->subKegiatan?->nama ?? '—' }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-0.5 font-medium">
                                        {{ $a->periode?->label }} • oleh <span class="font-semibold text-slate-700">{{ $a->creator?->nama ?? 'sistem' }}</span>
                                        · <x-ui.updated-badge :at="$a->updated_at" variant="text" label="" :icon="false" />
                                    </p>
                                </div>
                                <span class="{{ $a->statusBadgeClass() }}">{{ $a->statusLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card title="Akses Cepat" subtitle="Dokumen dan data pendukung">
            <nav class="divide-y divide-slate-100" aria-label="Akses cepat dashboard">
                @foreach([
                    ['url' => route('form81.index'), 'label' => 'Cetak Form 81 (E60)'],
                    ['url' => route('webgis.index'), 'label' => 'Peta pembangunan'],
                    ['url' => route('subkegiatan.index'), 'label' => 'Master Sub Kegiatan'],
                ] as $link)
                    <a href="{{ $link['url'] }}" class="flex items-center justify-between gap-3 py-4 text-sm font-medium text-slate-700 hover:text-red-800">
                        {{ $link['label'] }} <span aria-hidden="true">&rarr;</span>
                    </a>
                @endforeach
                @if(in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true))
                    <a href="{{ route('webgis.admin.index') }}" class="flex items-center justify-between py-4 text-sm font-medium text-slate-700 hover:text-red-800">Kelola WebGIS <span aria-hidden="true">&rarr;</span></a>
                @endif
            </nav>
        </x-ui.card>
    </div>
    </div>

    <style>
        .dashboard > .grid { margin-bottom: 0; }
        .dashboard .shadow-card { box-shadow: none; border-color: #e2e8f0; border-radius: 16px; }
        .dashboard h3 { font-weight: 700; white-space: normal; }
        .dashboard h3 + p { white-space: normal; line-height: 1.6; }
    </style>

    {{-- ================= SCRIPT CHART ================= --}}
    <script defer src="{{ asset('assets/vendor/chart.umd.min.js') }}"></script>
    <script>
        if (typeof Chart !== 'undefined') Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('chartAnggaran');
            if (!el || typeof Chart === 'undefined') return;
            const ctx = el.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 300);
            grad.addColorStop(0, 'rgba(173, 29, 48, 0.08)');
            grad.addColorStop(1, 'rgba(217, 119, 6, 0)');

            const budgetChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($chart['labels']),
                    datasets: [
                        {
                            label: 'Pagu tahunan (Rp juta)',
                            data: @json($chart['target']),
                            borderColor: '#94a3b8',
                            borderDash: [6, 6],
                            fill: false,
                            tension: 0.35,
                            pointRadius: 3,
                            borderWidth: 2,
                        },
                        {
                            label: 'Realisasi per triwulan (Rp juta)',
                            data: @json($chart['realisasi']),
                            borderColor: '#AD1D30',
                            backgroundColor: grad,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#AD1D30',
                            borderWidth: 2.5,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 650 },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { family: "'Plus Jakarta Sans', sans-serif", weight: '600' } } },
                        tooltip: {
                            callbacks: {
                                label: (c) => c.dataset.label + ': Rp ' + (c.parsed.y === null ? '-'  : c.parsed.y.toLocaleString('id-ID')) + ' Juta',
                            },
                        },
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(226, 232, 240, 0.6)' }, ticks: { callback: v => v.toLocaleString('id-ID') } },
                        x: { grid: { display: false } },
                    },
                },
            });
            const updateChartTheme = () => {
                const dark = document.documentElement.dataset.adminTheme === 'dark';
                const color = dark ? '#cbd5e1' : '#64748b';
                budgetChart.options.plugins.legend.labels.color = color;
                budgetChart.options.scales.x.ticks.color = color;
                budgetChart.options.scales.y.ticks.color = color;
                budgetChart.options.scales.y.grid.color = dark ? '#334155' : '#e2e8f0';
                budgetChart.update('none');
            };
            updateChartTheme();
            window.addEventListener('admin-theme-change', updateChartTheme);
        });
    </script>
@endsection
