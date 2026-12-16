<a class="publication-book" href="{{ $url }}" @if($external ?? false) target="_blank" rel="noopener noreferrer" @endif aria-label="{{ $title }}">
    <span class="publication-book-fallback" aria-hidden="true"><span>{{ $source }}</span><strong>{{ $title }}</strong></span>
    @if($cover)
        <img src="{{ $cover }}" alt="Sampul {{ $title }}" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden = true">
    @endif
</a>
