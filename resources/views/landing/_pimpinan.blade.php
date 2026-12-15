{{-- =========================================================================
   PIMPINAN DAERAH & BAPPELITBANGDA
   Ganti nama/jabatan di array $pimpinan di bawah ini.
   Foto transparan tersimpan di public/images/pimpinan/.
   ========================================================================= --}}
@php
    $pimpinan = [
        'bupati' => [
            'foto'  => 'images/pimpinan/bupati.webp',
            'foto_kecil' => 'images/pimpinan/bupati-480.webp',
            'lebar_foto' => 1000,
            'fallback' => 'images/pimpinan/bupati.webp',
            'judul' => 'Pimpinan Daerah',
            'sub'   => 'Pemerintah Kabupaten Nias Barat',
            'orang' => [
                ['nama' => 'Dr. Eliyunus Waruwu, S.Pt., M.Si.', 'jabatan' => 'Bupati Nias Barat'],
                ['nama' => 'Sozisokhi Hia, S.H., M.M.',               'jabatan' => 'Wakil Bupati Nias Barat'],
            ],
        ],
        'kaban' => [
            'foto'  => 'images/pimpinan/kaban-sekban-nias-barat.webp',
            'foto_kecil' => 'images/pimpinan/kaban-sekban-nias-barat-480.webp',
            'lebar_foto' => 900,
            'fallback' => 'images/pimpinan/kaban-sekban-nias-barat.webp',
            'judul' => 'Pimpinan BAPPELITBANGDA',
            'sub'   => 'Badan Perencanaan Pembangunan, Penelitian dan Pengembangan Daerah (Bappelitbangda) Kabupaten Nias Barat',
            'orang' => [
                ['nama' => 'Yupiter Hia, S.T., M.Si', 'jabatan' => 'Kepala Badan'],
                ['nama' => 'Taroni Gulo, S.KM, MM',   'jabatan' => 'Sekretaris Badan'],
            ],
        ],
    ];
@endphp

<section id="pimpinan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 scroll-mt-24" aria-labelledby="pimpinan-title">
    <div class="flex items-center gap-2.5 mb-4">
        <span class="w-1.5 h-6 bg-[#D4A017] rounded-full inline-block"></span>
        <h2 id="pimpinan-title" class="text-lg sm:text-xl font-black text-[#191716] tracking-tight">Pimpinan Daerah dan Perangkat Perencana</h2>
    </div>

    {{-- items-end: kedua foto berdiri di garis dasar yang sama,
         sehingga foto Bupati (lebih tinggi) tampak natural di atas Kaban --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end">

        {{-- ============ BUPATI & WAKIL (lebih besar/tinggi) ============ --}}
        @php $p = $pimpinan['bupati']; @endphp
        <article class="lg:col-span-7 relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#68121D] via-[#861827] to-[#191716] text-white shadow-xl border border-[#D4A017]/40 pimpinan-card pimpinan-card--utama">
            <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-[#D4A017]/15 blur-3xl pointer-events-none"></div>
            <div class="absolute inset-x-0 bottom-0 h-1.5 bg-gradient-to-r from-transparent via-[#D4A017] to-transparent"></div>

            <div class="relative z-10 px-6 sm:px-8 pt-6 sm:pt-7">
                <h3 class="text-base sm:text-lg font-black tracking-tight">{{ $p['judul'] }}</h3>
                <p class="text-xs text-[#FFDA65] font-semibold mt-0.5">{{ $p['sub'] }}</p>
            </div>

            <div class="relative z-10 mt-2 px-4 sm:px-8">
                <picture class="pimpinan-photo--bupati">
                    <img src="{{ asset($p['foto']) }}" alt="Bupati dan Wakil Bupati Nias Barat"
                         srcset="{{ asset($p['foto_kecil']) }} 480w, {{ asset($p['foto']) }} {{ $p['lebar_foto'] }}w"
                         sizes="(min-width: 1024px) 560px, (min-width: 640px) 80vw, 90vw"
                         class="mx-auto block w-full max-w-[560px] h-auto drop-shadow-[0_18px_24px_rgba(0,0,0,.35)]"
                         loading="eager" decoding="async" width="1000" height="852">
                </picture>
            </div>

            {{-- Name plate menempel di dasar foto --}}
            <div class="relative z-20 grid grid-cols-2 border-t border-white/15 bg-black/25 backdrop-blur-sm">
                @foreach($p['orang'] as $o)
                    <div class="px-4 sm:px-6 py-3.5 text-center {{ $loop->first ? 'border-r border-white/15' : '' }}">
                        <p class="text-sm sm:text-[15px] font-black leading-tight">{{ $o['nama'] }}</p>
                        <p class="text-[11px] sm:text-xs text-[#FFDA65] font-semibold mt-0.5">{{ $o['jabatan'] }}</p>
                    </div>
                @endforeach
            </div>
        </article>

        {{-- ============ KABAN & SEKBAN (lebih rendah) ============ --}}
        @php $p = $pimpinan['kaban']; @endphp
        <article class="lg:col-span-5 relative overflow-hidden rounded-3xl bg-white border border-slate-200/90 shadow-md pimpinan-card pimpinan-card--badan">
            <div class="absolute -left-14 -top-14 w-56 h-56 rounded-full bg-[#D4A017]/15 blur-3xl pointer-events-none"></div>
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#AD1D30] via-[#D4A017] to-[#AD1D30]"></div>

            <div class="relative z-10 px-6 pt-6">
                <h3 class="text-sm sm:text-base font-black text-[#191716] tracking-tight">{{ $p['judul'] }}</h3>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-snug">{{ $p['sub'] }}</p>
            </div>

            <div class="relative z-10 mt-3 px-4">
                <picture class="pimpinan-photo--bappelitbangda">
                    <img src="{{ asset($p['foto']) }}" alt="Kepala Badan dan Sekretaris BAPPELITBANGDA"
                         srcset="{{ asset($p['foto_kecil']) }} 480w, {{ asset($p['foto']) }} {{ $p['lebar_foto'] }}w"
                         sizes="(min-width: 640px) 380px, 85vw"
                         class="mx-auto block w-full max-w-[400px] h-auto"
                         loading="lazy" decoding="async" width="900" height="628">
                </picture>
            </div>

            <div class="relative z-20 grid grid-cols-2 border-t border-slate-200 bg-gradient-to-r from-[#861827] to-[#68121D] text-white">
                @foreach($p['orang'] as $o)
                    <div class="px-3 sm:px-5 py-3 text-center {{ $loop->first ? 'border-r border-white/15' : '' }}">
                        <p class="text-[13px] font-black leading-tight">{{ $o['nama'] }}</p>
                        <p class="text-[11px] text-[#FFDA65] font-semibold mt-0.5">{{ $o['jabatan'] }}</p>
                    </div>
                @endforeach
            </div>
        </article>
    </div>
</section>

<style>
    .pimpinan-photo--bupati { display: block; max-width: 560px; margin-inline: auto; aspect-ratio: 1000 / 681.6; overflow: hidden; }
    .pimpinan-photo--bappelitbangda { display: block; width: 95%; max-width: 380px; margin-inline: auto; }
    /* Tinggi dikunci per breakpoint agar Bupati selalu lebih tinggi dari Kaban */
    @media (min-width: 1024px) {
        .pimpinan-card--utama { min-height: 560px; }
        .pimpinan-card--badan { min-height: 440px; }
        .pimpinan-card { display: flex; flex-direction: column; }
        .pimpinan-card > div:nth-of-type(3) { margin-top: auto; }
    }
</style>
