<dialog class="rad-progress-dialog" id="rad-progress-dialog" aria-labelledby="rad-progress-title" data-rad-progress>
    <div class="rad-progress-inner">
        <header class="rad-progress-header">
            <img src="{{ asset('images/logo-sicerah-emas-small.webp') }}" alt="SICERAH" width="640" height="213">
            <button type="button" class="rad-progress-close" data-rad-close aria-label="Tutup notifikasi"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5 5 19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
        </header>
        <h2 id="rad-progress-title">Progres Pengisian Data</h2>
        <p class="rad-progress-subtitle">RAD PGBPSDL Kabupaten Nias Barat</p>
        <section class="rad-progress-overall" aria-label="Progres keseluruhan">
            <div class="rad-progress-title-row"><h3>Progres Keseluruhan</h3><strong>{{ $progress['percent'] }}%</strong></div>
            <div class="rad-progress-track" data-progress-level="{{ $progress['percent'] === 100 ? 'complete' : ($progress['percent'] >= 80 ? 'high' : ($progress['percent'] >= 50 ? 'medium' : 'low')) }}" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres keseluruhan"><span style="--rad-progress-width: {{ $progress['percent'] }}%"></span></div>
            <p>{{ $progress['filled'] }} dari {{ $progress['total'] }} indikator lengkap</p>
        </section>
        <section class="rad-progress-opds" aria-label="Progres per OPD"><h3>Progres per OPD</h3>
            <div class="rad-progress-opd-list">
                @foreach($progress['opds'] as $opd)
                    <div class="rad-progress-opd-row"><span class="rad-progress-opd-name">{{ $opd['name'] }}</span><div class="rad-progress-track" data-progress-level="{{ $opd['percent'] === 100 ? 'complete' : ($opd['percent'] >= 80 ? 'high' : ($opd['percent'] >= 50 ? 'medium' : 'low')) }}" role="progressbar" aria-valuenow="{{ $opd['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $opd['name'] }}"><span style="--rad-progress-width: {{ $opd['percent'] }}%"></span></div><strong>{{ $opd['percent'] }}%</strong><small>{{ $opd['filled'] }}/{{ $opd['total'] }}</small></div>
                @endforeach
            </div>
        </section>
        <footer class="rad-progress-footer"><span>Data diperbarui {{ $progress['updated'] ? \Carbon\Carbon::parse($progress['updated'])->locale('id')->translatedFormat('d F Y') : 'belum tersedia' }}</span><a href="{{ route('login') }}" class="rad-progress-login">Masuk</a></footer>
    </div>
</dialog>
