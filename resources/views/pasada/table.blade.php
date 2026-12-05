@extends('layouts.public')

@section('title', $item['title'] ?? 'Tabel PASADA')

@section('content')
<section class="portal-page bps-page">
    <div class="portal-breadcrumb"><a href="{{ route('landing') }}">Beranda</a><span>/</span><a href="{{ route('pasada.index', ['wilayah' => $region]) }}">Data PASADA</a><span>/</span>Tabel Sektoral</div>
    @if($unavailable)
        <div class="bps-state" role="alert"><h1>Tabel PASADA belum dapat dimuat</h1><a href="{{ request()->url() }}">Coba lagi</a></div>
    @else
        <div class="bps-heading">
            <div><h1>{{ $item['title'] }}</h1><p>{{ \App\Services\PasadaService::REGIONS[$region] }} · {{ $item['source'] }}</p></div>
        </div>
        @if($table['data']['rows'] && $table['data']['fields'])
            <div class="bps-table-wrap" role="region" aria-label="Data {{ \App\Services\PasadaService::REGIONS[$region] }}" tabindex="0">
                <table class="bps-data-table">
                    <caption class="sr-only">{{ $item['title'] }}</caption>
                    <thead><tr>
                        @foreach($table['data']['fields'] as $field)
                            <th scope="col">{{ ucfirst(str_replace('_', ' ', $field)) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach($table['data']['rows'] as $row)
                            <tr>
                                @foreach($table['data']['fields'] as $field)
                                    <td>{{ is_scalar($row[$field] ?? null) ? $row[$field] : '—' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="bps-state">PASADA belum menyediakan baris data untuk wilayah ini.</p>
        @endif
        <p class="bps-footnote">{{ $table['stale'] ? 'Salinan terakhir dari PASADA' : 'Diambil dari PASADA' }} · @include('pasada._timestamp', ['timestamp' => $table['retrieved_at']])</p>
    @endif
</section>
@endsection
