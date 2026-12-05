@extends('layouts.app')

@section('title', 'Impor dan Validasi Perencanaan')
@section('subtitle', 'Kelola versi dokumen dan hasil rekonsiliasi')

@section('content')
<div class="grid gap-5">
    <x-ui.card title="Impor dokumen XLSX">
        <p class="mb-4 text-sm text-slate-600">Impor RPJMD/Renstra terlebih dahulu untuk mendaftarkan kode SKPD dan target jangka menengah. Periode evaluasi RKPD dibaca dari judul dokumen.</p>
        <form action="{{ route('planning.import.store') }}" method="POST" enctype="multipart/form-data" class="grid items-end gap-3 lg:grid-cols-4">
            @csrf
            <label class="block text-sm font-semibold">Dokumen
                <input type="file" class="input mt-1 w-full" name="file" accept=".xlsx" required>
            </label>
            <label class="block text-sm font-semibold">Versi dokumen
                <input class="input mt-1 w-full" name="version" value="{{ old('version') }}" maxlength="100" required>
            </label>
            <label class="block text-sm font-semibold">Pemilik dokumen
                <input class="input mt-1 w-full" name="owner" value="{{ old('owner') }}" maxlength="255">
            </label>
            <button class="btn-primary justify-center" type="submit">Impor dan periksa</button>
        </form>
        @if($errors->any())
            <p class="mt-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif
    </x-ui.card>

    <x-ui.card title="Riwayat dokumen">
        <x-ui.table :headers="['Dokumen dan versi', 'Periode', 'Pemutakhiran', 'Status', '']">
            @forelse($documents as $document)
                <tr>
                    <td class="font-semibold">{{ $document->filename }}<span class="block text-xs font-normal text-slate-600">Versi {{ $document->version }}</span></td>
                    <td>{{ $document->year }}{{ $document->quarter ? ' · TW '.$document->quarter : '' }}</td>
                    <td>{{ $document->updated_at }}</td>
                    <td>{{ $document->status === 'reconciled' ? 'Terekonsiliasi' : 'Perlu verifikasi' }}</td>
                    <td><a class="btn-secondary btn-sm" href="{{ route('planning.import.show', $document->id) }}">Lihat validasi</a></td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada dokumen.</td></tr>
            @endforelse
        </x-ui.table>
        <div class="mt-3">{{ $documents->links() }}</div>
    </x-ui.card>
</div>
@endsection
