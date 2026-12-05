<div class="publication-gallery" role="group" aria-label="Foto pendukung">
    @foreach($publication->gallery as $photo)
        @php($photoId = 'foto-'.$loop->iteration)
        <a href="{{ $preview ? $articleUrl.'#'.$photoId : asset($photo['path']) }}"
            @unless($preview) id="{{ $photoId }}" @endunless>
            <img src="{{ asset($photo['path']) }}" alt="{{ $photo['alt'] }}" loading="lazy" decoding="async">
        </a>
    @endforeach
</div>
