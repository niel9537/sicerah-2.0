@php($articleUrl = route('publik.publikasi.show', $publication))
<article class="publication-feature">
    <div class="publication-feature-media">
        <a class="publication-feature-cover" href="{{ $articleUrl }}" aria-label="Baca {{ $publication->judul }}">
            <img src="{{ $publication->cover_url }}" alt="" loading="lazy" decoding="async">
        </a>
        @if($publication->gallery)
            @include('publications._gallery', ['preview' => true])
        @endif
    </div>
    <div class="publication-feature-copy">
        <div class="publication-feature-meta">
            <span>{{ $publication->kategori }}</span>
            <time datetime="{{ $publication->published_at->toDateString() }}">{{ $publication->published_at->translatedFormat('l, j F Y') }}</time>
        </div>
        <{{ $heading }} class="publication-feature-title"><a href="{{ $articleUrl }}">{{ $publication->judul }}</a></{{ $heading }}>
        <p>{{ $publication->ringkasan }}</p>
        <a class="publication-read" href="{{ $articleUrl }}">Baca selengkapnya <span aria-hidden="true">&rarr;</span></a>
    </div>
</article>
