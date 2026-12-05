@extends('layouts.app')

@section('title', $bank ? 'Bank Data IKD' : ($lingkupIku ? ($lingkupIku === 'opd' ? 'IKU OPD' : 'IKU Daerah') : 'Indikator Kinerja'))
@section('subtitle', $arsip ? 'Riwayat indikator sebelum konsolidasi' : ($bank ? 'IKD per aspek dan IKK per urusan' : 'Kelola indikator ' . $jenis))

@section('content')
    <x-ui.breadcrumb :items="['Indikator' => '', ($arsip ? 'Arsip' : $jenis) => '']" />

    {{-- Header Tab + Tombol Tambah --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">

        <div class="flex flex-wrap gap-2">
            @foreach([['IKD', null, 'Bank Data IKD'], ['IKU', 'daerah', 'IKU Daerah'], ['IKU', 'opd', 'IKU OPD'], ['MAKRO', null, 'Makro']] as [$code, $scope, $label])
                <a href="{{ route('indikator.index', ['jenis' => $code, 'lingkup' => $scope]) }}"
                    class="px-4 py-2 rounded-xl text-sm font-medium transition duration-200
                    {{ !$arsip && $jenis === $code && $lingkupIku === $scope
                        ? 'bg-brand-gradient text-white shadow-soft'
                        : 'bg-white text-slate-600 border border-slate-200 hover:border-amber-300 hover:text-amber-800 hover:shadow-sm'
                    }}">
                    {{ $label }}
                </a>
            @endforeach
            @if($arsipTersedia)
                <a href="{{ route('indikator.index', ['jenis' => $jenis, 'arsip' => 1]) }}"
                    class="px-4 py-2 rounded-xl text-sm font-medium {{ $arsip ? 'bg-brand-gradient text-white shadow-soft' : 'bg-white text-slate-600 border border-slate-200' }}">Arsip</a>
            @endif
        </div>

        @unless($arsip)
        <div class="flex items-center gap-2">
            <a href="{{ route('indikator.import.form', ['jenis' => $bagian ?: $jenis, 'lingkup' => $lingkupIku]) }}"
                class="btn-secondary btn-sm inline-flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                Impor Excel
            </a>

            <button
                @click="$dispatch('open-modal-indikator-create')"
                class="btn-primary btn-sm inline-flex items-center gap-2 whitespace-nowrap">

                <svg class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>

                Tambah {{ $bagian ?: ($bank ? 'Indikator' : $jenis) }}
            </button>
        </div>
        @endunless

    </div>

    <x-ui.card>
        @if($bank)
            <nav class="flex flex-wrap gap-2 mb-4" aria-label="Bagian Bank Data IKD">
                @foreach(['' => 'Semua entri IKD dan IKK', 'IKD' => 'IKD per aspek', 'IKK' => 'IKK per urusan'] as $key => $label)
                    <a href="{{ route('indikator.index', ['jenis' => 'IKD', 'bagian' => $key ?: 'SEMUA', 'q' => $q ?: null]) }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium {{ $bagian === $key ? 'bg-red-50 text-maroon-800' : 'bg-slate-100 text-slate-600' }}"
                       @if($bagian === $key) aria-current="page" @endif>
                        {{ $label }} <span class="ml-1 font-bold tabular-nums">{{ $bankCounts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 mb-5">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            @if($lingkupIku)<input type="hidden" name="lingkup" value="{{ $lingkupIku }}">@endif
            @if($bank)<input type="hidden" name="bagian" value="{{ $bagian ?: 'SEMUA' }}">@endif
            @if($arsip)<input type="hidden" name="arsip" value="1">@endif

            <input
                type="text"
                name="q"
                value="{{ $q }}"
                placeholder="Cari indikator..."
                class="input">

            <select
                name="aspek"
                class="select"
                onchange="this.form.submit()">

                <option value="">{{ $bagian === 'IKK' ? 'Semua urusan' : 'Semua aspek / urusan' }}</option>

                @foreach($aspekList as $namaAspek)
                    <option value="{{ $namaAspek }}" @selected($aspek === $namaAspek)>
                        {{ Str::headline(Str::lower(str_replace('ASPEK ', '', $namaAspek))) }}
                    </option>
                @endforeach

            </select>

            @if($opdKatalog->isNotEmpty() || $filterOpdMaster)
            <select
                name="{{ $opdKatalog->isNotEmpty() ? 'kode_opd' : 'opd_id' }}"
                aria-label="OPD pengampu"
                class="select"
                onchange="this.form.submit()">

                <option value="">Semua OPD</option>

                @if($opdKatalog->isNotEmpty())
                    @foreach($opdKatalog as $kode => $nama)
                        <option value="{{ $kode }}" @selected($kodeOpd === $kode)>{{ $nama }}</option>
                    @endforeach
                    @if($bank)
                        <option value="belum_terpetakan" @selected($kodeOpd === 'belum_terpetakan')>OPD belum terpetakan</option>
                    @endif
                @else
                    @foreach($opdList as $o)
                        <option value="{{ $o->id }}" @selected(in_array($o->id, $legacyOpds))>{{ Str::squish($o->nama) }}</option>
                    @endforeach
                @endif

            </select>
            @endif

            <button
                type="submit"
                class="btn-secondary justify-center">
                Filter
            </button>

        </form>

        @if($lingkupIku && ! $arsip)
            <p class="mb-3 text-sm font-medium text-slate-600">{{ $items->total() }} {{ $lingkupIku === 'opd' ? 'IKU OPD' : 'IKU Daerah' }}</p>
        @endif

        <x-ui.table :headers="['Kode', 'Nama Indikator', 'Kategori', 'Aspek / Urusan', 'Satuan', 'Sumber Data', 'Aksi']">

            @forelse($items as $item)

                <tr>

                    <td class="text-xs text-slate-500 whitespace-nowrap" title="{{ $item->baris_bank_rpjmd ? 'Baris RPJMD '.$item->baris_bank_rpjmd : '' }}">{{ $item->kode_tampilan ?? '—' }}</td>

                    <td class="font-medium text-slate-800 max-w-sm">
                        {{ $item->nama }}
                        @if($item->perangkat_daerah)
                            <span class="block text-xs text-slate-500">{{ $item->perangkat_daerah }}</span>
                        @endif
                    </td>

                    <td class="text-xs whitespace-nowrap">
                        @if($item->jenis === 'IKK' || $item->is_ikk)<span class="badge-warning">IKK</span>@endif
                        @if($item->jenis === 'IKD' || $item->is_ikd)<span class="badge-info">IKD</span>@endif
                        @if($item->jenis === 'IKU' || $item->is_iku)<span class="badge-maroon">IKU</span>@endif
                        @if($item->is_makro)<span class="badge-success">Makro</span>@endif
                    </td>

                    <td class="text-xs max-w-xs">
                        {{ $item->aspek ? Str::headline(Str::lower(str_replace('ASPEK ', '', $item->aspek))) : '—' }}
                    </td>

                    <td>
                        <span class="badge-info">
                            {{ $item->satuan ?? '-' }}
                        </span>
                    </td>

                    <td class="text-xs">
                        {{ $item->dokumen_sumber }}
                    </td>

                    <td>

                        <div class="flex items-center gap-1">

                            <a href="{{ route('indikator.kelola', ['indikator' => $item->id] + ($arsip ? ['arsip' => 1] : [])) }}" class="btn-secondary btn-sm">{{ $arsip ? 'Lihat Riwayat' : 'Kelola Capaian' }}</a>

                            @unless($arsip)
                            <button
                                @click='$dispatch("open-modal-indikator-edit-{{ $item->id }}")'
                                class="btn-secondary btn-sm">

                                Ubah

                            </button>

                            @unless($item->identitas_katalog)
                            <form
                                method="POST"
                                action="{{ route('indikator.destroy', $item) }}"
                                onsubmit="return confirm('Hapus indikator ini?')">

                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="btn-danger btn-sm">

                                    Hapus

                                </button>

                            </form>
                            @endunless
                            @endunless

                        </div>

                    </td>

                </tr>

                @unless($arsip)
                <x-ui.modal
                    id="indikator-edit-{{ $item->id }}"
                    title="Ubah Indikator"
                    size="lg">

                    <form
                        method="POST"
                        action="{{ route('indikator.update', $item) }}"
                        id="form-indikator-edit-{{ $item->id }}">

                        @csrf
                        @method('PUT')

                        @include('indikator._form', [
                            'indikator' => $item,
                            'opdList' => $opdList,
                            'urusanList' => $urusanList,
                            'sasaranList' => $sasaranList
                        ])

                    </form>

                    <x-slot:footer>

                        <button
                            type="button"
                            @click='$dispatch("close-modal-indikator-edit-{{ $item->id }}")'
                            class="btn-secondary btn-sm">

                            Batal

                        </button>

                        <button
                            type="submit"
                            form="form-indikator-edit-{{ $item->id }}"
                            class="btn-primary btn-sm">

                            Simpan Perubahan

                        </button>

                    </x-slot:footer>

                </x-ui.modal>
                @endunless

            @empty

                <tr>
                    <td colspan="7">
                        <x-ui.empty-state title="Belum ada indikator {{ $jenis }}" />
                    </td>
                </tr>

            @endforelse

        </x-ui.table>

        <div class="mt-4">
            {{ $items->links() }}
        </div>

    </x-ui.card>

    <x-ui.modal
        id="indikator-create"
        title="Tambah Indikator {{ $bagian ?: ($bank ? '' : $jenis) }}"
        size="lg">

        <form
            method="POST"
            action="{{ route('indikator.store') }}"
            id="form-indikator-create">

            @csrf

            @include('indikator._form', [
                'indikator' => null,
                'jenisDefault' => $bagian ?: $jenis,
                'isMakroDefault' => $jenis === 'MAKRO',
                'opdList' => $opdList,
                'urusanList' => $urusanList,
                'sasaranList' => $sasaranList
            ])

        </form>

        <x-slot:footer>

            <button
                type="button"
                @click="$dispatch('close-modal-indikator-create')"
                class="btn-secondary btn-sm">

                Batal

            </button>

            <button
                type="submit"
                form="form-indikator-create"
                class="btn-primary btn-sm">

                Simpan

            </button>

        </x-slot:footer>

    </x-ui.modal>

@endsection
