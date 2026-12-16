@extends('layouts.public')

@section('title', 'Data PASADA')
@section('meta_description', 'Data sektoral dan publikasi PASADA untuk Kabupaten Nias Barat dan Provinsi Sumatera Utara di SICERAH.')

@section('content')
<section class="portal-page bps-page">
    <div class="portal-breadcrumb"><a href="{{ route('landing') }}">Beranda</a><span>/</span><a href="{{ route('publik.publikasi') }}">Publikasi</a><span>/</span>Data PASADA</div>
    <div class="bps-heading">
        <div><h1>Data PASADA</h1><p>Data sektoral dan publikasi dari Portal Anjungan Satu Data Sumatera Utara.</p></div>
        <a class="bps-source" href="{{ \App\Services\PasadaService::PORTAL }}" target="_blank" rel="noopener noreferrer">Portal PASADA &#8599;</a>
    </div>
    <nav class="bps-tabs" aria-label="Wilayah data PASADA">
        @foreach(\App\Services\PasadaService::REGIONS as $key => $label)
            <a href="{{ route('pasada.index', ['wilayah' => $key, 'kategori' => $category]) }}" @class(['is-active' => $region === $key]) @if($region === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <nav class="bps-tabs" aria-label="Jenis data PASADA">
        @foreach(['tabel' => 'Tabel Sektoral', 'publikasi' => 'Publikasi'] as $key => $label)
            <a href="{{ route('pasada.index', ['wilayah' => $region, 'kategori' => $key]) }}" @class(['is-active' => $category === $key]) @if($category === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form class="bps-filters" method="get" action="{{ route('pasada.index') }}">
        <input type="hidden" name="wilayah" value="{{ $region }}">
        <input type="hidden" name="kategori" value="{{ $category }}">
        <div>
            <label for="pasada-q">Cari judul atau instansi</label>
            <input type="search" id="pasada-q" name="q" value="{{ $keyword }}" maxlength="150" placeholder="Contoh: kesehatan">
        </div>
        <button class="btn-primary" type="submit">Cari</button>
    </form>
    @if($catalog['data'] === null)
        <div class="bps-state" role="alert"><h2>Data PASADA belum dapat dimuat</h2><a href="{{ request()->fullUrl() }}">Coba lagi</a></div>
    @else
        <div class="bps-result-meta">
            <p>{{ $items->total() }} hasil</p>
            <span>{{ $catalog['stale'] ? 'Salinan terakhir dari PASADA' : 'Diambil dari PASADA' }} · @include('pasada._timestamp', ['timestamp' => $catalog['retrieved_at']])</span>
        </div>
        <div @class(['bps-grid', 'bps-publications' => $category === 'publikasi'])>
            @forelse($items as $item)
                @include('pasada._card', ['item' => $item, 'bookLayout' => $category === 'publikasi'])
            @empty
                <div class="bps-state"><h2>{{ $keyword ? 'Tidak ada hasil pencarian' : 'Belum ada data untuk pilihan ini' }}</h2></div>
            @endforelse
        </div>
        @if($items->hasPages())
            <nav class="bps-pagination" aria-label="Halaman hasil PASADA">
                @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">&#8592; Sebelumnya</a>@endif
                <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
                @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya &#8594;</a>@endif
            </nav>
        @endif
        @if($region === 'sumut' && $category === 'tabel')
            <p class="bps-footnote">Katalog provinsi disaring dari 100 tabel terbaru PASADA.</p>
        @endif
    @endif
</section>
@endsection
