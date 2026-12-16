<section class="bps-latest publication-source-bps max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-labelledby="bps-latest-title"
    x-data="publicationCarousel" @resize.window.debounce="update()"
    @mouseenter="hovered = true" @mouseleave="hovered = false"
    @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)"
    @touchstart.passive="hovered = true" @touchend.passive="hovered = false" @touchcancel.passive="hovered = false">
    <div class="bps-latest-heading">
        <div><h2 id="bps-latest-title">Publikasi BPS Terbaru</h2><p>Terbitan Badan Pusat Statistik Kabupaten Nias Barat.</p></div>
        <a class="bps-latest-all" href="{{ route('bps.index', ['kategori' => 'publication']) }}">Lihat Semua <span aria-hidden="true">&#8594;</span></a>
    </div>
    @if(count($bpsPublications))
        <div class="bps-latest-track" id="bps-latest-track" x-ref="track" @scroll.passive="update()" tabindex="0" aria-label="Daftar publikasi BPS terbaru, geser untuk melihat lainnya">
            @foreach($bpsPublications as $item)
                <article class="bps-latest-card publication-book-card">
                    @include('publications._book-cover', [
                        'title' => $item['title'], 'cover' => $item['cover'], 'source' => 'BPS Nias Barat',
                        'url' => $item['download'] ?: route('bps.index', ['kategori' => 'publication', 'q' => $item['title']]),
                        'external' => (bool) $item['download'],
                    ])
                    <div class="bps-latest-copy">@if($item['subject'])<span class="bps-latest-label">{{ $item['subject'] }}</span>@endif<h3>{{ $item['title'] }}</h3>
                        @if($item['date'])<p class="bps-latest-date">Terbit: {{ $item['date'] }}</p>@endif
                        @if($item['download'])<a href="{{ $item['download'] }}" target="_blank" rel="noopener noreferrer" aria-label="Unduh PDF {{ $item['title'] }} (tab baru)">Unduh PDF <span aria-hidden="true">&#8599;</span></a>@else<a href="{{ route('bps.index', ['kategori' => 'publication', 'q' => $item['title']]) }}">Lihat Publikasi <span aria-hidden="true">&#8594;</span></a>@endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="bps-latest-controls"><span>Geser untuk melihat publikasi lainnya</span><div><button type="button" @click="playing = !playing" :aria-label="playing ? 'Jeda pergeseran otomatis' : 'Mulai pergeseran otomatis'" :aria-pressed="playing" aria-controls="bps-latest-track"><span aria-hidden="true" x-text="playing ? 'Ⅱ' : '▶'">Ⅱ</span></button><button type="button" @click="move(-1)" :disabled="!previous" aria-label="Publikasi sebelumnya" aria-controls="bps-latest-track">&#8592;</button><button type="button" @click="move(1)" :disabled="!next" aria-label="Publikasi berikutnya" aria-controls="bps-latest-track">&#8594;</button></div></div>
    @else
        <div class="bps-latest-empty" role="status">{{ $bpsPublicationsUnavailable ? 'Publikasi BPS belum dapat dimuat. Silakan coba kembali beberapa saat lagi.' : 'Belum ada publikasi BPS yang tersedia.' }}</div>
    @endif
</section>
