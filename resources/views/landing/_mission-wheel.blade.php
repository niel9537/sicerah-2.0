<section class="direction-section" aria-labelledby="direction-title" x-data="{ active: 0, rotation: 0, locked: false, select(i) { let delta = (-i * 72 - this.rotation) % 360; if (delta > 180) delta -= 360; if (delta < -180) delta += 360; this.rotation += delta; this.active = i; } }">
    <header class="direction-heading">
        <p>ARAH PEMBANGUNAN NIAS BARAT</p>
        <h2 id="direction-title">{{ $rpjmd['visi'] }}</h2>
        <span>5 misi menuju Nias Barat CERAH</span>
    </header>
    <div class="direction-layout">
        <div class="direction-wheel" @mouseleave="locked = false">
            <span class="direction-pointer" aria-hidden="true">▼</span>
            <div class="direction-orbit" :style="{ transform: 'rotate(' + rotation + 'deg)' }">
                @foreach($rpjmd['pairs'] as $pair)
                    <button type="button" class="direction-node" style="--angle: {{ $loop->index * 72 }}deg" :class="{ 'is-active': active === {{ $loop->index }} }" @mouseenter="if (!locked) { select({{ $loop->index }}); locked = true; }" @focus="select({{ $loop->index }})" @click="select({{ $loop->index }})" :aria-pressed="active === {{ $loop->index }}" aria-label="Pilih misi {{ $loop->iteration }}: {{ $themes[$loop->index] }}">
                        <span :style="{ transform: 'rotate(' + (-rotation - {{ $loop->index * 72 }}) + 'deg)' }">
                            <svg viewBox="0 0 140 120" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $art[$loop->index] !!}</svg>
                            <b>0{{ $loop->iteration }}</b>
                        </span>
                    </button>
                @endforeach
            </div>
            <div class="direction-center"><strong>CERAH</strong><span>Cerdas · Sejahtera · Sehat</span><small>RPJMD 2025–2029</small></div>
        </div>
        <div class="direction-content">
            <p class="direction-hint">Arahkan kursor atau ketuk misi untuk menjelajah</p>
            <div class="direction-tabs" role="group" aria-label="Pilih misi pembangunan">
                @foreach($rpjmd['pairs'] as $pair)
                    <button type="button" @mouseenter="select({{ $loop->index }})" @focus="select({{ $loop->index }})" @click="select({{ $loop->index }})" :class="{ 'is-active': active === {{ $loop->index }} }" :aria-pressed="active === {{ $loop->index }}" aria-label="Misi {{ $loop->iteration }}: {{ $themes[$loop->index] }}">0{{ $loop->iteration }}</button>
                @endforeach
            </div>
            <div class="direction-panels" aria-live="polite" aria-atomic="true">
                @foreach($rpjmd['pairs'] as $pair)
                    <article x-show="active === {{ $loop->index }}" @if(!$loop->first) x-cloak @endif>
                        <p class="direction-kicker">MISI 0{{ $loop->iteration }}</p>
                        <h3>{{ $themes[$loop->index] }}</h3>
                        <p class="direction-description">{{ $pair['misi'] }}</p>
                        <button type="button" class="direction-detail" data-mission="{{ $loop->index }}" aria-haspopup="dialog" aria-controls="mission-dialog-{{ $loop->index }}">Tujuan, indikator & target <span aria-hidden="true">↗</span></button>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>
