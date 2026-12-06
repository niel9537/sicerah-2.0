<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $document->title }}</title>
<style>
@if(is_file(config('renja.font_directory').'/BOOKOS.TTF') && is_file(config('renja.font_directory').'/BOOKOSB.TTF'))
@font-face{font-family:Bookman;src:url("data:font/truetype;base64,{{ base64_encode(file_get_contents(config('renja.font_directory').'/BOOKOS.TTF')) }}") format('truetype');font-weight:normal}
@font-face{font-family:Bookman;src:url("data:font/truetype;base64,{{ base64_encode(file_get_contents(config('renja.font_directory').'/BOOKOSB.TTF')) }}") format('truetype');font-weight:bold}
@endif
@page{size:215.9mm 330.2mm;margin:25mm 25mm 25mm 30mm}
@page wide{size:330.2mm 215.9mm;margin:25mm 25mm 25mm 30mm}
body{font-family:Bookman,'Bookman Old Style','DejaVu Serif',serif;font-size:12pt;line-height:1.5;color:#000}h1,h2,h3{font-size:12pt;color:#000}h1,h2{text-align:center}h2,h3{page-break-after:avoid}p{white-space:pre-line;text-align:justify;margin:0 0 12pt}table{border-collapse:collapse;width:100%;font-size:8pt;line-height:1.2;table-layout:fixed;margin-bottom:16pt}thead{display:table-header-group}td,th{border:.5pt solid #999;padding:5pt;vertical-align:top;overflow-wrap:anywhere;word-wrap:break-word}th{background:#e7e6e6}tr{page-break-inside:avoid}.cover,.front,.chapter{page-break-before:always}.cover{page-break-before:auto;text-align:center;padding-top:80pt}.cover p{text-align:center;font-weight:bold;font-size:16pt;margin:35pt 0}.front h2{margin-bottom:30pt}.chapter h2{margin-bottom:25pt}.caption{text-align:center;font-weight:bold;page-break-after:avoid}.wide{page:wide;page-break-before:always;page-break-after:always}.signature{margin:35pt 0 0 45%;text-align:left}.toc p{margin:0 0 5pt}.print-actions{font:14px system-ui;padding:15px;background:#f1f5f9;margin-bottom:25px}@media print{.print-actions{display:none}}
</style></head><body>
@unless($pdf ?? false)<div class="print-actions"><button onclick="window.print()">Cetak / simpan PDF melalui browser</button> Pratinjau versi tersimpan. Untuk Word yang dapat disunting, gunakan tombol Word di editor.</div>@endunless
<section class="cover"><p>RENCANA KERJA</p><p>{{ $document->opd->nama }}</p><p>KABUPATEN NIAS BARAT</p><p>TAHUN {{ $document->year }}</p></section>
<section class="front"><h2>KATA PENGANTAR</h2><p>{{ $document->content['preface'] ?? '' }}</p><p class="signature">{{ $document->content['place_date'] ?? '' }}<br>Kepala Perangkat Daerah<br><br><br>{{ $document->content['signer'] ?? '' }}<br>NIP {{ $document->content['signer_nip'] ?? '' }}</p></section>
<section class="front toc"><h2>DAFTAR ISI</h2>@foreach(config('renja.sections') as $key => [$chapter, $title])<p>{{ $key }} {{ $title }}</p>@endforeach</section>
@php($previous = null)
@foreach(config('renja.sections') as $key => [$chapter, $title])
    @if($chapter !== $previous)<div class="chapter"><h2>BAB {{ $chapter }}<br>{{ config('renja.chapters')[$chapter] }}</h2></div>@php($previous = $chapter)@endif
    <h3>{{ $key }} {{ $title }}</h3><p>{{ $document->content['sections'][$key]['text'] ?? '' }}</p>
    @foreach($document->content['sections'][$key]['tables'] ?? [] as $table)
        @foreach((($pdf ?? false) && count($table['headers']) > 7) ? array_chunk($table['rows'], 10) : [$table['rows']] as $tableRows)
        @if(count($table['headers']) > 7)<!--RENJA_WIDE_START-->@endif
        <div @class(['wide' => count($table['headers']) > 7])><p class="caption">{{ $table['title'] }}</p><table><thead><tr>@foreach($table['headers'] as $column => $header)<th style="width:{{ count($table['headers']) > 7 ? ([1 => 3, 2 => 2, count($table['headers'])-1 => 2][$column] ?? 1) * 100 / (count($table['headers']) + 4) : ($column === 0 ? 2 : 1) * 100 / (count($table['headers'])+1) }}%">{{ $header }}</th>@endforeach</tr></thead><tbody>@foreach($tableRows as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>@endforeach</tbody></table></div>
        @if(count($table['headers']) > 7)<!--RENJA_WIDE_END-->@endif
        @endforeach
    @endforeach
@endforeach
</body></html>
