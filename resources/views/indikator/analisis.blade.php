@extends('layouts.public')

@section('title', 'SI PINTAR — Analisis Perencanaan Kinerja')
@section('meta_description', 'Analisis target, realisasi, tren dan perubahan indikator kinerja Kabupaten Nias Barat.')

@section('content')
<section class="bg-[#741421] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-extrabold">SI PINTAR</h1>
        <p class="mt-2 text-lg">Sistem Informasi Perencanaan dan Interpretasi Target serta Realisasi</p>
        <p class="mt-3 text-sm text-white/80">Analisis otomatis indikator kinerja untuk mendukung evaluasi dan tindak lanjut perencanaan Kabupaten Nias Barat.</p>
    </div>
</section>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <form method="GET" class="bg-white border border-slate-200 rounded-2xl p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
        <label class="text-sm font-medium text-slate-700">Kelompok indikator
            <select name="jenis" class="select mt-1 w-full">
                @foreach(['IKD' => 'Bank Data IKD', 'IKU_DAERAH' => 'IKU Daerah', 'IKU_OPD' => 'IKU OPD', 'IKK' => 'IKK', 'MAKRO' => 'Makro'] as $key => $label)
                    <option value="{{ $key }}" @selected($jenis === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">Tahun
            <select name="tahun" class="select mt-1 w-full">
                @foreach(range(2030, 2020) as $year)
                    <option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">Periode realisasi
            <select name="periode" class="select mt-1 w-full">
                @foreach(['auto' => 'Final tahunan / triwulan terakhir tersedia', '0' => 'Final tahunan', '1' => 'Triwulan I', '2' => 'Triwulan II', '3' => 'Triwulan III', '4' => 'Triwulan IV'] as $key => $label)
                    <option value="{{ $key }}" @selected((string) $periode === (string) $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">Cari indikator
            <input class="input mt-1 w-full" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama indikator">
        </label>
        <label class="text-sm font-medium text-slate-700">OPD pengampu
            <select name="kode_opd" class="select mt-1 w-full">
                <option value="">Semua OPD</option>
                @foreach($opds as $code => $name)
                    <option value="{{ $code }}" @selected(($filters['kode_opd'] ?? '') === $code)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-3">
            <button type="submit" class="btn-primary">Analisis</button>
            <a href="{{ route('kinerja.analisis') }}" class="text-sm text-slate-600 underline">Reset</a>
        </div>
        @if($errors->any())
            <p class="text-red-700 text-sm md:col-span-3">{{ $errors->first() }}</p>
        @endif
    </form>

    <details class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
        <summary class="font-semibold cursor-pointer text-slate-800">Cara membaca hasil analisis</summary>
        <div class="mt-3 space-y-2 leading-relaxed">
            <p>Narasi disusun dengan aturan berbasis data menggunakan PHP dan MathPHP. Mode otomatis memilih final tahunan jika tersedia, kemudian triwulan terakhir yang terisi. Realisasi ditolak dilewati. Perbandingan tahun menggunakan periode yang sama, dan tren dihitung bila tersedia sedikitnya tiga observasi numerik pada periode setara.</p>
            <p>Target triwulanan digunakan jika terisi, lalu target tahunan sebagai acuan progres. Arah positif berarti semakin tinggi semakin baik, arah negatif berarti semakin rendah semakin baik. Persentase capaian menggunakan realisasi ÷ target × 100 untuk arah positif dan (2 − realisasi ÷ target) × 100 untuk arah negatif. Target nol atau negatif ditelaah melalui selisih dan status pemenuhan. Target rentang dinilai berdasarkan batas bawah dan atas.</p>
            <p>Peringatan statistik muncul jika nilai menyimpang lebih dari tiga simpangan baku terhadap sedikitnya tiga observasi historis pada periode setara, atau berubah setelah riwayat konstan. Tanda khusus sumber, nilai kualitatif, dan arah indikator yang belum ditetapkan dijelaskan dalam narasi. Rekomendasi disusun dari kondisi capaian dan kelengkapan data. Nilai yang belum diverifikasi tetap mengikuti status pencatatan di SICERAH.</p>
        </div>
    </details>
    <p class="text-sm text-slate-600">{{ $items->total() }} indikator · Tahun {{ $tahun }} · Maksimal 10 indikator per halaman</p>
    @forelse($items as $row)
        @php
            $indicator = $row['indicator'];
            $result = $row['analysis'];
        @endphp
        <article class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap justify-between items-start gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $indicator->nama }}</h2>
                    <p class="text-xs text-slate-500 mt-1">{{ $indicator->kode_tampilan }} · {{ $indicator->aspek }} · {{ $indicator->perangkat_daerah ?? 'Kabupaten Nias Barat' }} · {{ $indicator->dokumen_sumber }}</p>
                </div>
                <span class="rounded-lg px-3 py-1 text-xs font-semibold {{ $result['anomalies'] ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700' }}">{{ $result['status'] }}</span>
            </div>
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm bg-slate-50 rounded-xl p-4">
                <div><dt class="text-slate-500">Realisasi {{ $result['period'] }}</dt><dd class="mt-1 font-bold">{{ $result['actual'] ?? 'Belum tersedia' }} {{ $result['actual'] !== null ? $indicator->satuan : '' }}</dd></div>
                <div><dt class="text-slate-500">Target {{ $result['target_period'] }}</dt><dd class="mt-1 font-bold">{{ $result['target'] ?? 'Belum tersedia' }} {{ $result['target'] !== null ? $indicator->satuan : '' }}</dd></div>
                <div><dt class="text-slate-500">Target tahunan</dt><dd class="mt-1 font-bold">{{ $result['annual_target'] ?? 'Belum tersedia' }}</dd></div>
                <div><dt class="text-slate-500">Arah keberhasilan</dt><dd class="mt-1 font-semibold">{{ match($result['direction']) { 'positif' => 'Semakin tinggi semakin baik', 'negatif' => 'Semakin rendah semakin baik', default => 'Belum ditetapkan' } }}</dd></div>
            </dl>
            <p class="text-sm leading-7 text-slate-700">{{ $result['narrative'] }}</p>
        </article>
    @empty
        <p class="rounded-xl border border-slate-200 p-6 text-slate-600">Belum ada indikator yang sesuai dengan filter. Ubah kelompok indikator, OPD, atau kata pencarian.</p>
    @endforelse
    {{ $items->links() }}
</section>
@endsection
