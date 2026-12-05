# Asisten indikator SICERAH

Isi konfigurasi server (jangan masukkan key ke JavaScript atau repository):

```dotenv
XAI_API_KEY=
XAI_MODEL=grok-4.7
```

Setelah mengisi `.env`, jalankan `php artisan config:clear`. Pilih model yang tersedia di akun xAI. Integrasi memakai https://api.x.ai/v1/chat/completions sesuai dokumentasi https://docs.grok.com/developers/rest-api-reference/inference/chat-completions.

Maskot membuka FAQ dan formulir pertanyaan. Endpoint POST `/api/asisten-indikator` memakai CSRF dan batas 10 permintaan per menit per IP. Key hanya dibaca server. Pertanyaan dan metadata katalog indikator publik dikirim ke xAI; data akun tidak dikirim. Percakapan tidak disimpan di server.

Grok hanya memilih ID indikator dan tahun, serta menolak pertanyaan di luar cakupan. Jawaban ditulis server dari record aktif IKD, IKU, IKK, atau makro; teks bebas model tidak ditampilkan. Maksimal tiga indikator dan delapan tahun per jawaban. Realisasi hanya berstatus `diverifikasi`; data kosong tetap disebut belum tersedia. Tidak menghitung persentase capaian karena arah indikator bisa berbeda. Tidak memakai web search, SQL buatan model, atau tool eksternal. Pertanyaan campuran diinstruksikan untuk ditolak; klasifikasi semantik tetap bergantung pada model, sementara keluaran dibatasi secara deterministik ke data indikator.

Saat ini menggunakan tabel indikator aktif dan relasinya. Target yang hanya berada di sumber RPJMD lama dan belum terhubung ke tabel aktif tidak ditampilkan. Uji dengan `php artisan test --filter=IndicatorAssistantTest`. Uji koneksi nyata setelah key dikonfigurasi.
