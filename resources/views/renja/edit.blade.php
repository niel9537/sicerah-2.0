@extends('layouts.app')
@section('title', 'Editor Renja')
@section('content')
<form id="renja-editor" method="post" action="{{ route('cms.renja.update', $document) }}">
@csrf @method('put')
<input type="hidden" name="revision" value="{{ $document->revision }}">
<textarea name="content_json" id="renja-content" hidden>{{ old('content_json', json_encode($document->content)) }}</textarea>
<div class="renja-toolbar">
    <div><a href="{{ route('cms.renja.index') }}" class="text-sm text-red-800">← Semua dokumen</a><h1 class="text-xl font-bold">Editor Renja · {{ $document->opd->nama }}</h1><p id="renja-save-state" class="text-sm text-slate-500">Tersimpan · revisi {{ $document->revision }}</p></div>
    <div class="flex flex-wrap gap-2"><button type="submit" class="bg-red-900 text-white px-4 py-2 rounded-lg">Simpan</button><a target="_blank" rel="noopener" href="{{ route('cms.renja.preview', $document) }}" class="border px-3 py-2 rounded-lg">Pratinjau</a><a data-export href="{{ route('cms.renja.export', [$document, 'docx']) }}" class="border px-3 py-2 rounded-lg">Word .docx</a><a data-export href="{{ route('cms.renja.export', [$document, 'pdf']) }}" class="border px-3 py-2 rounded-lg">PDF</a></div>
</div>
<div class="grid md:grid-cols-2 gap-4 my-4">
    <label>Judul dokumen<input name="title" value="{{ old('title', $document->title) }}" required maxlength="255" class="block w-full border-slate-300 rounded mt-1"></label>
    <label>Status<select name="status" class="block w-full border-slate-300 rounded mt-1"><option value="draft" @selected($document->status === 'draft')>Draf</option><option value="review" @selected($document->status === 'review')>Untuk ditelaah</option></select></label>
</div>
<p class="text-sm text-slate-500 mb-4">F4 21,59 × 33,02 cm · kiri 3 cm · atas/kanan/bawah 2,5 cm · Bookman Old Style 12 pt. Simpan sebelum pratinjau atau ekspor. Angka kosong berarti belum tersedia; tabel pendanaan berisi indikatif Renstra yang perlu dikonfirmasi ke SIPD.</p>
@unless(is_file(config('renja.font_directory').'/BOOKOS.TTF') && is_file(config('renja.font_directory').'/BOOKOSB.TTF'))<p class="text-sm text-amber-800 mb-4">Font Bookman untuk PDF belum terpasang di server. PDF menggunakan font pengganti; Word tetap meminta Bookman Old Style.</p>@endunless
<div class="renja-workspace">
    <nav class="renja-outline" aria-label="Bagian dokumen"><button type="button" data-section="front">Sampul & pengantar</button>@foreach(config('renja.sections') as $key => [$chapter, $title, $guidance])<button type="button" data-section="{{ $key }}">{{ $key }} {{ $title }}</button>@endforeach
        <details class="text-xs p-3 mt-4"><summary>Sumber draf</summary><p>{{ $document->provenance['source'] ?? '' }}</p><p>{{ $document->provenance['generated_at'] ?? '' }}</p>@foreach($document->provenance['documents'] ?? [] as $source)<p class="mt-2">{{ $source['filename'] }} · {{ $source['year'] }}</p>@endforeach</details>
    </nav>
    <div class="renja-canvas">
        <section data-panel="front" class="renja-sheet"><h2>SAMPUL DAN PENGANTAR</h2><p>{{ $document->title }}</p><p>{{ $document->opd->nama }}<br>KABUPATEN NIAS BARAT<br>{{ $document->year }}</p>
            <label>Kata pengantar<textarea data-front="preface" rows="10"></textarea></label>
            <label>Tempat dan tanggal<input data-front="place_date"></label><label>Nama kepala perangkat daerah<input data-front="signer"></label><label>NIP<input data-front="signer_nip"></label>
        </section>
        @foreach(config('renja.sections') as $key => [$chapter, $title, $guidance])
        <section data-panel="{{ $key }}" class="renja-sheet" hidden>
            <h2>BAB {{ $chapter }}<br>{{ config('renja.chapters')[$chapter] }}</h2><h3>{{ $key }} {{ $title }}</h3>
            <aside class="renja-guidance">Ketentuan desk: {{ $guidance }}</aside>
            <label class="sr-only" for="narrative-{{ str_replace('.', '-', $key) }}">Narasi {{ $key }} {{ $title }}</label>
            <textarea id="narrative-{{ str_replace('.', '-', $key) }}" data-narrative="{{ $key }}" rows="14" placeholder="Tuliskan narasi dan analisis perangkat daerah di sini…"></textarea>
            <div data-tables="{{ $key }}"></div>
        </section>
        @endforeach
    </div>
</div>
</form>
<link rel="stylesheet" href="{{ asset('assets/renja-editor.css') }}?v={{ filemtime(public_path('assets/renja-editor.css')) }}">
<script defer src="{{ asset('assets/renja-editor.js') }}?v={{ filemtime(public_path('assets/renja-editor.js')) }}"></script>
@endsection
