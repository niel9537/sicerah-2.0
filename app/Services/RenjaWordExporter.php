<?php

namespace App\Services;

use App\Models\RenjaDocument;
use ZipArchive;

/** Native WordprocessingML: editable paragraphs and tables, not HTML renamed as Word. */
class RenjaWordExporter
{
    public function exportEvaluation(RenjaDocument $document,array $table):string
    {
        $copy=clone $document;$sections=[];foreach(config('renja.sections') as $key=>$_)$sections[$key]=['text'=>'','tables'=>[]];
        $copy->content=['sections'=>$sections];
        $path=$this->export($copy);
        $zip=new ZipArchive();$zip->open($path);
        $body=$this->paragraph($document->title,'Title').$this->paragraph($document->opd->nama,'Title').$this->prose($document->content['analysis']??'').$this->table($table);
        $signature=$this->paragraph('Kepala '.$document->opd->nama."\n\n\n".($document->content['signer']??'')."\nNIP ".($document->content['nip']??''));
        $signature=str_replace('<w:pPr>','<w:pPr><w:jc w:val="right"/>',$signature);
        $xml=$zip->getFromName('word/document.xml');
        $xml=preg_replace('/<w:body>.*<\/w:body>/s','<w:body>'.$body.$signature.$this->section(true).'</w:body>',$xml);
        $zip->addFromString('word/document.xml',$xml);$zip->close();return $path;
    }
    private function escape(?string $text): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function paragraph(string $text, string $style = 'Normal'): string
    {
        $runs = implode('<w:br/>', array_map(fn ($line) => '<w:t xml:space="preserve">'.$this->escape($line).'</w:t>', explode("\n", $text)));
        return '<w:p><w:pPr><w:pStyle w:val="'.$style.'"/></w:pPr><w:r>'.$runs.'</w:r></w:p>';
    }

    private function prose(string $text): string
    {
        return implode('', array_map(fn ($p) => $this->paragraph($p), preg_split('/\R\s*\R/u', $text)));
    }

    private function section(bool $landscape = false): string
    {
        return '<w:sectPr><w:footerReference w:type="default" r:id="rIdFooter"/><w:type w:val="nextPage"/><w:pgSz w:w="'.($landscape ? 18720 : 12240).'" w:h="'.($landscape ? 12240 : 18720).'"'.($landscape ? ' w:orient="landscape"' : '').'/><w:pgMar w:top="1417" w:right="1417" w:bottom="1417" w:left="1701" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>';
    }

    private function sectionBreak(bool $landscape): string
    {
        return '<w:p><w:pPr>'.$this->section($landscape).'</w:pPr></w:p>';
    }

