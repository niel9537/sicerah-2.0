<?php

namespace App\Services;


class IndicatorAssistant
{
    public function __construct(private readonly IndicatorDataService $data) {}

    public function answer(string $question): array
    {
        $refusal = ['answer' => 'Saya hanya membantu data kinerja indikator IKD, IKU, IKK, dan makro Nias Barat. Sebutkan nama indikator dan tahun, misalnya: target IPM tahun 2026.', 'sources' => []];
        $search = app(LocalIndicatorSearch::class)->find($question);
        if ($search['unsupported_year']) return ['answer' => 'Pencarian mendukung tahun 2023 sampai 2030. Sebutkan tahun dalam rentang tersebut.', 'sources' => []];
        $years = $search['years'];
        $selected = $search['items'];
        if ($selected->isEmpty()) return $refusal;
        $selected->load(['opd', 'targets', 'realisasis' => fn ($query) => $query->where('status', 'diverifikasi')]);
        $answers = [];
        $sources = [];
        foreach ($selected as $indicator) {
            $item = $this->data->present($indicator, $years, $years[0]);
            $labels = array_keys(array_filter(['IKD' => $item['is_ikd'], 'IKU' => $item['is_iku'], 'IKK' => $item['is_ikk'], 'MAKRO' => $item['is_makro']]));
            $lines = [$item['nama'].' ('.implode(', ', $labels).')', 'Satuan: '.($item['satuan'] ?: 'tidak dicantumkan')];
            if ($item['perangkat_daerah']) $lines[] = 'Perangkat daerah: '.$item['perangkat_daerah'];
            foreach ($item['points'] as $point) {
                $lines[] = $point['year'].' — Target tahunan: '.($point['target_raw'] ?? 'belum tersedia').'; realisasi terverifikasi: '.($point['actual_raw'] ?? 'belum tersedia').($point['actual_period'] ? ' ('.$point['actual_period'].')' : '').'.';
            }
            $lines[] = 'Sumber: '.$item['sumber_data'].' / database SICERAH. Target bukan realisasi.';
            $answers[] = implode("\n", $lines);
            $sources[] = ['label' => $item['nama'], 'url' => route('indikator.publik', ['q' => $item['nama'], 'jenis' => $item['is_makro'] ? 'MAKRO' : ($item['jenis'] ?: 'IKD'), 'tahun' => $years[0]])];
        }
        // All answers are rendered locally from database records; no model or external API.
        return ['answer' => implode("\n\n", $answers), 'sources' => $sources];
    }
}
