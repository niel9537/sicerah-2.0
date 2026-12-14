@php
$slides = ($carouselPublications ?? collect())->map(fn ($publication) => [
    'tag' => $publication->kategori.' | '.$publication->published_at->format('d/m/Y'),
    'title' => $publication->judul,
    'accent' => '',
    'description' => \Illuminate\Support\Str::limit($publication->ringkasan, 220),
    'button' => 'Baca Selengkapnya',
    'url' => route('publik.publikasi.show', $publication),
    'image_url' => $publication->cover_url,
])->all();
if (empty($slides)) {
    $slides = [[
        'tag' => 'Portal Data & Kinerja Daerah',
        'title' => 'Pembangunan Terarah,',
        'accent' => 'Nias Barat Semakin Cerah',
        'description' => 'SICERAH mengintegrasikan data perencanaan, kinerja, dan informasi spasial untuk pembangunan Kabupaten Nias Barat yang transparan dan akuntabel.',
        'button' => 'Jelajahi Data',
        'url' => route('indikator.publik'),
        'image_url' => asset('images/bappelitbangda-hero-small.webp'),
    ]];
}
@endphp
<section class="portal-hero-wrap" aria-label="Sorotan SICERAH" aria-roledescription="karusel" x-data="portalCarousel({{ count($slides) }})" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget)" @keydown.arrow-right="slide = (slide + 1) % total" @keydown.arrow-left="slide = (slide + total - 1) % total">
    <div class="portal-hero">
        @foreach($slides as $slide)
        <article class="portal-slide" x-show="slide === {{ $loop->index }}" x-transition.opacity.duration.500ms @if(!$loop->first) x-cloak @endif>
            <img class="portal-hero-image" src="{{ $slide['image_url'] }}" alt="{{ $slide['title'] }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
            <div class="portal-hero-overlay"></div><div class="portal-hero-pattern" aria-hidden="true"></div>
            @if($loop->first)
                <div class="hero-pimpinan-overlay" aria-label="Pimpinan Kabupaten Nias Barat">
                    <div class="hero-pimpinan-box hero-pimpinan-box--bupati">
                        <img src="{{ asset('images/pimpinan/bupati.png') }}" alt="Bupati dan Wakil Bupati Nias Barat" loading="eager" decoding="async">
                        <div class="hero-pimpinan-names">
                            <div><span>Bupati Nias Barat</span><strong>Dr. Eliyunus Waruwu, S.Pt., M.Si., M.M.</strong></div>
                            <div><span>Wakil Bupati Nias Barat</span><strong>Sozisokhi Hia, S.H., M.M.</strong></div>
                        </div>
                    </div>
                    <div class="hero-pimpinan-box hero-pimpinan-box--bappelitbangda">
                        <img src="{{ asset('images/pimpinan/kaban.png') }}" alt="Kepala Badan dan Sekretaris Bappelitbangda" loading="eager" decoding="async">
                        <div class="hero-pimpinan-names">
                            <div><span>Kepala Bappelitbangda</span><strong>Yupiter Hia, S.T., M.Si</strong></div>
                            <div><span>Sekretaris Bappelitbangda</span><strong>Taroni Gulo, S.KM, MM</strong></div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="portal-hero-copy"><span class="portal-hero-tag"><span aria-hidden="true">&#9638;</span> {{ $slide['tag'] }}</span>
                <h1>{{ $slide['title'] }}
                    @if($slide['accent'])
                        <br><span>{{ $slide['accent'] }}</span>
                    @endif
                </h1>
                <p>{{ $slide['description'] }}</p><a class="portal-gold-button" href="{{ $slide['url'] }}">{{ $slide['button'] }} <span aria-hidden="true">&#8594;</span></a>
            </div>
        </article>
        @endforeach
        @if(count($slides) > 1)
        <button class="portal-slide-arrow previous" @click="slide = (slide + total - 1) % total" aria-label="Sorotan sebelumnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
        <button class="portal-slide-arrow next" @click="slide = (slide + 1) % total" aria-label="Sorotan berikutnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
        <div class="portal-slide-dots">@foreach($slides as $slide)<button @click="slide = {{ $loop->index }}" :class="{ 'is-active': slide === {{ $loop->index }} }" :aria-pressed="slide === {{ $loop->index }}" aria-label="Tampilkan sorotan {{ $loop->iteration }}"></button>@endforeach</div>
        @endif
    </div>
    <div class="portal-service-connections" aria-labelledby="portal-connections-title">
        <div class="portal-connections-heading">
            <span class="portal-connections-line" aria-hidden="true"></span>
            <div><h2 id="portal-connections-title">Data dan Layanan Pemerintahan</h2><p>Mendukung perencanaan pembangunan daerah</p></div>
        </div>
        <div class="portal-connections-links">
            <a class="portal-service-link" href="{{ route('bps.index') }}">
                <div class="portal-service-logo"><img src="{{ asset('images/logo-bps.png') }}" alt="Badan Pusat Statistik" width="150" height="117"></div>
                <div class="portal-service-text"><strong>BPS Kabupaten Nias Barat</strong><span>Integrasi data statistik</span></div>
                <svg class="portal-service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
            <a class="portal-service-link" href="{{ route('pasada.index') }}">
                <div class="portal-service-logo"><img src="{{ asset('images/logo-pasada-small.webp') }}" alt="Logo PASADA" width="968" height="817" loading="lazy" decoding="async"></div>
                <div class="portal-service-text"><strong>PASADA Sumatera Utara</strong><span>Data sektoral dan publikasi</span></div>
                <svg class="portal-service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
            <a class="portal-service-link" href="{{ route('konvergensi.index') }}">
                <div class="portal-service-logo"><img src="{{ asset('images/logo-bina-bangda-small.webp') }}" alt="Kementerian Dalam Negeri — Ditjen Bina Bangda" width="2038" height="2627" loading="lazy" decoding="async"></div>
                <div class="portal-service-text"><strong>Aksi Konvergensi Bina Bangda</strong><span>Data stunting Nias Barat</span></div>
                <svg class="portal-service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
            <a class="portal-service-link" href="https://sipd-ri.kemendagri.go.id/" target="_blank" rel="noopener noreferrer" aria-label="SIPD Republik Indonesia, akses portal resmi Kemendagri, buka tab baru">
                <div class="portal-service-logo portal-service-logo-sipd"><img src="{{ asset('images/logo-sipd.png') }}" alt="SIPD Republik Indonesia" width="1316" height="506"></div>
                <div class="portal-service-text"><strong>SIPD Republik Indonesia</strong><span>Akses portal resmi Kemendagri</span></div>
                <svg class="portal-service-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>
            </a>
        </div>
    </div>