    private function table(array $table): string
    {
        $wide = count($table['headers']) > 7;
        $width = $wide ? 15602 : 9122;
        $count = count($table['headers']);
        $weights = array_fill(0, $count, 1);
        if ($wide) { $weights[1] = 3; $weights[2] = 2; $weights[$count - 1] = 2; }
        else { $weights[0] = 2; }
        $widths = array_map(fn ($weight) => (int)floor($width * $weight / array_sum($weights)), $weights);
        $rowXml = function (array $row, bool $header = false) use ($widths, $wide) {
            $cells = '';
            foreach ($row as $column => $value) {
                $cellWidth = $widths[$column];
                $cells .= '<w:tc><w:tcPr><w:tcW w:w="'.$cellWidth.'" w:type="dxa"/><w:vAlign w:val="center"/>'.($header ? '<w:shd w:fill="E7E6E6"/>' : '').'</w:tcPr><w:p><w:pPr><w:spacing w:after="60" w:line="240" w:lineRule="auto"/></w:pPr><w:r><w:rPr><w:sz w:val="'.($wide ? 16 : 18).'"/>'.($header ? '<w:b/>' : '').'</w:rPr><w:t xml:space="preserve">'.$this->escape((string)$value).'</w:t></w:r></w:p></w:tc>';
            }
            return '<w:tr>'.($header ? '<w:trPr><w:tblHeader/></w:trPr>' : '').$cells.'</w:tr>';
        };
        $borders = '';
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) $borders .= '<w:'.$side.' w:val="single" w:sz="4" w:color="999999"/>';
        return '<w:tbl><w:tblPr><w:tblW w:w="'.$width.'" w:type="dxa"/><w:tblBorders>'.$borders.'</w:tblBorders><w:tblCellMar><w:top w:w="80" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar><w:tblLayout w:type="fixed"/></w:tblPr><w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $widths)).'</w:tblGrid>'.$rowXml($table['headers'], true).implode('', array_map(fn ($row) => $rowXml($row), $table['rows'])).'</w:tbl>'.$this->paragraph('');
    }

    public function export(RenjaDocument $document): string
    {
        $content = $document->content;
        $body = $this->paragraph('RENCANA KERJA', 'Title').$this->paragraph($document->opd->nama, 'Title').$this->paragraph('KABUPATEN NIAS BARAT', 'Title').$this->paragraph('TAHUN '.$document->year, 'Title');
        $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>'.$this->paragraph('KATA PENGANTAR', 'Title').$this->prose($content['preface'] ?? '');
        $body .= $this->paragraph(($content['place_date'] ?? '')."\nKepala Perangkat Daerah\n\n".($content['signer'] ?? '')."\nNIP ".($content['signer_nip'] ?? ''));
        $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>'.$this->paragraph('DAFTAR ISI', 'Title');
        foreach (config('renja.sections') as $key => [$chapter, $title]) $body .= $this->paragraph($key.' '.$title, 'Contents');
        $previous = null;
        foreach (config('renja.sections') as $key => [$chapter, $title]) {
            if ($chapter !== $previous) {
                $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>'.$this->paragraph('BAB '.$chapter."\n".config('renja.chapters')[$chapter], 'Title');
                $previous = $chapter;
            }
            $section = $content['sections'][$key];
            $body .= $this->paragraph($key.' '.$title, 'Heading1').$this->prose($section['text'] ?? '');
            foreach ($section['tables'] as $table) {
                $wide = count($table['headers']) > 7;
                if ($wide) $body .= $this->sectionBreak(false);
                $body .= $this->paragraph($table['title'], 'Caption').$this->table($table);
                if ($wide) $body .= $this->sectionBreak(true);
            }
        }
        $body .= $this->section();
        $styles = '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Bookman Old Style" w:hAnsi="Bookman Old Style"/><w:sz w:val="24"/><w:color w:val="000000"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="360" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr></w:pPrDefault></w:docDefaults><w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style><w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:pPr><w:jc w:val="center"/><w:keepNext/><w:spacing w:before="160" w:after="240"/></w:pPr><w:rPr><w:b/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:pPr><w:keepNext/><w:outlineLvl w:val="0"/><w:spacing w:before="240" w:after="120"/></w:pPr><w:rPr><w:b/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Caption"><w:name w:val="Caption"/><w:pPr><w:jc w:val="center"/><w:keepNext/></w:pPr><w:rPr><w:b/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Contents"><w:name w:val="Contents"/><w:pPr><w:spacing w:after="60" w:line="240"/></w:pPr></w:style></w:styles>';
        $path = tempnam(storage_path('app/private'), 'renja-');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) throw new \RuntimeException('Tidak dapat membuat Word.');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/><Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><w:body>'.$body.'</w:body></w:document>');
        $zip->addFromString('word/styles.xml', $styles);
        $zip->addFromString('word/footer1.xml', '<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:p><w:pPr><w:jc w:val="right"/></w:pPr><w:r><w:rPr><w:sz w:val="18"/></w:rPr><w:t>'.$this->escape('Renja '.$document->opd->nama.' '.$document->year).' · </w:t></w:r><w:fldSimple w:instr="PAGE"/></w:p></w:ftr>');
        $zip->close();
        return $path;
    }
}
