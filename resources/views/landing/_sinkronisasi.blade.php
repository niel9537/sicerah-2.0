@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('assets/sinkronisasi.css') }}?v={{ filemtime(public_path('assets/sinkronisasi.css')) }}">
    @endpush
@endonce
<section class="sync-home" aria-label="Sinkronisasi pembangunan nasional, provinsi, dan kabupaten">
    @include('sinkronisasi._header', ['compact' => true])
    <div class="sync-home-footer"><p><strong>RPJMN</strong><span aria-hidden="true">→</span><strong>RPJMD SUMUT</strong><span aria-hidden="true">→</span><strong>RPJMD NIAS BARAT</strong></p><a href="{{ route('publik.sinkronisasi') }}">Jelajahi keterhubungan</a></div>
</section>
