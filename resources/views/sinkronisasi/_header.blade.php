<div class="sync-hero {{ ($compact ?? false) ? 'sync-hero-compact' : '' }}">
    <div class="sync-orbit sync-orbit-one" aria-hidden="true"></div>
    <div class="sync-orbit sync-orbit-two" aria-hidden="true"></div>
    <div class="sync-hero-copy">
        <p class="sync-eyebrow">SINERGI PUSAT · PROVINSI · KABUPATEN</p>
        @if($compact ?? false)
            <h2>Sinkronisasi<br><em>Pembangunan</em></h2>
        @else
            <h1>Sinkronisasi<br><em>Pembangunan</em></h1>
        @endif
        <p>Menyelaraskan arah, menghubungkan prioritas,<br class="sync-desktop-break"> mewujudkan Nias Barat CERAH.</p>
    </div>
    <div class="sync-leadership">
        <div class="sync-plan-titles" aria-hidden="true">
            <span><small>NASIONAL</small><strong>RPJMN</strong><b>2025–2029</b></span>
            <span><small>SUMATERA UTARA</small><strong>RPJMD</strong><b>2025–2029</b></span>
            <span><small>NIAS BARAT</small><strong>RPJMD</strong><b>2025–2029</b></span>
        </div>
        <img class="sync-leaders" src="{{ asset('images/sinkronisasi/pemimpin-pembangunan.webp') }}" alt="Potret olahan Prabowo Subianto, Muhammad Bobby Afif Nasution, dan Eliyunus Waruwu dengan latar transparan" width="2172" height="724" {{ ($compact ?? false) ? 'loading=lazy' : 'fetchpriority=high' }} decoding="async">
        <div class="sync-leader-labels">
            <div><strong>Prabowo Subianto</strong><span>Presiden Republik Indonesia</span></div>
            <div><strong>Bobby Nasution</strong><span>Gubernur Sumatera Utara</span></div>
            <div><strong>Eliyunus Waruwu</strong><span>Bupati Nias Barat</span></div>
        </div>
    </div>
</div>
