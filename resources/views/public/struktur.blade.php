@extends('layouts.public')

@section('title', 'Struktur Hierarki')
@section('meta_description', 'Bagan struktur organisasi Bappelitbangda Kabupaten Nias Barat, dari kepala badan hingga sekretariat, bidang, dan jabatan pelaksana.')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/struktur-organisasi.css') }}?v={{ filemtime(public_path('assets/struktur-organisasi.css')) }}">
@endpush

@php
    $rankJunior = 'Penata Muda (III/a)';
    $rankJuniorFirst = 'Penata Muda Tk. I (III/b)';
    $rankFirst = 'Penata Tk. I (III/d)';
    $sections = [
        [
            'title' => 'Kepala Subbagian Umum dan Kepegawaian',
            'name' => 'Novelty Putra Iman Zebua, ST',
            'rank' => 'Penata (III/c)',
            'staff' => [
                ['Pengelola Barang Milik Negara', 'Supri Mulyani, S.AP', $rankJunior],
                ['Pengelola Layanan Operasional', 'Tetra Multatisari Halawa, A.Md.Kom', 'Golongan VII'],
            ],
        ],
        [
            'title' => 'Kepala Subbagian Program dan Keuangan',
            'name' => "Johan Adolf Putra Bu'ulolo, ST",
            'rank' => 'Penata (III/c)',
            'staff' => [
                ['Analis Rencana Program dan Kegiatan', 'Sonambowo Waruwu, SE., M.M', 'Penata (III/c)'],
                ['Penata Layanan Operasional', 'Yarman Halawa, S.E', 'Golongan IX'],
                ['Penata Layanan Operasional', 'Eljoeka Windrawati Gulo, SE', 'Golongan IX'],
            ],
        ],
    ];
    $divisions = [
        [
            'color' => 'red',
            'title' => 'Perencanaan, Pengendalian dan Evaluasi Pembangunan Daerah',
            'name' => 'Taufik Octavian Gulo, S.P., M.Si',
            'staff' => [
                ['Analis Kebijakan Ahli Pertama', 'Agus Wiranata Waruwu, S.H', $rankJunior],
                ['Perencana Ahli Pertama', 'Rahmat Syukur Berkat Jaya Hulu, S.Sos', $rankJunior],
                ['Perencana Ahli Pertama', 'Junlifes Zai, S.E', $rankJunior],
                ['Perencana Ahli Pertama', 'Viktor Bonisius Gulo, S.M', $rankJunior],
                ['Penata Layanan Operasional', 'Maria Magdalena Gulo, S.Kep', null],
            ],
        ],
        [
            'color' => 'green',
            'title' => 'Pemerintahan, Pembangunan Manusia, Perekonomian, SDA, Infrastruktur dan Kewilayahan',
            'staff' => [
                ['Perencana Ahli Muda', 'Agustinus Daely, S.IP', $rankFirst],
                ['Analis Kelembagaan', 'Cahaya Riang Telaumbanua, SE', $rankJuniorFirst],
                ['Analis Perekonomian', 'Vincerin Zendrato, SE', $rankJuniorFirst],
                ['Perencana Ahli Pertama', 'Alfis Simaetano Duha, S.AP', $rankJunior],
                ['Perencana Ahli Pertama', 'Marniwati Zebua, S.E', $rankJunior],
                ['Perencana Ahli Pertama', 'Otniel Putra Zebua, S.Kom', $rankJunior],
                ['Penata Layanan Operasional', 'Yupiter Gulo, S.E', 'Golongan III'],
                ['Penata Layanan Operasional', 'Damai Mesra Waruwu, S.P.W', 'Golongan III'],
                ['Penata Layanan Operasional', 'Agus Christian Patriot Waruwu, S.P.W.K.', 'Golongan III'],
            ],
        ],
        [
            'color' => 'blue',
            'title' => 'Penelitian dan Pengembangan',
            'name' => 'Glori Bonison Harefa, S.T, M.Si',
            'staff' => [
                ['Analis Penelitian dan Pengembangan', 'Ardian Putra Mendrofa, S.Sos', $rankJuniorFirst],
                ['Analis Pemanfaatan IPTEK Ahli Pertama', 'Debora Antariani Zega, S.A.B', $rankJunior],
                ['Penata Layanan Operasional', 'Elman Zebua, S.T', null],
            ],
        ],
    ];
@endphp

@section('content')
    <section class="portal-page org-page" aria-labelledby="org-title">
        <nav class="portal-breadcrumb" aria-label="Jejak halaman">
            <a href="{{ route('landing') }}">Beranda</a><span aria-hidden="true">/</span><span aria-current="page">Struktur Hierarki</span>
        </nav>

        <header class="org-hero">
            <div class="org-hero-copy">
                <p>Bappelitbangda Kabupaten Nias Barat</p>
                <h1 id="org-title">Struktur Hierarki</h1>
                <p>Badan Perencanaan Pembangunan, Penelitian dan Pengembangan Daerah</p>
            </div>
            <div class="org-hero-emblem">
                <img src="{{ asset('images/logo.png') }}" alt="" width="90" height="90">
            </div>
        </header>

        <section class="org-chart" aria-labelledby="org-head">
            <header class="org-card org-leader">
                <h2 id="org-head">Kepala Bappelitbangda</h2>
                <p class="org-person">Yupiter Hia, ST., M.Si</p>
                <p class="org-rank">Pembina (IV/a)</p>
            </header>

            <ul class="org-branches" role="list" aria-label="Unit di bawah Kepala Bappelitbangda">
                <li class="org-branch org-functional">
                    <article class="org-card">
                        <h3>Kelompok Jabatan Fungsional</h3>
                    </article>
                </li>
                <li class="org-branch org-secretariat">
                    <article class="org-card">
                        <h3>Sekretaris</h3>
                        <p class="org-person">Taroni Gulo, SKM., M.M</p>
                        <p class="org-rank">{{ $rankFirst }}</p>
                        <details class="org-details">
                            <summary>
                                <span class="org-open-label">Lihat {{ count($sections) }} subbagian</span>
                                <span class="org-close-label">Tutup daftar subbagian</span>
                            </summary>
                            <ul class="org-subsections" role="list">
                                @foreach ($sections as $section)
                                    <li>
                                        <h4>{{ $section['title'] }}</h4>
                                        <p class="org-person">{{ $section['name'] }}</p>
                                        <p class="org-rank">{{ $section['rank'] }}</p>
                                        @include('public._struktur-staf', ['staff' => $section['staff']])
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </article>
                </li>
                @foreach ($divisions as $division)
                    <li class="org-branch org-division org-division-{{ $division['color'] }}">
                        <article class="org-card">
                            <p class="org-role">Kepala Bidang</p>
                            <h3>{{ $division['title'] }}</h3>
                            @isset($division['name'])
                                <p class="org-person">{{ $division['name'] }}</p>
                                <p class="org-rank">Pembina (IV/a)</p>
                            @endisset
                            <details class="org-details">
                                <summary>
                                    <span class="org-open-label">Lihat {{ count($division['staff']) }} jabatan</span>
                                    <span class="org-close-label">Tutup daftar jabatan</span>
                                </summary>
                                @include('public._struktur-staf', ['staff' => $division['staff']])
                            </details>
                        </article>
                    </li>
                @endforeach
            </ul>
        </section>
    </section>
@endsection
