<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const IMAGE_DIR = 'images/publications/koordinasi-sicerah-2026-12-03/';

    private const TITLE = 'SATUKAN DATA, PERKUAT KOLABORASI: SICERAH SEBAGAI INOVASI DIGITAL INTEGRATIF PEMBANGUNAN NIAS BARAT';

    public function up(): void
    {
        if (DB::table('publications')->where('cover_path', self::IMAGE_DIR.'forum.webp')->exists()) {
            return;
        }

        DB::table('publications')->insert([
            'judul' => self::TITLE,
            'kategori' => 'Berita',
            'ringkasan' => 'Bappelitbangda, Diskominfo, dan BPS Kabupaten Nias Barat berkoordinasi untuk memperkuat tata kelola data sektoral dan menyempurnakan SICERAH sebagai inovasi digital pembangunan daerah.',
            'konten' => <<<'MARKDOWN'
Dalam rangka memperkuat tata kelola data dan transformasi digital pembangunan daerah, Bappelitbangda Kabupaten Nias Barat melalui Sekretaris Bappelitbangda, **Taroni Gulo, S.KM., M.M.**, bersama **Otniel Putra Zebua**, melaksanakan forum koordinasi lintas instansi bersama Dinas Komunikasi dan Informatika Kabupaten Nias Barat yang dihadiri langsung oleh Kepala Dinas, **Markus Makna Richard Hia, S.Sos., M.M.**, serta BPS Kabupaten Nias Barat yang dihadiri oleh Kepala BPS, **Syaiful Amry, S.E., M.Si.**, bersama **Rosmeyana Daeli, SST.**, selaku Pranata Komputer Ahli Muda.

Forum koordinasi ini berfokus pada penajaman data statistik sektoral, penguatan interoperabilitas data antarinstansi, serta penyempurnaan **SICERAH sebagai inovasi daerah yang integratif, kolaboratif, dan berkelanjutan.**

SICERAH diharapkan tidak hanya menjadi platform penyajian informasi, tetapi juga menjadi ekosistem digital pembangunan daerah yang mendukung perencanaan, pengendalian, evaluasi, serta pengambilan kebijakan berbasis data (*evidence-based policy*).

Kolaborasi Bappelitbangda, Diskominfo, dan BPS merupakan langkah strategis dalam membangun fondasi Satu Data Indonesia di Kabupaten Nias Barat sekaligus mendorong terwujudnya tata kelola pemerintahan yang adaptif, informatif, dan inovatif.

**Dari Data Menuju Aksi, Dari Kolaborasi Menuju Transformasi.**

**Pembangunan Terarah, Nias Barat Semakin Cerah.**

\#SICERAH #BappelitbangdaNiasBarat #Diskominfo #BPS #SatuDataIndonesia #InovasiDaerah #TransformasiDigital #DigitalGovernment #NiasBaratSemakinCerah
MARKDOWN,
            'content_is_markdown' => true,
            'cover_path' => self::IMAGE_DIR.'forum.webp',
            'gallery' => json_encode([
                ['path' => self::IMAGE_DIR.'peserta.webp', 'alt' => 'Peserta forum koordinasi lintas instansi.'],
                ['path' => self::IMAGE_DIR.'presentasi.webp', 'alt' => 'Tampilan SICERAH diproyeksikan dalam forum koordinasi.'],
                ['path' => self::IMAGE_DIR.'diskusi.webp', 'alt' => 'Diskusi peserta dalam forum koordinasi SICERAH.'],
            ], JSON_THROW_ON_ERROR),
            'is_published' => true,
            'published_at' => '2026-12-03 00:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('publications')->where('cover_path', self::IMAGE_DIR.'forum.webp')->delete();
    }
};
