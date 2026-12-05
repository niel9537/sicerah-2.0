<?php

namespace App\Services;

use App\Models\Indikator;

/** Local catalogue retrieval. No language model, downloaded weights, or network access. */
class LocalIndicatorSearch
{
    private const ALIASES = [
        'ipm' => 'indeks pembangunan manusia',
        'tpt' => 'tingkat pengangguran terbuka',
        'tpak' => 'tingkat partisipasi angkatan kerja',
        'ahh' => 'angka harapan hidup',
        'uhh' => 'umur harapan hidup',
        'hls' => 'harapan lama sekolah',
        'rls' => 'rata rata lama sekolah',
        'pdrb' => 'produk domestik regional bruto',
        'pad' => 'pendapatan asli daerah',
        'akb' => 'angka kematian bayi',
        'aki' => 'angka kematian ibu',
        'kemiskinan' => 'miskin',
        'pengangguran' => 'penganggur',
    ];

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\pL\pN]+/u', ' ', $text);
        foreach (self::ALIASES as $alias => $expanded) {
            $text = preg_replace('/\b'.preg_quote($alias, '/').'\b/u', $expanded, $text);
        }
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    public function find(string $question): array
    {
        preg_match_all('/\b(?:19|20)\d{2}\b/', $question, $matches);
        $years = array_values(array_unique(array_map('intval', $matches[0])));
        $unsupported = count(array_filter($years, fn ($year) => $year < 2023 || $year > 2030)) > 0;
        if (preg_match('/\b(20\d{2})\s*(?:-|–|sampai|hingga|s\/d)\s*(20\d{2})\b/u', $question, $range)
            && (int) $range[1] >= 2023 && (int) $range[2] <= 2030 && (int) $range[1] <= (int) $range[2]) {
            $years = range((int) $range[1], (int) $range[2]);
        }
        $years = $years ?: [min(2030, max(2023, (int) now()->year))];
        sort($years);
        $base = ['years' => $years, 'unsupported_year' => $unsupported, 'items' => collect()];
        if ($unsupported) return $base;
        $text = $this->normalize($question);
        preg_match_all('/\b(?:ikd|iku|ikk|makro)\b/', $text, $categories);
        $categories = array_unique(array_map('strtoupper', $categories[0]));
        $text = preg_replace('/\b(?:19|20)\d{2}\b/', '', $text);
        $stop = explode(' ', 'apa apakah berapa bagaimana tolong bantu cari carikan lihat tampilkan sebutkan jelaskan data indikator kinerja target realisasi capaian tahun tahunan triwulan tw pada di ke dari dan atau untuk dengan yang ini itu nya saya aku mau ingin dong saja saja dong ya terbaru sekarang nias barat kabupaten ikd iku ikk makro daftar bandingkan tren sampai hingga sd');
        $tokens = array_values(array_unique(array_filter(explode(' ', $text), fn ($token) => mb_strlen($token) > 1 && !in_array($token, $stop, true))));
        if (!$tokens && !$categories) return $base;
        $catalogue = Indikator::aktif()->where(function ($query) {
            $query->whereIn('jenis', ['IKD', 'IKU', 'IKK', 'MAKRO'])->orWhere('is_iku', true)->orWhere('is_makro', true);
        })->with('opd')->orderBy('id')->get();
        $ranked = $catalogue->filter(function ($item) use ($categories) {
            if (!$categories) return true;
            return collect($categories)->contains(fn ($category) => match ($category) {
                'MAKRO' => $item->is_makro || $item->jenis === 'MAKRO',
                'IKU' => $item->is_iku || $item->jenis === 'IKU',
                'IKD' => $item->is_ikd || $item->jenis === 'IKD',
                'IKK' => $item->is_ikk || $item->jenis === 'IKK',
            });
        })->map(function ($item) use ($tokens) {
            $words = explode(' ', $this->normalize($item->nama.' '.$item->kode.' '.$item->perangkat_daerah));
            $score = 0;
            foreach ($tokens as $token) {
                $best = 0;
                foreach ($words as $word) {
                    if ($token === $word) { $best = 1; break; }
                    // Permit a single typo only for words of five or more characters.
                    if (strlen($token) >= 5 && abs(strlen($token) - strlen($word)) <= 1 && levenshtein($token, $word) === 1) $best = max($best, .75);
                }
                $score += $best;
            }
            return ['item' => $item, 'score' => $tokens ? $score / count($tokens) : 1];
        })->filter(fn ($row) => $row['score'] >= .7)->sortByDesc('score');
        $base['items'] = new \Illuminate\Database\Eloquent\Collection($ranked->take(3)->pluck('item')->all());
        return $base;
    }
}
