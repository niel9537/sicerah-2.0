@extends('layouts.app')

@section('title', 'Baris Dokumen Sumber')
@section('subtitle', $source->filename.' · '.$source->sheet.' · Baris '.$source->row_number)

@section('content')
<a class="btn-secondary btn-sm mb-4" href="{{ route('planning.import.show', $source->document_id) }}">Kembali ke validasi</a>
<x-ui.card title="Sel asli">
    <p class="mb-4 text-sm text-slate-600">Versi {{ $source->version }} · {{ $source->owner ?? 'Pemilik belum dicatat' }} · {{ $source->updated_at }}</p>
    <x-ui.table :headers="['Sel', 'Nilai asli / rumus', 'Hasil tersimpan', 'Format Excel']">
        @foreach($cells as $column => $cell)
            <tr>
                <td>{{ $column }}{{ $source->row_number }}</td>
                <td class="whitespace-pre-wrap break-words">{{ is_scalar($cell['raw']) ? $cell['raw'] : json_encode($cell['raw']) }}</td>
                <td>{{ $cell['type'] === 'f' ? $cell['cached'] : '—' }}</td>
                <td>{{ $cell['format'] }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</x-ui.card>
@endsection
