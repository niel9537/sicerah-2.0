<article class="bps-card">
    @if($item['cover'])
        <img class="bps-cover" src="{{ $item['cover'] }}" alt="" loading="lazy" referrerpolicy="no-referrer">
    @endif
    <div class="bps-card-content">
        <span class="bps-category">{{ \App\Services\PasadaService::REGIONS[$item['region']] }}</span>
        <h2>{{ $item['title'] }}</h2>
        @if($item['source'])<p class="bps-date">{{ $item['source'] }}</p>@endif
        @if($item['date'])<time class="bps-date" datetime="{{ $item['date'] }}">{{ $item['date'] }}</time>@endif
        <div class="bps-actions">
            @if($item['download'])
                <a href="{{ $item['download'] }}" target="_blank" rel="noopener noreferrer">Unduh dari PASADA &#8599;</a>
            @else
                <a href="{{ route('pasada.table', ['wilayah' => $item['region'], 'id' => $item['id']]) }}">Lihat tabel &#8594;</a>
            @endif
        </div>
    </div>
</article>
