<?php

$admins = ['super_admin', 'admin_bappeda'];

return [
    'dashboard' => [
        'label' => 'Dashboard', 'route' => 'dashboard', 'matches' => ['dashboard'],
    ],
    'documents' => [
        'label' => 'RPJMD & Renstra', 'route' => 'planning.documents',
        'matches' => ['planning.documents', 'rpjmd.*', 'indikator.*', 'cms.rpjmd.*', 'cms.planning.*'],
        'links' => [
            ['label' => 'Indikator RPJMD', 'description' => 'Baseline dan target jangka menengah daerah.', 'route' => 'rpjmd.index', 'params' => ['lingkup' => 'daerah'], 'roles' => $admins],
            ['label' => 'Indikator Renstra SKPD', 'description' => 'Target dan indikator perangkat daerah.', 'route' => 'rpjmd.index', 'params' => ['lingkup' => 'opd'], 'roles' => $admins],
            ['label' => 'Bank indikator', 'description' => 'Kelola indikator beserta target dan realisasi.', 'route' => 'indikator.index', 'roles' => $admins],
            ['label' => 'Visi, misi, dan sasaran', 'description' => 'Arah pembangunan Kabupaten Nias Barat.', 'route' => 'publik.rpjmd'],
            ['label' => 'Kelola isi RPJMD', 'description' => 'Perbarui visi, misi, tujuan dan hubungan indikator.', 'route' => 'cms.rpjmd.edit', 'roles' => ['super_admin']],
            ['label' => 'Ringkasan beranda', 'description' => 'Perbarui informasi perencanaan untuk masyarakat.', 'route' => 'cms.planning.edit', 'roles' => ['super_admin']],
        ],
    ],
    'rkpd' => [
        'label' => 'RKPD', 'route' => 'planning.index', 'matches' => ['planning.index'],
    ],
    'evaluation' => [
        'label' => 'Evaluasi', 'route' => 'planning.evaluation', 'matches' => ['planning.evaluation', 'evaluasi.*', 'verifikasi.*'],
        'links' => [
            ['label' => 'Evaluasi Renja', 'description' => 'Isi dan ajukan laporan pelaksanaan per triwulan.', 'route' => 'evaluasi.index', 'roles' => ['super_admin', 'admin_bappeda', 'operator_opd']],
            ['label' => 'Verifikasi laporan', 'description' => 'Periksa dan setujui laporan perangkat daerah.', 'route' => 'verifikasi.index', 'roles' => ['super_admin', 'admin_bappeda', 'verifikator']],
            ['label' => 'Evaluasi RKPD', 'description' => 'Telusuri target, realisasi dan capaian program.', 'route' => 'planning.index'],
        ],
    ],
    'reports' => [
        'label' => 'Laporan & Analisis', 'route' => 'planning.reports',
        'matches' => ['planning.reports', 'form81.*', 'lkpj.*', 'realisasi.*', 'kinerja.analisis'],
        'links' => [
            ['label' => 'Form 81', 'description' => 'Tinjau laporan dan unduh Excel atau PDF.', 'route' => 'form81.index'],
            ['label' => 'Analisis kinerja', 'description' => 'Bandingkan target dan capaian antarperiode.', 'route' => 'kinerja.analisis'],
            ['label' => 'LKPJ', 'description' => 'Kelola laporan keterangan pertanggungjawaban.', 'route' => 'lkpj.index', 'roles' => ['super_admin', 'admin_bappeda', 'operator_opd']],
            ['label' => 'Rekap entri Renja', 'description' => 'Tinjau realisasi dari laporan yang diinput SKPD.', 'route' => 'realisasi.index', 'params' => ['entri' => 1]],
        ],
    ],
    'data' => [
        'label' => 'Master Data', 'route' => 'planning.data', 'roles' => $admins,
        'matches' => ['planning.data', 'opd.*', 'urusan.*', 'program.*', 'kegiatan.*', 'subkegiatan.*', 'target-tahunan.*', 'periode.*', 'struktur.import.*'],
        'links' => [
            ['label' => 'SKPD / OPD', 'description' => 'Perangkat daerah penanggung jawab.', 'route' => 'opd.index'],
            ['label' => 'Urusan', 'description' => 'Bidang urusan pembangunan daerah.', 'route' => 'urusan.index'],
            ['label' => 'Program', 'description' => 'Program dan hubungan dengan SKPD.', 'route' => 'program.index'],
            ['label' => 'Kegiatan', 'description' => 'Kegiatan di bawah setiap program.', 'route' => 'kegiatan.index'],
            ['label' => 'Subkegiatan', 'description' => 'Rincian pelaksanaan kegiatan.', 'route' => 'subkegiatan.index'],
            ['label' => 'Target tahunan', 'description' => 'Kelola target dan pagu tahunan.', 'route' => 'target-tahunan.index'],
            ['label' => 'Periode', 'description' => 'Atur tahun dan triwulan pelaporan.', 'route' => 'periode.index'],
            ['label' => 'Impor struktur', 'description' => 'Perbarui hierarki master melalui Excel.', 'route' => 'struktur.import.form'],
        ],
    ],
    'import' => [
        'label' => 'Impor & Validasi', 'route' => 'planning.import.index', 'roles' => $admins,
        'matches' => ['planning.import.*', 'planning.indicator.*'],
    ],
];
