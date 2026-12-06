# Validasi database perencanaan SICERAH

## Audit pemulihan 6 Desember 2026

Database aktif `sicerah_recovered` port 3308 telah dipulihkan dari salinan direktori `database-local/data` terbaru, bukan dari database XAMPP lama `bappeli4_sicerah123`. Seluruh 60 tabel memiliki checksum identik dengan sumber terbaru. Dashboard, daftar publik, dan daftar admin masing-masing menampilkan 410 baris Bank Data (279 IKD dan 131 IKK). Record historis tetap diarsipkan.

Register memuat 3 dokumen, 11.146 baris sumber, 64.230 nilai kinerja, dan 42.742 nilai keuangan. Satu usulan Pojok Warga juga ikut dipulihkan. Semua migrasi sudah dijalankan. Direktori aktif MySQL bersih adalah `D:/SICERAH-db-recovery-20261206/clean`; konfigurasi XAMPP dan skrip startup sudah diarahkan ke instance ini.

Ekspor final adalah `D:/SICERAH-db-recovery-20261206/sicerah-hosting-verified-410.sql`. Uji impor ke database terpisah menghasilkan checksum identik pada seluruh 60 tabel. File berisi DROP TABLE untuk mengganti tabel bernama sama. Ekspor terdahulu `sicerah-import-hosting.sql` bersumber dari database lama dan tidak boleh digunakan. Kesamaan checksum memastikan kesesuaian dengan sumber lokal yang ditemukan, bukan dengan perubahan khusus hosting yang belum dibandingkan.

Pemeriksaan dilakukan pada 5 Desember 2026 di MariaDB lokal `sicerah_recovered` port 3308. Laravel menggunakan database ini. Backup sebelum migrasi dan salinan SQL setelah migrasi tersimpan di direktori `database-local` di luar document root.

## Hasil impor dan rekonsiliasi

### Editor Renja OPD

Menu **Dokumen Perencanaan → Editor Renja OPD** tersedia untuk super admin, admin Bappeda, dan operator OPD. Operator hanya dapat membuat, membaca, menyunting dan mengekspor dokumen OPD sendiri. Dokumen menyimpan snapshot sumber saat dibuat; penyimpanan memakai nomor revisi untuk menolak tab yang tertinggal. Draf dapat dimulai dari data OPD atau tabel kosong.

Template mengikuti `HASIL_VERIFIKASI.xlsx`, sheet `KERTAS KERJA DESK`, dengan format F4 21,59 × 33,02 cm, margin kiri 3 cm dan sisi lain 2,5 cm, Bookman Old Style 12 pt. Bab VI mengikuti contoh Renja Bappelitbangda. Ketentuan dan checksum workbook tersimpan di `resources/data/renja-verification.json`. Daftar hukum berasal dari workbook dan perlu ditelaah sebelum penetapan, bukan hasil pemeriksaan kemutakhiran regulasi oleh aplikasi. Template utamanya untuk 2027; tahun lain membutuhkan penelaahan periode dan ketentuan.

Indikator aktif, target, realisasi, tujuan dan sasaran ditarik khusus OPD terpilih. Capaian hanya dihitung untuk angka tunggal, periode final tahunan/TW IV, serta arah positif/negatif yang sudah diketahui. Rentang, metode belum jelas, dan data belum tersedia tidak diubah menjadi angka nol. Struktur program/kegiatan dan pagu indikatif bersumber dari register Renstra, bukan angka Renja 2027 yang telah disahkan; lokasi, kelompok sasaran, prioritas, SPM dan konfirmasi SIPD tetap diisi/ditelaah OPD. Tidak ada data inti indikator atau register yang diubah oleh pembuatan draf.

Ekspor Word berupa OOXML DOCX asli dengan paragraf dan tabel yang dapat disunting. Ekspor PDF memisahkan render tabel landscape menjadi bagian pendek lalu menggabungkannya agar tidak melampaui batas memori 128 MB pada contoh Bappelitbangda. Tabel mengulang header dan dokumen memiliki nomor halaman. Pengujian mencakup akses lintas OPD, penyimpanan, konflik revisi, escaping, struktur DOCX, orientasi PDF, serta uji browser sunting narasi dan baris tabel. Render visual DOCX melalui mesin Word/LibreOffice belum tersedia pada lingkungan ini; struktur XML diperiksa, sementara PDF dirender untuk pemeriksaan visual.

Untuk hosting tanpa terminal, unggah kode, aset dan dependensi `vendor/setasign` beserta autoloader Composer yang diperbarui, lalu impor `database/sql/install-renja-editor.sql` melalui phpMyAdmin pada database aplikasi. SQL hanya menambah tabel editor dan mencatat migrasi; telah diuji dijalankan ulang tanpa menggandakan catatan migrasi. Tidak perlu mengimpor ulang seluruh database. Hosting dengan Composer dapat menjalankan `composer install --no-dev --optimize-autoloader` dan `php artisan migrate --force`.

