# SICERAH 2.0 — cPanel direct deployment (tanpa staging/SSH/FTP)

**Tujuan:** tarik kode melalui cPanel Git Version Control lalu deploy selektif ke Laravel existing. Deployment ini **tidak otomatis terjadi ketika push GitHub**: di cPanel klik **Update from Remote**, lalu **Deploy HEAD Commit**.

**WAJIB:** backup File Manager/Backup Wizard dan database dahulu. Pastikan jalur produksi benar, `artisan`, `composer.json`, dan `.env` tersedia di root aplikasi. Periksa `deploy/sync-production.sh` dan jalankan audit `rsync` di hosting sebelum deployment pertama; jika `rsync` tidak ada, skrip berhenti tanpa menyalin berkas.

File `.cpanel.yml` harus berada di root repository. File `deploy/sync-production.sh` juga harus di-commit. Jalankan `git add .cpanel.yml deploy/sync-production.sh && git commit -m "Deploy selektif SICERAH" && git push origin main` di PowerShell.

Abaikan `.env`, `storage`, `vendor`, `bootstrap/cache`, `index.php`, `.htaccess`, upload yang dikenal dan file DB saat sinkronisasi; tidak menggunakan `--delete`. File di direktori upload lain yang tidak tercantum HARUS ditambahkan ke exclude sebelum dipakai. Perubahan `composer.lock` perlu `composer install` terpisah. Setelah sinkronisasi, skrip menjalankan tiga migrasi publikasi yang tercantum di `deploy/sync-production.sh`, termasuk penambahan berita forum koordinasi SICERAH. Migrasi lainnya perlu backup dan review terpisah. Modifikasi kode langsung di hosting dapat ditimpa oleh file dengan nama sama pada repository.

**Peringatan keamanan:** pengguna melaporkan root Laravel dan `index.php` campur di `public_html/bappelitbangda.niasbaratkab.go.id`. Periksa Document Root dan perlindungan `.env`, `.git`, `vendor`, `storage`, `config` dan folder privat; desain Laravel yang disarankan adalah Document Root menunjuk ke `/public`.

Paket tidak mengandung file `.env`, credential, maupun backup server.
