from pathlib import Path
from collections import Counter
import math
import re
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[2]
OUT = Path(__file__).resolve().parent
SQL = (ROOT / 'bappeli4_sicerah123.sql').read_text(encoding='utf-8-sig')
TABLES = set(re.findall(r'^CREATE TABLE `([^`]+)`', SQL, re.M))
COUNTS = Counter()
for match in re.finditer(r'^INSERT INTO `([^`]+)`[^\n]* VALUES\n((?:(?!^INSERT INTO |^--|^CREATE TABLE ).*\n?)*)', SQL, re.M):
    COUNTS[match[1]] += len(re.findall(r'^\(', match[2], re.M))
MIGRATIONS = set()
for path in (ROOT / 'database/migrations').rglob('*.php'):
    MIGRATIONS.update(re.findall(r"Schema::create\('([^']+)'", path.read_text(encoding='utf-8-sig')))

NAVY = '#142D40'
INK = '#203A4B'
MUTED = '#536C7A'
TEAL = '#087F83'
GOLD = '#BF8B32'
BG = '#F0F5F6'
BLUE = '#E3F0F1'
AMBER = '#FFF1D8'
WHITE = '#FFFFFF'


def font(size, bold=False, mono=False):
    name = 'consola.ttf' if mono else ('segoeuib.ttf' if bold else 'segoeui.ttf')
    return ImageFont.truetype('C:/Windows/Fonts/' + name, size)


class Canvas:
    def __init__(self, width, height):
        self.image = Image.new('RGB', (width, height), BG)
        self.draw = ImageDraw.Draw(self.image)
        self.width = width

    def text(self, x, y, value, size=28, color=INK, bold=False, mono=False):
        self.draw.text((x, y), value, fill=color, font=font(size, bold, mono))

    def wrap(self, x, y, value, width, size=28, color=INK, bold=False):
        words = value.split()
        line = ''
        for word in words:
            candidate = (line + ' ' + word).strip()
            if self.draw.textlength(candidate, font=font(size, bold)) > width and line:
                self.text(x, y, line, size, color, bold)
                y += size + 10
                line = word
            else:
                line = candidate
        if line:
            self.text(x, y, line, size, color, bold)
            y += size + 10
        return y

    def rect(self, box, color=WHITE, radius=18):
        self.draw.rounded_rectangle(box, radius, fill=color)

    def arrow(self, points, color=TEAL, dashed=False):
        for start, end in zip(points, points[1:]):
            if dashed:
                length = math.dist(start, end)
                for step in range(0, int(length), 20):
                    a, b = step / length, min(step + 11, length) / length
                    self.draw.line((start[0] + (end[0]-start[0])*a, start[1] + (end[1]-start[1])*a,
                                    start[0] + (end[0]-start[0])*b, start[1] + (end[1]-start[1])*b), fill=color, width=4)
            else:
                self.draw.line((start, end), fill=color, width=4)
        start, end = points[-2:]
        angle = math.atan2(end[1]-start[1], end[0]-start[0])
        tip = [end]
        for offset in (-0.55, 0.55):
            tip.append((end[0]-16*math.cos(angle+offset), end[1]-16*math.sin(angle+offset)))
        self.draw.polygon(tip, fill=color)

    def header(self, title, subtitle):
        self.draw.rectangle((0, 0, self.width, 270), fill=NAVY)
        self.text(70, 35, 'SICERAH  /  BAPPELITBANGDA NIAS BARAT', 28, '#E0BB78', True)
        self.text(70, 90, title, 64, WHITE, True)
        self.text(70, 185, subtitle, 29, '#D5E4E9')

    def save(self, name):
        self.image.save(OUT / name, dpi=(200, 200))


