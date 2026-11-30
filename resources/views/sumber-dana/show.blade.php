@extends('layouts.app') @section('title','Detail Sumber Dana') @section('content')
<div class="page-title"><h1>Detail Sumber Dana</h1><a class="btn btn-secondary" href="{{ route('sumber-dana.index') }}">Kembali</a></div>
<div class="card card-pad"><table><tbody><tr><th>Jenis</th><td>{{ $sumberDana->jenis }}</td></tr><tr><th>Nama</th><td>{{ $sumberDana->nama }}</td></tr><tr><th>Tanggal</th><td>{{ $sumberDana->tanggal?->format('d/m/Y') ?? '-' }}</td></tr><tr><th>Nominal</th><td>Rp {{ number_format($sumberDana->nominal,0,',','.') }}</td></tr><tr><th>Keterangan</th><td>{{ $sumberDana->keterangan ?? '-' }}</td></tr><tr><th>Status</th><td>{{ $sumberDana->aktif ? 'Aktif' : 'Tidak Aktif' }}</td></tr></tbody></table></div>
@endsection
