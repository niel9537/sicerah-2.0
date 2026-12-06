@extends('layouts.public')

@section('title', 'Data Pilot Pembangunan')

@section('content')
<section class="portal-page">
    <div class="portal-breadcrumb"><a href="{{ route('landing') }}">Beranda</a><span>/</span><a href="{{ route('publik.publikasi') }}">Publikasi</a><span>/</span>Data Pilot Pembangunan</div>
    <h1>Data Pilot Pembangunan</h1>
    <p class="pilot-intro">Telusuri tingkat perencanaan, kemudian buka indikator untuk melihat target, realisasi, capaian dan sumbernya. Urutan tingkat ini merupakan navigasi dokumen; hubungan antarrekaman hanya berlaku jika telah dipetakan dalam sumber.</p>
    <nav class="pilot-cascade" aria-label="Tingkat perencanaan pembangunan">
    @foreach(['03_RPJMN'=>['◎','RPJMN'],'04_RPJMD_PROVINSI'=>['◈','RPJMD Provinsi'],'05_RPJMD_KABUPATEN'=>['⌂','RPJMD Nias Barat'],'23_SANDINGAN_PRIORITAS'=>['★','Program prioritas'],'16_MASTER_PROGRAM'=>['▦','Program umum'],'17_MASTER_KEGIATAN'=>['↳','Kegiatan'],'18_MASTER_SUBKEGIATAN'=>['↳','Subkegiatan']] as $key=>[$icon,$label])
    <a class="pilot-stage" href="{{ route('pilot.public.index',['section'=>$key]+array_filter(['year'=>$filters['year']??null,'q'=>$filters['q']??null])) }}" @if(($filters['section']??'')===$key) aria-current="step" @endif><span aria-hidden="true">{{ $icon }}</span><strong>{{ $label }}</strong></a>
    @endforeach
    </nav>

    @if($records === null)
        <div class="bps-state mt-6"><h2>Katalog belum tersedia</h2></div>
    @else
        <form class="bps-filters mt-6" method="get" action="{{ route('pilot.public.index') }}">
            <div><label for="pilot-q">Cari nama, wilayah, atau OPD</label><input id="pilot-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120"></div>
            <div>
                <label for="pilot-section">Kategori</label>
                <select id="pilot-section" name="section" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach($sections as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['section'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="pilot-year">Tahun</label><input id="pilot-year" name="year" type="number" min="1900" max="2200" value="{{ $filters['year'] ?? '' }}"></div>
            <button type="submit" class="btn-primary">Cari</button>
            <a class="bps-reset" href="{{ route('pilot.public.index') }}">Setel ulang</a>
        </form>

        @if($records->isEmpty())
            <div class="bps-state mt-6"><h2>{{ array_filter($filters) ? 'Tidak ada data yang cocok' : 'Belum ada data yang diterbitkan' }}</h2></div>
        @else
            <div class="bps-result-meta">
                <p>{{ number_format($records->total(), 0, ',', '.') }} rekaman</p>
                <div class="flex gap-4">
                    <a href="{{ route('pilot.public.export', ['format' => 'csv'] + $filters) }}">Unduh CSV</a>
                    <a href="{{ route('pilot.public.export', ['format' => 'json'] + $filters) }}">Unduh JSON</a>
                </div>
            </div>
            <div class="bps-table-wrap">
                <table class="bps-data-table">
                    <thead><tr><th scope="col">Nama</th><th scope="col">Kategori</th><th scope="col">Tahun</th><th scope="col">Wilayah</th><th scope="col">Satuan</th><th scope="col">Target</th><th scope="col">Realisasi</th><th scope="col">Capaian</th><th scope="col">Sumber</th></tr></thead>
                    <tbody>
                    @foreach($records as $record)
                        @php($data = $record->publicFields())
                        <tr>
                            <td><button type="button" class="pilot-detail" data-detail-url="{{ route('pilot.public.detail',$record) }}">{{ $data['nama'] }} <span aria-hidden="true">↗</span></button></td><td>{{ $sections[$data['kategori']] ?? $data['kategori'] }}</td>
                            <td>{{ $data['tahun'] ?? '–' }}</td><td>{{ $data['wilayah'] ?? '–' }}</td>
                            <td>{{ $data['satuan'] ?? '–' }}</td><td>{{ $data['target'] ?? '–' }}</td>
                            <td>{{ $data['realisasi'] ?? '–' }}</td><td>{{ $data['capaian'] ?? '–' }}</td>
                            <td>{{ $data['sumber'] }} ({{ $data['versi'] }})@if($data['halaman_pdf']), hlm. {{ $data['halaman_pdf'] }}@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $records->links() }}</div>
        @endif
    @endif
</section>
<dialog id="pilot-dialog" class="pilot-dialog"><div class="pilot-dialog-top"><h2>Detail indikator dan capaian</h2><button type="button" id="pilot-close" aria-label="Tutup detail">✕</button></div><div id="pilot-detail-body" aria-live="polite"></div></dialog>
<link rel="stylesheet" href="{{ asset('assets/pilot-cascade.css') }}?v={{ filemtime(public_path('assets/pilot-cascade.css')) }}">
<script defer src="{{ asset('assets/pilot-cascade.js') }}?v={{ filemtime(public_path('assets/pilot-cascade.js')) }}"></script>
@endsection
