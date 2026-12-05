@extends('layouts.app')

@section('title', $section['label'])
@section('subtitle', 'Perencanaan pembangunan Kabupaten Nias Barat')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($section['links'] as $link)
        @continue(isset($link['roles']) && !in_array(auth()->user()->role, $link['roles'], true))
        <a href="{{ route($link['route'], ($link['params'] ?? []) + request()->only('tahun')) }}"
           class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-amber-400 hover:bg-amber-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-700">
            <h2 class="text-base font-bold text-slate-900">{{ $link['label'] }}</h2>
            <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $link['description'] }}</p>
            <span class="mt-4 text-sm font-semibold text-amber-900">Buka <span aria-hidden="true">→</span></span>
        </a>
    @endforeach
</div>
@endsection