# Each record states the table's purpose and its input/output in the application.
# The arrows describe data use. They do not assert foreign-key constraints.
GROUPS = [
    ('Perencanaan dan referensi', 'Hierarki sasaran daerah sampai subkegiatan serta OPD penanggung jawab.', [
        ('opd', 'Master perangkat daerah.', 'OPD → tujuan_pd, program, users', 'Juga dipakai indikator dan lkpj.'),
        ('urusan', 'Master urusan pemerintahan.', 'urusan → program', 'Juga dipakai indikator dan lkpj.'),
        ('sasaran_rpjmd', 'Sasaran pembangunan daerah.', 'sasaran_rpjmd → tujuan_pd', 'Juga menjadi referensi indikator.'),
        ('tujuan_pd', 'Tujuan perangkat daerah.', 'opd + sasaran_rpjmd → tujuan_pd', 'tujuan_pd → sasaran_pd'),
        ('sasaran_pd', 'Sasaran perangkat daerah.', 'tujuan_pd → sasaran_pd', 'sasaran_pd → program'),
        ('program', 'Program beserta OPD dan urusannya.', 'opd + urusan + sasaran_pd → program', 'program → kegiatan'),
        ('kegiatan', 'Kegiatan di bawah program.', 'program → kegiatan', 'kegiatan → subkegiatan'),
        ('subkegiatan', 'Unit kegiatan, indikator, dan satuan.', 'kegiatan → subkegiatan', '→ target, evaluasi, realisasi'),
    ]),
    ('Target, realisasi, dan evaluasi', 'Evaluasi disinkronkan ke realisasi triwulanan melalui service aplikasi.', [
        ('target_tahunan', 'Target fisik dan pagu per tahun.', 'subkegiatan → target_tahunan', '→ perbandingan capaian / Form 81'),
        ('periode', 'Tahun, triwulan, dan status periode.', 'periode → evaluasi_renja', 'Menentukan tahun/TW sinkronisasi.'),
        ('evaluasi_renja', 'Input, pengajuan, dan verifikasi Renja.', 'subkegiatan + periode + users → evaluasi', 'evaluasi → realisasi_triwulanan'),
        ('realisasi_triwulanan', 'Capaian fisik, anggaran, dan status.', 'evaluasi → realisasi_triwulanan', '+ target_tahunan → rekap / Form 81'),
        ('lkpj', 'Narasi laporan pertanggungjawaban.', 'opd + urusan → lkpj', 'Target, realisasi, masalah → laporan'),
    ]),
    ('Katalog indikator dan sumber RPJMD', 'Kode terbaru menambah identitas katalog, induk indikator, arsip, dan target triwulan.', [
        ('indikator', 'Katalog IKU, IKD, IKK, dan Bank Data.', 'OPD / urusan / sasaran → indikator', '→ target, realisasi, sumber, riwayat'),
        ('indikator_target', 'Nilai target indikator per periode.', 'indikator → indikator_target', '+ realisasi → analisis capaian'),
        ('indikator_realisasi', 'Nilai realisasi indikator dan status.', 'indikator → indikator_realisasi', '+ target → grafik / analisis'),
        ('rpjmd_indicator_sources', 'Jejak file, baris, dan target RPJMD.', 'impor RPJMD → sumber → indikator', '→ penelusuran sumber / hierarki RPJMD'),
        ('indikator_riwayat_impor', 'Versi, kelompok, dan baris impor.', 'konsolidasi → riwayat → indikator', '→ jejak impor dan pemetaan OPD'),
    ]),
    ('Data spasial dan WebGIS', 'Dua keluarga tabel spasial terlihat di proyek dan dipakai melalui modulnya masing-masing.', [
        ('gis_areas', 'Master kode dan nama wilayah.', 'gis_areas → gis_values', 'Kode wilayah → pencocokan peta'),
        ('gis_layers', 'Konfigurasi layer, unit, dan warna.', 'gis_layers → gis_values', 'Layer + geometri → peta tematik'),
        ('gis_values', 'Nilai per layer, wilayah, dan tahun.', 'gis_layers + gis_areas → gis_values', '→ data layer peta tematik'),
        ('webgis_desa', 'Master kode dan nama desa.', 'webgis_desa → webgis_values', 'Kode desa → pencocokan wilayah'),
        ('webgis_themes', 'Tema, geometri, unit, dan klasifikasi.', 'webgis_themes → webgis_values', 'Tema + nilai → WebGIS'),
        ('webgis_values', 'Nilai tema per desa dan tahun.', 'tema + desa → webgis_values', '→ respons data / tampilan WebGIS'),
        ('webgis_education', 'Agregat sekolah, siswa, dan guru.', 'impor / input kecamatan → pendidikan', '→ data pendidikan pada WebGIS'),
    ]),
    ('Publikasi, dokumen, dan katalog pilot', 'Publikasi menggunakan status tayang. Data pilot memiliki verifikasi dan peninjau.', [
        ('publications', 'Berita, konten, sampul, dan galeri.', 'admin → publications', 'is_published + jadwal → portal publik'),
        ('jdih_dokumen', 'Metadata dan berkas dokumen hukum.', 'unggah dokumen → jdih_dokumen', '→ katalog / akses dokumen JDIH'),
        ('pilot_data_sources', 'Referensi, versi, dan identitas sumber.', 'dokumen sumber → pilot_data_sources', '→ pilot_data_records'),
        ('pilot_data_records', 'Rekaman pilot dan hasil peninjauan.', 'sources + users → records', 'verifikasi + izin tayang → katalog'),
    ]),
    ('Pemantauan PROSN', 'Riwayat validasi menyimpan versi data agar keputusan bisa dikaitkan ke revisi yang sesuai.', [
        ('emonev_prosn', 'Program, indikator, dan bukti PROSN.', 'impor / pembaruan → emonev_prosn', '→ validasi / pemantauan / ekspor'),
        ('emonev_prosn_validasi', 'Keputusan, catatan, dan validator.', 'emonev_prosn + users → validasi', 'versi cocok → status validasi terkini'),
    ]),
    ('Pengguna, akses, dan audit', 'Akun dan peran mengatur input serta verifikasi. Audit merekam perubahan data.', [
        ('users', 'Akun, peran, dan afiliasi OPD.', 'opd → users → akses modul', '→ pembuat, verifikator, peninjau'),
        ('sessions', 'Sesi login dan aktivitas pengguna.', 'login pengguna → sessions', '→ pemeliharaan sesi aplikasi'),
        ('password_reset_tokens', 'Token pemulihan kata sandi.', 'permintaan reset → token', '→ validasi pemulihan akun'),
        ('audit_log', 'Aksi, pelaku, dan nilai perubahan.', 'perubahan data + users → audit_log', '→ penelusuran aktivitas'),
        ('filter_laporan', 'Struktur penyimpanan filter laporan.', 'tahun / TW / OPD / program → filter', 'Pemakaian aktif belum terkonfirmasi.'),
    ]),
    ('Impor dan operasional Laravel', 'Tabel teknis mendukung proses aplikasi. Jumlah barisnya mengikuti isi cadangan.', [
        ('staging_rkpd', 'Tampungan struktur dan angka RKPD.', 'data RKPD → staging_rkpd', 'Proses pemindahan aktif perlu dicek.'),
        ('migrations', 'Riwayat migrasi yang telah dijalankan.', 'artisan migrate → migrations', '→ penanda versi skema database'),
        ('cache', 'Nilai cache beserta masa berlaku.', 'perhitungan / respons → cache', '→ pembacaan ulang yang lebih cepat'),
        ('cache_locks', 'Kunci koordinasi pekerjaan aplikasi.', 'proses → cache_locks', '→ pengaturan akses bersamaan'),
        ('jobs', 'Antrean pekerjaan latar belakang.', 'dispatch → jobs → worker', 'Gagal → retry / failed_jobs'),
        ('job_batches', 'Metadata kelompok pekerjaan.', 'batch dispatch → job_batches', '→ progres dan status kelompok job'),
        ('failed_jobs', 'Catatan pekerjaan yang gagal.', 'kegagalan job → failed_jobs', '→ diagnosis dan percobaan ulang'),
    ]),
]


