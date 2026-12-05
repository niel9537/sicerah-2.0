<div class="sc-helper">
    <button type="button" class="sc-mascot" aria-label="Buka pertanyaan umum SICERAH" aria-haspopup="dialog" aria-controls="sc-faq" data-sc-mascot>
        <span class="sc-mascot-label" data-sc-greeting>Tanya indikator yuk!</span>
        <span class="sc-mascot-spark" aria-hidden="true">✦</span>
        <span class="sc-mascot-float"><img src="{{ asset('images/sicerah-mascot.webp') }}" alt="" width="104" height="104" draggable="false"></span>
    </button>
    <dialog id="sc-faq" class="sc-faq" aria-labelledby="sc-faq-title">
        <header class="sc-faq-header">
            <div><p>Halo, saya teman SICERAH!</p><h2 id="sc-faq-title">Ada yang bisa dibantu?</h2></div>
            <button type="button" class="sc-faq-close" aria-label="Tutup pertanyaan umum" data-sc-faq-close><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </header>
        <div class="sc-faq-body">
            <section class="sc-chat" aria-label="Asisten data indikator">
                <p class="sc-faq-intro">Tanya data IKD, IKU, IKK, dan makro Nias Barat. Angka bersumber dari database SICERAH.</p>
                <div class="sc-chat-suggestions"><button type="button" data-sc-question="Target IPM tahun 2026">IPM 2026</button><button type="button" data-sc-question="Realisasi angka kemiskinan tahun 2025">Kemiskinan 2025</button></div>
                <div class="sc-chat-messages" role="log" aria-live="polite" aria-label="Percakapan indikator"></div>
                <form class="sc-chat-form" action="{{ route('indikator.assistant') }}" data-sc-chat>
                    <label for="sc-chat-input">Nama indikator dan tahun</label>
                    <div><input id="sc-chat-input" name="message" required maxlength="600" placeholder="Contoh: target IPM 2026" autocomplete="off"><button type="submit">Kirim</button></div>
                    <p class="sc-chat-status" role="status"></p>
                </form>
            </section>
            <h3 class="sc-faq-subtitle">Pertanyaan umum</h3>
            <p class="sc-faq-intro">Pilih pertanyaan untuk mengenal portal dan menemukan data yang kamu butuhkan.</p>
            <details><summary>Apa itu SICERAH?</summary><p>SICERAH adalah Sistem Cerdas Integrasi, Koordinasi, Evaluasi, Rekomendasi, Analisis, dan Harmonisasi Pembangunan, portal Bappelitbangda Kabupaten Nias Barat untuk informasi perencanaan dan capaian pembangunan daerah.</p></details>
            <details><summary>Di mana melihat indikator pembangunan?</summary><p>Buka katalog indikator untuk menelusuri indikator dan data yang tersedia. Perhatikan tahun serta sumber data pada setiap indikator.</p><a href="{{ route('indikator.publik') }}">Jelajahi indikator &rarr;</a></details>
            <details><summary>Bagaimana melihat visi, misi, dan target daerah?</summary><p>Pada bagian Arah Pembangunan di landing, pilih salah satu misi lalu buka tujuan, indikator, dan target. Kamu juga bisa membuka halaman visi dan misi RPJMD.</p><a href="{{ route('publik.rpjmd') }}">Lihat visi dan misi &rarr;</a></details>
            <details><summary>Di mana mencari statistik BPS?</summary><p>Halaman Statistik BPS menyediakan informasi statistik yang tersedia di portal. Cek keterangan sumber dan periode agar sesuai dengan kebutuhanmu.</p><a href="{{ route('bps.index') }}">Buka statistik BPS &rarr;</a></details>
            <details><summary>Apakah perlu login untuk melihat data?</summary><p>Halaman publik seperti indikator, statistik BPS, visi dan misi, serta publikasi bisa dijelajahi tanpa login. Pengelolaan data memerlukan akun dan hak akses yang sesuai.</p></details>
            <details><summary>Di mana melihat berita dan publikasi?</summary><p>Kunjungi halaman publikasi untuk membaca berita dan informasi pembangunan daerah yang telah diterbitkan.</p><a href="{{ route('publik.publikasi') }}">Baca publikasi &rarr;</a></details>
        </div>
        <footer class="sc-faq-footer">SICERAH · Nias Barat CERAH</footer>
    </dialog>
</div>
@once
<link rel="stylesheet" href="{{ asset('assets/sicerah-mascot.css') }}?v={{ filemtime(public_path('assets/sicerah-mascot.css')) }}">
@push('scripts')
<script src="{{ asset('assets/sicerah-mascot.js') }}?v={{ filemtime(public_path('assets/sicerah-mascot.js')) }}" defer></script>
@endpush
@endonce
