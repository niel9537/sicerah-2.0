@extends('layouts.public')
@section('title', 'Sinkronisasi Pembangunan — SICERAH')
@section('meta_description', 'Jelajahi keterhubungan RPJMN, RPJMD Sumatera Utara, dan RPJMD Nias Barat melalui cascading prioritas pembangunan 2025–2029.')
@push('head')
    <link rel="stylesheet" href="{{ asset('assets/sinkronisasi.css') }}?v={{ filemtime(public_path('assets/sinkronisasi.css')) }}">
@endpush
@section('content')
<main class="sync-page">
    @include('sinkronisasi._header')
    <section class="sync-vision-band" aria-label="Visi pembangunan berjenjang">
        <div><span>INDONESIA EMAS 2045</span><p>Bersama Indonesia Maju, Menuju Indonesia Emas 2045</p></div>
        <div><span>SUMUT BERKAH</span><p>Kolaborasi SUMUT Berkah menuju Sumatera Utara Unggul, Maju dan Berkelanjutan</p></div>
        <div><span>NIAS BARAT CERAH</span><p>{{ $rpjmd['visi'] }}</p></div>
    </section>
    <section class="sync-cascade" x-data="{ active: 'pendidikan', motion: true }" :class="{ 'sync-paused': !motion }" aria-labelledby="sync-cascade-title">
        <div class="sync-section-heading"><div><p class="sync-kicker">KETERHUBUNGAN PERENCANAAN</p><h2 id="sync-cascade-title">Dari prioritas nasional<br>ke manfaat di daerah.</h2></div><p>Pilih tema untuk menelusuri benang merah kebijakan, misi daerah, dan indikator yang dipantau SICERAH.</p></div>
        <div class="sync-controls">
            <div class="sync-theme-buttons" aria-label="Tema pembangunan">
                @foreach($themes as $theme)
                    <button type="button" @click="active = '{{ $theme['id'] }}'" :aria-pressed="active === '{{ $theme['id'] }}'" :class="{ 'is-active': active === '{{ $theme['id'] }}' }">{{ $theme['title'] }}</button>
                @endforeach
            </div>
            <button type="button" class="sync-motion-button" @click="motion = !motion" :aria-pressed="!motion" x-text="motion ? 'Jeda animasi' : 'Putar animasi'">Jeda animasi</button>
        </div>
        @foreach($themes as $theme)
            <div class="sync-theme-panel" x-show="active === '{{ $theme['id'] }}'" x-transition.opacity.duration.250ms @if(!$loop->first) x-cloak @endif>
                <div class="sync-flow">
                    <article class="sync-node sync-node-national"><span class="sync-node-level">RPJMN · 2025–2029</span><h3>{{ $theme['national'] }}</h3><p>{{ $theme['national_text'] }}</p><small>RPJMN · {{ $theme['national_ref'] }}</small></article>
                    <div class="sync-connector" aria-hidden="true"><i></i><span>penyelarasan</span></div>
                    <article class="sync-node sync-node-province"><span class="sync-node-level">RPJMD SUMATERA UTARA</span><h3>{{ $theme['province'] }}</h3><p>{{ $theme['province_text'] }}</p><small>RPJMD Sumut · {{ $theme['province_ref'] }}</small></article>
                    <div class="sync-connector" aria-hidden="true"><i></i><span>penjabaran</span></div>
                    <article class="sync-node sync-node-local"><span class="sync-node-level">RPJMD NIAS BARAT</span><h3>Misi {{ ['I','II','III','IV','V'][$theme['mission']] }} · Nias Barat CERAH</h3><p>{{ $theme['local']['misi'] }}</p><small>RPJMD Nias Barat · Bab III, hlm. III-6–III-9</small></article>
                </div>
                <div class="sync-outcome"><div><span class="sync-kicker">TUJUAN DI NIAS BARAT</span><h3>{{ $theme['local']['tujuan'] }}</h3><p>{{ $theme['reason'] }}</p></div><div class="sync-indicator"><span>Indikator terkait</span><strong>{{ $theme['indicator'] }}</strong><a href="{{ route('indikator.publik', ['jenis' => 'IKD', 'q' => $theme['keyword']]) }}">Lihat target &amp; realisasi</a><a href="{{ route('kinerja.analisis', ['jenis' => 'IKU_DAERAH', 'q' => $theme['keyword']]) }}">Analisis di SI PINTAR</a></div></div>
            </div>
        @endforeach
        <p class="sync-source-note">Keterhubungan tematik disarikan dari RPJMN dan RPJMD sebagai bahan penelaahan perencanaan. Keterkaitan antarmisi mempertimbangkan ruang lingkup dan kewenangan setiap pemerintah.</p>
    </section>
    <section class="sync-delivery" aria-labelledby="sync-delivery-title">
        <div>
            <p class="sync-kicker">DARI RENCANA KE PELAKSANAAN</p>
            <h2 id="sync-delivery-title">Pelaksanaan dan evaluasi pembangunan.</h2>
        </div>
        <ol>
            <li><strong>RPJMD &amp; RENSTRA</strong><span>Tujuan, sasaran, dan indikator lima tahunan.</span></li>
            <li><strong>RKPD &amp; RENJA</strong><span>Prioritas dan rencana kerja tahunan.</span></li>
            <li><strong>Program &amp; penganggaran</strong><span>Pelaksanaan sesuai kewenangan dan kemampuan daerah.</span></li>
            <li><strong>Target, realisasi &amp; evaluasi</strong><span>Pantau capaian dan rumuskan tindak lanjut.</span></li>
        </ol>
    </section>
    <section class="sync-references" aria-labelledby="sync-ref-title"><h2 id="sync-ref-title">Rujukan perencanaan</h2><div><p><strong>RPJMN 2025–2029</strong><span>Ringkasan RPJMN · Bagian 1.2–1.4 dan Bab II Prioritas Nasional.</span></p><p><strong>RPJMD Sumatera Utara 2025–2029</strong><span>Bab III · hlm. 345–351, Tabel 3.1 dan 3.3.</span></p><p><strong>RPJMD Nias Barat 2025–2029</strong><span>Bab III · hlm. III-1–III-9, visi, misi, tujuan, dan sasaran.</span></p></div><p class="sync-source-note">Potret merupakan hasil pengolahan AI dari foto referensi pengguna untuk transparansi latar dan penyamaan skala.</p></section>
</main>
@endsection
