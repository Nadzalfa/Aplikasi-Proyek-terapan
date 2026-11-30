@extends('layouts.app') @section('title','Detail Kas Masuk') @section('content')
<div class="page-title"><h1>{{ $kasMasuk->nomor_transaksi }}</h1><a class="btn btn-secondary" href="{{ route('kas-masuk.index') }}">Kembali</a></div>
@php($akunPendapatan = $kasMasuk->jurnal?->detail->first(fn ($baris) => (float) $baris->kredit > 0)?->akun)
<div class="card card-pad"><table><tbody><tr><th>Tanggal</th><td>{{ $kasMasuk->tanggal->format('d/m/Y') }}</td></tr><tr><th>Jenis</th><td>{{ $kasMasuk->jenis_sumber }}</td></tr><tr><th>Sumber</th><td>{{ $kasMasuk->jenis_sumber==='SPP'?($kasMasuk->siswa->nama ?? '-'):($kasMasuk->nama_sumber ?? '-') }}</td></tr><tr><th>Akun Pendapatan</th><td>{{ $akunPendapatan ? $akunPendapatan->kode . ' - ' . $akunPendapatan->nama : 'Belum ada jurnal' }}</td></tr><tr><th>Nominal</th><td>Rp {{ number_format($kasMasuk->nominal,0,',','.') }}</td></tr><tr><th>Keterangan</th><td>{{ $kasMasuk->keterangan ?? '-' }}</td></tr></tbody></table></div>
@endsection
