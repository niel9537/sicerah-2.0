# RAD PGBPSDL

Menu dashboard `/dashboard/rad-pgbpsdl` memuat 333 indikator dari 14 OPD/instansi pada `rad_pgbpsdl.sql`. Data awal tersimpan dalam `database/data/rad-pgbpsdl.json`. Migrasi memakai `DECIMAL(18,2)` untuk mempertahankan tiga nilai sumber yang melampaui kapasitas `DECIMAL(10,2)`.

## Instalasi

Pada database aplikasi yang sudah memiliki skema SICERAH, jalankan migrasi modul dan pengisian awal.

```sh
php artisan migrate --path=database/migrations/2026_12_16_000001_create_rad_pgbpsdl_module.php
php artisan migrate --path=database/migrations/2026_12_16_000002_create_rad_evidence_files.php
php artisan rad:install
```

Perintah pengisian awal dapat diulang. Indikator yang sudah ada tidak ditimpa dan password akun yang sudah dibuat tidak diganti. Daftar password awal tersimpan di `storage/app/private/rad-pgbpsdl/akun-awal.json`, yang diabaikan Git. Gunakan direktori `public` sebagai document root.

## Hak akses

- Super administrator dan admin Bappeda dapat melihat semua OPD, menambah, menyunting, menghapus, dan mengimpor indikator.
- Akun khusus RAD memakai penanda `rad_only` dan relasi `rad_opd_id`. Setelah login, akun diarahkan ke RAD dan hanya memiliki satu menu. Akses langsung ke modul lain ditolak oleh middleware.
- OPD hanya dapat melihat indikator miliknya dan mengisi capaian, realisasi, target, ketersediaan, serta bukti sumber. Identitas, definisi, satuan, penempatan bab, dan catatan verifikasi dikelola admin.
- Pengubahan data diperiksa berdasarkan versi. Data yang sudah berubah harus dimuat ulang. Tindakan CRUD dicatat dalam audit aplikasi.

## Pengisian OPD

1. Masuk dengan email dan password akun RAD, lalu pilih **Isi data**.
2. Baca definisi dan satuan. Semua 13 kolom angka wajib terisi, termasuk capaian 2020–2025, capaian / realisasi 2026, target 2026–2029, dan target evaluasi 2026. Isi `0` bila belum tersedia. Popup menampilkan peringatan bila angka dibiarkan kosong dan server menolak penyimpanan yang belum lengkap.
3. Untuk pengisian sekaligus, unduh **template Excel**, isi kolom kuning, lalu pilih **Impor Excel**.
4. Pilih **Periksa berkas**, periksa rincian perubahan, lalu pilih **Simpan hasil impor**.

Saat impor Excel, sel angka kosong ditolak. Isi `0` bila belum tersedia. Sel teks kosong mempertahankan nilai lama dan `[HAPUS]` hanya dapat mengosongkan teks. Kolom angka yang tidak disertakan hanya dapat memakai nilai lama yang sudah terisi. Kode indikator dan versi harus dipertahankan. Rumus harus disalin sebagai nilai. Template hanya berisi indikator yang boleh diakses akun tersebut. Berkas yang memuat indikator OPD lain ditolak seluruhnya. Pratinjau berlaku 20 menit dan semua baris disimpan dalam satu transaksi.

Tabel menampilkan lima indikator per halaman. Penanda **Belum lengkap** memuat jumlah dan rincian kolom angka yang masih kosong. Nilai `0` dihitung sudah terisi. Ringkasan dan filter kelengkapan memakai seluruh 12 kolom angka pada formulir. Data awal tidak diisi nol secara otomatis.

Bukti sumber dapat diunggah sebagai PDF, gambar, Word, atau Excel hingga 10 MB. Berkas tersimpan privat dan hanya dapat diunduh admin RAD atau OPD pemilik indikator.

Excel `.xlsx` dan `.xls` didukung hingga 10 MB, 2.000 baris, dan 64 kolom. Nama kolom dari template dan nama teknis tabel SQL diterima. Berkas tanpa kolom versi diberi peringatan dan menggunakan versi data saat pratinjau. Admin dapat menambah baris baru dengan kode unik, nomor urut, nama OPD terdaftar, dan nama indikator.

## Verifikasi

```sh
php -d extension=pdo_sqlite vendor/phpunit/phpunit/phpunit tests/Feature/RadPgbpsdlTest.php --do-not-cache-result
```

Pengujian memakai SQLite dalam memori, terpisah dari database aplikasi. Pengujian mencakup pembatasan menu dan data OPD, CRUD admin, angka nol, revisi bersamaan, cakupan template, penolakan data OPD lain, dan pembatalan seluruh impor bila ada konflik versi.
