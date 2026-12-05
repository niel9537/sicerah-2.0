<?php

namespace App\Services;

class PilotDataCatalog
{
    public const SECTIONS = [
        '02_MASTER_DATA' => 'Master Data',
        '03_RPJMN' => 'RPJMN',
        '04_RPJMD_PROVINSI' => 'RPJMD Provinsi',
        '05_RPJMD_KABUPATEN' => 'RPJMD Kabupaten',
        '06_RKPD' => 'RKPD',
        '07_RENSTRA' => 'Renstra OPD',
        '08_RENJA' => 'Renja / Evaluasi',
        '09_SPM' => 'Standar Pelayanan Minimal',
        '10_BPS' => 'Statistik BPS',
        '11_DATA_TEMATIK' => 'Data Tematik',
        '12_DATA_SPASIAL' => 'Data Spasial',
        '13_MASTER_INDIKATOR' => 'Master Indikator',
        '14_MASTER_OPD' => 'Master OPD',
        '15_MASTER_WILAYAH' => 'Master Wilayah',
        '16_MASTER_PROGRAM' => 'Master Program',
        '17_MASTER_KEGIATAN' => 'Master Kegiatan',
        '18_MASTER_SUBKEGIATAN' => 'Master Subkegiatan',
        '19_TARGET_KINERJA' => 'Target Kinerja',
        '20_REALISASI_KINERJA' => 'Realisasi Kinerja',
        '21_CAPAIAN_KINERJA' => 'Capaian Kinerja',
        '22_ANGGARAN' => 'Anggaran',
        '23_SANDINGAN_PRIORITAS' => 'Sandingan Prioritas',
        '24_INTEGRASI_INDIKATOR' => 'Integrasi Indikator',
        '25_METADATA' => 'Metadata per Rekaman',
        '26_VALIDASI_DATA' => 'Validasi Data',
        '27_REKONSILIASI_DATA' => 'Rekonsiliasi Data',
        '28_ANALISIS_KESENJANGAN' => 'Analisis Kesenjangan',
        '29_REKOMENDASI' => 'Rekomendasi',
    ];
}