def detailed():
    width = 2400
    c = Canvas(width, 5500)
    c.header('Alur setiap tabel database', 'Inventaris 43 tabel dari cadangan SQL dan kode proyek • ditinjau 5 Desember 2026')
    c.rect((70, 305, 2330, 495), WHITE)
    c.text(100, 330, 'B  •  35 tabel dalam cadangan 7 Nov 2026', 34, TEAL, True)
    c.text(1240, 330, 'K  •  8 tabel tambahan dalam kode', 34, GOLD, True)
    c.text(100, 394, 'Angka pada kartu = jumlah baris dalam cadangan. K = keberadaan di server perlu diverifikasi.', 28)
    c.text(100, 438, 'Panah menunjukkan alur penggunaan data. Hubungan fisik FK dan relasi aplikasi dapat berbeda.', 27, MUTED)
    y = 530
    seen = []
    for title, subtitle, records in GROUPS:
        c.text(70, y, title, 38, NAVY, True)
        c.text(70, y+55, subtitle, 26, MUTED)
        y += 108
        for i, (name, purpose, flow1, flow2) in enumerate(records):
            seen.append(name)
            x = 70 + (i % 3)*765
            row_y = y + (i//3)*190
            c.rect((x, row_y, x+730, row_y+181))
            present = name in TABLES
            c.draw.rectangle((x, row_y+18, x+6, row_y+151), fill=TEAL if present else GOLD)
            c.text(x+24, row_y+15, name, 27, NAVY, True, True)
            label = 'B · ' + f'{COUNTS[name]:,}'.replace(',', '.') + ' baris' if present else 'K · tabel tambahan di kode'
            c.text(x+24, row_y+53, label, 23, TEAL if present else GOLD, True)
            c.text(x+24, row_y+88, purpose, 25)
            c.text(x+24, row_y+122, flow1, 23, MUTED)
            c.text(x+24, row_y+151, flow2, 23, MUTED)
        y += math.ceil(len(records)/3)*190 + 18
    assert len(seen) == 43 and set(seen) == TABLES | MIGRATIONS
    c.draw.line((70, y, 2330, y), fill='#CBDADD', width=2)
    y += 25
    c.text(70, y, 'BATAS PEMERIKSAAN', 25, GOLD, True)
    y = c.wrap(70, y+43, 'MySQL lokal gagal tersambung (kode 2002). Isi server dan migrasi yang sudah dijalankan per 5 Desember 2026 belum terverifikasi.', 2230, 27)
    y = c.wrap(70, y+12, 'Sumber • bappeli4_sicerah123.sql (7 Nov 2026), database/migrations, app/Models, controller, dan service di workspace SICERAH.', 2230, 24, MUTED)
    c.image = c.image.crop((0, 0, width, y+55))
    c.save('alur-seluruh-43-tabel-sicerah.png')
    # A smaller preview makes the full poster easy to inspect on screen.
    preview = c.image.copy()
    preview.thumbnail((1200, 2500))
    preview.save(OUT / 'pratinjau-alur-tabel.png')


def overview():
    c = Canvas(2000, 2150)
    c.header('Situasi database SICERAH', 'Berdasarkan workspace • 5 Desember 2026 • snapshot data 7 November 2026')
    for x, value, label, detail in [
        (70, '35', 'Tabel dalam cadangan', 'MariaDB 11.4.13 • dump 7 Nov'),
        (710, '+8', 'Tabel tambahan di kode', 'Total inventaris gabungan 43'),
        (1350, '2002', 'Koneksi MySQL lokal gagal', 'Kondisi server belum terverifikasi'),
    ]:
        c.rect((x, 305, x+580, 520))
        c.text(x+28, 323, value, 72, TEAL if x<1350 else GOLD, True)
        c.text(x+28, 418, label, 30, NAVY, True)
        c.text(x+28, 470, detail, 25, MUTED)
    c.text(70, 565, 'Data perencanaan dan kinerja dalam cadangan', 38, NAVY, True)
    stats = [('31', 'OPD'), ('124', 'program'), ('315', 'kegiatan'), ('1.001', 'subkegiatan'), ('466', 'indikator'), ('4.004', 'realisasi TW')]
    for i, (value, label) in enumerate(stats):
        x = 70 + i*318
        c.text(x, 635, value, 49, TEAL, True)
        c.text(x, 702, label, 28, MUTED)
    c.rect((70, 775, 1930, 1440))
    c.text(105, 800, 'Alur perencanaan → pemantauan → laporan', 36, NAVY, True)

    def node(x, y, label, sub, w=355, color=BLUE):
        c.rect((x, y, x+w, y+105), color)
        c.text(x+18, y+15, label, 29, NAVY, True, True)
        c.text(x+18, y+60, sub, 24, MUTED)

    for x in (465, 920, 1375):
        c.arrow([(x-5, 947), (x+45, 947)])
    node(105, 895, 'sasaran_rpjmd', 'Sasaran daerah')
    node(515, 895, 'tujuan_pd', 'Tujuan perangkat daerah', 400)
    node(970, 895, 'sasaran_pd', 'Sasaran perangkat daerah', 400)
    node(1425, 895, 'program', 'Referensi OPD dan urusan', 460)
    c.arrow([(1655, 1000), (1655, 1040)])
    node(1425, 1040, 'kegiatan', 'Rincian program', 460)
    c.arrow([(1425, 1092), (1370, 1092)])
    node(970, 1040, 'subkegiatan', 'Unit target dan realisasi', 400)
    c.arrow([(1170, 1145), (1170, 1185)])
    node(970, 1185, 'evaluasi_renja', '+ periode + pengguna', 400)
    c.arrow([(970, 1238), (915, 1238)], dashed=True)
    node(515, 1185, 'realisasi_triwulanan', 'Sinkronisasi oleh service', 400)
    node(105, 1040, 'target_tahunan', 'Target fisik dan pagu')
    c.arrow([(970, 1092), (460, 1092)])
    c.arrow([(282, 1145), (282, 1320)], dashed=True)
    c.arrow([(715, 1290), (715, 1320)], dashed=True)
    c.rect((105, 1320, 1370, 1405), NAVY)
    c.text(135, 1338, 'Rekap capaian, dashboard, dan Form 81', 31, WHITE, True)
    c.text(1425, 1195, 'Verifikasi Renja', 27, NAVY, True)
    c.text(1425, 1240, 'draft → diajukan', 28)
    c.text(1425, 1283, '→ diverifikasi / ditolak', 28)
    c.text(1425, 1350, 'Putus-putus = proses aplikasi', 23, MUTED)
    c.text(70, 1490, 'Perluasan skema yang terlihat dalam kode', 38, NAVY, True)
    extensions = [
        ('Katalog indikator', 'rpjmd_indicator_sources', 'indikator_riwayat_impor', 'Jejak sumber, konsolidasi, target triwulan.'),
        ('Pemantauan & spasial', 'emonev_prosn + validasi', 'webgis_education', 'Bukti PROSN, validator, data pendidikan.'),
        ('Publikasi & data pilot', 'publications', 'pilot_data_sources + records', 'Konten publik, sumber data, verifikasi.'),
    ]
    for i, (title, first, second, desc) in enumerate(extensions):
        x = 70 + i*640
        c.rect((x, 1565, x+580, 1805))
        c.text(x+26, 1585, title, 30, NAVY, True)
        c.text(x+26, 1645, first, 25, TEAL, True, True)
        c.text(x+26, 1685, second, 25, TEAL, True, True)
        c.wrap(x+26, 1735, desc, 530, 25, MUTED)
    c.rect((70, 1845, 1930, 2020), AMBER)
    c.text(100, 1865, 'Temuan yang perlu dibaca bersama tanggal cadangan', 30, NAVY, True)
    c.text(100, 1920, 'evaluasi_renja dan lkpj masing-masing 0 baris pada 7 Nov 2026.', 29)
    c.text(100, 1965, 'Skrip deploy saat ini menjalankan 3 migrasi publikasi. Status migrasi lain di server perlu dicek.', 26)
    c.text(70, 2060, 'Sumber • dump SQL, migrasi, model, service evaluasi, Form 81, dan deploy/sync-production.sh.', 24, MUTED)
    c.save('situasi-database-sicerah.png')


if __name__ == '__main__':
    overview()
    detailed()
    print('Selesai. 35 tabel cadangan + 8 tabel tambahan = 43 tabel tercakup.')
    for path in OUT.glob('*.png'):
        image = Image.open(path)
        print(path.name, image.size)
