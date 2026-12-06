@extends('layouts.app')
@section('title','Data tematik per desa')
@section('content')
@include('webgis._style')
<div class="wg"><a href="{{ route('webgis.admin.edit',$theme) }}">← Pengaturan tema</a><h1>{{ $theme->name }}</h1><p>Isi nilai setiap desa untuk tahun terpilih. Nilai 0 adalah data; kolom kosong tidak menghapus nilai lama. Catatan internal tetap dipertahankan.</p>
<form method="get" class="wg-card"><label>Tahun data<input name="year" type="number" min="1900" max="2200" value="{{ $year }}" required></label><button class="wg-button">Tampilkan tahun</button></form>
<form method="post" action="{{ route('webgis.admin.worksheet.save',$theme) }}">@csrf<input type="hidden" name="year" value="{{ $year }}">
<div class="wg-card wg-scroll"><table><thead><tr><th>Kecamatan</th><th>Desa</th><th>Kode wilayah</th><th>Nilai · {{ $theme->unit }}</th></tr></thead><tbody>
@foreach($villages as $index=>$v)<tr><td>{{ $v->nama_kecamatan }}</td><td>{{ $v->nama_desa }}</td><td>{{ $v->kode_desa }}<input type="hidden" name="rows[{{ $index }}][kode_desa]" value="{{ $v->kode_desa }}"></td><td><input aria-label="Nilai {{ $v->nama_desa }}" name="rows[{{ $index }}][value]" type="number" step="any" value="{{ old('rows.'.$index.'.value',$values->get($v->kode_desa)?->value) }}"></td></tr>@endforeach
</tbody></table></div><button class="wg-button">Simpan nilai desa tahun {{ $year }}</button></form></div>
@endsection
