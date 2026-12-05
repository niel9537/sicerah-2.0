@extends('layouts.app')

@section('title', 'CMS Data PASADA')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold">Data PASADA</h1>
            <p class="mt-2 text-sm text-slate-500">Periksa status integrasi dan tarik pembaruan katalog dari API publik PASADA.</p>
        </div>
        <a class="btn-secondary" href="{{ route('pasada.index') }}">Lihat katalog publik</a>
    </div>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($feeds as $key => $feed)
            <section class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
                <h2 class="font-bold">{{ $feed['label'] }}</h2>
                @if($feed['data'] === null)
                    <p class="text-sm text-red-800">API belum dapat diakses.</p>
                @else
                    <p class="text-sm text-slate-700">{{ count($feed['data']) }} entri untuk portal publik.</p>
                    <p class="text-sm text-slate-500">{{ $feed['stale'] ? 'Salinan terakhir' : 'Pembaruan terakhir' }} · @include('pasada._timestamp', ['timestamp' => $feed['retrieved_at']])</p>
                @endif
                <form method="post" action="{{ route('cms.pasada.refresh') }}">
                    @csrf
                    <input type="hidden" name="feed" value="{{ $key }}">
                    <button class="btn-primary" type="submit">Tarik data terbaru</button>
                </form>
            </section>
        @endforeach
    </div>
</div>
@endsection
