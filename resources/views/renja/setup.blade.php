@extends('layouts.app')
@section('title', 'Pemasangan Editor Renja')
@section('content')
<h1 class="text-2xl font-bold mb-4">Editor Renja belum diaktifkan</h1>
<p>Administrator perlu memasang tabel dokumen terlebih dahulu. Melalui phpMyAdmin, pilih database aplikasi dan impor file <code>database/sql/install-renja-editor.sql</code> dari paket pembaruan. Pemasangan ini menambah tabel editor tanpa mengganti data lama.</p>
@endsection
