@extends('layouts.app') @section('title','Detail Kas Keluar') @section('content')
<div class="page-title"><h1>{{ $kasKeluar->nomor_transaksi }}</h1><a class="btn btn-secondary" href="{{ route('kas-keluar.index') }}">Kembali</a></div>
@php($akunBeban = $kasKeluar->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
<div class="card card-pad"><table><tbody>
    <tr><th>Tanggal</th><td>{{ $kasKeluar->tanggal->format('d/m/Y') }}</td></tr>
    <tr><th>Jenis Pengeluaran</th><td>{{ $kasKeluar->jenis_pengeluaran_label }}</td></tr>
    @if($kasKeluar->detailPenggajian)
        <tr><th>Pegawai</th><td>{{ $kasKeluar->detailPenggajian->pegawai?->nama ?? 'Rekap pembayaran lama' }}</td></tr>
    @endif
    @if($kasKeluar->jenis_pengeluaran === 'Pembelian Perlengkapan')
        <tr><th>Nama Toko/Pemasok</th><td>{{ $kasKeluar->nama_toko }}</td></tr>
        <tr><th>Nama Perlengkapan</th><td>{{ $kasKeluar->nama_perlengkapan }}</td></tr>
        <tr><th>Jumlah</th><td>{{ $kasKeluar->jumlah }} {{ $kasKeluar->satuan }}</td></tr>
        <tr><th>Harga Satuan</th><td>Rp {{ number_format($kasKeluar->harga_satuan, 2, ',', '.') }}</td></tr>
        @if($kasKeluar->bukti_transaksi)
            <tr><th>Bukti Transaksi</th><td><a href="{{ route('kas-keluar.bukti', $kasKeluar) }}">Unduh bukti transaksi</a></td></tr>
        @endif
    @endif
    <tr><th>Periode</th><td>{{ $kasKeluar->periode ? $kasKeluar->periode->bulan . '/' . $kasKeluar->periode->tahun : '-' }}</td></tr>
    @if($kasKeluar->metode_pembayaran)
        <tr><th>Metode Pembayaran</th><td>{{ $kasKeluar->metode_pembayaran }}</td></tr>
    @endif
    @if($kasKeluar->bukti_pembayaran)
        <tr><th>Bukti Transfer</th><td><a href="{{ route('kas-keluar.bukti-pembayaran', $kasKeluar) }}">Unduh bukti transfer</a></td></tr>
    @endif
    <tr><th>Akun Beban</th><td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : '-' }}</td></tr>
    <tr><th>Nominal</th><td>Rp {{ number_format($kasKeluar->nominal,0,',','.') }}</td></tr>
    <tr><th>Keterangan</th><td>{{ $kasKeluar->keterangan }}</td></tr>
</tbody></table></div>
@endsection
