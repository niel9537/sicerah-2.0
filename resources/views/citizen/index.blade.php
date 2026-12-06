@extends('layouts.public')
@section('title', 'Pojok Warga | SICERAH Nias Barat')
@section('meta_description', 'Sampaikan dan lihat usulan pembangunan warga Nias Barat pada peta SICERAH.')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<link rel="stylesheet" href="{{ asset('assets/pojok-warga.css') }}?v={{ filemtime(public_path('assets/pojok-warga.css')) }}">
@endpush
@section('content')
<div class="citizen-page">
    <section class="citizen-hero">
        <span class="citizen-hero-icon" aria-hidden="true"><svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="18" r="12"/><circle cx="32" cy="18" r="4"/><path d="M20 23c1 8 12 17 12 17s11-9 12-17M15 35l17 10 17-10M15 44l17 10 17-10"/></svg></span>
        <div><p>SPASIAL · SICERAH</p><h1>Pojok <mark>Warga</mark></h1><strong>Dari warga, oleh warga, untuk Nias Barat.</strong><span>Satu aspirasi, satu bukti, satu titik menuju pembangunan yang tepat sasaran.</span></div>
    </section>
    <div class="citizen-features">
        <article><span aria-hidden="true">✍</span><div><h2>Suara Warga, Arah Pembangunan</h2><p>Sampaikan kebutuhan nyata di desa dan kecamatan Anda.</p></div></article>
        <article><span aria-hidden="true">⌖</span><div><h2>Bukti Nyata, Lokasi Tepat</h2><p>Tandai titik usulan pada peta interaktif SICERAH.</p></div></article>
        <article><span aria-hidden="true">♧</span><div><h2>Saling Melihat, Bersama Membangun</h2><p>Lihat dan komentari usulan warga lain secara terbuka.</p></div></article>
    </div>
    @if(session('success'))<div class="citizen-alert" role="status">{{ session('success') }}</div>@endif
    <div class="citizen-layout">
        <section class="citizen-map-panel" aria-labelledby="citizen-map-title">
            <h2 id="citizen-map-title">Peta Usulan Warga</h2>
            <div id="citizen-map" role="application" aria-label="Peta lokasi usulan warga"></div>
            <div class="citizen-map-legend"><strong>Kategori Usulan</strong><span>● Infrastruktur</span><span>● Air Bersih & Sanitasi</span><span>● Lingkungan</span><span>● Pendidikan</span><span>● Kesehatan</span><span>● Lainnya</span></div>
        </section>
        <section class="citizen-list-panel" aria-labelledby="citizen-list-title">
            <div class="citizen-actions"><button type="button" id="citizen-open-form" class="citizen-primary">＋ Ajukan Usulan</button><form action="{{ route('citizen.index') }}" method="get" role="search"><label class="sr-only" for="citizen-search">Cari usulan</label><input id="citizen-search" name="q" value="{{ request('q') }}" placeholder="Cari judul, desa, kecamatan..."><button type="submit" aria-label="Cari">⌕</button></form></div>
            <h2 id="citizen-list-title">Usulan Terbaru dari Warga</h2>
            <div class="citizen-cards">
            @forelse($proposals as $proposal)
                <article class="citizen-card" id="usulan-{{ $proposal->id }}">
                    <div class="citizen-card-main">
                        <div class="citizen-badges"><span class="citizen-category">{{ $proposal->category }}</span>@if($proposal->status === 'pending')<span class="citizen-pending">Belum ditinjau</span>@endif</div>
                        <h3><a href="{{ route('citizen.show', $proposal) }}">{{ $proposal->title }}</a></h3>
                        <p class="citizen-location"><span class="citizen-location-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>{{ $proposal->village }}, Kec. {{ $proposal->district }}</p>
                        <p>{{ \Illuminate\Support\Str::limit($proposal->description, 140) }}</p>
                    </div>
                    <details class="citizen-card-comments">
                        <summary><span>{{ $proposal->created_at->translatedFormat('d M Y') }}</span><strong>{{ $proposal->comments_count }} komentar &middot; Lihat <span class="citizen-expand-arrow" aria-hidden="true"></span></strong></summary>
                        <div class="citizen-card-comment-body">
                            @forelse($proposal->comments as $comment)
                                <div class="citizen-inline-comment"><strong>{{ $comment->name }}</strong>@if($comment->status === 'pending')<span class="citizen-pending">Belum ditinjau</span>@endif<p>{{ $comment->body }}</p></div>
                            @empty <p>Belum ada komentar. Bagikan tanggapan Anda.</p>
                            @endforelse
                            <form method="post" action="{{ route('citizen.comment', $proposal) }}">@csrf
                                <label>Nama<input name="name" maxlength="100" required></label>
                                <label>Komentar<textarea name="body" rows="3" maxlength="1500" required></textarea></label>
                                <button type="submit" class="citizen-primary">Kirim Komentar</button>
                            </form>
                        </div>
                    </details>
                    <div class="citizen-card-photo">
                        @if($proposal->has_evidence_photo)<img src="{{ route('citizen.photo', $proposal) }}" alt="Foto bukti usulan {{ $proposal->title }}" loading="lazy">@else<span aria-hidden="true">Foto bukti<br>belum ada</span>@endif
                    </div>
                </article>
            @empty <p class="citizen-empty">Belum ada usulan. Jadilah yang pertama mengajukan usulan.</p>
            @endforelse
            </div>{{ $proposals->links() }}
        </section>
    </div>
    <dialog id="citizen-form" class="citizen-dialog" aria-labelledby="citizen-form-title"><form method="post" action="{{ route('citizen.store') }}" enctype="multipart/form-data">@csrf<div class="citizen-dialog-head"><h2 id="citizen-form-title">Ajukan Usulan Warga</h2><button type="button" id="citizen-close-form" aria-label="Tutup">×</button></div><p>Cukup nama Anda. Usulan langsung tampil dengan label belum ditinjau. Pilih titik lokasi di peta.</p>
        <label>Nama pengusul<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
        <label>Judul usulan<input name="title" value="{{ old('title') }}" maxlength="160" required></label>
        <label>Kategori<select name="category" required><option value="">Pilih kategori</option>@foreach(\App\Http\Controllers\CitizenProposalController::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>@endforeach</select></label>
        <div class="citizen-form-row"><label>Kecamatan<select id="citizen-district" name="district" data-old="{{ old('district') }}" required><option value="">Pilih kecamatan</option></select></label><label>Desa<select id="citizen-village" name="village" data-old="{{ old('village') }}" required disabled><option value="">Pilih kecamatan dahulu</option></select></label></div>
        <label>Alasan dan kebutuhan<textarea name="description" rows="4" maxlength="3000" required>{{ old('description') }}</textarea></label>
        <label>Foto bukti usulan <small>(wajib, JPG/PNG/WebP maksimal 5 MB)</small><input name="evidence_photo" type="file" accept="image/jpeg,image/png,image/webp" required></label>
        <label>Titik lokasi usulan <small>(ketuk peta)</small><div id="citizen-pick-map"></div></label>
        <div class="citizen-form-row"><label>Lintang<input id="citizen-latitude" name="latitude" type="number" step="0.0000001" value="{{ old('latitude') }}" readonly required></label><label>Bujur<input id="citizen-longitude" name="longitude" type="number" step="0.0000001" value="{{ old('longitude') }}" readonly required></label></div>
        @if($errors->any())<div class="citizen-errors" role="alert">{{ implode(' · ', $errors->all()) }}</div>@endif
        <button type="submit" class="citizen-primary">Kirim Usulan</button>
    </form></dialog>
</div>
@endsection
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>window.citizenPoints = @json($mapPoints); window.citizenVillages = @json($villages); window.citizenGeojsonUrl = @json(asset('data/gis/nias-barat-desa.geojson')); window.citizenShowBase = @json(url('/spasial/pojok-warga'));</script>
<script src="{{ asset('assets/pojok-warga.js') }}?v={{ filemtime(public_path('assets/pojok-warga.js')) }}"></script>
@endpush
