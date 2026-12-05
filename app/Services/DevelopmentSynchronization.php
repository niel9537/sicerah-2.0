<?php

namespace App\Services;

class DevelopmentSynchronization
{
    public function themes(array $rpjmd): array
    {
        $themes = [
            [
                'id' => 'pendidikan',
                'title' => 'Pendidikan & SDM',
                'national' => 'Asta Cita 4',
                'national_text' => 'Penguatan sumber daya manusia, sains, teknologi, pendidikan, dan kesetaraan kesempatan.',
                'province' => 'Misi 1 · Kualitas SDM',
                'province_text' => 'SDM yang sehat, cerdas, berkarakter, berkualitas, dan berdaya saing melalui pendidikan dan kesehatan.',
                'mission' => 0,
                'indicator' => 'Indeks Pembangunan Manusia',
                'keyword' => 'Pembangunan Manusia',
                'reason' => 'Peningkatan akses dan mutu pendidikan mendukung kualitas manusia di kabupaten, provinsi, dan nasional.',
                'national_ref' => 'Bagian 2.4, hlm. 35–38',
                'province_ref' => 'Bab III, hlm. 348 dan 350',
            ],
            [
                'id' => 'ekonomi',
                'title' => 'Ekonomi kerakyatan',
                'national' => 'Asta Cita 2, 3, 5 & 6',
                'national_text' => 'Kemandirian pangan, lapangan kerja, kewirausahaan, hilirisasi, dan pembangunan dari desa untuk pemerataan ekonomi.',
                'province' => 'Misi 2 · Stabilitas makro ekonomi',
                'province_text' => 'Stabilitas harga, pemerataan ekonomi, hilirisasi, produktivitas, serta peningkatan nilai tambah dan kesempatan kerja.',
                'mission' => 1,
                'indicator' => 'Laju Pertumbuhan Ekonomi',
                'keyword' => 'Pertumbuhan Ekonomi',
                'reason' => 'Pengembangan potensi lokal dan ekonomi desa menghubungkan kesejahteraan Nias Barat dengan pemerataan ekonomi Sumatera Utara.',
                'national_ref' => 'Bagian 2.2, 2.3, 2.5 dan 2.6',
                'province_ref' => 'Bab III, hlm. 348–350',
            ],
            [
                'id' => 'infrastruktur',
                'title' => 'Infrastruktur & lingkungan',
                'national' => 'Asta Cita 3 & 8',
                'national_text' => 'Pengembangan infrastruktur dan pembangunan yang selaras dengan lingkungan, alam, dan kehidupan masyarakat.',
                'province' => 'Misi 4 · Infrastruktur berkualitas',
                'province_text' => 'Infrastruktur berkualitas, estetik, dan ramah lingkungan dengan mitigasi bencana dan adaptasi perubahan iklim.',
                'mission' => 2,
                'indicator' => 'Indeks Infrastruktur',
                'keyword' => 'Indeks Infrastruktur',
                'reason' => 'Konektivitas dan layanan dasar menjadi penghubung antara strategi kewilayahan dengan kesejahteraan masyarakat Nias Barat.',
                'national_ref' => 'Bagian 2.3 dan 2.8',
                'province_ref' => 'Bab III, hlm. 349 dan Tabel 3.3',
            ],
            [
                'id' => 'kesehatan',
                'title' => 'Kesehatan & perlindungan sosial',
                'national' => 'Asta Cita 4 & 6',
                'national_text' => 'Penguatan kesehatan dan gizi, perlindungan kelompok rentan, serta pemerataan manfaat pembangunan.',
                'province' => 'Misi 1 · Kualitas SDM',
                'province_text' => 'Peningkatan kualitas kesehatan dan penguatan perlindungan sosial untuk membangun SDM yang sehat dan berdaya saing.',
                'mission' => 3,
                'indicator' => 'Usia Harapan Hidup',
                'keyword' => 'Harapan Hidup',
                'reason' => 'Pelayanan kesehatan dan pemenuhan kebutuhan dasar memperkuat tujuan masyarakat Nias Barat yang sehat jasmani dan rohani.',
                'national_ref' => 'Bagian 2.4, hlm. 36–38 dan Bagian 2.6',
                'province_ref' => 'Bab III, hlm. 348 dan 350',
            ],
            [
                'id' => 'tatakelola',
                'title' => 'Tata kelola pemerintahan',
                'national' => 'Asta Cita 7',
                'national_text' => 'Penguatan reformasi politik, hukum, birokrasi, serta pencegahan dan pemberantasan korupsi.',
                'province' => 'Misi 3 · Tata kelola pemerintahan',
                'province_text' => 'Pelayanan publik berintegritas, responsif, dan kolaboratif serta pengelolaan keuangan daerah yang transparan dan akuntabel.',
                'mission' => 4,
                'indicator' => 'Indeks Reformasi Birokrasi',
                'keyword' => 'Reformasi Birokrasi',
                'reason' => 'Pemerintahan yang akuntabel menjadi dasar pengelolaan program dan pelayanan publik di seluruh jenjang pembangunan.',
                'national_ref' => 'Bagian 2.7, hlm. 43–44',
                'province_ref' => 'Bab III, hlm. 349–351',
            ],
        ];

        return array_map(function (array $theme) use ($rpjmd) {
            $theme['local'] = $rpjmd['pairs'][$theme['mission']];

            return $theme;
        }, $themes);
    }
}