Untuk PDF dengan Bookman, pasang berkas font normal `BOOKOS.TTF` dan tebal `BOOKOSB.TTF` yang berlisensi pada `storage/app/private/document-fonts/`. Font dipasang lokal untuk QA, tidak dibundel ke Git. Pastikan `storage/fonts` dapat ditulis untuk cache Dompdf. Tanpa kedua font tersebut, editor menampilkan pemberitahuan dan PDF menggunakan font pengganti; DOCX tetap meminta Bookman Old Style pada komputer pembaca.

| Dokumen | Sheet | Baris arsip | Nilai indikator | Nilai keuangan |
| --- | --- | ---: | ---: | ---: |
| RPJMDRENSTRA.xlsx | Page1 | 592 | 1.995 | 1.200 |
| Evaluasi RKPD 2025.xlsx | Page1 | 3.996 | 18.928 | 12.920 |
| Evaluasi RKPD 2026 - TW III.xlsx | Page3 | 6.558 | 43.307 | 28.622 |
| **Jumlah** | **3** | **11.146** | **64.230** | **42.742** |

Pemeriksaan independen membaca ketiga workbook dengan openpyxl dan menelusuri 80.092 nilai angka berstatus dilaporkan sampai ke koordinat sel. Sel angka yang diperiksa cocok dengan nilai database dalam toleransi 0,000001. Semua baris dengan isi terarsip. Import ulang ketiga berkas mengenali checksum yang sama dan mengembalikan hasil sebelumnya.

| Periode | Hasil pemeriksaan anggaran |
| --- | --- |
| Renstra 2026–2030 | Total pagu indikatif sesuai dengan penjumlahan baris bidang urusan dan program untuk kelima tahun. |
| RKPD 2025 | Pagu tahunan dan realisasi Triwulan I–IV cocok pada level dokumen, bidang urusan, serta program. Jumlah realisasi empat triwulan sama dengan nilai kumulatif. |
| RKPD 2026 s.d. Triwulan III | Realisasi per triwulan dan kumulatif cocok pada ketiga level. Pagu dokumen Rp991.377.217.965 dan hasil penjumlahan bidang urusan maupun program Rp991.377.217.967. Selisih Rp2 tercatat. |
| RKPD 2026 Triwulan IV | 3.937 observasi kinerja dan 2.602 observasi keuangan berstatus belum dilaporkan. Keduanya tidak memiliki nilai numerik. |

## Catatan verifikasi

| Sumber | Lokasi | Temuan dan perlakuan |
| --- | --- | --- |
| Renstra | Page1!D251, E251, G251, I251, K251, M251 | Nilai indikator ASFR ditulis sebagai rentang. Teks asli tersedia dalam arsip sel. Perhitungan yang memerlukan satu angka menunggu definisi indikator. |
| RKPD 2026 | Page3!J2705, N2705 | Target ASFR juga ditulis sebagai rentang dan tersimpan dalam arsip sel. |
| RKPD 2026 | Page3!N1905, N1907 | Dua baris memiliki kode induk, indikator, dan satuan yang sama dengan angka target berbeda. Target gabungan ditandai konflik. Kedua sel dapat ditinjau pada log validasi. |
| RKPD 2026 | Total pagu tahunan | Total dokumen dan subtotal berbeda Rp2. Dasbor kabupaten menampilkan angka pada baris total dokumen. |
| RKPD 2026 | Page3!O759 dan O3163 | Dua subtotal kegiatan berbeda Rp1 dari jumlah subkegiatannya. Selisih berlawanan arah. Keduanya tercatat pada log validasi. |
| RKPD 2025 dan 2026 | Master kegiatan lama | 55 temuan duplikat nama, kode, dan induk yang cocok pada lebih dari satu ID lama. Register menggunakan satu ID yang konsisten untuk identitas yang cocok. Referensi historis pada ID lama dipertahankan. |
| RKPD 2025 dan 2026 | Variasi nama | Delapan temuan perbedaan penulisan nama dengan kode dan induk yang sama. Nama sumber tersedia pada arsip baris. |

Lihat **Master Data → Impor & Validasi RKPD** untuk rincian setiap dokumen dan tautan baris sumber. Dokumen yang memiliki catatan tampil dengan status **Perlu verifikasi**.

## Pengujian