</section>

<style>
    .hero-pimpinan-overlay {
        position: absolute;
        inset: 0;
        z-index: 3;
        pointer-events: none;
    }

    .hero-pimpinan-box {
        position: absolute;
        display: flex;
        flex-direction: column;
    }

    .hero-pimpinan-box img {
        display: block;
        width: 100%;
        height: calc(100% - 64px);
        object-fit: contain;
        object-position: center bottom;
        filter: drop-shadow(0 12px 12px rgba(0, 0, 0, .55));
    }

    .hero-pimpinan-names {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        padding: 8px 4px;
        border-radius: 12px;
        background: linear-gradient(180deg, rgba(65, 12, 22, .88), rgba(37, 9, 15, .94));
        color: #fff;
        text-align: center;
        box-shadow: 0 8px 18px rgba(0, 0, 0, .2);
    }
    .hero-pimpinan-names span { display: block; color: #ffdb75; font-size: clamp(8px, .7vw, 11px); line-height: 1.4; }
    .hero-pimpinan-names strong { display: block; margin-top: 3px; font-size: clamp(9px, .75vw, 12px); line-height: 1.45; }

    .hero-pimpinan-box--bupati {
        top: 7%;
        right: 27%;
        width: 24%;
        height: 66%;
    }

    .hero-pimpinan-box--bappelitbangda {
        top: 30%;
        right: 3%;
        width: 23%;
        height: 59%;
    }

    @media (max-width: 767px) {
        .hero-pimpinan-overlay { display: none; }
    }
</style>
