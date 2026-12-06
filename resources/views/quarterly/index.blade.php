@extends('layouts.app')
@section('title','Dokumen Evaluasi Triwulanan')
@section('content')
<h1>Dokumen Evaluasi Renja Triwulanan</h1><p class="my-4">Buat dokumen dari entri evaluasi OPD, periksa hasilnya, lalu kirim untuk ditelaah Bappeda.</p>
<form method="post" action="{{ route('quarterly.store') }}" class="bg-white border rounded-xl p-5 grid md:grid-cols-2 gap-4">@csrf
<label>Perangkat daerah<select class="block w-full" name="opd_id">@foreach($opds as $opd)<option value="{{ $opd->id }}">{{ $opd->nama }}</option>@endforeach</select></label>
<label>Tahun<input class="block w-full" name="year" type="number" value="{{ now()->year }}" required></label>
<label>Triwulan<select class="block w-full" name="quarter">@foreach(range(1,4) as $quarter)<option>{{ $quarter }}</option>@endforeach</select></label>
<label>Nama kepala OPD<input class="block w-full" name="signer" required></label><label>NIP kepala OPD<input class="block w-full" name="nip" required></label>
<label>Ringkasan evaluasi<textarea class="block w-full" name="analysis" rows="3"></textarea></label><button class="cms-action cms-action-primary">Buat draf evaluasi</button></form>
<div class="overflow-x-auto mt-6"><table class="w-full"><thead><tr><th>Dokumen / OPD</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>@foreach($reports as $report)<tr class="border-b"><td class="p-4">{{ $report->title }}<br>{{ $report->opd->nama }}</td><td>{{ $report->status==='submitted'?'Dikirim ke Bappeda':'Draf OPD' }}</td><td><a class="cms-action" href="{{ route('quarterly.show',$report) }}">Lihat dokumen</a></td></tr>@endforeach</tbody></table>{{ $reports->links() }}</div>
@endsection
