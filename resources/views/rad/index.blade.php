@extends('layouts.app')
@section('title', 'RAD PGBPSDL')
@section('subtitle', 'Matriks indikator, capaian, target, dan bukti sumber per OPD')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/rad-pgbpsdl.css') }}?v={{ filemtime(public_path('assets/rad-pgbpsdl.css')) }}">
<section class="rad-page" data-rad-page data-base="{{ route('rad.index') }}" data-preview="{{ route('rad.preview') }}" data-commit="{{ route('rad.commit') }}">
    <div class="rad-overview"><img class="rad-overview-image" src="{{ asset('images/rad-pgbpsdl-banner.webp') }}?v={{ filemtime(public_path('images/rad-pgbpsdl-banner.webp')) }}" alt="RAD PGBPSDL Kabupaten Nias Barat — Rencana Aksi Daerah Pangan dan Gizi Berbasis Potensi Sumber Daya Lokal" width="1774" height="580" fetchpriority="high"><div class="rad-overview-panel">
    <div class="rad-heading">
        <div><h2>{{ $admin ? 'Matriks indikator RAD PGBPSDL' : auth()->user()->radOpd->nama }}</h2>
            <p>{{ $admin ? 'Kelola indikator dan pantau pengisian seluruh OPD/instansi.' : 'Isi capaian, target, serta sumber bukti untuk indikator OPD Anda.' }}</p></div>
        <div class="cms-actions">
            <a class="cms-action" href="{{ route('rad.export', $filters) }}">Ekspor Excel</a>
            <a class="cms-action" href="{{ route('rad.template', $admin && !empty($filters['opd']) ? ['opd' => $filters['opd']] : []) }}">Unduh template Excel</a>
            <button class="cms-action" type="button" data-rad-import>Impor Excel</button>
            @if($admin)<button class="cms-action cms-action-primary" type="button" data-rad-create>Tambah indikator</button>@endif
        </div>
    </div>
    <div class="rad-summary" aria-label="Ringkasan pengisian">
        <span><strong>{{ $total }}</strong> indikator</span><span><strong>{{ $complete }}</strong> lengkap</span><span><strong>{{ $total - $complete }}</strong> belum lengkap</span>
    </div>
    <details class="rad-help"><summary>Cara mengisi data RAD</summary>
        <ol><li>Pilih <strong>Isi data</strong> untuk melihat definisi, satuan, dan alternatif data yang dapat digunakan.</li>
            <li>Seluruh angka capaian 2020–2025, capaian / realisasi 2026, dan target 2026–2029 wajib diisi. Tulis <strong>0</strong> bila data belum tersedia.</li>
            <li>Capaian 2026 draf dan realisasi TW III 2026 memiliki kolom terpisah. Cantumkan sumber, periode, dan tautan bukti.</li>
            <li>Untuk pengisian sekaligus, unduh template, isi kolom kuning, lalu unggah melalui <strong>Impor Excel</strong>. Periksa pratinjau sebelum menyimpan.</li></ol>
    </details>
    <form class="rad-filters" method="get" action="{{ route('rad.index') }}">
        <label>Cari indikator<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Kode atau nama indikator" maxlength="150"></label>
        @if($admin)<label>OPD / instansi<select name="opd"><option value="">Seluruh OPD</option>@foreach($opds as $opd)<option value="{{ $opd->id }}" @selected(($filters['opd'] ?? '') == $opd->id)>{{ $opd->nama }}</option>@endforeach</select></label>@endif
        <label>Kelengkapan data<select name="availability"><option value="">Semua indikator</option><option value="filled" @selected(($filters['availability'] ?? '') === 'filled')>Lengkap</option><option value="missing" @selected(($filters['availability'] ?? '') === 'missing')>Belum lengkap</option></select></label>
        <button class="cms-action" type="submit">Tampilkan</button><a class="rad-link" href="{{ route('rad.index') }}">Reset</a>
    </form>
    </div></div>
    <div class="rad-table-wrap">
        <table class="rad-table"><thead><tr><th>Kode</th><th>Indikator</th>@if($admin)<th>OPD</th>@endif<th>Capaian 2025</th><th>Target 2026</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>@forelse($records as $record)<tr>
                <td class="rad-code">{{ $record->id_master }}</td><td><strong>{{ $record->indikator_kebutuhan_data }}</strong><span class="rad-muted">Satuan: {{ $record->satuan ?: '—' }}</span></td>
                @if($admin)<td>{{ $record->opd->nama }}</td>@endif
                <td class="rad-number">{{ $record->capaian_2025 === null ? '—' : number_format((float)$record->capaian_2025, 2, ',', '.') }}</td>
                <td class="rad-number">{{ $record->target_2026 === null ? '—' : number_format((float)$record->target_2026, 2, ',', '.') }}</td>
                @php($missingFields = $record->missingValueFields())
                <td><span class="rad-status-text">{{ $missingFields ? 'Belum lengkap' : 'Lengkap' }}</span>
                    @if($missingFields)<details class="rad-missing-fields"><summary>{{ count($missingFields) }} angka kosong</summary><ul>@foreach($missingFields as $label)<li>{{ $label }}</li>@endforeach</ul></details>@endif</td>
                <td><div class="rad-row-actions"><button type="button" class="rad-link" data-rad-edit="{{ $record->id }}">{{ $admin ? 'Sunting' : 'Isi data' }}</button>
                    @if($admin)<button type="button" class="rad-link rad-danger" data-rad-delete="{{ $record->id }}" data-revision="{{ $record->revision }}" data-code="{{ $record->id_master }}">Hapus</button>@endif</div></td>
            </tr>@empty<tr><td colspan="{{ $admin ? 7 : 6 }}">Tidak ada indikator untuk pilihan ini.</td></tr>@endforelse</tbody>
        </table>
    </div>
    <div class="rad-pagination"><p class="rad-muted">5 indikator per halaman. Pilih penanda kelengkapan untuk melihat kolom yang belum diisi.</p>{{ $records->links() }}</div>

    <dialog class="rad-dialog" id="rad-editor" aria-labelledby="rad-editor-title">
        <form id="rad-editor-form" novalidate>
            <header class="rad-modal-heading"><div><h2 id="rad-editor-title">Isi data indikator</h2><p data-rad-code>RAD PGBPSDL</p></div><button type="button" class="cms-action" data-close-dialog>Tutup</button></header>
            <div class="rad-modal-body">
                <div class="rad-errors" data-form-errors role="alert" hidden></div><p class="rad-muted" data-loading hidden>Memuat indikator…</p>
                <input type="hidden" name="revision">
                @if($admin)
                    <fieldset><legend>Identitas indikator</legend><div class="rad-grid">
                        <label>Kode indikator<input name="id_master" maxlength="30" required placeholder="Contoh RAD-334 atau KLHS-016"></label>
                        <label>Nomor urut OPD<input name="no_opd" type="number" min="1" required></label>
                        <label class="rad-wide">OPD / instansi<select name="rad_opd_id" required><option value="">Pilih OPD</option>@foreach($opds as $opd)<option value="{{ $opd->id }}">{{ $opd->nama }}</option>@endforeach</select></label>
                        <label class="rad-wide">Indikator / kebutuhan data<textarea name="indikator_kebutuhan_data" rows="2" required maxlength="10000"></textarea></label>
                        <label>Satuan<input name="satuan" maxlength="1000"></label>
                        <label class="rad-wide">Definisi operasional<textarea name="definisi_operasional_rancangan" rows="3" maxlength="30000"></textarea></label>
                        <label class="rad-wide">Alternatif bila data utama belum tersedia<textarea name="alternatif_data_utama_tidak_tersedia" rows="3" maxlength="30000"></textarea></label>
                        <label class="rad-wide">Penempatan bab / subbab RAD<textarea name="penempatan_data_bab_subbab_rad_pgbpsdl" rows="2" maxlength="30000"></textarea></label>
                        <label class="rad-wide">Catatan verifikasi sumber<textarea name="status_verifikasi_dinkes_file_3" rows="2" maxlength="30000"></textarea></label>
                    </div></fieldset>
                @else
                    <section class="rad-reference" aria-label="Referensi indikator"><h3 data-reference="indikator_kebutuhan_data"></h3>
                        <dl>@foreach(['satuan','definisi_operasional_rancangan','alternatif_data_utama_tidak_tersedia','penempatan_data_bab_subbab_rad_pgbpsdl','status_verifikasi_dinkes_file_3'] as $field)<div><dt>{{ $textFields[$field] }}</dt><dd data-reference="{{ $field }}"></dd></div>@endforeach</dl>
                    </section>
                @endif
                <p class="rad-editor-intro">Isi sesuai periode sumber. Desimal boleh memakai koma atau titik. Angka 0 tetap disimpan sebagai nol.</p>
                <fieldset class="rad-input-section"><legend>Capaian</legend><div class="rad-grid rad-values">
                    @foreach($valueFields as $field => $label)@continue(!in_array($field, \App\Models\RadIndicator::INPUT_VALUE_FIELDS, true) || str_starts_with($field,'target_'))<label>{{ $label }}<input name="{{ $field }}" inputmode="decimal" autocomplete="off" placeholder="Isi 0 jika belum tersedia" data-required-number="{{ $label }}" required></label>@endforeach
                </div></fieldset>
                <fieldset class="rad-input-section"><legend>Target</legend><div class="rad-grid rad-values">
                    @foreach($valueFields as $field => $label)@continue(!in_array($field, \App\Models\RadIndicator::INPUT_VALUE_FIELDS, true) || !str_starts_with($field,'target_'))<label>{{ $label }}<input name="{{ $field }}" inputmode="decimal" autocomplete="off" placeholder="Isi 0 jika belum tersedia" data-required-number="{{ $label }}" required></label>@endforeach
                </div></fieldset>
                <fieldset class="rad-input-section"><legend>Ketersediaan dan bukti sumber</legend><div class="rad-grid">
                    <label>Ketersediaan data<select name="status_keterisian_capaian"><option value="">Pilih ketersediaan</option><option value="ADA CAPAIAN">Tersedia</option><option value="TIDAK ADA CAPAIAN">Belum tersedia</option><option value="PERLU VERIFIKASI">Perlu verifikasi</option></select></label>
                    <label>Bukti sumber<input type="file" name="bukti_file" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.xlsx" data-evidence-file><span class="rad-muted" data-evidence-current></span></label>
                    <label class="rad-wide">Catatan sumber<textarea name="sumber_data_periode_bukti" rows="3" maxlength="30000" placeholder="Tuliskan sumber atau keterangan singkat"></textarea></label>
                    <details class="rad-wide rad-additional-source"><summary>Sumber eksternal / bukti tambahan</summary><textarea name="sumber_eksternal_periode_bukti_tambahan" rows="3" maxlength="30000"></textarea></details>
                </div></fieldset>
            </div>
            <footer class="rad-modal-footer"><span class="rad-muted">Periksa tahun, satuan, dan bukti sebelum menyimpan.</span><button type="submit" class="cms-action cms-action-primary" data-save>Simpan data</button></footer>
        </form>
    </dialog>

    <dialog class="rad-dialog" id="rad-import" aria-labelledby="rad-import-title">
        <header class="rad-modal-heading"><div><h2 id="rad-import-title">Impor Excel RAD</h2><p>Unggah, periksa perubahan, lalu simpan sekaligus.</p></div><button type="button" class="cms-action" data-close-dialog>Tutup</button></header>
        <div class="rad-modal-body">
            <div class="rad-errors" data-import-errors role="alert" hidden></div>
            <form id="rad-import-form"><label>Berkas Excel (.xlsx / .xls, maksimal 10 MB)<input type="file" name="file" accept=".xlsx,.xls" required></label>
                <p class="rad-muted">Seluruh angka wajib diisi, gunakan 0 jika belum tersedia. Sel angka kosong ditolak. Sel teks kosong mempertahankan data lama dan [HAPUS] hanya untuk teks. Berkas tanpa kolom Versi akan dibandingkan dengan data saat pratinjau.</p>
                <button type="submit" class="cms-action" data-preview-button>Periksa berkas</button></form>
            <section data-import-preview hidden aria-live="polite"><h3>Pratinjau perubahan</h3><p data-import-summary></p><p data-version-warning class="rad-muted" hidden>Versi tidak tersedia pada berkas ini. Pastikan sumber yang Anda unggah merupakan data terkini.</p>
                <p class="rad-muted">Rincian hingga 20 indikator yang berubah ditampilkan di bawah. Semua perubahan yang dihitung akan disimpan sekaligus.</p><div data-preview-rows></div>
            </section>
        </div>
        <footer class="rad-modal-footer"><span class="rad-muted" data-import-status>Data disimpan setelah pratinjau disetujui.</span><button type="button" class="cms-action cms-action-primary" data-commit disabled>Simpan hasil impor</button></footer>
    </dialog>

    @if($admin)<dialog class="rad-dialog rad-confirm" id="rad-delete" aria-labelledby="rad-delete-title">
        <header class="rad-modal-heading"><h2 id="rad-delete-title">Hapus indikator RAD</h2><button type="button" class="cms-action" data-close-dialog>Tutup</button></header>
        <div class="rad-modal-body"><p data-delete-message></p><p class="rad-muted">Indikator dan nilai pada baris ini akan dihapus. Riwayat tindakan tersimpan pada audit.</p><div class="rad-errors" data-delete-errors role="alert" hidden></div></div>
        <footer class="rad-modal-footer"><button type="button" class="cms-action" data-close-dialog>Batal</button><button type="button" class="cms-action cms-action-primary" data-confirm-delete>Hapus indikator</button></footer>
    </dialog>@endif
</section>
<script src="{{ asset('assets/rad-pgbpsdl.js') }}?v={{ filemtime(public_path('assets/rad-pgbpsdl.js')) }}" defer></script>
@endsection
