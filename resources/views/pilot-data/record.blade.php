@extends('layouts.app')

@section('title', 'Telaah Rekaman Data Pilot')

@section('content')
<div class="space-y-6">
    <a class="btn-secondary" href="{{ route('cms.pilot.index', ['view' => 'records', 'source' => $record->source_id]) }}">Kembali ke rekaman sumber</a>
    <h1 class="text-2xl font-extrabold">{{ $record->name }}</h1>

    <dl class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
        @foreach(['Sumber' => $record->source->title, 'Referensi' => $record->source->reference, 'Versi' => $record->source->version, 'Halaman' => $record->page, 'Lembar' => $record->sheet, 'Baris sumber' => $record->source_row, 'Tahun' => $record->year, 'Wilayah' => $record->region, 'OPD' => $record->opd, 'Penelaah terakhir' => $record->reviewer?->name, 'Waktu penelaahan' => $record->reviewed_at?->format('d/m/Y H:i')] as $label => $value)
            <div><dt class="text-sm font-semibold">{{ $label }}</dt><dd class="whitespace-pre-wrap break-words text-sm">{{ $value ?? '–' }}</dd></div>
        @endforeach
    </dl>

    @if($record->metadata)
        <details class="rounded-xl border border-slate-200 bg-white p-5">
            <summary class="cursor-pointer font-semibold">Metadata rekaman</summary>
            <pre class="mt-3 overflow-auto whitespace-pre-wrap break-words text-sm">{{ json_encode($record->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </details>
    @endif

    <form class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" method="post" action="{{ route('cms.pilot.update', $record) }}">
        @csrf
        @method('PATCH')
        <h2 class="text-lg font-bold">Penelaahan</h2>
        @if($errors->any())
            <ul class="list-disc space-y-1 pl-5 text-sm text-red-800" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <label class="grid gap-1 text-sm">Status verifikasi
            <select class="rounded-lg border-slate-300" name="verification_status" required>
                @foreach(\App\Models\PilotDataRecord::VERIFICATION_STATUSES as $status)
                    <option @selected(old('verification_status', $record->verification_status) === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 text-sm">Catatan dan bukti penelaahan<textarea class="rounded-lg border-slate-300" name="review_notes" maxlength="6000" rows="5">{{ old('review_notes', $record->review_notes) }}</textarea></label>
        <input type="hidden" name="is_public" value="0">
        @if(! empty($record->metadata['boleh_ditinjau_untuk_publikasi']))
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $record->is_public))> Tampilkan di katalog publik setelah terverifikasi</label>
        @else
            <p class="text-sm text-slate-600">Rekaman ini hanya tersedia untuk pengguna internal.</p>
        @endif
        <button class="btn-primary" type="submit">Simpan penelaahan</button>
    </form>
</div>
@endsection
