<section id="data-pasada" class="bps-latest publication-source-pasada max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4" aria-labelledby="pasada-home-title">
    <div class="bps-latest-heading">
        <div>
            <h2 id="pasada-home-title">Data dan Publikasi PASADA</h2>
            <p>Publikasi dan data sektoral Nias Barat serta Provinsi Sumatera Utara.</p>
        </div>
        <a href="{{ route('pasada.index') }}" class="bps-latest-all">Jelajahi Data PASADA <span aria-hidden="true">&#8594;</span></a>
    </div>
    @if(($pasadaPublications['stale'] && $pasadaPublications['data']) || ($pasadaLocal['stale'] && $pasadaLocal['data']))
        <p class="bps-footnote" role="status">Sebagian data ditampilkan dari pembaruan terakhir PASADA.</p>
    @endif
    @if($pasadaItems->isNotEmpty())
        <div class="pasada-home-grid">
            @foreach($pasadaItems as $item)
                @include('pasada._card', ['item' => $item, 'bookLayout' => (bool) $item['download']])
            @endforeach
        </div>
    @else
        <div class="bps-latest-empty" role="status">
            {{ $pasadaPublications['data'] === null || $pasadaLocal['data'] === null ? 'Data PASADA belum dapat dimuat.' : 'Belum ada data PASADA untuk ditampilkan.' }}
        </div>
    @endif
</section>
