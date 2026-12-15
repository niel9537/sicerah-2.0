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
        <article class="portal-slide {{ $loop->first ? 'portal-slide--pimpinan' : '' }}" x-show="slide === {{ $loop->index }}" x-transition.opacity.duration.500ms @if(!$loop->first) x-cloak @endif>
            <img class="portal-hero-image" src="{{ $slide['image_url'] }}" alt="{{ $slide['title'] }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
            <div class="portal-hero-overlay"></div><div class="portal-hero-pattern" aria-hidden="true"></div>
            @if($loop->first)
                <div class="hero-pimpinan-overlay" aria-label="Pimpinan Kabupaten Nias Barat">
                    <div class="hero-pimpinan-box hero-pimpinan-box--bupati">
                        <div class="hero-pimpinan-photo hero-pimpinan-photo--bupati">
                            <img src="{{ asset('images/pimpinan/bupati.webp') }}"
                                 srcset="{{ asset('images/pimpinan/bupati-480.webp') }} 480w, {{ asset('images/pimpinan/bupati.webp') }} 1000w"
                                 sizes="(min-width: 1024px) 19vw, (min-width: 768px) 310px, 45vw"
                                 alt="Bupati dan Wakil Bupati Nias Barat" loading="eager" decoding="async" width="1000" height="852">
                        </div>
                        <div class="hero-pimpinan-names">
                            <div><span>Bupati Nias Barat</span><strong>Dr. Eliyunus Waruwu, S.Pt., M.Si.</strong></div>
                            <div><span>Wakil Bupati Nias Barat</span><strong>Sozisokhi Hia, S.H., M.M.</strong></div>
                        </div>
                    </div>
                    <div class="hero-pimpinan-box hero-pimpinan-box--bappelitbangda">
                        <div class="hero-pimpinan-photo">
                            <img src="{{ asset('images/pimpinan/kaban-sekban-nias-barat.webp') }}"
                                 srcset="{{ asset('images/pimpinan/kaban-sekban-nias-barat-480.webp') }} 480w, {{ asset('images/pimpinan/kaban-sekban-nias-barat.webp') }} 900w"
                                 sizes="(min-width: 1024px) 21vw, (min-width: 768px) 270px, 40vw"
                                 alt="Kepala Badan dan Sekretaris Bappelitbangda" loading="eager" decoding="async" width="900" height="628">
                        </div>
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
        right: 3%;
        bottom: 14%;
        width: 48%;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: end;
        gap: 16px;
        z-index: 3;
        pointer-events: none;
    }

    .hero-pimpinan-box {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .hero-pimpinan-photo {
        filter: drop-shadow(0 12px 12px rgba(0, 0, 0, .55));
    }

    .hero-pimpinan-photo--bupati {
        /* Display the upper 80% of the original transparent portrait. */
        aspect-ratio: 1000 / 681.6;
        overflow: hidden;
    }

    .hero-pimpinan-box--bappelitbangda .hero-pimpinan-photo {
        width: 85.5%;
        margin-inline: auto;
    }

    .hero-pimpinan-box img {
        display: block;
        width: 100%;
        height: auto;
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
    .hero-pimpinan-names span { display: block; color: #ffdb75; font-size: 11px; line-height: 1.4; }
    .hero-pimpinan-names strong { display: block; margin-top: 3px; font-size: 12px; line-height: 1.45; overflow-wrap: anywhere; }

    .hero-pimpinan-box--bupati {
        transform: translateY(-40px);
    }

    .portal-slide--pimpinan .portal-hero-copy {
        width: 48%;
        padding-left: 64px;
        padding-right: 24px;
    }

    @media (max-width: 1199px) and (min-width: 1024px) {
        .hero-pimpinan-names { grid-template-columns: 1fr; }
        .hero-pimpinan-overlay { bottom: 10%; }
        .hero-pimpinan-box--bupati { transform: translateY(-24px); }
        .portal-slide--pimpinan .portal-hero-copy { padding-left: 48px; }
    }

    @media (max-width: 1023px) {
        .portal-hero { min-height: 460px; }
        .portal-hero .portal-slide { position: relative; inset: auto; }
        .portal-hero .portal-slide--pimpinan {
            min-height: 0;
            flex-direction: column;
            align-items: stretch;
        }
        .portal-slide--pimpinan .portal-hero-copy {
            width: 100%;
            max-width: none;
            padding: 40px 48px 32px;
        }
        .hero-pimpinan-overlay {
            position: static;
            order: 1;
            width: calc(100% - 96px);
            max-width: 620px;
            margin: 0 auto 48px;
        }
        .hero-pimpinan-box--bupati { transform: none; }
        .portal-slide--pimpinan .portal-hero-copy h1,
        .portal-slide--pimpinan .portal-hero-copy p {
            display: block;
            overflow: visible;
            -webkit-line-clamp: unset;
        }
    }

    @media (min-width: 1024px) {
        .hero-pimpinan-overlay {
            inset: 0;
            width: auto;
            max-width: none;
            display: block;
        }
        .hero-pimpinan-box { position: absolute; }
        .hero-pimpinan-box--bupati {
            left: 4.5%;
            top: 8%;
            width: 19%;
            transform: none;
        }
        .hero-pimpinan-box--bappelitbangda {
            right: 2%;
            bottom: 13%;
            width: 23%;
        }
        .hero-pimpinan-photo--bupati { aspect-ratio: 1.45; }
        .hero-pimpinan-box--bappelitbangda .hero-pimpinan-photo {
            width: 90%;
        }
        .hero-pimpinan-names { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
        .hero-pimpinan-names span { font-size: clamp(8px, .7vw, 12px); }
        .hero-pimpinan-names strong { font-size: clamp(9px, .73vw, 13px); }
        .portal-slide--pimpinan .portal-hero-copy {
            margin-left: 25%;
            width: 48%;
            max-width: none;
            padding: 36px 16px;
        }
        .portal-slide--pimpinan .portal-hero-copy h1 { font-size: clamp(25px, 2.8vw, 50px); }
        .portal-slide--pimpinan .portal-hero-copy p { font-size: clamp(12px, 1vw, 18px); }
    }

    @media (max-width: 599px) {
        .portal-slide--pimpinan .portal-hero-copy { padding: 32px 40px; }
        .hero-pimpinan-overlay { width: calc(100% - 32px); gap: 12px; }
        .hero-pimpinan-names { grid-template-columns: 1fr; gap: 10px; padding: 10px 8px; }
        .hero-pimpinan-names strong { font-size: 11px; }
    }
</style>