- Verifikasi relasi sumber, induk program, induk kegiatan, induk subkegiatan, dan outcome tidak menemukan relasi menyimpang. Pembandingan dengan backup tidak menemukan ID historis yang hilang dari 34 tabel dengan primary key `id`.
- Hitung ulang 1.914 persentase serapan dengan pagu positif dan realisasi kumulatif yang tersedia. Semua hasil sesuai dengan persentase sumber setelah dibulatkan ke dua desimal.
- PHPUnit dijalankan pada database MariaDB pengujian terpisah. Pemeriksaan aplikasi pada database hasil pemulihan mencakup beranda, dasbor, master data, penelusuran RKPD, validasi, CMS, dan ekspor Excel serta PDF Form 81 untuk satu SKPD. Pemeriksaan kompilasi Blade dan build frontend juga lulus.

## Rekonsiliasi Bank Data

Katalog Bank Data menggunakan sheet **IKD RPJMD** pada workbook **IKD PEMERINTAH KABUPATEN NIAS BARAT (5).xlsx**. Sheet tersebut memuat **410 baris**, terdiri dari **279 IKD per aspek** dan **131 IKK per urusan**. Angka 410 merupakan total kedua bagian pada sheet yang sama.

Sebelum rekonsiliasi, master memuat 468 record IKD dan 132 IKK dari impor terdahulu. Penghitung sumber juga dapat mencakup baris pemetaan indikator ke SKPD. Katalog aktif sekarang mengikuti baris workbook, dan record historis tersimpan sebagai arsip. ID lama serta riwayat nilainya dapat ditelusuri. Dashboard, daftar publik dan pengelolaan Bank Data memakai katalog aktif yang sama.

Backup sebelum rekonsiliasi tersedia pada `database-local/before-bank-410.sql`. Proses menggunakan perintah `indikator:satukan` yang sudah ada, menyimpan riwayat sel dan versi sumber, serta mengenali impor ulang berdasarkan checksum. Dua baris IKK pelengkap belum memiliki padanan tunggal dan tersimpan sebagai riwayat sumber.

## Struktur dan penggunaan

- Master SKPD, bidang urusan, program, kegiatan, dan subkegiatan dipakai bersama dengan modul yang sudah ada. Kelompok urusan menggunakan ruas pertama kode bidang pada dokumen. Identitas program mencakup SKPD. Indikator dikaitkan dengan lingkup, nama, dan satuannya.
- Nilai kinerja dan anggaran disimpan dalam tabel terpisah, dengan kunci unik untuk versi dokumen, identitas, ukuran, tahun, dan triwulan. Lokasi sel, format Excel, dan hasil tersimpan setiap rumus dapat ditelusuri melalui arsip dokumen. Workbook yang diperiksa mengekspor angka sebagai nilai tetap, sehingga pengujian rumus menggunakan aturan aplikasi.
- Database menyimpan nilai sumber untuk capaian yang dilaporkan. Admin dapat menetapkan arah capaian dan cara akumulasi dengan riwayat perubahan. Rasio, indeks, dan indikator yang memerlukan metode khusus menggunakan nilai resmi yang tersedia sampai aturan indikator dikonfirmasi. Pemetaan lintas tahun yang disetujui dapat menghubungkan indikator dengan induk dan satuan yang sama.
- **Perencanaan & RKPD**, dasbor, dan Form 81 tahun yang memiliki dokumen membaca register yang sama. Form 81 menghitung total kabupaten dari baris total dokumen dan total SKPD dari program yang memiliki laporan, sehingga indikator tambahan tidak menambah pagu. Alur input dan verifikasi **Evaluasi Renja** tetap tersedia melalui mode entri. Data input Renja lama dan dokumen RKPD historis memerlukan rekonsiliasi tersendiri sebelum dijadikan satu sumber data operasional pengganti.
- Beranda memakai ringkasan publik dan metadata periode. Isi ringkasan dapat diperbarui di **CMS Portal → Ringkasan Beranda**.

## Pemutakhiran

Impor file melalui **Impor & Validasi RKPD** dan periksa cakupan serta selisih sebelum memakai dokumen untuk rekap resmi. Struktur header dikenali untuk format Renstra dan RKPD yang diperiksa. Layout yang berbeda perlu penyesuaian pemetaan kolom. Penyesuaian struktur tersebut tidak mengharuskan pembuatan ulang database.

Untuk pemeriksaan lewat CLI, gunakan `php artisan planning:import --dry-run <file-rpjmdrenstra.xlsx> <file-rkpd.xlsx>`. Hapus opsi `--dry-run` untuk menyimpan dokumen baru. Setiap file diproses dalam satu transaksi, dan checksum mencegah penggandaan dokumen.

Jika MariaDB lokal berhenti setelah komputer dimulai ulang, gunakan `database-local/start-sicerah-database.ps1` untuk mengaktifkan instance SICERAH.
