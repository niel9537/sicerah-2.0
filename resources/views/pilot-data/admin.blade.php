@extends('layouts.app')

@section('title', 'Kelola Data Pilot')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold">Kelola Data Pilot</h1>
        <a class="btn-secondary" href="{{ route('pilot.public.index') }}">Lihat katalog publik</a>
    </div>
    <nav class="flex flex-wrap gap-2" aria-label="Katalog Data Pilot">
        @foreach(['dashboard' => 'Ringkasan', 'sources' => 'Sumber', 'records' => 'Rekaman', 'versions' => 'Versi sumber'] as $tab => $label)
            <a class="{{ $view === $tab ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('cms.pilot.index', ['view' => $tab]) }}" @if($view === $tab) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if(! $installed)
        <p class="rounded-xl border border-slate-200 bg-white p-5">Tabel katalog belum tersedia.</p>
    @elseif($view === 'dashboard')
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($metrics as $label => $value)
                <div class="rounded-xl border border-slate-200 bg-white p-5"><dt>{{ $label }}</dt><dd class="mt-2 text-2xl font-bold">{{ number_format($value, 0, ',', '.') }}</dd></div>
            @endforeach
        </dl>
        <ul class="divide-y rounded-xl border border-slate-200 bg-white">
            @foreach($counts as $section => $total)
                <li class="flex justify-between gap-3 p-3"><a class="font-semibold text-red-800" href="{{ route('cms.pilot.index', ['view' => 'records', 'section' => $section]) }}">{{ $sections[$section] ?? $section }}</a><span>{{ number_format($total, 0, ',', '.') }}</span></li>
            @endforeach
        </ul>
    @elseif($sources)
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="table-modern w-full">
                <thead><tr><th scope="col">Sumber</th><th scope="col">Kategori</th><th scope="col">Versi</th>@if($view === 'versions')<th scope="col">SHA-256</th>@endif<th scope="col">Rekaman</th></tr></thead>
                <tbody>
                    @forelse($sources as $source)
                        <tr><td>{{ $source->title }}</td><td>{{ $sections[$source->category] ?? $source->category }}</td><td>{{ $source->version }}</td>
                            @if($view === 'versions')<td class="break-all font-mono text-xs">{{ $source->sha256 ?? '–' }}</td>@endif
                            <td><a class="font-semibold text-red-800" href="{{ route('cms.pilot.index', ['view' => 'records', 'source' => $source->id]) }}">{{ number_format($source->records_count, 0, ',', '.') }}</a></td></tr>
                    @empty
                        <tr><td colspan="{{ $view === 'versions' ? 5 : 4 }}">Belum ada sumber.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sources->links() }}
    @elseif($records)
        <form method="get" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4" action="{{ route('cms.pilot.index') }}">
            <input type="hidden" name="view" value="records">
            @if(! empty($filters['source']))<input type="hidden" name="source" value="{{ $filters['source'] }}">@endif
            <label class="grid gap-1 text-sm">Cari rekaman<input class="rounded-lg border-slate-300" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}"></label>
            <label class="grid gap-1 text-sm">Kategori<select class="rounded-lg border-slate-300" name="section"><option value="">Semua kategori</option>@foreach($sections as $key => $label)<option value="{{ $key }}" @selected(($filters['section'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm">Status<select class="rounded-lg border-slate-300" name="status"><option value="">Semua status</option>@foreach(\App\Models\PilotDataRecord::VERIFICATION_STATUSES as $status)<option @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm">Tahun<input class="w-28 rounded-lg border-slate-300" type="number" min="1900" max="2200" name="year" value="{{ $filters['year'] ?? '' }}"></label>
            <button class="btn-primary" type="submit">Cari</button>
            <a class="btn-secondary" href="{{ route('cms.pilot.index', ['view' => 'records']) }}">Setel ulang</a>
        </form>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="table-modern w-full">
                <thead><tr><th scope="col">Rekaman</th><th scope="col">Sumber</th><th scope="col">Tahun</th><th scope="col">Verifikasi</th><th scope="col">Publikasi</th></tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr><td><a class="font-semibold text-red-800" href="{{ route('cms.pilot.show', $record) }}">{{ $record->name }}</a></td><td>{{ $record->source->title }}</td><td>{{ $record->year ?? '–' }}</td><td>{{ $record->verification_status }}</td><td>{{ $record->is_public ? 'Tayang' : 'Internal' }}</td></tr>
                    @empty
                        <tr><td colspan="5">Tidak ada rekaman yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    @endif
</div>
@endsection
