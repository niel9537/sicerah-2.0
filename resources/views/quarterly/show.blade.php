@extends('layouts.app')
@section('title','Dokumen Evaluasi Renja')
@section('content')
<h1>{{ $document->title }}</h1><p class="my-4">{{ $document->opd->nama }} · {{ $document->status==='submitted'?'Sudah dikirim ke Bappeda':'Draf' }}</p>
<a class="cms-action cms-action-primary" href="{{ route('quarterly.worksheet',$document) }}">Lembar Excel / input triwulan</a>
<p>{{ count($document->content['rows']) }} subkegiatan dari entri evaluasi. Data ini merupakan snapshot saat draf dibuat.</p>
@if(!count($document->content['rows']))<p class="text-amber-800 my-4">Belum ada entri evaluasi untuk OPD dan periode ini. Isi evaluasi Renja sebelum membuat laporan baru.</p>@endif
<p class="my-4">{{ $document->content['analysis'] }}</p><a class="cms-action" href="{{ route('quarterly.pdf',$document) }}">Unduh PDF</a>
@if($document->status==='draft' && (count($document->content['rows']) || count($document->content['worksheet']['rows']??[])))<form class="my-6" method="post" action="{{ route('quarterly.submit',$document) }}">@csrf<label class="block mb-4"><input type="checkbox" name="confirmed" value="1" required> Saya telah memeriksa data dan kewenangan pengiriman laporan ini.</label><button class="cms-action cms-action-primary">Kirim ke Bappeda</button></form>@endif
<p class="text-sm text-slate-500 my-4">Nama dan NIP merupakan blok penandatanganan. Dokumen belum memiliki tanda tangan elektronik tersertifikasi.</p>
@endsection
