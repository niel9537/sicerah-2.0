@extends('layouts.app')
@section('title', 'Editor Renja OPD')
@section('content')
<h1 class="text-2xl font-bold mb-2">Editor Renja OPD</h1>
<p class="text-slate-500 mb-6">Susun dokumen berdasarkan Kertas Kerja Desk. Data OPD menjadi draf awal; narasi dan tabel dapat disunting sebelum diunduh sebagai Word atau PDF.</p>
<form method="post" action="{{ route('cms.renja.store') }}" class="bg-white border rounded-xl p-5 mb-6 flex flex-wrap gap-4 items-end">
    @csrf
    <label class="flex-1 min-w-64">Perangkat daerah<select name="opd_id" required class="block w-full rounded border-slate-300 mt-1">@foreach($opds as $opd)<option value="{{ $opd->id }}">{{ $opd->nama }}</option>@endforeach</select></label>
    <label>Tahun<input type="number" name="year" min="2027" max="2030" value="2027" required class="block w-28 rounded border-slate-300 mt-1"></label>
    <label class="py-2"><input type="checkbox" name="blank" value="1"> Mulai dengan tabel kosong</label>
    <button class="cms-action cms-action-primary">Buat draf Renja</button>
</form>
<p class="text-sm text-slate-500 mb-4">Template desk ditujukan untuk Renja 2027 dan Renstra 2025–2029. Tahun lain memerlukan penelaahan ulang ketentuan dan periode. Draf menyimpan snapshot data sehingga suntingan tidak tertimpa pembaruan database.</p>
<div class="overflow-x-auto bg-white border rounded-xl"><table class="w-full text-sm"><thead><tr class="bg-slate-50 text-left"><th class="p-4">Dokumen</th><th>Tahun</th><th>Status</th><th>Diperbarui</th><th class="p-4">Tindakan</th></tr></thead><tbody>
@forelse($documents as $document)<tr class="border-t"><td class="p-4">{{ $document->title }}</td><td>{{ $document->year }}</td><td>{{ $document->status === 'review' ? 'Untuk ditelaah' : 'Draf' }}</td><td>{{ $document->updated_at->format('d/m/Y H:i') }}</td><td class="p-4"><div class="cms-actions"><a class="cms-action cms-action-primary" href="{{ route('cms.renja.edit', $document) }}">Buka editor</a><a class="cms-action" href="{{ route('cms.renja.preview', $document) }}" target="_blank" rel="noopener">Lihat dokumen</a></div></td></tr>@empty<tr><td colspan="5" class="p-6 text-slate-500">Belum ada dokumen. Pilih OPD untuk membuat draf pertama.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $documents->links() }}</div>
@endsection
