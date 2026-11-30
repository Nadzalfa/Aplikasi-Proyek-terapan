@extends('layouts.app') @section('title','Catat Pembayaran SPP') @section('content')
<div class="page-title"><h1>Catat Pembayaran SPP</h1><a class="btn btn-secondary" href="{{ route('pembayaran-spp.index') }}">Kembali</a></div>
@php
    $jenjangSiswa = $siswa->mapWithKeys(fn ($item) => [(string) $item->id => $item->jenjang])->all();
@endphp
<div class="card card-pad" x-data="{ siswaId: @js(old('siswa_id','')), jenjangSiswa: @js($jenjangSiswa) }">
    <p>Data siswa dikelola terpisah. Mencatat pembayaran di sini akan membuat transaksi Kas Masuk dan jurnal Pendapatan SPP.</p>
    @error('pembayaran_spp')<div class="alert alert-error">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('pembayaran-spp.store') }}">@csrf
        <input type="hidden" name="jenis_sumber" value="SPP">
        <div class="form-grid">
            <label class="field">Nama Siswa
                <select name="siswa_id" x-model="siswaId" required>
                    <option value="">Pilih siswa</option>
                    @foreach($siswa as $item)
                        <option value="{{ $item->id }}" {{ old('siswa_id') == $item->id ? 'selected' : '' }}>{{ $item->nis }} - {{ $item->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Jenjang Pendidikan
                <input type="text" x-bind:value="jenjangSiswa[siswaId] || ''" placeholder="Otomatis dari data siswa" readonly>
                <small>Jenjang transaksi diambil dari data siswa.</small>
            </label>
            <label class="field">Tanggal Pembayaran
                <input type="date" name="tanggal" value="{{ old('tanggal',now()->toDateString()) }}" required>
            </label>
            <label class="field">Nominal
                <input type="number" name="nominal" min="1" step="0.01" value="{{ old('nominal') }}" required>
                <small>Masukkan nominal pembayaran untuk transaksi ini.</small>
            </label>
            <label class="field full">Keterangan
                <textarea name="keterangan">{{ old('keterangan') }}</textarea>
            </label>
        </div>
        <div style="margin-top:16px"><button class="btn btn-primary">Simpan Pembayaran</button></div>
    </form>
</div>
@endsection
