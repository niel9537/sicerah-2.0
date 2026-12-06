<?php

namespace App\Services;

use App\Models\RenjaDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class RenjaPdfExporter
{
    public function export(RenjaDocument $document): string
    {
        $fontCache = storage_path('fonts');
        if (!is_dir($fontCache)) mkdir($fontCache, 0775, true);
        $html = view('renja.print', ['document' => $document, 'pdf' => true])->render();
        preg_match('/^(.*?<body>)(.*)<\/body>/s', $html, $parts);
        $chunks = preg_split('/(<!--RENJA_WIDE_START-->.*?<!--RENJA_WIDE_END-->)/s', $parts[2], -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $merged = new Fpdi();
        $merged->SetAutoPageBreak(false);
        foreach ($chunks as $chunk) {
            if (trim(strip_tags($chunk)) === '') continue;
            $wide = str_contains($chunk, '<!--RENJA_WIDE_START-->');
            $head = $wide ? str_replace('size:215.9mm 330.2mm', 'size:330.2mm 215.9mm', $parts[1]) : $parts[1];
            // Each fragment starts a fresh page already; suppress an extra leading break.
            $head = str_replace('</style>', '.wide:first-child,.chapter:first-child,.front:first-child{page-break-before:auto}.wide{page-break-after:auto}</style>', $head);
            $output = Pdf::loadHTML($head.$chunk.'</body></html>')->setPaper($wide ? [0,0,936,612] : [0,0,612,936])
                ->setOptions(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Serif', 'fontDir' => $fontCache, 'fontCache' => $fontCache])->output();
            $pages = $merged->setSourceFile(StreamReader::createByString($output));
            for ($page = 1; $page <= $pages; $page++) {
                $template = $merged->importPage($page);
                $size = $merged->getTemplateSize($template);
                $merged->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $merged->useTemplate($template);
                $merged->SetFont('Helvetica', '', 8);
                $merged->SetXY(25, $size['height'] - 15);
                $merged->Cell($size['width'] - 50, 5, 'Renja '.$document->year.' - '.$merged->PageNo(), 0, 0, 'R');
            }
            unset($output);
            gc_collect_cycles();
        }
        return $merged->Output('S');
    }
}
