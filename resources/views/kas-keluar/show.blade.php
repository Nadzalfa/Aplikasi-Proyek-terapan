@extends('layouts.app') @section('title','Detail Kas Keluar') @section('content')
<div class="page-title"><h1>{{ $kasKeluar->nomor_transaksi }}</h1><a class="btn btn-secondary" href="{{ route('kas-keluar.index') }}">Kembali</a></div>
@php($akunBeban = $kasKeluar->jurnal?->detail->first(fn ($baris) => (float) $baris->debit > 0)?->akun)
<div class="card card-pad"><table><tbody><tr><th>Tanggal</th><td>{{ $kasKeluar->tanggal->format('d/m/Y') }}</td></tr><tr><th>Pegawai</th><td>{{ $kasKeluar->detailPenggajian?->pegawai?->nama ?? 'Rekap pembayaran lama' }}</td></tr><tr><th>Periode</th><td>{{ $kasKeluar->periode->bulan }}/{{ $kasKeluar->periode->tahun }}</td></tr><tr><th>Akun Beban</th><td>{{ $akunBeban ? $akunBeban->kode . ' - ' . $akunBeban->nama : 'Belum ada jurnal' }}</td></tr><tr><th>Nominal</th><td>Rp {{ number_format($kasKeluar->nominal,0,',','.') }}</td></tr><tr><th>Keterangan</th><td>{{ $kasKeluar->keterangan }}</td></tr></tbody></table></div>
@endsection
