@extends('layouts.app') @section('title','Transaksi Kas Masuk') @section('content')
<div class="page-title"><h1>Transaksi Kas Masuk</h1><a class="btn btn-secondary" href="{{ route('kas-masuk.index') }}">Kembali</a></div>
<div class="card card-pad" x-data="{jenis:@js(old('jenis_sumber','Dana BOS'))}">
<form method="POST" action="{{ route('kas-masuk.store') }}">@csrf
<div class="form-grid"><label class="field">Jenis Sumber<select name="jenis_sumber" x-model="jenis" required><option>Dana BOS</option><option>Donatur</option></select></label>
<label class="field">Nama Sumber Dana<select name="sumber_dana_id" required><option value="">Pilih sumber dana</option>@foreach($sumberDana as $item)<option value="{{ $item->id }}" {{ old('sumber_dana_id')==$item->id?'selected':'' }} x-bind:hidden="'{{ $item->jenis }}'!==jenis">{{ $item->nama }} ({{ $item->jenis }})</option>@endforeach</select></label>
<label class="field">Tanggal<input type="date" name="tanggal" value="{{ old('tanggal',now()->toDateString()) }}" required></label><label class="field">Nominal<input type="number" name="nominal" min="1" value="{{ old('nominal') }}" required></label><label class="field full">Keterangan<textarea name="keterangan">{{ old('keterangan') }}</textarea></label></div>
<div style="margin-top16px"><button class="btn btn-primary">Simpan Transaksi</button></div></form></div>
@endsection
