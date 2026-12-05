@extends('layouts.app')

@section('title', 'Ringkasan Perencanaan di Beranda')

@section('content')
<x-ui.card title="Konten Publik">
    <form method="POST" action="{{ route('cms.planning.update') }}" class="max-w-3xl space-y-4">
        @csrf
        @method('PUT')
        <p class="text-sm text-slate-600">Tuliskan informasi umum tentang arah pembangunan dan proses evaluasi untuk masyarakat.</p>
        <label class="block text-sm font-semibold">Judul
            <input name="title" class="input mt-1 w-full" value="{{ old('title', $content['title']) }}" maxlength="120" required>
        </label>
        <label class="block text-sm font-semibold">Ringkasan
            <textarea name="body" class="input mt-1 w-full" rows="5" maxlength="1000" required>{{ old('body', $content['body']) }}</textarea>
        </label>
        @if($errors->any())
            <p class="text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif
        <div class="flex flex-wrap items-center gap-3">
            <button class="btn-primary" type="submit">Simpan Ringkasan</button>
            <a href="{{ route('landing') }}#kinerja" class="btn-secondary">Lihat Beranda</a>
        </div>
    </form>
</x-ui.card>
@endsection
